<?php
session_start();
require_once __DIR__ . '/../includes/auth.php';
logout_customer_session();
session_regenerate_id(true);
header('Location: /pbo/index.php');
exit;
