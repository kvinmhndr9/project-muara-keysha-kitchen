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

$message = '';
$message_type = '';

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $product_id = (int)($_POST['product_id'] ?? 0);
            $quantity = (int)($_POST['quantity'] ?? 1);
            $result = add_to_cart($product_id, $quantity);
            $message = $result['message'];
            $message_type = $result['success'] ? 'success' : 'error';
        } elseif ($_POST['action'] === 'update') {
            $index = (int)($_POST['index'] ?? -1);
            $quantity = (int)($_POST['quantity'] ?? 1);
            $result = update_cart_item($index, $quantity);
            $message = $result['message'];
            $message_type = $result['success'] ? 'success' : 'error';
        } elseif ($_POST['action'] === 'remove') {
            $index = (int)($_POST['index'] ?? -1);
            $result = remove_cart_item($index);
            $message = $result['message'];
            $message_type = $result['success'] ? 'success' : 'error';
        } elseif ($_POST['action'] === 'clear') {
            $result = clear_cart();
            $message = $result['message'];
            $message_type = 'success';
        }
    }
}

// Handle add to cart from URL
if (isset($_GET['add'])) {
    $product_id = (int)$_GET['add'];
    $quantity = isset($_GET['quantity']) ? (int)$_GET['quantity'] : 1;
    $result = add_to_cart($product_id, $quantity);
    $message = $result['message'];
    $message_type = $result['success'] ? 'success' : 'error';
}

// Get cart items with fresh data
$cart_items = get_cart_items_with_details();
$cart_total = 0;
foreach ($cart_items as $item) {
    $cart_total += $item['subtotal'];
}

// Set page title
$page_title = "Keranjang Belanja";
$page_description = "Kelola produk dalam keranjang belanja Anda";

// Include header
include __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <h1><i class="fas fa-shopping-cart"></i> Keranjang Belanja</h1>
        <p>Kelola produk dalam keranjang Anda</p>
    </div>
</section>

<section class="cart-section">
    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>" style="margin-bottom: 2rem;">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <div class="cart-empty">
                <div class="empty-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h2>Keranjang Anda Kosong</h2>
                <p>Tambahkan produk ke keranjang untuk melanjutkan belanja</p>
                <a href="<?php echo APP_URL; ?>/products.php" class="btn btn-primary">
                    <i class="fas fa-shopping-bag"></i> Belanja Sekarang
                </a>
            </div>
        <?php else: ?>
            <div class="cart-content">
                <div class="cart-items">
                    <div class="cart-header">
                        <h2>Produk di Keranjang (<?php echo count($cart_items); ?>)</h2>
                    </div>
                    
                    <?php foreach ($cart_items as $index => $item): ?>
                        <div class="cart-item">
                            <div class="item-image">
                                <img src="<?php echo $item['image'] ? 'assets/images/products/' . htmlspecialchars($item['image']) : 'assets/images/default-product.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>">
                            </div>
                            <div class="item-details">
                                <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                <p class="item-price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?> per item</p>
                                <p class="item-stock">Stok: <?php echo $item['stock']; ?></p>
                            </div>
                            <div class="item-quantity">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="index" value="<?php echo $index; ?>">
                                    <div class="quantity-controls">
                                        <label>Jumlah:</label>
                                        <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                               min="1" max="<?php echo $item['stock']; ?>" 
                                               onchange="this.form.submit()">
                                        <button type="submit" class="btn-update" title="Update">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                    </div>
                                </form>
                            </div>
                            <div class="item-subtotal">
                                <strong>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></strong>
                            </div>
                            <div class="item-actions">
                                <form method="POST" onsubmit="return confirm('Hapus produk ini dari keranjang?');">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="index" value="<?php echo $index; ?>">
                                    <button type="submit" class="btn-remove" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="cart-actions">
                        <form method="POST" onsubmit="return confirm('Hapus semua produk dari keranjang?');">
                            <input type="hidden" name="action" value="clear">
                            <button type="submit" class="btn btn-outline">
                                <i class="fas fa-trash-alt"></i> Hapus Semua
                            </button>
                        </form>
                        <a href="<?php echo APP_URL; ?>/products.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Lanjutkan Belanja
                        </a>
                    </div>
                </div>

                <div class="cart-summary">
                    <div class="summary-card">
                        <h3>Ringkasan Pesanan</h3>
                        <div class="summary-item">
                            <span>Total Produk:</span>
                            <span><?php echo count($cart_items); ?> item</span>
                        </div>
                        <div class="summary-item">
                            <span>Total Jumlah:</span>
                            <span><?php 
                                $total_qty = 0;
                                foreach ($cart_items as $item) {
                                    $total_qty += $item['quantity'];
                                }
                                echo $total_qty;
                            ?></span>
                        </div>
                        <div class="summary-divider"></div>
                        <div class="summary-total">
                            <span>Total Harga:</span>
                            <strong>Rp <?php echo number_format($cart_total, 0, ',', '.'); ?></strong>
                        </div>
                        <a href="checkout.php" class="btn btn-primary btn-large" style="width: 100%; margin-top: 1.5rem;">
                            <i class="fas fa-credit-card"></i> Lanjut ke Pembayaran
                        </a>
                    </div>

                    <div class="info-card">
                        <h4><i class="fas fa-info-circle"></i> Informasi</h4>
                        <ul>
                            <li><i class="fas fa-store"></i> Pesanan diambil di toko (Take Away)</li>
                            <li><i class="fas fa-credit-card"></i> Pembayaran manual via Transfer/E-Wallet</li>
                            <li><i class="fas fa-shipping-fast"></i> Tidak ada biaya pengiriman</li>
                            <li><i class="fas fa-shield-alt"></i> Transaksi aman dan terpercaya</li>
                        </ul>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
.cart-section {
    padding: 2rem 0 4rem;
    min-height: 60vh;
}

.cart-empty {
    text-align: center;
    padding: 4rem 2rem;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.empty-icon {
    font-size: 5rem;
    color: #ddd;
    margin-bottom: 1.5rem;
}

.cart-empty h2 {
    font-size: 1.8rem;
    color: #333;
    margin-bottom: 1rem;
}

.cart-empty p {
    color: #666;
    margin-bottom: 2rem;
}

.cart-content {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 2rem;
    margin-top: 2rem;
}

.cart-items {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.cart-header {
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #eee;
}

.cart-header h2 {
    font-size: 1.5rem;
    color: #333;
}

.cart-item {
    display: grid;
    grid-template-columns: 120px 1fr 180px 150px 50px;
    gap: 1.5rem;
    padding: 1.5rem 0;
    border-bottom: 1px solid #eee;
    align-items: center;
}

.cart-item:last-child {
    border-bottom: none;
}

.item-image img {
    width: 100%;
    height: 100px;
    object-fit: cover;
    border-radius: 8px;
}

.item-details h3 {
    font-size: 1.1rem;
    color: #333;
    margin-bottom: 0.5rem;
}

.item-price {
    color: #2E8B57;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.item-stock {
    color: #666;
    font-size: 0.9rem;
}

.quantity-controls {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.quantity-controls label {
    font-size: 0.9rem;
    color: #666;
}

.quantity-controls input[type="number"] {
    width: 70px;
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 6px;
    text-align: center;
}

.btn-update {
    background: #2E8B57;
    color: white;
    border: none;
    padding: 0.5rem;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-update:hover {
    background: #1f5f3f;
}

.item-subtotal {
    text-align: right;
    color: #333;
    font-size: 1.1rem;
}

.btn-remove {
    background: #dc3545;
    color: white;
    border: none;
    padding: 0.5rem 0.75rem;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-remove:hover {
    background: #c82333;
}

.cart-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 2px solid #eee;
}

.cart-summary {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.summary-card, .info-card {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.summary-card h3, .info-card h4 {
    font-size: 1.3rem;
    color: #333;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #2E8B57;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem 0;
    color: #666;
}

.summary-divider {
    height: 1px;
    background: #eee;
    margin: 1rem 0;
}

.summary-total {
    display: flex;
    justify-content: space-between;
    padding: 1rem 0;
    font-size: 1.2rem;
    color: #333;
    border-top: 2px solid #2E8B57;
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

.nav-cart-btn {
    position: relative;
    padding: 0.5rem 1rem;
    background: #2E8B57;
    color: white;
    border-radius: 8px;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s;
}

.nav-cart-btn:hover {
    background: #1f5f3f;
    transform: translateY(-2px);
}

.cart-count {
    background: #FFD700;
    color: #333;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.85rem;
    font-weight: 600;
}

@media (max-width: 968px) {
    .cart-content {
        grid-template-columns: 1fr;
    }

    .cart-item {
        grid-template-columns: 100px 1fr;
        gap: 1rem;
    }

    .item-quantity, .item-subtotal, .item-actions {
        grid-column: 2;
    }
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
