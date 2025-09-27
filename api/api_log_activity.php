<?php
// api/api_log_activity.php

header('Content-Type: application/json');
require_once '../config/session.php';
require_once '../config/db.php';

// 1. --- Authentication ---
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'User not authenticated.']);
    exit;
}
$user_id = $_SESSION['id'];

// 2. --- Input Processing ---
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input.']);
    exit;
}

$project_id = $input['projectId'] ?? null;
$todo_id = $input['todoId'] ?? null;
$start_time = $input['startTime'] ?? null;
$end_time = $input['endTime'] ?? null;
$activity_percent = $input['activityPercent'] ?? 0;
$manual_percent = $input['manual_percent'] ?? 0;
$idle_percent = 100 - $activity_percent - $manual_percent;
if ($idle_percent < 0) $idle_percent = 0; // Ensure it's not negative

$entry_id = $input['entryId'] ?? null;

if (!$project_id || !$start_time || !$end_time) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required fields.']);
    exit;
}

// 3. --- Database Logic: INSERT or UPDATE ---
if ($entry_id) {
    // *** THE FIX IS HERE ***
    // The query now directly SETS the activity percent instead of averaging it.
    // This ensures the final activity state is always recorded correctly.
    $sql = "UPDATE time_entries 
            SET end_time = ?, activity_percent = ?, idle_percent = ?, manual_percent = ?
            WHERE id = ? AND user_id = ?";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("siiiii", $end_time, $activity_percent, $idle_percent, $manual_percent, $entry_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }
} else {
    // INSERT logic remains correct.
    $sql = "INSERT INTO time_entries (user_id, project_id, todo_id, start_time, end_time, activity_percent, idle_percent, manual_percent) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("iiisssii", $user_id, $project_id, $todo_id, $start_time, $end_time, $activity_percent, $idle_percent, $manual_percent);
        $stmt->execute();
        $entry_id = $stmt->insert_id;
        $stmt->close();
    }
}

$conn->close();

// 4. --- Response ---
echo json_encode(['success' => true, 'entryId' => $entry_id]);
exit;

