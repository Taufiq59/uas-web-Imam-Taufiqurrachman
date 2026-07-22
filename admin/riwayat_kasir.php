<?php
// admin/riwayat_kasir.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/koneksi.php';

// ==========================================
// QUERY RETRIEVE DATA ORDERS & FILTER (KHUSUS OFFLINE)
// ==========================================
$conditions = ["orders.tipe_penjualan = 'Offline'"];
$params = [];

// Filter Pencarian Tekstual
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = "%" . trim($_GET['search']) . "%";
    $conditions[] = "(orders.id_order LIKE :search OR orders.nota_transaksi LIKE :search OR users.nama_lengkap LIKE :search)";
    $params[':search'] = $search;
}

// Filter Berdasarkan Tanggal Mulai
if (isset($_GET['date_start']) && !empty(trim($_GET['date_start']))) {
    $conditions[] = "DATE(orders.tanggal_transaksi) >= :date_start";
    $params[':date_start'] = trim($_GET['date_start']);
}

// Filter Berdasarkan Tanggal Selesai
if (isset($_GET['date_end']) && !empty(trim($_GET['date_end']))) {
    $conditions[] = "DATE(orders.tanggal_transaksi) <= :date_end";
    $params[':date_end'] = trim($_GET['date_end']);
}

$where_sql = !empty($conditions) ? " WHERE " . implode(" AND ", $conditions) : "";

try {
    // INNER JOIN ke tabel users untuk menarik nama_lengkap petugas kasir / admin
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

<style>
    /* Styling khusus komponen halaman yang beradaptasi dengan Dark/Light Mode */
    .page-wrapper {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        height: calc(100vh - 70px);
        justify-content: space-between;
        box-sizing: border-box;
        background: var(--bg-body, #06080c);
        overflow: hidden;
        transition: background-color 0.3s ease;
    }

    .panel-card {
        background: var(--bg-card, #0b0f19);
        border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
        border-radius: 12px;
        transition: all 0.3s ease;
    }

    .input-box {
        background: rgba(0, 0, 0, 0.2);
        border: 1px solid var(--border-color, rgba(255, 255, 255, 0.15));
        border-radius: 8px;
        padding: 8px 12px;
        display: flex;
        align-items: center;
    }

    body.light-mode .input-box {
        background: #f1f5f9 !important;
        border-color: #cbd5e1 !important;
    }

    .input-control {
        background: transparent;
        border: none;
        color: var(--text-main, #f1f5f9);
        font-size: 0.8rem;
        width: 100%;
        outline: none;
        font-family: 'Inter', sans-serif;
    }

    .input-control::placeholder {
        color: var(--text-muted, #64748b);
    }

    /* Table & Scrollbar */
    .custom-scrollbar::-webkit-scrollbar { width: 5px; height: 5px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: var(--border-color, rgba(255, 255, 255, 0.2)); border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: var(--cyan-accent, #00f2fe); }

    .table-row-hover {
        border-bottom: 1px solid var(--border-color, rgba(255, 255, 255, 0.05));
        transition: background 0.2s ease;
    }
    .table-row-hover:hover {
        background: var(--bg-hover, rgba(0, 242, 254, 0.04));
    }

    /* Buttons */
    .btn-cyber-primary {
        background: linear-gradient(135deg, #e11d48, #be123c);
        border: 1px solid #f43f5e;
        color: #ffffff;
        padding: 8px 20px;
        border-radius: 8px;
        font-family: 'Orbitron', sans-serif;
        font-size: 0.75rem;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 0 10px rgba(225, 29, 72, 0.3);
    }
    .btn-cyber-primary:hover {
        box-shadow: 0 0 15px rgba(225, 29, 72, 0.6);
        transform: translateY(-1px);
    }

    .btn-cyber-reset {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid var(--border-color, rgba(255, 255, 255, 0.15));
        color: var(--text-sub, #cbd5e1);
        padding: 8px 14px;
        border-radius: 8px;
        font-family: 'Orbitron', sans-serif;
        font-size: 0.75rem;
        font-weight: bold;
        text-decoration: none;
        text-align: center;
        line-height: 1.2;
        transition: all 0.2s;
    }
    .btn-cyber-reset:hover {
        background: rgba(255, 255, 255, 0.1);
        color: var(--text-main, #ffffff);
    }

    .btn-action-detail, .btn-action-print {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid var(--border-color, rgba(255, 255, 255, 0.15));
        color: var(--text-main, #f1f5f9);
        padding: 6px 10px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }
    .btn-action-detail:hover { 
        background: rgba(225, 29, 72, 0.2); 
        border-color: #e11d48; 
    }
    .btn-action-print:hover { 
        background: rgba(16, 185, 129, 0.2); 
        border-color: #10b981; 
    }

    /* Modal Dark/Light Theme */
    .modal-box {
        background: var(--bg-card, #0b0f19);
        border: 1px solid var(--cyan-accent, #00f2fe);
        box-shadow: 0 0 30px rgba(0, 242, 254, 0.15);
    }
</style>

<div class="page-wrapper">
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
        
        <!-- HEADER PANEL -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-shrink: 0;">
            <div>
                <h1 style="color: #f43f5e; font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 10px rgba(244, 63, 94, 0.3);">
                    RIWAYAT KASIR OFFLINE
                </h1>
                <p style="color: var(--text-muted, #64748b); font-size: 0.75rem; margin-top: 4px; font-family: 'Inter', sans-serif; margin-bottom: 0;">
                    Log mutasi manifest transaksi penjualan langsung di toko fisik (On-Site Terminal) dan cetak ulang nota lunas.
                </p>
            </div>
        </div>

        <!-- FILTER & ENGINE PENCARIAN -->
        <div class="panel-card" style="padding: 12px 20px; flex-shrink: 0;">
            <form action="" method="GET" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                
                <!-- Input Pencarian -->
                <div style="display: flex; flex-direction: column; gap: 4px; flex-grow: 1; min-width: 250px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--cyan-accent, #00f2fe); font-weight: bold; letter-spacing: 0.5px;">SEARCH OFFLINE MANIFEST</label>
                    <div class="input-box">
                        <input type="text" name="search" class="input-control" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" placeholder="Cari ID order, Nota Transaksi, atau nama petugas kasir...">
                    </div>
                </div>

                <!-- Input Filter Tanggal Mulai -->
                <div style="display: flex; flex-direction: column; gap: 4px; width: 160px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--cyan-accent, #00f2fe); font-weight: bold; letter-spacing: 0.5px;">START DATE</label>
                    <div class="input-box">
                        <input type="date" name="date_start" class="input-control" value="<?= isset($_GET['date_start']) ? htmlspecialchars($_GET['date_start']) : ''; ?>" style="cursor: pointer;">
                    </div>
                </div>

                <!-- Input Filter Tanggal Selesai -->
                <div style="display: flex; flex-direction: column; gap: 4px; width: 160px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--cyan-accent, #00f2fe); font-weight: bold; letter-spacing: 0.5px;">END DATE</label>
                    <div class="input-box">
                        <input type="date" name="date_end" class="input-control" value="<?= isset($_GET['date_end']) ? htmlspecialchars($_GET['date_end']) : ''; ?>" style="cursor: pointer;">
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div style="display: flex; gap: 8px; align-self: flex-end; margin-bottom: 2px;">
                    <button type="submit" class="btn-cyber-primary">
                        SEARCH LOG
                    </button>
                    <?php if(isset($_GET['search']) || isset($_GET['date_start']) || isset($_GET['date_end'])): ?>
                        <a href="riwayat_kasir.php" class="btn-cyber-reset">
                            RESET
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- MAIN DATA TABLE FRAME -->
        <div class="panel-card" style="border-radius: 16px; padding: 20px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden;">
            <div style="flex-grow: 1; overflow-y: auto;" class="custom-scrollbar">
                <table style="width: 100%; border-collapse: collapse; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 2px solid var(--border-color, rgba(255,255,255,0.1)); font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: var(--text-muted, #64748b); letter-spacing: 0.5px;">
                            <th style="padding: 12px 10px; width: 80px;">ORDER_ID</th>
                            <th style="padding: 12px 10px; width: 180px;">NOTA TRANSAKSI</th>
                            <th style="padding: 12px 10px;">PETUGAS KASIR (ADMIN)</th>
                            <th style="padding: 12px 10px; width: 80px; text-align: center;">TIPE</th>
                            <th style="padding: 12px 10px; width: 140px;">WAKTU TRANSAKSI</th>
                            <th style="padding: 12px 10px; width: 130px; text-align: right;">POTONGAN/DISC</th>
                            <th style="padding: 12px 10px; width: 140px; text-align: right;">TOTAL BAYAR</th>
                            <th style="padding: 12px 10px; width: 100px; text-align: center;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody style="color: var(--text-main, #f1f5f9);">
                        <?php if (empty($list_pesanan)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-muted, #64748b); font-family: 'Orbitron', sans-serif; font-size: 0.75rem;">
                                    EMPTY_MANIFEST: Tidak ada data riwayat transaksi kasir offline.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($list_pesanan as $row): ?>
                                <tr class="table-row-hover">
                                    <td style="padding: 12px 10px; font-weight: 700; color: var(--text-muted, #64748b); font-family: 'Orbitron', sans-serif;">
                                        #<?= $row['id_order']; ?>
                                    </td>
                                    <td style="padding: 12px 10px; font-weight: bold; color: #f43f5e; font-family: 'Orbitron', sans-serif; letter-spacing: 0.5px;">
                                        <?= htmlspecialchars($row['nota_transaksi']); ?>
                                    </td>
                                    <td style="padding: 12px 10px;">
                                        <div style="font-weight: 600; color: var(--text-main, #f1f5f9);"><?= htmlspecialchars($row['nama_lengkap']); ?></div>
                                        <div style="font-size: 0.7rem; color: var(--text-muted, #64748b);">Operator ID: UID-<?= $row['id_user']; ?></div>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <span style="font-size: 0.65rem; font-weight: bold; padding: 2px 8px; border-radius: 4px; background: rgba(244, 63, 94, 0.15); color: #f43f5e; border: 1px solid rgba(244, 63, 94, 0.3); font-family: 'Orbitron', sans-serif;">
                                            <?= strtoupper($row['tipe_penjualan']); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px 10px; font-size: 0.8rem; color: var(--text-sub, #cbd5e1);">
                                        <?= date('d/m/Y H:i', strtotime($row['tanggal_transaksi'])); ?>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: right; color: var(--text-muted, #64748b); font-family: 'Orbitron', sans-serif;">
                                        Rp <?= isset($row['diskon']) ? number_format($row['diskon'], 0, ',', '.') : '0'; ?>
                                    </td>
                                    <td style="padding: 12px 10px; font-weight: 700; text-align: right; color: #10b981; font-family: 'Orbitron', sans-serif;">
                                        Rp <?= number_format($row['total_bayar'], 0, ',', '.'); ?>
                                    </td>
                                    <!-- Tombol Detail & Cetak -->
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <div style="display: flex; gap: 6px; justify-content: center;">
                                            <button type="button" onclick="openDetailModal(<?= htmlspecialchars(json_encode($row)); ?>)" class="btn-action-detail" title="Lihat Detail Transaksi">
                                                👁️
                                            </button>
                                            <a href="cetak_nota.php?id_order=<?= $row['id_order']; ?>" target="_blank" class="btn-action-print" title="Cetak Nota">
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

<!-- ==========================================
MODAL COMPONENT (DETAIL OFFLINE MANIFEST)
========================================== -->
<div id="detailModal" style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0, 0, 0, 0.75); z-index: 9999; justify-content: center; align-items: center; backdrop-filter: blur(6px);">
    <div class="modal-box" style="border-radius: 16px; width: 90%; max-width: 600px; font-family: 'Inter', sans-serif; display: flex; flex-direction: column; max-height: 85vh; overflow: hidden;">
        <!-- Modal Header -->
        <div style="padding: 16px 24px; border-bottom: 1px solid var(--border-color, rgba(255,255,255,0.1)); display: flex; justify-content: space-between; align-items: center; background: rgba(0, 0, 0, 0.2);">
            <h3 style="margin: 0; color: #f43f5e; font-family: 'Orbitron', sans-serif; font-size: 0.95rem; letter-spacing: 0.5px;" id="modalTitle">DETAIL_MANIFEST_#</h3>
            <button onclick="closeDetailModal()" style="background: transparent; border: none; color: var(--text-muted, #64748b); font-size: 1.2rem; cursor: pointer;">&times;</button>
        </div>
        <!-- Modal Content -->
        <div style="padding: 24px; color: var(--text-main, #f1f5f9); overflow-y: auto; font-size: 0.85rem;" class="custom-scrollbar" id="modalContent">
            Loading data dari core server...
        </div>
        <!-- Modal Footer -->
        <div style="padding: 12px 24px; border-top: 1px solid var(--border-color, rgba(255,255,255,0.1)); display: flex; justify-content: flex-end; background: rgba(0, 0, 0, 0.2);">
            <button onclick="closeDetailModal()" style="background: rgba(255,255,255,0.05); border: 1px solid var(--border-color, rgba(255,255,255,0.15)); color: var(--text-main, #ffffff); padding: 6px 16px; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-size: 0.7rem; cursor: pointer; font-weight: bold;">CLOSE WINDOW</button>
        </div>
    </div>
</div>

<script>
function openDetailModal(orderData) {
    const modal = document.getElementById('detailModal');
    const title = document.getElementById('modalTitle');
    const content = document.getElementById('modalContent');
    
    title.innerText = `DETAIL OFFLINE MANIFEST #${orderData.id_order} [${orderData.nota_transaksi}]`;
    content.innerHTML = `<div style="text-align:center; padding: 20px; color:var(--text-muted, #64748b);">Mengambil rincian item belanja...</div>`;
    modal.style.display = 'flex';

    // Fetch data item pesanan dari endpoint pembantu secara async
    fetch(`ambil_detail_item.php?id_order=${orderData.id_order}`)
        .then(response => response.json())
        .then(items => {
            let itemsHtml = '';

            if(items.length === 0) {
                itemsHtml = `<tr><td colspan="4" style="text-align:center; padding: 10px; color:var(--text-muted, #64748b);">Tidak ada rincian produk.</td></tr>`;
            } else {
                items.forEach(item => {
                    let subtotal = item.harga_satuan * item.jumlah;
                    itemsHtml += `
                        <tr style="border-bottom: 1px solid var(--border-color, rgba(255,255,255,0.05));">
                            <td style="padding: 8px 0; color:var(--text-main, #f1f5f9); font-weight: 500;">${item.nama_produk}</td>
                            <td style="padding: 8px 0; text-align: center; color:var(--text-sub, #cbd5e1);">${item.jumlah}</td>
                            <td style="padding: 8px 0; text-align: right; color:var(--text-sub, #cbd5e1);">Rp ${parseInt(item.harga_satuan).toLocaleString('id-ID')}</td>
                            <td style="padding: 8px 0; text-align: right; color:#f43f5e; font-weight: 600;">Rp ${subtotal.toLocaleString('id-ID')}</td>
                        </tr>
                    `;
                });
            }

            content.innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px; background: rgba(0,0,0,0.2); padding: 12px; border-radius: 8px; border: 1px solid var(--border-color, rgba(255,255,255,0.08));">
                    <div>
                        <div style="color:var(--text-muted, #64748b); font-size:0.7rem;">PETUGAS KASIR</div>
                        <div style="font-weight:bold; color:var(--text-main, #f1f5f9);">${orderData.nama_lengkap}</div>
                    </div>
                    <div>
                        <div style="color:var(--text-muted, #64748b); font-size:0.7rem;">METODE PENJUALAN</div>
                        <div style="font-weight:bold; color:#f43f5e;">${orderData.tipe_penjualan}</div>
                    </div>
                    <div>
                        <div style="color:var(--text-muted, #64748b); font-size:0.7rem;">WAKTU TRANSAKSI</div>
                        <div style="color:var(--text-sub, #cbd5e1);">${new Date(orderData.tanggal_transaksi).toLocaleString('id-ID')}</div>
                    </div>
                    <div>
                        <div style="color:var(--text-muted, #64748b); font-size:0.7rem;">STATUS SISTEM</div>
                        <div style="color:#10b981; font-weight:bold;">LUNAS / SELESAI</div>
                    </div>
                </div>

                <h4 style="font-family:'Orbitron', sans-serif; color:var(--cyan-accent, #00f2fe); font-size:0.75rem; margin-bottom: 8px; letter-spacing:0.5px;">MANIFEST ITEMS LIST</h4>
                <table style="width:100%; border-collapse:collapse; font-size:0.8rem;">
                    <thead>
                        <tr style="border-bottom: 2px solid var(--border-color, rgba(255,255,255,0.1)); color:var(--text-muted, #64748b); font-size:0.7rem;">
                            <th style="text-align:left; padding-bottom:6px;">PRODUK</th>
                            <th style="text-align:center; padding-bottom:6px; width:50px;">QTY</th>
                            <th style="text-align:right; padding-bottom:6px; width:100px;">HARGA</th>
                            <th style="text-align:right; padding-bottom:6px; width:110px;">SUBTOTAL</th>
                        </tr>
                    </thead>
                    <tbody>${itemsHtml}</tbody>
                </table>

                <div style="margin-top: 20px; padding-top: 12px; border-top: 1px solid var(--border-color, rgba(255,255,255,0.1)); display: flex; flex-direction: column; gap: 6px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem;">
                        <span style="color:var(--text-muted, #64748b);">POTONGAN DISKON</span>
                        <span style="font-family:'Orbitron', sans-serif; color:var(--text-muted, #64748b);">Rp ${parseInt(orderData.diskon || 0).toLocaleString('id-ID')}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-family:'Orbitron', sans-serif; font-weight:bold; color:var(--text-sub, #cbd5e1);">TOTAL NET PAYMENT</span>
                        <span style="font-family:'Orbitron', sans-serif; font-size:1.1rem; font-weight:900; color:#10b981;">Rp ${parseInt(orderData.total_bayar).toLocaleString('id-ID')}</span>
                    </div>
                </div>
            `;
        })
        .catch(err => {
            content.innerHTML = `<div style="text-align:center; padding: 20px; color:#f43f5e;">DATABASE ERROR: Gagal memuat data item.</div>`;
        });
}

function closeDetailModal() {
    document.getElementById('detailModal').style.display = 'none';
}
</script>