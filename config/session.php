<?php
// config/session.php

// Set session cookie parameters for better security
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1); // Only send cookie over HTTPS
ini_set('session.cookie_samesite', 'Strict'); // Prevent CSRF

// Start the session if it's not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>