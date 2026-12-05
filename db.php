<?php
// db.php
require_once __DIR__ . '/vendor/autoload.php';

/**
 * Point at the .env lines phpdotenv will reject, without printing their values
 * (a password must not end up in the error log). Returns '' when nothing looks
 * wrong, which is the normal case — then the parse error is something subtler.
 *
 * Declared before the try/catch on purpose: a conditional function definition is
 * only bound when execution reaches it, so calling it from the catch below would
 * be a fatal "undefined function" — which is how this first went wrong.
 */
if (!function_exists('env_lint')) {
    function env_lint(string $path): string
    {
        if (!is_file($path)) {
            return '';
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES) ?: [];
        $bad   = [];

        foreach ($lines as $index => $line) {
            $number = $index + 1;
            $text   = trim($line);

            if ($text === '' || str_starts_with($text, '#')) {
                continue;
            }

            if (!str_contains($text, '=')) {
                $bad[] = "line {$number} has no '='";
                continue;
            }

            [$key, $value] = explode('=', $text, 2);
            $key   = trim($key);
            $value = trim($value);

            if ($key === '' || preg_match('/\s/', $key) === 1) {
                $bad[] = "line {$number} has a broken key (no spaces allowed)";
                continue;
            }

            if ($value === '') {
                continue;
            }

            // phpdotenv has no statement terminator: ';' is part of the value,
            // and after a closing quote it is an outright syntax error.
            if (str_ends_with($value, ';')) {
                $bad[] = "line {$number} ends with ';' — remove it";
                continue;
            }

            if (substr_count($value, '"') % 2 === 1 || substr_count($value, "'") % 2 === 1) {
                $bad[] = "line {$number} has an unbalanced quote";
                continue;
            }

            if (str_starts_with($value, '"') && !str_ends_with($value, '"')) {
                $bad[] = "line {$number} opens a quote it never closes";
            }
        }

        return $bad === [] ? '' : '.env: ' . implode('; ', $bad);
    }
}

// safeLoad() tolerates a MISSING .env, not a malformed one. A stray semicolon or
// an unbalanced quote throws InvalidFileException, and left uncaught that prints
// a stack trace with absolute paths to whoever opened the page. Catch it, name
// the offending line in the log, and show the visitor nothing.
try {
    Dotenv\Dotenv::createImmutable(__DIR__)->safeLoad();
} catch (Dotenv\Exception\InvalidFileException $e) {
    $hint = env_lint(__DIR__ . '/.env');

    error_log('Wishlet: .env could not be parsed — ' . $e->getMessage()
        . ($hint !== '' ? ' | ' . $hint : ''));

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Cannot read .env — the file is malformed.\n");
        if ($hint !== '') {
            fwrite(STDERR, $hint . "\n");
        }
        fwrite(STDERR, $e->getMessage() . "\n");
    } else {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Configuration error. The server log names the .env line at fault.\n";
    }
    exit(1);
}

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