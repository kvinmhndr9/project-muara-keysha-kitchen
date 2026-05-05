<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Disable caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

require_admin_login();
$admin = current_admin();

$success_message = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$error_message = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';

function products_upload_dir(): string {
    return __DIR__ . '/../assets/images/products/';
}

function delete_product_image(string $filename): void {
    if (empty($filename)) {
        return;
    }
    $file_path = products_upload_dir() . $filename;
    if (is_file($file_path)) {
        @unlink($file_path);
    }
}

function handle_image_upload(string $field_name, string $current_file = ''): string {
    if (!isset($_FILES[$field_name]) || $_FILES[$field_name]['error'] !== UPLOAD_ERR_OK) {
        return $current_file;
    }

    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $file_extension = strtolower(pathinfo($_FILES[$field_name]['name'], PATHINFO_EXTENSION));

    if (!in_array($file_extension, $allowed_extensions, true)) {
        throw new RuntimeException('Format gambar tidak didukung.');
    }

    $upload_dir = products_upload_dir();
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $filename = uniqid('prod_', true) . '.' . $file_extension;
    $destination = $upload_dir . $filename;

    if (!move_uploaded_file($_FILES[$field_name]['tmp_name'], $destination)) {
        throw new RuntimeException('Gagal mengupload gambar.');
    }

    if ($current_file && $current_file !== $filename) {
        delete_product_image($current_file);
    }

    return $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($token)) {
        header('Location: products.php?error=' . urlencode('Token tidak valid.'));
        exit;
    } else {
        $action = $_POST['action'] ?? '';

        try {
            if ($action === 'add') {
                $name = trim($_POST['name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $price = floatval($_POST['price'] ?? 0);
                $stock = intval($_POST['stock'] ?? 0);
                $category = trim($_POST['category'] ?? '');

                if ($name === '' || $description === '' || $price <= 0 || $stock < 0 || $category === '') {
                    throw new RuntimeException('Semua field wajib diisi dengan benar.');
                }

                $image = handle_image_upload('imageFile', '');

                $sql = "INSERT INTO t_produk (Nama_Produk, Deskripsi, Harga, Stok, Gambar, Kategori)
                        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssdiss", $name, $description, $price, $stock, $image, $category);
                $stmt->execute();

                header('Location: products.php?success=' . urlencode('Produk berhasil ditambahkan!'));
                exit;
            }

            if ($action === 'edit') {
                $id = intval($_POST['id'] ?? 0);
                $name = trim($_POST['name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $price = floatval($_POST['price'] ?? 0);
                $stock = intval($_POST['stock'] ?? 0);
                $category = trim($_POST['category'] ?? '');
                $image = trim($_POST['image'] ?? '');

                if ($id <= 0 || $name === '' || $description === '' || $price <= 0 || $stock < 0 || $category === '') {
                    throw new RuntimeException('Semua field wajib diisi dengan benar.');
                }

                $image = handle_image_upload('imageFile', $image);

                $sql = "UPDATE t_produk
                        SET Nama_Produk = ?, Deskripsi = ?, Harga = ?, Stok = ?, Gambar = ?, Kategori = ?
                        WHERE ID_Produk = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssdissi", $name, $description, $price, $stock, $image, $category, $id);
                $stmt->execute();

                header('Location: products.php?success=' . urlencode('Produk berhasil diperbarui!'));
                exit;
            }

            if ($action === 'delete') {
                $id = intval($_POST['id'] ?? 0);
                if ($id <= 0) {
                    throw new RuntimeException('Produk tidak ditemukan.');
                }

                $stmt = $conn->prepare("SELECT Gambar FROM t_produk WHERE ID_Produk = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $image_row = $stmt->get_result()->fetch_assoc();

                $stmt = $conn->prepare("DELETE FROM t_produk WHERE ID_Produk = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();

                if (!empty($image_row['Gambar'])) {
                    delete_product_image($image_row['Gambar']);
                }

                header('Location: products.php?success=' . urlencode('Produk berhasil dihapus!'));
                exit;
            }
        } catch (RuntimeException $e) {
            $error_message = $e->getMessage();
        }
    }
}

$products = $conn->query("SELECT ID_Produk, Nama_Produk, Deskripsi, Harga, Stok, Gambar, Kategori FROM t_produk ORDER BY ID_Produk DESC");

$categoryOptions = [];
$categoryResult = $conn->query("SELECT DISTINCT Kategori FROM t_produk WHERE Kategori IS NOT NULL AND Kategori <> '' ORDER BY Kategori");
while ($row = $categoryResult->fetch_assoc()) {
    $categoryOptions[] = $row['Kategori'];
}

$edit_product = null;
$open_edit_modal = false;

$open_add_modal = (isset($_GET['open']) && $_GET['open'] === 'add');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Kelola Produk - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <?php include __DIR__ . '/includes/admin-header.php'; ?>
        
        <div class="admin-content">
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <div class="page-header">
                <div>
                    <h1><i class="fas fa-box"></i>Kelola Produk</h1>
                    <p>Create, read, update, delete produk</p>
                </div>
                <a href="products.php?open=add#addProductModal" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tambah Produk
                </a>
            </div>

            <div class="admin-card">
                <h3><i class="fas fa-list"></i> Daftar Produk</h3>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Gambar</th>
                                <th>Nama Produk</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($products->num_rows > 0): ?>
                                <?php while ($product = $products->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php $imgPath = $product['Gambar'] ? '../assets/images/products/' . htmlspecialchars($product['Gambar']) : '../assets/images/default-product.jpg'; ?>
                                        <img src="<?php echo $imgPath; ?>" alt="<?php echo htmlspecialchars($product['Nama_Produk']); ?>" class="product-image">
                                    </td>
                                    <td>
                                        <div class="product-info">
                                            <strong><?php echo htmlspecialchars($product['Nama_Produk']); ?></strong>
                                            <small><?php echo htmlspecialchars(substr($product['Deskripsi'], 0, 60)); ?><?php echo strlen($product['Deskripsi']) > 60 ? '...' : ''; ?></small>
                                        </div>
                                    </td>
                                    <td><span class="category-badge"><?php echo htmlspecialchars($product['Kategori'] ?: 'Umum'); ?></span></td>
                                    <td>Rp <?php echo number_format($product['Harga'], 0, ',', '.'); ?></td>
                                    <td>
                                        <span class="quantity <?php echo $product['Stok'] < 10 ? 'low-stock' : ''; ?>">
                                            <?php echo $product['Stok']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="product-edit.php?id=<?php echo $product['ID_Produk']; ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $product['ID_Produk']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?');">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">Belum ada produk.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <datalist id="category-list">
        <?php foreach ($categoryOptions as $categoryName): ?>
            <option value="<?php echo htmlspecialchars($categoryName); ?>">
        <?php endforeach; ?>
    </datalist>

    <div id="addProductModal" class="modal <?php echo $open_add_modal ? 'open' : ''; ?>">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2><i class="fas fa-plus"></i> Tambah Produk</h2>
                <a href="products.php" class="close" aria-label="Tutup">&times;</a>
            </div>
            <div class="modal-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group">
                        <label>Nama Produk *</label>
                        <input type="text" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Deskripsi *</label>
                        <textarea name="description" rows="3" required></textarea>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label>Harga *</label>
                            <input type="number" name="price" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label>Stok *</label>
                            <input type="number" name="stock" min="0" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Kategori *</label>
                        <input type="text" name="category" list="category-list" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Gambar Produk</label>
                        <input type="file" name="imageFile" accept="image/*">
                    </div>
                    
                    <div style="display: flex; gap: 0.5rem; justify-content: flex-end; margin-top: 1.5rem;">
                        <a href="products.php" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    </div>

    <script>
        // Auto-remove success message after page refresh
        window.addEventListener('load', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('success')) {
                // Remove success param from URL after page load
                setTimeout(function() {
                    // Clean URL tanpa success parameter
                    const newUrl = window.location.pathname;
                    window.history.replaceState({}, document.title, newUrl);
                }, 2000);
            }
        });
    </script>
</body>
</html>

