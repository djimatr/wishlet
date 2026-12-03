<?php
// app/mail_config.php — gitignore the credentials file, not this one

return [
    // 'log' = XAMPP/dev: emails written to storage/mail_outbox/ as HTML files
    // 'smtp' = production: send for real via PHPMailer
    'driver' => 'log',

    'log' => [
        'outbox' => dirname(__DIR__) . '/storage/mail_outbox',
    ],

    'smtp' => [
        'host'       => getenv('MAIL_HOST') ?: 'smtp.yourhost.com',  // prod: the host's own SMTP relay, not Gmail
        'port'       => 587,
        'encryption' => 'tls',              // 'tls' (587) or 'ssl' (465)
        'username'   => getenv('MAIL_USER'),   // set in production env / .htaccess
        'password'   => getenv('MAIL_PASS'),
        'from_email' => getenv('MAIL_FROM'),
        'from_name'  => 'Wishlet',
    ],
];