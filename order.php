<?php
// Include config FIRST - session settings must be set before session_start()
require_once __DIR__ . '/config/config.php';

// Start session after config is loaded
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_customer_login();
$customer = current_customer();
$error = '';

$selected_product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

$sql_products = "SELECT ID_Produk AS id, Nama_Produk AS name, Harga AS price, Stok AS stock, Gambar 
                 FROM t_produk WHERE ID_Produk = ? LIMIT 1";
$stmt = $conn->prepare($sql_products);
$stmt->bind_param("i", $selected_product_id);
$stmt->execute();
$result_product = $stmt->get_result();
$product = $result_product->fetch_assoc();

// Redirect to products if product not found
if (!$product || $selected_product_id <= 0) {
    header('Location: products.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantity = max(1, (int) ($_POST['quantity'] ?? 1));
    
    if ($quantity > $product['stock']) {
        $error = 'Stok produk tidak mencukupi. Stok tersedia: ' . $product['stock'];
    } else {
        // Create temporary order without adding to cart
        // Store product data in session for direct checkout
        $_SESSION['direct_purchase'] = [
            'product_id' => $selected_product_id,
            'product_name' => $product['name'],
            'product_price' => $product['price'],
            'quantity' => $quantity,
            'subtotal' => $product['price'] * $quantity
        ];
        
        header('Location: checkout.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pesanan - Nanas Segar</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <section class="page-header">
        <div class="container">
            <h1>Pesan Produk</h1>
            <p>Pilih jumlah dan lanjutkan ke pembayaran</p>
        </div>
    </section>

    <section class="order-section">
        <div class="container">
            <div class="order-content">
                <div class="order-form-container">
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST" class="order-form">
                        <h2>Informasi Pelanggan</h2>
                        <div class="form-group">
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <input type="text" value="<?php echo htmlspecialchars($customer['name']); ?>" disabled>
                            </div>
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" value="<?php echo htmlspecialchars($customer['email']); ?>" disabled>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>No. WhatsApp</label>
                            <input type="text" value="<?php echo htmlspecialchars($customer['phone'] ?: '-'); ?>" disabled>
                        </div>

                        <h2>Detail Pesanan</h2>
                        <div class="form-group">
                            <label>Produk</label>
                            <div class="product-display">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                <p class="product-price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?> per item</p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="quantity">Jumlah</label>
                            <input type="number" name="quantity" id="quantity" min="1" max="<?php echo $product['stock']; ?>" value="1" required>
                            <small class="stock-info">Stok tersedia: <?php echo $product['stock']; ?> item</small>
                        </div>

                        <div class="order-summary">
                            <h3>Ringkasan Pesanan</h3>
                            <div class="summary-item">
                                <span>Produk:</span>
                                <span><?php echo htmlspecialchars($product['name']); ?></span>
                            </div>
                            <div class="summary-item">
                                <span>Harga Satuan:</span>
                                <span>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                            </div>
                            <div class="summary-item">
                                <span>Jumlah:</span>
                                <span id="summary-quantity">1</span>
                            </div>
                            <div class="summary-divider"></div>
                            <div class="summary-item" style="font-weight: bold; font-size: 1.1rem;">
                                <span>Total:</span>
                                <span id="summary-total">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-large">
                            <i class="fas fa-shopping-cart"></i> Pesan Sekarang
                        </button>
                    </form>
                </div>

                <div class="order-info">
                    <h3>Informasi Penting</h3>
                    <div class="info-item">
                        <i class="fas fa-credit-card"></i>
                        <div>
                            <h4>Metode Pembayaran</h4>
                            <p>Pilih metode pembayaran sesuai pilihan Anda.</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-box"></i>
                        <div>
                            <h4>Status Pesanan</h4>
                            <p>Status akan diperbarui menjadi diproses setelah pembayaran dikonfirmasi.</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-headset"></i>
                        <div>
                            <h4>Bantuan</h4>
                            <p>Hubungi kami jika membutuhkan bantuan terkait pesanan.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
        const quantityInput = document.getElementById('quantity');
        const summaryQuantity = document.getElementById('summary-quantity');
        const summaryTotal = document.getElementById('summary-total');
        const price = <?php echo $product['price']; ?>;
        const maxStock = <?php echo $product['stock']; ?>;

        function updateSummary() {
            const quantity = Math.max(1, parseInt(quantityInput.value) || 1);
            
            if (quantity > maxStock) {
                quantityInput.value = maxStock;
                return;
            }

            summaryQuantity.textContent = quantity;
            const total = price * quantity;
            summaryTotal.textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        quantityInput.addEventListener('input', updateSummary);
        document.addEventListener('DOMContentLoaded', updateSummary);
    </script>
</body>
</html>