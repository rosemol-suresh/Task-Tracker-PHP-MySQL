<?php
// api/worked_today.php

require_once '../vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

require_once '../config/db.php';
require_once '../includes/functions.php';

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Get and validate the JWT from the header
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
    $today_date = date('Y-m-d');

    $sql = "SELECT SUM(TIMESTAMPDIFF(SECOND, start_time, end_time)) as total_seconds 
            FROM time_entries 
            WHERE user_id = ? AND DATE(start_time) = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $user_id, $today_date);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $total_seconds = $result['total_seconds'] ?? 0;

    echo json_encode(['total_seconds' => $total_seconds]);

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Access denied. Invalid token."]);
}
?>