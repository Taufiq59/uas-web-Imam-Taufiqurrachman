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
                    $update = $pdo->prepare("UPDATE orders SET bukti_transfer = :bukti WHERE id_order = :id");
                    $update->execute([':bukti' => $filename, ':id' => $order['id_order']]);
                    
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

<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; overflow: hidden;">
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; justify-content: center; align-items: center;">
        <div style="background: rgba(11, 15, 25, 0.4); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 16px; padding: 25px; width: 100%; max-width: 450px; backdrop-filter: blur(10px); display: flex; flex-direction: column; gap: 15px;">
            <div>
                <h3 style="color: #eab308; font-family: 'Orbitron'; font-size: 1.1rem; margin: 0; font-weight: 900; letter-spacing: 0.5px;">UPLOAD PAYMENT PROOF</h3>
                <span style="color:#64748b; font-size:0.7rem; font-family:'Inter';">Melampirkan struk untuk verifikasi pesanan: <strong><?= $order['nota_transaksi']; ?></strong></span>
            </div>

            <?php if (!empty($msg)): ?>
                <div style="padding: 10px; border-radius: 8px; font-size: 0.72rem; font-family: 'Orbitron'; font-weight: bold; <?= $msg_type === 'success' ? 'background:rgba(16,185,129,0.08); border:1px solid #10b981; color:#10b981;' : 'background:rgba(239,68,68,0.08); border:1px solid #ef4444; color:#ef4444;' ?>">
                    <?= $msg; ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" enctype="multipart/form-data" style="margin: 0; display: flex; flex-direction: column; gap: 15px;">
                <div style="background: #06080c; border: 2px dashed rgba(255,255,255,0.08); border-radius: 12px; padding: 25px; text-align: center; position: relative; cursor: pointer;">
                    <input type="file" name="bukti_transfer" required accept="image/*" style="position: absolute; top:0; left:0; width:100%; height:100%; opacity:0; cursor:pointer;" onchange="previewFile(this)">
                    <div id="preview-text">
                        <span style="font-size: 1.5rem; display:block; margin-bottom:5px;">📁</span>
                        <span style="color: #fff; font-size: 0.75rem; font-family:'Inter'; font-weight:600; display:block;">Pilih gambar struk transaksi</span>
                        <span style="color: #475569; font-size: 0.6rem; font-family:'Orbitron'; display:block; margin-top:3px;">PNG, JPG, JPEG (MAX 3MB)</span>
                    </div>
                    <img id="image-preview" style="max-width: 100%; max-height: 150px; border-radius: 6px; display: none; margin: 0 auto;" />
                </div>

                <div style="display: flex; gap: 10px;">
                    <a href="riwayat_transaksi.php" style="flex:1; text-align:center; text-decoration:none; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02); color:#64748b; font-family:'Orbitron'; font-size:0.75rem; font-weight:bold; padding: 10px 0; border-radius:8px;">ABORT</a>
                    <button type="submit" style="flex:2; background: linear-gradient(135deg, #eab308, #ca8a04); border:none; color:#000; font-family:'Orbitron'; font-size:0.75rem; font-weight:900; padding: 10px 0; border-radius:8px; cursor:pointer; box-shadow:0 4px 15px rgba(234,179,8,0.15);">SUBMIT</button>
                </div>
            </form>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</div>

<script>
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