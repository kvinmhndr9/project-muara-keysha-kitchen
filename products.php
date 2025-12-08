<?php
require_once 'config/config.php';
require_once 'config/database.php';
session_start();

// Ambil parameter kategori
$selected_category = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Query untuk produk
$sql = "SELECT 
            ID_Produk AS id,
            Nama_Produk AS name,
            Deskripsi AS description,
            Harga AS price,
            Gambar AS image,
            Stok AS stock,
            Kategori AS category_name
        FROM t_produk
        WHERE 1 = 1";

$params = [];
$types = "";

if ($selected_category !== '') {
    $sql .= " AND Kategori = ?";
    $params[] = $selected_category;
    $types .= "s";
}

if (!empty($search)) {
    $sql .= " AND (Nama_Produk LIKE ? OR Deskripsi LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result_products = $stmt->get_result();

// Ambil semua kategori untuk filter
$sql_categories = "SELECT DISTINCT Kategori FROM t_produk WHERE Kategori IS NOT NULL AND Kategori <> '' ORDER BY Kategori";
$result_categories = $conn->query($sql_categories);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produk - Nanas Segar</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <a href="index.php" class="nav-brand">
                    <img src="/pbo/assets/images/logo-keysha.png" alt="Keysha Kitchen" class="brand-logo" style="height: 40px; width: auto; margin-right: 10px;">
                    <span class="brand-name">Keysha Kitchen</span>
                </a>
                
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="index.php" class="nav-link">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a href="products.php" class="nav-link active">Produk</a>
                    </li>
                    <li class="nav-item">
                        <a href="index.php#about" class="nav-link">Tentang Kami</a>
                    </li>
                </ul>

                <div class="nav-actions">
                    <?php if (!empty($_SESSION['customer'])): ?>
                        <a href="customer-dashboard.php" class="nav-user-btn">
                            <i class="fas fa-user-circle"></i>
                            <span><?php echo htmlspecialchars($_SESSION['customer']['name']); ?></span>
                        </a>
                        <a href="auth/logout.php" class="nav-logout-btn">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Keluar</span>
                        </a>
                    <?php else: ?>
                        <a href="auth/login.php" class="nav-login-btn">
                            <i class="fas fa-user-circle"></i>
                            <span>Masuk</span>
                        </a>
                    <?php endif; ?>
                </div>

                <input type="checkbox" id="mobile-menu-toggle" class="mobile-menu-toggle">
                <label for="mobile-menu-toggle" class="hamburger">
                    <span class="bar"></span>
                    <span class="bar"></span>
                    <span class="bar"></span>
                </label>
            </div>
        </nav>
    </header>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Produk Kami</h1>
            <p>Berbagai olahan nanas lezat yang siap memanjakan lidah Anda</p>
        </div>
    </section>

    <!-- Filter Section -->
    <section class="filter-section">
        <div class="container">
            <div class="filter-container">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label for="kategori">Kategori:</label>
                        <select name="kategori" id="kategori">
                            <option value="">Semua Kategori</option>
                            <?php while($category = $result_categories->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($category['Kategori']); ?>" 
                                        <?php echo $selected_category === $category['Kategori'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['Kategori']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="search">Cari:</label>
                        <input type="text" name="search" id="search" 
                               placeholder="Cari produk..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="products.php" class="btn btn-secondary">Reset</a>
                </form>
            </div>
        </div>
    </section>

    <!-- Products Section -->
    <section class="products">
        <div class="container">
            <div class="products-grid">
                <?php if ($result_products->num_rows > 0): ?>
                    <?php while($product = $result_products->fetch_assoc()): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <img src="<?php echo $product['image'] ? 'assets/images/products/' . $product['image'] : 'assets/images/default-product.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <div class="product-category"><?php echo htmlspecialchars($product['category_name'] ?: 'Umum'); ?></div>
                            <?php if($product['stock'] <= 5): ?>
                                <div class="stock-warning">Stok Terbatas!</div>
                            <?php endif; ?>
                        </div>
                        <div class="product-content">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p><?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 100)) . (strlen($product['description'] ?? '') > 100 ? '...' : ''); ?></p>
                            <div class="product-price">
                                <span class="price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                                <span class="stock <?php echo $product['stock'] <= 0 ? 'out' : ($product['stock'] <= 5 ? 'low-stock' : ''); ?>">
                                    <?php echo $product['stock'] > 0 ? 'Stok: ' . $product['stock'] : 'Habis'; ?>
                                </span>
                            </div>
                            <div class="product-actions">
                                <a href="product-detail.php?id=<?php echo $product['id']; ?>" 
                                   class="btn-detail"><i class="fas fa-eye"></i> Detail</a>
                                <a href="<?php echo $product['stock'] > 0 ? 'order.php?product_id=' . $product['id'] : '#'; ?>" 
                                   class="btn-order <?php echo $product['stock'] <= 0 ? 'disabled' : ''; ?>"
                                   <?php echo $product['stock'] <= 0 ? 'onclick="return false;"' : ''; ?>>
                                   <i class="fas fa-shopping-cart"></i> <?php echo $product['stock'] > 0 ? 'Pesan' : 'Habis'; ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-products">
                        <i class="fas fa-search"></i>
                        <h3>Tidak ada produk ditemukan</h3>
                        <p>Coba gunakan kata kunci lain atau pilih kategori yang berbeda</p>
                        <a href="products.php" class="btn btn-primary">Lihat Semua Produk</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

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
</body>
</html>


