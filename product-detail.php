<?php
require_once 'config/database.php';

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
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['name']; ?> - Nanas Segar</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <div class="nav-logo">
                    <a href="index.php" style="text-decoration: none; color: inherit;">
                        <h2><i class="fas fa-pineapple"></i> Nanas Segar</h2>
                    </a>
                </div>
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="index.php" class="nav-link">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a href="products.php" class="nav-link">Produk</a>
                    </li>
                    <li class="nav-item">
                        <a href="about.php" class="nav-link">Tentang Kami</a>
                    </li>
                    <li class="nav-item">
                        <a href="contact.php" class="nav-link">Kontak</a>
                    </li>
                </ul>
                <div class="hamburger">
                    <span class="bar"></span>
                    <span class="bar"></span>
                    <span class="bar"></span>
                </div>
            </div>
        </nav>
    </header>

    <!-- Breadcrumb -->
    <section class="breadcrumb">
        <div class="container">
            <nav class="breadcrumb-nav">
                <a href="index.php">Beranda</a>
                <span>/</span>
                <a href="products.php">Produk</a>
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
                                <button type="button" class="qty-btn" onclick="decreaseQuantity()">-</button>
                                <input type="number" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                                <button type="button" class="qty-btn" onclick="increaseQuantity()">+</button>
                            </div>
                        </div>
                        <div class="action-buttons">
                            <a href="order.php?product_id=<?php echo $product['id']; ?>" 
                               class="btn btn-primary btn-large">
                                <i class="fas fa-shopping-cart"></i> Pesan Sekarang
                            </a>
                            <button type="button" class="btn btn-outline btn-large" onclick="addToWishlist()">
                                <i class="fas fa-heart"></i> Wishlist
                            </button>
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

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><i class="fas fa-pineapple"></i> Nanas Segar</h3>
                    <p>UMKM olahan nanas berkualitas tinggi dengan cita rasa autentik yang menggugah selera.</p>
                </div>
                <div class="footer-section">
                    <h4>Menu</h4>
                    <ul>
                        <li><a href="index.php">Beranda</a></li>
                        <li><a href="products.php">Produk</a></li>
                        <li><a href="about.php">Tentang Kami</a></li>
                        <li><a href="contact.php">Kontak</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Produk</h4>
                    <ul>
                        <li><a href="products.php?kategori=Elektronik">Elektronik</a></li>
                        <li><a href="products.php?kategori=Aksesoris">Aksesoris</a></li>
                        <li><a href="products.php?kategori=Lainnya">Lainnya</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Kontak</h4>
                    <p><i class="fas fa-phone"></i> +62 812-3456-7890</p>
                    <p><i class="fas fa-envelope"></i> info@nanassegar.com</p>
                    <p><i class="fas fa-map-marker-alt"></i> Jl. Nanas Segar No. 123</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Nanas Segar. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/script.js"></script>
    <script>
        function increaseQuantity() {
            const quantityInput = document.getElementById('quantity');
            const max = parseInt(quantityInput.getAttribute('max'));
            const current = parseInt(quantityInput.value);
            if (current < max) {
                quantityInput.value = current + 1;
            }
        }

        function decreaseQuantity() {
            const quantityInput = document.getElementById('quantity');
            const current = parseInt(quantityInput.value);
            if (current > 1) {
                quantityInput.value = current - 1;
            }
        }

        function addToWishlist() {
            alert('Produk ditambahkan ke wishlist!');
        }
    </script>
</body>
</html>


