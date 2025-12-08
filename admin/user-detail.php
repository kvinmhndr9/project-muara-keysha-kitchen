<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_admin_login();
$admin = current_admin();

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get user details
$stmt = $conn->prepare("SELECT * FROM t_user WHERE ID_User = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header('Location: index.php');
    exit;
}

// Get user orders
$stmt = $conn->prepare("SELECT * FROM t_pembelian WHERE ID_User = ? ORDER BY Tanggal_Beli DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_orders = $stmt->get_result();

// Get statistics
$stmt = $conn->prepare("SELECT 
    COUNT(*) as total_orders,
    SUM(Total_Harga) as total_spent,
    SUM(CASE WHEN Status_Order = 'selesai' THEN Total_Harga ELSE 0 END) as total_selesai
    FROM t_pembelian WHERE ID_User = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Detail User - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <?php include 'includes/admin-header.php'; ?>
        
        <div class="admin-content">
            <header class="content-header">
                <h1><i class="fas fa-user"></i> Detail User</h1>
                <div class="header-actions">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <a href="user-edit.php?id=<?php echo $user['ID_User']; ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit User
                    </a>
                </div>
            </header>

            <!-- User Info -->
            <div class="content-section">
                <h2>Informasi User</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-id-card"></i>
                        </div>
                        <div class="stat-content">
                            <h3>ID User</h3>
                            <p>#<?php echo str_pad($user['ID_User'], 4, '0', STR_PAD_LEFT); ?></p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Nama</h3>
                            <p><?php echo htmlspecialchars($user['Nama']); ?></p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Email</h3>
                            <p><?php echo htmlspecialchars($user['Email']); ?></p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Telepon</h3>
                            <p><?php echo htmlspecialchars($user['No_Telp'] ?: '-'); ?></p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Role</h3>
                            <p><?php echo htmlspecialchars(ucfirst($user['Role'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics -->
            <div class="content-section">
                <h2>Statistik</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['total_orders'] ?: 0; ?></h3>
                            <p>Total Pesanan</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Rp <?php echo number_format($stats['total_spent'] ?: 0, 0, ',', '.'); ?></h3>
                            <p>Total Belanja</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Rp <?php echo number_format($stats['total_selesai'] ?: 0, 0, ',', '.'); ?></h3>
                            <p>Total Pesanan Selesai</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Orders History -->
            <div class="content-section">
                <div class="section-header">
                    <h2>Riwayat Pesanan</h2>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID Pesanan</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_orders->num_rows > 0): ?>
                                <?php while($order = $result_orders->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo str_pad($order['ID_Pembelian'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td>Rp <?php echo number_format($order['Total_Harga'], 0, ',', '.'); ?></td>
                                    <td>
                                        <span class="status status-<?php echo $order['Status_Order']; ?>">
                                            <?php echo ucfirst($order['Status_Order']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($order['Tanggal_Beli'])); ?></td>
                                    <td>
                                        <a href="order-detail.php?id=<?php echo $order['ID_Pembelian']; ?>" class="btn btn-sm btn-outline">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">Belum ada pesanan</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/admin.js"></script>
</body>
</html>



