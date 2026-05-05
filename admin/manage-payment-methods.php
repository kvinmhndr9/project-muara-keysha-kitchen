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

// Handle add payment method
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $logo_path = null;

        if (empty($name)) {
            $error_message = 'Nama metode pembayaran wajib diisi.';
        } else {
            // Check if method already exists
            $check_sql = "SELECT COUNT(*) as count FROM t_metode_pembayaran WHERE Nama_Metode = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("s", $name);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result()->fetch_assoc();

            if ($check_result['count'] > 0) {
                $error_message = 'Metode pembayaran dengan nama ini sudah ada.';
            } else {
                // Handle logo upload
                if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {
                    $target_dir = "../assets/images/payment/";
                    $file_ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                    $file_name = "logo_" . strtolower(str_replace(' ', '_', $name)) . "." . $file_ext;
                    $target_file = $target_dir . $file_name;

                    if (in_array($file_ext, ['jpg', 'jpeg', 'png']) && $_FILES['logo']['size'] <= 5000000) {
                        if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_file)) {
                            $logo_path = $file_name;
                        } else {
                            $error_message = 'Gagal upload logo.';
                        }
                    } else {
                        $error_message = 'Format logo tidak valid atau terlalu besar.';
                    }
                }

                if (empty($error_message)) {
                    $insert_sql = "INSERT INTO t_metode_pembayaran (Nama_Metode, Deskripsi, Status_Aktif, Logo_Path) VALUES (?, ?, ?, ?)";
                    $insert_stmt = $conn->prepare($insert_sql);
                    $insert_stmt->bind_param("ssis", $name, $description, $is_active, $logo_path);

                    if ($insert_stmt->execute()) {
                        $success_message = 'Metode pembayaran berhasil ditambahkan.';
                    } else {
                        $error_message = 'Gagal menambahkan metode pembayaran.';
                    }
                }
            }
        }
    } elseif ($_POST['action'] === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $logo_path = null;

        if ($id <= 0 || empty($name)) {
            $error_message = 'Data tidak valid.';
        } else {
            // Handle logo upload
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {
                $target_dir = "../assets/images/payment/";
                $file_ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                $file_name = "logo_" . strtolower(str_replace(' ', '_', $name)) . "." . $file_ext;
                $target_file = $target_dir . $file_name;

                if (in_array($file_ext, ['jpg', 'jpeg', 'png']) && $_FILES['logo']['size'] <= 5000000) {
                    if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_file)) {
                        $logo_path = $file_name;
                    } else {
                        $error_message = 'Gagal upload logo.';
                    }
                } else {
                    $error_message = 'Format logo tidak valid atau terlalu besar.';
                }
            }

            if (empty($error_message)) {
                if ($logo_path) {
                    $update_sql = "UPDATE t_metode_pembayaran SET Nama_Metode = ?, Deskripsi = ?, Status_Aktif = ?, Logo_Path = ? WHERE ID_Metode = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("ssisi", $name, $description, $is_active, $logo_path, $id);
                } else {
                    $update_sql = "UPDATE t_metode_pembayaran SET Nama_Metode = ?, Deskripsi = ?, Status_Aktif = ? WHERE ID_Metode = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("ssii", $name, $description, $is_active, $id);
                }

                if ($update_stmt->execute()) {
                    $success_message = 'Metode pembayaran berhasil diperbarui.';
                } else {
                    $error_message = 'Gagal memperbarui metode pembayaran.';
                }
            }
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = intval($_POST['id'] ?? 0);

        if ($id <= 0) {
            $error_message = 'ID tidak valid.';
        } else {
            // First get the method name
            $get_method_sql = "SELECT Nama_Metode FROM t_metode_pembayaran WHERE ID_Metode = ?";
            $get_method_stmt = $conn->prepare($get_method_sql);
            $get_method_stmt->bind_param("i", $id);
            $get_method_stmt->execute();
            $method_result = $get_method_stmt->get_result()->fetch_assoc();
            
            if (!$method_result) {
                $error_message = 'Metode pembayaran tidak ditemukan.';
            } else {
                $method_name = $method_result['Nama_Metode'];
                
// Selalu hapus permanen
                    $delete_sql = "DELETE FROM t_metode_pembayaran WHERE ID_Metode = ?";
                    $delete_stmt = $conn->prepare($delete_sql);
                    $delete_stmt->bind_param("i", $id);

                    if ($delete_stmt->execute()) {
                        $success_message = 'Metode pembayaran berhasil dihapus.';
                    } else {
                        $error_message = 'Gagal menghapus metode pembayaran: ' . $conn->error;
                    }
                }
            }
        }
    }

// Get all payment methods
$sql = "SELECT ID_Metode, Nama_Metode, Deskripsi, Status_Aktif, Logo_Path FROM t_metode_pembayaran ORDER BY ID_Metode DESC";
$methods = $conn->query($sql);

// Get all used payment methods for quick check
$used_methods = [];
$check_used_sql = "SELECT DISTINCT Metode_Bayar FROM t_pembayaran WHERE Metode_Bayar IS NOT NULL AND Metode_Bayar != ''";
$used_result = $conn->query($check_used_sql);
if ($used_result) {
    while ($used_row = $used_result->fetch_assoc()) {
        $used_methods[] = $used_row['Metode_Bayar'];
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
    <title>Kelola Metode Pembayaran - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f5f5;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        .admin-content {
            flex: 1;
            padding: 2rem;
            margin-top: 3rem;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-header h1 {
            font-size: 2rem;
            color: #333;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: #666;
            font-size: 0.95rem;
        }

        .admin-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .admin-card h3 {
            font-size: 1.3rem;
            color: #333;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #2E8B57;
            padding-bottom: 1rem;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .admin-table thead {
            background-color: #2E8B57;
            color: white;
        }

        .admin-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
        }

        .admin-table td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }

        .admin-table tbody tr:hover {
            background-color: #f9f9f9;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: slideIn 0.3s ease-in-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-success {
            background-color: #d4edda;
            color: #155724;
        }

        .badge-danger {
            background-color: #f8d7da;
            color: #721c24;
        }

        .btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background-color: #2E8B57;
            color: white;
        }

        .btn-primary:hover {
            background-color: #1f5f3f;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46, 139, 87, 0.3);
        }

        .btn-danger {
            background-color: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background-color: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
        }

        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1000;
            animation: fadeIn 0.3s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        .modal.active {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding-top: 2rem;
        }

        .modal-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: -1;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            animation: slideUp 0.3s ease-in-out;
            position: relative;
            z-index: 1;
            margin: 0 1rem;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-content h2 {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #2E8B57;
        }

        .close-btn {
            position: absolute;
            top: 1rem;
            right: 1.5rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: #999;
            background: none;
            border: none;
            padding: 0;
            transition: color 0.3s ease;
        }

        .close-btn:hover {
            color: #333;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }

        .form-group input[type="text"],
        .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            transition: border-color 0.3s ease;
        }

        .form-group input[type="text"]:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2E8B57;
            box-shadow: 0 0 0 3px rgba(46, 139, 87, 0.1);
        }

        .form-group.checkbox {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group.checkbox input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .form-group.checkbox label {
            margin-bottom: 0;
            cursor: pointer;
        }

        .text-center {
            text-align: center;
            color: #999;
        }

        @media (max-width: 768px) {
            .admin-content {
                padding: 1rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .page-header h1 {
                font-size: 1.5rem;
            }

            .admin-card {
                padding: 1rem;
            }

            .admin-table th,
            .admin-table td {
                padding: 0.75rem;
                font-size: 0.9rem;
            }

            .btn {
                padding: 0.5rem 1rem;
                font-size: 0.85rem;
            }

            .modal-content {
                max-width: 90%;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include __DIR__ . '/includes/admin-header.php'; ?>
        
        <div class="admin-content">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-credit-card"></i> Kelola Metode Pembayaran</h1>
                    <p>Atur metode pembayaran yang tersedia untuk customer</p>
                </div>
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Tambah Metode
                </button>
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
                <h3><i class="fas fa-list"></i> Daftar Metode Pembayaran</h3>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Metode</th>
                                <th>Deskripsi</th>
                                <th>Logo</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($methods->num_rows > 0): ?>
                                <?php $no = 1; while($row = $methods->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['Nama_Metode']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['Deskripsi'] ?? '-'); ?></td>
                                    <td><?php if ($row['Logo_Path']) { echo '<img src="../assets/images/payment/' . htmlspecialchars($row['Logo_Path']) . '" width="50" alt="' . htmlspecialchars($row['Nama_Metode']) . '">'; } else { echo '-'; } ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $row['Status_Aktif'] ? 'success' : 'danger'; ?>">
                                            <?php echo $row['Status_Aktif'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="openEditModal(<?php echo $row['ID_Metode']; ?>, '<?php echo htmlspecialchars($row['Nama_Metode']); ?>', '<?php echo htmlspecialchars($row['Deskripsi'] ?? ''); ?>', <?php echo $row['Status_Aktif']; ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus metode pembayaran ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $row['ID_Metode']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus permanen">
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">Belum ada metode pembayaran</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-overlay" onclick="closeAddModal()"></div>
        <div class="modal-content">
            <button class="close-btn" onclick="closeAddModal()">&times;</button>
            <h2>Tambah Metode Pembayaran</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label>Nama Metode</label>
                    <input type="text" name="name" placeholder="Contoh: Dana, BRI, SeaBank" required>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" rows="3" placeholder="Deskripsi singkat metode pembayaran"></textarea>
                </div>
                <div class="form-group">
                    <label>Logo (opsional)</label>
                    <input type="file" name="logo" accept="image/*">
                </div>
                <div class="form-group checkbox">
                    <input type="checkbox" id="is_active" name="is_active" checked>
                    <label for="is_active">Aktifkan metode ini</label>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> Tambah
                </button>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-overlay" onclick="closeEditModal()"></div>
        <div class="modal-content">
            <button class="close-btn" onclick="closeEditModal()">&times;</button>
            <h2>Edit Metode Pembayaran</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label>Nama Metode</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" id="edit_description" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Logo (opsional)</label>
                    <input type="file" name="logo" accept="image/*">
                </div>
                <div class="form-group checkbox">
                    <input type="checkbox" id="edit_is_active" name="is_active">
                    <label for="edit_is_active">Aktifkan metode ini</label>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> Perbarui
                </button>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            const modal = document.getElementById('addModal');
            modal.classList.add('active');
            modal.style.display = 'flex';
            // Reset form
            document.querySelector('#addModal form').reset();
        }

        function closeAddModal() {
            const modal = document.getElementById('addModal');
            modal.classList.remove('active');
            modal.style.display = 'none';
        }

        function openEditModal(id, name, description, isActive) {
            const modal = document.getElementById('editModal');
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_is_active').checked = isActive == 1;
            modal.classList.add('active');
            modal.style.display = 'flex';
        }

        function closeEditModal() {
            const modal = document.getElementById('editModal');
            modal.classList.remove('active');
            modal.style.display = 'none';
        }

        // Close modal when clicking overlay
        document.addEventListener('click', function(event) {
            if (event.target.classList.contains('modal-overlay')) {
                if (event.target.parentElement.id === 'addModal') {
                    closeAddModal();
                } else if (event.target.parentElement.id === 'editModal') {
                    closeEditModal();
                }
            }
        });

        // Close modal when pressing Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeAddModal();
                closeEditModal();
            }
        });

        // Prevent modal close when clicking inside modal-content
        document.querySelectorAll('.modal-content').forEach(content => {
            content.addEventListener('click', function(event) {
                event.stopPropagation();
            });
        });
    </script>
</body>
</html>

