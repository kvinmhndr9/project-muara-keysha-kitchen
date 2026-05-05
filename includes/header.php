<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Get current page for active navigation
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' . APP_NAME : APP_NAME; ?></title>
    
    <!-- Meta Tags -->
    <meta name="description" content="<?php echo isset($page_description) ? $page_description : 'UMKM olahan nanas berkualitas tinggi dengan cita rasa autentik yang menggugah selera.'; ?>">
    <meta name="keywords" content="nanas, olahan nanas, makanan nanas, minuman nanas, UMKM, keripik nanas, jus nanas">
    <meta name="author" content="<?php echo APP_NAME; ?>">
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:title" content="<?php echo isset($page_title) ? $page_title . ' - ' . APP_NAME : APP_NAME; ?>">
    <meta property="og:description" content="<?php echo isset($page_description) ? $page_description : 'UMKM olahan nanas berkualitas tinggi dengan cita rasa autentik yang menggugah selera.'; ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo APP_URL . $_SERVER['REQUEST_URI']; ?>">
    <meta property="og:image" content="<?php echo APP_URL; ?>/assets/images/og-image.jpg">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo APP_URL; ?>/assets/images/favicon.ico">
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/style.css?v=<?php echo time() % 1000; ?>">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Additional CSS -->
    <?php if (isset($additional_css)): ?>
        <?php foreach ($additional_css as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <a href="<?php echo APP_URL; ?>/index.php" class="nav-brand">
                    <img src="<?php echo APP_URL; ?>/assets/images/logo-keysha.png" alt="Keysha Kitchen" class="brand-logo" style="height: 40px; width: auto; margin-right: 10px;">
                    <span class="brand-name">Keysha Kitchen</span>
                </a>
                
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="<?php echo APP_URL; ?>/index.php" class="nav-link <?php echo $current_page == 'index' ? 'active' : ''; ?>">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo APP_URL; ?>/products.php" class="nav-link <?php echo $current_page == 'products' ? 'active' : ''; ?>">Produk</a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo APP_URL; ?>/about.php" class="nav-link <?php echo $current_page == 'about' ? 'active' : ''; ?>">Tentang Kami</a>
                    </li>
                </ul>

                <div class="nav-actions">
                    <?php 
                    // Only show cart button if customer is logged in
                    if (!empty($_SESSION['customer'])): 
                    ?>
                    <a href="<?php echo APP_URL; ?>/cart.php" class="nav-cart-btn">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-badge" id="cart-count">0</span>
                    </a>
                    <?php endif; ?>

                    <?php if (!empty($_SESSION['customer'])): ?>
                        <a href="<?php echo APP_URL; ?>/customer-dashboard.php" class="nav-user-btn">
                            <i class="fas fa-user-circle"></i>
                            <span><?php echo htmlspecialchars($_SESSION['customer']['name']); ?></span>
                        </a>
                        <a href="<?php echo APP_URL; ?>/auth/logout.php" class="nav-logout-btn">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Keluar</span>
                        </a>
                    <?php else: ?>
                        <a href="<?php echo APP_URL; ?>/auth/login.php" class="nav-login-btn">
                            <i class="fas fa-user-circle"></i>
                            <span>Masuk</span>
                        </a>
                    <?php endif; ?>
                </div>

                <input type="checkbox" id="mobile-menu-toggle" class="mobile-menu-toggle">
                <label for="mobile-menu-toggle" class="hamburger">
                    <span class="bar"></span>
                    <span class="bar"></span>
                    <span class="bar"></span>
                </label>
            </div>
        </nav>
    </header>

    <!-- Messages -->
    <?php include __DIR__ . '/messages.php'; ?>




