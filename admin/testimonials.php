<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_admin_login();
$admin = current_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM t_ulasan WHERE ID_Ulasan = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    header('Location: testimonials.php');
    exit;
}

$sql = "SELECT 
            u.ID_Ulasan,
            u.Rating,
            u.Isi_Ulasan,
            usr.Nama AS customer_name,
            tp.Status AS payment_status,
            tp.Metode_Bayar,
            tp.Tanggal_Bayar
        FROM t_ulasan u
        INNER JOIN t_user usr ON usr.ID_User = u.ID_User
        LEFT JOIN t_pembayaran tp ON tp.ID_Pembayaran = u.ID_Pembayaran
        ORDER BY u.ID_Ulasan DESC";
$testimonials = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>1.2.4 Kelola Ulasan - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <?php include 'includes/admin-header.php'; ?>
        
        <div class="admin-content">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-star"></i> 1.2.4 Kelola Ulasan</h1>
                    <p>Data ulasan pelanggan yang terhubung dengan pembayaran (t_ulasan)</p>
                </div>
            </div>

            <div class="admin-card">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Pelanggan</th>
                                <th>Rating</th>
                                <th>Komentar</th>
                                <th>Status Pembayaran</th>
                                <th>Tanggal Bayar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($testimonials->num_rows > 0): ?>
                                <?php while($row = $testimonials->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $row['ID_Ulasan']; ?></td>
                                    <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                    <td>
                                        <div class="rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <span class="star <?php echo $i <= $row['Rating'] ? 'filled' : ''; ?>">★</span>
                                            <?php endfor; ?>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($row['Isi_Ulasan'] ?? '', 0, 100)); ?><?php echo strlen($row['Isi_Ulasan'] ?? '') > 100 ? '...' : ''; ?></td>
                                    <td>
                                        <span class="status-badge payment-<?php echo $row['payment_status'] ?: 'pending'; ?>">
                                            <?php echo ucfirst($row['payment_status'] ?: 'pending'); ?>
                                        </span>
                                        <div><small><?php echo htmlspecialchars($row['Metode_Bayar'] ?: '-'); ?></small></div>
                                    </td>
                                    <td><?php echo $row['Tanggal_Bayar'] ? date('d/m/Y', strtotime($row['Tanggal_Bayar'])) : '-'; ?></td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('Hapus ulasan ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $row['ID_Ulasan']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">Belum ada ulasan.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
        .rating {
            display: inline-flex;
            gap: 2px;
        }
        .star {
            color: #ddd;
        }
        .star.filled {
            color: #ffc107;
        }
        .payment-pending { background: #fff3cd; color: #856404; }
        .payment-sukses { background: #d4edda; color: #155724; }
        .payment-gagal { background: #f8d7da; color: #721c24; }
    </style>
</body>
</html>



