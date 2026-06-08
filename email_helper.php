<?php
/**
 * Email Helper Functions
 */

require_once __DIR__ . '/email_config.php';
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Send reservation confirmation email
 */
function send_reservation_confirmation($recipient_email, $recipient_name, $res_date, $res_time, $guests, $res_id) {
    try {
        if (!filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $res_info = date('d M Y', strtotime($res_date)) . ' at ' . date('g:i A', strtotime($res_time));
        $subject = "Reservation Received - Confirmation Pending";
        $body = "
            <html>
            <body style='font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px;'>
                <div style='max-width: 600px; background: white; padding: 30px; border-radius: 8px; margin: 0 auto;'>
                    <h2 style='color: #c5a059;'>Hello {$recipient_name},</h2>
                    <p>Thank you for booking with <strong>The Golden Fork</strong>!</p>
                    
                    <h3 style='color: #333;'>Reservation Details:</h3>
                    <ul style='background: #f9f9f9; padding: 15px; border-left: 4px solid #c5a059;'>
                        <li><strong>Date & Time:</strong> {$res_info}</li>
                        <li><strong>Number of Guests:</strong> {$guests}</li>
                        <li><strong>Reservation ID:</strong> #{$res_id}</li>
                    </ul>
                    
                    <p style='color: #666; font-size: 14px;'>Your reservation is currently <strong>pending confirmation</strong>. We will review your request and send you a confirmation email within 2-3 working days.</p>
                    
                    <p>If you have any questions, please contact us at <strong>+1 234 567 890</strong> or reply to this email.</p>
                    
                    <p>We look forward to serving you!</p>
                    <p style='color: #999; font-size: 12px; border-top: 1px solid #ddd; padding-top: 20px; margin-top: 20px;'>
                        The Golden Fork | 123 Gourmet Street, Foodie City
                    </p>
                </div>
            </body>
            </html>
        ";

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = EMAIL_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = EMAIL_USERNAME;
        $mail->Password = EMAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = EMAIL_PORT;

        $mail->setFrom(EMAIL_FROM_ADDRESS, EMAIL_FROM_NAME);
        $mail->addAddress($recipient_email, $recipient_name);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        return $mail->send();
    } catch (Exception $e) {
        // Fallback to PHP mail() function
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: " . EMAIL_FROM_NAME . " <" . EMAIL_FROM_ADDRESS . ">\r\n";
        return @mail($recipient_email, $subject, $body, $headers);
    }
}

/**
 * Send reservation status update email
 */
function send_status_update_email($recipient_email, $recipient_name, $res_date, $res_time, $status, $reject_reason = '') {
    try {
        if (!filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $res_info = date('d M Y', strtotime($res_date)) . ' at ' . date('g:i A', strtotime($res_time));

        if ($status === 'Confirmed') {
            $subject = "Your Reservation is Confirmed!";
            $message = "<p style='color: #1b4d2e; font-size: 16px;'><strong>✓ Your booking for {$res_info} is confirmed!</strong></p>";
        } elseif ($status === 'Rejected') {
            $subject = "Reservation Unable to Be Fulfilled";
            $message = "<p style='color: #4d1b1b; font-size: 16px;'><strong>✗ We're unable to fulfill your booking for {$res_info}.</strong></p>";
            if (!empty($reject_reason)) {
                $message .= "<p style='background: #fff3cd; padding: 10px; border-left: 4px solid #ffc107;'><strong>Reason:</strong><br>" . nl2br(htmlspecialchars($reject_reason)) . "</p>";
            }
        } else {
            return false;
        }

        $body = "
            <html>
            <body style='font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px;'>
                <div style='max-width: 600px; background: white; padding: 30px; border-radius: 8px; margin: 0 auto;'>
                    <h2 style='color: #c5a059;'>Hello {$recipient_name},</h2>
                    {$message}
                    <p>If you have any questions, please don't hesitate to contact us.</p>
                    <p style='color: #999; font-size: 12px; border-top: 1px solid #ddd; padding-top: 20px; margin-top: 20px;'>
                        The Golden Fork | +1 234 567 890
                    </p>
                </div>
            </body>
            </html>
        ";

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = EMAIL_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = EMAIL_USERNAME;
        $mail->Password = EMAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = EMAIL_PORT;

        $mail->setFrom(EMAIL_FROM_ADDRESS, EMAIL_FROM_NAME);
        $mail->addAddress($recipient_email, $recipient_name);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        return $mail->send();
    } catch (Exception $e) {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: " . EMAIL_FROM_NAME . " <" . EMAIL_FROM_ADDRESS . ">\r\n";
        return @mail($recipient_email, $subject, $body, $headers);
    }
}

?>
