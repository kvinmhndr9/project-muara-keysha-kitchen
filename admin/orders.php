<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Disable caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

require_admin_login();
$admin = current_admin();

$success_message = '';
$error_message = '';

// Handle order/payment status update from admin actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'update_status') {
        $token = $_POST['csrf_token'] ?? '';
        if (!validateCSRFToken($token)) {
            $error_message = "Token tidak valid.";
        } else {
            $order_id = intval($_POST['order_id']);
            $new_status = $_POST['status'] ?? '';

            // Only allow order statuses: pending, diproses, selesai
            $allowed_status = ['pending', 'diproses', 'selesai'];
            if (!in_array($new_status, $allowed_status, true)) {
                $error_message = 'Status tidak valid.';
            } else {
                // Update order status in t_pembelian (NOT payment status)
                $sql = "UPDATE t_pembelian SET Status_Order = ? WHERE ID_Pembelian = ?";
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param("si", $new_status, $order_id);
                    if ($stmt->execute()) {
                        $success_message = "Status pesanan berhasil diperbarui!";
                    } else {
                        $error_message = "Gagal memperbarui status pesanan: " . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $error_message = 'Gagal menyiapkan query update: ' . $conn->error;
                }
            }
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
    <title>Transaksi - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <?php include __DIR__ . '/includes/admin-header.php'; ?>
        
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
                    <h1><i class="fas fa-exchange-alt"></i>Transaksi</h1>
                    <p>Data pembelian dan status transaksi</p>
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
                                        <span class="status-badge payment-<?php echo $order['payment_status'] ?: 'pending'; ?>" data-order-id="<?php echo $order['ID_Pembelian']; ?>" data-payment-id="payment-status-<?php echo $order['ID_Pembelian']; ?>">
                                            <?php echo ucfirst($order['payment_status'] ?: 'pending'); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($order['Tanggal_Beli'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="order-detail.php?id=<?php echo $order['ID_Pembelian']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <form method="POST" style="display:inline-flex; gap:0.5rem; align-items:center;" class="order-status-form" data-order-id="<?php echo $order['ID_Pembelian']; ?>">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="order_id" value="<?php echo $order['ID_Pembelian']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                <select name="status" class="order-status-select" data-current="<?php echo $order['Status_Order']; ?>">
                                                    <option value="pending" <?php echo $order['Status_Order'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="diproses" <?php echo $order['Status_Order'] === 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                                                    <option value="selesai" <?php echo $order['Status_Order'] === 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </form>
                                            </div>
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

        .status-selesai {
            background: #cce5ff;
            color: #004085;
        }

        .payment-pending {
            background: #fff3cd;
            color: #856404;
        }

        .payment-diproses {
            background: #cfe2ff;
            color: #084298;
        }

        .payment-selesai {
            background: #d4edda;
            color: #155724;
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

    <script>
    // Auto-sync payment status from payment-methods.php every 3 seconds
    setInterval(() => {
        fetch('get-payment-status.php', {
            method: 'GET',
            cache: 'no-store'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.payments) {
                // Update each order's payment status
                Object.entries(data.payments).forEach(([orderId, status]) => {
                    const badge = document.querySelector(`span[data-order-id="${orderId}"]`);
                    
                    if (badge && status !== badge.textContent.toLowerCase()) {
                        // Update badge
                        badge.classList.remove('payment-pending', 'payment-diproses', 'payment-selesai', 'payment-sukses', 'payment-gagal');
                        badge.classList.add('payment-' + status);
                        badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                    }
                });
            }
        })
        .catch(error => console.error('Error syncing payment status:', error));
    }, 3000);

    // Handle order status update (Status Pesanan)
    document.querySelectorAll('.order-status-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const orderId = formData.get('order_id');
            const newStatus = formData.get('status');
            
            const select = this.querySelector('select');
            const button = this.querySelector('button');
            const originalText = button.innerHTML;
            
            // Show loading state
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            button.disabled = true;
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                cache: 'no-store'
            })
            .then(response => response.text())
            .then(data => {
                // Reset button
                button.innerHTML = originalText;
                button.disabled = false;
                
                // Find the status badge in the same row
                const row = form.closest('tr');
                if (row) {
                    const statusBadge = row.querySelector('.status-badge.status-' + (select.dataset.current || 'pending'));
                    if (statusBadge) {
                        statusBadge.classList.remove('status-pending', 'status-diproses', 'status-selesai');
                        statusBadge.classList.add('status-' + newStatus);
                        
                        // Update text
                        const labels = {
                            'pending': 'Menunggu',
                            'diproses': 'Diproses',
                            'selesai': 'Selesai'
                        };
                        statusBadge.textContent = labels[newStatus] || newStatus;
                    }
                }
                select.dataset.current = newStatus;
                
                // Show notification
                showNotification('Status pesanan berhasil diperbarui', 'success');
                
                // Auto-reload page after 1.5 seconds
                setTimeout(() => {
                    location.reload();
                }, 1500);
            })
            .catch(error => {
                console.error('Error:', error);
                button.innerHTML = originalText;
                button.disabled = false;
                showNotification('Gagal memperbarui status', 'error');
            });
        });
    });
    
    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = 'alert alert-' + type;
        notification.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + message;
        notification.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; width: 300px; padding: 1rem; border-radius: 4px;';
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
    </script>
</body>
</html>

