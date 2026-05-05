<?php
// Include config FIRST - session settings must be set before session_start()
require_once __DIR__ . '/../config/config.php';

// Start session setelah config di-load
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$error = '';
$email_value = '';

function verify_password_input($input, $stored_hash) {
    if (empty($stored_hash)) {
        return false;
    }

    if (password_verify($input, $stored_hash)) {
        return true;
    }

    return hash_equals($stored_hash, $input);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $email_value = $email;

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        $user = find_user_by_email($email);

        if ($user && $user['Role'] === 'customer' && verify_password_input($password, $user['password_hash'])) {
            login_customer_session($user);
            
            // Handle redirect - jika ada redirect parameter, gunakan itu, jika tidak redirect ke index
            if (isset($_GET['redirect']) && !empty($_GET['redirect'])) {
                $redirect = $_GET['redirect'];
                // Pastikan redirect adalah path yang aman (tidak absolute URL eksternal)
                if (strpos($redirect, 'http://') === 0 || strpos($redirect, 'https://') === 0) {
                    $redirect = APP_URL . '/index.php';
                } elseif (strpos($redirect, '/') === 0) {
                    // Jika dimulai dengan /, gunakan APP_URL
                    $redirect = APP_URL . $redirect;
                } else {
                    // Relative path - tambahkan APP_URL
                    $redirect = APP_URL . '/' . ltrim($redirect, '/');
                }
            } else {
                $redirect = APP_URL . '/index.php';
            }
            
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Email atau password salah. Silakan periksa kembali.';
        }
    }
}

// Set page title for header
$page_title = "Login Pelanggan";
$page_description = "Masuk ke akun Anda untuk melanjutkan belanja di Keysha Kitchen";

// Include header
include __DIR__ . '/../includes/header.php';
?>

	<section class="checkout-section">
		<div class="container">
			<div class="checkout-content">
				<div class="checkout-form-container auth-form-wrapper">
					<div class="auth-back-btn-wrapper">
						<a href="../index.php" class="auth-back-btn">
							<i class="fas fa-arrow-right"></i>
						</a>
					</div>
					
					<div class="checkout-header">
						<h1>Login</h1>
						<p>Masuk untuk melanjutkan belanja</p>
						<hr class="auth-divider">
					</div>
					
					<?php if ($error): ?>
						<div class="auth-alert auth-alert-danger">
							<i class="fas fa-exclamation-circle"></i>
							<span><?php echo htmlspecialchars($error); ?></span>
						</div>
					<?php endif; ?>
					
					<form method="POST" class="checkout-form auth-form-custom">
						<div class="auth-form-group">
							<label for="email" class="auth-form-label">
								<i class="fas fa-envelope"></i>
								<span>EMAIL</span>
							</label>
							<input 
								type="email" 
								id="email" 
								name="email" 
								class="auth-form-input email-input"
								value="<?php echo htmlspecialchars($email_value); ?>" 
								placeholder="Masukkan email anda"
								required
							>
						</div>
						
						<div class="auth-form-group">
							<label for="password" class="auth-form-label">
								<i class="fas fa-lock"></i>
								<span>PASSWORD</span>
							</label>
							<input 
								type="password" 
								id="password" 
								name="password" 
								class="auth-form-input password-input"
								placeholder="Masukkan password anda"
								required
							>
						</div>
						
						<button type="submit" class="auth-btn-primary">
							<i class="fas fa-arrow-right"></i>
							<span>MASUK</span>
						</button>
						
					<a href="register.php" class="auth-btn-secondary">
						<i class="fas fa-sparkles"></i>
						<span>DAFTAR AKUN BARU</span>
					</a>
						
						<a href="#" class="auth-forgot-link">Lupa Password?</a>
					</form>
				</div>
			</div>
		</div>
	</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>

