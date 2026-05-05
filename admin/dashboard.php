<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_admin_login();
$admin = current_admin();

$total_customers = $conn->query("SELECT COUNT(*) AS c FROM t_user WHERE Role = 'customer'")->fetch_assoc()['c'] ?? 0;
$total_orders = $conn->query("SELECT COUNT(*) AS c FROM t_pembelian")->fetch_assoc()['c'] ?? 0;
$total_revenue = $conn->query("SELECT COALESCE(SUM(Total_Harga),0) AS s FROM t_pembelian")->fetch_assoc()['s'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Dashboard - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <?php include __DIR__ . '/includes/admin-header.php'; ?>
        
        <div class="admin-content">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
                    <p>Sistem Informasi Pemesanan Online Makanan Olahan Nanas di UMKM Keysha Kitchen</p>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-content">
                        <h3><?php echo number_format($total_customers); ?></h3>
                        <p>Total Pelanggan</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="stat-content">
                        <h3><?php echo number_format($total_orders); ?></h3>
                        <p>Total Transaksi</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                    <div class="stat-content">
                        <h3>Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></h3>
                        <p>Total Pendapatan Pesanan Masuk</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>



