<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance - Nanas Segar</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Maintenance Section -->
    <section class="error-page maintenance-page">
        <div class="error-container">
            <div class="error-icon"></div>
            <div class="error-code">MAINTENANCE</div>
            <h1 class="error-title">Website Sedang Maintenance</h1>
            <p class="error-message">Website kami sedang dalam proses perbaikan dan peningkatan. Kami akan kembali online dalam waktu singkat. Terima kasih atas kesabaran Anda.</p>
            
            <div class="error-actions">
                <a href="index.php" class="error-btn primary">
                    <i class="fas fa-refresh"></i> Coba Lagi
                </a>
                <a href="contact.php" class="error-btn">
                    <i class="fas fa-phone"></i> Hubungi Kami
                </a>
            </div>
            
            <div class="maintenance-info">
                <h3>Informasi Maintenance:</h3>
                <ul>
                    <li><i class="fas fa-clock"></i> Waktu: 2-4 jam</li>
                    <li><i class="fas fa-tools"></i> Perbaikan: Database & Server</li>
                    <li><i class="fas fa-shield-alt"></i> Keamanan: Ditingkatkan</li>
                    <li><i class="fas fa-rocket"></i> Performa: Dioptimalkan</li>
                </ul>
            </div>
        </div>
    </section>

    <style>
    .maintenance-info {
        margin-top: 3rem;
        text-align: center;
    }
    
    .maintenance-info h3 {
        color: #FFD700;
        margin-bottom: 1rem;
        font-size: 1.2rem;
    }
    
    .maintenance-info ul {
        list-style: none;
        padding: 0;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .maintenance-info li {
        background: rgba(255, 255, 255, 0.1);
        padding: 1rem;
        border-radius: 10px;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .maintenance-info i {
        color: #FFD700;
        width: 20px;
    }
    
    @media (max-width: 768px) {
        .maintenance-info ul {
            grid-template-columns: 1fr;
        }
    }
    </style>
</body>
</html>