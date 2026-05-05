<?php
// Include config FIRST
require_once __DIR__ . '/config/config.php';

// Prevent caching
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

// Start session after config
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_customer_login();
$customer = current_customer();

// Generate CSRF token
generateCSRFToken();

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header('Location: ' . APP_URL . '/customer-dashboard.php');
    exit;
}

// Get order details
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
$stmt->close();

if (!$order || $order['customer_email'] !== $customer['email']) {
    header('Location: ' . APP_URL . '/customer-dashboard.php');
    exit;
}

// Get payment ID
$payment_sql = "SELECT ID_Pembayaran FROM t_pembayaran WHERE ID_Pembelian = ?";
$payment_stmt = $conn->prepare($payment_sql);
$payment_stmt->bind_param("i", $order_id);
$payment_stmt->execute();
$payment_result = $payment_stmt->get_result()->fetch_assoc();
$payment_id = $payment_result['ID_Pembayaran'] ?? null;
$payment_stmt->close();

// Get review for this order if exists
$review = null;
if ($payment_id) {
    $review_sql = "SELECT 
                        ID_Ulasan,
                        Rating,
                        Isi_Ulasan,
                        COALESCE(Tanggal_Ulasan, NOW()) as Tanggal_Ulasan,
                        Isi_Balasan,
                        Tanggal_Balasan
                    FROM t_ulasan
                    WHERE ID_Pembayaran = ?
                    LIMIT 1";
    $review_stmt = $conn->prepare($review_sql);
    $review_stmt->bind_param("i", $payment_id);
    $review_stmt->execute();
    $review = $review_stmt->get_result()->fetch_assoc();
    $review_stmt->close();
}

// Handle review submission
$review_message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'submit_review') {
    error_log("Review submission received");
    error_log("POST data: " . json_encode($_POST));
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token'])) {
        $review_message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> CSRF token tidak ditemukan</div>';
        error_log("CSRF token not found in POST");
    } else if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $review_message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> CSRF token tidak valid</div>';
        error_log("CSRF token mismatch");
    } else if (!$payment_id) {
        $review_message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Pembayaran tidak ditemukan</div>';
        error_log("Payment ID not found");
    } else {
        $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
        $review_text = isset($_POST['review']) ? trim($_POST['review']) : '';
        
        error_log("Rating: $rating, Review text length: " . strlen($review_text));
        
        if ($rating < 1 || $rating > 5) {
            $review_message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Rating harus antara 1-5</div>';
            error_log("Rating validation failed: $rating");
        } else if (empty($review_text)) {
            $review_message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Komentar tidak boleh kosong</div>';
            error_log("Review text is empty");
        } else if (strlen($review_text) < 10) {
            $review_message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Komentar minimal 10 karakter (saat ini: ' . strlen($review_text) . ')</div>';
            error_log("Review text too short: " . strlen($review_text));
        } else {
            error_log("Validation passed, checking if review exists");
            
            // Check if review already exists
            if ($review) {
                // Update existing review
                error_log("Updating existing review");
                $update_sql = "UPDATE t_ulasan SET Rating = ?, Isi_Ulasan = ?, Tanggal_Ulasan = NOW() WHERE ID_Pembayaran = ?";
                $update_stmt = $conn->prepare($update_sql);
                
                if (!$update_stmt) {
                    $review_message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Database error: ' . $conn->error . '</div>';
                    error_log("Prepare failed: " . $conn->error);
                } else {
                    $update_stmt->bind_param("isi", $rating, $review_text, $payment_id);
                    
                    if ($update_stmt->execute()) {
                        $review_message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Ulasan berhasil diperbarui!</div>';
                        error_log("Review updated successfully");
                        
                        // Refresh review data
                        $review_sql = "SELECT 
                                            ID_Ulasan,
                                            Rating,
                                            Isi_Ulasan,
                                            COALESCE(Tanggal_Ulasan, NOW()) as Tanggal_Ulasan,
                                            Isi_Balasan,
                                            Tanggal_Balasan
                                        FROM t_ulasan
                                        WHERE ID_Pembayaran = ?
                                        LIMIT 1";
                        $review_stmt = $conn->prepare($review_sql);
                        $review_stmt->bind_param("i", $payment_id);
                        $review_stmt->execute();
                        $review = $review_stmt->get_result()->fetch_assoc();
                        $review_stmt->close();
                    } else {
                        $review_message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Gagal memperbarui ulasan: ' . $update_stmt->error . '</div>';
                        error_log("Execute failed: " . $update_stmt->error);
                    }
                    $update_stmt->close();
                }
            } else {
                // Insert new review
                error_log("Inserting new review");
                $insert_sql = "INSERT INTO t_ulasan (ID_Pembayaran, ID_User, Rating, Isi_Ulasan, Tanggal_Ulasan) VALUES (?, ?, ?, ?, NOW())";
                $insert_stmt = $conn->prepare($insert_sql);
                
                if (!$insert_stmt) {
                    $review_message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Database error: ' . $conn->error . '</div>';
                    error_log("Prepare failed: " . $conn->error);
                } else {
                    $insert_stmt->bind_param("isss", $payment_id, $customer['id'], $rating, $review_text);
                    
                    if ($insert_stmt->execute()) {
                        $review_message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Ulasan berhasil ditambahkan! Terima kasih atas feedback Anda.</div>';
                        error_log("Review inserted successfully");
                        
                        // Refresh review data
                        $review_sql = "SELECT 
                                            ID_Ulasan,
                                            Rating,
                                            Isi_Ulasan,
                                            COALESCE(Tanggal_Ulasan, NOW()) as Tanggal_Ulasan,
                                            Isi_Balasan,
                                            Tanggal_Balasan
                                        FROM t_ulasan
                                        WHERE ID_Pembayaran = ?
                                        LIMIT 1";
                        $review_stmt = $conn->prepare($review_sql);
                        $review_stmt->bind_param("i", $payment_id);
                        $review_stmt->execute();
                        $review = $review_stmt->get_result()->fetch_assoc();
                        $review_stmt->close();
                    } else {
                        $review_message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Gagal menambahkan ulasan: ' . $insert_stmt->error . '</div>';
                        error_log("Execute failed: " . $insert_stmt->error);
                    }
                    $insert_stmt->close();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview Pesanan - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <section class="order-preview-section">
        <div class="container">
            <!-- Back Button -->
            <div class="back-button">
                <a href="<?php echo APP_URL; ?>/customer-dashboard.php#tab-riwayat">
                    <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                </a>
            </div>

            <div class="preview-container">
                <!-- Order Header -->
                <div class="order-header">
                    <div>
                        <h1>Preview Pesanan</h1>
                        <p>Pesanan #<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></p>
                    </div>
                    <div class="status-badge" data-status="<?php echo strtolower($order['Status_Order']); ?>">
                        <i class="fas fa-check-circle"></i>
                        <?php echo ucfirst($order['Status_Order']); ?>
                    </div>
                </div>

                <!-- Order Details Grid -->
                <div class="preview-grid">
                    <!-- Product Info -->
                    <div class="card product-card">
                        <h3><i class="fas fa-box"></i> Detail Produk</h3>
                        <div class="product-preview">
                            <img src="<?php echo APP_URL; ?>/assets/images/products/<?php echo htmlspecialchars($order['Gambar']); ?>" alt="<?php echo htmlspecialchars($order['Nama_Produk']); ?>" class="product-image">
                            <div class="product-info">
                                <h4><?php echo htmlspecialchars($order['Nama_Produk']); ?></h4>
                                <p class="category"><?php echo htmlspecialchars($order['Kategori']); ?></p>
                                <div class="quantity-price">
                                    <span class="qty">Qty: <strong><?php echo (int)$order['Jumlah_Beli']; ?> pcs</strong></span>
                                    <span class="price">Rp <?php echo number_format($order['Total_Harga'], 0, ',', '.'); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Customer Info -->
                    <div class="card customer-card">
                        <h3><i class="fas fa-user"></i> Data Penerima</h3>
                        <div class="info-group">
                            <label>Nama</label>
                            <p><?php echo htmlspecialchars($order['customer_name']); ?></p>
                        </div>
                        <div class="info-group">
                            <label>Email</label>
                            <p><?php echo htmlspecialchars($order['customer_email']); ?></p>
                        </div>
                        <div class="info-group">
                            <label>Telepon</label>
                            <p><?php echo htmlspecialchars($order['customer_phone'] ?: '-'); ?></p>
                        </div>
                    </div>

                    <!-- Order Status -->
                    <div class="card status-card">
                        <h3><i class="fas fa-info-circle"></i> Status Pesanan</h3>
                        <div class="status-timeline">
                            <div class="timeline-item <?php echo in_array($order['Status_Order'], ['pending', 'diproses', 'selesai']) ? 'active' : ''; ?>">
                                <div class="timeline-dot"></div>
                                <div class="timeline-label">
                                    <strong>Pending</strong>
                                    <small>Menunggu pembayaran</small>
                                </div>
                            </div>
                            <div class="timeline-item <?php echo in_array($order['Status_Order'], ['diproses', 'selesai']) ? 'active' : ''; ?>">
                                <div class="timeline-dot"></div>
                                <div class="timeline-label">
                                    <strong>Diproses</strong>
                                    <small>Admin menyiapkan</small>
                                </div>
                            </div>
                            <div class="timeline-item <?php echo $order['Status_Order'] === 'selesai' ? 'active' : ''; ?>">
                                <div class="timeline-dot"></div>
                                <div class="timeline-label">
                                    <strong>Selesai</strong>
                                    <small>Siap diambil</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Info -->
                    <div class="card payment-card">
                        <h3><i class="fas fa-credit-card"></i> Pembayaran</h3>
                        <div class="info-group">
                            <label>Metode</label>
                            <p><?php echo htmlspecialchars($order['Metode_Bayar'] ?: '-'); ?></p>
                        </div>
                        <div class="info-group">
                            <label>Status</label>
                            <p>
                                <span class="payment-badge <?php echo strtolower($order['payment_status'] ?: 'pending'); ?>">
                                    <?php echo ucfirst($order['payment_status'] ?: 'pending'); ?>
                                </span>
                            </p>
                        </div>
                        <div class="info-group">
                            <label>Tanggal Bayar</label>
                            <p><?php echo $order['Tanggal_Bayar'] ? date('d/m/Y H:i', strtotime($order['Tanggal_Bayar'])) : '-'; ?></p>
                        </div>
                    </div>
                </div>

                <!-- Review Section -->
                <?php if ($order['Status_Order'] === 'selesai'): ?>
                <div class="review-section">
                    <!-- Display Review Message -->
                    <?php echo $review_message; ?>

                    <?php if ($review): ?>
                        <!-- Display Existing Review -->
                        <div class="review-header-wrapper">
                            <h2><i class="fas fa-comment-dots"></i> Ulasan Anda</h2>
                            <span class="feature-badge badge-available">
                                <i class="fas fa-check-circle"></i> Fitur Tersedia
                            </span>
                        </div>
                        <div class="review-card">
                            <!-- Customer Review -->
                            <div class="review-content">
                                <div class="review-header">
                                    <div class="reviewer-info">
                                        <div class="avatar">
                                            <i class="fas fa-user-circle"></i>
                                        </div>
                                        <div>
                                            <h4><?php echo htmlspecialchars($order['customer_name']); ?></h4>
                                            <p><?php echo date('d M Y', strtotime($review['Tanggal_Ulasan'])); ?></p>
                                        </div>
                                    </div>
                                    <div class="stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['Rating'] ? 'filled' : 'empty'; ?>"></i>
                                        <?php endfor; ?>
                                        <span class="rating-text"><?php echo $review['Rating']; ?>/5</span>
                                    </div>
                                </div>

                                <p class="review-text"><?php echo htmlspecialchars($review['Isi_Ulasan']); ?></p>
                            </div>

                            <!-- Admin Reply -->
                            <?php if ($review['Isi_Balasan']): ?>
                            <div class="admin-reply">
                                <div class="reply-header">
                                    <i class="fas fa-reply-all"></i>
                                    <span>Balasan dari Admin</span>
                                    <small><?php echo date('d M Y', strtotime($review['Tanggal_Balasan'])); ?></small>
                                </div>
                                <p class="reply-text"><?php echo htmlspecialchars($review['Isi_Balasan']); ?></p>
                            </div>
                            <?php endif; ?>

                            <!-- Edit Review Button -->
                            <div class="review-actions">
                                <button type="button" class="btn btn-secondary" onclick="toggleReviewForm()">
                                    <i class="fas fa-edit"></i> Edit Ulasan
                                </button>
                            </div>
                        </div>

                        <!-- Edit Review Form (Hidden) -->
                        <div id="review-form-container" class="review-form-container" style="display: none;">
                            <h3>Edit Ulasan Anda</h3>
                            <form method="POST" class="review-form">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="action" value="submit_review">
                                
                                <div class="form-group">
                                    <label for="rating">Rating <span class="required">*</span></label>
                                    <div class="rating-input">
                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" <?php echo ($review['Rating'] == $i) ? 'checked' : ''; ?>>
                                        <label for="star<?php echo $i; ?>" class="star-label"><i class="fas fa-star"></i></label>
                                        <?php endfor; ?>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="review">Komentar <span class="required">*</span></label>
                                    <textarea id="review" name="review" rows="4" placeholder="Tulis ulasan Anda..." minlength="10" maxlength="500" required><?php echo htmlspecialchars($review['Isi_Ulasan']); ?></textarea>
                                    <small class="char-count"><span id="char-count">0</span>/500</small>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Simpan Ulasan
                                    </button>
                                    <button type="button" class="btn btn-outline" onclick="toggleReviewForm()">
                                        <i class="fas fa-times"></i> Batal
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php else: ?>
                        <!-- Show Form to Add Review -->
                        <div class="review-header-wrapper">
                            <h2><i class="fas fa-star"></i> Berikan Ulasan</h2>
                            <span class="feature-badge badge-available">
                                <i class="fas fa-check-circle"></i> Fitur Tersedia
                            </span>
                        </div>
                        <p class="review-prompt">Bagikan pengalaman Anda dengan produk ini</p>
                        <div class="review-form-container">
                            <form method="POST" class="review-form">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="action" value="submit_review">
                                
                                <div class="form-group">
                                    <label for="rating">Rating <span class="required">*</span></label>
                                    <div class="rating-input">
                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" required>
                                        <label for="star<?php echo $i; ?>" class="star-label"><i class="fas fa-star"></i></label>
                                        <?php endfor; ?>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="review">Komentar <span class="required">*</span></label>
                                    <textarea id="review" name="review" rows="4" placeholder="Tulis ulasan Anda..." minlength="10" maxlength="500" required></textarea>
                                    <small class="char-count"><span id="char-count">0</span>/500</small>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-paper-plane"></i> Kirim Ulasan
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <!-- Show Message When Order Not Completed -->
                <div class="order-status-message">
                    <div class="status-alert">
                        <i class="fas fa-info-circle"></i>
                        <div class="alert-content">
                            <div class="alert-header">
                                <h3>Ulasan Belum Tersedia</h3>
                                <span class="feature-badge badge-unavailable">
                                    <i class="fas fa-lock"></i> Fitur Dikunci
                                </span>
                            </div>
                            <p>Fitur ulasan akan tersedia setelah pesanan Anda selesai diproses. Status pesanan saat ini: <strong><?php echo ucfirst($order['Status_Order']); ?></strong></p>
                            <p class="status-timeline-info">
                                <?php 
                                    $status_messages = [
                                        'pending' => 'Pesanan menunggu pembayaran. Setelah itu akan diproses oleh admin.',
                                        'diproses' => 'Pesanan sedang dipersiapkan oleh admin. Tunggu hingga selesai.'
                                    ];
                                    echo $status_messages[$order['Status_Order']] ?? '';
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="<?php echo APP_URL; ?>/customer-dashboard.php#tab-riwayat" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Kembali ke Riwayat Pembelian
                    </a>
                </div>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <style>
    /* Order Preview Section */
    .order-preview-section {
        padding: 3rem 0;
        background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
        min-height: 100vh;
    }

    .container {
        max-width: 1000px;
        margin: 0 auto;
        padding: 0 2rem;
    }

    .back-button {
        margin-bottom: 2rem;
    }

    .back-button a {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: #2E8B57;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .back-button a:hover {
        gap: 1rem;
        color: #3da070;
    }

    /* Preview Container */
    .preview-container {
        background: white;
        border-radius: 16px;
        padding: 2.5rem;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
    }

    /* Order Header */
    .order-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 2.5rem;
        padding-bottom: 2rem;
        border-bottom: 2px solid #f0f0f0;
    }

    .order-header h1 {
        margin: 0 0 0.5rem 0;
        color: #2E8B57;
        font-size: 2rem;
    }

    .order-header p {
        margin: 0;
        color: #999;
        font-size: 1.1rem;
    }

    .status-badge {
        background: linear-gradient(135deg, #d4edda, #c3e6cb);
        color: #155724;
        padding: 0.75rem 1.5rem;
        border-radius: 20px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    /* Preview Grid */
    .preview-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin-bottom: 3rem;
    }

    .card {
        background: #f9f9f9;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        padding: 1.75rem;
        transition: all 0.3s ease;
    }

    .card:hover {
        border-color: #2E8B57;
        box-shadow: 0 4px 16px rgba(46, 139, 87, 0.1);
    }

    .card h3 {
        margin: 0 0 1.5rem 0;
        color: #2E8B57;
        font-size: 1.2rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    /* Product Card */
    .product-preview {
        display: flex;
        gap: 1.5rem;
    }

    .product-image {
        width: 120px;
        height: 120px;
        border-radius: 8px;
        object-fit: cover;
        border: 2px solid #e9ecef;
    }

    .product-info h4 {
        margin: 0 0 0.5rem 0;
        color: #333;
        font-size: 1.05rem;
    }

    .category {
        color: #999;
        font-size: 0.9rem;
        margin: 0.5rem 0;
    }

    .quantity-price {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #e9ecef;
    }

    .qty, .price {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .price {
        font-size: 1.3rem;
        color: #2E8B57;
        font-weight: 700;
    }

    /* Info Group */
    .info-group {
        margin-bottom: 1.25rem;
    }

    .info-group:last-child {
        margin-bottom: 0;
    }

    .info-group label {
        display: block;
        font-size: 0.85rem;
        color: #999;
        text-transform: uppercase;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }

    .info-group p {
        margin: 0;
        color: #333;
        font-size: 0.95rem;
    }

    /* Status Timeline */
    .status-timeline {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .timeline-item {
        display: flex;
        gap: 1rem;
        align-items: flex-start;
        opacity: 0.5;
        transition: all 0.3s ease;
    }

    .timeline-item.active {
        opacity: 1;
    }

    .timeline-dot {
        width: 14px;
        height: 14px;
        background: #ddd;
        border-radius: 50%;
        margin-top: 4px;
        transition: all 0.3s ease;
    }

    .timeline-item.active .timeline-dot {
        background: #2E8B57;
        width: 20px;
        height: 20px;
        margin-top: 0;
        box-shadow: 0 0 0 4px rgba(46, 139, 87, 0.1);
    }

    .timeline-label strong {
        display: block;
        color: #333;
        margin-bottom: 0.25rem;
    }

    .timeline-item.active .timeline-label strong {
        color: #2E8B57;
        font-weight: 700;
    }

    .timeline-item.active .timeline-label small {
        color: #666;
    }

    .timeline-item:not(.active) .timeline-label strong {
        color: #999;
    }

    .timeline-label small {
        display: block;
        color: #999;
        font-size: 0.85rem;
    }

    /* Payment Badge */
    .payment-badge {
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-block;
    }

    .payment-badge.pending {
        background: #fff3cd;
        color: #856404;
    }

    .payment-badge.diproses {
        background: #cfe2ff;
        color: #084298;
    }

    .payment-badge.selesai {
        background: #d4edda;
        color: #155724;
    }

    /* Feature Badge */
    .feature-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .feature-badge i {
        font-size: 0.9rem;
    }

    .badge-available {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .badge-unavailable {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    /* Review Header Wrapper */
    .review-header-wrapper {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
    }

    .review-header-wrapper h2 {
        margin: 0;
        color: #2E8B57;
        font-size: 1.4rem;
    }

    /* Alert Header */
    .alert-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
        flex-wrap: wrap;
    }

    .alert-header h3 {
        margin: 0;
        color: #856404;
        font-size: 1.1rem;
    }

    /* Status Timeline Info */
    .status-timeline-info {
        color: #666;
        font-size: 0.95rem;
        margin: 0.5rem 0 0 0;
        line-height: 1.5;
    }
    .review-section {
        background: linear-gradient(135deg, #f0faf6 0%, #e8f5f2 100%);
        border: 2px solid #c3e6cb;
        border-radius: 12px;
        padding: 2rem;
        margin-bottom: 2rem;
    }

    .review-section h2 {
        margin: 0 0 1.5rem 0;
        color: #2E8B57;
        font-size: 1.4rem;
    }

    .review-card {
        background: white;
        border-radius: 12px;
        padding: 1.75rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    .review-content {
        margin-bottom: 2rem;
        padding-bottom: 2rem;
        border-bottom: 2px solid #f0f0f0;
    }

    .review-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
    }

    .reviewer-info {
        display: flex;
        gap: 1rem;
        align-items: flex-start;
    }

    .avatar {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #2E8B57, #3da070);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.8rem;
        flex-shrink: 0;
    }

    .reviewer-info h4 {
        margin: 0;
        color: #333;
        font-size: 1rem;
    }

    .reviewer-info p {
        margin: 0.25rem 0 0 0;
        color: #999;
        font-size: 0.85rem;
    }

    .stars {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .stars i {
        font-size: 1.2rem;
        color: #ffc107;
    }

    .stars i.empty {
        color: #ddd;
    }

    .rating-text {
        color: #666;
        font-weight: 600;
        margin-left: 0.5rem;
    }

    .review-text {
        color: #555;
        line-height: 1.6;
        margin: 0;
        font-size: 0.95rem;
    }

    /* Admin Reply */
    .admin-reply {
        background: #f9f9f9;
        border-left: 4px solid #2E8B57;
        padding: 1.25rem;
        border-radius: 8px;
    }

    .reply-header {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 0.75rem;
        color: #2E8B57;
        font-weight: 600;
        font-size: 0.95rem;
    }

    .reply-header small {
        margin-left: auto;
        color: #999;
        font-weight: 400;
        font-size: 0.8rem;
    }

    .reply-text {
        color: #555;
        line-height: 1.6;
        margin: 0;
        font-size: 0.9rem;
    }

    /* No Review Section */
    .no-review-section {
        background: linear-gradient(135deg, #f0faf6 0%, #e8f5f2 100%);
        border: 2px dashed #c3e6cb;
        border-radius: 12px;
        padding: 3rem 2rem;
        text-align: center;
        margin-bottom: 2rem;
    }

    .no-review-section i {
        font-size: 3rem;
        color: #2E8B57;
        margin-bottom: 1rem;
    }

    .no-review-section h3 {
        color: #2E8B57;
        margin: 0.5rem 0;
        font-size: 1.3rem;
    }

    .no-review-section p {
        color: #666;
        margin: 0.5rem 0 1.5rem 0;
    }

    /* Order Status Message */
    .order-status-message {
        margin-bottom: 2rem;
    }

    .status-alert {
        background: linear-gradient(135deg, #fff3cd 0%, #ffe8a3 100%);
        border: 2px solid #ffc107;
        border-radius: 12px;
        padding: 2rem;
        display: flex;
        align-items: flex-start;
        gap: 1.5rem;
    }

    .status-alert i {
        font-size: 2rem;
        color: #ff9800;
        flex-shrink: 0;
        margin-top: 0.25rem;
    }

    .alert-content h3 {
        margin: 0 0 0.5rem 0;
        color: #856404;
        font-size: 1.1rem;
    }

    .alert-content p {
        margin: 0;
        color: #666;
        line-height: 1.6;
    }

    /* Review Form Container */
    .review-form-container {
        background: white;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        padding: 2rem;
        margin-top: 1.5rem;
    }

    .review-form-container h3 {
        margin: 0 0 1.5rem 0;
        color: #333;
        font-size: 1.2rem;
    }

    .review-prompt {
        color: #666;
        margin: 0.5rem 0 1.5rem 0;
        font-size: 0.95rem;
    }

    /* Review Form */
    .review-form {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .form-group label {
        color: #333;
        font-weight: 600;
        font-size: 0.95rem;
    }

    .required {
        color: #e74c3c;
    }

    /* Rating Input */
    .rating-input {
        display: flex;
        gap: 0.75rem;
        flex-direction: row-reverse;
        justify-content: flex-end;
    }

    .rating-input input[type="radio"] {
        display: none;
    }

    .star-label {
        font-size: 1.8rem;
        color: #ddd;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
    }

    .rating-input input[type="radio"]:checked ~ .star-label,
    .star-label:hover,
    .star-label:hover ~ .star-label {
        color: #ffc107;
        transform: scale(1.15);
    }

    /* Textarea */
    textarea {
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-family: 'Poppins', sans-serif;
        font-size: 0.95rem;
        resize: vertical;
        transition: all 0.3s ease;
    }

    textarea:focus {
        outline: none;
        border-color: #2E8B57;
        box-shadow: 0 0 0 3px rgba(46, 139, 87, 0.1);
    }

    .char-count {
        display: block;
        color: #999;
        font-size: 0.85rem;
        text-align: right;
    }

    /* Form Actions */
    .form-actions {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
    }

    .btn-secondary {
        background: #6c757d;
        color: white;
        box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3);
    }

    .btn-secondary:hover {
        background: #5a6268;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
        color: white;
        text-decoration: none;
    }

    /* Review Actions */
    .review-actions {
        margin-top: 1.5rem;
        padding-top: 1.5rem;
        border-top: 1px solid #e9ecef;
        display: flex;
        gap: 1rem;
    }

    /* Alert Styles */
    .alert {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: flex-start;
        gap: 1rem;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert-danger {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 1rem;
        justify-content: center;
        flex-wrap: wrap;
    }

    .btn {
        padding: 12px 28px;
        font-size: 0.95rem;
        font-weight: 600;
        border-radius: 8px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .btn-primary {
        background: linear-gradient(135deg, #2E8B57, #3da070);
        color: white;
        box-shadow: 0 4px 12px rgba(46, 139, 87, 0.3);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(46, 139, 87, 0.4);
        color: white;
        text-decoration: none;
    }

    .btn-outline {
        background: white;
        color: #2E8B57;
        border: 2px solid #2E8B57;
    }

    .btn-outline:hover {
        background: #f0faf6;
        color: #3da070;
        border-color: #3da070;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .preview-container {
            padding: 1.5rem;
        }

        .order-header {
            flex-direction: column;
            gap: 1.5rem;
        }

        .order-header h1 {
            font-size: 1.5rem;
        }

        .preview-grid {
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }

        .product-preview {
            flex-direction: column;
        }

        .product-image {
            width: 100%;
            height: auto;
        }

        .review-header {
            flex-direction: column;
            gap: 1rem;
        }

        .review-header-wrapper {
            flex-direction: column;
            align-items: flex-start;
        }

        .review-header-wrapper h2 {
            font-size: 1.2rem;
        }

        .feature-badge {
            width: 100%;
            justify-content: center;
        }

        .alert-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .status-alert {
            flex-direction: column;
            gap: 1rem;
        }

        .status-alert i {
            font-size: 1.5rem;
        }

        .action-buttons {
            flex-direction: column;
        }

        .btn {
            width: 100%;
            justify-content: center;
        }

        .form-actions {
            flex-direction: column;
        }

        .form-actions .btn {
            width: 100%;
        }

        .rating-input {
            gap: 0.5rem;
        }

        .star-label {
            font-size: 1.5rem;
        }
    }
    </style>

    <script>
        // Toggle Review Form
        function toggleReviewForm() {
            const formContainer = document.getElementById('review-form-container');
            if (formContainer) {
                const isHidden = formContainer.style.display === 'none';
                formContainer.style.display = isHidden ? 'block' : 'none';
                setupCharacterCounter();
                if (!isHidden) return;
                setTimeout(() => {
                    formContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 100);
            }
        }

        // Setup Character Counter
        function setupCharacterCounter() {
            const reviewTextarea = document.getElementById('review');
            const charCount = document.getElementById('char-count');
            
            if (!reviewTextarea || !charCount) return;
            
            const updateCount = () => {
                charCount.textContent = reviewTextarea.value.length;
            };
            
            reviewTextarea.removeEventListener('input', updateCount);
            reviewTextarea.addEventListener('input', updateCount);
            updateCount();
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded, initializing...');
            setupCharacterCounter();
            
            // Find all review forms
            const reviewForms = document.querySelectorAll('.review-form');
            console.log('Found ' + reviewForms.length + ' form(s)');
            
            reviewForms.forEach((form, index) => {
                console.log('Setting up form ' + index);
                
                form.addEventListener('submit', function(e) {
                    console.log('Form submitted');
                    
                    const rating = document.querySelector('input[name="rating"]:checked');
                    const reviewText = document.getElementById('review');
                    
                    console.log('Rating:', rating ? rating.value : 'not selected');
                    console.log('Review:', reviewText ? reviewText.value : 'not found');
                    
                    // Validation
                    if (!rating) {
                        e.preventDefault();
                        alert('Mohon pilih rating terlebih dahulu');
                        return false;
                    }
                    
                    if (!reviewText || reviewText.value.trim().length === 0) {
                        e.preventDefault();
                        alert('Mohon tulis komentar');
                        return false;
                    }
                    
                    if (reviewText.value.trim().length < 10) {
                        e.preventDefault();
                        alert('Komentar minimal 10 karakter');
                        return false;
                    }
                    
                    console.log('Form validation passed, submitting...');
                    // Form will submit naturally
                });
            });
        });
    </script>
