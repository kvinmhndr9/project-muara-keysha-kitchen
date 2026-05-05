<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// Start session for authentication
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Page title and description for header
$page_title = "Keysha Kitchen - UMKM Olahan Nanas Berkualitas";
$page_description = "UMKM olahan nanas berkualitas tinggi dengan cita rasa autentik yang menggugah selera";

// Include header
include __DIR__ . '/includes/header.php';
?>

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
                    <a href="<?php echo APP_URL; ?>/products.php" class="btn btn-primary"><i class="fas fa-shopping-bag"></i> Jelajahi Produk</a>
                    <?php if (empty($_SESSION['customer'])): ?>
                        <a href="#customer-cta" class="btn btn-secondary"><i class="fas fa-arrow-down"></i> Pelajari Lebih Lanjut</a>
                    <?php else: ?>
                        <a href="<?php echo APP_URL; ?>/customer-dashboard.php" class="btn btn-secondary"><i class="fas fa-tachometer-alt"></i> Dashboard Saya</a>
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

    <?php include __DIR__ . '/includes/footer.php'; ?>
