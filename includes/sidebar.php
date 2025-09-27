<?php
// Get the name of the current script to identify the active page
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div
    class="sidebar border-end flex-shrink-0 position-fixed bottom-0 left-0 z-1000">
    <ul class="nav flex-column pt-3">
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">Dashboard</a>
        </li>
        <li class="nav-item">
            <a href="timesheet.php" class="nav-link <?php echo ($current_page == 'timesheet.php') ? 'active' : ''; ?>">Timesheet</a>
        </li>
        <li class="nav-item has-submenu">
            <!-- The parent link is active if the user is on projects.php OR todos.php -->
            <a href="projects.php" class="nav-link <?php echo in_array($current_page, ['projects.php', 'todos.php']) ? 'active' : ''; ?>"> Project Management </a>
            <ul class="nav flex-column sub-menu gap-2">
                <li class="nav-item">
                    <a href="projects.php" class="nav-link <?php echo ($current_page == 'projects.php') ? 'active' : ''; ?>">Projects</a>
                </li>
                <li class="nav-item">
                    <a href="todos.php" class="nav-link <?php echo ($current_page == 'todos.php') ? 'active' : ''; ?>">To-Dos</a>
                </li>
            </ul>
        </li>
        <li class="nav-item">
            <a href="reports.php" class="nav-link <?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>">Reports</a>
        </li>
    </ul>
</div>