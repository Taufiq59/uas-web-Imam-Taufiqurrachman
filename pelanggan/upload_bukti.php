<?php
// pelanggan/upload_bukti.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pelanggan') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/koneksi.php';

if (!isset($_GET['nota']) || empty($_GET['nota'])) {
    header("Location: riwayat_transaksi.php");
    exit();
}

$nota = trim($_GET['nota']);
$id_user = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (isset($_SESSION['id_user']) ? $_SESSION['id_user'] : null);

// Validasi kepemilikan data & status transaksi
$stmt = $pdo->prepare("SELECT * FROM orders WHERE nota_transaksi = :nota AND id_user = :id_user AND status_pesanan = 'Verifikasi Pembayaran' LIMIT 1");
$stmt->execute([':nota' => $nota, ':id_user' => $id_user]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("ACCESS_DENIED: Kode register tidak valid atau status bukan dalam masa pembayaran.");
}

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['bukti_transfer'])) {
    $metode_pembayaran = isset($_POST['metode_pembayaran']) ? trim($_POST['metode_pembayaran']) : 'Transfer Bank';
    $file = $_FILES['bukti_transfer'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png'];

    if (in_array($ext, $allowed)) {
        if ($file['size'] <= 3145728) { 
            $filename = "STRUK_" . $order['id_order'] . "_" . time() . "." . $ext;
            $dest = "../assets/images/bukti/" . $filename;

            if (!is_dir("../assets/images/bukti/")) {
                mkdir("../assets/images/bukti/", 0777, true);
            }

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                try {
                    $update = $pdo->prepare("UPDATE orders SET bukti_transfer = :bukti, metode_pembayaran = :metode WHERE id_order = :id");
                    $update->execute([
                        ':bukti' => $filename, 
                        ':metode' => $metode_pembayaran,
                        ':id' => $order['id_order']
                    ]);
                    
                    $msg_type = 'success';
                    $msg = "UPLOAD_SUCCESS: Berkas masuk jaringan server. Menunggu validasi Admin.";
                    
                    header("Refresh: 2; url=riwayat_transaksi.php");
                } catch (PDOException $e) {
                    $msg_type = 'error';
                    $msg = "DB_ERR: Gagal memperbarui registrasi manifes.";
                }
            } else {
                $msg_type = 'error';
                $msg = "SYSTEM_ERR: Partisi folder gagal menulis file.";
            }
        } else {
            $msg_type = 'error';
            $msg = "LIMIT_EXCEEDED: Ukuran file maksimum 3MB.";
        }
    } else {
        $msg_type = 'error';
        $msg = "INVALID_FORMAT: Hanya menerima ekstensi JPG, JPEG, atau PNG.";
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div style="flex-grow: 1; display: flex; flex-direction: column; min-height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: var(--bg-body); color: var(--text-main); overflow: hidden;">
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; justify-content: center; align-items: center; overflow-y: auto;">
        <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 25px; width: 100%; max-width: 480px; backdrop-filter: blur(10px); display: flex; flex-direction: column; gap: 15px; margin: 20px 0;">
            <div>
                <h3 style="color: #eab308; font-family: 'Orbitron', sans-serif; font-size: 1.1rem; margin: 0; font-weight: 900; letter-spacing: 0.5px;">UPLOAD_PAYMENT_PROOF</h3>
                <span style="color: var(--text-sub); font-size: 0.7rem; font-family: 'Inter', sans-serif;">Melampirkan struk untuk verifikasi pesanan: <strong style="color: var(--text-main);"><?= htmlspecialchars($order['nota_transaksi']); ?></strong></span>
            </div>

            <?php if (!empty($msg)): ?>
                <div style="padding: 10px; border-radius: 8px; font-size: 0.72rem; font-family: 'Orbitron', sans-serif; font-weight: bold; <?= $msg_type === 'success' ? 'background:rgba(16,185,129,0.08); border:1px solid #10b981; color:#10b981;' : 'background:rgba(239,68,68,0.08); border:1px solid #ef4444; color:#ef4444;' ?>">
                    <?= $msg; ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" enctype="multipart/form-data" style="margin: 0; display: flex; flex-direction: column; gap: 15px;">
                
                <!-- PILIHAN METODE PEMBAYARAN -->
                <div>
                    <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: var(--cyan-accent); font-weight: bold; margin-bottom: 6px;">SELECT_PAYMENT_METHOD</label>
                    <select name="metode_pembayaran" id="metode_pembayaran" onchange="togglePaymentMethod()" style="width: 100%; padding: 10px; background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-main); font-family: 'Inter', sans-serif; font-size: 0.8rem; cursor: pointer;">
                        <option value="Transfer Bank" style="background: var(--bg-card); color: var(--text-main);">Transfer Bank (BCA)</option>
                        <option value="QRIS" style="background: var(--bg-card); color: var(--text-main);">QRIS (Scan Barcode)</option>
                    </select>
                </div>

                <!-- TAMPILAN INFORMASI TRANSFER BANK -->
                <div id="method-bank" style="background: rgba(234, 179, 8, 0.05); border: 1px dashed rgba(234, 179, 8, 0.3); border-radius: 12px; padding: 14px; font-family: 'Inter', sans-serif;">
                    <span style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #eab308; font-weight: bold; margin-bottom: 8px; letter-spacing: 0.5px;">DESTINATION_BANK_ACCOUNT</span>
                    
                    <div style="display: flex; flex-direction: column; gap: 6px; font-size: 0.75rem;">
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--border-color); padding-bottom: 4px;">
                            <span style="color: var(--text-sub);">Bank Target:</span>
                            <strong style="color: var(--text-main);">BANK CENTRAL ASIA (BCA)</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--border-color); padding-bottom: 4px;">
                            <span style="color: var(--text-sub);">Nomor Rekening:</span>
                            <strong style="color: var(--cyan-accent); font-family: 'Orbitron', sans-serif; letter-spacing: 1px;">8420-9912-8831</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--border-color); padding-bottom: 4px;">
                            <span style="color: var(--text-sub);">Atas Nama:</span>
                            <strong style="color: var(--text-main);">PT TECH RIG MANIFEST</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-top: 2px;">
                            <span style="color: var(--text-sub);">Jumlah Transfer:</span>
                            <strong style="color: #eab308; font-family: 'Orbitron', sans-serif; font-size: 0.85rem;">Rp <?= number_format($order['total_bayar'], 0, ',', '.'); ?></strong>
                        </div>
                    </div>
                </div>

                <!-- TAMPILAN BARCODE QRIS -->
                <div id="method-qris" style="display: none; background: rgba(0, 242, 254, 0.05); border: 1px dashed var(--cyan-accent); border-radius: 12px; padding: 14px; font-family: 'Inter', sans-serif; text-align: center;">
                    <span style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: var(--cyan-accent); font-weight: bold; margin-bottom: 8px; letter-spacing: 0.5px;">SCAN_QRIS_CODE</span>
                    
                    <div style="background: #ffffff; padding: 10px; border-radius: 10px; display: inline-block; margin-bottom: 8px; border: 1px solid var(--border-color);">
                        <img src="../assets/images/QRIS.jpeg" onerror="this.src='../assets/images/default.png'" alt="Barcode QRIS" style="width: 180px; height: 180px; object-fit: contain; display: block;">
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; font-size: 0.75rem; border-top: 1px dashed var(--border-color); padding-top: 6px; margin-top: 4px;">
                        <span style="color: var(--text-sub);">Total Pembayaran:</span>
                        <strong style="color: #eab308; font-family: 'Orbitron', sans-serif; font-size: 0.85rem;">Rp <?= number_format($order['total_bayar'], 0, ',', '.'); ?></strong>
                    </div>
                </div>

                <!-- INPUT UPLOAD BUKTI -->
                <div style="background: var(--bg-body); border: 2px dashed var(--border-color); border-radius: 12px; padding: 20px; text-align: center; position: relative; cursor: pointer;">
                    <input type="file" name="bukti_transfer" required accept="image/*" style="position: absolute; top:0; left:0; width:100%; height:100%; opacity:0; cursor:pointer;" onchange="previewFile(this)">
                    <div id="preview-text">
                        <span style="font-size: 1.5rem; display:block; margin-bottom:5px;">📁</span>
                        <span style="color: var(--text-main); font-size: 0.75rem; font-family: 'Inter', sans-serif; font-weight: 600; display: block;">Pilih gambar struk / bukti transaksi</span>
                        <span style="color: var(--text-muted); font-size: 0.6rem; font-family: 'Orbitron', sans-serif; display: block; margin-top: 3px;">PNG, JPG, JPEG (MAX 3MB)</span>
                    </div>
                    <img id="image-preview" style="max-width: 100%; max-height: 150px; border-radius: 6px; display: none; margin: 0 auto;" />
                </div>

                <div style="display: flex; gap: 10px;">
                    <a href="riwayat_transaksi.php" style="flex:1; text-align:center; text-decoration:none; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-sub); font-family: 'Orbitron', sans-serif; font-size:0.75rem; font-weight:bold; padding: 10px 0; border-radius:8px; line-height: 2.2;">ABORT</a>
                    <button type="submit" style="flex:2; background: linear-gradient(135deg, #eab308, #ca8a04); border:none; color:#000000; font-family: 'Orbitron', sans-serif; font-size:0.75rem; font-weight:900; padding: 10px 0; border-radius:8px; cursor:pointer; box-shadow:0 4px 15px rgba(234,179,8,0.15);">EXECUTE_SUBMIT</button>
                </div>
            </form>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</div>

<script>
function togglePaymentMethod() {
    const method = document.getElementById('metode_pembayaran').value;
    const bankSection = document.getElementById('method-bank');
    const qrisSection = document.getElementById('method-qris');

    if (method === 'QRIS') {
        bankSection.style.display = 'none';
        qrisSection.style.display = 'block';
    } else {
        bankSection.style.display = 'block';
        qrisSection.style.display = 'none';
    }
}

function previewFile(input) {
    const file = input.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('image-preview').src = e.target.result;
            document.getElementById('image-preview').style.display = 'block';
            document.getElementById('preview-text').style.display = 'none';
        }
        reader.readAsDataURL(file);
    }
}
</script>