<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Disable cache
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");
header('Content-Type: application/json');

// Check if user is logged in admin
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    // Get all payment statuses
    $sql = "SELECT 
                tp.ID_Pembelian,
                tp.Status
            FROM t_pembayaran tp
            INNER JOIN t_pembelian pb ON pb.ID_Pembelian = tp.ID_Pembelian
            ORDER BY pb.Tanggal_Beli DESC";
    
    $result = $conn->query($sql);
    
    if (!$result) {
        throw new Exception('Query error: ' . $conn->error);
    }
    
    $payments = [];
    while ($row = $result->fetch_assoc()) {
        $payments[$row['ID_Pembelian']] = $row['Status'] ?: 'pending';
    }
    
    echo json_encode([
        'success' => true,
        'payments' => $payments
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
