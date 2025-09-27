<?php
// logout.php

// Initialize the session
require_once 'config/session.php';

// Unset all of the session variables
$_SESSION = [];

// Destroy the session.
session_destroy();

// Redirect to login page
header("location: login.php");
exit;
?>