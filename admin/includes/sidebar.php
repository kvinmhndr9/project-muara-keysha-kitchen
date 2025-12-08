<div class="admin-sidebar">
    <div class="sidebar-header">
        <h3>Menu Admin</h3>
    </div>
    <ul class="sidebar-menu">
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
            <a href="index.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
            <a href="products.php">
                <i class="fas fa-box"></i> Produk
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : ''; ?>">
            <a href="orders.php">
                <i class="fas fa-shopping-cart"></i> Pesanan
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage-payment-methods.php' ? 'active' : ''; ?>">
            <a href="manage-payment-methods.php">
                <i class="fas fa-cogs"></i> Kelola Metode Pembayaran
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'payment-methods.php' ? 'active' : ''; ?>">
            <a href="payment-methods.php">
                <i class="fas fa-credit-card"></i> Status Pembayaran
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'sales-reports.php' ? 'active' : ''; ?>">
            <a href="sales-reports.php">
                <i class="fas fa-chart-line"></i> Laporan Penjualan
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'testimonials.php' ? 'active' : ''; ?>">
            <a href="testimonials.php">
                <i class="fas fa-star"></i> Testimoni
            </a>
        </li>
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'account.php' ? 'active' : ''; ?>">
            <a href="account.php">
                <i class="fas fa-user-cog"></i> Akun Saya
            </a>
        </li>
        <li>
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Keluar
            </a>
        </li>
    </ul>
</div>
