<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_admin_login();
$admin = current_admin();

// Handle delete review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($token)) {
        header('Location: testimonials.php');
        exit;
    }
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM t_ulasan WHERE ID_Ulasan = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    header('Location: testimonials.php');
    exit;
}

// Handle admin reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($token)) {
        header('Location: testimonials.php');
        exit;
    }
    $review_id = intval($_POST['review_id'] ?? 0);
    $reply_text = trim($_POST['reply_text'] ?? '');
    
    if ($review_id > 0 && !empty($reply_text)) {
        // Update reply in t_ulasan
        $update_stmt = $conn->prepare("UPDATE t_ulasan SET Isi_Balasan = ?, Tanggal_Balasan = NOW() WHERE ID_Ulasan = ?");
        $update_stmt->bind_param("si", $reply_text, $review_id);
        $update_stmt->execute();
        $update_stmt->close();
    }
    header('Location: testimonials.php');
    exit;
}

// Migration to t_ulasan is complete - no separate table needed

// Get all reviews with detailed info
$sql = "SELECT 
            t_ulasan.ID_Ulasan,
            t_ulasan.ID_User,
            t_ulasan.ID_Pembayaran,
            t_ulasan.Rating,
            t_ulasan.Isi_Ulasan,
            COALESCE(t_ulasan.Tanggal_Ulasan, NOW()) as Tanggal_Ulasan,
            t_ulasan.Isi_Balasan,
            t_ulasan.Tanggal_Balasan,
            usr.Nama AS customer_name,
            usr.Email AS customer_email
        FROM t_ulasan
        INNER JOIN t_user usr ON usr.ID_User = t_ulasan.ID_User
        ORDER BY t_ulasan.ID_Ulasan DESC";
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
    <title>Kelola Ulasan - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <?php include __DIR__ . '/includes/admin-header.php'; ?>
        
        <div class="admin-content">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-star"></i>Kelola Ulasan</h1>
                    <p>Data ulasan pelanggan yang terhubung dengan pembayaran</p>
                </div>
            </div>

            <div class="admin-card">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Pelanggan</th>
                                <th>Email</th>
                                <th>Rating</th>
                                <th>Komentar</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($testimonials->num_rows > 0): ?>
                                <?php while($row = $testimonials->fetch_assoc()): 
                                    // Get product info from pembayaran ID if available
                                    $product_name = '-';
                                    if ($row['ID_Pembayaran']) {
                                        $prod_sql = "SELECT pr.Nama_Produk FROM t_pembelian pb 
                                                    INNER JOIN t_produk pr ON pr.ID_Produk = pb.ID_Produk
                                                    WHERE pb.ID_Pembelian = (SELECT ID_Pembelian FROM t_pembayaran WHERE ID_Pembayaran = ?)";
                                        $prod_stmt = $conn->prepare($prod_sql);
                                        $prod_stmt->bind_param("i", $row['ID_Pembayaran']);
                                        $prod_stmt->execute();
                                        $prod_result = $prod_stmt->get_result();
                                        if ($prod_result->num_rows > 0) {
                                            $prod_row = $prod_result->fetch_assoc();
                                            $product_name = htmlspecialchars($prod_row['Nama_Produk']);
                                        }
                                        $prod_stmt->close();
                                    }
                                ?>
                                <tr>
                                    <td>#<?php echo $row['ID_Ulasan']; ?></td>
                                    <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                    <td><small><?php echo htmlspecialchars($row['customer_email']); ?></small></td>
                                    <td>
                                        <div class="rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <span class="star <?php echo $i <= $row['Rating'] ? 'filled' : ''; ?>">★</span>
                                            <?php endfor; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="comment-cell">
                                            <p class="customer-comment"><strong>Produk:</strong> <?php echo $product_name; ?></p>
                                            <p class="customer-comment"><?php echo htmlspecialchars(substr($row['Isi_Ulasan'] ?? '', 0, 150)); ?><?php echo strlen($row['Isi_Ulasan'] ?? '') > 150 ? '...' : ''; ?></p>
                                            <?php if ($row['Isi_Balasan']): ?>
                                            <div class="admin-reply">
                                                <small><strong>Balasan Admin:</strong></small>
                                                <p><?php echo htmlspecialchars(substr($row['Isi_Balasan'], 0, 150)); ?><?php echo strlen($row['Isi_Balasan']) > 150 ? '...' : ''; ?></p>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['Tanggal_Ulasan'])); ?></td>
                                    <td>
                                        <div class="action-buttons" style="display: flex; gap: 0.5rem; flex-direction: column;">
                                            <button class="btn btn-sm btn-info" onclick="openReplyModal(<?php echo $row['ID_Ulasan']; ?>, '<?php echo addslashes(htmlspecialchars($row['customer_name'])); ?>', '<?php echo addslashes(htmlspecialchars($row['Isi_Balasan'] ?? '')); ?>')">
                                                <i class="fas fa-reply"></i> Balas
                                            </button>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $row['ID_Ulasan']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Hapus ulasan ini?')">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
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

    <!-- Reply Modal -->
    <div id="replyModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2>Balas Ulasan</h2>
                <button class="close" onclick="closeReplyModal()">&times;</button>
            </div>
            <form method="POST" id="replyForm">
                <div class="form-group" style="padding: 1.5rem;">
                    <p><strong>Pelanggan:</strong> <span id="customerNameDisplay"></span></p>
                    <p><strong>Ulasan Pelanggan:</strong></p>
                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; max-height: 200px; overflow-y: auto;">
                        <p id="customerCommentDisplay"></p>
                    </div>
                    
                    <label for="reply_text"><strong>Balasan Anda:</strong></label>
                    <textarea name="reply_text" id="reply_text" rows="4" class="form-control" placeholder="Tulis balasan..." required></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeReplyModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Kirim Balasan</button>
                </div>
                <input type="hidden" name="action" value="reply">
                <input type="hidden" name="review_id" id="review_id">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            </form>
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
        .comment-cell {
            max-width: 300px;
            word-wrap: break-word;
        }
        .customer-comment {
            margin: 0 0 0.5rem 0;
            color: #666;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        .admin-reply {
            background: #e8f5e9;
            border-left: 3px solid #2E8B57;
            padding: 0.75rem;
            border-radius: 4px;
            margin-top: 0.5rem;
        }
        .admin-reply small {
            color: #2E8B57;
        }
        .admin-reply p {
            margin: 0.5rem 0 0 0;
            color: #555;
            font-size: 0.85rem;
        }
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
        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-header h2 {
            margin: 0;
            color: #2E8B57;
            font-size: 1.5rem;
        }
        .close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #999;
        }
        .close:hover {
            color: #333;
        }
        .form-group {
            padding: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
        }
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
            font-size: 0.95rem;
        }
        .form-actions {
            padding: 1.5rem;
            border-top: 1px solid #e9ecef;
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }
        .payment-pending { background: #fff3cd; color: #856404; }
        .payment-sukses { background: #d4edda; color: #155724; }
        .payment-gagal { background: #f8d7da; color: #721c24; }
    </style>

    <script>
    function openReplyModal(reviewId, customerName, existingReply) {
        document.getElementById('review_id').value = reviewId;
        document.getElementById('customerNameDisplay').textContent = customerName;
        
        // Get customer comment from table
        const commentCell = event.target.closest('tr').querySelector('.customer-comment');
        document.getElementById('customerCommentDisplay').textContent = commentCell.textContent;
        
        if (existingReply) {
            document.getElementById('reply_text').value = existingReply;
        } else {
            document.getElementById('reply_text').value = '';
        }
        
        document.getElementById('replyModal').classList.add('show');
    }
    
    function closeReplyModal() {
        document.getElementById('replyModal').classList.remove('show');
    }
    
    // Close modal when clicking outside
    document.addEventListener('click', function(event) {
        const modal = document.getElementById('replyModal');
        if (event.target === modal) {
            closeReplyModal();
        }
    });
    
    // Close modal with escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeReplyModal();
        }
    });
    </script>
</body>
</html>


