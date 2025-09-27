<?php
// api/api_get_task_summary.php

// This endpoint calculates the total time logged for a specific project/task for the current day.
// It serves as the "source of truth" for the Chrome Extension's timer.

header('Content-Type: application/json');
require_once '../config/session.php';
require_once '../config/db.php';

// --- Authentication ---
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'User not authenticated.']);
    exit;
}
$user_id = $_SESSION['id'];

// --- Input Processing ---
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$todo_id = isset($_GET['todo_id']) && !empty($_GET['todo_id']) ? (int)$_GET['todo_id'] : null;

if ($project_id === 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Project ID is required.']);
    exit;
}

// --- Database Query ---
$total_seconds = 0;

// This query sums up all time entries for the given project (and optionally to-do)
// that were created TODAY.
$sql = "SELECT SUM(TIMESTAMPDIFF(SECOND, start_time, end_time)) as total_seconds 
        FROM time_entries 
        WHERE user_id = ? 
        AND project_id = ? 
        AND (todo_id = ? OR (? IS NULL AND todo_id IS NULL))
        AND DATE(start_time) = CURDATE()";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("iiii", $user_id, $project_id, $todo_id, $todo_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    if ($result && $result['total_seconds']) {
        $total_seconds = (int)$result['total_seconds'];
    }
    $stmt->close();
}
$conn->close();

// --- Response ---
// Send the calculated total back to the extension.
echo json_encode(['total_seconds_today' => $total_seconds]);
exit;
