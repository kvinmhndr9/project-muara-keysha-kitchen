
<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_admin_login();
$admin = current_admin();

// Handle actions (delete user) via POST for keamanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($token)) {
        $error_message = "Token tidak valid.";
    } else {
        $user_id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM t_user WHERE ID_User = ? AND Role = 'customer'");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $success_message = "User berhasil dihapus!";
        } else {
            $error_message = "Gagal menghapus user.";
        }
    }
}

// Get all customers/users
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where_clause = "";
$params = [];
$types = "";

if (!empty($search)) {
    $where_clause = " AND (u.Nama LIKE ? OR u.Email LIKE ? OR u.No_Telp LIKE ?)";
    $search_param = "%$search%";
    $params = [$search_param, $search_param, $search_param];
    $types = "sss";
}

$sql = "SELECT u.*,
        (SELECT COUNT(*) FROM t_pembelian WHERE ID_User = u.ID_User) AS total_orders,
        (SELECT COALESCE(SUM(Total_Harga), 0) FROM t_pembelian WHERE ID_User = u.ID_User) AS total_spent
        FROM t_user u
        WHERE u.Role = 'customer' $where_clause
        ORDER BY u.ID_User DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result_customers = $stmt->get_result();
} else {
    $result_customers = $conn->query($sql);
}

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM t_user u WHERE u.Role = 'customer' $where_clause";
if (!empty($params)) {
    $stmt = $conn->prepare($count_sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $count_result = $stmt->get_result();
} else {
    $count_result = $conn->query($count_sql);
}
$total_customers = $count_result->fetch_assoc()['total'];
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
    <div class="admin-container">
        <?php include __DIR__ . '/includes/admin-header.php'; ?>
        
        <div class="admin-content">
            <!-- Header -->
            <header class="content-header">
                <div>
                    <h1><i class="fas fa-users-cog"></i>Kelola Akun</h1>
                    <p>Kelola data akun pelanggan</p>
                </div>
                <div class="header-actions">
                    <span class="badge badge-primary">Total: <?php echo $total_customers; ?> User</span>
                </div>
            </header>

            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success_message); ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>
            <?php endif; ?>

            <!-- Search and Filter -->
            <div class="content-section">
                <form method="GET" action="" class="search-form">
                    <div class="search-input-wrapper">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Cari nama, email, atau telepon..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> <span>Cari</span>
                    </button>
                    <?php if (!empty($search)): ?>
                        <a href="index.php" class="btn btn-outline">
                            <i class="fas fa-times"></i> <span>Reset</span>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Users Table -->
            <div class="content-section">
                <div class="section-header">
                    <h2>Daftar User / Akun</h2>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Telepon</th>
                                <th>Total Pesanan</th>
                                <th>Total Belanja</th>
                                <th>Role</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_customers->num_rows > 0): ?>
                                <?php while($customer = $result_customers->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo str_pad($customer['ID_User'], 4, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($customer['Nama']); ?></td>
                                    <td><?php echo htmlspecialchars($customer['Email']); ?></td>
                                    <td><?php echo htmlspecialchars($customer['No_Telp'] ?: '-'); ?></td>
                                    <td><?php echo $customer['total_orders'] ?: 0; ?></td>
                                    <td>Rp <?php echo number_format($customer['total_spent'] ?: 0, 0, ',', '.'); ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst($customer['Role'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="user-detail.php?id=<?php echo $customer['ID_User']; ?>" 
                                               class="btn btn-sm btn-outline" 
                                               title="Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="user-edit.php?id=<?php echo $customer['ID_User']; ?>" 
                                               class="btn btn-sm btn-primary" 
                                               title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $customer['ID_User']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">
                                        <?php if (!empty($search)): ?>
                                            Tidak ada user yang ditemukan untuk "<?php echo htmlspecialchars($search); ?>"
                                        <?php else: ?>
                                            Belum ada user terdaftar
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</body>
</html>

