<?php
/** Optional PHPMailer bridge; SMTP secrets are read from environment variables only. */
class FacultyEmailNotifier
{
    public static function send($address, $name, $subject, $body)
    {
        $address = trim((string)$address);
        if ($address === '' || !filter_var($address, FILTER_VALIDATE_EMAIL)) return false;
        $host = getenv('RMIS_SMTP_HOST'); $from = getenv('RMIS_SMTP_FROM');
        if (!$host || !$from || !filter_var($from, FILTER_VALIDATE_EMAIL)) { error_log('Faculty email skipped: SMTP configuration is unavailable.'); return false; }
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!is_file($autoload)) { error_log('Faculty email skipped: Composer autoload is unavailable.'); return false; }
        require_once $autoload;
        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) { error_log('Faculty email skipped: PHPMailer is not installed.'); return false; }
        try {
            $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mailer->isSMTP(); $mailer->Host = $host; $mailer->Port = (int)(getenv('RMIS_SMTP_PORT') ?: 587);
            $mailer->SMTPAuth = true; $mailer->Username = (string)getenv('RMIS_SMTP_USERNAME'); $mailer->Password = (string)getenv('RMIS_SMTP_PASSWORD');
            $mailer->SMTPSecure = getenv('RMIS_SMTP_ENCRYPTION') ?: \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mailer->setFrom($from, getenv('RMIS_SMTP_FROM_NAME') ?: 'ERMIS'); $mailer->addAddress($address, $name);
            $mailer->isHTML(true); $mailer->Subject = $subject; $mailer->Body = nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8')); $mailer->AltBody = $body;
            $mailer->send(); return true;
        } catch (Throwable $e) { error_log('Faculty email failed: ' . $e->getMessage()); return false; }
    }
}
