<?php
// dashboard.php

// 1. Initialize the session and check if the user is logged in.
require_once 'config/session.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
  header("location: login.php");
  exit;
}

// 2. Include database connection and helper functions
require_once 'config/db.php';
require_once 'includes/functions.php';

$user_id = $_SESSION['id'];

// --- DATA FETCHING FOR WIDGETS AND TABLES ---

// A. Date Calculations for the Current Week (Monday to Sunday)
$today = new DateTime();
$start_of_week_dt = (clone $today)->modify('monday this week');
$end_of_week_dt = (clone $today)->modify('sunday this week');
$start_of_week = $start_of_week_dt->format('Y-m-d');
$end_of_week = $end_of_week_dt->format('Y-m-d');
$today_date = $today->format('Y-m-d');

// B. "Worked This Week" and "Weekly Activity"
$sql_week = "SELECT 
                SUM(TIMESTAMPDIFF(SECOND, start_time, end_time)) as total_seconds,
                AVG(activity_percent) as avg_activity
             FROM time_entries 
             WHERE user_id = ? AND DATE(start_time) BETWEEN ? AND ?";
$stmt_week = $conn->prepare($sql_week);
$stmt_week->bind_param("iss", $user_id, $start_of_week, $end_of_week);
$stmt_week->execute();
$result_week = $stmt_week->get_result()->fetch_assoc();
$worked_this_week = format_duration($result_week['total_seconds'] ?? 0);
$weekly_activity_percent = round($result_week['avg_activity'] ?? 0);

// C. "Worked Today" and "Today's Activity"
$sql_today = "SELECT 
                SUM(TIMESTAMPDIFF(SECOND, start_time, end_time)) as total_seconds,
                AVG(activity_percent) as avg_activity
              FROM time_entries 
              WHERE user_id = ? AND DATE(start_time) = ?";
$stmt_today = $conn->prepare($sql_today);
$stmt_today->bind_param("is", $user_id, $today_date);
$stmt_today->execute();
$result_today = $stmt_today->get_result()->fetch_assoc();
$worked_today = format_duration($result_today['total_seconds'] ?? 0);
$daily_activity_percent = round($result_today['avg_activity'] ?? 0);

// D. "Projects Worked" Widget
$sql_projects = "SELECT COUNT(DISTINCT project_id) as project_count FROM time_entries WHERE user_id = ? AND DATE(start_time) BETWEEN ? AND ?";
$stmt_projects = $conn->prepare($sql_projects);
$stmt_projects->bind_param("iss", $user_id, $start_of_week, $end_of_week);
$stmt_projects->execute();
$result_projects = $stmt_projects->get_result()->fetch_assoc();
$projects_worked_count = $result_projects['project_count'] ?? 0;

// E. "Timesheet" Table (Entries from the current week)
$recent_entries = [];
// *** CHANGE IS HERE: Query now filters for the current week ***
$sql_entries = "SELECT te.start_time, te.end_time, p.name as project_name 
                FROM time_entries te 
                JOIN projects p ON te.project_id = p.id 
                WHERE te.user_id = ? AND DATE(te.start_time) BETWEEN ? AND ?
                ORDER BY te.start_time DESC";
$stmt_entries = $conn->prepare($sql_entries);
$stmt_entries->bind_param("iss", $user_id, $start_of_week, $end_of_week);
$stmt_entries->execute();
$result_entries = $stmt_entries->get_result();
while ($row = $result_entries->fetch_assoc()) {
  $recent_entries[] = $row;
}

// F. "ToDo List" Table (To-Dos worked on in the current week)
$active_todos = [];
// *** CHANGE IS HERE: Query now sums time for to-dos worked on this week ***
$sql_todos = "SELECT t.description, SUM(TIMESTAMPDIFF(SECOND, te.start_time, te.end_time)) as total_seconds
              FROM time_entries te
              JOIN todos t ON te.todo_id = t.id
              WHERE te.user_id = ? AND DATE(te.start_time) BETWEEN ? AND ? AND te.todo_id IS NOT NULL
              GROUP BY te.todo_id, t.description
              ORDER BY total_seconds DESC";
$stmt_todos = $conn->prepare($sql_todos);
$stmt_todos->bind_param("iss", $user_id, $start_of_week, $end_of_week);
$stmt_todos->execute();
$result_todos = $stmt_todos->get_result();
while ($row = $result_todos->fetch_assoc()) {
  $active_todos[] = $row;
}

// Close all statements and the connection
$stmt_week->close();
$stmt_today->close();
$stmt_projects->close();
$stmt_entries->close();
$stmt_todos->close();
$conn->close();


// 3. Set the page title and include the header
$page_title = "Dashboard";
require_once 'includes/header.php';
?>

<main>
  <div class="wrapper d-flex">
    <!-- Sidebar -->
    <?php require_once 'includes/sidebar.php'; ?>
    <div class="main-content flex-grow-1">
      <!-- Navbar -->
      <?php require_once 'includes/navbar.php'; ?>
      <!-- Main Content -->
      <div class="content py-4 px-4">
        <h1 class="fs-3 fw-light">Dashboard</h1>
        <p class="fs-6 m-0"><?php echo $start_of_week_dt->format('D, M j, Y') . " - " . $end_of_week_dt->format('D, M j, Y'); ?></p>

        <div class="dashboard-widgets mt-5">
          <div class="row g-3">
            <div class="col-md-3">
              <div class="card shadow-none p-3">
                <div
                  class="d-flex justify-content-between align-items-center">
                  <h2
                    class="fs-6 text-light d-flex align-items-center gap-1">
                    Weekly Activity
                    <i
                      class="fa-solid fa-circle-info"
                      data-bs-toggle="tooltip"
                      data-bs-placement="top"
                      data-bs-title="Default tooltip"></i>
                  </h2>
                </div>
                <h3 class="fs-3 fw-light "><?php echo $weekly_activity_percent; ?>%</h3>
              </div>
            </div>
            <div class="col-md-3">
              <div class="card shadow-none p-3">
                <div
                  class="d-flex justify-content-between align-items-center">
                  <h2
                    class="fs-6 text-light d-flex align-items-center gap-1">
                    Worked This Week
                    <i
                      class="fa-solid fa-circle-info"
                      data-bs-toggle="tooltip"
                      data-bs-placement="top"
                      data-bs-title="Default tooltip"></i>
                  </h2>

                </div>
                <h3 class="fs-3 fw-light"><?php echo htmlspecialchars($worked_this_week); ?></h3>
              </div>
            </div>
            <div class="col-md-3">
              <div class="card shadow-none p-3">
                <div
                  class="d-flex justify-content-between align-items-center">
                  <h2
                    class="fs-6 text-light d-flex align-items-center gap-1">
                    Today's Activity
                    <i
                      class="fa-solid fa-circle-info"
                      data-bs-toggle="tooltip"
                      data-bs-placement="top"
                      data-bs-title="Default tooltip"></i>
                  </h2>

                </div>
                <h3 class="fs-3 fw-light"><?php echo $daily_activity_percent; ?>%</h3>
              </div>
            </div>
            <div class="col-md-3">
              <div class="card shadow-none p-3">
                <div
                  class="d-flex justify-content-between align-items-center">
                  <h2
                    class="fs-6 text-light d-flex align-items-center gap-1">
                    Worked Today
                    <i
                      class="fa-solid fa-circle-info"
                      data-bs-toggle="tooltip"
                      data-bs-placement="top"
                      data-bs-title="Default tooltip"></i>
                  </h2>
                </div>
                <h3 class="fs-3 fw-light"><?php echo htmlspecialchars($worked_today); ?></h3>
              </div>
            </div>
            <div class="col-md-3">
              <div class="card shadow-none p-3">
                <div
                  class="d-flex justify-content-between align-items-center">
                  <h2
                    class="fs-6 text-light d-flex align-items-center gap-1">
                    Projects Worked
                    <i
                      class="fa-solid fa-circle-info"
                      data-bs-toggle="tooltip"
                      data-bs-placement="top"
                      data-bs-title="Default tooltip"></i>
                  </h2>
                </div>
                <h3 class="fs-3 fw-light"><?php echo $projects_worked_count; ?></h3>
              </div>
            </div>
          </div>
          <div class="row g-3 mt-3">
            <div class="col-md-6">
              <div class="card shadow-none p-3">
                <div
                  class="d-flex justify-content-between align-items-center">
                  <h2 class="fs-6">Timesheet</h2>
                </div>

                <div class="timesheet-table commonTable">
                  <table class="table table-borderless ">
                    <thead>
                      <tr>
                        <th scope="col">Project</th>
                        <th scope="col">Date</th>
                        <th scope="col">Start Time</th>
                        <th scope="col">Stop Time</th>
                        <th scope="col">Duration</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($recent_entries)) : ?>
                        <tr>
                          <td colspan="5" class="text-center">No time entries found for this week.</td>
                        </tr>
                      <?php else : ?>
                        <?php foreach ($recent_entries as $entry) : ?>
                          <tr>
                            <td><?php echo htmlspecialchars($entry['project_name']); ?></td>
                            <td><?php
                                $startTime = new DateTime($entry['start_time'], new DateTimeZone('UTC'));
                                $startTime->setTimezone(new DateTimeZone('Asia/Kolkata'));
                                echo $startTime->format('Y-m-d');
                                ?></td>
                            <td><?php
                                $startTime = new DateTime($entry['start_time'], new DateTimeZone('UTC'));
                                $startTime->setTimezone(new DateTimeZone('Asia/Kolkata'));
                                echo $startTime->format('g:i A');
                                ?></td>
                            <td><?php
                                $endTime = new DateTime($entry['end_time'], new DateTimeZone('UTC'));
                                $endTime->setTimezone(new DateTimeZone('Asia/Kolkata'));
                                echo $endTime->format('g:i A');
                                ?></td>
                            <td>

                              <?php echo format_duration(strtotime($entry['end_time']) - strtotime($entry['start_time'])); ?>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="card shadow-none p-3">
                <div
                  class="d-flex justify-content-between align-items-center">
                  <h2 class="fs-6">ToDo List</h2>
                </div>

                <div class="todo-table commonTable">
                  <table class="table table-borderless ">
                    <thead>
                      <tr>
                        <th scope="col">Todo</th>
                        <th scope="col">Time</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($active_todos)) : ?>
                        <tr>
                          <td colspan="2" class="text-center">No to-dos were worked on this week.</td>
                        </tr>
                      <?php else : ?>
                        <?php foreach ($active_todos as $todo) : ?>
                          <tr>
                            <td><?php echo htmlspecialchars($todo['description']); ?></td>
                            <td><?php echo format_duration($todo['total_seconds']); ?></td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>

              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php
// 4. Include the footer
require_once 'includes/footer.php';
?>