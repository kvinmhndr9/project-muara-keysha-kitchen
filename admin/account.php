<?php
require_once '../includes/auth.php';
require_admin_login();

$error_message = '';
$success_message = '';

// Ambil data admin yang sedang login
$admin_id = $_SESSION['admin_id'];
$admin = fetch_user_by_id($admin_id);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validasi password saat ini
        if (!password_verify($current_password, $admin['password_hash'])) {
            $error_message = 'Password saat ini salah!';
        } 
        // Validasi konfirmasi password baru
        elseif ($new_password !== $confirm_password) {
            $error_message = 'Konfirmasi password tidak cocok!';
        } 
        // Validasi panjang password
        elseif (strlen($new_password) < 8) {
            $error_message = 'Password minimal 8 karakter!';
        } 
        // Update password
        else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE t_user SET Password = ? WHERE ID_User = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $hashed_password, $admin_id);
            
            if ($stmt->execute()) {
                $success_message = 'Password berhasil diubah!';
                // Update session
                $admin = fetch_user_by_id($admin_id);
            } else {
                $error_message = 'Terjadi kesalahan saat mengubah password';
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
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Kelola Akun - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'includes/admin-header.php'; ?>
    
    <div class="admin-container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Kelola Akun</h1>
            </div>
            
            <?php if ($error_message): ?>
                <div class="alert alert-error"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h2>Informasi Akun</h2>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Nama</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($admin['name']); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($admin['email']); ?>" readonly>
                    </div>
                    
                    <form method="POST" class="mt-4">
                        <h3>Ubah Password</h3>
                        <div class="form-group">
                            <label>Password Saat Ini</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Password Baru</label>
                            <input type="password" name="new_password" class="form-control" required minlength="8">
                            <small class="form-text text-muted">Minimal 8 karakter</small>
                        </div>
                        <div class="form-group">
                            <label>Konfirmasi Password Baru</label>
                            <input type="password" name="confirm_password" class="form-control" required minlength="8">
                        </div>
                        <button type="submit" name="change_password" class="btn btn-primary">Simpan Perubahan</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../assets/js/admin.js"></script>
</body>
</html>
