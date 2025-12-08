<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (strlen($name) < 2) {
        $error = 'Nama harus minimal 2 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password harus minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $sql = "SELECT ID_User FROM t_user WHERE Email = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;

        if ($exists) {
            $error = 'Email sudah terdaftar. Silakan gunakan email lain atau login.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $sql = "INSERT INTO t_user (Nama, Email, Password, Role, No_Telp) VALUES (?, ?, ?, 'customer', ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $name, $email, $hash, $phone);

            if ($stmt->execute()) {
                $success = 'Registrasi berhasil! Silakan login dengan akun baru Anda.';
                $name = $email = $phone = '';
            } else {
                $error = 'Registrasi gagal. Silakan coba lagi atau hubungi admin.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Daftar Pelanggan</title>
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
						<h1>Daftar</h1>
						<p>Buat akun pelanggan baru</p>
						<hr class="auth-divider">
					</div>
					
					<?php if ($error): ?>
						<div class="auth-alert auth-alert-danger">
							<i class="fas fa-exclamation-circle"></i>
							<span><?php echo htmlspecialchars($error); ?></span>
						</div>
					<?php endif; ?>
					
					<?php if ($success): ?>
						<div class="auth-alert auth-alert-success">
							<i class="fas fa-check-circle"></i>
							<span><?php echo htmlspecialchars($success); ?></span>
						</div>
					<?php endif; ?>
					
					<form method="POST" class="checkout-form auth-form-custom">
						<div class="auth-form-group">
							<label for="name" class="auth-form-label">
								<i class="fas fa-user"></i>
								<span>NAMA LENGKAP</span>
							</label>
							<input 
								type="text" 
								id="name" 
								name="name" 
								class="auth-form-input email-input"
								value="<?php echo htmlspecialchars($name ?? ''); ?>" 
								placeholder="Masukkan nama lengkap anda"
								required
							>
						</div>
						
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
								value="<?php echo htmlspecialchars($email ?? ''); ?>" 
								placeholder="Masukkan email anda"
								required
							>
						</div>
						
						<div class="auth-form-group">
							<label for="phone" class="auth-form-label">
								<i class="fas fa-phone"></i>
								<span>NOMOR TELEPON</span>
							</label>
							<input 
								type="tel" 
								id="phone" 
								name="phone" 
								class="auth-form-input password-input"
								value="<?php echo htmlspecialchars($phone ?? ''); ?>" 
								placeholder="Masukkan nomor telepon anda"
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
								placeholder="Masukkan password anda (min. 6 karakter)"
								required
							>
						</div>
						
						<div class="auth-form-group">
							<label for="confirm" class="auth-form-label">
								<i class="fas fa-lock"></i>
								<span>KONFIRMASI PASSWORD</span>
							</label>
							<input 
								type="password" 
								id="confirm" 
								name="confirm" 
								class="auth-form-input password-input"
								placeholder="Konfirmasi password anda"
								required
							>
						</div>
						
						<button type="submit" class="auth-btn-primary">
							<i class="fas fa-user-plus"></i>
							<span>DAFTAR SEKARANG</span>
						</button>
						
				<a href="/pbo/auth/login.php" class="auth-btn-secondary">
					<i class="fas fa-sparkles"></i>
					<span>SUDAH PUNYA AKUN? LOGIN</span>
				</a>
					</form>
				</div>
			</div>
		</div>
	</section>
</body>
</html>

