<?php
// api/api_search_todos.php

// This file is an API endpoint for searching to-dos.

// 1. Initialize session and check for logged-in user
require_once '../config/session.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['error' => 'User not authenticated']);
    exit;
}

// 2. Include database connection
require_once '../config/db.php';

// 3. Get user ID, project ID, and search term from the request
$user_id = $_SESSION['id'];
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($project_id === 0) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Project ID is required']);
    exit;
}

// 4. Prepare the database query to find matching to-dos
$todos = [];
$sql = "SELECT id, description, status, created_at 
        FROM todos 
        WHERE user_id = ? AND project_id = ? AND description LIKE ?
        ORDER BY created_at ASC";

if ($stmt = $conn->prepare($sql)) {
    $like_search_term = "%" . $search_term . "%";
    $stmt->bind_param("iis", $user_id, $project_id, $like_search_term);
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Sanitize output for security before adding to the array
            $row['description'] = htmlspecialchars($row['description']);
            $row['created_at_formatted'] = date("D, M j, Y", strtotime($row['created_at']));
            $row['status_formatted'] = ucfirst($row['status']);
            $row['status_class'] = ($row['status'] == 'completed') ? 'bg-success' : 'bg-warning';
            $todos[] = $row;
        }
    }
    $stmt->close();
}
$conn->close();

// 5. Send the result back as JSON
header('Content-Type: application/json');
echo json_encode($todos);
exit();
?>
