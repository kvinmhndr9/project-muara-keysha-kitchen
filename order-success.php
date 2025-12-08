<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

require_customer_login();
$customer = current_customer();

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header('Location: index.php');
    exit;
}

$sql = "SELECT 
            pb.ID_Pembelian AS id,
            pb.Tanggal_Beli,
            pb.Jumlah_Beli,
            pb.Total_Harga,
            pb.Status_Order,
            pr.Nama_Produk,
            pr.Gambar,
            pr.Kategori,
            tp.Status AS payment_status,
            tp.Metode_Bayar,
            tp.Tanggal_Bayar,
            u.Nama AS customer_name,
            u.Email AS customer_email,
            u.No_Telp AS customer_phone
        FROM t_pembelian pb
        INNER JOIN t_produk pr ON pr.ID_Produk = pb.ID_Produk
        INNER JOIN t_user u ON u.ID_User = pb.ID_User
        LEFT JOIN t_pembayaran tp ON tp.ID_Pembelian = pb.ID_Pembelian
        WHERE pb.ID_Pembelian = ?
        LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order || $order['customer_email'] !== $customer['email']) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil - Nanas Segar</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <section class="success-section">
        <div class="container">
            <div class="success-content">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h1>Pesanan Berhasil Dibuat!</h1>
                <p>Terima kasih telah memesan produk kami. Kami akan memproses pesanan Anda.</p>
                
                <div class="order-details">
                    <h2>Detail Pesanan</h2>
                    <div class="detail-item">
                        <span class="label">Nomor Pesanan:</span>
                        <span class="value">#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Nama:</span>
                        <span class="value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Telepon:</span>
                        <span class="value"><?php echo htmlspecialchars($order['customer_phone'] ?: '-'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Email:</span>
                        <span class="value"><?php echo htmlspecialchars($order['customer_email']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Produk:</span>
                        <span class="value"><?php echo htmlspecialchars($order['Nama_Produk']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Jumlah:</span>
                        <span class="value"><?php echo (int)$order['Jumlah_Beli']; ?> pcs</span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Total:</span>
                        <span class="value">Rp <?php echo number_format($order['Total_Harga'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Status Pesanan:</span>
                        <span class="value status-<?php echo strtolower($order['Status_Order']); ?>"><?php echo ucfirst($order['Status_Order']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Metode Bayar:</span>
                        <span class="value"><?php echo htmlspecialchars($order['Metode_Bayar'] ?: '-'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Status Pembayaran:</span>
                        <span class="value status-<?php echo strtolower($order['payment_status'] ?: 'pending'); ?>"><?php echo ucfirst($order['payment_status'] ?: 'pending'); ?></span>
                    </div>
                </div>
                
                <div class="next-steps">
                    <h3>Langkah Selanjutnya</h3>
                    <div class="steps">
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            <div class="step-content">
                                <h4>Konfirmasi Pembayaran</h4>
                                <p>Metode: <?php echo htmlspecialchars($order['Metode_Bayar'] ?: 'Belum dipilih'); ?>.</p>
                                <?php if (($order['payment_status'] ?? 'pending') === 'pending'): ?>
                                    <p>Segera lakukan pembayaran dan konfirmasi ke admin.</p>
                                <?php else: ?>
                                    <p>Pembayaran Anda telah kami terima.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-box"></i>
                            </div>
                            <div class="step-content">
                                <h4>Status Pesanan</h4>
                                <p>Saat ini: <?php echo ucfirst($order['Status_Order']); ?>. Kami akan mengabari saat status berubah.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="step-content">
                                <h4>Beri Ulasan</h4>
                                <p>Setelah pembayaran sukses, Anda dapat memberi ulasan melalui dashboard pelanggan.</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <a href="products.php" class="btn btn-primary">
                        <i class="fas fa-shopping-bag"></i> Belanja Lagi
                    </a>
                    <a href="customer-dashboard.php" class="btn btn-outline">
                        <i class="fas fa-tachometer-alt"></i> Lihat Dashboard
                    </a>
                </div>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <style>
    .status-pending, .status-diproses, .status-dikirim, .status-selesai {
        text-transform: capitalize;
        padding: 4px 10px;
        border-radius: 999px;
        color: #fff;
        font-size: 0.9rem;
    }
    .status-pending { background: #ffc107; }
    .status-diproses { background: #0d6efd; }
    .status-dikirim { background: #20c997; }
    .status-selesai { background: #28a745; }
    </style>
</body>
</html>




