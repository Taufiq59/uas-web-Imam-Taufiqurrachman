<?php
// pelanggan/riwayat_transaksi.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman Pelanggan
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pelanggan') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/koneksi.php';

// Harmonisasi Session Key
$id_user = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (isset($_SESSION['id_user']) ? $_SESSION['id_user'] : null);

$message = '';
$status_msg = '';

// ==========================================
// PROSES AKSI: PESANAN SELESAI (OLEH PELANGGAN)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_selesai'])) {
    $id_order_selesai = intval($_POST['id_order']);
    try {
        // Pelanggan diizinkan menyelesaikan pesanan jika statusnya 'Dikirim' atau 'Diterima'
        $stmt_selesai = $pdo->prepare("UPDATE orders SET status_pesanan = 'Selesai' WHERE id_order = :id_order AND id_user = :id_user AND status_pesanan IN ('Dikirim', 'Diterima')");
        $stmt_selesai->execute([':id_order' => $id_order_selesai, ':id_user' => $id_user]);
        
        if ($stmt_selesai->rowCount() > 0) {
            $status_msg = 'success';
            $message = "SUCCESS: Konfirmasi berhasil! Status pesanan Anda kini SELESAI.";
        } else {
            $status_msg = 'error';
            $message = "ERROR: Gagal memperbarui status. Pastikan barang sudah dikirim oleh kurir admin.";
        }
    } catch (PDOException $e) {
        $status_msg = 'error';
        $message = "DATABASE_ERROR: " . $e->getMessage();
    }
}

// ==========================================
// PROSES AKSI: BATALKAN ORDERAN (OLEH PELANGGAN)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_batal'])) {
    $id_order_batal = intval($_POST['id_order']);
    try {
        // Pelanggan hanya boleh membatalkan jika belum upload bukti bayar dan statusnya masih awal
        $stmt_batal = $pdo->prepare("UPDATE orders SET status_pesanan = 'Dibatalkan' WHERE id_order = :id_order AND id_user = :id_user AND (bukti_transfer IS NULL OR bukti_transfer = '') AND status_pesanan IN ('Menunggu Harga Teknisi', 'Verifikasi Pembayaran')");
        $stmt_batal->execute([':id_order' => $id_order_batal, ':id_user' => $id_user]);
        
        if ($stmt_batal->rowCount() > 0) {
            $status_msg = 'success';
            $message = "SUCCESS: Pesanan berhasil dibatalkan.";
        } else {
            $status_msg = 'error';
            $message = "ERROR: Gagal membatalkan pesanan. Pesanan mungkin sudah diproses atau bukti pembayaran telah diunggah.";
        }
    } catch (PDOException $e) {
        $status_msg = 'error';
        $message = "DATABASE_ERROR: " . $e->getMessage();
    }
}

// ==========================================
// QUERY RETRIEVE DATA ORDERS & FILTER
// ==========================================
$conditions = ["orders.id_user = :id_user"];
$params = [':id_user' => $id_user];

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = "%" . trim($_GET['search']) . "%";
    $conditions[] = "(orders.id_order LIKE :search OR orders.nota_transaksi LIKE :search)";
    $params[':search'] = $search;
}

if (isset($_GET['filter_status']) && !empty(trim($_GET['filter_status']))) {
    $conditions[] = "orders.status_pesanan = :filter_status";
    $params[':filter_status'] = trim($_GET['filter_status']);
}

if (isset($_GET['tanggal_mulai']) && !empty(trim($_GET['tanggal_mulai']))) {
    $conditions[] = "DATE(orders.tanggal_transaksi) >= :tanggal_mulai";
    $params[':tanggal_mulai'] = trim($_GET['tanggal_mulai']);
}

if (isset($_GET['tanggal_selesai']) && !empty(trim($_GET['tanggal_selesai']))) {
    $conditions[] = "DATE(orders.tanggal_transaksi) <= :tanggal_selesai";
    $params[':tanggal_selesai'] = trim($_GET['tanggal_selesai']);
}

$where_sql = !empty($conditions) ? " WHERE " . implode(" AND ", $conditions) : "";

try {
    $query = $pdo->prepare("SELECT orders.* FROM orders " . $where_sql . " ORDER BY orders.tanggal_transaksi DESC, orders.id_order DESC");
    $query->execute($params);
    $list_pesanan = $query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $list_pesanan = [];
    $status_msg = 'error';
    $message = "DATABASE_ERROR: Gagal memuat manifes transaksi Anda.";
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; overflow: hidden;">
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
        
        <!-- HEADER PANEL -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-shrink: 0;">
            <div>
                <h1 style="color: #00f2fe; font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 15px rgba(0, 242, 254, 0.4);">
                    RIWAYAT TRANSAKSI PELANGGAN
                </h1>
                <p style="color: #64748b; font-size: 0.75rem; margin-top: 4px; font-family: 'Inter', sans-serif; margin-bottom: 0;">
                    Pelacakan siklus logistik, status perakitan PC oleh teknisi, verifikasi pembayaran, serta cetak salinan invoice resmi Anda.
                </p>
            </div>
        </div>

        <!-- FILTER & ENGINE PENCARIAN -->
        <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 12px; padding: 12px 20px; flex-shrink: 0;">
            <form action="" method="GET" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <div style="display: flex; flex-direction: column; gap: 4px; flex-grow: 1; min-width: 200px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">SEARCH TRANSACTION</label>
                    <div style="display: flex; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 8px 12px;">
                        <input type="text" name="search" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" placeholder="Cari ID Order atau Nota..." style="background: transparent; border: none; color: #fff; font-size: 0.8rem; width: 100%; outline: none; font-family: 'Inter', sans-serif;">
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 150px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">START DATE</label>
                    <input type="date" name="tanggal_mulai" value="<?= isset($_GET['tanggal_mulai']) ? htmlspecialchars($_GET['tanggal_mulai']) : ''; ?>" style="background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 7px 12px; color: #fff; font-size: 0.8rem; outline: none; font-family: 'Inter', sans-serif; width: 100%; box-sizing: border-box;">
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 150px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">END DATE</label>
                    <input type="date" name="tanggal_selesai" value="<?= isset($_GET['tanggal_selesai']) ? htmlspecialchars($_GET['tanggal_selesai']) : ''; ?>" style="background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 7px 12px; color: #fff; font-size: 0.8rem; outline: none; font-family: 'Inter', sans-serif; width: 100%; box-sizing: border-box;">
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 180px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">STATUS CYCLE</label>
                    <select name="filter_status" style="background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 8px 12px; color: #fff; font-size: 0.8rem; outline: none; font-family: 'Inter', sans-serif; cursor: pointer; width: 100%;">
                        <option value="">-- ALL STATUS --</option>
                        <option value="Menunggu Harga Teknisi" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Menunggu Harga Teknisi') ? 'selected' : ''; ?>>Menunggu Harga Teknisi</option>
                        <option value="Verifikasi Pembayaran" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Verifikasi Pembayaran') ? 'selected' : ''; ?>>Verifikasi Pembayaran</option>
                        <option value="Diproses" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Diproses') ? 'selected' : ''; ?>>Diproses</option>
                        <option value="Dikirim" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Dikirim') ? 'selected' : ''; ?>>Dikirim</option>
                        <option value="Diterima" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Diterima') ? 'selected' : ''; ?>>Diterima</option>
                        <option value="Selesai" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Selesai') ? 'selected' : ''; ?>>Selesai</option>
                        <option value="Dibatalkan" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Dibatalkan') ? 'selected' : ''; ?>>Dibatalkan</option>
                    </select>
                </div>

                <div style="display: flex; gap: 8px; align-self: flex-end; margin-bottom: 2px;">
                    <button type="submit" style="background: rgba(0, 242, 254, 0.1); border: 1px solid #00f2fe; color: #00f2fe; padding: 8px 20px; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: bold; cursor: pointer; transition: all 0.2s;">
                        RUN FILTER
                    </button>
                    <?php if(isset($_GET['search']) || isset($_GET['filter_status']) || isset($_GET['tanggal_mulai']) || isset($_GET['tanggal_selesai'])): ?>
                        <a href="riwayat_transaksi.php" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.1); color: #64748b; padding: 8px 14px; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: bold; text-decoration: none; text-align: center; line-height: 1.2;">
                            RESET
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- NOTIFIKASI KERNEL -->
        <?php if (!empty($message)): ?>
            <div style="padding: 10px 16px; border-radius: 8px; font-size: 0.75rem; font-family: 'Orbitron', sans-serif; font-weight: 700; flex-shrink: 0; <?= $status_msg === 'success' ? 'background: rgba(16, 185, 129, 0.08); border: 1px solid #10b981; color: #10b981;' : 'background: rgba(239, 68, 68, 0.08); border: 1px solid #ef4444; color: #ef4444;'; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- MAIN DATA TABLE FRAME -->
        <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.04); padding: 20px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; backdrop-filter: blur(10px);">
            <div style="flex-grow: 1; overflow-y: auto;" class="custom-scrollbar">
                <table style="width: 100%; border-collapse: collapse; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; letter-spacing: 0.5px;">
                            <th style="padding: 12px 10px; width: 80px;">ORDER ID</th>
                            <th style="padding: 12px 10px; width: 160px;">NOTA TRANSAKSI</th>
                            <th style="padding: 12px 10px;">TANGGAL & WAKTU</th>
                            <th style="padding: 12px 10px; width: 160px;">BIAYA JASA TEKNISI</th>
                            <th style="padding: 12px 10px; width: 140px;">TOTAL BELANJA</th>
                            <th style="padding: 12px 10px; width: 150px; text-align: center;">STATUS SYSTEM</th>
                            <th style="padding: 12px 10px; width: 220px; text-align: center;">AKSI INTERAKTIF</th>
                        </tr>
                    </thead>
                    <tbody style="color: #e2e8f0;">
                        <?php if (empty($list_pesanan)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 30px; color: #64748b; font-family: 'Orbitron', sans-serif; font-size: 0.75rem;">EMPTY MANIFEST: Anda belum memiliki riwayat transaksi.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($list_pesanan as $row): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);" class="table-row-hover">
                                    <!-- ID Order -->
                                    <td style="padding: 12px 10px; font-weight: 700; color: #64748b; font-family: 'Orbitron', sans-serif;">#<?= $row['id_order']; ?></td>
                                    
                                    <!-- Nota Transaksi -->
                                    <td style="padding: 12px 10px; font-weight: bold; color: #38bdf8; font-family: 'Orbitron', sans-serif;">
                                        <?= htmlspecialchars($row['nota_transaksi']); ?>
                                    </td>
                                    
                                    <!-- Tanggal Transaksi -->
                                    <td style="padding: 12px 10px; font-size: 0.8rem; color: #94a3b8; font-family: 'Inter', sans-serif;">
                                        <div style="font-weight: 600; color: #e2e8f0;"><?= date('d/m/Y', strtotime($row['tanggal_transaksi'])); ?></div>
                                        <div style="font-size: 0.7rem; color: #64748b; margin-top: 2px;">Jam <?= date('H:i', strtotime($row['tanggal_transaksi'])); ?> WIB</div>
                                    </td>

                                    <!-- Biaya Jasa Teknisi -->
                                    <td style="padding: 12px 10px; color: #9d4edd; font-weight: bold; font-family: 'Orbitron', sans-serif; font-size: 0.8rem;">
                                        <?= $row['biaya_teknisi'] > 0 ? 'Rp '.number_format($row['biaya_teknisi'], 0, ',', '.') : ($row['pakai_teknisi'] ? 'Menunggu Konfirmasi' : 'Rp 0'); ?>
                                    </td>
                                    
                                    <!-- Total Belanja -->
                                    <td style="padding: 12px 10px; font-weight: 700; color: #ffffff; font-family: 'Orbitron', sans-serif;">
                                        Rp <?= number_format($row['total_bayar'], 0, ',', '.'); ?>
                                    </td>
                                    
                                    <!-- Status System -->
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <?php
                                            $st = $row['status_pesanan'];
                                            $badge_style = 'background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1);';
                                            if ($st === 'Menunggu Harga Teknisi') $badge_style = 'background: rgba(157, 78, 221, 0.06); color: #9d4edd; border: 1px solid rgba(157, 78, 221, 0.2);';
                                            elseif ($st === 'Verifikasi Pembayaran') $badge_style = 'background: rgba(234, 179, 8, 0.06); color: #eab308; border: 1px solid rgba(234, 179, 8, 0.2);';
                                            elseif ($st === 'Diproses') $badge_style = 'background: rgba(147, 51, 234, 0.06); color: #a855f7; border: 1px solid rgba(147, 51, 234, 0.2);';
                                            elseif ($st === 'Dikirim') $badge_style = 'background: rgba(56, 189, 248, 0.06); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2);';
                                            elseif ($st === 'Diterima') $badge_style = 'background: rgba(236, 72, 153, 0.06); color: #ec4899; border: 1px solid rgba(236, 72, 153, 0.2);';
                                            elseif ($st === 'Selesai') $badge_style = 'background: rgba(16, 185, 129, 0.06); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2);';
                                            elseif ($st === 'Dibatalkan') $badge_style = 'background: rgba(239, 68, 68, 0.06); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2);';
                                        ?>
                                        <span style="display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 800; font-family: 'Orbitron', sans-serif; min-width: 120px; text-align: center; <?= $badge_style; ?>">
                                            <?= strtoupper($st); ?>
                                        </span>
                                    </td>
                                    
                                    <!-- Kolom Aksi -->
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <div style="display: flex; gap: 6px; justify-content: center; align-items: center; flex-wrap: wrap;">
                                            <!-- Tombol Detail -->
                                            <a href="detail_transaksi.php?nota=<?= urlencode($row['nota_transaksi']); ?>" class="btn-action-detail" title="Lihat Rincian Item" style="text-decoration:none;">
                                                👁️
                                            </a>
                                            
                                            <!-- Validasi Alur Transaksi Rakit PC & Upload Bukti -->
                                            <?php if ($row['status_pesanan'] === 'Menunggu Harga Teknisi'): ?>
                                                <span style="font-size: 0.7rem; color: #9d4edd; border: 1px dashed #9d4edd; padding: 4px 8px; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-weight: bold; white-space: nowrap;">
                                                    ⌛ MENUNGGU HARGA
                                                </span>
                                            <?php elseif ($row['status_pesanan'] === 'Verifikasi Pembayaran'): ?>
                                                <?php if (empty($row['bukti_transfer'])): ?>
                                                    <!-- Tombol aktif jika belum ada bukti -->
                                                    <a href="upload_bukti.php?nota=<?= urlencode($row['nota_transaksi']); ?>" class="btn-action-upload" title="Upload Bukti Pembayaran" style="text-decoration:none; background:rgba(234,179,8,0.1); border:1px solid #eab308; padding:5px 8px; border-radius:6px; color:#eab308; font-size:0.75rem; font-weight: bold;">
                                                        📁 Upload
                                                    </a>
                                                <?php else: ?>
                                                    <!-- Menggantikan tombol jika sudah pernah mengupload -->
                                                    <span style="font-size: 0.7rem; color: #10b981; border: 1px dashed #10b981; padding: 4px 8px; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-weight: bold; white-space: nowrap;">
                                                        ✔️ TERSUBMIT
                                                    </span>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <!-- Tombol Batal Orderan (Hanya muncul jika BELUM upload bukti transfer & status belum diproses jauh) -->
                                            <?php if (empty($row['bukti_transfer']) && in_array($row['status_pesanan'], ['Menunggu Harga Teknisi', 'Verifikasi Pembayaran'])): ?>
                                                <form action="" method="POST" style="margin:0;" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?');">
                                                    <input type="hidden" name="id_order" value="<?= $row['id_order']; ?>">
                                                    <button type="submit" name="aksi_batal" style="background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #ef4444; font-weight: bold; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; padding: 6px 10px; border-radius: 6px; cursor: pointer; transition: all 0.2s;">
                                                        ❌ BATAL
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <!-- Tombol Aksi Konfirmasi Pesanan Selesai -->
                                            <?php if (in_array($row['status_pesanan'], ['Dikirim', 'Diterima'])): ?>
                                                <form action="" method="POST" style="margin:0;" onsubmit="return confirm('Apakah Anda yakin barang telah sampai dengan aman dan ingin menyelesaikan pesanan ini?');">
                                                    <input type="hidden" name="id_order" value="<?= $row['id_order']; ?>">
                                                    <button type="submit" name="aksi_selesai" style="background:#10b981; border:none; color:#000; font-weight:bold; font-family:'Orbitron', sans-serif; font-size:0.65rem; padding:6px 10px; border-radius:6px; cursor:pointer;">
                                                        SELESAI
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</div>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 5px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.01); }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(0, 242, 254, 0.1); border-radius: 10px; }
    .table-row-hover:hover { background: rgba(255, 255, 255, 0.01); }
    .btn-action-detail {
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.08);
        padding: 5px 8px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s;
        font-size: 0.85rem;
    }
    .btn-action-detail:hover { background: rgba(0, 242, 254, 0.1); border-color: #00f2fe; }
</style>