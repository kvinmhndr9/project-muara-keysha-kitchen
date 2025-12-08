<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_admin_login();
$admin = current_admin();

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_id'])) {
    $payment_id = intval($_POST['payment_id']);
    $status = $_POST['status'] ?? 'pending';

    $allowed_status = ['pending', 'sukses', 'gagal'];
    if (!in_array($status, $allowed_status, true)) {
        $error_message = 'Status pembayaran tidak valid.';
    } else {
        $sql = "UPDATE t_pembayaran 
                SET Status = ?, Tanggal_Bayar = ?
                WHERE ID_Pembayaran = ?";
        $date = ($status === 'sukses') ? date('Y-m-d') : null;
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $status, $date, $payment_id);

        if ($stmt->execute()) {
            $success_message = 'Status pembayaran berhasil diperbarui.';
        } else {
            $error_message = 'Gagal memperbarui status pembayaran.';
        }
    }
}

$sql_payments = "SELECT 
                    tp.ID_Pembayaran,
                    tp.Status,
                    tp.Metode_Bayar,
                    tp.Tanggal_Bayar,
                    pb.ID_Pembelian,
                    pb.Total_Harga,
                    pb.Status_Order,
                    u.Nama AS customer_name,
                    u.Email AS customer_email
                FROM t_pembayaran tp
                INNER JOIN t_pembelian pb ON pb.ID_Pembelian = tp.ID_Pembelian
                INNER JOIN t_user u ON u.ID_User = pb.ID_User
                ORDER BY tp.ID_Pembayaran DESC";
$payments = $conn->query($sql_payments);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>1.2.3 Pembayaran - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <?php include 'includes/admin-header.php'; ?>
        
        <div class="admin-content">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-credit-card"></i> 1.2.3 Pembayaran</h1>
                    <p>Kelola status pembayaran transaksi (t_pembayaran)</p>
                </div>
            </div>

            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <div class="admin-card">
                <h3><i class="fas fa-list"></i> Daftar Pembayaran</h3>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID Pembayaran</th>
                                <th>Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Tanggal Bayar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($payments->num_rows > 0): ?>
                                <?php while($payment = $payments->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo str_pad($payment['ID_Pembayaran'], 5, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <div>
                                            <strong>#<?php echo str_pad($payment['ID_Pembelian'], 6, '0', STR_PAD_LEFT); ?></strong><br>
                                            <small>Rp <?php echo number_format($payment['Total_Harga'], 0, ',', '.'); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($payment['customer_name']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($payment['customer_email']); ?></small>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($payment['Metode_Bayar']); ?></td>
                                    <td>
                                        <span class="status-badge payment-<?php echo $payment['Status']; ?>">
                                            <?php echo ucfirst($payment['Status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $payment['Tanggal_Bayar'] ? date('d/m/Y', strtotime($payment['Tanggal_Bayar'])) : '-'; ?></td>
                                    <td>
                                        <form method="POST" class="inline-form">
                                            <input type="hidden" name="payment_id" value="<?php echo $payment['ID_Pembayaran']; ?>">
                                            <select name="status">
                                                <option value="pending" <?php echo $payment['Status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="sukses" <?php echo $payment['Status'] === 'sukses' ? 'selected' : ''; ?>>Sukses</option>
                                                <option value="gagal" <?php echo $payment['Status'] === 'gagal' ? 'selected' : ''; ?>>Gagal</option>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-primary">
                                                <i class="fas fa-sync"></i> Update
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">Belum ada data pembayaran.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
        .inline-form {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        .inline-form select {
            padding: 0.3rem 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .payment-pending { background: #fff3cd; color: #856404; }
        .payment-sukses { background: #d4edda; color: #155724; }
        .payment-gagal { background: #f8d7da; color: #721c24; }
    </style>
</body>
</html>



