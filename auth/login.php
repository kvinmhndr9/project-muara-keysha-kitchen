<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
session_start();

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
            $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : '/pbo/index.php';
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Email atau password salah. Silakan periksa kembali.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Login Pelanggan</title>
	<link rel="stylesheet" href="/pbo/assets/css/style.css">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
	<header class="auth-header">
		<div class="auth-header-content">
			<div class="nav-logo">
				<img src="/pbo/assets/images/logo-keysha.png" alt="Keysha Kitchen" class="brand-logo">
				<a href="/pbo/index.php" style="text-decoration: none; color: inherit;">
					<h2><i class="fas fa-pineapple"></i> Keysha Kitchen</h2>
				</a>
			</div>
		</div>
	</header>

	<section class="checkout-section">
		<div class="container">
			<div class="checkout-content">
				<div class="checkout-form-container auth-form-wrapper">
					<div class="auth-back-btn-wrapper">
						<a href="/pbo/index.php" class="auth-back-btn">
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
						
					<a href="/pbo/auth/register.php" class="auth-btn-secondary">
						<i class="fas fa-sparkles"></i>
						<span>DAFTAR AKUN BARU</span>
					</a>
						
						<a href="#" class="auth-forgot-link">Lupa Password?</a>
					</form>
				</div>
			</div>
		</div>
	</section>
</body>
</html>

