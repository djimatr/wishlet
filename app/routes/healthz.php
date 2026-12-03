<?php
// app/routes/healthz.php — GET /healthz (public, no auth)
//
// One page that answers "why is this box not working?" for the things that
// actually break a fresh Linux deploy: autoloader, database, mail outbox
// writability, PHP version, clock agreement, pending migrations.
//
// Public by design so it works before anyone can log in, but it only ever names
// checks and their ok/fail state. Versions, paths and DB users are shown to a
// signed-in user only — no free reconnaissance for strangers.
//
// Caveat worth knowing: if the database is unreachable, db.php aborts before the
// dispatcher runs, so this endpoint never executes. You get db.php's plain
// "Database connection failed." instead — which is itself the diagnosis.

$detailed = !empty($_SESSION['user_id']);
$checks   = [];
$failed   = false;   // critical: the app cannot work
$degraded = false;   // works, but something is off

// PHP version
$phpOk = version_compare(PHP_VERSION, '8.0.0', '>=');
$checks['php'] = ['ok' => $phpOk];
if ($detailed) {
    $checks['php']['version'] = PHP_VERSION;
}
if (!$phpOk) {
    $failed = true;
}

// Composer autoloader — gitignored, so the first thing missing on a fresh box
$vendor = is_file(dirname(__DIR__, 2) . '/vendor/autoload.php');
$checks['vendor'] = ['ok' => $vendor];
if (!$vendor) {
    $failed = true;
}

// Database (a stale connection is still worth catching)
try {
    $pdo->query('SELECT 1');
    $checks['db'] = ['ok' => true];
    if ($detailed) {
        $checks['db']['user'] = (string) $pdo->query('SELECT CURRENT_USER()')->fetchColumn();
    }
} catch (Throwable $e) {
    $checks['db'] = ['ok' => false];
    $failed = true;
}

// Mail driver, and whether the log outbox can actually be written
$mailConfig = require dirname(__DIR__) . '/mail_config.php';
$driver     = (string) $mailConfig['driver'];
$checks['mail'] = ['ok' => true];
if ($detailed) {
    $checks['mail']['driver'] = $driver;
}
if ($driver === 'log') {
    $outbox   = (string) $mailConfig['log']['outbox'];
    $writable = is_dir($outbox) ? is_writable($outbox) : is_writable(dirname($outbox));
    $checks['outbox'] = ['ok' => $writable];
    if ($detailed) {
        $checks['outbox']['path'] = $outbox;
    }
    if (!$writable) {
        $failed = true;   // every email would vanish, and the UI would claim success
    }
}

// PHP and MySQL must agree, or PHP-written dates drift from NOW() columns
try {
    $phpNow   = date('Y-m-d H:i');
    $mysqlNow = (string) $pdo->query('SELECT DATE_FORMAT(NOW(), "%Y-%m-%d %H:%i")')->fetchColumn();
    $clockOk  = abs(strtotime($phpNow) - strtotime($mysqlNow)) <= 120;
    $checks['clock'] = ['ok' => $clockOk];
    if ($detailed) {
        $checks['clock']['php']   = $phpNow;
        $checks['clock']['mysql'] = $mysqlNow;
    }
    if (!$clockOk) {
        $degraded = true;
    }
} catch (Throwable $e) {
    $checks['clock'] = ['ok' => false];
    $degraded = true;
}

// Pending migrations (informational — a test box may legitimately be behind)
try {
    $files   = glob(dirname(__DIR__, 2) . '/migrations/*.sql') ?: [];
    $applied = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
    $pending = count(array_diff(array_map('basename', $files), $applied));
} catch (Throwable $e) {
    $pending = count(glob(dirname(__DIR__, 2) . '/migrations/*.sql') ?: []);
}
$checks['migrations'] = ['ok' => $pending === 0];
if ($detailed || $pending > 0) {
    $checks['migrations']['pending'] = $pending;
}
if ($pending > 0) {
    $degraded = true;
}

http_response_code($failed ? 503 : 200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(
    ['status' => $failed ? 'fail' : ($degraded ? 'degraded' : 'ok'), 'checks' => $checks],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
), "\n";
