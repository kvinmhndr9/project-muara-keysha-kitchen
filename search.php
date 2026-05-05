<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// Start session after config is loaded
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'relevance';

$results = [];
$total_results = 0;

if (!empty($query)) {
    // Build search query
    $sql = "SELECT 
                ID_Produk AS id,
                Nama_Produk AS name,
                Deskripsi AS description,
                Harga AS price,
                Gambar AS image,
                Stok AS stock,
                Kategori AS category_name
            FROM t_produk 
            WHERE (Nama_Produk LIKE ? OR Deskripsi LIKE ?)";
    
    $params = ["%$query%", "%$query%"];
    $types = "ss";
    
    if ($category !== '') {
        $sql .= " AND Kategori = ?";
        $params[] = $category;
        $types .= "s";
    }
    
    // Add sorting
    switch ($sort) {
        case 'price_low':
            $sql .= " ORDER BY Harga ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY Harga DESC";
            break;
        case 'name':
            $sql .= " ORDER BY Nama_Produk ASC";
            break;
        case 'newest':
            $sql .= " ORDER BY ID_Produk DESC";
            break;
        default: // relevance
            $sql .= " ORDER BY 
                CASE 
                    WHEN Nama_Produk LIKE ? THEN 1
                    WHEN Deskripsi LIKE ? THEN 2
                    ELSE 3
                END, Nama_Produk ASC";
            $params[] = "%$query%";
            $params[] = "%$query%";
            $types .= "ss";
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $results = $result->fetch_all(MYSQLI_ASSOC);
    $total_results = count($results);
}

// Get categories for filter
$sql_categories = "SELECT DISTINCT Kategori FROM t_produk WHERE Kategori IS NOT NULL AND Kategori <> '' ORDER BY Kategori";
$result_categories = $conn->query($sql_categories);

// Set page title
$page_title = "Pencarian Produk";
$page_description = "Temukan produk olahan nanas yang Anda cari";

// Include header
include __DIR__ . '/includes/header.php';
?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Pencarian Produk</h1>
            <p>Temukan produk nanas yang Anda cari</p>
        </div>
    </section>

    <!-- Search Section -->
    <section class="search-section">
        <div class="container">
            <div class="search-container">
                <form method="GET" class="search-form">
                    <div class="search-input-group">
                        <input type="text" name="q" value="<?php echo htmlspecialchars($query); ?>" 
                               placeholder="Cari produk..." class="search-input" required>
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    
                    <div class="search-filters">
                        <div class="filter-group">
                            <label for="kategori">Kategori:</label>
                            <select name="kategori" id="kategori">
                                <option value="">Semua Kategori</option>
                                <?php while($cat = $result_categories->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($cat['Kategori']); ?>" 
                                            <?php echo $category === $cat['Kategori'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['Kategori']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="sort">Urutkan:</label>
                            <select name="sort" id="sort">
                                <option value="relevance" <?php echo $sort == 'relevance' ? 'selected' : ''; ?>>Relevansi</option>
                                <option value="name" <?php echo $sort == 'name' ? 'selected' : ''; ?>>Nama A-Z</option>
                                <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Harga Terendah</option>
                                <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Harga Tertinggi</option>
                                <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Terbaru</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Results Section -->
    <section class="search-results">
        <div class="container">
            <?php if (!empty($query)): ?>
                <div class="results-header">
                    <h2>Hasil Pencarian untuk "<?php echo htmlspecialchars($query); ?>"</h2>
                    <p><?php echo $total_results; ?> produk ditemukan</p>
                </div>
                
                <?php if ($total_results > 0): ?>
                    <div class="products-grid">
                        <?php foreach ($results as $product): ?>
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
                                <p><?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 100)); ?><?php echo strlen($product['description'] ?? '') > 100 ? '...' : ''; ?></p>
                                <div class="product-price">
                                    <span class="price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                                    <span class="stock">Stok: <?php echo $product['stock']; ?></span>
                                </div>
                                <div class="product-actions">
                                    <a href="product-detail.php?id=<?php echo $product['id']; ?>" 
                                       class="btn btn-outline">Lihat Detail</a>
                                    <a href="order.php?product_id=<?php echo $product['id']; ?>" 
                                       class="btn btn-primary">Pesan</a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <h3>Tidak ada produk ditemukan</h3>
                        <p>Coba gunakan kata kunci lain atau pilih kategori yang berbeda</p>
                        <a href="<?php echo APP_URL; ?>/products.php" class="btn btn-primary">Lihat Semua Produk</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="search-tips">
                    <h2>Tips Pencarian</h2>
                    <div class="tips-grid">
                        <div class="tip-card">
                            <i class="fas fa-lightbulb"></i>
                            <h4>Gunakan Kata Kunci Spesifik</h4>
                            <p>Contoh: "keripik nanas", "jus nanas", "manisan nanas"</p>
                        </div>
                        <div class="tip-card">
                            <i class="fas fa-filter"></i>
                            <h4>Gunakan Filter Kategori</h4>
                            <p>Pilih kategori untuk mempersempit hasil pencarian</p>
                        </div>
                        <div class="tip-card">
                            <i class="fas fa-sort"></i>
                            <h4>Urutkan Hasil</h4>
                            <p>Urutkan berdasarkan relevansi, harga, atau nama</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?><style>
.search-section {
    padding: 2rem 0;
    background: #f8f9fa;
}

.search-container {
    max-width: 800px;
    margin: 0 auto;
    background: white;
    padding: 2rem;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.search-form {
    margin-bottom: 0;
}

.search-input-group {
    display: flex;
    margin-bottom: 1.5rem;
}

.search-input {
    flex: 1;
    padding: 1rem;
    border: 2px solid #ddd;
    border-radius: 10px 0 0 10px;
    font-size: 1rem;
    outline: none;
    transition: border-color 0.3s ease;
}

.search-input:focus {
    border-color: #2E8B57;
}

.search-btn {
    padding: 1rem 2rem;
    background: #2E8B57;
    color: white;
    border: none;
    border-radius: 0 10px 10px 0;
    cursor: pointer;
    font-size: 1rem;
    transition: background-color 0.3s ease;
}

.search-btn:hover {
    background: #3a9d5e;
}

.search-filters {
    display: flex;
    gap: 2rem;
    flex-wrap: wrap;
}

.filter-group {
    flex: 1;
    min-width: 200px;
}

.filter-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: #333;
}

.filter-group select {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 0.9rem;
}

.search-results {
    padding: 2rem 0;
}

.results-header {
    text-align: center;
    margin-bottom: 3rem;
}

.results-header h2 {
    color: #2E8B57;
    margin-bottom: 0.5rem;
}

.results-header p {
    color: #666;
    font-size: 1.1rem;
}

.no-results {
    text-align: center;
    padding: 4rem 2rem;
    color: #666;
}

.no-results i {
    font-size: 4rem;
    color: #ddd;
    margin-bottom: 1rem;
}

.no-results h3 {
    margin-bottom: 1rem;
    color: #333;
}

.search-tips {
    padding: 4rem 0;
}

.search-tips h2 {
    text-align: center;
    color: #2E8B57;
    margin-bottom: 3rem;
}

.tips-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
}

.tip-card {
    text-align: center;
    padding: 2rem;
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.tip-card i {
    font-size: 3rem;
    color: #2E8B57;
    margin-bottom: 1rem;
}

.tip-card h4 {
    color: #2E8B57;
    margin-bottom: 1rem;
}

.tip-card p {
    color: #666;
    line-height: 1.6;
}

@media (max-width: 768px) {
    .search-filters {
        flex-direction: column;
    }
    
    .search-input-group {
        flex-direction: column;
    }
    
    .search-input {
        border-radius: 10px;
        margin-bottom: 1rem;
    }
    
    .search-btn {
        border-radius: 10px;
    }
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
