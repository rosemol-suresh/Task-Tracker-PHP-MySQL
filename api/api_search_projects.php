<?php
// api_search_projects.php

// This file is an API endpoint. It only returns data in JSON format.

// 1. Initialize session and check for logged-in user
require_once '../config/session.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    // If not logged in, send an unauthorized error and stop
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['error' => 'User not authenticated']);
    exit;
}

// 2. Include database connection
require_once '../config/db.php';

// 3. Get user ID and search term from the request
$user_id = $_SESSION['id'];
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

// 4. Prepare the database query to find matching projects
$projects = [];
$sql = "SELECT p.id, p.name, COUNT(t.id) AS todo_count 
        FROM projects p 
        LEFT JOIN todos t ON p.id = t.project_id
        WHERE p.user_id = ? AND p.name LIKE ?
        GROUP BY p.id, p.name 
        ORDER BY p.created_at ASC";

if ($stmt = $conn->prepare($sql)) {
    $like_search_term = "%" . $search_term . "%";
    $stmt->bind_param("is", $user_id, $like_search_term);
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $row['name'] = htmlspecialchars($row['name']);
            $projects[] = $row;
        }
    }
    $stmt->close();
}
$conn->close();

// 5. Send the result back as JSON
header('Content-Type: application/json');
echo json_encode($projects);
exit();
?>
