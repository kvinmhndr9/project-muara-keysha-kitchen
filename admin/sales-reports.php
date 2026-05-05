<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_admin_login();
$admin = current_admin();

// =======================
// FILTER DATE HANDLING
// =======================
$start = $_GET['start'] ?? null;
$end   = $_GET['end'] ?? null;

$where = "";
if ($start && $end) {
    $where = "WHERE DATE(Tanggal_Beli) BETWEEN '$start' AND '$end'";
}

// =======================
// SUMMARY (TOTAL STATISTIC)
// =======================
$summary_sql = "
    SELECT 
        COUNT(*) AS total_orders,
        COALESCE(SUM(Total_Harga), 0) AS total_revenue,
        COALESCE(SUM(CASE WHEN Status_Order = 'selesai' THEN Total_Harga ELSE 0 END), 0) AS total_completed
    FROM t_pembelian
    $where
";
$summary = $conn->query($summary_sql)->fetch_assoc();

// =======================
// TRANSACTION TABLE
// =======================
$transaction_sql = "
    SELECT 
        Tanggal_Beli,
        Total_Harga,
        Status_Order
    FROM t_pembelian
    $where
    ORDER BY Tanggal_Beli DESC
";
$transactions = $conn->query($transaction_sql);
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

    <style>
        .filter-form {
            display: flex;
            gap: 1rem;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .filter-form input {
            padding: 8px;
            border-radius: 6px;
            border: 1px solid #ddd;
        }
        .filter-form button {
            padding: 8px 15px;
            border-radius: 6px;
            background: #2E8B57;
            color: #fff;
            border: none;
        }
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
    </style>
</head>

<body>
    <div class="admin-container">
        <?php include __DIR__ . '/includes/admin-header.php'; ?>

        <div class="admin-content">

            <div class="page-header">
                <div>
                    <h1><i class="fas fa-chart-line"></i>Laporan</h1>
                    <p>Laporan penjualan berdasarkan periode transaksi</p>
                </div>
                <div class="header-actions">
                    <button onclick="printPDF()" class="btn btn-primary">
                        <i class="fas fa-file-pdf"></i> Print PDF
                    </button>
                </div>
            </div>

            <!-- ================== FILTER TANGGAL ================== -->
            <div class="admin-card">
                <h3><i class="fas fa-filter"></i> Filter Periode</h3>
                <form method="GET" class="filter-form">
                    <label>Dari:</label>
                    <input type="date" name="start" required value="<?= $start ?>">

                    <label>Sampai:</label>
                    <input type="date" name="end" required value="<?= $end ?>">

                    <button type="submit">Tampilkan</button>
                </form>
            </div>

            <!-- ============ PRINT AREA START ============ -->
            <div id="print-area">

                <!-- ================== SUMMARY ================== -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                        <div class="stat-content">
                            <h3><?= number_format($summary['total_orders']) ?></h3>
                            <p>Total Pesanan</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                        <div class="stat-content">
                            <h3>Rp <?= number_format($summary['total_revenue'], 0, ',', '.') ?></h3>
                            <p>Pendapatan Masuk</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-content">
                            <h3>Rp <?= number_format($summary['total_completed'], 0, ',', '.') ?></h3>
                            <p>Pendapatan Selesai</p>
                        </div>
                    </div>
                </div>

                <!-- ================== TRANSACTION TABLE ================== -->
                <div class="admin-card">
                    <h3><i class="fas fa-list"></i> Daftar Transaksi</h3>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Total Harga</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($transactions->num_rows > 0): ?>
                                    <?php while ($row = $transactions->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= date('d F Y', strtotime($row['Tanggal_Beli'])) ?></td>
                                            <td>Rp <?= number_format($row['Total_Harga'], 0, ',', '.') ?></td>
                                            <td><?= $row['Status_Order'] ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center">Tidak ada transaksi pada periode ini.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
            <!-- ============ PRINT AREA END ============ -->
        </div>
    </div>

    <!-- jsPDF Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <script>
function printPDF() {
    const area = document.getElementById('print-area');

    const opt = {
        margin: 10,
        filename: 'Data_Transaksi_Keysha_Kitchen_<?= $start ?>_sd_<?= $end ?>.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { orientation: 'landscape', unit: 'mm', format: 'a4' }
    };

    html2pdf().set(opt).from(area).save();
}
    </script>
</body>
</html>
