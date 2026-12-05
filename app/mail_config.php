<?php
// app/mail_config.php — gitignore the credentials file, not this one

// phpdotenv v5 loads .env into $_ENV, not into the process environment, so
// getenv() alone silently misses every .env value. Read $_ENV first, then fall
// back to a real environment variable — which is what Apache SetEnv or a
// systemd unit gives you.
$mailEnv = static function (string $key, ?string $default = null): ?string {
    $value = $_ENV[$key] ?? getenv($key);
    return ($value === false || $value === null || $value === '') ? $default : (string) $value;
};

return [
    // 'log' = XAMPP/dev: emails written to storage/mail_outbox/ as HTML files
    // 'smtp' = production: send for real via PHPMailer
    // Driven by MAIL_DRIVER because a literal here is a launch trap: production
    // would inherit 'log' from the repo and quietly keep writing invitations and
    // Secret Santa assignments to disk instead of sending them.
    'driver' => $mailEnv('MAIL_DRIVER', 'log'),

    'log' => [
        'outbox' => dirname(__DIR__) . '/storage/mail_outbox',
    ],

    'smtp' => [
        'host'       => $mailEnv('MAIL_HOST', 'smtp.yourhost.com'),  // prod: the host's own SMTP relay, not Gmail
        'port'       => (int) $mailEnv('MAIL_PORT', '587'),
        'encryption' => $mailEnv('MAIL_ENCRYPTION', 'tls'),          // 'tls' (587) or 'ssl' (465)
        'username'   => $mailEnv('MAIL_USER'),                       // set in .env on the server
        'password'   => $mailEnv('MAIL_PASS'),
        'from_email' => $mailEnv('MAIL_FROM'),
        'from_name'  => $mailEnv('MAIL_FROM_NAME', 'Wishlet'),
    ],
];