<?php
// config/db.php

/**
 * --- Database Credentials ---
 * It's a good practice to use constants for database credentials.
 * For a production environment, these should be stored outside the web root,
 * for example, in environment variables.
 */
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'time_tracker');
define('JWT_SECRET_KEY', 'FPXf0HKtXJ6wHR4CDmoMJVbVunFWcKNZfatptaXMnUWe1F1ZB9hu3Nd17hTPzbfq');

// --- Create a new MySQLi connection ---
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// --- Check the connection ---
if ($conn->connect_error) {
    // If connection fails, stop the script and show a detailed error.
    // Using connect_error is the object-oriented way.
    die("ERROR: Could not connect to the database. " . $conn->connect_error);
}

// Set the default timezone for all date/time functions to Indian Standard Time.
date_default_timezone_set('Asia/Kolkata');

// Set the character set to utf8mb4 for better Unicode support
$conn->set_charset("utf8mb4");
?>