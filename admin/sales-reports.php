<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_admin_login();
$admin = current_admin();

$summary_sql = "SELECT 
                    COUNT(*) AS total_orders,
                    COALESCE(SUM(Total_Harga), 0) AS total_revenue,
                    COALESCE(SUM(CASE WHEN Status_Order = 'selesai' THEN Total_Harga ELSE 0 END), 0) AS total_completed
                FROM t_pembelian";
$summary = $conn->query($summary_sql)->fetch_assoc();

$monthly_sql = "SELECT 
                    DATE_FORMAT(Tanggal_Beli, '%Y-%m') AS period,
                    COUNT(*) AS total_orders,
                    COALESCE(SUM(Total_Harga), 0) AS total_revenue,
                    COALESCE(SUM(CASE WHEN Status_Order = 'selesai' THEN Total_Harga ELSE 0 END), 0) AS completed_revenue
                FROM t_pembelian
                GROUP BY period
                ORDER BY period DESC
                LIMIT 12";
$monthly_reports = $conn->query($monthly_sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Sales Reports - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <?php include 'includes/admin-header.php'; ?>
        
        <div class="admin-content">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-chart-line"></i> 1.3 Laporan</h1>
                    <p>Ringkasan laporan penjualan berdasarkan data transaksi</p>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="stat-content">
                        <h3><?php echo number_format($summary['total_orders']); ?></h3>
                        <p>Total Pesanan</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                    <div class="stat-content">
                        <h3>Rp <?php echo number_format($summary['total_revenue'], 0, ',', '.'); ?></h3>
                        <p>Total Pendapatan</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-content">
                        <h3>Rp <?php echo number_format($summary['total_completed'], 0, ',', '.'); ?></h3>
                        <p>Pendapatan Selesai</p>
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <h3><i class="fas fa-calendar-alt"></i> Laporan Bulanan</h3>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Periode</th>
                                <th>Total Pesanan</th>
                                <th>Total Pendapatan</th>
                                <th>Pendapatan Selesai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($monthly_reports->num_rows > 0): ?>
                                <?php while($row = $monthly_reports->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('F Y', strtotime($row['period'] . '-01')); ?></td>
                                        <td><?php echo number_format($row['total_orders']); ?></td>
                                        <td>Rp <?php echo number_format($row['total_revenue'], 0, ',', '.'); ?></td>
                                        <td>Rp <?php echo number_format($row['completed_revenue'], 0, ',', '.'); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">Belum ada data penjualan.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: #fff;
            border-radius: 15px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
        }
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #e8f5e9;
            color: #2E8B57;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }
        .stat-content h3 {
            margin: 0;
            font-size: 1.5rem;
        }
        .stat-content p {
            margin: 0.2rem 0 0;
            color: #666;
            font-size: 0.9rem;
        }
    </style>
</body>
</html>



