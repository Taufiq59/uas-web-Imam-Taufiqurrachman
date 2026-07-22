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

// =========================================================================
// OTOMATISASI: UBAH STATUS MENJADI 'SELESAI' JIKA DITERIMA > 2 HARI
// =========================================================================
try {
    $stmt_auto_complete = $pdo->prepare("
        UPDATE orders 
        SET status_pesanan = 'Selesai' 
        WHERE id_user = :id_user 
          AND status_pesanan = 'Diterima' 
          AND tanggal_diterima IS NOT NULL 
          AND tanggal_diterima <= NOW() - INTERVAL 2 DAY
    ");
    $stmt_auto_complete->execute([':id_user' => $id_user]);
} catch (PDOException $e) {
    // Silent fail untuk pemeriksaan otomatis
}

// ==========================================
// PROSES AKSI: PESANAN SELESAI
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_selesai'])) {
    $id_order_selesai = intval($_POST['id_order']);
    try {
        $stmt_selesai = $pdo->prepare("UPDATE orders SET status_pesanan = 'Selesai' WHERE id_order = :id_order AND id_user = :id_user AND status_pesanan IN ('Dikirim', 'Diterima')");
        $stmt_selesai->execute([':id_order' => $id_order_selesai, ':id_user' => $id_user]);
        
        if ($stmt_selesai->rowCount() > 0) {
            $status_msg = 'success';
            $message = "SUCCESS: Konfirmasi berhasil! Status pesanan Anda kini SELESAI.";
        } else {
            $status_msg = 'error';
            $message = "ERROR: Gagal memperbarui status. Pastikan status transaksi memenuhi syarat.";
        }
    } catch (PDOException $e) {
        $status_msg = 'error';
        $message = "DATABASE_ERROR: " . $e->getMessage();
    }
}

// ==========================================
// PROSES AKSI: AJUKAN KOMPLAIN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_komplain'])) {
    $id_order_komplain = intval($_POST['id_order']);
    $komplain = trim($_POST['komplain_pelanggan']);

    if (!empty($komplain)) {
        try {
            $stmt_komplain = $pdo->prepare("UPDATE orders SET komplain_pelanggan = :komplain WHERE id_order = :id_order AND id_user = :id_user AND status_pesanan = 'Diterima'");
            $stmt_komplain->execute([
                ':komplain' => $komplain,
                ':id_order' => $id_order_komplain,
                ':id_user'   => $id_user
            ]);

            if ($stmt_komplain->rowCount() > 0) {
                $status_msg = 'success';
                $message = "SUCCESS: Komplain Anda berhasil dikirim ke Admin.";
            } else {
                $status_msg = 'error';
                $message = "ERROR: Komplain gagal dikirim. Pastikan status pesanan adalah 'Diterima'.";
            }
        } catch (PDOException $e) {
            $status_msg = 'error';
            $message = "DATABASE_ERROR: " . $e->getMessage();
        }
    } else {
        $status_msg = 'error';
        $message = "ERROR: Silakan isi pesan komplain terlebih dahulu.";
    }
}

// ==========================================
// PROSES AKSI: BATALKAN ORDERAN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_batal'])) {
    $id_order_batal = intval($_POST['id_order']);
    try {
        $stmt_batal = $pdo->prepare("UPDATE orders SET status_pesanan = 'Dibatalkan' WHERE id_order = :id_order AND id_user = :id_user AND (bukti_transfer IS NULL OR bukti_transfer = '') AND status_pesanan IN ('Menunggu Harga Teknisi', 'Verifikasi Pembayaran')");
        $stmt_batal->execute([':id_order' => $id_order_batal, ':id_user' => $id_user]);
        
        if ($stmt_batal->rowCount() > 0) {
            $status_msg = 'success';
            $message = "SUCCESS: Pesanan berhasil dibatalkan.";
        } else {
            $status_msg = 'error';
            $message = "ERROR: Gagal membatalkan pesanan.";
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

<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: var(--bg-body); color: var(--text-main); overflow: hidden;">
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
        
        <!-- HEADER PANEL -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-shrink: 0;">
            <div>
                <h1 style="color: var(--cyan-accent); font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1px;">
                    RIWAYAT TRANSAKSI
                </h1>
                <p style="color: var(--text-muted); font-size: 0.75rem; margin-top: 4px; font-family: 'Inter', sans-serif; margin-bottom: 0;">
                    Pelacakan siklus logistik, status perakitan PC oleh teknisi, verifikasi pembayaran, serta cetak salinan invoice resmi Anda.
                </p>
            </div>
        </div>

        <!-- FILTER & ENGINE PENCARIAN -->
        <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; padding: 12px 20px; flex-shrink: 0;">
            <form action="" method="GET" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <div style="display: flex; flex-direction: column; gap: 4px; flex-grow: 1; min-width: 200px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--text-muted); font-weight: bold; letter-spacing: 0.5px;">SEARCH TRANSACTION</label>
                    <div style="display: flex; background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 8px; padding: 8px 12px;">
                        <input type="text" name="search" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" placeholder="Cari ID Order atau Nota..." style="background: transparent; border: none; color: var(--text-main); font-size: 0.8rem; width: 100%; outline: none; font-family: 'Inter', sans-serif;">
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 150px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--text-muted); font-weight: bold; letter-spacing: 0.5px;">START DATE</label>
                    <input type="date" name="tanggal_mulai" value="<?= isset($_GET['tanggal_mulai']) ? htmlspecialchars($_GET['tanggal_mulai']) : ''; ?>" style="background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 8px; padding: 7px 12px; color: var(--text-main); font-size: 0.8rem; outline: none; font-family: 'Inter', sans-serif; width: 100%; box-sizing: border-box;">
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 150px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--text-muted); font-weight: bold; letter-spacing: 0.5px;">END DATE</label>
                    <input type="date" name="tanggal_selesai" value="<?= isset($_GET['tanggal_selesai']) ? htmlspecialchars($_GET['tanggal_selesai']) : ''; ?>" style="background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 8px; padding: 7px 12px; color: var(--text-main); font-size: 0.8rem; outline: none; font-family: 'Inter', sans-serif; width: 100%; box-sizing: border-box;">
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 180px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--text-muted); font-weight: bold; letter-spacing: 0.5px;">STATUS CYCLE</label>
                    <select name="filter_status" style="background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 8px; padding: 8px 12px; color: var(--text-main); font-size: 0.8rem; outline: none; font-family: 'Inter', sans-serif; cursor: pointer; width: 100%;">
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
                    <button type="submit" style="background: var(--bg-hover); border: 1px solid var(--cyan-accent); color: var(--cyan-accent); padding: 8px 20px; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: bold; cursor: pointer; transition: all 0.2s;">
                        RUN FILTER
                    </button>
                    <?php if(isset($_GET['search']) || isset($_GET['filter_status']) || isset($_GET['tanggal_mulai']) || isset($_GET['tanggal_selesai'])): ?>
                        <a href="riwayat_transaksi.php" style="background: var(--bg-hover); border: 1px solid var(--border-color); color: var(--text-muted); padding: 8px 14px; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: bold; text-decoration: none; text-align: center; line-height: 1.2;">
                            RESET
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- NOTIFIKASI KERNEL -->
        <?php if (!empty($message)): ?>
            <div style="padding: 10px 16px; border-radius: 8px; font-size: 0.75rem; font-family: 'Orbitron', sans-serif; font-weight: 700; flex-shrink: 0; <?= $status_msg === 'success' ? 'background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; color: #10b981;' : 'background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #ef4444;'; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- MAIN DATA TABLE FRAME -->
        <div style="background: var(--bg-card); border-radius: 16px; border: 1px solid var(--border-color); padding: 20px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; backdrop-filter: blur(10px);">
            <div style="flex-grow: 1; overflow-y: auto;" class="custom-scrollbar">
                <table style="width: 100%; border-collapse: collapse; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color); font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: var(--text-muted); letter-spacing: 0.5px;">
                            <th style="padding: 12px 10px; width: 80px;">ORDER_ID</th>
                            <th style="padding: 12px 10px; width: 160px;">NOTA TRANSAKSI</th>
                            <th style="padding: 12px 10px;">TANGGAL & WAKTU</th>
                            <th style="padding: 12px 10px; width: 160px;">BIAYA JASA TEKNISI</th>
                            <th style="padding: 12px 10px; width: 140px;">TOTAL BELANJA</th>
                            <th style="padding: 12px 10px; width: 150px; text-align: center;">STATUS SYSTEM</th>
                            <th style="padding: 12px 10px; width: 280px; text-align: center;">AKSI INTERAKTIF</th>
                        </tr>
                    </thead>
                    <tbody style="color: var(--text-main);">
                        <?php if (empty($list_pesanan)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 30px; color: var(--text-muted); font-family: 'Orbitron', sans-serif; font-size: 0.75rem;">EMPTY_MANIFEST: Anda belum memiliki riwayat transaksi.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($list_pesanan as $row): ?>
                                <tr style="border-bottom: 1px solid var(--border-color);" class="table-row-hover">
                                    <!-- ID Order -->
                                    <td style="padding: 12px 10px; font-weight: 700; color: var(--text-muted); font-family: 'Orbitron', sans-serif;">#<?= $row['id_order']; ?></td>
                                    
                                    <!-- Nota Transaksi -->
                                    <td style="padding: 12px 10px; font-weight: bold; color: var(--cyan-accent); font-family: 'Orbitron', sans-serif;">
                                        <?= htmlspecialchars($row['nota_transaksi']); ?>
                                    </td>
                                    
                                    <!-- Tanggal Transaksi -->
                                    <td style="padding: 12px 10px; font-size: 0.8rem; color: var(--text-sub); font-family: 'Inter', sans-serif;">
                                        <div style="font-weight: 600; color: var(--text-main);"><?= date('d/m/Y', strtotime($row['tanggal_transaksi'])); ?></div>
                                        <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 2px;">Jam <?= date('H:i', strtotime($row['tanggal_transaksi'])); ?> WIB</div>
                                    </td>

                                    <!-- Biaya Jasa Teknisi -->
                                    <td style="padding: 12px 10px; color: var(--purple-accent); font-weight: bold; font-family: 'Orbitron', sans-serif; font-size: 0.8rem;">
                                        <?= $row['biaya_teknisi'] > 0 ? 'Rp '.number_format($row['biaya_teknisi'], 0, ',', '.') : ($row['pakai_teknisi'] ? 'Menunggu Konfirmasi' : 'Rp 0'); ?>
                                    </td>
                                    
                                    <!-- Total Belanja -->
                                    <td style="padding: 12px 10px; font-weight: 700; color: var(--text-main); font-family: 'Orbitron', sans-serif;">
                                        Rp <?= number_format($row['total_bayar'], 0, ',', '.'); ?>
                                    </td>
                                    
                                    <!-- Status System -->
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <?php
                                            $st = $row['status_pesanan'];
                                            $badge_style = 'background: var(--bg-hover); color: var(--text-main); border: 1px solid var(--border-color);';
                                            if ($st === 'Menunggu Harga Teknisi') $badge_style = 'background: rgba(157, 78, 221, 0.12); color: var(--purple-accent); border: 1px solid var(--purple-accent);';
                                            elseif ($st === 'Verifikasi Pembayaran') $badge_style = 'background: rgba(234, 179, 8, 0.12); color: #d97706; border: 1px solid #d97706;';
                                            elseif ($st === 'Diproses') $badge_style = 'background: rgba(147, 51, 234, 0.12); color: #9333ea; border: 1px solid #9333ea;';
                                            elseif ($st === 'Dikirim') $badge_style = 'background: rgba(56, 189, 248, 0.12); color: var(--cyan-accent); border: 1px solid var(--cyan-accent);';
                                            elseif ($st === 'Diterima') $badge_style = 'background: rgba(236, 72, 153, 0.12); color: #db2777; border: 1px solid #db2777;';
                                            elseif ($st === 'Selesai') $badge_style = 'background: rgba(16, 185, 129, 0.12); color: #059669; border: 1px solid #059669;';
                                            elseif ($st === 'Dibatalkan') $badge_style = 'background: rgba(239, 68, 68, 0.12); color: #dc2626; border: 1px solid #dc2626;';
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
                                                <span style="font-size: 0.7rem; color: var(--purple-accent); border: 1px dashed var(--purple-accent); padding: 4px 8px; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-weight: bold; white-space: nowrap;">
                                                    ⌛ MENUNGGU HARGA
                                                </span>
                                            <?php elseif ($row['status_pesanan'] === 'Verifikasi Pembayaran'): ?>
                                                <?php if (empty($row['bukti_transfer'])): ?>
                                                    <a href="upload_bukti.php?nota=<?= urlencode($row['nota_transaksi']); ?>" class="btn-action-upload" title="Upload Bukti Pembayaran" style="text-decoration:none; background:rgba(234,179,8,0.12); border:1px solid #d97706; padding:5px 8px; border-radius:6px; color:#d97706; font-size:0.75rem; font-weight: bold;">
                                                        📁 Upload
                                                    </a>
                                                <?php else: ?>
                                                    <span style="font-size: 0.7rem; color: #059669; border: 1px dashed #059669; padding: 4px 8px; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-weight: bold; white-space: nowrap;">
                                                        ✔️ TERSUBMIT
                                                    </span>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <!-- Tombol Batal Orderan -->
                                            <?php if (empty($row['bukti_transfer']) && in_array($row['status_pesanan'], ['Menunggu Harga Teknisi', 'Verifikasi Pembayaran'])): ?>
                                                <form action="" method="POST" style="margin:0;" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?');">
                                                    <input type="hidden" name="id_order" value="<?= $row['id_order']; ?>">
                                                    <button type="submit" name="aksi_batal" style="background: rgba(239, 68, 68, 0.12); border: 1px solid #dc2626; color: #dc2626; font-weight: bold; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; padding: 6px 10px; border-radius: 6px; cursor: pointer; transition: all 0.2s;">
                                                        ❌ BATAL
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <!-- Tombol Lihat Resi/Bukti Pengiriman (HANYA MUNCUL SAAT STATUS 'DIKIRIM') -->
                                            <?php if ($row['status_pesanan'] === 'Dikirim'): ?>
                                                <button type="button" onclick="openResiModal('<?= htmlspecialchars($row['bukti_kirim']); ?>')" style="background: var(--bg-hover); border: 1px solid var(--cyan-accent); color: var(--cyan-accent); font-weight: bold; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; padding: 6px 10px; border-radius: 6px; cursor: pointer;">
                                                    📦 RESI
                                                </button>
                                            <?php endif; ?>

                                            <!-- Tombol Selesai & Komplain (MUNCUL MASA DAPAT DIKLIK HANYA SAAT STATUS 'DITERIMA') -->
                                            <?php if ($row['status_pesanan'] === 'Diterima'): ?>
                                                <form action="" method="POST" style="margin:0;" onsubmit="return confirm('Apakah Anda yakin barang telah sampai dengan aman dan ingin menyelesaikan pesanan ini?');">
                                                    <input type="hidden" name="id_order" value="<?= $row['id_order']; ?>">
                                                    <button type="submit" name="aksi_selesai" style="background:#10b981; border:none; color:#ffffff; font-weight:bold; font-family:'Orbitron', sans-serif; font-size:0.65rem; padding:6px 10px; border-radius:6px; cursor:pointer;">
                                                        SELESAI
                                                    </button>
                                                </form>

                                                <button type="button" onclick="openKomplainModal(<?= $row['id_order']; ?>)" style="background: rgba(239, 68, 68, 0.12); border: 1px solid #dc2626; color: #dc2626; font-weight: bold; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; padding: 6px 10px; border-radius: 6px; cursor: pointer;">
                                                    ⚠️ KOMPLAIN
                                                </button>
                                            <?php endif; ?>

                                            <!-- Menampilkan Jawaban / Status Komplain jika ada -->
                                            <?php if (!empty($row['komplain_pelanggan'])): ?>
                                                <button type="button" onclick="openJawabanModal('<?= htmlspecialchars(addslashes($row['komplain_pelanggan'])); ?>', '<?= htmlspecialchars(addslashes($row['jawaban_admin'] ?? '')); ?>')" style="background: rgba(168, 85, 247, 0.12); border: 1px solid #9333ea; color: #9333ea; font-weight: bold; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; padding: 6px 10px; border-radius: 6px; cursor: pointer;">
                                                    💬 INFO KOMPLAIN
                                                </button>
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

<!-- ========================================== -->
<!-- MODAL BUKTI PENGIRIMAN / RESI              -->
<!-- ========================================== -->
<div id="modalResi" style="display: none; position: fixed; z-index: 999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border: 1px solid var(--cyan-accent); border-radius: 12px; padding: 20px; width: 90%; max-width: 450px; text-align: center; position: relative; color: var(--text-main);">
        <h3 style="color: var(--cyan-accent); font-family: 'Orbitron', sans-serif; font-size: 1rem; margin-top: 0;">BUKTI_PENGIRIMAN</h3>
        <div id="resiImageContainer" style="margin: 15px 0;">
            <img id="imgResi" src="" alt="Bukti Resi Pengiriman" style="max-width: 100%; max-height: 300px; border-radius: 8px; border: 1px solid var(--border-color);">
        </div>
        <button type="button" onclick="closeResiModal()" style="background: var(--bg-hover); border: 1px solid var(--border-color); color: var(--text-main); padding: 8px 20px; border-radius: 6px; font-family: 'Orbitron', sans-serif; cursor: pointer;">TUTUP</button>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL FORM KOMPLAIN                        -->
<!-- ========================================== -->
<div id="modalKomplain" style="display: none; position: fixed; z-index: 999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border: 1px solid #ef4444; border-radius: 12px; padding: 20px; width: 90%; max-width: 450px; text-align: left; color: var(--text-main);">
        <h3 style="color: #ef4444; font-family: 'Orbitron', sans-serif; font-size: 1rem; margin-top: 0;">AJUKAN_KOMPLAIN</h3>
        <form action="" method="POST">
            <input type="hidden" name="id_order" id="komplain_id_order">
            <div style="margin-bottom: 15px;">
                <label style="color: var(--text-muted); font-size: 0.75rem; font-family: 'Inter', sans-serif;">Jelaskan kendala/masalah produk Anda:</label>
                <textarea name="komplain_pelanggan" required style="width: 100%; height: 100px; background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-main); padding: 10px; margin-top: 6px; box-sizing: border-box; outline: none; font-family: 'Inter', sans-serif; font-size: 0.8rem;"></textarea>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="closeKomplainModal()" style="background: var(--bg-hover); border: 1px solid var(--border-color); color: var(--text-main); padding: 8px 16px; border-radius: 6px; font-family: 'Orbitron', sans-serif; cursor: pointer;">BATAL</button>
                <button type="submit" name="aksi_komplain" style="background: #ef4444; border: none; color: #fff; padding: 8px 16px; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-weight: bold; cursor: pointer;">KIRIM KOMPLAIN</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL DETAIL JAWABAN KOMPLAIN              -->
<!-- ========================================== -->
<div id="modalJawaban" style="display: none; position: fixed; z-index: 999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border: 1px solid var(--purple-accent); border-radius: 12px; padding: 20px; width: 90%; max-width: 500px; text-align: left; color: var(--text-main);">
        <h3 style="color: var(--purple-accent); font-family: 'Orbitron', sans-serif; font-size: 1rem; margin-top: 0;">STATUS_KOMPLAIN</h3>
        
        <div style="margin-bottom: 12px; background: var(--bg-body); padding: 10px; border-radius: 8px; border: 1px solid var(--border-color);">
            <div style="color: #ef4444; font-size: 0.7rem; font-family: 'Orbitron', sans-serif; font-weight: bold;">KOMPLAIN PELANGGAN:</div>
            <div id="textKomplain" style="color: var(--text-main); font-size: 0.8rem; margin-top: 4px; font-family: 'Inter', sans-serif;"></div>
        </div>

        <div style="margin-bottom: 15px; background: rgba(16, 185, 129, 0.08); padding: 10px; border-radius: 8px; border: 1px solid rgba(16, 185, 129, 0.2);">
            <div style="color: #10b981; font-size: 0.7rem; font-family: 'Orbitron', sans-serif; font-weight: bold;">JAWABAN ADMIN:</div>
            <div id="textJawaban" style="color: var(--text-main); font-size: 0.8rem; margin-top: 4px; font-family: 'Inter', sans-serif;"></div>
        </div>

        <div style="text-align: right;">
            <button type="button" onclick="closeJawabanModal()" style="background: var(--bg-hover); border: 1px solid var(--border-color); color: var(--text-main); padding: 8px 16px; border-radius: 6px; font-family: 'Orbitron', sans-serif; cursor: pointer;">TUTUP</button>
        </div>
    </div>
</div>

<script>
// Handler Modal Resi Pengiriman
function openResiModal(filename) {
    const imgElement = document.getElementById('imgResi');
    const container = document.getElementById('resiImageContainer');
    
    if (filename && filename.trim() !== '') {
        imgElement.src = '../assets/images/bukti_kirim/' + filename;
        container.innerHTML = '<img id="imgResi" src="../assets/images/bukti_kirim/' + filename + '" alt="Bukti Resi" style="max-width: 100%; max-height: 300px; border-radius: 8px; border: 1px solid var(--border-color);">';
    } else {
        container.innerHTML = '<p style="color: var(--text-muted); font-size: 0.8rem; font-family: Orbitron;">TIDAK_ADA_GAMBAR_RESI</p>';
    }
    document.getElementById('modalResi').style.display = 'flex';
}
function closeResiModal() {
    document.getElementById('modalResi').style.display = 'none';
}

// Handler Modal Komplain
function openKomplainModal(idOrder) {
    document.getElementById('komplain_id_order').value = idOrder;
    document.getElementById('modalKomplain').style.display = 'flex';
}
function closeKomplainModal() {
    document.getElementById('modalKomplain').style.display = 'none';
}

// Handler Modal Jawaban Admin
function openJawabanModal(komplainText, jawabanText) {
    document.getElementById('textKomplain').innerText = komplainText;
    if (jawabanText && jawabanText.trim() !== '') {
        document.getElementById('textJawaban').innerText = jawabanText;
    } else {
        document.getElementById('textJawaban').innerHTML = '<i style="color:var(--text-muted);">Belum ada jawaban dari Admin. Silakan tunggu tanggapan.</i>';
    }
    document.getElementById('modalJawaban').style.display = 'flex';
}
function closeJawabanModal() {
    document.getElementById('modalJawaban').style.display = 'none';
}
</script>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 5px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: var(--bg-body); }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: var(--border-color); border-radius: 10px; }
    .table-row-hover:hover { background: var(--bg-hover); }
    .btn-action-detail {
        background: var(--bg-hover);
        border: 1px solid var(--border-color);
        padding: 5px 8px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s;
        font-size: 0.85rem;
    }
    .btn-action-detail:hover { background: var(--bg-hover); border-color: var(--cyan-accent); }
</style>