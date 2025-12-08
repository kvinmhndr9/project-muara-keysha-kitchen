<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_admin_login();
$admin = current_admin();

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';
$success = '';

// Get user details
$stmt = $conn->prepare("SELECT * FROM t_user WHERE ID_User = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header('Location: index.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if ($name === '' || $email === '') {
        $error = 'Nama dan email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        // Check if email already exists (except current user)
        $stmt = $conn->prepare("SELECT ID_User FROM t_user WHERE Email = ? AND ID_User != ?");
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Email sudah digunakan oleh user lain.';
        } else {
            // Update user
            if (!empty($password)) {
                if (strlen($password) < 6) {
                    $error = 'Password harus minimal 6 karakter.';
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $conn->prepare("UPDATE t_user SET Nama = ?, Email = ?, No_Telp = ?, Password = ? WHERE ID_User = ?");
                    $stmt->bind_param("ssssi", $name, $email, $phone, $hash, $user_id);
                }
            } else {
                $stmt = $conn->prepare("UPDATE t_user SET Nama = ?, Email = ?, No_Telp = ? WHERE ID_User = ?");
                $stmt->bind_param("sssi", $name, $email, $phone, $user_id);
            }
            
            if (!isset($error) || $error === '') {
                if ($stmt->execute()) {
                    $success = 'User berhasil diperbarui!';
                    // Refresh user data
                    $stmt = $conn->prepare("SELECT * FROM t_user WHERE ID_User = ?");
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $user = $stmt->get_result()->fetch_assoc();
                } else {
                    $error = 'Gagal memperbarui user: ' . $conn->error;
                }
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
    <title>Edit User - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <?php include 'includes/admin-header.php'; ?>
        
        <div class="admin-content">
            <header class="content-header">
                <h1><i class="fas fa-edit"></i> Edit User</h1>
                <div class="header-actions">
                    <a href="user-detail.php?id=<?php echo $user['ID_User']; ?>" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </header>

            <?php if ($error): ?>
                <div class="alert alert-danger" style="padding: 15px; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success" style="padding: 15px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 5px; margin-bottom: 20px;">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <div class="content-section">
                <form method="POST" action="">
                    <div style="display: grid; gap: 20px; max-width: 600px;">
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Nama Lengkap *</label>
                            <input type="text" name="name" value="<?php echo htmlspecialchars($user['Nama']); ?>" 
                                   required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>

                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Email *</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['Email']); ?>" 
                                   required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>

                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Telepon</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['No_Telp'] ?: ''); ?>" 
                                   style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>

                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Password Baru</label>
                            <input type="password" name="password" 
                                   placeholder="Kosongkan jika tidak ingin mengubah password"
                                   style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                            <small style="color: #666; font-size: 12px;">Minimal 6 karakter. Kosongkan jika tidak ingin mengubah password.</small>
                        </div>

                        <div style="display: flex; gap: 10px;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                            <a href="user-detail.php?id=<?php echo $user['ID_User']; ?>" class="btn btn-outline">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/js/admin.js"></script>
</body>
</html>



