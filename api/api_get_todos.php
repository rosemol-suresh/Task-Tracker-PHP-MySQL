<?php
// api/api_get_todos.php

require_once '../vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

require_once '../config/db.php';
require_once '../config/session.php'; // Ensure session handling is included

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(204);
    exit;
}

// --- DUAL AUTHENTICATION LOGIC ---
$user_id = null;

// 1. First, try to authenticate via session (for the web app)
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    $user_id = $_SESSION['id'];
} else {
    // 2. If no session, try to authenticate via JWT (for the desktop app)
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
    if ($authHeader) {
        list($jwt) = sscanf($authHeader, 'Bearer %s');
        if ($jwt) {
            try {
                // 
                $decoded = JWT::decode($jwt, new Key(JWT_SECRET_KEY, 'HS256'));
                $user_id = $decoded->data->id;
            } catch (Exception $e) {
                // Invalid token, do nothing, user_id will remain null
            }
        }
    }
}

// 3. If user_id is still null after both checks, deny access.
if ($user_id === null) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Authentication failed."]);
    exit;
}
// --- END DUAL AUTHENTICATION ---


// Get the project_id from the URL query string
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
if ($project_id === 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Project ID is required']);
    exit;
}

// Fetch the to-dos from the database using the authenticated user's ID
$todos = [];
$sql = "SELECT id, description FROM todos WHERE user_id = ? AND project_id = ? AND status = 'active' ORDER BY created_at ASC";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("ii", $user_id, $project_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $row['description'] = htmlspecialchars($row['description']);
        $todos[] = $row;
    }
    $stmt->close();
}
$conn->close();

// Return the result
http_response_code(200);
echo json_encode($todos);