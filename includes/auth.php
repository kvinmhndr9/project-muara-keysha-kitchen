<?php
// Include config if not already included (for constants like APP_URL)
if (!defined('APP_URL')) {
    require_once __DIR__ . '/../config/config.php';
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function current_customer() {
    return $_SESSION['customer'] ?? null;
}

function current_admin() {
    return $_SESSION['admin'] ?? null;
}

function require_customer_login() {
    if (!current_customer()) {
        require_once __DIR__ . '/../config/config.php';
        $redirect = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        header('Location: ' . APP_URL . '/auth/login.php?redirect=' . urlencode($redirect));
        exit;
    }
}

function require_admin_login() {
    if (!current_admin()) {
        require_once __DIR__ . '/../config/config.php';
        header('Location: ' . APP_URL . '/admin/login.php');
        exit;
    }
}

function find_user_by_email($email) {
    global $conn;
    $sql = "SELECT 
                ID_User AS id,
                Nama AS name,
                Email AS email,
                No_Telp AS phone,
                Password AS password_hash,
                Role,
                Alamat AS address,
                Kota AS city,
                Kecamatan AS district,
                Provinsi AS province,
                Kode_Pos AS postal_code
            FROM t_user
            WHERE Email = ?
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function fetch_user_by_id($user_id) {
    global $conn;
    $sql = "SELECT 
                ID_User AS id,
                Nama AS name,
                Email AS email,
                No_Telp AS phone,
                Role,
                Alamat AS address,
                Kota AS city,
                Kecamatan AS district,
                Provinsi AS province,
                Kode_Pos AS postal_code
            FROM t_user
            WHERE ID_User = ?
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function login_customer_session(array $user) {
    $_SESSION['customer'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'phone' => $user['phone'],
        'role' => $user['Role'] ?? $user['role'] ?? 'customer',
        'address' => $user['address'] ?? $user['Alamat'] ?? '',
        'city' => $user['city'] ?? $user['Kota'] ?? '',
        'district' => $user['district'] ?? $user['Kecamatan'] ?? '',
        'province' => $user['province'] ?? $user['Provinsi'] ?? '',
        'postal_code' => $user['postal_code'] ?? $user['Kode_Pos'] ?? ''
    ];
}

function login_admin_session(array $user) {
    $_SESSION['admin'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['Role'] ?? $user['role'] ?? 'admin'
    ];
}

function logout_customer_session() {
    unset($_SESSION['customer']);
}

function logout_admin_session() {
    unset($_SESSION['admin']);
}
?>

