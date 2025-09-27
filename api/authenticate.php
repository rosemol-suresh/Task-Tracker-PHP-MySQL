<?php
// api/authenticate.php

// Required for JWT library
require_once '../vendor/autoload.php';
use Firebase\JWT\JWT;

// Include database configuration
require_once '../config/db.php';

// Set headers for JSON response
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// 1. Get the posted data from the request body
$data = json_decode(file_get_contents("php://input"));

// 2. Validate input
if (empty($data->email) || empty($data->password)) {
    http_response_code(400); // Bad Request
    echo json_encode(["status" => "error", "message" => "Email and password are required."]);
    exit;
}

$email = $data->email;
$password = $data->password;

// 3. Find the user in the database
$sql = "SELECT id, first_name, password_hash FROM users WHERE email = ? AND status = 'active' LIMIT 1";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($id, $first_name, $hashed_password);
        $stmt->fetch();

        // 4. Verify the password
        if (password_verify($password, $hashed_password)) {
            // --- Credentials are valid, create the JWT ---

            $issuer_claim = "http://localhost/task-tracker"; // The issuer of the token
            $audience_claim = "http://localhost/task-tracker"; // The audience of the token
            $issuedat_claim = time(); // Issued at
            $expire_claim = $issuedat_claim + (60 * 60 * 24); // Expires in 24 hours

            $payload = [
                "iss" => $issuer_claim,
                "aud" => $audience_claim,
                "iat" => $issuedat_claim,
                "exp" => $expire_claim,
                "data" => [
                    "id" => $id,
                    "first_name" => $first_name,
                    "email" => $email
                ]
            ];

            // Generate the JWT
            $jwt = JWT::encode($payload, JWT_SECRET_KEY, 'HS256');

            http_response_code(200); // OK
            echo json_encode([
                "status" => "success",
                "message" => "Authentication successful.",
                "token" => $jwt
            ]);

        } else {
            // --- Invalid password ---
            http_response_code(401); // Unauthorized
            echo json_encode(["status" => "error", "message" => "Invalid email or password."]);
        }
    } else {
        // --- User not found ---
        http_response_code(401); // Unauthorized
        echo json_encode(["status" => "error", "message" => "Invalid email or password."]);
    }
    $stmt->close();
} else {
    // --- Database query failed ---
    http_response_code(500); // Internal Server Error
    echo json_encode(["status" => "error", "message" => "Oops! Something went wrong."]);
}

$conn->close();
?>