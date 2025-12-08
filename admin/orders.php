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

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'update_status') {
        $order_id = intval($_POST['order_id']);
        $new_status = $_POST['status'];
        
        $sql = "UPDATE t_pembelian SET Status_Order = ? WHERE ID_Pembelian = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $new_status, $order_id);
        
        if ($stmt->execute()) {
            $success_message = "Status pesanan berhasil diperbarui!";
        } else {
            $error_message = "Gagal memperbarui status pesanan!";
        }
    }
}

// Get orders with customer details
$sql = "SELECT 
            pb.ID_Pembelian,
            pb.Jumlah_Beli,
            pb.Total_Harga,
            pb.Status_Order,
            pb.Tanggal_Beli,
            u.Nama AS customer_name,
            u.Email AS customer_email,
            u.No_Telp AS customer_phone,
            pr.Nama_Produk,
            tp.Status AS payment_status
        FROM t_pembelian pb
        INNER JOIN t_user u ON u.ID_User = pb.ID_User
        INNER JOIN t_produk pr ON pr.ID_Produk = pb.ID_Produk
        LEFT JOIN t_pembayaran tp ON tp.ID_Pembelian = pb.ID_Pembelian
        ORDER BY pb.Tanggal_Beli DESC";
$result_orders = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>1.2 Transaksi - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <?php include 'includes/admin-header.php'; ?>
        
        <div class="admin-content">
            <!-- Messages -->
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <!-- Header -->
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-exchange-alt"></i> 1.2 Transaksi</h1>
                    <p>Data pembelian dan status transaksi (sesuai DFD 1.2)</p>
                </div>
            </div>

            <!-- Orders Table -->
            <div class="admin-card">
                <h3><i class="fas fa-list"></i> Daftar Pesanan</h3>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Produk</th>
                                <th>Jumlah</th>
                                <th>Total</th>
                                <th>Status Pesanan</th>
                                <th>Status Pembayaran</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_orders->num_rows > 0): ?>
                                <?php while($order = $result_orders->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo str_pad($order['ID_Pembelian'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <div class="customer-info">
                                            <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong>
                                            <small><?php echo htmlspecialchars($order['customer_email']); ?></small>
                                            <small><?php echo htmlspecialchars($order['customer_phone'] ?: '-'); ?></small>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($order['Nama_Produk']); ?></td>
                                    <td><?php echo (int)$order['Jumlah_Beli']; ?></td>
                                    <td>Rp <?php echo number_format($order['Total_Harga'], 0, ',', '.'); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['Status_Order']; ?>">
                                            <?php
                                            $status_labels = [
                                                'pending' => 'Menunggu',
                                                'diproses' => 'Diproses',
                                                'dikirim' => 'Dikirim',
                                                'selesai' => 'Selesai'
                                            ];
                                            echo $status_labels[$order['Status_Order']] ?? $order['Status_Order'];
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge payment-<?php echo $order['payment_status'] ?: 'pending'; ?>">
                                            <?php echo ucfirst($order['payment_status'] ?: 'pending'); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($order['Tanggal_Beli'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="order-detail.php?id=<?php echo $order['ID_Pembelian']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button class="btn btn-sm btn-warning" onclick="updateStatus(<?php echo $order['ID_Pembelian']; ?>, '<?php echo $order['Status_Order']; ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">Tidak ada pesanan</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Update Status Pesanan</h2>
                <button class="close" onclick="closeModal('statusModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="order_id" id="orderId">
                
                <div class="form-group">
                    <label for="status">Status Baru</label>
                    <select name="status" id="status" required>
                        <option value="pending">Menunggu</option>
                        <option value="diproses">Diproses</option>
                        <option value="dikirim">Dikirim</option>
                        <option value="selesai">Selesai</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('statusModal')">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function updateStatus(orderId, currentStatus) {
            document.getElementById('orderId').value = orderId;
            document.getElementById('status').value = currentStatus;
            document.getElementById('statusModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
        }
    </script>

    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 0;
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 500px;
            box-shadow: var(--shadow-lg);
        }

        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
            color: var(--primary-color);
        }

        .close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-secondary);
        }

        .form-group {
            padding: 1.5rem;
        }

        .form-actions {
            padding: 1.5rem;
            border-top: 1px solid var(--border-color);
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-diproses {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-dikirim {
            background: #d4edda;
            color: #155724;
        }

        .status-selesai {
            background: #cce5ff;
            color: #004085;
        }

        .payment-pending {
            background: #fff3cd;
            color: #856404;
        }

        .payment-sukses {
            background: #d4edda;
            color: #155724;
        }

        .payment-gagal {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</body>
</html>