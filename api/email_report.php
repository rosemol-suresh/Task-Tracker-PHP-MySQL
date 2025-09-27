<?php

require_once '../config/session.php';
require_once '../vendor/autoload.php'; // This is the only require needed for libraries

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;


header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_POST['reportData']) || !isset($_POST['recipient'])) {
    echo json_encode(['success' => false, 'message' => 'Missing report data or recipient email.']);
    exit;
}

$reportData = json_decode($_POST['reportData'], true);
$recipient = filter_var($_POST['recipient'], FILTER_VALIDATE_EMAIL);

if (!$recipient) {
    echo json_encode(['success' => false, 'message' => 'Invalid recipient email address.']);
    exit;
}
if (!$reportData) {
    echo json_encode(['success' => false, 'message' => 'Invalid report data format.']);
    exit;
}

// Generate CSV content
$stream = fopen('php://memory', 'w+');
fputcsv($stream, ['Project', 'Task', 'Duration']);
if (isset($reportData['projects'])) {
    foreach ($reportData['projects'] as $projectName => $project) {
        if (isset($project['tasks']) && is_array($project['tasks'])) {
            foreach ($project['tasks'] as $taskName => $duration) {
                fputcsv($stream, [$projectName, $taskName, $duration]);
            }
        }
    }
}
fputcsv($stream, ['', 'Grand Total', $reportData['grand_total'] ?? '0:00:00']);
rewind($stream);
$csv = stream_get_contents($stream);
fclose($stream);

$mail = new PHPMailer(true);
try {  
    // --- CONFIGURE YOUR SMTP SETTINGS HERE ---
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'rosemol724@gmail.com'; // Your SMTP username
    $mail->Password   = 'glbq oklg sfpa nxcy';      // Your 16-character App Password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $firstName = $_SESSION['first_name'] ?? 'User'; // Use 'first_name'
    $lastName = $_SESSION['last_name'] ?? ''; // Use 'last_name'

    $mail->setFrom('rosemol724@gmail.com', 'Task Tracker Reports');
    $mail->addAddress($recipient);
    $mail->addStringAttachment($csv, 'report-' . date('d-m-Y') . '.csv');

    $mail->isHTML(true);
    $mail->Subject = 'Daily Work Report - ' . $firstName . " " . $lastName . " - " .date('d-m-Y');
    $mail->Body    = 'Hello,<br><br>Please find my daily work report attached.<br><br>Thank you,<br>The Task Tracker Team';

    $mail->send();
    echo json_encode(['success' => true, 'message' => 'Report has been sent successfully.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => "Email could not be sent. Mailer Error: {$mail->ErrorInfo}"]);
}

