<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
session_start();

require_customer_login();
$customer = current_customer();
$error = '';

// Get payment methods from database
$sql_methods = "SELECT Nama_Metode FROM t_metode_pembayaran WHERE Status_Aktif = 1 ORDER BY ID_Metode ASC";
$result_methods = $conn->query($sql_methods);
$payment_methods = [];
while ($row = $result_methods->fetch_assoc()) {
    $payment_methods[] = $row['Nama_Metode'];
}

$selected_product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

$sql_products = "SELECT ID_Produk AS id, Nama_Produk AS name, Harga AS price, Stok AS stock, Gambar 
                 FROM t_produk ORDER BY Nama_Produk";
$result_products = $conn->query($sql_products);
$products_cache = [];
while ($row = $result_products->fetch_assoc()) {
    $products_cache[$row['id']] = $row;
}
$result_products->data_seek(0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int) ($_POST['product_id'] ?? 0);
    $quantity = max(1, (int) ($_POST['quantity'] ?? 1));
    $payment_method = trim($_POST['payment_method'] ?? '');

    if ($product_id <= 0 || !isset($products_cache[$product_id])) {
        $error = 'Silakan pilih produk yang valid.';
    } elseif (!in_array($payment_method, $payment_methods)) {
        $error = 'Metode pembayaran tidak valid.';
    } else {
        $product = $products_cache[$product_id];
        if ($quantity > $product['stock']) {
            $error = 'Stok produk tidak mencukupi.';
        } else {
            $total_price = $product['price'] * $quantity;

            $conn->begin_transaction();
            try {
                $sql_order = "INSERT INTO t_pembelian (ID_User, ID_Produk, Tanggal_Beli, Jumlah_Beli, Total_Harga, Status_Order)
                              VALUES (?, ?, CURDATE(), ?, ?, 'pending')";
                $stmt_order = $conn->prepare($sql_order);
                $stmt_order->bind_param("iiid", $customer['id'], $product_id, $quantity, $total_price);
                $stmt_order->execute();
                $order_id = $conn->insert_id;

                $sql_payment = "INSERT INTO t_pembayaran (ID_Pembelian, Status, Metode_Bayar, Tanggal_Bayar)
                                VALUES (?, 'pending', ?, NULL)";
                $stmt_payment = $conn->prepare($sql_payment);
                $stmt_payment->bind_param("is", $order_id, $payment_method);
                $stmt_payment->execute();

                $sql_stock = "UPDATE t_produk SET Stok = Stok - ? WHERE ID_Produk = ?";
                $stmt_stock = $conn->prepare($sql_stock);
                $stmt_stock->bind_param("ii", $quantity, $product_id);
                $stmt_stock->execute();

                $conn->commit();
                header("Location: order-success.php?id=" . $order_id);
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Terjadi kesalahan saat membuat pesanan. Silakan coba lagi.';
            }
        }
    }
    $selected_product_id = $product_id;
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
            <p>Pilih produk dan metode pembayaran Anda</p>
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
                        <div class="form-row">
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
                            <label>No. Telepon</label>
                            <input type="text" value="<?php echo htmlspecialchars($customer['phone'] ?: '-'); ?>" disabled>
                        </div>

                        <h2>Detail Pesanan</h2>
                        <div class="form-group">
                            <label for="product_id">Produk</label>
                            <select name="product_id" id="product_id" required>
                                <option value="">-- Pilih Produk --</option>
                                <?php while($prod = $result_products->fetch_assoc()): ?>
                                    <option value="<?php echo $prod['id']; ?>"
                                            data-price="<?php echo $prod['price']; ?>"
                                            data-stock="<?php echo $prod['stock']; ?>"
                                            <?php echo $selected_product_id === (int)$prod['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($prod['name']); ?> - Rp <?php echo number_format($prod['price'], 0, ',', '.'); ?> (Stok: <?php echo $prod['stock']; ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="quantity">Jumlah</label>
                                <input type="number" name="quantity" id="quantity" min="1" value="<?php echo isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1; ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="payment_method">Metode Pembayaran</label>
                                <select name="payment_method" id="payment_method" required>
                                    <option value="">-- Pilih Metode --</option>
                                    <?php foreach ($payment_methods as $method): ?>
                                        <option value="<?php echo $method; ?>" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === $method) ? 'selected' : ''; ?>>
                                            <?php echo $method; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="order-summary">
                            <h3>Ringkasan Pesanan</h3>
                            <div class="summary-item">
                                <span>Total Produk:</span>
                                <span id="summary-quantity">1</span>
                            </div>
                            <div class="summary-item">
                                <span>Estimasi Total:</span>
                                <span id="summary-total">Rp 0</span>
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
                            <p>COD (Bayar di Tempat) atau Dana sesuai pilihan Anda.</p>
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
        const productSelect = document.getElementById('product_id');
        const quantityInput = document.getElementById('quantity');
        const summaryQuantity = document.getElementById('summary-quantity');
        const summaryTotal = document.getElementById('summary-total');

        function updateSummary() {
            const selectedOption = productSelect.options[productSelect.selectedIndex];
            const price = parseFloat(selectedOption.getAttribute('data-price')) || 0;
            const stock = parseInt(selectedOption.getAttribute('data-stock')) || 0;
            const quantity = Math.max(1, parseInt(quantityInput.value) || 1);

            if (stock && quantity > stock) {
                quantityInput.value = stock;
            }

            summaryQuantity.textContent = quantityInput.value;
            const total = price * quantityInput.value;
            summaryTotal.textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        productSelect.addEventListener('change', updateSummary);
        quantityInput.addEventListener('input', updateSummary);
        document.addEventListener('DOMContentLoaded', updateSummary);
    </script>
</body>
</html>