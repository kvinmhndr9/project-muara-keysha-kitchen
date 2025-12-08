<?php
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
logout_admin_session();
session_regenerate_id(true);
header('Location: login.php');
exit;
?>













