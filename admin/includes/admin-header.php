<header class="admin-header">
    <div class="admin-header-content">
        <a href="dashboard.php" class="admin-logo">
            <img src="../assets/images/logo-keysha.png" alt="Keysha Kitchen Logo" class="logo-image">
            <span class="brand-name">Admin Panel</span>
        </a>
        
        <nav class="admin-nav">
            <ul>
                <li><a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
                </a></li>
                <li><a href="orders.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : ''; ?>">
                    <i class="fas fa-exchange-alt"></i> <span>Transaksi</span>
                </a></li>
                <li><a href="products.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
                    <i class="fas fa-box"></i> <span>Produk</span>
                </a></li>
                <li><a href="manage-account.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage-account.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users-cog"></i> <span>Akun</span>
                </a></li>
                <li class="dropdown <?php echo (basename($_SERVER['PHP_SELF']) == 'manage-payment-methods.php' || basename($_SERVER['PHP_SELF']) == 'payment-methods.php') ? 'active' : ''; ?>">
                    <a href="#" class="dropdown-toggle">
                        <i class="fas fa-credit-card"></i> <span>Pembayaran</span>
                        <i class="fas fa-chevron-down"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="manage-payment-methods.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage-payment-methods.php' ? 'active' : ''; ?>">
                            <i class="fas fa-cogs"></i> Kelola Metode
                        </a></li>
                        <li><a href="payment-methods.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'payment-methods.php' ? 'active' : ''; ?>">
                            <i class="fas fa-list"></i> Status Pembayaran
                        </a></li>
                    </ul>
                </li>
                <li><a href="testimonials.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'testimonials.php' ? 'active' : ''; ?>">
                    <i class="fas fa-star"></i> <span>Ulasan</span>
                </a></li>
                <li><a href="sales-reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'sales-reports.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line"></i> <span>Laporan</span>
                </a></li>
            </ul>
        </nav>
        
        <div class="admin-user">
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['admin']['name'] ?? 'Admin'); ?></span>
            </div>
            <a href="logout.php" class="btn btn-logout btn-sm" title="Logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</header>
