<?php
// admin/riwayat_pembelian.php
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
// QUERY RETRIEVE DATA SUPPLY ORDERS & FILTER
// ==========================================
$conditions = [];
$params = [];

// Filter Pencarian Tekstual (Nota Pembelian atau Nama Supplier)
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = "%" . trim($_GET['search']) . "%";
    $conditions[] = "(so.id_supply LIKE :search OR so.nota_pembelian LIKE :search OR s.nama_supplier LIKE :search)";
    $params[':search'] = $search;
}

// Filter Berdasarkan Tanggal Mulai
if (isset($_GET['date_start']) && !empty(trim($_GET['date_start']))) {
    $conditions[] = "DATE(so.tanggal) >= :date_start";
    $params[':date_start'] = trim($_GET['date_start']);
}

// Filter Berdasarkan Tanggal Selesai
if (isset($_GET['date_end']) && !empty(trim($_GET['date_end']))) {
    $conditions[] = "DATE(so.tanggal) <= :date_end";
    $params[':date_end'] = trim($_GET['date_end']);
}

$where_sql = !empty($conditions) ? " WHERE " . implode(" AND ", $conditions) : "";

try {
    // INNER JOIN ke tabel suppliers untuk menarik data supplier resmi
    $query = $pdo->prepare("SELECT so.*, s.nama_supplier, s.kontak_person 
                            FROM supply_orders so 
                            INNER JOIN suppliers s ON so.id_supplier = s.id_supplier" 
                            . $where_sql . 
                            " ORDER BY so.tanggal DESC, so.id_supply DESC");
    $query->execute($params);
    $list_pembelian = $query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $list_pembelian = [];
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; overflow: hidden;">
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
        
        <!-- HEADER PANEL -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-shrink: 0;">
            <div>
                <h1 style="color: #f43f5e; font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 15px rgba(244, 63, 94, 0.4);">
                    RIWAYAT PEMBELIAN SUPPLIER
                </h1>
                <p style="color: #64748b; font-size: 0.75rem; margin-top: 4px; font-family: 'Inter', sans-serif; margin-bottom: 0;">
                    Log mutasi masuk manifest restock komparasi suplai barang, tracking biaya logistik ekspedisi, dan monitoring invoice supplier.
                </p>
            </div>
        </div>

        <!-- FILTER & ENGINE PENCARIAN -->
        <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 12px; padding: 12px 20px; flex-shrink: 0;">
            <form action="" method="GET" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                
                <!-- Input Pencarian -->
                <div style="display: flex; flex-direction: column; gap: 4px; flex-grow: 1; min-width: 250px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">SEARCH SUPPLY MANIFEST</label>
                    <div style="display: flex; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 8px 12px;">
                        <input type="text" name="search" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" placeholder="Cari ID supply, Nota Pembelian, atau nama supplier..." style="background: transparent; border: none; color: #fff; font-size: 0.8rem; width: 100%; outline: none; font-family: 'Inter', sans-serif;">
                    </div>
                </div>

                <!-- Input Filter Tanggal Mulai -->
                <div style="display: flex; flex-direction: column; gap: 4px; width: 160px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">START DATE</label>
                    <div style="display: flex; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 7px 12px;">
                        <input type="date" name="date_start" value="<?= isset($_GET['date_start']) ? htmlspecialchars($_GET['date_start']) : ''; ?>" style="background: transparent; border: none; color: #fff; font-size: 0.8rem; width: 100%; outline: none; font-family: 'Inter', sans-serif; color-scheme: dark; cursor: pointer;">
                    </div>
                </div>

                <!-- Input Filter Tanggal Selesai -->
                <div style="display: flex; flex-direction: column; gap: 4px; width: 160px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">END DATE</label>
                    <div style="display: flex; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 7px 12px;">
                        <input type="date" name="date_end" value="<?= isset($_GET['date_end']) ? htmlspecialchars($_GET['date_end']) : ''; ?>" style="background: transparent; border: none; color: #fff; font-size: 0.8rem; width: 100%; outline: none; font-family: 'Inter', sans-serif; color-scheme: dark; cursor: pointer;">
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div style="display: flex; gap: 8px; align-self: flex-end; margin-bottom: 2px;">
                    <button type="submit" style="background: rgba(244, 63, 94, 0.1); border: 1px solid #f43f5e; color: #f43f5e; padding: 8px 20px; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: bold; cursor: pointer; transition: all 0.2s;">
                        SEARCH LOG
                    </button>
                    <?php if(isset($_GET['search']) || isset($_GET['date_start']) || isset($_GET['date_end'])): ?>
                        <a href="riwayat_pembelian.php" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.1); color: #64748b; padding: 8px 14px; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: bold; text-decoration: none; text-align: center; line-height: 1.2;">
                            RESET
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- MAIN DATA TABLE FRAME -->
        <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.04); padding: 20px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; backdrop-filter: blur(10px);">
            <div style="flex-grow: 1; overflow-y: auto;" class="custom-scrollbar">
                <table style="width: 100%; border-collapse: collapse; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; letter-spacing: 0.5px;">
                            <th style="padding: 12px 10px; width: 80px;">SUPPLY ID</th>
                            <th style="padding: 12px 10px; width: 180px;">NOTA PEMBELIAN</th>
                            <th style="padding: 12px 10px;">PROVIDER SUPPLIER</th>
                            <th style="padding: 12px 10px; width: 140px;">WAKTU SUPPLY</th>
                            <th style="padding: 12px 10px; width: 120px; text-align: right;">BIAYA KIRIM</th>
                            <th style="padding: 12px 10px; width: 120px; text-align: right;">BIAYA LAIN</th>
                            <th style="padding: 12px 10px; width: 140px; text-align: right;">TOTAL BELI</th>
                            <th style="padding: 12px 10px; width: 100px; text-align: center;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody style="color: #e2e8f0;">
                        <?php if (empty($list_pembelian)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 30px; color: #64748b; font-family: 'Orbitron', sans-serif; font-size: 0.75rem;">EMPTY MANIFEST: Tidak ada data riwayat restock pembelian supplier.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($list_pembelian as $row): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);" class="table-row-hover">
                                    <td style="padding: 12px 10px; font-weight: 700; color: #64748b; font-family: 'Orbitron', sans-serif;">#<?= $row['id_supply']; ?></td>
                                    <td style="padding: 12px 10px; font-weight: bold; color: #f43f5e; font-family: 'Orbitron', sans-serif; letter-spacing: 0.5px;">
                                        <?= htmlspecialchars($row['nota_pembelian']); ?>
                                    </td>
                                    <td style="padding: 12px 10px;">
                                        <div style="font-weight: 600; color: #fff;"><?= htmlspecialchars($row['nama_supplier']); ?></div>
                                        <div style="font-size: 0.7rem; color: #64748b;">CP: <?= htmlspecialchars($row['kontak_person'] ?? '-'); ?></div>
                                    </td>
                                    <td style="padding: 12px 10px; font-size: 0.8rem; color: #94a3b8;">
                                        <?= date('d/m/Y H:i', strtotime($row['tanggal'])); ?>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: right; color: #64748b; font-family: 'Orbitron', sans-serif;">
                                        Rp <?= number_format($row['biaya_kirim'], 0, ',', '.'); ?>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: right; color: #64748b; font-family: 'Orbitron', sans-serif;">
                                        Rp <?= number_format($row['biaya_lainnya'], 0, ',', '.'); ?>
                                    </td>
                                    <td style="padding: 12px 10px; font-weight: 700; text-align: right; color: #10b981; font-family: 'Orbitron', sans-serif;">
                                        Rp <?= number_format($row['total_bayar'], 0, ',', '.'); ?>
                                    </td>
                                    <!-- Kolom Aksi -->
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <div style="display: flex; gap: 6px; justify-content: center;">
                                            <!-- Tombol Detail Manifest -->
                                            <button type="button" onclick="openSupplyDetailModal(<?= htmlspecialchars(json_encode($row)); ?>)" class="btn-action-detail" title="Lihat Detail Supply">
                                                👁️
                                            </button>
                                            <!-- Tombol Cetak Nota Preorder -->
                                            <a href="cetak_nota_preorder.php?id_supply=<?= $row['id_supply']; ?>" target="_blank" class="btn-action-detail" title="Cetak Nota Preorder" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center;">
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
MODAL COMPONENT (DETAIL SUPPLY MANIFEST)
========================================== -->
<div id="supplyDetailModal" style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.85); z-index: 9999; justify-content: center; align-items: center; backdrop-filter: blur(5px);">
    <div style="background: #0b0f19; border: 1px solid #f43f5e; border-radius: 16px; width: 90%; max-width: 600px; box-shadow: 0 0 30px rgba(244, 63, 94, 0.2); font-family: 'Inter', sans-serif; display: flex; flex-direction: column; max-height: 85vh; overflow: hidden;">
        <!-- Modal Header -->
        <div style="padding: 16px 24px; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; color: #f43f5e; font-family: 'Orbitron', sans-serif; font-size: 1rem;" id="modalTitle">DETAIL SUPPLY MANIFEST</h3>
            <button onclick="closeSupplyDetailModal()" style="background: transparent; border: none; color: #64748b; font-size: 1.2rem; cursor: pointer; hover: color: #fff;">&times;</button>
        </div>
        <!-- Modal Content -->
        <div style="padding: 24px; color: #e2e8f0; overflow-y: auto; font-size: 0.85rem;" class="custom-scrollbar" id="modalContent">
            Loading data dari inventory core...
        </div>
        <!-- Modal Footer -->
        <div style="padding: 12px 24px; border-top: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: flex-end; background: rgba(0,0,0,0.2);">
            <button onclick="closeSupplyDetailModal()" style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 6px 16px; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-size: 0.7rem; cursor: pointer;">CLOSE WINDOW</button>
        </div>
    </div>
</div>

<script>
function openSupplyDetailModal(supplyData) {
    const modal = document.getElementById('supplyDetailModal');
    const title = document.getElementById('modalTitle');
    const content = document.getElementById('modalContent');
    
    title.innerText = `DETAIL SUPPLY MANIFEST #${supplyData.id_supply} [${supplyData.nota_pembelian}]`;
    content.innerHTML = `<div style="text-align:center; padding: 20px; color:#64748b;">Mengambil rincian supply produk...</div>`;
    modal.style.display = 'flex';

    // Fetch data item pembelian via AJAX helper (ambil_detail_pembelian.php)
    fetch(`ambil_detail_pembelian.php?id_supply=${supplyData.id_supply}`)
        .then(response => response.json())
        .then(items => {
            let itemsHtml = '';

            if(items.length === 0) {
                itemsHtml = `<tr><td colspan="4" style="text-align:center; padding: 10px; color:#64748b;">Tidak ada rincian log produk masuk.</td></tr>`;
            } else {
                items.forEach(item => {
                    let subtotal = item.harga_beli * item.jumlah;
                    itemsHtml += `
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);">
                            <td style="padding: 8px 0; color:#fff;">${item.nama_produk}</td>
                            <td style="padding: 8px 0; text-align: center;">${item.jumlah}</td>
                            <td style="padding: 8px 0; text-align: right;">Rp ${parseInt(item.harga_beli).toLocaleString('id-ID')}</td>
                            <td style="padding: 8px 0; text-align: right; color:#f43f5e;">Rp ${subtotal.toLocaleString('id-ID')}</td>
                        </tr>
                    `;
                });
            }

            content.innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px; background: rgba(255,255,255,0.01); padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.03);">
                    <div>
                        <div style="color:#64748b; font-size:0.7rem;">PROVIDER SUPPLIER</div>
                        <div style="font-weight:bold; color:#fff;">${supplyData.nama_supplier}</div>
                    </div>
                    <div>
                        <div style="color:#64748b; font-size:0.7rem;">LOGISTICS OPERATOR</div>
                        <div style="font-weight:bold; color:#f43f5e;">INVENTORY RESTOCK</div>
                    </div>
                    <div>
                        <div style="color:#64748b; font-size:0.7rem;">WAKTU SUPPLY LOG</div>
                        <div>${new Date(supplyData.tanggal).toLocaleString('id-ID')}</div>
                    </div>
                    <div>
                        <div style="color:#64748b; font-size:0.7rem;">STATUS SYSTEM</div>
                        <div style="color:#10b981; font-weight:bold;">VERIFIED INBOUND</div>
                    </div>
                </div>

                <h4 style="font-family:'Orbitron', sans-serif; color:#94a3b8; font-size:0.75rem; margin-bottom: 8px; letter-spacing:0.5px;">SUPPLY ITEMS LIST</h4>
                <table style="width:100%; border-collapse:collapse; font-size:0.8rem;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); color:#64748b; font-size:0.7rem;">
                            <th style="text-align:left; padding-bottom:6px;">PRODUK</th>
                            <th style="text-align:center; padding-bottom:6px; width:50px;">QTY</th>
                            <th style="text-align:right; padding-bottom:6px; width:100px;">HARGA BELI</th>
                            <th style="text-align:right; padding-bottom:6px; width:110px;">SUBTOTAL</th>
                        </tr>
                    </thead>
                    <tbody>${itemsHtml}</tbody>
                </table>

                <div style="margin-top: 20px; padding-top: 12px; border-top: 1px solid rgba(255,255,255,0.1); display: flex; flex-direction: column; gap: 6px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem;">
                        <span style="color:#64748b;">SHIPPING FEE (BIAYA KIRIM)</span>
                        <span style="font-family:'Orbitron', sans-serif; color:#64748b;">Rp ${parseInt(supplyData.biaya_kirim || 0).toLocaleString('id-ID')}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem;">
                        <span style="color:#64748b;">OTHER FEES (BIAYA LAINNYA)</span>
                        <span style="font-family:'Orbitron', sans-serif; color:#64748b;">Rp ${parseInt(supplyData.biaya_lainnya || 0).toLocaleString('id-ID')}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-family:'Orbitron', sans-serif; font-weight:bold; color:#64748b;">TOTAL GROSS COST</span>
                        <span style="font-family:'Orbitron', sans-serif; font-size:1.1rem; font-weight:900; color:#10b981;">Rp ${parseInt(supplyData.total_bayar).toLocaleString('id-ID')}</span>
                    </div>
                </div>
            `;
        })
        .catch(err => {
            content.innerHTML = `<div style="text-align:center; padding: 20px; color:#ef4444;">DATABASE_ERROR: Gagal memuat data item supply log.</div>`;
        });
}

function closeSupplyDetailModal() {
    document.getElementById('supplyDetailModal').style.display = 'none';
}
</script>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 5px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.01); }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(244, 63, 94, 0.1); border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(244, 63, 94, 0.3); }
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
    .btn-action-detail:hover { background: rgba(244, 63, 94, 0.1); border-color: #f43f5e; }
</style>