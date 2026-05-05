<?php
// Konfigurasi Aplikasi Keysha Kitchen

// Environment
define('ENVIRONMENT', 'development'); // development, production

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'project');

// Application Settings
define('APP_NAME', 'Keysha Kitchen');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/pbo');
define('APP_ADMIN_URL', 'http://localhost/pbo/admin');

// Admin Configuration (login panel admin)
// Username & password default: admin / admin123 (bisa diubah di sini)
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'admin123');

// Email Configuration (for future use)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('FROM_EMAIL', 'noreply@nanassegar.com');
define('FROM_NAME', 'Keysha Kitchen');

// File Upload Settings
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('UPLOAD_PATH', 'assets/uploads/');

// Pagination Settings
define('PRODUCTS_PER_PAGE', 12);
define('ORDERS_PER_PAGE', 20);

// Order Settings
define('ORDER_PREFIX', 'NS');
define('CURRENCY', 'IDR');
define('CURRENCY_SYMBOL', 'Rp');

// Store Configuration
define('STORE_NAME', 'Keysha Kitchen');
define('STORE_ADDRESS', 'Keysha Kitchen, Harva Residence, Blok Harmonia 1, Sukamekar, RT 70, RW 19,
Kelurahan Cigadung, Kecamatan Subang, Kabupaten Subang 41213');
define('STORE_CITY', 'Subang');
define('STORE_PHONE', '+62 812-2210-3100');
define('STORE_LATITUDE', -6.5631198); // Dari Google Maps
define('STORE_LONGITUDE', 107.7456966); // Dari Google Maps
define('STORE_ZOOM', 17); // Zoom level peta (10-18)

// Security Settings
define('SESSION_TIMEOUT', 3600); // 1 hour
define('CSRF_TOKEN_NAME', 'csrf_token');
define('PASSWORD_MIN_LENGTH', 6);

// Session Configuration (MUST BE BEFORE session_start())
// Only set if session hasn't started yet
if (session_status() == PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
}

// Error Reporting
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', 'logs/error.log');
}

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Helper Functions
function config($key) {
    $config = [
        'app_name' => APP_NAME,
        'app_version' => APP_VERSION,
        'app_url' => APP_URL,
        'admin_url' => APP_ADMIN_URL,
        'currency' => CURRENCY,
        'currency_symbol' => CURRENCY_SYMBOL,
        'products_per_page' => PRODUCTS_PER_PAGE,
        'orders_per_page' => ORDERS_PER_PAGE,
        'max_file_size' => MAX_FILE_SIZE,
        'allowed_extensions' => ALLOWED_EXTENSIONS,
        'upload_path' => UPLOAD_PATH,
    ];
    
    return isset($config[$key]) ? $config[$key] : null;
}

function isProduction() {
    return ENVIRONMENT === 'production';
}

function isDevelopment() {
    return ENVIRONMENT === 'development';
}

function generateOrderNumber() {
    return ORDER_PREFIX . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function formatCurrency($amount) {
    return CURRENCY_SYMBOL . ' ' . number_format($amount, 0, ',', '.');
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generateCSRFToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME]) || empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function validateCSRFToken($token) {
    if (empty($token)) {
        return false;
    }
    return isset($_SESSION[CSRF_TOKEN_NAME]) && !empty($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

function redirect($url) {
    header("Location: " . $url);
    exit;
}

function flashMessage($message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}

function logError($message, $file = '', $line = 0) {
    $logMessage = date('Y-m-d H:i:s') . " - Error: $message";
    if ($file) $logMessage .= " in $file";
    if ($line) $logMessage .= " on line $line";
    $logMessage .= PHP_EOL;
    
    error_log($logMessage, 3, 'logs/error.log');
}

// Create logs directory if it doesn't exist
if (!is_dir('logs')) {
    mkdir('logs', 0755, true);
}

// Create uploads directory if it doesn't exist
if (!is_dir(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
}
?>










