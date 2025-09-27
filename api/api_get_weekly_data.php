<?php
// api/api_get_weekly_data.php

require_once '../config/session.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['error' => 'User not authenticated']);
    exit;
}

require_once '../config/db.php';
require_once '../includes/functions.php'; // For format_duration

$user_id = $_SESSION['id'];
$start_date = isset($_GET['start']) ? $_GET['start'] : null;
$end_date = isset($_GET['end']) ? $_GET['end'] : null;

if (!$start_date || !$end_date) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Start and end dates are required']);
    exit;
}

$weekly_data = [];
$sql = "SELECT p.name as project_name, 
               DATE(te.start_time) as entry_date, 
               SUM(TIMESTAMPDIFF(SECOND, te.start_time, te.end_time)) as total_seconds
        FROM time_entries te
        JOIN projects p ON te.project_id = p.id
        WHERE te.user_id = ? AND DATE(te.start_time) BETWEEN ? AND ?
        GROUP BY p.name, DATE(te.start_time)
        ORDER BY p.name, entry_date";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $project_name = htmlspecialchars($row['project_name']);
        if (!isset($weekly_data[$project_name])) {
            $weekly_data[$project_name] = [];
        }
        // Format the duration into H:i:s as expected by the JS
        $weekly_data[$project_name][$row['entry_date']] = format_duration($row['total_seconds']);
    }
    $stmt->close();
}
$conn->close();

header('Content-Type: application/json');
echo json_encode($weekly_data);
exit();