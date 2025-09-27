<?php
// api/api_get_dashboard_summary.php

require_once '../config/session.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['error' => 'User not authenticated']);
    exit;
}

require_once '../config/db.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['id'];
$today_date = date('Y-m-d');

$sql_today = "SELECT SUM(TIMESTAMPDIFF(SECOND, start_time, end_time)) as total_seconds FROM time_entries WHERE user_id = ? AND DATE(start_time) = ?";
$stmt_today = $conn->prepare($sql_today);
$stmt_today->bind_param("is", $user_id, $today_date);
$stmt_today->execute();
$result_today = $stmt_today->get_result()->fetch_assoc();
$worked_today_formatted = format_duration($result_today['total_seconds'] ?? 0);

$stmt_today->close();
$conn->close();

header('Content-Type: application/json');
echo json_encode(['worked_today' => $worked_today_formatted]);
exit();
?>
