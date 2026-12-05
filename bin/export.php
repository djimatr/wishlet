#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Build a production-ready dump of the Wishlet database.
 *
 * Why this exists: phpMyAdmin exports only the tables you tick in the dialog,
 * and it emits foreign keys *after* the tables. Tick `wishlist_items` but not
 * `wishlets` and the import dies with:
 *
 *   Alter table `wishlist_items` with foreign key `fk_wishlist_items_wishlet`
 *   constraint failed. Referenced table `wishlet`.`wishlets` not found.
 *
 * That is not an ordering bug and no amount of re-importing fixes it — the
 * referenced table simply is not in the file. So this script always dumps
 * every table, disables FK checks around the load, and then re-reads the
 * finished file to prove nothing is missing before it tells you it worked.
 *
 * Usage:
 *   php bin/export.php                     # full dump -> storage/export/
 *   php bin/export.php --schema-only       # structure only
 *   php bin/export.php --out=/path/file.sql
 *   php bin/export.php --check=<file.sql>  # audit an existing dump, change nothing
 *   php bin/export.php --verify            # dump, then import into a scratch DB
 *
 * --verify needs an account that can CREATE/DROP databases (default root,
 * override with DB_ADMIN_USER / DB_ADMIN_PASS). It never touches the live DB.
 */

require_once __DIR__ . '/../db.php';

/* ------------------------------------------------------------------ args */

$args       = array_slice($argv, 1);
$schemaOnly = false;
$verify     = false;
$checkFile  = null;
$outPath    = null;

for ($i = 0; $i < count($args); $i++) {
    $a = $args[$i];
    if ($a === '--schema-only') {
        $schemaOnly = true;
    } elseif ($a === '--verify') {
        $verify = true;
    } elseif ($a === '--check') {
        $checkFile = $args[++$i] ?? null;
        if ($checkFile === null) {
            fwrite(STDERR, "--check needs a file path\n");
            exit(1);
        }
    } elseif (str_starts_with($a, '--check=')) {
        $checkFile = substr($a, 8);
    } elseif ($a === '--out') {
        $outPath = $args[++$i] ?? null;
        if ($outPath === null) {
            fwrite(STDERR, "--out needs a path\n");
            exit(1);
        }
    } elseif (str_starts_with($a, '--out=')) {
        $outPath = substr($a, 6);
    } elseif ($a === '--help' || $a === '-h') {
        echo "See the header of bin/export.php\n";
        exit(0);
    } else {
        fwrite(STDERR, "Unknown option: {$a}\n");
        exit(1);
    }
}

/* --------------------------------------------------------------- helpers */

function live_tables(PDO $pdo): array
{
    $rows = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")
        ->fetchAll(PDO::FETCH_NUM);

    return array_map(static fn(array $r): string => (string) $r[0], $rows);
}

/** @return list<array{table:string,constraint:string,ref:string}> */
function live_fks(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT TABLE_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME
           FROM information_schema.KEY_COLUMN_USAGE
          WHERE TABLE_SCHEMA = DATABASE()
            AND REFERENCED_TABLE_NAME IS NOT NULL
       ORDER BY TABLE_NAME, CONSTRAINT_NAME"
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function dump_creates(string $sql): array
{
    preg_match_all('/^CREATE TABLE `([^`]+)`/m', $sql, $m);
    return $m[1];
}

function dump_references(string $sql): array
{
    preg_match_all('/REFERENCES\s+`([^`]+)`/i', $sql, $m);
    return array_values(array_unique($m[1]));
}

function find_mysqldump(): string
{
    $env = getenv('MYSQLDUMP_BIN');
    if (is_string($env) && $env !== '' && is_file($env)) {
        return $env;
    }

    $candidates = [];
    if (PHP_OS_FAMILY === 'Windows') {
        $candidates[] = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
        $candidates[] = dirname(PHP_BINARY) . '\\mysqldump.exe';
    } else {
        $candidates[] = '/usr/bin/mysqldump';
        $candidates[] = '/usr/local/bin/mysqldump';
        $candidates[] = '/usr/local/mysql/bin/mysqldump';
    }

    foreach ($candidates as $path) {
        if (is_file($path)) {
            return $path;
        }
    }

    return 'mysqldump'; // hope for PATH
}

/** Credentials file so the password never appears in the process list. */
function credentials_file(string $user, string $pass, string $host, string $port): string
{
    $path = tempnam(sys_get_temp_dir(), 'wishlet_my_');
    if ($path === false) {
        throw new RuntimeException('Could not create a temporary credentials file.');
    }

    file_put_contents(
        $path,
        "[client]\nuser={$user}\npassword={$pass}\nhost={$host}\nport={$port}\n"
    );
    @chmod($path, 0600);

    return $path;
}

/**
 * Run a client binary. Returns [exitCode, stderr].
 *
 * @param list<string> $cmd
 */
function run_binary(array $cmd, ?string $stdinFile = null, ?string $stdoutFile = null): array
{
    $descriptors = [
        0 => $stdinFile !== null ? ['file', $stdinFile, 'rb'] : ['pipe', 'r'],
        1 => $stdoutFile !== null ? ['file', $stdoutFile, 'wb'] : ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $proc = proc_open($cmd, $descriptors, $pipes);
    if (!is_resource($proc)) {
        return [127, 'Could not start ' . $cmd[0]];
    }

    if ($stdinFile === null) {
        fclose($pipes[0]);
    }
    if ($stdoutFile === null) {
        fclose($pipes[1]);
    }

    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);

    return [proc_close($proc), (string) $stderr];
}

function human_bytes(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $i     = 0;
    $value = (float) $bytes;
    while ($value >= 1024 && $i < count($units) - 1) {
        $value /= 1024;
        $i++;
    }

    return number_format($value, $i === 0 ? 0 : 1) . ' ' . $units[$i];
}

/* ------------------------------------------------------------- check mode */

if ($checkFile !== null) {
    if (!is_file($checkFile)) {
        fwrite(STDERR, "No such file: {$checkFile}\n");
        exit(1);
    }

    $sql     = (string) file_get_contents($checkFile);
    $creates = dump_creates($sql);
    $refs    = dump_references($sql);
    $tables  = live_tables($pdo);

    $missing  = array_values(array_diff($tables, $creates));
    $dangling = array_values(array_diff($refs, $creates));

    echo "Dump:            {$checkFile}\n";
    echo 'Tables created:  ' . count($creates) . "\n";
    echo 'Tables in DB:    ' . count($tables) . "\n";

    if ($missing === []) {
        echo "Missing tables:  none\n";
    } else {
        echo 'Missing tables (' . count($missing) . "):\n";
        foreach ($missing as $t) {
            echo "  - {$t}\n";
        }
    }

    if ($dangling === []) {
        echo "Broken FKs:      none\n";
    } else {
        echo "Broken FKs:      references a table the dump never creates:\n";
        foreach ($dangling as $t) {
            echo "  - {$t}\n";
        }
    }

    exit(($missing === [] && $dangling === []) ? 0 : 1);
}

/* ---------------------------------------------------------------- export */

$dumpBin = find_mysqldump();
$tables  = live_tables($pdo);
$fks     = live_fks($pdo);

if ($tables === []) {
    fwrite(STDERR, "The database has no tables — nothing to export.\n");
    exit(1);
}

$dir = dirname(__DIR__) . '/storage/export';
if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
    fwrite(STDERR, "Could not create {$dir}\n");
    exit(1);
}

$outPath ??= $dir . '/wishlet-' . date('Y-m-d_His') . '.sql';
$tmpOut    = $outPath . '.part';

$cnf = credentials_file($user, $pass, $host, $port);

$cmd = [
    $dumpBin,
    '--defaults-extra-file=' . str_replace('\\', '/', $cnf),
    '--single-transaction',   // consistent snapshot without LOCK TABLES
    '--skip-lock-tables',     // the app user has no LOCK TABLES privilege
    '--no-tablespaces',       // avoids needing the PROCESS privilege
    '--default-character-set=utf8mb4',
    '--add-drop-table',       // re-importable over an existing database
    '--complete-insert',      // column names in every INSERT
    '--skip-dump-date',
];

if ($schemaOnly) {
    $cmd[] = '--no-data';
}

$cmd[] = $db;

[$code, $stderr] = run_binary($cmd, null, $tmpOut);
@unlink($cnf);

if ($code !== 0 || !is_file($tmpOut)) {
    @unlink($tmpOut);
    fwrite(STDERR, "mysqldump failed (exit {$code}):\n{$stderr}\n");
    exit(1);
}

/* --------------------------------------------------------- self-check it */

$sql     = (string) file_get_contents($tmpOut);
$creates = dump_creates($sql);
$refs    = dump_references($sql);

$missing  = array_values(array_diff($tables, $creates));
$dangling = array_values(array_diff($refs, $creates));

if ($missing !== [] || $dangling !== []) {
    @unlink($tmpOut);
    fwrite(STDERR, "Refusing to write an incomplete dump.\n");
    if ($missing !== []) {
        fwrite(STDERR, '  missing tables: ' . implode(', ', $missing) . "\n");
    }
    if ($dangling !== []) {
        fwrite(STDERR, '  broken foreign keys: ' . implode(', ', $dangling) . "\n");
    }
    exit(1);
}

if (!rename($tmpOut, $outPath)) {
    fwrite(STDERR, "Could not move the dump into place.\n");
    exit(1);
}

/* ----------------------------------------------------------------- report */

$counts = [];
foreach ($tables as $table) {
    $counts[$table] = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
}

echo "Wrote {$outPath}\n";
echo 'Size: ' . human_bytes((int) filesize($outPath)) . "\n";
echo 'Tables: ' . count($tables) . ' · foreign keys: ' . count($fks) . "\n\n";

printf("  %-24s %8s\n", 'TABLE', 'ROWS');
foreach ($counts as $table => $n) {
    printf("  %-24s %8d\n", $table, $n);
}
printf("  %-24s %8d\n", 'TOTAL', array_sum($counts));

/* ---------------------------------------------------------------- verify */

if ($verify) {
    $scratch = $db . '_verify';
    $admin   = getenv('DB_ADMIN_USER') ?: 'root';
    $adminPw = getenv('DB_ADMIN_PASS') ?: '';
    $mysql   = str_replace('mysqldump', 'mysql', $dumpBin);

    $cnf = credentials_file($admin, $adminPw, $host, $port);

    echo "\nVerifying import into `{$scratch}` ...\n";

    [$c1, $e1] = run_binary([$mysql, '--defaults-extra-file=' . str_replace('\\', '/', $cnf),
        '-e', "DROP DATABASE IF EXISTS `{$scratch}`; CREATE DATABASE `{$scratch}` "
            . 'CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;']);
    if ($c1 !== 0) {
        @unlink($cnf);
        fwrite(STDERR, "Could not create the scratch database:\n{$e1}\n");
        exit(1);
    }

    [$c2, $e2] = run_binary([$mysql, '--defaults-extra-file=' . str_replace('\\', '/', $cnf), $scratch],
        $outPath, null);

    $problems = [];

    if ($c2 !== 0) {
        $problems[] = "import failed:\n{$e2}";
    } else {
        try {
            $check = new PDO(
                "mysql:host={$host};port={$port};dbname={$scratch};charset=utf8mb4",
                $admin,
                $adminPw,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );

            foreach ($counts as $table => $expected) {
                $actual = (int) $check->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
                if ($actual !== $expected) {
                    $problems[] = "{$table}: {$actual} rows imported, {$expected} in the source";
                }
            }

            $fkCount = (int) $check->query(
                "SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
                  WHERE TABLE_SCHEMA = '{$scratch}' AND REFERENCED_TABLE_NAME IS NOT NULL"
            )->fetchColumn();

            if ($fkCount !== count($fks)) {
                $problems[] = "{$fkCount} foreign keys imported, " . count($fks) . ' in the source';
            }
        } catch (Throwable $e) {
            $problems[] = 'could not inspect the imported database: ' . $e->getMessage();
        }
    }

    run_binary([$mysql, '--defaults-extra-file=' . str_replace('\\', '/', $cnf),
        '-e', "DROP DATABASE IF EXISTS `{$scratch}`;"]);
    @unlink($cnf);

    if ($problems === []) {
        echo "Import OK — every table, row and foreign key matched, then the scratch DB was dropped.\n";
    } else {
        fwrite(STDERR, "Import check failed:\n");
        foreach ($problems as $p) {
            fwrite(STDERR, "  - {$p}\n");
        }
        exit(1);
    }
}
