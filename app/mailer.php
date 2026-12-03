<?php
// app/mailer.php — single mail API: same call in dev and prod

if (!function_exists('send_mail')) {
    /**
     * Send an email. Returns true on success (or logs to outbox in dev).
     * $to: recipient address, $toName: display name (optional)
     */
    function send_mail(string $to, string $toName, string $subject, string $htmlBody): bool
    {
        static $config = null;
        if ($config === null) {
            $config = require __DIR__ . '/mail_config.php';
        }

        if ($config['driver'] === 'log') {
            // DEV: write the email as an HTML file, no server involved
            $dir = $config['log']['outbox'];
            if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
                // Previously this returned true regardless: on a box where the
                // outbox isn't writable (Linux, wrong owner) every email vanished
                // while the UI cheerfully said "we sent you a link".
                error_log("send_mail: cannot create outbox {$dir}");
                return false;
            }
            // Timestamp alone is not unique: a batch of invitations goes out
            // within the same second and shares a subject, so every write hit the
            // same path and each overwrote the last — a batch of five looked like
            // one email in the outbox. The random suffix keeps them distinct.
            $slug = preg_replace('/[^a-z0-9]+/i', '_', $subject);
            $file = $dir . '/' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '_' . $slug . '.html';
            $written = file_put_contents($file,
                "<!-- To: {$to} ({$toName}) -->\n" .
                "<!-- Subject: {$subject} -->\n" .
                "<h2 style='font-family:sans-serif'>To: " . htmlspecialchars($to) . "</h2>\n" .
                "<h3 style='font-family:sans-serif'>Subject: " . htmlspecialchars($subject) . "</h3>\n" .
                "<hr>" . $htmlBody);

            if ($written === false) {
                error_log("send_mail: cannot write {$file}");
                return false;
            }
            return true;
        }

        // PROD: PHPMailer over SMTP
        $c  = $config['smtp'];
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $c['host'];
            $mail->Port       = $c['port'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $c['username'];
            $mail->Password   = $c['password'];
            $mail->SMTPSecure = $c['encryption'] === 'ssl' ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet    = 'UTF-8';
            $mail->setFrom($c['from_email'], $c['from_name']);
            $mail->addAddress($to, $toName);
            $mail->Subject = $subject;
            $mail->isHTML(true);
            $mail->Body    = $htmlBody;
            return $mail->send();
        } catch (\Throwable $e) {
            error_log('send_mail failed: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('mail_driver')) {
    /**
     * Which mail driver is active: 'log' (dev, writes to storage/mail_outbox/)
     * or 'smtp' (prod). Lets a view show a dev hint without leaking a token,
     * and without needing an APP_ENV constant that doesn't exist yet.
     */
    function mail_driver(): string
    {
        static $driver = null;
        if ($driver === null) {
            $config = require __DIR__ . '/mail_config.php';
            $driver = (string) ($config['driver'] ?? 'log');
        }
        return $driver;
    }
}
