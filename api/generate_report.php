<?php
require_once '../config/session.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['error' => 'User not authenticated']);
    exit;
}

$user_id = $_SESSION['id'];
$report_date = $_GET['date'] ?? date('Y-m-d');

$sql = "SELECT 
            p.name as project_name,
            COALESCE(t.description, 'General') as task_name,
            SUM(TIMESTAMPDIFF(SECOND, te.start_time, te.end_time)) as total_seconds
        FROM time_entries te
        JOIN projects p ON te.project_id = p.id
        LEFT JOIN todos t ON te.todo_id = t.id
        WHERE te.user_id = ? AND DATE(te.start_time) = ?
        GROUP BY p.name, task_name
        ORDER BY p.name, task_name";

$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $report_date);
$stmt->execute();
$result = $stmt->get_result();

$report = [
    'projects' => [],
    'grand_total_seconds' => 0
];

while ($row = $result->fetch_assoc()) {
    $projectName = $row['project_name'];
    $taskName = $row['task_name'];
    $seconds = (int)$row['total_seconds'];

    if (!isset($report['projects'][$projectName])) {
        $report['projects'][$projectName] = [
            'tasks' => [],
            'total_project_seconds' => 0
        ];
    }

    $report['projects'][$projectName]['tasks'][$taskName] = format_duration($seconds);
    $report['projects'][$projectName]['total_project_seconds'] += $seconds;
    $report['grand_total_seconds'] += $seconds;
}

foreach ($report['projects'] as &$project) {
    $project['total_project_hours'] = format_duration($project['total_project_seconds']);
}
unset($project); 

$report['grand_total'] = format_duration($report['grand_total_seconds']);

header('Content-Type: application/json');
echo json_encode($report);