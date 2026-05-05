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

// Check if this is an AJAX request for API response
$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';
$is_json_response = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_id'])) {
    $payment_id = intval($_POST['payment_id']);
    $status = $_POST['status'] ?? 'pending';

    $allowed_status = ['pending', 'diproses', 'selesai'];
    if (!in_array($status, $allowed_status, true)) {
        $error_message = 'Status pesanan tidak valid.';
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $error_message]);
            exit;
        }
    } else {
        try {
            // Update payment status in t_pembayaran
            $sql = "UPDATE t_pembayaran 
                    SET Status = ?
                    WHERE ID_Pembayaran = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception('Gagal menyiapkan statement: ' . $conn->error);
            }
            $stmt->bind_param("si", $status, $payment_id);
            
            if (!$stmt->execute()) {
                throw new Exception('Gagal memperbarui status pembayaran: ' . $stmt->error);
            }
            
            // Update Tanggal_Bayar separately
            if ($status === 'diproses' || $status === 'selesai') {
                $date = date('Y-m-d');
                $sql_date = "UPDATE t_pembayaran SET Tanggal_Bayar = ? WHERE ID_Pembayaran = ?";
                $stmt_date = $conn->prepare($sql_date);
                if ($stmt_date) {
                    $stmt_date->bind_param("si", $date, $payment_id);
                    $stmt_date->execute();
                    $stmt_date->close();
                }
            }
            $stmt->close();
            
            // Get ID_Pembelian from t_pembayaran
            $sql_get_order = "SELECT ID_Pembelian FROM t_pembayaran WHERE ID_Pembayaran = ?";
            $stmt_get = $conn->prepare($sql_get_order);
            if (!$stmt_get) {
                throw new Exception('Gagal menyiapkan query: ' . $conn->error);
            }
            $stmt_get->bind_param("i", $payment_id);
            if (!$stmt_get->execute()) {
                throw new Exception('Gagal mengexekusi query: ' . $stmt_get->error);
            }
            $result_get = $stmt_get->get_result();
            
            if ($result_get->num_rows > 0) {
                $row = $result_get->fetch_assoc();
                $order_id = $row['ID_Pembelian'];
                
                // Map payment status to order status
                // payment "diproses" → order "pending"
                // payment "selesai" → order "diproses"
                // payment "pending" → do not update order automatically
                $order_status = '';
                if ($status === 'diproses') {
                    $order_status = 'pending';
                } elseif ($status === 'selesai') {
                    $order_status = 'diproses';
                }
                
                // Only update order status if there's a mapping (skip "pending")
                if ($order_status !== '') {
                    $sql_update_order = "UPDATE t_pembelian 
                                         SET Status_Order = ?
                                         WHERE ID_Pembelian = ?";
                    $stmt_order = $conn->prepare($sql_update_order);
                    if (!$stmt_order) {
                        throw new Exception('Gagal menyiapkan statement order: ' . $conn->error);
                    }
                    $stmt_order->bind_param("si", $order_status, $order_id);
                    
                    if (!$stmt_order->execute()) {
                        throw new Exception('Gagal memperbarui status pesanan: ' . $stmt_order->error);
                    }
                    $stmt_order->close();
                }
            }
            $stmt_get->close();
            
            $success_message = 'Status pembayaran berhasil diperbarui.';
            $is_json_response = true;
            
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => $success_message]);
                exit;
            }
        } catch (Exception $e) {
            $error_message = $e->getMessage();
            
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $error_message]);
                exit;
            }
        }
    }
}

$sql_payments = "SELECT 
                    tp.ID_Pembayaran,
                    tp.Status,
                    tp.Metode_Bayar,
                    tp.Tanggal_Bayar,
                    tp.Bukti_Path,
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
    <title>Pembayaran - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <?php include __DIR__ . '/includes/admin-header.php'; ?>
        
        <div class="admin-content">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-credit-card"></i>Pembayaran</h1>
                    <p>Kelola status pembayaran transaksi</p>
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
                                <th>Bukti</th>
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
                                        <?php if ($payment['Bukti_Path']): ?>
                                            <a href="../assets/images/proof/<?php echo htmlspecialchars($payment['Bukti_Path']); ?>" target="_blank">Lihat Bukti</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge payment-<?php echo $payment['Status'] ?: 'pending'; ?>">
                                            <?php echo ucfirst($payment['Status'] ?: 'pending'); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $payment['Tanggal_Bayar'] ? date('d/m/Y', strtotime($payment['Tanggal_Bayar'])) : '-'; ?></td>
                                    <td>
                                        <form method="POST" class="inline-form status-form" data-payment-id="<?php echo $payment['ID_Pembayaran']; ?>">
                                            <input type="hidden" name="payment_id" value="<?php echo $payment['ID_Pembayaran']; ?>">
                                            <select name="status" class="status-select" data-current="<?php echo $payment['Status'] ?: 'pending'; ?>">
                                                <option value="pending" <?php echo ($payment['Status'] ?: 'pending') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="diproses" <?php echo ($payment['Status'] ?: 'pending') === 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                                                <option value="selesai" <?php echo ($payment['Status'] ?: 'pending') === 'selesai' ? 'selected' : ''; ?>>Selesai</option>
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
        .status-badge {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .payment-pending { background: #fff3cd; color: #856404; }
        .payment-diproses { background: #cfe2ff; color: #084298; }
        .payment-selesai { background: #d4edda; color: #155724; }
    </style>

    <script>
    // Handle status update with AJAX
    document.querySelectorAll('.status-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const paymentId = formData.get('payment_id');
            const newStatus = formData.get('status');
            const row = this.closest('tr');
            
            // Show loading state
            const button = this.querySelector('button');
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
            button.disabled = true;
            
            console.log('Updating payment ID:', paymentId, 'to status:', newStatus);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                cache: 'no-store'
            })
            .then(response => {
                console.log('Response status:', response.status);
                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                if (data.success) {
                    // Update status badge
                    const statusBadge = row.querySelector('.status-badge');
                    if (statusBadge) {
                        // Clear all status classes
                        statusBadge.classList.remove('payment-pending', 'payment-diproses', 'payment-selesai');
                        // Add new status class
                        statusBadge.classList.add('payment-' + newStatus);
                        // Update text
                        const statusText = newStatus === 'pending' ? 'Pending' : 
                                          newStatus === 'diproses' ? 'Diproses' : 'Selesai';
                        statusBadge.textContent = statusText;
                    }
                    
                    // Update date if status changed to diproses or selesai
                    if (newStatus !== 'pending') {
                        const dateCell = row.cells[6];
                        if (dateCell && dateCell.textContent.trim() === '-') {
                            const today = new Date();
                            const formattedDate = today.getDate().toString().padStart(2, '0') + '/' + 
                                                (today.getMonth() + 1).toString().padStart(2, '0') + '/' + 
                                                today.getFullYear();
                            dateCell.textContent = formattedDate;
                        }
                    }
                    
                    // Reset button
                    button.innerHTML = originalText;
                    button.disabled = false;
                    
                    // Show success message
                    showNotification(data.message || 'Status pembayaran berhasil diperbarui', 'success');
                    
                    // Reload page after 1.5 seconds to ensure database changes are reflected
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    throw new Error(data.message || 'Gagal memperbarui status');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                button.innerHTML = originalText;
                button.disabled = false;
                showNotification(error.message || 'Gagal memperbarui status', 'error');
            });
        });
    });
    
    function showNotification(message, type) {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = 'alert alert-' + type;
        notification.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + message;
        notification.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; width: 300px; padding: 1rem; border-radius: 4px;';
        
        document.body.appendChild(notification);
        
        // Remove after 3 seconds
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
    </script>
</body>
</html>




