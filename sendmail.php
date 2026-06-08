<?php
include('db_config.php');
include('email_config.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
$reject_reason = trim($_POST['reject_reason'] ?? $_GET['reject_reason'] ?? '');

if (!in_array($action, ['confirm', 'reject', 'reminder']) || $id <= 0) {
    header('Location: admin.php?view=reservations&msg=' . urlencode('Invalid request.'));
    exit();
}

$status = null;
if ($action === 'confirm') {
    $status = 'Confirmed';
} elseif ($action === 'reject') {
    $status = 'Rejected';
}

$stmt = mysqli_prepare($conn, 'SELECT name, email, res_date, res_time FROM reservations WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    header('Location: admin.php?view=reservations&msg=' . urlencode('Reservation not found.'));
    exit();
}

if ($status !== null) {
    if ($action === 'reject') {
        $update = mysqli_prepare($conn, 'UPDATE reservations SET status = ?, reject_reason = ? WHERE id = ?');
        mysqli_stmt_bind_param($update, 'ssi', $status, $reject_reason, $id);
    } else {
        $update = mysqli_prepare($conn, 'UPDATE reservations SET status = ? WHERE id = ?');
        mysqli_stmt_bind_param($update, 'si', $status, $id);
    }
    mysqli_stmt_execute($update);
}

$res_info = date('d M Y', strtotime($user['res_date'])) . ' at ' . date('h:i A', strtotime($user['res_time']));
$recipient_email = $user['email'];
$recipient_name = $user['name'];

if ($action === 'confirm') {
    $subject = 'Reservation Confirmed!';
    $body = "<h2>Hello {$recipient_name},</h2><p>Your booking for <b>{$res_info}</b> is confirmed.</p>";
} elseif ($action === 'reject') {
    $subject = 'Reservation Rejected';
    $reason_html = '';
    if ($reject_reason !== '') {
        $safe_reason = nl2br(htmlspecialchars($reject_reason, ENT_QUOTES));
        $reason_html = "<p><b>Reason:</b><br>{$safe_reason}</p>";
    }
    $body = "<h2>Hello {$recipient_name},</h2><p>Sorry, we cannot fulfill your booking for <b>{$res_info}</b>.</p>{$reason_html}";
} else {
    $subject = 'Reservation Reminder';
    $body = "<h2>Hello {$recipient_name},</h2><p>This is a friendly reminder for your reservation on <b>{$res_info}</b>.</p><p>We look forward to serving you at The Golden Fork.</p>";
}

$sent = false;

if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = EMAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = EMAIL_USERNAME;
        $mail->Password   = EMAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = EMAIL_PORT;

        $mail->setFrom(EMAIL_FROM_ADDRESS, EMAIL_FROM_NAME);
        $mail->addAddress($recipient_email, $recipient_name);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();
        $sent = true;
    } catch (Exception $e) {
        $sent = false;
    }
}

if (!$sent) {
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: " . EMAIL_FROM_NAME . " <" . EMAIL_FROM_ADDRESS . ">\r\n";
    $sent = @mail($recipient_email, $subject, $body, $headers);
}

if ($sent) {
    if ($action === 'reminder') {
        header('Location: admin.php?view=reservations&msg=' . urlencode('Reminder email sent successfully.'));
    } else {
        header('Location: admin.php?view=reservations&msg=' . urlencode('Status updated and email sent successfully.'));
    }
} else {
    if ($action === 'reminder') {
        header('Location: admin.php?view=reservations&msg=' . urlencode('Reminder could not be sent.'));
    } else {
        header('Location: admin.php?view=reservations&msg=' . urlencode('Status updated, but email could not be sent.'));
    }
}
exit();
?>