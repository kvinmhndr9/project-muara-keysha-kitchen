<?php
// Include config FIRST - session settings must be set before session_start()
require_once __DIR__ . '/config/config.php';

// Start session after config is loaded
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';

require_customer_login();
$customer = current_customer();

$error = '';

// Check if this is direct purchase or from cart
$is_direct_purchase = !empty($_SESSION['direct_purchase']);

if ($is_direct_purchase) {
    // Handle direct purchase
    $direct_purchase = $_SESSION['direct_purchase'];
    
    // Get fresh product data for stock info
    $stmt = $conn->prepare("SELECT ID_Produk AS id, Nama_Produk AS name, Harga AS price, Stok AS stock, Gambar AS image FROM t_produk WHERE ID_Produk = ?");
    $stmt->bind_param("i", $direct_purchase['product_id']);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    
    if (!$product) {
        header('Location: products.php');
        exit;
    }
    
    $cart_items = [
        [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => $direct_purchase['quantity'],
            'stock' => $product['stock'],
            'image' => $product['image'],
            'subtotal' => $product['price'] * $direct_purchase['quantity']
        ]
    ];
} else {
    // Handle regular cart
    $cart_items = get_cart_items_with_details();
}

// Check if cart/purchase is empty
if (empty($cart_items)) {
    header('Location: cart.php');
    exit;
}

// Get payment methods from database
$sql_methods = "SELECT ID_Metode, Nama_Metode, Deskripsi, Logo_Path FROM t_metode_pembayaran WHERE Status_Aktif = 1 ORDER BY ID_Metode ASC";
$result_methods = $conn->query($sql_methods);
$payment_methods = [];
while ($row = $result_methods->fetch_assoc()) {
    $payment_methods[] = $row;
}

// Calculate totals
$subtotal = 0;
$total_qty = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['subtotal'];
    $total_qty += $item['quantity'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';
    
    if (empty($payment_method)) {
        $error = 'Silakan pilih metode pembayaran terlebih dahulu.';
    } else {
        // Validate payment method
        $valid_method = false;
        foreach ($payment_methods as $method) {
            if (strtolower(trim($method['Nama_Metode'])) === strtolower(trim($payment_method))) {
                $valid_method = true;
                $payment_method = $method['Nama_Metode']; // Use normalized method name
                break;
            }
        }
        
        if (!$valid_method) {
            $error = 'Silakan pilih metode pembayaran yang valid.';
        } else {
            // Check stock again before creating order
            $stock_ok = true;
            foreach ($cart_items as $item) {
                // Make sure stock property exists
                $available_stock = isset($item['stock']) ? (int)$item['stock'] : 0;
                $quantity_ordered = (int)$item['quantity'];
                
                if ($quantity_ordered > $available_stock) {
                    $stock_ok = false;
                    $error = 'Stok produk "' . htmlspecialchars($item['name']) . '" tidak mencukupi. (Tersedia: ' . $available_stock . ', Diminta: ' . $quantity_ordered . ')';
                    break;
                }
            }
            
            if ($stock_ok) {
                $conn->begin_transaction();
                try {
                    // Create order for each item in cart
                    $order_ids = [];
                    
                    foreach ($cart_items as $item) {
                        $total_price = $item['price'] * $item['quantity'];
                        
                        $sql_order = "INSERT INTO t_pembelian (ID_User, ID_Produk, Tanggal_Beli, Jumlah_Beli, Total_Harga, Status_Order)
                                      VALUES (?, ?, NOW(), ?, ?, 'pending')";
                        $stmt_order = $conn->prepare($sql_order);
                        $stmt_order->bind_param("iiid", $customer['id'], $item['id'], $item['quantity'], $total_price);
                        $stmt_order->execute();
                        $order_id = $conn->insert_id;
                        $order_ids[] = $order_id;
                        
                        // Create payment record with selected method
                        $sql_payment = "INSERT INTO t_pembayaran (ID_Pembelian, Status, Metode_Bayar, Tanggal_Bayar)
                                        VALUES (?, 'pending', ?, NULL)";
                        $stmt_payment = $conn->prepare($sql_payment);
                        $stmt_payment->bind_param("is", $order_id, $payment_method);
                        $stmt_payment->execute();
                        
                        // Update stock
                        $sql_stock = "UPDATE t_produk SET Stok = Stok - ? WHERE ID_Produk = ?";
                        $stmt_stock = $conn->prepare($sql_stock);
                        $stmt_stock->bind_param("ii", $item['quantity'], $item['id']);
                        $stmt_stock->execute();
                    }
                    
                    $conn->commit();
                    
                    // Clear cart dan session
                    if (!$is_direct_purchase) {
                        clear_cart();
                    }
                    
                    // Clear direct purchase session
                    if (isset($_SESSION['direct_purchase'])) {
                        unset($_SESSION['direct_purchase']);
                    }
                    
                    // Redirect to payment confirmation page
                    header('Location: ' . APP_URL . '/payment-confirmation.php?id=' . $order_ids[0]);
                    exit;
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = 'Terjadi kesalahan saat membuat pesanan. Silakan coba lagi.';
                }
            }
        }
    }
}

// Set page title
$page_title = "Checkout";
$page_description = "Selesaikan pembayaran untuk pesanan Anda";

// Include header
include __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <h1><i class="fas fa-credit-card"></i> Checkout</h1>
        <p>Selesaikan pembayaran untuk pesanan Anda</p>
    </div>
</section>

<section class="checkout-section">
    <div class="container">
        <?php if ($error): ?>
            <div class="alert alert-danger" style="margin-bottom: 2rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="checkout-content">
            <div class="checkout-main">
                <div class="checkout-form-container">
                    <h2>Informasi Pelanggan</h2>
                    <div class="customer-info">
                        <div class="info-row">
                            <span class="info-label">Nama Lengkap:</span>
                            <span class="info-value"><?php echo htmlspecialchars($customer['name']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Email:</span>
                            <span class="info-value"><?php echo htmlspecialchars($customer['email']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">No. Telepon:</span>
                            <span class="info-value"><?php echo htmlspecialchars($customer['phone'] ?: '-'); ?></span>
                        </div>
                    </div>

                    <h2>Pengambilan Pesanan</h2>
                    <div class="pickup-info">
                        <div class="info-box">
                            <i class="fas fa-store"></i>
                            <div>
                                <h4>Ambil di Toko</h4>
                                <p>Pesanan akan diambil di lokasi toko:</p>
                                <p><strong>Harva Residence, Blok Harmonia 1, Sukamekar, RT 70, RW 19,<br>
                                Kelurahan Cigadung, Kecamatan Subang, Kabupaten Subang 41213</strong></p>
                            </div>
                        </div>
                    </div>

                    <h2>Metode Pembayaran</h2>
                    <form method="POST" class="checkout-form">
                        <div class="payment-methods">
                            <?php foreach ($payment_methods as $method): ?>
                                <div class="payment-method-item">
                                    <input type="radio" 
                                           name="payment_method" 
                                           id="payment_<?php echo $method['ID_Metode']; ?>" 
                                           value="<?php echo htmlspecialchars($method['Nama_Metode']); ?>"
                                           required>
                                    <label for="payment_<?php echo $method['ID_Metode']; ?>">
                                            <div class="payment-method-content">
                                            <div class="payment-icon">
                                                <?php if ($method['Logo_Path']): ?>
                                                    <img src="assets/images/payment/<?php echo htmlspecialchars($method['Logo_Path']); ?>" alt="<?php echo htmlspecialchars($method['Nama_Metode']); ?>" class="payment-logo">
                                                <?php else: ?>
                                                    <?php
                                                    $icon = 'fa-credit-card';
                                                    $method_name = strtolower($method['Nama_Metode']);
                                                    if (strpos($method_name, 'dana') !== false) {
                                                        $icon = 'fa-wallet';
                                                    } elseif (strpos($method_name, 'bri') !== false || strpos($method_name, 'bank') !== false) {
                                                        $icon = 'fa-university';
                                                    } elseif (strpos($method_name, 'seabank') !== false) {
                                                        $icon = 'fa-mobile-alt';
                                                    }
                                                    ?>
                                                    <i class="fas <?php echo $icon; ?>"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="payment-details">
                                                <h4><?php echo htmlspecialchars($method['Nama_Metode']); ?></h4>
                                                <?php if ($method['Deskripsi']): ?>
                                                    <p class="payment-info"><?php echo htmlspecialchars($method['Deskripsi']); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <button type="submit" class="btn btn-primary btn-large" style="width: 100%; margin-top: 2rem;">
                            <i class="fas fa-lock"></i> Proses Pembayaran
                        </button>
                    </form>
                </div>
            </div>

            <div class="checkout-sidebar">
                <div class="order-summary-card">
                    <h3>Ringkasan Pesanan</h3>
                    <div class="order-items">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="order-item">
                                <div class="item-info">
                                    <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                    <p><?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                                </div>
                                <div class="item-total">
                                    Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="order-totals">
                        <div class="total-row">
                            <span>Subtotal (<?php echo count($cart_items); ?> item):</span>
                            <span>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></span>
                        </div>
                        <div class="total-row">
                            <span>Biaya Pengiriman:</span>
                            <span>Rp 0 (Take Away)</span>
                        </div>
                        <div class="total-divider"></div>
                        <div class="total-row final">
                            <span>Total Pembayaran:</span>
                            <strong>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></strong>
                        </div>
                    </div>
                </div>

                <div class="info-card">
                    <h4><i class="fas fa-info-circle"></i> Informasi</h4>
                    <ul>
                        <li><i class="fas fa-store"></i> Pesanan diambil di toko</li>
                        <li><i class="fas fa-clock"></i> Pesanan siap setelah pembayaran dikonfirmasi</li>
                        <li><i class="fas fa-shield-alt"></i> Transaksi aman dan terpercaya</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.checkout-section {
    padding: 2rem 0 4rem;
}

.checkout-content {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 2rem;
    margin-top: 2rem;
}

.checkout-form-container {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.checkout-form-container h2 {
    font-size: 1.5rem;
    color: #333;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #2E8B57;
}

.customer-info, .pickup-info {
    margin-bottom: 2rem;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem 0;
    border-bottom: 1px solid #eee;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 600;
    color: #666;
}

.info-value {
    color: #333;
}

.pickup-info .info-box {
    background: #f8f9fa;
    border-left: 4px solid #2E8B57;
    padding: 1.5rem;
    border-radius: 8px;
    display: flex;
    gap: 1rem;
}

.pickup-info .info-box i {
    font-size: 2rem;
    color: #2E8B57;
}

.pickup-info .info-box h4 {
    margin-bottom: 0.5rem;
    color: #333;
}

.pickup-info .info-box p {
    color: #666;
    margin-bottom: 0.5rem;
}

.payment-methods {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-bottom: 2rem;
}

.payment-method-item {
    position: relative;
}

.payment-method-item input[type="radio"] {
    position: absolute;
    opacity: 0;
}

.payment-method-item label {
    display: block;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    padding: 2rem 1.5rem;
    cursor: pointer;
    transition: all 0.3s ease;
    background: white;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
}

.payment-method-item label:hover {
    border-color: #2E8B57;
    box-shadow: 0 3px 10px rgba(46, 139, 87, 0.12);
    transform: translateY(-1px);
}

.payment-method-item input[type="radio"]:checked + label {
    border-color: #2E8B57;
    background: linear-gradient(135deg, rgba(46, 139, 87, 0.08) 0%, rgba(46, 139, 87, 0.03) 100%);
    box-shadow: 0 4px 12px rgba(46, 139, 87, 0.18);
}

.payment-method-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 1rem;
}

.payment-icon {
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, #2E8B57 0%, #1e5f3f 100%);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    flex-shrink: 0;
    box-shadow: 0 3px 10px rgba(46, 139, 87, 0.2);
    overflow: hidden;
}

.payment-logo {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

.payment-details {
    flex: 1;
    min-width: 0;
}

.payment-details h4 {
    margin: 0 0 0.5rem 0;
    color: #1a1a1a;
    font-size: 1.1rem;
    font-weight: 600;
}

.payment-details p {
    color: #2E8B57;
    font-size: 0.85rem;
    margin: 0;
    line-height: 1.4;
}

.payment-info {
    color: #2E8B57 !important;
    font-size: 0.8rem !important;
    margin-top: 0.8rem !important;
    font-weight: 500;
    line-height: 1.5;
}

/* Responsive Design */
@media (max-width: 900px) {
    .payment-methods {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .payment-methods {
        grid-template-columns: 1fr;
    }
    
    .payment-method-item label {
        padding: 1rem;
    }
    
    .payment-icon {
        width: 50px;
        height: 50px;
        font-size: 1.3rem;
    }
    
    .payment-details h4 {
        font-size: 0.95rem;
    }
    
    .payment-details p {
        font-size: 0.75rem;
    }
}

@media (max-width: 480px) {
    .payment-methods {
        gap: 0.8rem;
    }
    
    .payment-method-item label {
        padding: 0.9rem;
    }
    
    .payment-method-content {
        gap: 0.8rem;
    }
    
    .payment-icon {
        width: 45px;
        height: 45px;
        font-size: 1.2rem;
    }
    
    .payment-details h4 {
        font-size: 0.9rem;
        margin-bottom: 0.2rem;
    }
    
    .payment-details p {
        font-size: 0.7rem;
    }
}

.checkout-sidebar {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.order-summary-card, .info-card {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.order-summary-card h3 {
    font-size: 1.3rem;
    color: #333;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #2E8B57;
}

.order-items {
    margin-bottom: 1.5rem;
}

.order-item {
    display: flex;
    justify-content: space-between;
    padding: 1rem 0;
    border-bottom: 1px solid #eee;
}

.order-item:last-child {
    border-bottom: none;
}

.item-info h4 {
    font-size: 1rem;
    color: #333;
    margin-bottom: 0.25rem;
}

.item-info p {
    color: #666;
    font-size: 0.9rem;
}

.item-total {
    font-weight: 600;
    color: #333;
}

.order-totals {
    margin-top: 1rem;
}

.total-row {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem 0;
    color: #666;
}

.total-row.final {
    border-top: 2px solid #2E8B57;
    margin-top: 1rem;
    padding-top: 1rem;
    font-size: 1.2rem;
    color: #333;
}

.total-divider {
    height: 1px;
    background: #eee;
    margin: 0.5rem 0;
}

.info-card h4 {
    font-size: 1.1rem;
    color: #333;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #2E8B57;
}

.info-card ul {
    list-style: none;
    padding: 0;
}

.info-card ul li {
    padding: 0.75rem 0;
    color: #666;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.info-card ul li i {
    color: #2E8B57;
    width: 20px;
}

@media (max-width: 968px) {
    .checkout-content {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkoutForm = document.querySelector('.checkout-form');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            const paymentMethodSelected = document.querySelector('input[name="payment_method"]:checked');
            
            if (!paymentMethodSelected) {
                e.preventDefault();
                alert('Silakan pilih metode pembayaran terlebih dahulu!');
                return false;
            }
        });
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
