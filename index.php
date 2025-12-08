<?php
require_once 'config/config.php';
require_once 'config/database.php';

// Start session for authentication
session_start();

// Resolve brand logo path (supports png/jpg/jpeg/webp)
$brand_logo = 'assets/images/logo-keysha.png';
if (!file_exists($brand_logo)) {
    if (file_exists('assets/images/logo-keysha.jpg')) {
        $brand_logo = 'assets/images/logo-keysha.jpg';
    } elseif (file_exists('assets/images/logo-keysha.jpeg')) {
        $brand_logo = 'assets/images/logo-keysha.jpeg';
    } elseif (file_exists('assets/images/logo-keysha.webp')) {
        $brand_logo = 'assets/images/logo-keysha.webp';
    }
}

// Page title and description for header
$page_title = "Keysha Kitchen - UMKM Olahan Nanas Berkualitas";
$page_description = "UMKM olahan nanas berkualitas tinggi dengan cita rasa autentik yang menggugah selera.";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <meta name="description" content="<?php echo $page_description; ?>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Header with Authentication -->
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <a href="index.php" class="nav-brand">
                    <img src="/pbo/assets/images/logo-keysha.png" alt="Keysha Kitchen" class="brand-logo" style="height: 40px; width: auto; margin-right: 10px;">
                    <span class="brand-name">Keysha Kitchen</span>
                </a>
                
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="#home" class="nav-link active">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a href="products.php" class="nav-link">Produk</a>
                    </li>
                    <li class="nav-item">
                        <a href="about.php" class="nav-link">Tentang Kami</a>
                    </li>
                </ul>

                <div class="nav-actions">
                    <?php if (!empty($_SESSION['customer'])): ?>
                        <a href="customer-dashboard.php" class="nav-user-btn">
                            <i class="fas fa-user-circle"></i>
                            <span><?php echo htmlspecialchars($_SESSION['customer']['name']); ?></span>
                        </a>
                        <a href="auth/logout.php" class="nav-logout-btn">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Keluar</span>
                        </a>
                    <?php else: ?>
                        <a href="auth/login.php" class="nav-login-btn">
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

    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="hero-container">
            <div class="hero-content">
                <h1 class="hero-title">Olahan Nanas Berkualitas Tinggi</h1>
                <p class="hero-description">
                    Nikmati berbagai olahan nanas segar dan lezat dari UMKM kami. 
                    Produk berkualitas dengan cita rasa autentik yang menggugah selera.
                </p>
                <div class="hero-buttons">
                    <a href="products.php" class="btn btn-primary"><i class="fas fa-shopping-bag"></i> Jelajahi Produk</a>
                    <?php if (empty($_SESSION['customer'])): ?>
                        <a href="#customer-cta" class="btn btn-secondary"><i class="fas fa-arrow-down"></i> Pelajari Lebih Lanjut</a>
                    <?php else: ?>
                        <a href="customer-dashboard.php" class="btn btn-secondary"><i class="fas fa-tachometer-alt"></i> Dashboard Saya</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="hero-image">
                <img src="assets/images/hero-nanas.jpg" alt="Olahan Nanas" class="hero-img">
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <h3>100% Alami</h3>
                    <p>Produk kami terbuat dari nanas segar tanpa bahan pengawet berbahaya</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <h3>Pengiriman Cepat</h3>
                    <p>Pesanan Anda akan dikirim dengan cepat dan aman ke seluruh Indonesia</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-award"></i>
                    </div>
                    <h3>Kualitas Terjamin</h3>
                    <p>Produk berkualitas tinggi dengan standar higienis yang ketat</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Customer Account CTA Section -->
    <?php if (empty($_SESSION['customer'])): ?>
    <section id="customer-cta" class="customer-cta" style="background: linear-gradient(135deg, #2E8B57, #20B2AA); color: white; padding: 60px 0;">
        <div class="container">
            <div class="text-center">
                <h2 style="margin-bottom: 20px;"><i class="fas fa-user-circle"></i> Bergabung dengan Kami</h2>
                <p style="font-size: 18px; margin-bottom: 30px; max-width: 600px; margin-left: auto; margin-right: auto;">
                    Daftar sekarang untuk mendapatkan akses ke fitur eksklusif, melacak pesanan, dan mendapatkan penawaran khusus dari Keysha Kitchen!
                </p>
                <div style="display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;">
                    <a href="auth/register.php" class="btn" style="background: white; color: #2E8B57; padding: 15px 30px; border-radius: 25px; text-decoration: none; font-weight: 600;">
                        <i class="fas fa-user-plus"></i> Daftar Gratis
                    </a>
                    <a href="auth/login.php" class="btn" style="background: transparent; color: white; border: 2px solid white; padding: 15px 30px; border-radius: 25px; text-decoration: none; font-weight: 600;">
                        <i class="fas fa-sign-in-alt"></i> Sudah Punya Akun? Login
                    </a>
                </div>
                <div style="margin-top: 40px; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 30px; max-width: 800px; margin-left: auto; margin-right: auto;">
                    <div style="text-align: center;">
                        <i class="fas fa-history" style="font-size: 32px; margin-bottom: 15px;"></i>
                        <h4>Riwayat Pesanan</h4>
                        <p>Lacak semua pesanan Anda dengan mudah</p>
                    </div>
                    <div style="text-align: center;">
                        <i class="fas fa-gift" style="font-size: 32px; margin-bottom: 15px;"></i>
                        <h4>Penawaran Khusus</h4>
                        <p>Dapatkan diskon dan promo eksklusif</p>
                    </div>
                    <div style="text-align: center;">
                        <i class="fas fa-shipping-fast" style="font-size: 32px; margin-bottom: 15px;"></i>
                        <h4>Checkout Cepat</h4>
                        <p>Proses pemesanan yang lebih mudah dan cepat</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><i class="fas fa-pineapple"></i> Nanas Segar</h3>
                    <p>UMKM olahan nanas berkualitas tinggi dengan cita rasa autentik yang menggugah selera.</p>
                </div>
                <div class="footer-section">
                    <h4>Menu</h4>
                    <ul>
                        <li><a href="#home">Beranda</a></li>
                        <li><a href="products.php">Produk</a></li>
                        <li><a href="#about">Tentang Kami</a></li>
                        <li><a href="contact.php">Kontak</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Produk</h4>
                    <ul>
                        <li><a href="products.php?kategori=Elektronik">Elektronik</a></li>
                        <li><a href="products.php?kategori=Aksesoris">Aksesoris</a></li>
                        <li><a href="products.php?kategori=Lainnya">Lainnya</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Kontak</h4>
                    <p><i class="fas fa-phone"></i> +62 812-3456-7890</p>
                    <p><i class="fas fa-envelope"></i> info@nanassegar.com</p>
                    <p><i class="fas fa-map-marker-alt"></i> Jl. Nanas Segar No. 123</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Nanas Segar. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Redirect ke beranda saat halaman di refresh (kecuali di index.php)
        (function() {
            const currentPath = window.location.pathname;
            const isIndexPage = currentPath.endsWith('index.php') || 
                               currentPath.endsWith('/') || 
                               currentPath.endsWith('/pbo/') ||
                               currentPath.endsWith('/pbo/index.php');
            
            // Cek jika ini adalah refresh (bukan navigasi normal)
            const isRefresh = window.performance && 
                             window.performance.navigation && 
                             window.performance.navigation.type === 1;
            
            // Jika refresh di halaman selain index, redirect ke beranda
            if (isRefresh && !isIndexPage && !window.location.hash) {
                // Scroll ke atas dulu
                window.scrollTo(0, 0);
                // Redirect ke beranda
                window.location.href = 'index.php';
            }
        })();
    </script>

</body>
</html>


