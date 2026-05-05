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

$success_message = '';
$error_message = '';

// Get product ID
$product_id = intval($_GET['id'] ?? 0);
if ($product_id <= 0) {
    header('Location: products.php?error=' . urlencode('ID produk tidak valid.'));
    exit;
}

// Fetch product
$stmt = $conn->prepare("SELECT ID_Produk, Nama_Produk, Deskripsi, Harga, Stok, Gambar, Kategori 
                        FROM t_produk WHERE ID_Produk = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    header('Location: products.php?error=' . urlencode('Produk tidak ditemukan.'));
    exit;
}

// Upload folder
function products_upload_dir(): string {
    return __DIR__ . '/../assets/images/products/';
}

function delete_product_image(string $filename): void {
    if (!$filename) return;
    $path = products_upload_dir() . $filename;
    if (is_file($path)) @unlink($path);
}

function handle_image_upload(string $field_name, string $current_file = ''): string {
    if (!isset($_FILES[$field_name]) || $_FILES[$field_name]['error'] !== UPLOAD_ERR_OK) {
        return $current_file;
    }

    $extAllowed = ['jpg','jpeg','png','gif','webp'];
    $ext = strtolower(pathinfo($_FILES[$field_name]['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $extAllowed, true)) {
        throw new RuntimeException("Format tidak didukung.");
    }

    $upload_dir = products_upload_dir();
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $filename = uniqid("prod_", true) . "." . $ext;
    $dest = $upload_dir . $filename;

    if (!move_uploaded_file($_FILES[$field_name]['tmp_name'], $dest)) {
        throw new RuntimeException("Upload gagal.");
    }

    if ($current_file && $current_file !== $filename) {
        delete_product_image($current_file);
    }

    return $filename;
}

// Handle submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($token)) {
        header('Location: product-edit.php?id=' . $product_id . '&error=' . urlencode('Token tidak valid.'));
        exit;
    }

    try {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $cat = trim($_POST['category'] ?? '');

        if ($name === '' || $desc === '' || $price <= 0 || $stock < 0 || $cat === '') {
            throw new RuntimeException("Semua field wajib diisi.");
        }

        // upload image (if any)
        $image = handle_image_upload("imageFile", $product['Gambar']);

        $stmt = $conn->prepare("UPDATE t_produk 
            SET Nama_Produk=?, Deskripsi=?, Harga=?, Stok=?, Gambar=?, Kategori=? 
            WHERE ID_Produk=?");
        $stmt->bind_param("ssdissi", $name, $desc, $price, $stock, $image, $cat, $product_id);
        $stmt->execute();

        $success_message = "Produk berhasil diperbarui!";
    } catch (RuntimeException $e) {
        $error_message = $e->getMessage();
    }
}

// Get category options
$categoryOptions = [];
$res = $conn->query("SELECT DISTINCT Kategori FROM t_produk 
                     WHERE Kategori<>'' ORDER BY Kategori");
while ($row = $res->fetch_assoc()) $categoryOptions[] = $row['Kategori'];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
<div class="admin-container">

    <?php include __DIR__ . '/includes/admin-header.php'; ?>

    <div class="admin-content">

        <?php if ($error_message): ?>
            <div class="alert alert-danger"><i class="fas fa-times"></i> <?= $error_message ?></div>
        <?php endif; ?>

        <div class="page-header">
            <h1><i class="fas fa-edit"></i> Edit Produk</h1>
        </div>

        <div class="admin-card" style="max-width: 700px;">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken(); ?>">

                <div class="form-group">
                    <label>Nama Produk *</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($product['Nama_Produk']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Deskripsi *</label>
                    <textarea name="description" rows="4" required><?= htmlspecialchars($product['Deskripsi']); ?></textarea>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label>Harga *</label>
                        <input type="number" name="price" step="0.01" value="<?= $product['Harga']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Stok *</label>
                        <input type="number" name="stock" min="0" value="<?= $product['Stok']; ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Kategori *</label>
                    <input type="text" list="category-list" name="category" 
                           value="<?= htmlspecialchars($product['Kategori']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Gambar Produk</label>

                    <?php if ($product['Gambar']): ?>
                        <img src="../assets/images/products/<?= htmlspecialchars($product['Gambar']); ?>" 
                             style="max-width:200px;border-radius:8px;margin-bottom:12px;">
                    <?php endif; ?>

                    <input type="file" name="imageFile" accept="image/*">
                    <small style="color:#777;">Kosongkan jika tidak ingin mengganti gambar</small>
                </div>

                <div style="display:flex;gap:.5rem;justify-content:flex-end;margin-top:2rem;">
                    <a href="products.php" class="btn btn-secondary">Batal</a>
                    <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                </div>

            </form>
        </div>
    </div>
</div>

<datalist id="category-list">
    <?php foreach ($categoryOptions as $cat): ?>
        <option value="<?= htmlspecialchars($cat); ?>">
    <?php endforeach; ?>
</datalist>

<script>
<?php if ($success_message): ?>
    setTimeout(() => {
        window.location.href = 'products.php?success=<?= urlencode($success_message); ?>';
    }, 1500);
<?php endif; ?>
</script>

<style>
/* ========================================================= */
/*         FORM INPUT & CARD STYLE — RAPIH & MODERN          */
/* ========================================================= */

.admin-card {
    padding: 25px;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
}

/* Group rapi */
.form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 18px;
}

/* Label */
.form-group label {
    font-weight: 600;
    font-size: 14px;
    color: #333;
}

/* Input & textarea */
.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px 14px;
    font-size: 14px;
    border: 1px solid #d9d9d9;
    border-radius: 10px;
    background: #fafafa;
    transition: all .25s ease;
}

/* Fokus efek modern */
.form-group input:focus,
.form-group textarea:focus {
    border-color: #4CAF50;
    background: #fff;
    outline: none;
    box-shadow: 0 0 0 3px rgba(76,175,80,0.15);
}

textarea { min-height: 120px; }

/* Tombol */
.btn-primary, .btn-secondary {
    padding: 10px 20px;
    border-radius: 10px !important;
    font-size: 14px;
    font-weight: 600;
}

.btn-primary {
    background: #4CAF50;
    color: #fff;
    border: none;
}
.btn-primary:hover { background: #43a047; }

.btn-secondary {
    background: #999;
    color: #fff;
    border: none;
}
.btn-secondary:hover { background: #888; }

</style>

</body>
</html>
