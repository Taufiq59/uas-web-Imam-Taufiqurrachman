<?php
// admin/manajemen_pesanan.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/koneksi.php';

$message = '';
$status_msg = '';

// ==========================================================================
// 0. AUTO-UPDATE SYSTEM ENGINE (Otomatis Diterima -> Selesai dalam 2 hari)
// ==========================================================================
try {
    // Cari order yang statusnya 'Diterima', tidak ada komplain, dan sudah > 2 hari (48 jam)
    $stmt_auto = $pdo->prepare("UPDATE orders 
                                SET status_pesanan = 'Selesai' 
                                WHERE status_pesanan = 'Diterima' 
                                AND (komplain_pelanggan IS NULL OR komplain_pelanggan = '') 
                                AND tanggal_diterima <= NOW() - INTERVAL 2 DAY 
                                AND tipe_penjualan = 'Online'");
    $stmt_auto->execute();
} catch (PDOException $e) {
    // Gagal background auto-update silently
}

// ==========================================
// 1. ENGINE UPDATE STATUS ORDER (POST)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $id_order    = intval($_POST['id_order']);
    $status_baru = trim($_POST['status_baru']);
    
    $allowed_status = ['Menunggu Harga Teknisi', 'Verifikasi Pembayaran', 'Diproses', 'Merakit (Teknisi)', 'Dikirim', 'Diterima', 'Selesai', 'Dibatalkan'];
    
    if (in_array($status_baru, $allowed_status)) {
        try {
            // PROTEKSI GANDA: Cek status saat ini di database
            $stmt_check = $pdo->prepare("SELECT status_pesanan FROM orders WHERE id_order = :id");
            $stmt_check->execute([':id' => $id_order]);
            $current_order = $stmt_check->fetch(PDO::FETCH_ASSOC);

            if ($current_order && $current_order['status_pesanan'] === 'Dibatalkan') {
                $status_msg = 'error';
                $message = "VALIDATION_FAILED: Nota #$id_order telah DIBATALKAN dan tidak dapat diubah lagi.";
            } else {
                $bukti_kirim_file = null;
                $upload_ok = true;

                // LOGIKA ENHANCEMENT: Jika mengubah ke status 'Dikirim', wajib validasi/unggah bukti kirim
                if ($status_baru === 'Dikirim' && isset($_FILES['bukti_kirim']) && $_FILES['bukti_kirim']['error'] === UPLOAD_ERR_OK) {
                    $target_dir = "../assets/images/bukti_kirim/";
                    if (!is_dir($target_dir)) {
                        mkdir($target_dir, 0755, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['bukti_kirim']['name'], PATHINFO_EXTENSION);
                    $new_filename = "RES_KIRIM_" . $id_order . "_" . time() . "." . $file_extension;
                    $target_file = $target_dir . $new_filename;

                    if (move_uploaded_file($_FILES['bukti_kirim']['tmp_name'], $target_file)) {
                        $bukti_kirim_file = $new_filename;
                    } else {
                        $upload_ok = false;
                        $status_msg = 'error';
                        $message = "UPLOAD_FAILED: Gagal menyimpan file bukti pengiriman ke direktori.";
                    }
                }

                if ($upload_ok) {
                    if ($status_baru === 'Dikirim' && $bukti_kirim_file !== null) {
                        $stmt = $pdo->prepare("UPDATE orders SET status_pesanan = :status, bukti_kirim = :bukti WHERE id_order = :id AND tipe_penjualan = 'Online'");
                        $stmt->execute([':status' => $status_baru, ':bukti' => $bukti_kirim_file, ':id' => $id_order]);
                    } elseif ($status_baru === 'Diterima') {
                        $stmt = $pdo->prepare("UPDATE orders SET status_pesanan = :status, tanggal_diterima = NOW() WHERE id_order = :id AND tipe_penjualan = 'Online'");
                        $stmt->execute([':status' => $status_baru, ':id' => $id_order]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE orders SET status_pesanan = :status WHERE id_order = :id AND tipe_penjualan = 'Online'");
                        $stmt->execute([':status' => $status_baru, ':id' => $id_order]);
                    }
                    
                    $status_msg = 'success';
                    $message = "SYSTEM_UPDATE: Status Nota #$id_order berhasil dialihkan ke [$status_baru].";
                }
            }
        } catch (PDOException $e) {
            $status_msg = 'error';
            $message = "DATABASE_ERROR: Gagal memperbarui status jaringan manifes. " . $e->getMessage();
        }
    } else {
        $status_msg = 'error';
        $message = "VALIDATION_FAILED: Parameter status tidak dikenali oleh sistem.";
    }
}

// ==========================================
// 2. QUERY RETRIEVE DATA ORDERS & FILTER
// ==========================================
$conditions = ["orders.tipe_penjualan = 'Online'"];
$params = [];

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = "%" . trim($_GET['search']) . "%";
    $conditions[] = "(orders.id_order LIKE :search OR orders.nota_transaksi LIKE :search OR users.nama_lengkap LIKE :search)";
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
    $query = $pdo->prepare("SELECT orders.*, users.nama_lengkap 
                            FROM orders 
                            INNER JOIN users ON orders.id_user = users.id_user" 
                            . $where_sql . 
                            " ORDER BY orders.tanggal_transaksi DESC, orders.id_order DESC");
    $query->execute($params);
    $list_pesanan = $query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $list_pesanan = [];
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- DYNAMIC THEMING SETUP (CYBERCORE DARK MODE COMPATIBLE) -->
<style>
    /* Default Mode: Dark Mode CYBERCORE */
    :root {
        --bg-main: #06080c;
        --bg-card: #0b0f19;
        --bg-input: #06080c;
        --border-color: rgba(255, 255, 255, 0.08);
        --text-main: #f8fafc;
        --text-muted: #94a3b8;
        --text-title: #00f2fe;
        --table-header-bg: rgba(255, 255, 255, 0.02);
        --row-hover: rgba(0, 242, 254, 0.03);
        --modal-bg: #0b0f19;
        --scrollbar-thumb: rgba(0, 242, 254, 0.2);
    }

    /* Light Mode Overrides saat body memiliki class .light-mode */
    body.light-mode {
        --bg-main: #f0f4f8;
        --bg-card: #ffffff;
        --bg-input: #ffffff;
        --border-color: #cbd5e1;
        --text-main: #0f172a;
        --text-muted: #475569;
        --text-title: #0284c7;
        --table-header-bg: #f1f5f9;
        --row-hover: rgba(2, 132, 199, 0.04);
        --modal-bg: #ffffff;
        --scrollbar-thumb: rgba(2, 132, 199, 0.2);
    }

    .page-container {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        height: calc(100vh - 70px);
        justify-content: space-between;
        box-sizing: border-box;
        background: var(--bg-main);
        color: var(--text-main);
        overflow: hidden;
        transition: background-color 0.3s, color 0.3s;
    }

    .form-control-custom {
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        color: var(--text-main);
        font-size: 0.8rem;
        outline: none;
        font-family: 'Inter', sans-serif;
        transition: all 0.2s;
    }

    .form-control-custom:focus {
        border-color: var(--text-title);
    }

    .custom-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        transition: background-color 0.3s, border-color 0.3s;
    }

    .custom-scrollbar::-webkit-scrollbar { width: 5px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: var(--scrollbar-thumb); border-radius: 10px; }
    .table-row-hover:hover { background: var(--row-hover); }

    .btn-action-detail, .btn-action-print {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        padding: 5px 8px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s;
        font-size: 0.85rem;
        color: var(--text-main);
    }
    .btn-action-detail:hover { background: rgba(0, 242, 254, 0.1); border-color: var(--text-title); color: var(--text-title); }
    .btn-action-print:hover { background: rgba(16, 185, 129, 0.1); border-color: #10b981; text-decoration: none; }
    .btn-action-receipt:hover { background: rgba(234, 179, 8, 0.3) !important; }

    .btn-action-complain {
        background: rgba(239, 68, 68, 0.15);
        border: 1px solid #ef4444;
        padding: 5px 8px;
        border-radius: 6px;
        font-size: 0.72rem;
        color: #ef4444;
        font-family: 'Orbitron', sans-serif;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.2s;
    }
    .btn-action-complain:hover { background: #ef4444; color: #fff; }
</style>

<div class="page-container">
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
        
        <!-- HEADER PANEL -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-shrink: 0;">
            <div>
                <h1 style="color: var(--text-title); font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1px;">
                    MANAJEMEN PESANAN ONLINE
                </h1>
                <p style="color: var(--text-muted); font-size: 0.75rem; margin-top: 4px; font-family: 'Inter', sans-serif; margin-bottom: 0;">
                    Validasi pembayaran online, tracking kurir, otorisasi siklus status invoice pelanggan khusus transaksi masuk via internet.
                </p>
            </div>
        </div>

        <!-- FILTER & ENGINE PENCARIAN -->
        <div class="custom-card" style="padding: 12px 20px; flex-shrink: 0;">
            <form action="" method="GET" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <div style="display: flex; flex-direction: column; gap: 4px; flex-grow: 1; min-width: 200px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--text-muted); font-weight: bold; letter-spacing: 0.5px;">SEARCH KEYWORD</label>
                    <div style="display: flex; padding: 0px;">
                        <input type="text" name="search" class="form-control-custom" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" placeholder="Cari ID, Nota, Pelanggan..." style="padding: 8px 12px; width: 100%;">
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 150px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--text-muted); font-weight: bold; letter-spacing: 0.5px;">START DATE</label>
                    <input type="date" name="tanggal_mulai" class="form-control-custom" value="<?= isset($_GET['tanggal_mulai']) ? htmlspecialchars($_GET['tanggal_mulai']) : ''; ?>" style="padding: 7px 12px; width: 100%; box-sizing: border-box;">
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 150px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--text-muted); font-weight: bold; letter-spacing: 0.5px;">END DATE</label>
                    <input type="date" name="tanggal_selesai" class="form-control-custom" value="<?= isset($_GET['tanggal_selesai']) ? htmlspecialchars($_GET['tanggal_selesai']) : ''; ?>" style="padding: 7px 12px; width: 100%; box-sizing: border-box;">
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 180px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--text-muted); font-weight: bold; letter-spacing: 0.5px;">STATUS CYCLE</label>
                    <select name="filter_status" class="form-control-custom" style="padding: 8px 12px; cursor: pointer; width: 100%;">
                        <option value="">-- ALL STATUS --</option>
                        <option value="Menunggu Harga Teknisi" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Menunggu Harga Teknisi') ? 'selected' : ''; ?>>Menunggu Harga Teknisi</option>
                        <option value="Verifikasi Pembayaran" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Verifikasi Pembayaran') ? 'selected' : ''; ?>>Verifikasi Pembayaran</option>
                        <option value="Diproses" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Diproses') ? 'selected' : ''; ?>>Diproses</option>
                        <option value="Merakit (Teknisi)" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Merakit (Teknisi)') ? 'selected' : ''; ?>>Merakit (Teknisi)</option>
                        <option value="Dikirim" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Dikirim') ? 'selected' : ''; ?>>Dikirim</option>
                        <option value="Diterima" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Diterima') ? 'selected' : ''; ?>>Diterima</option>
                        <option value="Selesai" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Selesai') ? 'selected' : ''; ?>>Selesai</option>
                        <option value="Dibatalkan" <?= (isset($_GET['filter_status']) && $_GET['filter_status'] === 'Dibatalkan') ? 'selected' : ''; ?>>Dibatalkan</option>
                    </select>
                </div>

                <div style="display: flex; gap: 8px; align-self: flex-end; margin-bottom: 2px;">
                    <button type="submit" style="background: rgba(0, 242, 254, 0.1); border: 1px solid var(--text-title); color: var(--text-title); padding: 8px 20px; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: bold; cursor: pointer; transition: all 0.2s;">
                        RUN FILTER
                    </button>
                    <?php if(isset($_GET['search']) || isset($_GET['filter_status']) || isset($_GET['tanggal_mulai']) || isset($_GET['tanggal_selesai'])): ?>
                        <a href="manajemen_pesanan.php" style="background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-muted); padding: 8px 14px; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: bold; text-decoration: none; text-align: center; line-height: 1.2;">
                            RESET
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- NOTIFIKASI AKTIVITAS KERNEL -->
        <?php if (!empty($message)): ?>
            <div style="padding: 10px 16px; border-radius: 8px; font-size: 0.75rem; font-family: 'Orbitron', sans-serif; font-weight: 700; flex-shrink: 0; <?= $status_msg === 'success' ? 'background: rgba(16, 185, 129, 0.08); border: 1px solid #10b981; color: #10b981;' : 'background: rgba(239, 68, 68, 0.08); border: 1px solid #ef4444; color: #ef4444;'; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- MAIN DATA TABLE FRAME -->
        <div class="custom-card" style="border-radius: 16px; padding: 20px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden;">
            <div style="flex-grow: 1; overflow-y: auto;" class="custom-scrollbar">
                <table style="width: 100%; border-collapse: collapse; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color); font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: var(--text-muted); letter-spacing: 0.5px; background: var(--table-header-bg);">
                            <th style="padding: 12px 10px; width: 60px;">ORDER_ID</th>
                            <th style="padding: 12px 10px; width: 140px;">NOTA TRANSAKSI</th>
                            <th style="padding: 12px 10px;">PELANGGAN / KLIEN</th>
                            <th style="padding: 12px 10px; width: 140px;">TANGGAL & WAKTU</th>
                            <th style="padding: 12px 10px; width: 120px;">TOTAL BAYAR</th>
                            <th style="padding: 12px 10px; width: 140px; text-align: center;">STATUS SYSTEM</th>
                            <th style="padding: 12px 10px; width: 180px; text-align: center;">MUTASI STATUS</th>
                            <th style="padding: 12px 10px; width: 180px; text-align: center;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody style="color: var(--text-main);">
                        <?php if (empty($list_pesanan)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 30px; color: var(--text-muted); font-family: 'Orbitron', sans-serif; font-size: 0.75rem;">EMPTY_MANIFEST: Tidak ada data pesanan online yang sesuai kriteria.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($list_pesanan as $row): ?>
                                <tr style="border-bottom: 1px solid var(--border-color);" class="table-row-hover">
                                    <td style="padding: 12px 10px; font-weight: 700; color: var(--text-muted); font-family: 'Orbitron', sans-serif;">#<?= $row['id_order']; ?></td>
                                    <td style="padding: 12px 10px; font-weight: bold; color: var(--text-title); font-family: 'Orbitron', sans-serif;">
                                        <?= htmlspecialchars($row['nota_transaksi']); ?>
                                    </td>
                                    <td style="padding: 12px 10px;">
                                        <div style="font-weight: 600; color: var(--text-main);"><?= htmlspecialchars($row['nama_lengkap']); ?></div>
                                        <div style="font-size: 0.7rem; color: var(--text-muted);">UID: UID-<?= $row['id_user']; ?></div>
                                    </td>
                                    <td style="padding: 12px 10px; font-size: 0.8rem; font-family: 'Inter', sans-serif;">
                                        <div style="font-weight: 600; color: var(--text-main);"><?= date('d/m/Y', strtotime($row['tanggal_transaksi'])); ?></div>
                                        <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 2px;">Jam <?= date('H:i', strtotime($row['tanggal_transaksi'])); ?> WIB</div>
                                    </td>
                                    <td style="padding: 12px 10px; font-weight: 700; color: var(--text-main); font-family: 'Orbitron', sans-serif;">
                                        Rp <?= number_format($row['total_bayar'], 0, ',', '.'); ?>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <?php
                                            $st = $row['status_pesanan'];
                                            $badge_style = 'background: rgba(125,125,125,0.1); color: var(--text-main); border: 1px solid var(--border-color);';
                                            if ($st === 'Menunggu Harga Teknisi') $badge_style = 'background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4);';
                                            elseif ($st === 'Verifikasi Pembayaran') $badge_style = 'background: rgba(234, 179, 8, 0.15); color: #eab308; border: 1px solid rgba(234, 179, 8, 0.4);';
                                            elseif ($st === 'Diproses') $badge_style = 'background: rgba(147, 51, 234, 0.15); color: #a855f7; border: 1px solid rgba(147, 51, 234, 0.4);';
                                            elseif ($st === 'Merakit (Teknisi)') $badge_style = 'background: rgba(236, 72, 153, 0.15); color: #ec4899; border: 1px solid rgba(236, 72, 153, 0.4);';
                                            elseif ($st === 'Dikirim') $badge_style = 'background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.4);';
                                            elseif ($st === 'Diterima') $badge_style = 'background: rgba(34, 211, 238, 0.15); color: #22d3ee; border: 1px solid rgba(34, 211, 238, 0.4);';
                                            elseif ($st === 'Selesai') $badge_style = 'background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4);';
                                            elseif ($st === 'Dibatalkan') $badge_style = 'background: rgba(239, 68, 68, 0.2); color: #dc2626; border: 1px solid #dc2626;';
                                        ?>
                                        <span style="display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 800; font-family: 'Orbitron', sans-serif; min-width: 100px; text-align: center; <?= $badge_style; ?>">
                                            <?= strtoupper($st); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <form id="form_order_<?= $row['id_order']; ?>" action="" method="POST" enctype="multipart/form-data" style="margin:0; display: flex; flex-direction: column; gap: 6px; justify-content: center; align-items: center;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="id_order" value="<?= $row['id_order']; ?>">
                                            
                                            <select name="status_baru" class="form-control-custom" onchange="toggleUploadField(this, 'upload_box_<?= $row['id_order']; ?>')" <?= $st === 'Dibatalkan' || $st === 'Selesai' ? 'disabled' : ''; ?> style="padding: 5px 8px; font-size: 0.75rem; cursor: pointer; width: 100%;">
                                                <?php if ($st === 'Dibatalkan'): ?>
                                                    <option value="Dibatalkan" selected>🔒 Dibatalkan</option>
                                                <?php elseif ($st === 'Selesai'): ?>
                                                    <option value="Selesai" selected>🔒 Selesai</option>
                                                <?php else: ?>
                                                    <option value="Menunggu Harga Teknisi" <?= $st === 'Menunggu Harga Teknisi' ? 'selected' : ''; ?>>Menunggu Jasa</option>
                                                    <option value="Verifikasi Pembayaran" <?= $st === 'Verifikasi Pembayaran' ? 'selected' : ''; ?>>Verifikasi</option>
                                                    <option value="Diproses" <?= $st === 'Diproses' ? 'selected' : ''; ?>>Diproses (Admin)</option>
                                                    <option value="Merakit (Teknisi)" <?= $st === 'Merakit (Teknisi)' ? 'selected' : ''; ?>>Oper ke Teknisi</option>
                                                    <option value="Dikirim" <?= $st === 'Dikirim' ? 'selected' : ''; ?>>Dikirim</option>
                                                    <option value="Diterima" <?= $st === 'Diterima' ? 'selected' : ''; ?>>Diterima</option>
                                                    <option value="Selesai" <?= $st === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                                                    <option value="Dibatalkan" <?= $st === 'Dibatalkan' ? 'selected' : ''; ?>>Batalkan (Sistem)</option>
                                                <?php endif; ?>
                                            </select>

                                            <!-- Box Upload Bukti Kirim -->
                                            <div id="upload_box_<?= $row['id_order']; ?>" style="display: none; width: 100%; text-align: left; background: rgba(0, 242, 254, 0.05); border: 1px dashed rgba(0, 242, 254, 0.4); padding: 6px; border-radius: 6px; box-sizing: border-box;">
                                                <label style="font-size: 0.6rem; color: var(--text-title); font-family: 'Orbitron', sans-serif; font-weight: bold; display: block; margin-bottom: 2px;">UPLOAD BUKTI KIRIM:</label>
                                                <input type="file" name="bukti_kirim" accept="image/*" style="font-size: 0.65rem; color: var(--text-muted); width: 100%;">
                                                <div style="display: flex; gap: 4px; margin-top: 6px;">
                                                    <button type="submit" style="flex: 1; background: var(--text-title); border: none; color: #000; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; font-weight: bold; padding: 4px 0; border-radius: 4px; cursor: pointer;">SUBMIT</button>
                                                    <button type="button" onclick="cancelUpload('form_order_<?= $row['id_order']; ?>', 'upload_box_<?= $row['id_order']; ?>', '<?= $st; ?>')" style="background: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #ef4444; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; font-weight: bold; padding: 4px 8px; border-radius: 4px; cursor: pointer;">BATAL</button>
                                                </div>
                                            </div>
                                        </form>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <div style="display: flex; gap: 6px; justify-content: center; align-items: center; flex-wrap: wrap;">
                                            
                                            <!-- TOMBOL KOMPLAIN -->
                                            <?php if (!empty($row['komplain_pelanggan'])): ?>
                                                <button type="button" onclick="openKomplainModal('<?= htmlspecialchars($row['nota_transaksi']); ?>', <?= htmlspecialchars(json_encode($row['komplain_pelanggan'])); ?>)" class="btn-action-complain" title="Lihat Komplain Pelanggan">
                                                    ⚠️ KOMPLAIN
                                                </button>
                                            <?php endif; ?>

                                            <!-- Fitur Deteksi Pembayaran untuk Admin -->
                                            <?php if (!empty($row['bukti_transfer'])): ?>
                                                <a href="../assets/images/bukti/<?= htmlspecialchars($row['bukti_transfer']); ?>" target="_blank" class="btn-action-receipt" title="Lihat Bukti Pembayaran Pelanggan" style="text-decoration: none; background: rgba(234, 179, 8, 0.15); border: 1px solid #eab308; padding: 5px 8px; border-radius: 6px; font-size: 0.75rem; color: #eab308; font-family: 'Orbitron', sans-serif; font-weight: bold;">
                                                    📎 BUKTI
                                                </a>
                                            <?php endif; ?>

                                            <button type="button" onclick="openDetailModal(<?= htmlspecialchars(json_encode($row)); ?>)" class="btn-action-detail" title="Lihat Detail">
                                                👁️
                                            </button>
                                            <a href="cetak_nota.php?id_order=<?= $row['id_order']; ?>" target="_blank" class="btn-action-print" title="Cetak Invoice">
                                                🖨️
                                            </a>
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

<!-- MODAL COMPONENT (Rincian Item) -->
<div id="detailModal" style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.7); z-index: 9999; justify-content: center; align-items: center; backdrop-filter: blur(5px);">
    <div style="background: var(--modal-bg); border: 1px solid var(--text-title); border-radius: 16px; width: 90%; max-width: 600px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5); font-family: 'Inter', sans-serif; display: flex; flex-direction: column; max-height: 85vh; overflow: hidden; color: var(--text-main);">
        <div style="padding: 16px 24px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; color: var(--text-title); font-family: 'Orbitron', sans-serif; font-size: 1rem;" id="modalTitle">DETAIL MANIFEST #</h3>
            <button onclick="closeDetailModal()" style="background: transparent; border: none; color: var(--text-muted); font-size: 1.2rem; cursor: pointer;">&times;</button>
        </div>
        <div style="padding: 24px; overflow-y: auto; font-size: 0.85rem;" class="custom-scrollbar" id="modalContent">
            Loading data dari core server...
        </div>
        <div style="padding: 12px 24px; border-top: 1px solid var(--border-color); display: flex; justify-content: flex-end; background: rgba(0,0,0,0.05);">
            <button onclick="closeDetailModal()" style="background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-main); padding: 6px 16px; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-size: 0.7rem; cursor: pointer;">CLOSE WINDOW</button>
        </div>
    </div>
</div>

<!-- MODAL COMPONENT KHUSUS KOMPLAIN -->
<div id="komplainModal" style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.7); z-index: 10000; justify-content: center; align-items: center; backdrop-filter: blur(5px);">
    <div style="background: var(--modal-bg); border: 1px solid #ef4444; border-radius: 16px; width: 90%; max-width: 500px; box-shadow: 0 10px 30px rgba(239, 68, 68, 0.2); font-family: 'Inter', sans-serif; display: flex; flex-direction: column; color: var(--text-main);">
        <div style="padding: 16px 24px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; background: rgba(239, 68, 68, 0.05);">
            <h3 style="margin: 0; color: #ef4444; font-family: 'Orbitron', sans-serif; font-size: 0.95rem;" id="komplainTitle">CUSTOMER COMPLAINT LOG</h3>
            <button onclick="closeKomplainModal()" style="background: transparent; border: none; color: var(--text-muted); font-size: 1.2rem; cursor: pointer;">&times;</button>
        </div>
        <div style="padding: 24px; font-size: 0.85rem; line-height: 1.6;" id="komplainContent">
            Rincian komplain...
        </div>
        <div style="padding: 12px 24px; border-top: 1px solid var(--border-color); display: flex; justify-content: flex-end; background: rgba(0,0,0,0.05);">
            <button onclick="closeKomplainModal()" style="background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-main); padding: 6px 16px; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-size: 0.7rem; cursor: pointer;">OK UNDERSTOOD</button>
        </div>
    </div>
</div>

<script>
function toggleUploadField(selectElement, boxId) {
    const uploadBox = document.getElementById(boxId);
    if (selectElement.value === 'Dikirim') {
        uploadBox.style.display = 'block';
    } else {
        uploadBox.style.display = 'none';
        selectElement.form.submit();
    }
}

function cancelUpload(formId, boxId, originalStatus) {
    const form = document.getElementById(formId);
    const select = form.querySelector('select[name="status_baru"]');
    select.value = originalStatus;
    document.getElementById(boxId).style.display = 'none';
}

function openKomplainModal(nota, isiKomplainRaw) {
    const modal = document.getElementById('komplainModal');
    document.getElementById('komplainTitle').innerText = `COMPLAINT_TICKET: [ ${nota} ]`;
    
    let isiKomplainText = isiKomplainRaw;
    try {
        if(typeof isiKomplainRaw === 'string' && (isiKomplainRaw.startsWith('{') || isiKomplainRaw.startsWith('"'))) {
            isiKomplainText = JSON.parse(isiKomplainRaw);
        }
    } catch(e) {
        isiKomplainText = isiKomplainRaw;
    }

    document.getElementById('komplainContent').innerHTML = `
        <div style="background: rgba(239, 68, 68, 0.05); border: 1px solid rgba(239, 68, 68, 0.2); padding: 15px; border-radius: 8px; font-family: 'Inter', sans-serif; color: #ef4444; white-space: pre-wrap;">${isiKomplainText}</div>
    `;
    modal.style.display = 'flex';
}

function closeKomplainModal() {
    document.getElementById('komplainModal').style.display = 'none';
}

function openDetailModal(orderData) {
    const modal = document.getElementById('detailModal');
    const title = document.getElementById('modalTitle');
    const content = document.getElementById('modalContent');
    
    title.innerText = `DETAIL MANIFEST #${orderData.id_order} [${orderData.nota_transaksi}]`;
    content.innerHTML = `<div style="text-align:center; padding: 20px; color: var(--text-muted);">Mengambil rincian item belanja...</div>`;
    modal.style.display = 'flex';

    fetch(`ambil_detail_item.php?id_order=${orderData.id_order}`)
        .then(response => response.json())
        .then(items => {
            let itemsHtml = '';
            let grandTotal = 0;

            if(!items || items.length === 0) {
                itemsHtml = `<tr><td colspan="4" style="text-align:center; padding: 10px; color: var(--text-muted);">Tidak ada rincian produk.</td></tr>`;
            } else {
                items.forEach(item => {
                    let subtotal = item.harga_satuan * item.jumlah;
                    grandTotal += subtotal;
                    itemsHtml += `
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 8px 0; color: var(--text-main);">${item.nama_produk}</td>
                            <td style="padding: 8px 0; text-align: center;">${item.jumlah}</td>
                            <td style="padding: 8px 0; text-align: right;">Rp ${parseInt(item.harga_satuan).toLocaleString('id-ID')}</td>
                            <td style="padding: 8px 0; text-align: right; color: var(--text-title); font-weight: bold;">Rp ${subtotal.toLocaleString('id-ID')}</td>
                        </tr>
                    `;
                });
            }

            const options = { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' };
            const formattedDate = new Date(orderData.tanggal_transaksi).toLocaleDateString('id-ID', options);

            let buktiHtml = '';
            if (orderData.bukti_transfer) {
                buktiHtml += `
                    <div style="background: rgba(234, 179, 8, 0.05); border: 1px dashed rgba(234, 179, 8, 0.4); padding: 12px; border-radius: 8px; flex: 1; min-width: 200px;">
                        <div style="color:#eab308; font-size:0.75rem; font-family:'Orbitron', sans-serif; font-weight:bold; margin-bottom: 8px;">PRATINJAU_BUKTI_TRANSFER:</div>
                        <a href="../assets/images/bukti/${orderData.bukti_transfer}" target="_blank">
                            <img src="../assets/images/bukti/${orderData.bukti_transfer}" alt="Struk Pembayaran" style="max-width: 100%; max-height: 150px; border-radius: 6px; border: 1px solid var(--border-color); cursor: zoom-in;" />
                        </a>
                    </div>
                `;
            }

            if (orderData.bukti_kirim) {
                buktiHtml += `
                    <div style="background: rgba(0, 242, 254, 0.05); border: 1px dashed rgba(0, 242, 254, 0.4); padding: 12px; border-radius: 8px; flex: 1; min-width: 200px;">
                        <div style="color: var(--text-title); font-size:0.75rem; font-family:'Orbitron', sans-serif; font-weight:bold; margin-bottom: 8px;">PRATINJAU_BUKTI_KIRIM:</div>
                        <a href="../assets/images/bukti_kirim/${orderData.bukti_kirim}" target="_blank">
                            <img src="../assets/images/bukti_kirim/${orderData.bukti_kirim}" alt="Bukti Pengiriman" style="max-width: 100%; max-height: 150px; border-radius: 6px; border: 1px solid var(--border-color); cursor: zoom-in;" />
                        </a>
                    </div>
                `;
            }

            let komplainLogHtml = '';
            if(orderData.komplain_pelanggan) {
                komplainLogHtml = `
                    <div style="margin-top:15px; background: rgba(239,68,68,0.05); border: 1px solid rgba(239,68,68,0.2); padding:12px; border-radius:8px; color: #ef4444;">
                        <strong style="font-family:'Orbitron', sans-serif; font-size:0.7rem; display:block; margin-bottom:4px; color:#ef4444;">⚠️ NOTIF_KOMPLAIN_PELANGGAN:</strong>
                        ${orderData.komplain_pelanggan}
                    </div>
                `;
            }

            content.innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px; background: var(--table-header-bg); padding: 12px; border-radius: 8px; border: 1px solid var(--border-color);">
                    <div>
                        <div style="color: var(--text-muted); font-size:0.7rem;">NAMA PELANGGAN</div>
                        <div style="font-weight:bold; color: var(--text-main);">${orderData.nama_lengkap}</div>
                    </div>
                    <div>
                        <div style="color: var(--text-muted); font-size:0.7rem;">METODE PENJUALAN</div>
                        <div style="font-weight:bold; color: var(--text-title);">${orderData.tipe_penjualan}</div>
                    </div>
                    <div>
                        <div style="color: var(--text-muted); font-size:0.7rem;">TANGGAL & JAM SYSTEM</div>
                        <div>${formattedDate} WIB</div>
                    </div>
                    <div>
                        <div style="color: var(--text-muted); font-size:0.7rem;">STATUS SEKARANG</div>
                        <div style="color:#ef4444; font-weight:bold;">${orderData.status_pesanan.toUpperCase()}</div>
                    </div>
                </div>

                <h4 style="font-family:'Orbitron', sans-serif; color: var(--text-muted); font-size:0.75rem; margin-bottom: 8px; letter-spacing:0.5px;">MANIFEST ITEMS LIST</h4>
                <table style="width:100%; border-collapse:collapse; font-size:0.8rem;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size:0.7rem;">
                            <th style="text-align:left; padding-bottom:6px;">PRODUK</th>
                            <th style="text-align:center; padding-bottom:6px; width:50px;">QTY</th>
                            <th style="text-align:right; padding-bottom:6px; width:100px;">HARGA</th>
                            <th style="text-align:right; padding-bottom:6px; width:110px;">SUBTOTAL</th>
                        </tr>
                    </thead>
                    <tbody>${itemsHtml}</tbody>
                </table>

                <div style="margin-top: 20px; padding-top: 12px; border-top: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-family:'Orbitron', sans-serif; font-weight:bold; color: var(--text-muted);">TOTAL ONLINE PAYMENT</span>
                    <span style="font-family:'Orbitron', sans-serif; font-size:1.1rem; font-weight:900; color:#10b981;">Rp ${parseInt(orderData.total_bayar).toLocaleString('id-ID')}</span>
                </div>

                <div style="margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap;">
                    ${buktiHtml}
                </div>

                ${komplainLogHtml}
            `;
        })
        .catch(err => {
            content.innerHTML = `<div style="text-align:center; padding: 20px; color:#ef4444;">DATABASE_ERROR: Gagal memuat data item.</div>`;
        });
}

function closeDetailModal() {
    document.getElementById('detailModal').style.display = 'none';
}
</script>