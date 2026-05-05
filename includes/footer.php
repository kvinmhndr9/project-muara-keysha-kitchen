    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><i class="fas fa-pineapple"></i> <?php echo APP_NAME; ?></h3>
                    <p>UMKM olahan nanas berkualitas tinggi dengan cita rasa autentik yang menggugah selera.</p>
                    <div class="social-links">
                        <a href="#" class="social-link" title="Facebook"><i class="fab fa-facebook"></i></a>
                        <a href="https://instagram.com/keyshakitchen" class="social-link" title="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="https://wa.me/6281222103100" class="social-link" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                        <a href="#" class="social-link" title="YouTube"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                <div class="footer-section">
                    <h4>Menu</h4>
                    <ul>
                        <li><a href="<?php echo APP_URL; ?>/index.php">Beranda</a></li>
                        <li><a href="<?php echo APP_URL; ?>/products.php">Produk</a></li>
                        <li><a href="<?php echo APP_URL; ?>/about.php">Tentang Kami</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Produk</h4>
                    <ul>
                        <li><a href="<?php echo APP_URL; ?>/search.php?q=De%20Pineapple">De Pineapple</a></li>
                        <li><a href="<?php echo APP_URL; ?>/search.php?q=Strudel%20Nanas">Strudel Nanas</a></li>
                        <li><a href="<?php echo APP_URL; ?>/search.php?q=Pineapple%20Pie%20Panas%20Bang">Pineapple Pie Panas Bang</a></li>
                        <li><a href="<?php echo APP_URL; ?>/search.php?q=Bolu%20Gulung%20Nanas">Bolu Gulung Nanas</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Kontak</h4>
                    <p><i class="fas fa-phone"></i> +62 812-2210-3100</p>
                    <p><i class="fab fa-instagram"></i> @keyshakitchen</p>
                    <p><i class="fas fa-map-marker-alt"></i> Harva Residence, Blok Harmonia 1, Sukamekar, RT 70, RW 19,<br>Kelurahan Cigadung, Kecamatan Subang, Kabupaten Subang 41213.</p>
                </div>
            </div>
            <div class="footer-bottom">
                <div class="footer-bottom-content">
                    <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- WhatsApp Floating Button -->
    <a href="https://wa.me/6281222103100" class="whatsapp-float" target="_blank" title="Chat via WhatsApp">
        <i class="fab fa-whatsapp"></i>
    </a>

    <style>
    .back-to-top {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 50px;
        height: 50px;
        background: #2E8B57;
        color: white;
        border: none;
        border-radius: 50%;
        cursor: pointer;
        display: none;
        z-index: 1000;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(46, 139, 87, 0.3);
    }

    .back-to-top:hover {
        background: #32CD32;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(46, 139, 87, 0.4);
    }

    .back-to-top i {
        font-size: 1.2rem;
    }

    .whatsapp-float {
        position: fixed;
        bottom: 20px;
        left: 20px;
        width: 60px;
        height: 60px;
        background: #25D366;
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        z-index: 1000;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(37, 211, 102, 0.3);
        animation: pulse 2s infinite;
    }

    .whatsapp-float:hover {
        background: #128C7E;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(37, 211, 102, 0.4);
        animation: none;
    }

    .whatsapp-float i {
        font-size: 1.5rem;
    }

    @keyframes pulse {
        0% {
            box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.7);
        }
        70% {
            box-shadow: 0 0 0 10px rgba(37, 211, 102, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(37, 211, 102, 0);
        }
    }

    .footer-bottom-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .footer-links {
        display: flex;
        gap: 2rem;
    }

    .footer-links a {
        color: #ccc;
        text-decoration: none;
        font-size: 0.9rem;
        transition: color 0.3s ease;
    }

    .footer-links a:hover {
        color: #FFD700;
    }

    .social-links {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
    }

    .social-link {
        width: 40px;
        height: 40px;
        background: #2E8B57;
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .social-link:hover {
        background: #FFD700;
        color: #2E8B57;
        transform: translateY(-2px);
    }

    @media (max-width: 768px) {
        .footer-bottom-content {
            flex-direction: column;
            text-align: center;
        }
        
        .footer-links {
            justify-content: center;
        }
        
        .back-to-top {
            bottom: 80px;
        }
    }
    </style>

    <script>
    // Update cart count on page load and periodically
    function updateCartCount() {
        fetch('<?php echo APP_URL; ?>/api/cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartBadge = document.getElementById('cart-count');
                if (cartBadge) {
                    const count = parseInt(data.count) || 0;
                    if (count > 0) {
                        cartBadge.textContent = count;
                        cartBadge.style.visibility = 'visible';
                        cartBadge.style.opacity = '1';
                        cartBadge.style.display = 'flex';
                    } else {
                        cartBadge.style.visibility = 'hidden';
                        cartBadge.style.opacity = '0';
                        cartBadge.style.display = 'none';
                    }
                }
            })
            .catch(error => console.log('Error updating cart count:', error));
    }

    // Update cart count on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Set initial badge state to hidden
        const cartBadge = document.getElementById('cart-count');
        if (cartBadge) {
            cartBadge.style.visibility = 'hidden';
            cartBadge.style.opacity = '0';
        }
        
        // Update cart count
        updateCartCount();
        
        // Refresh cart count every 2 seconds
        setInterval(updateCartCount, 2000);
    });
    </script>

</body>
</html>











