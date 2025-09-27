<?php
// api/api_get_projects.php

require_once '../config/session.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['error' => 'User not authenticated']);
    exit;
}

require_once '../config/db.php';

$user_id = $_SESSION['id'];
$projects = [];

$sql = "SELECT id, name FROM projects WHERE user_id = ? ORDER BY name ASC";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $row['name'] = htmlspecialchars($row['name']);
        $projects[] = $row;
    }
    $stmt->close();
}
$conn->close();

header('Content-Type: application/json');
echo json_encode($projects);
exit();
?>
