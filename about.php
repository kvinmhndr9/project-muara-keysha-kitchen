<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';

$page_title = "Tentang Kami - Keysha Kitchen";
$page_description = "Kenali lebih dekat UMKM olahan nanas berkualitas tinggi Keysha Kitchen";
?>
<?php include 'includes/header.php'; ?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Tentang Keysha Kitchen</h1>
            <p>UMKM olahan nanas berkualitas tinggi dengan cita rasa autentik</p>
        </div>
    </section>

    <!-- About Section -->
    <section class="about-page">
        <div class="container">
            <div class="about-content">
                <div class="about-text">
                    <h2>Sejarah Kami</h2>
                    <p>
                        Nanas Segar didirikan pada tahun 2020 dengan visi untuk menyediakan olahan nanas berkualitas tinggi 
                        yang mempertahankan rasa autentik dan kaya nutrisi. Berawal dari sebuah dapur kecil di rumah, 
                        kami telah berkembang menjadi UMKM yang dikenal luas di wilayah Jawa Barat.
                    </p>
                    <p>
                        Dengan komitmen terhadap kualitas dan kepuasan pelanggan, kami terus berinovasi dalam mengembangkan 
                        berbagai produk olahan nanas yang tidak hanya lezat tetapi juga sehat dan aman untuk dikonsumsi.
                    </p>
                    
                    <h2>Misi Kami</h2>
                    <ul class="mission-list">
                        <li><i class="fas fa-check-circle"></i> Menyediakan produk olahan nanas berkualitas tinggi</li>
                        <li><i class="fas fa-check-circle"></i> Menggunakan bahan baku alami tanpa bahan pengawet berbahaya</li>
                        <li><i class="fas fa-check-circle"></i> Meningkatkan kesejahteraan petani nanas lokal</li>
                        <li><i class="fas fa-check-circle"></i> Menjaga keberlanjutan lingkungan dalam proses produksi</li>
                    </ul>
                    
                    <h2>Nilai Kami</h2>
                    <div class="values-grid">
                        <div class="value-card">
                            <i class="fas fa-heart"></i>
                            <h3>Kualitas</h3>
                            <p>Kami berkomitmen pada kualitas tertinggi dalam setiap produk yang kami buat</p>
                        </div>
                        <div class="value-card">
                            <i class="fas fa-leaf"></i>
                            <h3>Alami</h3>
                            <p>Produk kami terbuat dari bahan alami tanpa tambahan bahan kimia berbahaya</p>
                        </div>
                        <div class="value-card">
                            <i class="fas fa-hands-helping"></i>
                            <h3>Komunitas</h3>
                            <p>Kami mendukung petani lokal dan komunitas sekitar</p>
                        </div>
                    </div>
                </div>
                
                <div class="about-image">
                    <img src="assets/images/about-nanas.jpg" alt="Proses Produksi Nanas Segar" class="about-img">
                </div>
            </div>
        </div>
    </section>

    <!-- Team Section -->
    <section class="team">
        <div class="container">
            <div class="section-header">
                <h2>Tim Kami</h2>
                <p>Orang-orang di balik kesuksesan Nanas Segar</p>
            </div>
            <div class="team-grid">
                <div class="team-member">
                    <div class="member-image">
                        <img src="assets/images/team1.jpg" alt="Founder" class="member-img">
                    </div>
                    <div class="member-info">
                        <h3>Budi Santoso</h3>
                        <p class="position">Founder & CEO</p>
                        <p>Berpengalaman lebih dari 10 tahun dalam industri makanan</p>
                    </div>
                </div>
                <div class="team-member">
                    <div class="member-image">
                        <img src="assets/images/team2.jpg" alt="Produksi" class="member-img">
                    </div>
                    <div class="member-info">
                        <h3>Ani Wijaya</h3>
                        <p class="position">Kepala Produksi</p>
                        <p>Ahli dalam pengolahan dan pengawetan alami</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>