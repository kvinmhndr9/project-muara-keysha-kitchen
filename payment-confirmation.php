<?php
// Include config FIRST
require_once __DIR__ . '/config/config.php';

// Start session after config is loaded
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_customer_login();
$customer = current_customer();

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';
$success = '';

if ($order_id <= 0) {
    header('Location: index.php');
    exit;
}

// Get order details
$sql = "SELECT 
            pb.ID_Pembelian AS id,
            pb.Tanggal_Beli,
            pb.Jumlah_Beli,
            pb.Total_Harga,
            pb.Status_Order,
            pr.Nama_Produk,
            pr.Gambar,
            tp.Status AS payment_status,
            tp.Metode_Bayar,
            u.Nama AS customer_name,
            u.Email AS customer_email
        FROM t_pembelian pb
        INNER JOIN t_produk pr ON pr.ID_Produk = pb.ID_Produk
        INNER JOIN t_user u ON u.ID_User = pb.ID_User
        LEFT JOIN t_pembayaran tp ON tp.ID_Pembelian = pb.ID_Pembelian
        WHERE pb.ID_Pembelian = ?
        LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order || $order['customer_email'] !== $customer['email']) {
    header('Location: index.php');
    exit;
}

// Get payment method details
$sql_method = "SELECT ID_Metode, Nama_Metode, Deskripsi, Logo_Path, Status_Aktif 
               FROM t_metode_pembayaran WHERE Nama_Metode = ? AND Status_Aktif = 1 LIMIT 1";
$stmt_method = $conn->prepare($sql_method);
$stmt_method->bind_param("s", $order['Metode_Bayar']);
$stmt_method->execute();
$payment_method = $stmt_method->get_result()->fetch_assoc();

// If payment method not found, redirect
if (!$payment_method) {
    header('Location: checkout.php');
    exit;
}

// Handle payment proof upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_payment_proof'])) {
    $bukti = $_FILES['bukti'] ?? null;

    if (empty($bukti['name'])) {
        $error = 'Mohon upload bukti pembayaran.';
    } else {
        $target_dir = __DIR__ . "/assets/images/proof/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        
        $file_ext = strtolower(pathinfo($bukti['name'], PATHINFO_EXTENSION));
        $file_name = "bukti_" . $order_id . "_" . time() . "." . $file_ext;
        $target_file = $target_dir . $file_name;

        if (!in_array($file_ext, ['jpg', 'jpeg', 'png'])) {
            $error = 'Format file bukti harus JPG, JPEG, atau PNG.';
        } elseif ($bukti['size'] > 5000000) { // 5MB
            $error = 'Ukuran file bukti terlalu besar (maksimal 5MB).';
        } elseif (move_uploaded_file($bukti['tmp_name'], $target_file)) {
            // Update database with payment proof
            $sql_update = "UPDATE t_pembayaran SET Bukti_Path = ?, Status = 'diproses' WHERE ID_Pembelian = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("si", $file_name, $order_id);
            if ($stmt_update->execute()) {
                // Redirect to order success page
                header('Location: order-success.php?id=' . $order_id);
                exit;
            } else {
                $error = 'Gagal menyimpan data pembayaran.';
            }
        } else {
            $error = 'Gagal upload file bukti.';
        }
    }
}

// Set page title
$page_title = "Konfirmasi Pembayaran";
$page_description = "Upload bukti pembayaran untuk pesanan Anda";

include __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <h1><i class="fas fa-money-bill"></i> Konfirmasi Pembayaran</h1>
        <p>Selesaikan pembayaran dengan memilih metode dan upload bukti transfer</p>
    </div>
</section>

<section class="payment-confirmation-section">
    <div class="container">
        <?php if ($error): ?>
            <div class="alert alert-danger" style="margin-bottom: 2rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="payment-confirmation-content">
            <div class="payment-confirmation-main">
                <!-- Payment Method Details -->
                <div class="payment-method-card">
                    <h2>Metode Pembayaran: <?php echo htmlspecialchars($order['Metode_Bayar']); ?></h2>
                    
                    <div class="method-details">
                        <?php if ($order['Metode_Bayar'] === 'BRI'): ?>
                            <div class="bank-info">
                                <div class="bank-icon">
                                    <i class="fas fa-university"></i>
                                </div>
                                <div class="bank-details">
                                    <p><strong>Bank:</strong> BRI (Bank Rakyat Indonesia)</p>
                                    <p><strong>Nomor Rekening:</strong> <span class="account-number">12345678</span></p>
                                    <p><strong>Atas Nama:</strong> Keysha Kitchen</p>
                                    <p class="copy-hint"><i class="fas fa-copy"></i> Klik nomor rekening untuk salin</p>
                                </div>
                            </div>
                        <?php elseif ($order['Metode_Bayar'] === 'Dana'): ?>
                            <div class="ewallet-info">
                                <div class="ewallet-icon">
                                    <i class="fas fa-wallet"></i>
                                </div>
                                <div class="ewallet-details">
                                    <p><strong>E-Wallet:</strong> Dana</p>
                                    <p><strong>Nomor Telepon:</strong> <span class="phone-number">085179699616</span></p>
                                    <p><strong>Atas Nama:</strong> Keysha Kitchen</p>
                                    <p class="copy-hint"><i class="fas fa-copy"></i> Klik nomor untuk salin</p>
                                </div>
                            </div>
                        <?php elseif ($order['Metode_Bayar'] === 'SeaBank'): ?>
                            <div class="bank-info">
                                <div class="bank-icon">
                                    <i class="fas fa-mobile-alt"></i>
                                </div>
                                <div class="bank-details">
                                    <p><strong>Bank:</strong> SeaBank</p>
                                    <p><strong>Nomor Rekening:</strong> <span class="account-number">901373183445</span></p>
                                    <p><strong>Atas Nama:</strong> Keysha Kitchen</p>
                                    <p class="copy-hint"><i class="fas fa-copy"></i> Klik nomor rekening untuk salin</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Payment Instructions -->
                    <div class="payment-instructions">
                        <h3><i class="fas fa-list-ol"></i> Langkah-langkah Pembayaran</h3>
                        <ol>
                            <li>Salin nomor rekening/nomor telepon di atas</li>
                            <li>Lakukan transfer sesuai dengan total pembayaran</li>
                            <li>Tunggu konfirmasi transfer berhasil</li>
                            <li>Upload screenshot/bukti transfer di bawah ini</li>
                            <li>Pesanan akan diproses setelah bukti dikonfirmasi admin</li>
                        </ol>
                    </div>
                </div>

                <!-- Upload Payment Proof -->
                <div class="payment-proof-card">
                    <h2>Upload Bukti Pembayaran</h2>
                    
                    <form method="POST" enctype="multipart/form-data" class="payment-proof-form">
                        <div class="form-group">
                            <label for="bukti">Pilih File Bukti Transfer (JPG, PNG)</label>
                            <div class="file-upload-area" id="fileUploadArea">
                                <input type="file" id="bukti" name="bukti" accept="image/jpeg,image/png" required>
                                <div class="upload-placeholder">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p>Drag & drop file di sini atau klik untuk memilih</p>
                                    <small>Maksimal 5MB, format JPG/PNG</small>
                                </div>
                                <img id="previewImage" class="image-preview" style="display: none;">
                            </div>
                        </div>

                        <button type="submit" name="submit_payment_proof" class="btn btn-primary btn-large" style="width: 100%; margin-top: 1.5rem;">
                            <i class="fas fa-check-circle"></i> Konfirmasi dan Upload Bukti
                        </button>
                    </form>
                </div>
            </div>

            <!-- Order Summary Sidebar -->
            <div class="payment-confirmation-sidebar">
                <div class="order-summary-card">
                    <h3>Ringkasan Pesanan</h3>
                    <div class="summary-item">
                        <span>Nomor Pesanan:</span>
                        <span>#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Produk:</span>
                        <span><?php echo htmlspecialchars($order['Nama_Produk']); ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Jumlah:</span>
                        <span><?php echo $order['Jumlah_Beli']; ?> item</span>
                    </div>
                    <div class="summary-divider"></div>
                    <div class="summary-item total">
                        <span>Total Pembayaran:</span>
                        <strong>Rp <?php echo number_format($order['Total_Harga'], 0, ',', '.'); ?></strong>
                    </div>
                </div>

                <div class="info-card">
                    <h4><i class="fas fa-info-circle"></i> Catatan Penting</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Periksa kembali nominal transfer</li>
                        <li><i class="fas fa-check"></i> Simpan bukti transfer/screenshot</li>
                        <li><i class="fas fa-check"></i> Upload bukti untuk konfirmasi</li>
                        <li><i class="fas fa-clock"></i> Pesanan akan diproses dalam 1x24 jam</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.payment-confirmation-section {
    padding: 2rem 0 4rem;
}

.payment-confirmation-content {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 2rem;
    margin-top: 2rem;
}

.payment-confirmation-main {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.payment-method-card,
.payment-proof-card {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.payment-method-card h2,
.payment-proof-card h2 {
    font-size: 1.5rem;
    color: #333;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #2E8B57;
}

.method-details {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
    border-left: 4px solid #2E8B57;
    margin-bottom: 1.5rem;
}

.bank-info,
.ewallet-info {
    display: flex;
    gap: 1.5rem;
    align-items: flex-start;
}

.bank-icon,
.ewallet-icon {
    width: 60px;
    height: 60px;
    background: #2E8B57;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.bank-details,
.ewallet-details {
    flex: 1;
}

.bank-details p,
.ewallet-details p {
    margin-bottom: 0.5rem;
    color: #666;
    font-size: 0.95rem;
}

.account-number,
.phone-number {
    font-family: 'Courier New', monospace;
    background: white;
    padding: 0.3rem 0.6rem;
    border-radius: 4px;
    font-weight: 600;
    color: #2E8B57;
    cursor: pointer;
    transition: all 0.3s;
    border: 1px solid #2E8B57;
}

.account-number:hover,
.phone-number:hover {
    background: #2E8B57;
    color: white;
    transform: scale(1.05);
}

.copy-hint {
    color: #2E8B57 !important;
    font-size: 0.85rem !important;
    margin-top: 0.5rem !important;
}

.payment-instructions {
    background: linear-gradient(135deg, #e8f5e8 0%, #d4edda 100%);
    padding: 1.5rem;
    border-radius: 8px;
    border: 1px solid #c3e6cb;
}

.payment-instructions h3 {
    color: #155724;
    margin-bottom: 1rem;
    font-size: 1.1rem;
}

.payment-instructions ol {
    padding-left: 1.5rem;
    color: #155724;
}

.payment-instructions li {
    margin-bottom: 0.75rem;
    line-height: 1.6;
}

.file-upload-area {
    position: relative;
    border: 2px dashed #ddd;
    border-radius: 8px;
    padding: 2rem;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
    background: #f8f9fa;
    min-height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
}

.file-upload-area input[type="file"] {
    display: none;
}

.file-upload-area:hover {
    border-color: #2E8B57;
    background: #e8f5e8;
}

.file-upload-area.dragover {
    border-color: #2E8B57;
    background: #e8f5e8;
    transform: scale(1.02);
}

#bukti {
    position: absolute;
    opacity: 0;
    width: 100%;
    height: 100%;
    cursor: pointer;
}

.upload-placeholder {
    pointer-events: none;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
}

.upload-placeholder i {
    font-size: 3rem;
    color: #2E8B57;
}

.upload-placeholder p {
    color: #666;
    font-weight: 500;
    margin: 0.5rem 0 0 0;
}

.upload-placeholder small {
    color: #999;
    font-size: 0.85rem;
}

.image-preview {
    max-width: 100%;
    max-height: 200px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.payment-confirmation-sidebar {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.order-summary-card,
.info-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.order-summary-card h3 {
    font-size: 1.2rem;
    color: #333;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #2E8B57;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem 0;
    color: #666;
    font-size: 0.95rem;
}

.summary-item.total {
    border-top: 2px solid #2E8B57;
    padding-top: 1rem;
    margin-top: 0.5rem;
    font-size: 1.1rem;
    color: #333;
}

.summary-item.total strong {
    color: #2E8B57;
}

.summary-divider {
    height: 1px;
    background: #eee;
    margin: 0.5rem 0;
}

.info-card h4 {
    font-size: 1rem;
    color: #333;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #2E8B57;
}

.info-card ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.info-card li {
    padding: 0.5rem 0;
    color: #666;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-card i {
    color: #2E8B57;
    width: 20px;
    text-align: center;
}

@media (max-width: 968px) {
    .payment-confirmation-content {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// Handle file upload with preview
const fileUploadArea = document.getElementById('fileUploadArea');
const fileInput = document.getElementById('bukti');
const previewImage = document.getElementById('previewImage');

// Drag and drop
fileUploadArea.addEventListener('dragover', (e) => {
    e.preventDefault();
    fileUploadArea.classList.add('dragover');
});

fileUploadArea.addEventListener('dragleave', () => {
    fileUploadArea.classList.remove('dragover');
});

fileUploadArea.addEventListener('drop', (e) => {
    e.preventDefault();
    fileUploadArea.classList.remove('dragover');
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        // Trigger file input change properly
        const dataTransfer = new DataTransfer();
        for (let i = 0; i < files.length; i++) {
            dataTransfer.items.add(files[i]);
        }
        fileInput.files = dataTransfer.files;
        // Manually trigger change event
        fileInput.dispatchEvent(new Event('change', { bubbles: true }));
    }
});

// Click to upload - remove event bubbling
fileUploadArea.addEventListener('click', (e) => {
    // Only trigger if click is on the area, not on the file input
    if (e.target !== fileInput) {
        fileInput.click();
    }
}, true);

// File input change
fileInput.addEventListener('change', previewFile);

function previewFile() {
    const file = fileInput.files[0];
    if (file) {
        // Validate file type
        if (!file.type.startsWith('image/')) {
            alert('Silakan pilih file gambar (JPG/PNG)');
            return;
        }
        
        // Validate file size (5MB)
        if (file.size > 5000000) {
            alert('Ukuran file terlalu besar (maksimal 5MB)');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = (e) => {
            previewImage.src = e.target.result;
            previewImage.style.display = 'block';
            document.querySelector('.upload-placeholder').style.display = 'none';
        };
        reader.readAsDataURL(file);
    }
}

// Copy to clipboard
document.querySelectorAll('.account-number, .phone-number').forEach(element => {
    element.addEventListener('click', function() {
        const text = this.textContent.trim();
        navigator.clipboard.writeText(text).then(() => {
            const originalText = this.textContent;
            this.textContent = '✓ Tersalin';
            setTimeout(() => {
                this.textContent = originalText;
            }, 2000);
        });
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
