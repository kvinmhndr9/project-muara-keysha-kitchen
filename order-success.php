<?php
// Include config FIRST - session settings must be set before session_start()
require_once __DIR__ . '/config/config.php';

// Prevent caching - always fetch fresh data from database
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

// Start session after config is loaded
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_customer_login();
$customer = current_customer();

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header('Location: ' . APP_URL . '/index.php');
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
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

// Update Status_Order berdasarkan Status Pembayaran
// Logika:
// - Pembayaran diproses → Status Pesanan = pending
// - Pembayaran selesai → Status Pesanan = diproses
// - Status Pesanan selesai → hanya manual oleh admin
if ($order['payment_status']) {
    $new_order_status = null;
    
    if ($order['payment_status'] === 'diproses') {
        $new_order_status = 'pending';
    } elseif ($order['payment_status'] === 'selesai') {
        $new_order_status = 'diproses';
    }
    
    // Update status if needed
    if ($new_order_status && $order['Status_Order'] !== $new_order_status && $order['Status_Order'] !== 'selesai') {
        $sql_update = "UPDATE t_pembelian SET Status_Order = ? WHERE ID_Pembelian = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("si", $new_order_status, $order_id);
        $stmt_update->execute();
        
        // Update the order data
        $order['Status_Order'] = $new_order_status;
    }
}

// Handle pembayaran submit
// Form pembayaran dihapus - pembayaran sudah ditangani di payment-confirmation.php

// Get metode pembayaran aktif dengan logo
$sql_metode = "SELECT Nama_Metode, Logo_Path FROM t_metode_pembayaran WHERE Status_Aktif = 1 ORDER BY ID_Metode ASC";
$result_metode = $conn->query($sql_metode);
$metodes = [];
while ($row = $result_metode->fetch_assoc()) {
    $metodes[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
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
                        <span class="value status-<?php echo strtolower($order['payment_status'] ?: 'pending'); ?>">
                            <?php 
                            if ($order['payment_status'] === 'pending') {
                                echo 'Menunggu Pembayaran';
                            } elseif ($order['payment_status'] === 'diproses') {
                                echo 'Sedang Diproses';
                            } elseif ($order['payment_status'] === 'selesai') {
                                echo 'Selesai';
                            } else {
                                echo ucfirst($order['payment_status'] ?: 'pending');
                            }
                            ?>
                        </span>
                    </div>
                </div>
                
                <!-- Status Pesanan Info - Tampilkan berdasarkan Status_Order (sudah di-update dari payment_status) -->
                <div class="payment-status-info">
                    <div class="status-badge status-<?php echo strtolower($order['Status_Order']); ?>">
                        <?php 
                        // Tampilkan berdasarkan Status_Order yang sudah di-update oleh payment_status
                        if ($order['Status_Order'] === 'pending'):
                        ?>
                            <i class="fas fa-clock"></i> Menunggu Pembayaran
                        <?php elseif ($order['Status_Order'] === 'diproses'): ?>
                            <i class="fas fa-spinner"></i> Pesanan Anda Sedang Diproses
                        <?php elseif ($order['Status_Order'] === 'selesai'): ?>
                            <i class="fas fa-check-circle"></i> Pesanan Selesai dan Dapat Diambil
                        <?php else: ?>
                            <i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($order['Status_Order']); ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Status Pesanan Processing Info -->
                <?php if ($order['payment_status'] === 'diproses'): ?>
                <div class="processing-info" style="background: linear-gradient(135deg, #cfe2ff, #e7f1ff); border: 2px solid #0c5460; border-radius: 12px; padding: 1.5rem; margin: 2rem 0;">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="font-size: 2.5rem; color: #0c5460;">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                        <div>
                            <h3 style="color: #0c5460; margin: 0 0 0.5rem 0;">Pesanan Anda Sedang Diproses</h3>
                            <p style="color: #084298; margin: 0;">Admin sedang menyiapkan pesanan Anda. Mohon tunggu sebentar</p>
                        </div>
                    </div>
                </div>
                <?php elseif ($order['payment_status'] === 'selesai'): ?>
                <div class="completed-info" style="background: linear-gradient(135deg, #d4edda, #c3e6cb); border: 2px solid #155724; border-radius: 12px; padding: 1.5rem; margin: 2rem 0;">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="font-size: 2.5rem; color: #155724;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <h3 style="color: #155724; margin: 0 0 0.5rem 0;">Pesanan Selesai dan Dapat Diambil</h3>
                            <p style="color: #155724; margin: 0;">Pesanan Anda sudah siap. Silahkan datang untuk mengambil pesanan Anda</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Store Location Map -->
                <div class="store-location-section">
                    <h3 style="margin: 0 0 1.5rem 0;"><i class="fas fa-map-marker-alt"></i> Lokasi Toko</h3>
                    <div id="map" style="height: 300px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); margin-bottom: 1.5rem;"></div>
                    <div class="store-info-compact">
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-building"></i> Toko:</span>
                            <span class="info-value"><?php echo STORE_NAME; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-map-pin"></i> Alamat:</span>
                            <span class="info-value"><?php echo STORE_ADDRESS; ?>, <?php echo STORE_CITY; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label"><i class="fas fa-phone"></i> Telepon:</span>
                            <span class="info-value"><?php echo STORE_PHONE; ?></span>
                        </div>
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
                                <h4>Cek Halaman Pembayaran</h4>
                                <p>Kami telah mengarahkan Anda ke halaman pembayaran untuk upload bukti transfer.</p>
                                <p class="step-detail">Metode: <strong><?php echo htmlspecialchars($order['Metode_Bayar'] ?: 'Belum ditentukan'); ?></strong></p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="step-content">
                                <h4>Tunggu Konfirmasi Admin</h4>
                                <p>Admin akan mengecek bukti pembayaran Anda dalam 1-2 jam kerja.</p>
                                <p class="step-detail">Status pesanan akan berubah otomatis setelah dikonfirmasi.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-box"></i>
                            </div>
                            <div class="step-content">
                                <h4>Persiapan Pesanan</h4>
                                <p>Setelah pembayaran dikonfirmasi, pesanan akan segera dipersiapkan untuk diambil.</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <a href="<?php echo APP_URL; ?>/products.php" class="btn btn-primary">
                        <i class="fas fa-shopping-bag"></i> Belanja Lagi
                    </a>
                    <a href="<?php echo APP_URL; ?>/customer-dashboard.php" class="btn btn-outline">
                        <i class="fas fa-tachometer-alt"></i> Lihat Dashboard
                    </a>
                </div>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <style>
    /* Status Styles */
    .status-pending, .status-diproses, .status-dikirim, .status-selesai {
        text-transform: capitalize;
        padding: 8px 16px;
        border-radius: 20px;
        color: #fff;
        font-size: 0.9rem;
        font-weight: 600;
        display: inline-block;
    }
    .status-pending { background: #ffc107; color: #000; }
    .status-diproses { background: #0d6efd; }
    .status-dikirim { background: #20c997; }
    .status-selesai { background: #28a745; }

    /* Success Section */
    .success-section {
        padding: 3rem 0;
    }

    .success-content {
        background: white;
        border-radius: 16px;
        padding: 3rem 2.5rem;
        box-shadow: 0 8px 24px rgba(0,0,0,0.08);
    }

    .success-icon {
        text-align: center;
        font-size: 4rem;
        color: #2E8B57;
        margin-bottom: 1.5rem;
        animation: scaleIn 0.6s ease;
    }

    .success-content h1 {
        text-align: center;
        font-size: 2.2rem;
        color: #2E8B57;
        margin: 0 0 0.5rem 0;
        font-weight: 700;
    }

    .success-content > p {
        text-align: center;
        color: #666;
        font-size: 1.05rem;
        margin: 0 0 2.5rem 0;
    }

    /* Order Details */
    .order-details {
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        border-radius: 12px;
        padding: 2.5rem;
        border: 1px solid #e9ecef;
        margin-bottom: 2.5rem;
    }

    .order-details h2 {
        font-size: 1.5rem;
        color: #2E8B57;
        margin: 0 0 2rem 0;
        padding-bottom: 1rem;
        border-bottom: 2px solid #2E8B57;
        font-weight: 700;
    }

    .detail-item {
        display: flex;
        justify-content: space-between;
        padding: 1rem 0;
        border-bottom: 1px solid #e9ecef;
        align-items: center;
    }

    .detail-item:last-child {
        border-bottom: none;
    }

    .detail-item .label {
        font-weight: 600;
        color: #555;
        font-size: 0.95rem;
    }

    .detail-item .value {
        color: #2c3e50;
        text-align: right;
        font-weight: 500;
    }

    @media (max-width: 768px) {
        .detail-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
        
        .detail-item .value {
            text-align: left;
        }
    }

    /* Payment Status Info */
    .payment-status-info {
        text-align: center;
        margin: 2.5rem 0;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
        padding: 1rem 2.5rem;
        border-radius: 12px;
        font-weight: 600;
        font-size: 1.1rem;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideInDown 0.5s ease;
    }

    .status-badge.status-pending {
        background: linear-gradient(135deg, #fff3cd, #ffeaa7);
        color: #856404;
        border: 2px solid #ffeaa7;
    }

    .status-badge.status-diproses {
        background: linear-gradient(135deg, #fff3cd, #ffeaa7);
        color: #856404;
        border: 2px solid #ffeaa7;
    }

    .status-badge.status-selesai {
        background: linear-gradient(135deg, #fff3cd, #ffeaa7);
        color: #856404;
        border: 2px solid #ffeaa7;
    }

    /* Next Steps Section */
    .next-steps {
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        border-radius: 16px;
        padding: 3rem 2rem;
        margin: 3rem 0 2rem;
        border: 1px solid #e9ecef;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .next-steps h3 {
        text-align: center;
        font-size: 1.8rem;
        color: #2E8B57;
        margin: 0 0 2.5rem 0;
        font-weight: 700;
        position: relative;
        padding-bottom: 1rem;
    }

    .next-steps h3::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 60px;
        height: 3px;
        background: linear-gradient(90deg, #2E8B57, #3da070);
        border-radius: 2px;
    }

    .steps {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 2rem;
        margin-bottom: 2rem;
    }

    .step {
        background: white;
        border-radius: 12px;
        padding: 2rem 1.5rem;
        text-align: center;
        border: 2px solid #e9ecef;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .step::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        background: linear-gradient(90deg, #2E8B57, #3da070);
        transform: scaleX(0);
        transform-origin: left;
        transition: transform 0.3s ease;
    }

    .step:hover {
        border-color: #2E8B57;
        box-shadow: 0 8px 20px rgba(46, 139, 87, 0.15);
        transform: translateY(-4px);
    }

    .step:hover::before {
        transform: scaleX(1);
    }

    .step-icon {
        width: 70px;
        height: 70px;
        background: linear-gradient(135deg, #2E8B57 0%, #3da070 100%);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.8rem;
        margin: 0 auto 1.5rem;
        box-shadow: 0 4px 12px rgba(46, 139, 87, 0.3);
    }

    .step h4 {
        font-size: 1.2rem;
        color: #2E8B57;
        margin: 0 0 0.8rem 0;
        font-weight: 700;
    }

    .step p {
        color: #666;
        font-size: 0.95rem;
        line-height: 1.6;
        margin: 0.5rem 0;
    }

    .step-detail {
        color: #888;
        font-size: 0.9rem;
        margin-top: 0.8rem !important;
        padding-top: 0.8rem;
        border-top: 1px solid #e9ecef;
    }

    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 1.5rem;
        justify-content: center;
        flex-wrap: wrap;
        margin-top: 2.5rem;
    }

    .action-buttons .btn {
        padding: 12px 32px;
        font-size: 1rem;
        font-weight: 600;
        border-radius: 8px;
        transition: all 0.3s ease;
        min-width: 180px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .action-buttons .btn-primary {
        background: linear-gradient(135deg, #2E8B57 0%, #3da070 100%);
        color: white;
        border: none;
        box-shadow: 0 4px 12px rgba(46, 139, 87, 0.3);
    }

    .action-buttons .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(46, 139, 87, 0.4);
        color: white;
        text-decoration: none;
    }

    .action-buttons .btn-outline {
        border: 2px solid #2E8B57;
        color: #2E8B57;
        background: white;
    }

    .action-buttons .btn-outline:hover {
        background: #f0faf6;
        transform: translateY(-2px);
        color: #2E8B57;
        text-decoration: none;
    }

    /* Processing Info Styles */
    .processing-info, .completed-info {
        border-radius: 12px;
        padding: 1.5rem;
        margin: 2rem 0;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }

    .processing-info {
        background: linear-gradient(135deg, #cfe2ff 0%, #e7f1ff 100%);
        border: 2px solid #0c5460;
    }

    .completed-info {
        background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
        border: 2px solid #155724;
    }

    /* Refresh Info */
    .refresh-info {
        background: linear-gradient(135deg, #e8f5e8 0%, #d4edda 100%);
        border: 2px solid #2E8B57;
        border-radius: 12px;
        padding: 1.5rem;
        margin: 2rem 0;
        display: flex;
        gap: 1.5rem;
        align-items: flex-start;
    }

    .info-icon {
        font-size: 2.5rem;
        color: #2E8B57;
        flex-shrink: 0;
        min-width: 60px;
        text-align: center;
    }

    .info-content h3 {
        color: #2E8B57;
        margin: 0 0 0.5rem 0;
        font-weight: 700;
    }

    .info-content p {
        color: #555;
        margin: 0.5rem 0;
        line-height: 1.6;
    }

    /* Animations */
    @keyframes scaleIn {
        from {
            opacity: 0;
            transform: scale(0.8);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    @keyframes slideInDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes pulse {
        0%, 100% {
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.3);
        }
        50% {
            box-shadow: 0 4px 20px rgba(13, 110, 253, 0.5);
        }
    }

    @media (max-width: 768px) {
        .success-content {
            padding: 2rem 1.5rem;
        }

        .success-content h1 {
            font-size: 1.8rem;
        }

        .next-steps {
            padding: 2rem 1.5rem;
        }

        .steps {
            grid-template-columns: 1fr;
        }

        .order-details {
            padding: 1.5rem;
        }

    /* Store Location Section */
    .store-location-section {
        background: white;
        border-radius: 12px;
        padding: 2rem;
        margin: 2.5rem 0;
        border: 1px solid #e9ecef;
        box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    }

    .store-location-section h3 {
        font-size: 1.3rem;
        color: #2E8B57;
        margin: 0 0 1rem 0;
        font-weight: 700;
    }

    .store-info-compact {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.75rem;
        background: #f8f9fa;
        padding: 1.25rem;
        border-radius: 8px;
        border-left: 4px solid #2E8B57;
    }

    .info-row {
        display: flex;
        align-items: center;
        gap: 1rem;
        font-size: 0.95rem;
    }

    .info-label {
        font-weight: 600;
        color: #2E8B57;
        min-width: 100px;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .info-label i {
        font-size: 1.1rem;
    }

    .info-value {
        color: #555;
        flex: 1;
    }

    @media (max-width: 768px) {
        .store-location-section {
            padding: 1.5rem;
            margin: 2rem 0;
        }

        .store-location-section h3 {
            font-size: 1.1rem;
        }

        .store-info-compact {
            padding: 1rem;
            gap: 0.5rem;
        }

        .info-row {
            font-size: 0.9rem;
            flex-direction: column;
            align-items: flex-start;
        }

        .info-label {
            min-width: auto;
        }

        #map {
            height: 250px !important;
        }
    }

        .action-buttons {
            gap: 1rem;
        }

        .action-buttons .btn {
            min-width: 160px;
            padding: 10px 24px;
            font-size: 0.95rem;
        }
    }
    </style>

    <!-- Leaflet JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>

    <script>
    // Initialize Leaflet Map
    document.addEventListener('DOMContentLoaded', function() {
        const storeLatitude = <?php echo STORE_LATITUDE; ?>;
        const storeLongitude = <?php echo STORE_LONGITUDE; ?>;
        const storeZoom = <?php echo STORE_ZOOM; ?>;
        
        // Create map
        const map = L.map('map').setView([storeLatitude, storeLongitude], storeZoom);
        
        // Add OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);
        
        // Add marker for store location
        const marker = L.marker([storeLatitude, storeLongitude], {
            icon: L.icon({
                iconUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-icon.png',
                shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
                iconSize: [25, 41],
                iconAnchor: [12, 41],
                popupAnchor: [1, -34],
                shadowSize: [41, 41]
            })
        }).addTo(map);
        
        // Add popup
        marker.bindPopup(`
            <div style="font-weight: bold; color: #2E8B57; margin-bottom: 0.5rem;">
                <?php echo STORE_NAME; ?>
            </div>
            <div style="font-size: 0.9rem; color: #666;">
                <p style="margin: 0.25rem 0;"><i class="fas fa-map-pin"></i> <?php echo STORE_ADDRESS; ?></p>
                <p style="margin: 0.25rem 0;"><i class="fas fa-phone"></i> <?php echo STORE_PHONE; ?></p>
            </div>
        `).openPopup();
    });
    
    // Auto-refresh halaman setiap 10 detik untuk menampilkan update status pembayaran
    let refreshCount = 0;
    const maxRefreshes = 300; // Refresh selama 50 menit (300 x 10 detik)
    
    function autoRefreshPage() {
        refreshCount++;
        if (refreshCount <= maxRefreshes) {
            location.reload();
        }
    }
    
    // Set auto-refresh interval (10 detik)
    setInterval(autoRefreshPage, 10000);
    
    // Also provide manual refresh button functionality
    document.addEventListener('DOMContentLoaded', function() {
        const refreshBtn = document.querySelector('[onclick*="location.reload"]');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', function(e) {
                e.preventDefault();
                location.reload();
            });
        }
    });
    </script>
</body>
</html>



