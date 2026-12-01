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
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
            $file = $dir . '/' . date('Ymd_His') . '_' . preg_replace('/[^a-z0-9]+/i', '_', $subject) . '.html';
            file_put_contents($file,
                "<!-- To: {$to} ({$toName}) -->\n" .
                "<!-- Subject: {$subject} -->\n" .
                "<h2 style='font-family:sans-serif'>To: " . htmlspecialchars($to) . "</h2>\n" .
                "<h3 style='font-family:sans-serif'>Subject: " . htmlspecialchars($subject) . "</h3>\n" .
                "<hr>" . $htmlBody);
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