<?php
// Include config FIRST - session settings must be set before session_start()
require_once __DIR__ . '/../config/config.php';

// Start session after config is loaded
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/auth.php';
logout_customer_session();
session_regenerate_id(true);
header('Location: ' . APP_URL . '/index.php');
exit;
