<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_customer_login();

$customer = current_customer();

// Load fresh customer data from database (untuk memastikan alamat selalu ter-load)
if ($customer) {
    $sql_fresh = "SELECT 
                    ID_User AS id,
                    Nama AS name,
                    Email AS email,
                    No_Telp AS phone,
                    Role,
                    Alamat AS address,
                    Kota AS city,
                    Kecamatan AS district,
                    Provinsi AS province,
                    Kode_Pos AS postal_code
                FROM t_user
                WHERE ID_User = ?
                LIMIT 1";
    $stmt_fresh = $conn->prepare($sql_fresh);
    $stmt_fresh->bind_param("i", $customer['id']);
    $stmt_fresh->execute();
    $customer = $stmt_fresh->get_result()->fetch_assoc();
    $stmt_fresh->close();
}

$page_title = "Dashboard Pelanggan";
$page_description = "Kelola akun Anda, lihat riwayat pembelian, dan berikan ulasan produk.";
$feedback = null;

// Get active tab from URL parameter or hash
$active_tab = $_GET['tab'] ?? 'overview';

// Check if hash is provided in URL (from order preview navigation)
if (isset($_GET['hash'])) {
    $hash = $_GET['hash'];
    if ($hash === 'tab-riwayat' || $hash === 'orders') {
        $active_tab = 'orders';
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_review') {
        $payment_id = (int) ($_POST['payment_id'] ?? 0);
        $rating = (int) ($_POST['rating'] ?? 0);
        $review = trim($_POST['review'] ?? '');

        if ($payment_id <= 0 || $rating < 1 || $rating > 5 || $review === '') {
            $feedback = ['type' => 'error', 'message' => 'Isi ulasan tidak lengkap.'];
        } else {
            $sql_payment = "SELECT tp.ID_Pembayaran FROM t_pembayaran tp INNER JOIN t_pembelian pb ON pb.ID_Pembelian = tp.ID_Pembelian WHERE tp.ID_Pembayaran = ? AND pb.ID_User = ?";
            $stmt_payment = $conn->prepare($sql_payment);
            $stmt_payment->bind_param("ii", $payment_id, $customer['id']);
            $stmt_payment->execute();
            $belongs_to_customer = $stmt_payment->get_result()->num_rows > 0;

            if (!$belongs_to_customer) {
                $feedback = ['type' => 'error', 'message' => 'Pembayaran tidak ditemukan.'];
            } else {
                $sql_check_review = "SELECT ID_Ulasan FROM t_ulasan WHERE ID_Pembayaran = ? LIMIT 1";
                $stmt_check = $conn->prepare($sql_check_review);
                $stmt_check->bind_param("i", $payment_id);
                $stmt_check->execute();
                $has_review = $stmt_check->get_result()->num_rows > 0;

                if ($has_review) {
                    $feedback = ['type' => 'info', 'message' => 'Anda sudah memberikan ulasan.'];
                } else {
                    $sql_insert_review = "INSERT INTO t_ulasan (ID_User, ID_Pembayaran, Rating, Isi_Ulasan) VALUES (?, ?, ?, ?)";
                    $stmt_insert = $conn->prepare($sql_insert_review);
                    $stmt_insert->bind_param("iiis", $customer['id'], $payment_id, $rating, $review);

                    if ($stmt_insert->execute()) {
                        $feedback = ['type' => 'success', 'message' => 'Terima kasih atas ulasan Anda!'];
                    } else {
                        $feedback = ['type' => 'error', 'message' => 'Gagal menyimpan ulasan.'];
                    }
                }
            }
        }
    } elseif ($_POST['action'] === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $province = trim($_POST['province'] ?? '');
        $postal_code = trim($_POST['postal_code'] ?? '');

        // Validasi field yang wajib
        if (empty($name)) {
            $feedback = ['type' => 'error', 'message' => 'Nama tidak boleh kosong.'];
        } else {
            // Update semua field: profil + alamat
            $sql_update = "UPDATE t_user SET Nama = ?, No_Telp = ?, Alamat = ?, Kota = ?, Kecamatan = ?, Provinsi = ?, Kode_Pos = ? WHERE ID_User = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("sssssssi", $name, $phone, $address, $city, $district, $province, $postal_code, $customer['id']);

            if ($stmt_update->execute()) {
                // Update session
                $_SESSION['customer']['name'] = $name;
                $_SESSION['customer']['phone'] = $phone;
                $_SESSION['customer']['address'] = $address;
                $_SESSION['customer']['city'] = $city;
                $_SESSION['customer']['district'] = $district;
                $_SESSION['customer']['province'] = $province;
                $_SESSION['customer']['postal_code'] = $postal_code;
                
                // Refresh data dari database
                $sql_fresh = "SELECT 
                                ID_User AS id,
                                Nama AS name,
                                Email AS email,
                                No_Telp AS phone,
                                Role,
                                Alamat AS address,
                                Kota AS city,
                                Kecamatan AS district,
                                Provinsi AS province,
                                Kode_Pos AS postal_code
                            FROM t_user
                            WHERE ID_User = ?
                            LIMIT 1";
                $stmt_fresh = $conn->prepare($sql_fresh);
                $stmt_fresh->bind_param("i", $customer['id']);
                $stmt_fresh->execute();
                $customer = $stmt_fresh->get_result()->fetch_assoc();
                $stmt_fresh->close();
                
                $feedback = ['type' => 'success', 'message' => '✓ Profil dan alamat berhasil disimpan!'];
            } else {
                $feedback = ['type' => 'error', 'message' => 'Gagal menyimpan data: ' . $stmt_update->error];
            }
            $stmt_update->close();
        }
    } elseif ($_POST['action'] === 'change_password') {
        $old_password = $_POST['old_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
            $feedback = ['type' => 'error', 'message' => 'Semua field wajib diisi.'];
        } elseif ($new_password !== $confirm_password) {
            $feedback = ['type' => 'error', 'message' => 'Kata sandi baru tidak cocok.'];
        } elseif (strlen($new_password) < 6) {
            $feedback = ['type' => 'error', 'message' => 'Kata sandi minimal 6 karakter.'];
        } else {
            $sql_check = "SELECT Password FROM t_user WHERE ID_User = ?";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("i", $customer['id']);
            $stmt_check->execute();
            $result = $stmt_check->get_result()->fetch_assoc();

           if (password_verify($old_password, $result['Password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                $sql_update = "UPDATE t_user SET Password = ? WHERE ID_User = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("si", $hashed_password, $customer['id']);

                if ($stmt_update->execute()) {
                    $feedback = ['type' => 'success', 'message' => 'Kata sandi berhasil diperbarui.'];
                } else {
                    $feedback = ['type' => 'error', 'message' => 'Gagal memperbarui kata sandi.'];
                }
            } else {
                $feedback = ['type' => 'error', 'message' => 'Kata sandi lama salah.'];
            }
        }
    }
}

// Get orders
$sql_orders = "SELECT pb.ID_Pembelian AS id, pb.Tanggal_Beli, pb.Jumlah_Beli, pb.Total_Harga, pb.Status_Order, pr.Nama_Produk, pr.Gambar, pr.Kategori, tp.ID_Pembayaran, tp.Status AS payment_status, tp.Metode_Bayar, tp.Tanggal_Bayar, ul.ID_Ulasan, ul.Rating, ul.Isi_Ulasan FROM t_pembelian pb INNER JOIN t_produk pr ON pr.ID_Produk = pb.ID_Produk LEFT JOIN t_pembayaran tp ON tp.ID_Pembelian = pb.ID_Pembelian LEFT JOIN t_ulasan ul ON ul.ID_Pembayaran = tp.ID_Pembayaran WHERE pb.ID_User = ? ORDER BY pb.Tanggal_Beli DESC LIMIT 10";
$stmt_orders = $conn->prepare($sql_orders);
$stmt_orders->bind_param("i", $customer['id']);
$stmt_orders->execute();
$orders_result = $stmt_orders->get_result();

// Process orders and update status based on payment status
$orders = [];
while ($order = $orders_result->fetch_assoc()) {
    // Update Status_Order berdasarkan Status Pembayaran
    // Logika:
    // - Pembayaran diproses → Status Pesanan = pending
    // - Pembayaran selesai → Status Pesanan = diproses
    // - Status Pesanan selesai → hanya manual oleh admin
    if ($order['payment_status']) {
        $new_order_status = null;
        
        if ($order['payment_status'] === 'diproses') {
            $new_order_status = 'pending';
        } elseif ($order['payment_status'] === 'selesai') {
            $new_order_status = 'diproses';
        }
        
        // Update status if needed
        if ($new_order_status && $order['Status_Order'] !== $new_order_status && $order['Status_Order'] !== 'selesai') {
            $sql_update = "UPDATE t_pembelian SET Status_Order = ? WHERE ID_Pembelian = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("si", $new_order_status, $order['id']);
            $stmt_update->execute();
            
            // Update the order data
            $order['Status_Order'] = $new_order_status;
        }
    }
    
    $orders[] = $order;
}

// Get customer addresses - commented out since t_alamat doesn't exist
// $sql_addresses = "SELECT * FROM t_alamat WHERE ID_User = ? ORDER BY Alamat_Default DESC";
// $stmt_addresses = $conn->prepare($sql_addresses);
// $stmt_addresses->bind_param("i", $customer['id']);
// $stmt_addresses->execute();
// $addresses = $stmt_addresses->get_result();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

    <section class="dashboard-section">
        <div class="container">
            <div class="dashboard-wrapper">
                <!-- Sidebar Navigation -->
                <aside class="dashboard-sidebar">
                    <div class="sidebar-user">
                        <div class="user-avatar">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($customer['name']); ?></h3>
                        <p><?php echo htmlspecialchars($customer['email']); ?></p>
                    </div>

                    <nav class="sidebar-menu">
                        <a href="?tab=overview" class="menu-item <?php echo $active_tab === 'overview' ? 'active' : ''; ?>">
                            <i class="fas fa-home"></i> Ringkasan
                        </a>
                        <a href="?tab=profile" class="menu-item <?php echo $active_tab === 'profile' ? 'active' : ''; ?>">
                            <i class="fas fa-user"></i> Profil
                        </a>
                        <a href="?tab=orders" class="menu-item <?php echo $active_tab === 'orders' ? 'active' : ''; ?>">
                            <i class="fas fa-shopping-bag"></i> Riwayat Pembelian
                        </a>
                        <a href="?tab=security" class="menu-item <?php echo $active_tab === 'security' ? 'active' : ''; ?>">
                            <i class="fas fa-lock"></i> Keamanan
                        </a>
                    </nav>
                </aside>

                <!-- Main Content -->
                <main class="dashboard-content">
                    <?php if ($feedback): ?>
                        <div class="alert alert-<?php echo $feedback['type']; ?>">
                            <i class="fas fa-<?php echo $feedback['type'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                            <?php echo htmlspecialchars($feedback['message']); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Overview Tab -->
                    <?php if ($active_tab === 'overview'): ?>
                    <div class="content-card">
                        <h2><i class="fas fa-home"></i> Ringkasan Dashboard</h2>
                        <p>Selamat datang kembali, <?php echo htmlspecialchars($customer['name']); ?>!</p>

                        <div class="quick-actions">
                            <h3><i class="fas fa-bolt"></i> Menu Cepat</h3>
                            <div class="action-buttons">
                                <a href="<?php echo APP_URL; ?>/products.php" class="btn btn-primary">
                                    <i class="fas fa-shopping-bag"></i> Belanja Produk
                                </a>
                                <a href="<?php echo APP_URL; ?>/order.php" class="btn btn-primary">
                                    <i class="fas fa-receipt"></i> Buat Pesanan
                                </a>
                            </div>
                        </div>

                        <div class="customer-summary">
                            <div class="summary-card">
                                <h4>Total Pembelian</h4>
                                <p class="summary-number"><?php 
                                    $count_result = $conn->query("SELECT COUNT(*) as count FROM t_pembelian WHERE ID_User = " . $customer['id']);
                                    $count = $count_result->fetch_assoc()['count'];
                                    echo $count;
                                ?></p>
                            </div>
                            <div class="summary-card">
                                <h4>Status Akun</h4>
                                <p class="summary-number" style="font-size: 1.5rem;"><i class="fas fa-check-circle"></i></p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Profile Tab -->
                    <?php if ($active_tab === 'profile'): ?>
                    <div class="content-card">
                        <h2><i class="fas fa-user"></i> Informasi Profil</h2>
                        
                        <form method="POST" class="profile-form">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <!-- Nama Lengkap -->
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($customer['name']); ?>" required>
                            </div>

                            <!-- Email (Read Only) -->
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" value="<?php echo htmlspecialchars($customer['email']); ?>" disabled>
                                <small>Email tidak dapat diubah</small>
                            </div>

                            <!-- Nomor Telepon -->
                            <div class="form-group">
                                <label>Nomor Telepon</label>
                                <input type="tel" name="phone" value="<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>" placeholder="Contoh: 08123456789">
                            </div>

                            <!-- ALAMAT SECTION -->
                            <div class="address-section" style="margin-top: 3rem; padding-top: 2.5rem; border-top: 2px solid #e9ecef;">
                                <h3 style="margin-bottom: 1.5rem; color: #2E8B57;"><i class="fas fa-map-marker-alt"></i> Informasi Alamat</h3>

                                <!-- Alamat Lengkap -->
                                <div class="form-group">
                                    <label>Alamat Lengkap</label>
                                    <textarea name="address" rows="3" placeholder="Contoh: Jl. Merdeka No. 123, Apartemen Blok B"><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea>
                                </div>

                                <!-- Kota, Kecamatan, Provinsi (3 Kolom) -->
                                <div class="address-row">
                                    <div class="form-group">
                                        <label>Kota/Kabupaten</label>
                                        <input type="text" name="city" value="<?php echo htmlspecialchars($customer['city'] ?? ''); ?>" placeholder="Jakarta">
                                    </div>
                                    <div class="form-group">
                                        <label>Kecamatan</label>
                                        <input type="text" name="district" value="<?php echo htmlspecialchars($customer['district'] ?? ''); ?>" placeholder="Kelapa Gading">
                                    </div>
                                    <div class="form-group">
                                        <label>Provinsi</label>
                                        <input type="text" name="province" value="<?php echo htmlspecialchars($customer['province'] ?? ''); ?>" placeholder="DKI Jakarta">
                                    </div>
                                </div>

                                <!-- Kode Pos -->
                                <div class="form-group">
                                    <label>Kode Pos</label>
                                    <input type="text" name="postal_code" placeholder="12345" value="<?php echo htmlspecialchars($customer['postal_code'] ?? ''); ?>">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                    <!-- Orders Tab -->
                    <?php if ($active_tab === 'orders'): ?>
                    <div class="content-card">
                        <h2><i class="fas fa-shopping-bag"></i> Riwayat Pembelian</h2>
                        
                        <?php if (!empty($orders)): ?>
                            <div class="orders-container">
                                <?php foreach ($orders as $order): ?>
                                <div class="order-card">
                                    <div class="order-card-header">
                                        <div>
                                            <h4>Pesanan #<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></h4>
                                            <p><i class="fas fa-calendar"></i> <?php echo date('d M Y', strtotime($order['Tanggal_Beli'])); ?></p>
                                        </div>
                                        <div class="status-group">
                                            <span class="status-badge status-<?php echo strtolower($order['Status_Order']); ?>">
                                                <?php echo ucfirst($order['Status_Order']); ?>
                                            </span>
                                            <?php if ($order['payment_status']): ?>
                                                <span class="status-badge payment-<?php echo strtolower($order['payment_status']); ?>">
                                                    <?php echo ucfirst($order['payment_status']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="order-product">
                                        <img src="<?php echo $order['Gambar'] ? APP_URL . '/assets/images/products/' . htmlspecialchars($order['Gambar']) : APP_URL . '/assets/images/default-product.jpg'; ?>" alt="<?php echo htmlspecialchars($order['Nama_Produk']); ?>">
                                        <div>
                                            <h4><?php echo htmlspecialchars($order['Nama_Produk']); ?></h4>
                                            <p>Jumlah: <?php echo (int)$order['Jumlah_Beli']; ?> pcs</p>
                                            <p class="price">Rp <?php echo number_format($order['Total_Harga'], 0, ',', '.'); ?></p>
                                        </div>
                                    </div>

                                    <!-- Tombol Aksi Pesanan -->
                                    <div class="order-actions" style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e9ecef; display: flex; gap: 1rem;">
                                        <a href="<?php echo APP_URL; ?>/order-preview.php?id=<?php echo $order['id']; ?>" class="btn btn-info" style="flex: 1; text-align: center;">
                                            <i class="fas fa-eye"></i> Preview
                                        </a>
                                        <a href="<?php echo APP_URL; ?>/order-success.php?id=<?php echo $order['id']; ?>" class="btn btn-success" style="flex: 1; text-align: center;">
                                            <i class="fas fa-receipt"></i> Lihat Struk
                                        </a>
                                    </div>

                                    <?php if ($order['payment_status'] === 'sukses' && !$order['ID_Ulasan'] && $order['ID_Pembayaran']): ?>
                                        <div class="review-form">
                                            <h4><i class="fas fa-star"></i> Beri Ulasan</h4>
                                            <form method="POST">
                                                <input type="hidden" name="action" value="add_review">
                                                <input type="hidden" name="payment_id" value="<?php echo $order['ID_Pembayaran']; ?>">
                                                <div class="form-row">
                                                    <select name="rating" required>
                                                        <option value="">Pilih rating</option>
                                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                                            <option value="<?php echo $i; ?>"><?php echo $i; ?> - <?php echo str_repeat('★', $i); ?></option>
                                                        <?php endfor; ?>
                                                    </select>
                                                </div>
                                                <div class="form-row">
                                                    <textarea name="review" rows="2" placeholder="Ceritakan pengalaman Anda..." required></textarea>
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-small">
                                                    <i class="fas fa-paper-plane"></i> Kirim Ulasan
                                                </button>
                                            </form>
                                        </div>
                                    <?php elseif ($order['ID_Ulasan']): ?>
                                        <div class="alert alert-success small">
                                            <i class="fas fa-star"></i> Rating: <?php echo $order['Rating']; ?>/5 - "<?php echo htmlspecialchars($order['Isi_Ulasan']); ?>"
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-shopping-bag"></i>
                                <h4>Belum Ada Pembelian</h4>
                                <p>Mulai belanja produk terbaik kami sekarang juga.</p>
                                <a href="<?php echo APP_URL; ?>/products.php" class="btn btn-primary">
                                    <i class="fas fa-shopping-bag"></i> Belanja Sekarang
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Security Tab -->
                    <?php if ($active_tab === 'security'): ?>
                    <div class="content-card">
                        <h2><i class="fas fa-lock"></i> Keamanan Akun</h2>
                        
                        <form method="POST" class="security-form">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="form-group">
                                <label>Kata Sandi Lama</label>
                                <input type="password" name="old_password" required>
                            </div>

                            <div class="form-group">
                                <label>Kata Sandi Baru</label>
                                <input type="password" name="new_password" placeholder="Minimal 6 karakter" required>
                            </div>

                            <div class="form-group">
                                <label>Konfirmasi Kata Sandi Baru</label>
                                <input type="password" name="confirm_password" required>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-key"></i> Ubah Kata Sandi
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                </main>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
        // Handle hash navigation for tabs
        document.addEventListener('DOMContentLoaded', function() {
            const hash = window.location.hash;
            if (hash) {  
                const tabName = hash.replace('#tab-', '');
                if (tabName === 'riwayat') {
                    window.location.href = '?tab=orders';
                }
            }
        });
    </script>