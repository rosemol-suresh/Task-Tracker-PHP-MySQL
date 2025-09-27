<?php
// api/projects.php

require_once '../vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

require_once '../config/db.php';

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");


// 1. Get the JWT from the Authorization header
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
$jwt = null;

if ($authHeader) {
    // The header is typically in the format "Bearer <token>"
    list($jwt) = sscanf($authHeader, 'Bearer %s');
}

if (!$jwt) {
    http_response_code(401); // Unauthorized
    echo json_encode(["status" => "error", "message" => "Access denied. No token provided."]);
    exit;
}

// 2. Try to decode and validate the token
try {
    // The Key object is the new way to specify the key in v6+ of the library
    $decoded = JWT::decode($jwt, new Key(JWT_SECRET_KEY, 'HS256'));

    // The token is valid, get the user ID from the payload
    $user_id = $decoded->data->id;

    // 3. Fetch projects for this user
    $projects = [];
    $sql = "SELECT id, name FROM projects WHERE user_id = ? ORDER BY name ASC";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $projects[] = $row;
        }
        $stmt->close();

        // 4. Return the projects as a JSON response
        http_response_code(200); // OK
        echo json_encode($projects);

    } else {
        throw new Exception("Database query failed.");
    }

} catch (Exception $e) {
    // 5. Handle invalid token or other errors
    http_response_code(401); // Unauthorized
    echo json_encode([
        "status" => "error", 
        "message" => "Access denied. Invalid token.",
        "error" => $e->getMessage() // Optional: for debugging
    ]);
}

$conn->close();
?>