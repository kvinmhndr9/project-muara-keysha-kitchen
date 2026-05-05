<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_admin_login();
$admin = current_admin();

$order_id = intval($_GET['id'] ?? 0);

if (!$order_id) {
    header('Location: orders.php');
    exit;
}

$sql_order = "SELECT 
                pb.ID_Pembelian,
                pb.ID_User,
                pb.ID_Produk,
                pb.Tanggal_Beli,
                pb.Jumlah_Beli,
                pb.Total_Harga,
                pb.Status_Order,
                u.Nama AS customer_name,
                u.Email AS customer_email,
                u.No_Telp AS customer_phone,
                pr.Nama_Produk,
                pr.Gambar,
                pr.Kategori,
                pr.Harga AS product_price,
                tp.Status AS payment_status,
                tp.Metode_Bayar,
                tp.Tanggal_Bayar
            FROM t_pembelian pb
            INNER JOIN t_user u ON u.ID_User = pb.ID_User
            INNER JOIN t_produk pr ON pr.ID_Produk = pb.ID_Produk
            LEFT JOIN t_pembayaran tp ON tp.ID_Pembelian = pb.ID_Pembelian
            WHERE pb.ID_Pembelian = ?";
$stmt_order = $conn->prepare($sql_order);
$stmt_order->bind_param("i", $order_id);
$stmt_order->execute();
$order = $stmt_order->get_result()->fetch_assoc();

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Bangun URL gambar produk yang robust untuk berbagai format penyimpanan
$product_image = APP_URL . '/assets/images/default-product.jpg';
if (!empty($order['Gambar'])) {
    $img = trim($order['Gambar']);
    if (strpos($img, 'assets/') === 0 || strpos($img, 'uploads/') === 0) {
        $product_image = APP_URL . '/' . ltrim($img, '/');
    } else {
        $product_image = APP_URL . '/assets/images/products/' . ltrim($img, '/');
    }
}
$status_labels = [
    'pending' => 'Menunggu',
    'diproses' => 'Diproses',
    'dikirim' => 'Dikirim',
    'selesai' => 'Selesai'
];
$payment_labels = [
    'pending' => 'Menunggu',
    'sukses' => 'Lunas',
    'gagal' => 'Gagal'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Detail Pesanan #<?php echo str_pad($order['ID_Pembelian'], 6, '0', STR_PAD_LEFT); ?> - Admin Panel</title>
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
                    <h1><i class="fas fa-receipt"></i> Detail Pesanan #<?php echo str_pad($order['ID_Pembelian'], 6, '0', STR_PAD_LEFT); ?></h1>
                    <p>Informasi lengkap pesanan pelanggan</p>
                </div>
                <a href="orders.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali ke Pesanan
                </a>
            </div>

            <div class="order-detail-grid">
                <div class="admin-card">
                    <h3><i class="fas fa-info-circle"></i> Informasi Pesanan</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <label>ID Pesanan:</label>
                            <span>#<?php echo str_pad($order['ID_Pembelian'], 6, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Tanggal Pesanan:</label>
                            <span><?php echo date('d/m/Y', strtotime($order['Tanggal_Beli'])); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Status Pesanan:</label>
                            <span class="status-badge status-<?php echo $order['Status_Order']; ?>">
                                <?php echo $status_labels[$order['Status_Order']] ?? $order['Status_Order']; ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <label>Total:</label>
                            <span class="total-amount">Rp <?php echo number_format($order['Total_Harga'], 0, ',', '.'); ?></span>
                        </div>
                    </div>
                </div>

                <div class="admin-card">
                    <h3><i class="fas fa-user"></i> Informasi Pelanggan</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <label>Nama:</label>
                            <span><?php echo htmlspecialchars($order['customer_name']); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Email:</label>
                            <span><?php echo htmlspecialchars($order['customer_email']); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Telepon:</label>
                            <span><?php echo htmlspecialchars($order['customer_phone'] ?: '-'); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Jumlah Pesanan Pengguna:</label>
                            <?php
                            $stmt = $conn->prepare("SELECT COUNT(*) as total_order FROM t_pembelian WHERE ID_User = ?");
                            $stmt->bind_param("i", $order['ID_User']);
                            $stmt->execute();
                            $user_stats = $stmt->get_result()->fetch_assoc();
                            ?>
                            <span><?php echo $user_stats['total_order'] ?? 0; ?> pesanan</span>
                        </div>
                    </div>
                </div>

                <div class="admin-card">
                    <h3><i class="fas fa-box"></i> Produk</h3>
                    <div class="order-item">
                        <div class="item-image">
                            <img src="<?php echo $product_image; ?>" alt="<?php echo htmlspecialchars($order['Nama_Produk']); ?>">
                        </div>
                        <div class="item-details">
                            <h4><?php echo htmlspecialchars($order['Nama_Produk']); ?></h4>
                            <p>Kategori: <?php echo htmlspecialchars($order['Kategori'] ?: 'Umum'); ?></p>
                            <p>Harga Satuan: Rp <?php echo number_format($order['product_price'], 0, ',', '.'); ?></p>
                            <p>Jumlah: <?php echo (int)$order['Jumlah_Beli']; ?> pcs</p>
                        </div>
                        <div class="item-total">
                            Rp <?php echo number_format($order['Jumlah_Beli'] * $order['product_price'], 0, ',', '.'); ?>
                        </div>
                    </div>
                </div>

                <div class="admin-card">
                    <h3><i class="fas fa-credit-card"></i> Informasi Pembayaran</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <label>Metode Pembayaran:</label>
                            <span><?php echo htmlspecialchars($order['Metode_Bayar'] ?: '-'); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Status Pembayaran:</label>
<?php 
$status_key = strtolower(trim($order['Status_Order']));
?>
<span class="status-badge status-<?php echo $status_key; ?>">
    <?php echo $status_labels[$status_key] ?? htmlspecialchars($order['Status_Order']); ?>
</span>
                        </div>
                        <div class="info-item">
                            <label>Tanggal Pembayaran:</label>
                            <span><?php echo $order['Tanggal_Bayar'] ? date('d/m/Y', strtotime($order['Tanggal_Bayar'])) : '-'; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .order-detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 2.5rem; /* jarak antar card */
    margin-top: 20px;
}

.admin-card {
    padding: 25px !important;
    border-radius: 14px;
    background: #ffffff;
    box-shadow: 0 4px 14px rgba(0,0,0,0.08);
}

.info-grid {
    display: grid;
    gap: 1.2rem;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 0;        /* padding lebih besar */
    border-bottom: 1px solid var(--border-color);
}

.info-item:last-child {
    border-bottom: none;
}

.info-item label {
    font-weight: 600;
    font-size: 0.95rem;
    color: var(--text-primary);
}

.info-item span {
    color: var(--text-secondary);
    font-size: 0.95rem;
}

.order-item {
    display: flex;
    gap: 1.2rem;
    align-items: center;
    padding-top: .5rem;
}

.item-image {
    width: 80px;
    height: 80px;
    border-radius: var(--border-radius);
    overflow: hidden;
    border: 1px solid #ddd;
    background: #fff;
    display: flex;
    justify-content: center;
    align-items: center;
}

.item-image img {
    width: 100%;
    height: auto;       /* tidak merusak proporsi */
    object-fit: contain; /* gambar utuh, tidak zoom */
}
.item-details h4 {
    margin: 0 0 0.4rem 0;
    font-size: 1.05rem;
}

.item-details p {
    margin: 0.25rem 0;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.item-total {
    font-size: 1rem;
    font-weight: 700;
    color: var(--primary-color);
}

.status-badge {
    padding: 0.35rem 0.9rem;
    border-radius: 25px;
    font-size: 0.9rem;
    font-weight: 500;
}

        .status-pending { background: #fff3cd; color: #856404; }
        .status-diproses { background: #d1ecf1; color: #0c5460; }
        .status-dikirim { background: #d4edda; color: #155724; }
        .status-selesai { background: #cce5ff; color: #004085; }
        .payment-pending { background: #fff3cd; color: #856404; }
        .payment-sukses { background: #d4edda; color: #155724; }
        .payment-gagal { background: #f8d7da; color: #721c24; }
    </style>
</body>
</html>

