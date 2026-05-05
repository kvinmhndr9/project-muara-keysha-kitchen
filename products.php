<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// Start session after config is loaded
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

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

// Set page title
$page_title = "Produk";
$page_description = "Jelajahi berbagai produk olahan nanas berkualitas dari Keysha Kitchen";

// Include header
include __DIR__ . '/includes/header.php';
?>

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
                    <a href="<?php echo APP_URL; ?>/products.php" class="btn btn-secondary">Reset</a>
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
                                   class="btn-detail"><i class="fas fa-eye"></i> Lihat</a>
                                <a href="<?php echo $product['stock'] > 0 ? 'order.php?product_id=' . $product['id'] : '#'; ?>" 
                                   class="btn-order <?php echo $product['stock'] <= 0 ? 'disabled' : ''; ?>">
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
                        <a href="<?php echo APP_URL; ?>/products.php" class="btn btn-primary">Lihat Semua Produk</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?>
