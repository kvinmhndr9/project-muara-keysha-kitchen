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
                $insert_sql = "INSERT INTO t_metode_pembayaran (Nama_Metode, Deskripsi, Status_Aktif) VALUES (?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("ssi", $name, $description, $is_active);

                if ($insert_stmt->execute()) {
                    $success_message = 'Metode pembayaran berhasil ditambahkan.';
                } else {
                    $error_message = 'Gagal menambahkan metode pembayaran.';
                }
            }
        }
    } elseif ($_POST['action'] === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if ($id <= 0 || empty($name)) {
            $error_message = 'Data tidak valid.';
        } else {
            $update_sql = "UPDATE t_metode_pembayaran SET Nama_Metode = ?, Deskripsi = ?, Status_Aktif = ? WHERE ID_Metode = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ssii", $name, $description, $is_active, $id);

            if ($update_stmt->execute()) {
                $success_message = 'Metode pembayaran berhasil diperbarui.';
            } else {
                $error_message = 'Gagal memperbarui metode pembayaran.';
            }
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = intval($_POST['id'] ?? 0);

        if ($id <= 0) {
            $error_message = 'ID tidak valid.';
        } else {
            // Check if method is used in any payment
            $check_sql = "SELECT COUNT(*) as count FROM t_pembayaran WHERE Metode_Bayar = (SELECT Nama_Metode FROM t_metode_pembayaran WHERE ID_Metode = ?)";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result()->fetch_assoc();

            if ($check_result['count'] > 0) {
                $error_message = 'Tidak dapat menghapus metode pembayaran yang sudah digunakan.';
            } else {
                $delete_sql = "DELETE FROM t_metode_pembayaran WHERE ID_Metode = ?";
                $delete_stmt = $conn->prepare($delete_sql);
                $delete_stmt->bind_param("i", $id);

                if ($delete_stmt->execute()) {
                    $success_message = 'Metode pembayaran berhasil dihapus.';
                } else {
                    $error_message = 'Gagal menghapus metode pembayaran.';
                }
            }
        }
    }
}

// Get all payment methods
$sql = "SELECT ID_Metode, Nama_Metode, Deskripsi, Status_Aktif FROM t_metode_pembayaran ORDER BY ID_Metode DESC";
$methods = $conn->query($sql);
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
        .modal { display: none; }
        .modal.active { display: block; }
        .modal-overlay { background: rgba(0,0,0,0.5); }
        .modal-content { background: white; border-radius: 12px; padding: 2rem; max-width: 500px; margin: 50px auto; }
        .close-btn { float: right; font-size: 1.5rem; cursor: pointer; }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'includes/admin-header.php'; ?>
        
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
                                            <button type="submit" class="btn btn-sm btn-danger">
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
            <span class="close-btn" onclick="closeAddModal()">&times;</span>
            <h2>Tambah Metode Pembayaran</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label>Nama Metode</label>
                    <input type="text" name="name" placeholder="Contoh: Dana, COD, Transfer Bank" required>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" rows="3" placeholder="Deskripsi singkat metode pembayaran"></textarea>
                </div>
                <div class="form-group checkbox">
                    <input type="checkbox" id="is_active" name="is_active" checked>
                    <label for="is_active">Aktifkan metode ini</label>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Tambah</button>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-overlay" onclick="closeEditModal()"></div>
        <div class="modal-content">
            <span class="close-btn" onclick="closeEditModal()">&times;</span>
            <h2>Edit Metode Pembayaran</h2>
            <form method="POST">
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
                <div class="form-group checkbox">
                    <input type="checkbox" id="edit_is_active" name="is_active">
                    <label for="edit_is_active">Aktifkan metode ini</label>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Perbarui</button>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        function openEditModal(id, name, description, isActive) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_is_active').checked = isActive == 1;
            document.getElementById('editModal').classList.add('active');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        // Close modal when pressing Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeAddModal();
                closeEditModal();
            }
        });
    </script>
</body>
</html>
