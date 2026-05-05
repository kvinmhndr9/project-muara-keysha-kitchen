<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Check if admin is logged in
if (current_admin()) {
    // Admin already logged in, redirect to dashboard
    header('Location: dashboard.php');
    exit;
} else {
    // Admin not logged in, redirect to login page
    header('Location: login.php');
    exit;
}
?>
