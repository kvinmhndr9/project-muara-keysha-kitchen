<?php
// Include config FIRST - session settings must be set before session_start()
require_once __DIR__ . '/config/config.php';

// Start session after config is loaded
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/cart.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    header('Location: products.php');
    exit;
}

// Ambil detail produk
$sql = "SELECT 
            ID_Produk AS id,
            Nama_Produk AS name,
            Deskripsi AS description,
            Harga AS price,
            Gambar AS image,
            Stok AS stock,
            Kategori AS category_name
        FROM t_produk 
        WHERE ID_Produk = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: products.php');
    exit;
}

$product = $result->fetch_assoc();

// Ambil produk terkait
$sql_related = "SELECT 
                    ID_Produk AS id,
                    Nama_Produk AS name,
                    Deskripsi AS description,
                    Harga AS price,
                    Gambar AS image,
                    Stok AS stock,
                    Kategori AS category_name
                FROM t_produk 
                WHERE Kategori = ? AND ID_Produk != ?
                ORDER BY RAND() LIMIT 4";
$stmt_related = $conn->prepare($sql_related);
$stmt_related->bind_param("si", $product['category_name'], $product_id);
$stmt_related->execute();
$result_related = $stmt_related->get_result();
?>
<?php
// Set page title
$page_title = $product['name'];
$page_description = substr(strip_tags($product['description']), 0, 160);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['name']; ?> - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <!-- Breadcrumb -->
    <section class="breadcrumb">
        <div class="container">
            <nav class="breadcrumb-nav">
                <a href="<?php echo APP_URL; ?>/index.php">Beranda</a>
                <span>/</span>
                <a href="<?php echo APP_URL; ?>/products.php">Produk</a>
                <span>/</span>
                <span><?php echo $product['name']; ?></span>
            </nav>
        </div>
    </section>

    <!-- Product Detail -->
    <section class="product-detail">
        <div class="container">
            <div class="product-detail-content">
                <div class="product-images">
                    <div class="main-image">
                        <img src="<?php echo $product['image'] ? 'assets/images/products/' . $product['image'] : 'assets/images/default-product.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" id="mainImage">
                    </div>
                </div>
                <div class="product-info">
                    <div class="product-category"><?php echo htmlspecialchars($product['category_name'] ?: 'Umum'); ?></div>
                    <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                    <div class="product-rating">
                        <div class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <span class="rating-text">(4.8/5 - 120 ulasan)</span>
                    </div>
                    <div class="product-price">
                        <span class="current-price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="product-description">
                        <h3>Deskripsi Produk</h3>
                        <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                    </div>
                    <div class="product-stock">
                        <span class="stock-label">Stok:</span>
                        <span class="stock-value <?php echo $product['stock'] <= 5 ? 'low-stock' : ''; ?>">
                            <?php echo $product['stock']; ?> tersedia
                        </span>
                    </div>
                    <div class="product-actions">
                        <div class="quantity-selector">
                            <label for="quantity">Jumlah:</label>
                            <div class="quantity-controls">
                                <input type="number" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                            </div>
                        </div>
                        <div class="action-buttons">
                            <?php if (!empty($_SESSION['customer'])): ?>
                                <button onclick="addToCart(<?php echo $product['id']; ?>)" 
                                        class="btn btn-primary btn-large">
                                    <i class="fas fa-shopping-cart"></i> Tambah ke Keranjang
                                </button>
                                <a href="cart.php" class="btn btn-outline btn-large">
                                    <i class="fas fa-shopping-bag"></i> Lihat Keranjang
                                </a>
                            <?php else: ?>
                                <a href="auth/login.php?redirect=<?php echo urlencode('product-detail.php?id=' . $product['id']); ?>" 
                                   class="btn btn-primary btn-large">
                                    <i class="fas fa-shopping-cart"></i> Login untuk Membeli
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Product Features -->
    <section class="product-features">
        <div class="container">
            <div class="features-grid">
                <div class="feature-item">
                    <i class="fas fa-leaf"></i>
                    <h4>100% Alami</h4>
                    <p>Terbuat dari nanas segar tanpa bahan pengawet berbahaya</p>
                </div>
                <div class="feature-item">
                    <i class="fas fa-shipping-fast"></i>
                    <h4>Pengiriman Cepat</h4>
                    <p>Pesanan dikirim dalam 1-2 hari kerja</p>
                </div>
                <div class="feature-item">
                    <i class="fas fa-shield-alt"></i>
                    <h4>Garansi Kualitas</h4>
                    <p>Garansi 100% kepuasan pelanggan</p>
                </div>
                <div class="feature-item">
                    <i class="fas fa-undo"></i>
                    <h4>Pengembalian Mudah</h4>
                    <p>Bebas retur dalam 7 hari</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Related Products -->
    <?php if ($result_related->num_rows > 0): ?>
    <section class="related-products">
        <div class="container">
            <div class="section-header">
                <h2>Produk Terkait</h2>
                <p>Produk lain yang mungkin Anda sukai</p>
            </div>
            <div class="products-grid">
                <?php while($related = $result_related->fetch_assoc()): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="<?php echo $related['image'] ? 'assets/images/products/' . $related['image'] : 'assets/images/default-product.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($related['name']); ?>">
                        <div class="product-category"><?php echo htmlspecialchars($related['category_name'] ?: 'Umum'); ?></div>
                    </div>
                    <div class="product-content">
                        <h3><?php echo htmlspecialchars($related['name']); ?></h3>
                        <p><?php echo htmlspecialchars(substr($related['description'] ?? '', 0, 100)); ?><?php echo strlen($related['description'] ?? '') > 100 ? '...' : ''; ?></p>
                        <div class="product-price">
                            <span class="price">Rp <?php echo number_format($related['price'], 0, ',', '.'); ?></span>
                        </div>
                        <a href="product-detail.php?id=<?php echo $related['id']; ?>" 
                           class="btn btn-outline">Lihat Detail</a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Customer Reviews -->
    <section class="customer-reviews">
        <div class="container">
            <div class="section-header">
                <h2><i class="fas fa-comments"></i> Ulasan Pelanggan</h2>
                <p>Ulasan asli dari pelanggan yang telah membeli dan mencoba produk ini</p>
            </div>
            <?php
            // Query untuk ulasan real-time
            $sql_reviews = "SELECT 
                                u.ID_Ulasan,
                                u.Rating,
                                u.Isi_Ulasan,
                                u.Tanggal_Ulasan,
                                usr.Nama AS customer_name,
                                tp.Tanggal_Bayar
                            FROM t_ulasan u
                            INNER JOIN t_user usr ON usr.ID_User = u.ID_User
                            INNER JOIN t_pembayaran tp ON tp.ID_Pembayaran = u.ID_Pembayaran
                            INNER JOIN t_pembelian pb ON pb.ID_Pembelian = tp.ID_Pembelian
                            WHERE pb.ID_Produk = ? AND (tp.Status = 'selesai' OR pb.Status_Order = 'selesai')
                            ORDER BY u.Tanggal_Ulasan DESC
                            LIMIT 10";
            $stmt_reviews = $conn->prepare($sql_reviews);
            $stmt_reviews->bind_param("i", $product_id);
            $stmt_reviews->execute();
            $result_reviews = $stmt_reviews->get_result();
            
            if ($result_reviews->num_rows > 0): ?>
                <div class="reviews-grid">
                    <?php while($review = $result_reviews->fetch_assoc()): ?>
                    <div class="review-card shadow-card">
                        <div class="review-header">
                            <div class="reviewer-avatar">
                                <i class="fas fa-user-circle"></i>
                            </div>
                            <div class="reviewer-info">
                                <h4><?php echo htmlspecialchars($review['customer_name']); ?></h4>
                                <span class="review-date"><?php echo date('d M Y', strtotime($review['Tanggal_Ulasan'] ?? $review['Tanggal_Bayar'])); ?></span>
                            </div>
                            <div class="review-rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= $review['Rating'] ? 'filled' : ''; ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="review-content">
                            <p><?php echo nl2br(htmlspecialchars($review['Isi_Ulasan'])); ?></p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-reviews text-center">
                    <i class="fas fa-comment-dots fa-3x"></i>
                    <p>Belum ada ulasan untuk produk ini.</p>
                    <p>Jadilah yang pertama memberikan ulasan setelah pembelian Anda!</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
        function addToCart(productId) {
            const quantity = document.getElementById('quantity').value;
            
            // Send AJAX request instead of form submit
            const formData = new FormData();
            formData.append('action', 'add');
            formData.append('product_id', productId);
            formData.append('quantity', quantity);
            
            fetch('cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                // Update cart count in header
                updateCartCount();
                
                // Show success message
                showNotification('Produk berhasil ditambahkan ke keranjang!', 'success');
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Gagal menambahkan produk ke keranjang', 'error');
            });
        }
        
        function updateCartCount() {
            // Fetch cart count from server
            fetch('api/cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.getElementById('cart-count');
                if (data.count > 0) {
                    if (!cartCount) {
                        // Create cart count badge if it doesn't exist
                        const cartBtn = document.querySelector('.nav-cart-btn');
                        const newBadge = document.createElement('span');
                        newBadge.id = 'cart-count';
                        newBadge.className = 'cart-count';
                        newBadge.textContent = data.count;
                        cartBtn.appendChild(newBadge);
                    } else {
                        cartCount.textContent = data.count;
                    }
                } else {
                    if (cartCount) {
                        cartCount.remove();
                    }
                }
            })
            .catch(error => console.error('Error updating cart count:', error));
        }
        
        function showNotification(message, type = 'info') {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.textContent = message;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: ${type === 'success' ? '#2E8B57' : '#dc3545'};
                color: white;
                padding: 1rem 1.5rem;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 9999;
                animation: slideIn 0.3s ease-in-out;
            `;
            
            document.body.appendChild(notification);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease-in-out';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
    </script>
    
    <style>
        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(400px);
                opacity: 0;
            }
        }
    </style>
    
</body>
</html>
