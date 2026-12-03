<?php
// db.php
require_once __DIR__ . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(__DIR__)->safeLoad();

// Timezone: PHP must agree with MySQL, or PHP-side date() drifts from the
// NOW()-written columns (claimed_at, deleted_at, created_at). XAMPP ships
// php.ini with date.timezone=Europe/Berlin while MySQL follows the OS zone,
// which put logged email filenames 6 hours in the future. Override with APP_TZ.
// Lives here because this is the one file every entry point (web + CLI) loads.
date_default_timezone_set($_ENV['APP_TZ'] ?? 'America/New_York');

// Connection settings come from .env, with the XAMPP dev values as defaults so
// nothing changes locally. A Linux box rarely has host/user/name identical to
// this machine, and a hardcoded 'wishlet' user is the first thing to break.
$host    = $_ENV['DB_HOST'] ?? '127.0.0.1';
$db      = $_ENV['DB_NAME'] ?? 'wishlet';
$user    = $_ENV['DB_USER'] ?? 'wishlet';
$pass    = $_ENV['DB_PASS'] ?? '';
$port    = $_ENV['DB_PORT'] ?? '3306';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;port=$port;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Log the error securely in production, show a friendly message here
    http_response_code(500);
    exit("Database connection failed.");
}