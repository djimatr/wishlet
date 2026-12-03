<?php
// bin/migrate.php — apply pending SQL migrations from migrations/
//
//   php bin/migrate.php            apply everything pending
//   php bin/migrate.php --status   show applied / pending, change nothing
//   php bin/migrate.php --baseline mark all files applied WITHOUT running them
//
// --baseline exists for one reason: databases that predate this system already
// contain the changes. Run it once on such a DB, then never again.
//
// Credentials: DDL needs rights the app user deliberately does not have. Reads
// MIGRATE_DB_USER / MIGRATE_DB_PASS from .env, defaulting to XAMPP's root with
// no password. Production should pass a privileged account explicitly.
//
// Deliberately NOT transactional: MySQL commits DDL implicitly, so wrapping
// ALTERs in a transaction would only look safe. Each file is recorded after it
// succeeds; a failure leaves earlier files applied and stops before the rest.

if (PHP_SAPI !== 'cli') {
    // This file sits under the webroot — refuse to be a web endpoint.
    http_response_code(404);
    exit;
}

require __DIR__ . '/../vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

$host = $_ENV['MIGRATE_DB_HOST'] ?? '127.0.0.1';
$name = $_ENV['MIGRATE_DB_NAME'] ?? 'wishlet';
$user = $_ENV['MIGRATE_DB_USER'] ?? 'root';
$pass = $_ENV['MIGRATE_DB_PASS'] ?? '';

$dir = dirname(__DIR__) . '/migrations';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$name};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    fwrite(STDERR, "Cannot connect as {$user}@{$host}/{$name}: " . $e->getMessage() . PHP_EOL);
    exit(1);
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        version    VARCHAR(191) NOT NULL PRIMARY KEY,
        applied_at DATETIME     NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

$files = glob($dir . '/*.sql') ?: [];
sort($files, SORT_STRING);   // numeric prefixes keep order

$applied = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$applied = array_flip($applied);

$statusOnly = in_array('--status', $argv, true);
$baseline   = in_array('--baseline', $argv, true);

if ($statusOnly) {
    printf("%-44s %s\n", 'MIGRATION', 'STATE');
    foreach ($files as $file) {
        $version = basename($file);
        printf("%-44s %s\n", $version, isset($applied[$version]) ? 'applied' : 'PENDING');
    }
    exit(0);
}

if ($baseline) {
    $mark = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version, applied_at) VALUES (?, NOW())');
    $n = 0;
    foreach ($files as $file) {
        $version = basename($file);
        if (!isset($applied[$version])) {
            $mark->execute([$version]);
            echo "baselined {$version}" . PHP_EOL;
            $n++;
        }
    }
    echo $n === 0 ? "Nothing to baseline." . PHP_EOL : "Baselined {$n} file(s) without executing." . PHP_EOL;
    exit(0);
}

$ran = 0;
foreach ($files as $file) {
    $version = basename($file);
    if (isset($applied[$version])) {
        continue;
    }

    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "Cannot read {$version}" . PHP_EOL);
        exit(1);
    }

    echo "applying {$version} ... ";
    try {
        foreach (splitStatements($sql) as $statement) {
            $pdo->exec($statement);
        }
        $pdo->prepare('INSERT INTO schema_migrations (version, applied_at) VALUES (?, NOW())')
            ->execute([$version]);
        echo 'ok' . PHP_EOL;
        $ran++;
    } catch (PDOException $e) {
        echo 'FAILED' . PHP_EOL;
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        fwrite(STDERR, "Stopped at {$version}. Earlier migrations stay applied." . PHP_EOL);
        exit(1);
    }
}

echo $ran === 0 ? "Already up to date." . PHP_EOL : "Applied {$ran} migration(s)." . PHP_EOL;

/**
 * Split a .sql file into statements.
 * Drops full-line `--` comments and blank chunks. Good enough for DDL/DML;
 * do not use semicolons inside string literals or stored procedures here.
 */
function splitStatements(string $sql): array
{
    $lines = preg_split('/\R/', $sql);
    $kept  = [];
    foreach ($lines as $line) {
        if (preg_match('/^\s*--/', $line)) {
            continue;
        }
        $kept[] = $line;
    }

    $out = [];
    foreach (explode(';', implode("\n", $kept)) as $chunk) {
        $chunk = trim($chunk);
        if ($chunk !== '') {
            $out[] = $chunk;
        }
    }
    return $out;
}
