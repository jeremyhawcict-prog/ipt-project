<?php
/**
 * MediQueue — PHPMailer Wrapper
 *
 * Downloads needed: Place these 3 files in /mediqueue/vendor/phpmailer/
 *   1. PHPMailer.php    — https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/PHPMailer.php
 *   2. SMTP.php         — https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/SMTP.php
 *   3. Exception.php    — https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/Exception.php
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/phpmailer/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/SMTP.php';

require_once __DIR__ . '/config.php';

/**
 * Send an HTML email via SMTP using PHPMailer.
 *
 * @param string $to       Recipient email address
 * @param string $toName   Recipient name
 * @param string $subject  Email subject line
 * @param string $htmlBody Full HTML email body
 * @return bool True on success, false on failure
 */
function sendMediQueueEmail(string $to, string $toName, string $subject, string $htmlBody): bool
{
    // Skip if mail credentials aren't configured
    if (empty(MAIL_USER) || empty(MAIL_PASS)) {
        error_log('[MediQueue Mailer] MAIL_USER or MAIL_PASS not configured. Email not sent to: ' . $to);
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        // ---- SMTP Configuration ----
        $mail->isSMTP();
        $mail->SMTPAuth   = true;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        
        // Use configuration from config.php (which loads from .env)
        $mail->Host       = MAIL_HOST;
        $mail->Port       = MAIL_PORT;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;

        // ---- Sender / Recipient ----
        $mail->setFrom(MAIL_USER, MAIL_FROM_NAME);
        $mail->addAddress($to, $toName);
        $mail->addReplyTo(MAIL_USER, MAIL_FROM_NAME);

        // ---- Content ----
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;

        // Plain-text fallback (strip HTML tags)
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody));

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log('[MediQueue Mailer] Failed to send email to ' . $to . ': ' . $mail->ErrorInfo);
        return false;
    }
}
?>
