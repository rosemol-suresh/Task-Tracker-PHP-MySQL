<?php
// index.php - Main entry point of the application
require_once 'config/session.php';

// If the user is already logged in, redirect them to the dashboard.
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: dashboard.php");
    exit;
}

// If the user is not logged in, redirect them to the login page.
header("location: login.php");
exit;
?>