<?php
require_once __DIR__ . '/../vendor/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../vendor/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Helper function to send email via PHPMailer
 * 
 * @param string $to Email address of recipient
 * @param string $subject Subject of the email
 * @param string $body HTML body of the email
 * @return bool True if sent, False if error
 */
function send_email($to, $subject, $body) {
    // You should put your actual SMTP credentials here later, or load from DB settings
    $smtp_host = 'smtp.gmail.com';
    $smtp_user = 'bestromario123@gmail.com';
    $smtp_pass = 'jbbm pgrs thfc ipjk'; // Use App Password, not real password
    $smtp_port = 587;
    $from_name = 'AmbaGym System';

    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = $smtp_host;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp_user;
        $mail->Password   = $smtp_pass;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $smtp_port;

        // Configuration
        $mail->setFrom($smtp_user, $from_name);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags(str_replace('<br>', "\n", $body));

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
