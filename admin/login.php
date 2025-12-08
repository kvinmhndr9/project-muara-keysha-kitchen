<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';

$error_message = null;
$login_success = false;

function verify_admin_password($input, $stored_plain_or_hash) {
    // Izinkan baik plain text maupun hash (jika nanti disimpan sebagai hash)
    if (password_verify($input, $stored_plain_or_hash)) {
        return true;
    }
    return hash_equals($stored_plain_or_hash, $input);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error_message = 'Username dan password wajib diisi.';
    } elseif ($username !== ADMIN_USERNAME || !verify_admin_password($password, ADMIN_PASSWORD)) {
        $error_message = 'Username atau password salah!';
    } else {
        // Login admin tanpa menyimpan di t_user
        login_admin_session([
            'id' => 0,
            'name' => 'Administrator',
            'email' => ADMIN_USERNAME,
            'Role' => 'admin'
        ]);
        
        // Verify session was set
        if (current_admin()) {
            // Set a flag for successful login
            $login_success = true;
        } else {
            $error_message = 'Gagal membuat session. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Login Admin - Nanas Segar</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <?php if (isset($login_success) && $login_success): ?>
    <script>
        // Redirect after successful login
        window.location.href = 'dashboard.php';
    </script>
    <?php endif; ?>
</head>
<body class="login-page">
    <?php if (isset($login_success) && $login_success): ?>
        <!-- Redirect page -->
        <div class="login-container">
            <div class="login-card" style="text-align: center; padding: 40px;">
                <div style="font-size: 48px; margin-bottom: 20px;">
                    <i class="fas fa-check-circle" style="color: #2d8659;"></i>
                </div>
                <h2 style="color: #2d8659; margin-bottom: 10px;">Login Berhasil!</h2>
                <p style="color: #666; margin-bottom: 20px;">Anda akan dialihkan ke dashboard dalam beberapa detik...</p>
                <a href="dashboard.php" class="btn btn-primary" style="display: inline-block; padding: 10px 20px; text-decoration: none;">
                    Klik di sini jika tidak dialihkan otomatis
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="login-card">
            <div class="login-header">
                <div class="logo-display">
                    <img src="../assets/images/logo-keysha.png" alt="Keysha Kitchen Logo" class="logo-image">
                </div>
            </div>
            
            <?php if ($error_message !== null): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <div class="input-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" id="username" placeholder="Masukkan username" required autofocus>
                    </div>
                </div>
                
                <div class="input-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="password" placeholder="Masukkan password" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full">
                    <i class="fas fa-sign-in-alt"></i> <span>Masuk ke Admin Panel</span>
                </button>
            </form>
            
        </div>
    </div>
    <?php endif; ?>
</body>
</html>













