<?php
// api/time-entries.php

require_once '../vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

require_once '../config/db.php';

// Set headers
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// 1. Get and validate the JWT
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
$jwt = null;
if ($authHeader) {
    list($jwt) = sscanf($authHeader, 'Bearer %s');
}
if (!$jwt) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Access denied."]);
    exit;
}

try {
    $decoded = JWT::decode($jwt, new Key(JWT_SECRET_KEY, 'HS256'));
    $user_id = $decoded->data->id;

    $data = json_decode(file_get_contents("php://input"));

    if (
        !isset($data->project_id) ||
        !isset($data->start_time) ||
        !isset($data->end_time) ||
        !isset($data->activity_percent) ||
        !isset($data->idle_percent) // <-- New validation
    ) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Incomplete data provided."]);
        exit;
    }

    $project_id = (int)$data->project_id;
    $todo_id = isset($data->todo_id) && !empty($data->todo_id) ? (int)$data->todo_id : null; 
    $start_time = $data->start_time;
    $end_time = $data->end_time;
    $activity_percent = (int)$data->activity_percent;
    $idle_percent = (int)$data->idle_percent; // <-- New variable
    $manual_percent = 0; 

    // THE FIX: Updated SQL to include idle_percent
    $sql = "INSERT INTO time_entries (user_id, project_id, todo_id, start_time, end_time, activity_percent, idle_percent, manual_percent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    if ($stmt = $conn->prepare($sql)) {
        // Updated binding to include the new integer for idle_percent
        $stmt->bind_param("iiissiii", $user_id, $project_id, $todo_id, $start_time, $end_time, $activity_percent, $idle_percent, $manual_percent);
        
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(["status" => "success", "message" => "Time entry created successfully."]);
        } else {
            throw new Exception("Failed to save time entry.");
        }
        $stmt->close();
    } else {
        throw new Exception("Database query preparation failed.");
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error", 
        "message" => "An error occurred.",
        "error" => $e->getMessage()
    ]);
}

$conn->close();
?>