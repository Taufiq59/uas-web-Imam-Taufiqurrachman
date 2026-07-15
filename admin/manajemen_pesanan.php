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

// ==========================================
// 1. ENGINE UPDATE STATUS ORDER (POST)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $id_order    = intval($_POST['id_order']);
    $status_baru = trim($_POST['status_baru']);
    
    // PENYESUAIAN: Menambahkan 'Dibatalkan' sesuai ENUM database yang baru
    $allowed_status = ['Menunggu Harga Teknisi', 'Verifikasi Pembayaran', 'Diproses', 'Merakit (Teknisi)', 'Dikirim', 'Diterima', 'Selesai', 'Dibatalkan'];
    
    if (in_array($status_baru, $allowed_status)) {
        try {
            // PROTEKSI GANDA: Cek status saat ini di database
            $stmt_check = $pdo->prepare("SELECT status_pesanan FROM orders WHERE id_order = :id");
            $stmt_check->execute([':id' => $id_order]);
            $current_order = $stmt_check->fetch(PDO::FETCH_ASSOC);

            if ($current_order && $current_order['status_pesanan'] === 'Dibatalkan') {
                $status_msg = 'error';
                $message = "VALIDATION_FAILED: Nota #$id_order telah DIBATALKAN dan tidak dapat diubah lagi oleh siapapun.";
            } else {
                // Eksekusi update jika status sebelumnya bukan Dibatalkan
                $stmt = $pdo->prepare("UPDATE orders SET status_pesanan = :status WHERE id_order = :id AND tipe_penjualan = 'Online'");
                $stmt->execute([':status' => $status_baru, ':id' => $id_order]);
                
                $status_msg = 'success';
                $message = "SYSTEM_UPDATE: Status Nota #$id_order berhasil dialihkan ke [$status_baru].";
            }
        } catch (PDOException $e) {
            $status_msg = 'error';
            $message = "DATABASE_ERROR: Gagal memperbarui status jaringan manifes.";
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

<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; overflow: hidden;">
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
        
        <!-- HEADER PANEL -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-shrink: 0;">
            <div>
                <h1 style="color: #00f2fe; font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 15px rgba(0, 242, 254, 0.4);">
                    MANAJEMEN PESANAN ONLINE
                </h1>
                <p style="color: #64748b; font-size: 0.75rem; margin-top: 4px; font-family: 'Inter', sans-serif; margin-bottom: 0;">
                    Validasi pembayaran online, tracking kurir, otorisasi siklus status invoice pelanggan khusus transaksi masuk via internet.
                </p>
            </div>
        </div>

        <!-- FILTER & ENGINE PENCARIAN -->
        <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 12px; padding: 12px 20px; flex-shrink: 0;">
            <form action="" method="GET" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <div style="display: flex; flex-direction: column; gap: 4px; flex-grow: 1; min-width: 200px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">SEARCH_KEYWORD</label>
                    <div style="display: flex; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 8px 12px;">
                        <input type="text" name="search" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" placeholder="Cari ID, Nota, Pelanggan..." style="background: transparent; border: none; color: #fff; font-size: 0.8rem; width: 100%; outline: none; font-family: 'Inter', sans-serif;">
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 150px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">START_DATE</label>
                    <input type="date" name="tanggal_mulai" value="<?= isset($_GET['tanggal_mulai']) ? htmlspecialchars($_GET['tanggal_mulai']) : ''; ?>" style="background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 7px 12px; color: #fff; font-size: 0.8rem; outline: none; font-family: 'Inter', sans-serif; width: 100%; box-sizing: border-box;">
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 150px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">END_DATE</label>
                    <input type="date" name="tanggal_selesai" value="<?= isset($_GET['tanggal_selesai']) ? htmlspecialchars($_GET['tanggal_selesai']) : ''; ?>" style="background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 7px 12px; color: #fff; font-size: 0.8rem; outline: none; font-family: 'Inter', sans-serif; width: 100%; box-sizing: border-box;">
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 180px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">STATUS_CYCLE</label>
                    <select name="filter_status" style="background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 8px 12px; color: #fff; font-size: 0.8rem; outline: none; font-family: 'Inter', sans-serif; cursor: pointer; width: 100%;">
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
                    <button type="submit" style="background: rgba(0, 242, 254, 0.1); border: 1px solid #00f2fe; color: #00f2fe; padding: 8px 20px; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: bold; cursor: pointer; transition: all 0.2s;">
                        RUN FILTER
                    </button>
                    <?php if(isset($_GET['search']) || isset($_GET['filter_status']) || isset($_GET['tanggal_mulai']) || isset($_GET['tanggal_selesai'])): ?>
                        <a href="manajemen_pesanan.php" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.1); color: #64748b; padding: 8px 14px; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: bold; text-decoration: none; text-align: center; line-height: 1.2;">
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
        <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.04); padding: 20px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; backdrop-filter: blur(10px);">
            <div style="flex-grow: 1; overflow-y: auto;" class="custom-scrollbar">
                <table style="width: 100%; border-collapse: collapse; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; letter-spacing: 0.5px;">
                            <th style="padding: 12px 10px; width: 60px;">ORDER_ID </th>
                            <th style="padding: 12px 10px; width: 140px;">NOTA TRANSAKSI</th>
                            <th style="padding: 12px 10px;">PELANGGAN / KLIEN</th>
                            <th style="padding: 12px 10px; width: 140px;">TANGGAL & WAKTU</th>
                            <th style="padding: 12px 10px; width: 120px;">TOTAL BAYAR</th>
                            <th style="padding: 12px 10px; width: 140px; text-align: center;">STATUS SYSTEM</th>
                            <th style="padding: 12px 10px; width: 130px; text-align: center;">MUTASI STATUS</th>
                            <th style="padding: 12px 10px; width: 150px; text-align: center;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody style="color: #e2e8f0;">
                        <?php if (empty($list_pesanan)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 30px; color: #64748b; font-family: 'Orbitron', sans-serif; font-size: 0.75rem;">EMPTY_MANIFEST: Tidak ada data pesanan online yang sesuai kriteria.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($list_pesanan as $row): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);" class="table-row-hover">
                                    <td style="padding: 12px 10px; font-weight: 700; color: #64748b; font-family: 'Orbitron', sans-serif;">#<?= $row['id_order']; ?></td>
                                    <td style="padding: 12px 10px; font-weight: bold; color: #38bdf8; font-family: 'Orbitron', sans-serif;">
                                        <?= htmlspecialchars($row['nota_transaksi']); ?>
                                    </td>
                                    <td style="padding: 12px 10px;">
                                        <div style="font-weight: 600; color: #fff;"><?= htmlspecialchars($row['nama_lengkap']); ?></div>
                                        <div style="font-size: 0.7rem; color: #64748b;">UID: UID-<?= $row['id_user']; ?></div>
                                    </td>
                                    <td style="padding: 12px 10px; font-size: 0.8rem; color: #94a3b8; font-family: 'Inter', sans-serif;">
                                        <div style="font-weight: 600; color: #e2e8f0;"><?= date('d/m/Y', strtotime($row['tanggal_transaksi'])); ?></div>
                                        <div style="font-size: 0.7rem; color: #64748b; margin-top: 2px;">Jam <?= date('H:i', strtotime($row['tanggal_transaksi'])); ?> WIB</div>
                                    </td>
                                    <td style="padding: 12px 10px; font-weight: 700; color: #ffffff; font-family: 'Orbitron', sans-serif;">
                                        Rp <?= number_format($row['total_bayar'], 0, ',', '.'); ?>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <?php
                                            $st = $row['status_pesanan'];
                                            $badge_style = 'background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1);';
                                            if ($st === 'Menunggu Harga Teknisi') $badge_style = 'background: rgba(239, 68, 68, 0.06); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2);';
                                            elseif ($st === 'Verifikasi Pembayaran') $badge_style = 'background: rgba(234, 179, 8, 0.06); color: #eab308; border: 1px solid rgba(234, 179, 8, 0.2);';
                                            elseif ($st === 'Diproses') $badge_style = 'background: rgba(147, 51, 234, 0.06); color: #a855f7; border: 1px solid rgba(147, 51, 234, 0.2);';
                                            elseif ($st === 'Merakit (Teknisi)') $badge_style = 'background: rgba(236, 72, 153, 0.06); color: #ec4899; border: 1px solid rgba(236, 72, 153, 0.2);';
                                            elseif ($st === 'Dikirim') $badge_style = 'background: rgba(56, 189, 248, 0.06); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2);';
                                            elseif ($st === 'Diterima') $badge_style = 'background: rgba(34, 211, 238, 0.06); color: #22d3ee; border: 1px solid rgba(34, 211, 238, 0.2);';
                                            elseif ($st === 'Selesai') $badge_style = 'background: rgba(16, 185, 129, 0.06); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2);';
                                            elseif ($st === 'Dibatalkan') $badge_style = 'background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid #ef4444;'; // Badge Baru
                                        ?>
                                        <span style="display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 800; font-family: 'Orbitron', sans-serif; min-width: 100px; text-align: center; <?= $badge_style; ?>">
                                            <?= strtoupper($st); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <form action="" method="POST" style="margin:0; display: flex; gap: 5px; justify-content: center; align-items: center;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="id_order" value="<?= $row['id_order']; ?>">
                                            
                                            <!-- PENYESUAIAN INTERFACE: Kunci input select jika status saat ini adalah 'Dibatalkan' -->
                                            <select name="status_baru" onchange="this.form.submit()" <?= $st === 'Dibatalkan' ? 'disabled' : ''; ?> style="background: #0b0f19; border: 1px solid rgba(255,255,255,0.08); border-radius: 6px; padding: 5px 8px; color: #94a3b8; font-size: 0.75rem; font-family: 'Inter', sans-serif; cursor: <?= $st === 'Dibatalkan' ? 'not-allowed' : 'pointer'; ?>; outline: none; transition: border 0.2s; width: 100%;">
                                                <?php if ($st === 'Dibatalkan'): ?>
                                                    <option value="Dibatalkan" selected>🔒 Dibatalkan</option>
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
                                        </form>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <div style="display: flex; gap: 6px; justify-content: center; align-items: center;">
                                            <!-- Fitur Deteksi Pembayaran untuk Admin -->
                                            <?php if (!empty($row['bukti_transfer'])): ?>
                                                <a href="../assets/images/bukti/<?= htmlspecialchars($row['bukti_transfer']); ?>" target="_blank" class="btn-action-receipt" title="Lihat Bukti Pembayaran Pelanggan" style="text-decoration: none; background: rgba(234, 179, 8, 0.15); border: 1px solid #eab308; padding: 5px 8px; border-radius: 6px; font-size: 0.75rem; color: #eab308; font-family: 'Orbitron'; font-weight: bold;">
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

<!-- MODAL COMPONENT -->
<div id="detailModal" style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.85); z-index: 9999; justify-content: center; align-items: center; backdrop-filter: blur(5px);">
    <div style="background: #0b0f19; border: 1px solid #00f2fe; border-radius: 16px; width: 90%; max-width: 600px; box-shadow: 0 0 30px rgba(0, 242, 254, 0.2); font-family: 'Inter', sans-serif; display: flex; flex-direction: column; max-height: 85vh; overflow: hidden;">
        <div style="padding: 16px 24px; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; color: #00f2fe; font-family: 'Orbitron', sans-serif; font-size: 1rem;" id="modalTitle">DETAIL_MANIFEST_#</h3>
            <button onclick="closeDetailModal()" style="background: transparent; border: none; color: #64748b; font-size: 1.2rem; cursor: pointer;">&times;</button>
        </div>
        <div style="padding: 24px; color: #e2e8f0; overflow-y: auto; font-size: 0.85rem;" class="custom-scrollbar" id="modalContent">
            Loading data dari core server...
        </div>
        <div style="padding: 12px 24px; border-top: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: flex-end; background: rgba(0,0,0,0.2);">
            <button onclick="closeDetailModal()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 6px 16px; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-size: 0.7rem; cursor: pointer;">CLOSE WINDOW</button>
        </div>
    </div>
</div>

<script>
function openDetailModal(orderData) {
    const modal = document.getElementById('detailModal');
    const title = document.getElementById('modalTitle');
    const content = document.getElementById('modalContent');
    
    title.innerText = `DETAIL MANIFEST # ${orderData.id_order} [${orderData.nota_transaksi}]`;
    content.innerHTML = `<div style="text-align:center; padding: 20px; color:#64748b;">Mengambil rincian item belanja...</div>`;
    modal.style.display = 'flex';

    fetch(`ambil_detail_item.php?id_order=${orderData.id_order}`)
        .then(response => response.json())
        .then(items => {
            let itemsHtml = '';
            let grandTotal = 0;

            if(items.length === 0) {
                itemsHtml = `<tr><td colspan="4" style="text-align:center; padding: 10px; color:#64748b;">Tidak ada rincian produk.</td></tr>`;
            } else {
                items.forEach(item => {
                    let subtotal = item.harga_satuan * item.jumlah;
                    grandTotal += subtotal;
                    itemsHtml += `
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);">
                            <td style="padding: 8px 0; color:#fff;">${item.nama_produk}</td>
                            <td style="padding: 8px 0; text-align: center;">${item.jumlah}</td>
                            <td style="padding: 8px 0; text-align: right;">Rp ${parseInt(item.harga_satuan).toLocaleString('id-ID')}</td>
                            <td style="padding: 8px 0; text-align: right; color:#00f2fe;">Rp ${subtotal.toLocaleString('id-ID')}</td>
                        </tr>
                    `;
                });
            }

            const options = { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' };
            const formattedDate = new Date(orderData.tanggal_transaksi).toLocaleDateString('id-ID', options);

            let buktiHtml = '';
            if (orderData.bukti_transfer) {
                buktiHtml = `
                    <div style="margin-top: 15px; background: rgba(234, 179, 8, 0.03); border: 1px dashed rgba(234, 179, 8, 0.3); padding: 12px; border-radius: 8px;">
                        <div style="color:#eab308; font-size:0.75rem; font-family:'Orbitron'; font-weight:bold; margin-bottom: 8px;">PRATINJAU_BUKTI_TRANSFER:</div>
                        <a href="../assets/images/bukti/${orderData.bukti_transfer}" target="_blank">
                            <img src="../assets/images/bukti/${orderData.bukti_transfer}" alt="Struk Pembayaran" style="max-width: 100%; max-height: 200px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.1); cursor: zoom-in;" />
                        </a>
                    </div>
                `;
            }

            content.innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px; background: rgba(255,255,255,0.01); padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.03);">
                    <div>
                        <div style="color:#64748b; font-size:0.7rem;">NAMA PELANGGAN</div>
                        <div style="font-weight:bold; color:#fff;">${orderData.nama_lengkap}</div>
                    </div>
                    <div>
                        <div style="color:#64748b; font-size:0.7rem;">METODE PENJUALAN</div>
                        <div style="font-weight:bold; color:#38bdf8;">${orderData.tipe_penjualan}</div>
                    </div>
                    <div>
                        <div style="color:#64748b; font-size:0.7rem;">TANGGAL & JAM SYSTEM</div>
                        <div>${formattedDate} WIB</div>
                    </div>
                    <div>
                        <div style="color:#64748b; font-size:0.7rem;">STATUS SEKARANG</div>
                        <div style="color:#ef4444; font-weight:bold;">${orderData.status_pesanan.toUpperCase()}</div>
                    </div>
                </div>

                <h4 style="font-family:'Orbitron', sans-serif; color:#94a3b8; font-size:0.75rem; margin-bottom: 8px; letter-spacing:0.5px;">MANIFEST ITEMS LIST</h4>
                <table style="width:100%; border-collapse:collapse; font-size:0.8rem;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); color:#64748b; font-size:0.7rem;">
                            <th style="text-align:left; padding-bottom:6px;">PRODUK</th>
                            <th style="text-align:center; padding-bottom:6px; width:50px;">QTY</th>
                            <th style="text-align:right; padding-bottom:6px; width:100px;">HARGA</th>
                            <th style="text-align:right; padding-bottom:6px; width:110px;">SUBTOTAL</th>
                        </tr>
                    </thead>
                    <tbody>${itemsHtml}</tbody>
                </table>

                <div style="margin-top: 20px; padding-top: 12px; border-top: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-family:'Orbitron', sans-serif; font-weight:bold; color:#64748b;">TOTAL ONLINE PAYMENT</span>
                    <span style="font-family:'Orbitron', sans-serif; font-size:1.1rem; font-weight:900; color:#10b981;">Rp ${parseInt(orderData.total_bayar).toLocaleString('id-ID')}</span>
                </div>

                ${buktiHtml}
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

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 5px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.01); }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(0, 242, 254, 0.1); border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(0, 242, 254, 0.3); }
    .table-row-hover:hover { background: rgba(255, 255, 255, 0.01); }
    select[name="status_baru"]:hover:not([disabled]) { border-color: rgba(0, 242, 254, 0.3) !important; color: #fff !important; }
    
    .btn-action-detail, .btn-action-print {
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.08);
        padding: 5px 8px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s;
        font-size: 0.85rem;
    }
    .btn-action-detail:hover { background: rgba(0, 242, 254, 0.1); border-color: #00f2fe; }
    .btn-action-print:hover { background: rgba(16, 185, 129, 0.1); border-color: #10b981; text-decoration: none; }
    .btn-action-receipt:hover { background: rgba(234, 179, 8, 0.3) !important; }
</style>