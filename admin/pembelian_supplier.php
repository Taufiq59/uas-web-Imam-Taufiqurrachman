<?php
// admin/pembelian_supplier.php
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
$id_supply_sukses = null; 

// ==========================================
// 1. ENGINE PROSES RESTOCK SUPPLIER (POST)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'restock_supplier') {
    $id_supplier = isset($_POST['id_supplier']) ? intval($_POST['id_supplier']) : 0;
    $produk_masuk = $_POST['produk'] ?? []; 
    $harga_beli_input = $_POST['harga_custom'] ?? []; 
    $biaya_kirim = isset($_POST['biaya_kirim']) ? intval($_POST['biaya_kirim']) : 0;
    $biaya_lainnya = isset($_POST['biaya_lainnya']) ? intval($_POST['biaya_lainnya']) : 0;

    if ($id_supplier <= 0) {
        $status_msg = 'error';
        $message = "RESTOCK_FAILED: Supplier vendor belum dipilih.";
    } elseif ($biaya_kirim < 0) {
        $status_msg = 'error';
        $message = "RESTOCK_FAILED: Biaya kirim tidak boleh bernilai negatif.";
    } elseif (empty($produk_masuk)) {
        $status_msg = 'error';
        $message = "RESTOCK_FAILED: Manifes komponen kosong.";
    } else {
        try {
            $pdo->beginTransaction();

            $nota_pembelian = "SUP-" . date('YmdHis') . rand(10, 99);
            
            // Simpan log master supply
            $subtotal_kotor = 0;
            foreach ($produk_masuk as $id_produk => $jumlah) {
                $jumlah = intval($jumlah);
                $harga_beli_satuan = isset($harga_beli_input[$id_produk]) ? intval($harga_beli_input[$id_produk]) : 0;
                $subtotal_kotor += ($harga_beli_satuan * $jumlah);
            }
            $grand_total_supply = $subtotal_kotor + $biaya_kirim + $biaya_lainnya;

            $stmt_master = $pdo->prepare("INSERT INTO supply_orders (nota_pembelian, id_supplier, total_bayar, biaya_kirim, biaya_lainnya, tanggal) VALUES (:nota, :id_sup, :total, :kirim, :lain, CURRENT_TIMESTAMP)");
            $stmt_master->execute([
                ':nota' => $nota_pembelian,
                ':id_sup' => $id_supplier,
                ':total' => $grand_total_supply,
                ':kirim' => $biaya_kirim,
                ':lain' => $biaya_lainnya
            ]);
            
            $id_supply_baru = $pdo->lastInsertId();

            $stmt_insert_detail = $pdo->prepare("INSERT INTO supply_purchase_details (id_supply, id_produk, jumlah, harga_beli) VALUES (:id_supply, :id_prod, :qty, :harga)");
            $stmt_tambah_stok = $pdo->prepare("UPDATE products SET stok = stok + :qty WHERE id_produk = :id_prod");

            foreach ($produk_masuk as $id_produk => $jumlah) {
                $jumlah = intval($jumlah);
                if ($jumlah <= 0) continue;

                $harga_beli_satuan = isset($harga_beli_input[$id_produk]) ? intval($harga_beli_input[$id_produk]) : 0;
                if ($harga_beli_satuan < 0) {
                    throw new Exception("INVALID_PRICE: Nilai harga input tidak valid.");
                }

                $stmt_insert_detail->execute([
                    ':id_supply' => $id_supply_baru,
                    ':id_prod'   => $id_produk,
                    ':qty'       => $jumlah,
                    ':harga'     => $harga_beli_satuan
                ]);

                $stmt_tambah_stok->execute([
                    ':qty'     => $jumlah,
                    ':id_prod' => $id_produk
                ]);
            }

            $pdo->commit();
            $status_msg = 'success';
            $message = "RESTOCK_SUCCESS: Manifes $nota_pembelian berhasil diproses.";
            $id_supply_sukses = $id_supply_baru; 
        } catch (Exception $e) {
            $pdo->rollBack();
            $status_msg = 'error';
            $message = $e->getMessage();
        }
    }
}

// ==========================================
// 2. RETRIEVE MASTER DATA SUPPLIER & PRODUK
// ==========================================
try {
    $query_sup = $pdo->query("SELECT * FROM suppliers ORDER BY nama_supplier ASC");
    $list_supplier = $query_sup->fetchAll(PDO::FETCH_ASSOC);

    $query_prod = $pdo->query("SELECT * FROM products ORDER BY kategori ASC, nama_produk ASC");
    $list_produk = $query_prod->fetchAll(PDO::FETCH_ASSOC);
    
    $query_kat = $pdo->query("SELECT DISTINCT kategori FROM products ORDER BY kategori ASC");
    $list_kategori = $query_kat->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $list_supplier = [];
    $list_produk = [];
    $list_kategori = [];
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="sup-page-container">
    <form action="" method="POST" class="sup-main-form">
        <input type="hidden" name="action" value="restock_supplier">

        <div class="sup-content-grid">
            
            <!-- PANEL KIRI: DAFTAR INVENTARIS HARDWARE -->
            <div class="sup-left-panel">
                
                <div style="flex-shrink: 0;">
                    <h1 class="sup-page-title">
                        SUPPLIER RESTOCK
                    </h1>
                    
                    <div class="sup-search-row">
                        <div class="sup-input-box flex-2">
                            <span class="search-label">SEARCH:</span>
                            <input type="text" id="search-hardware" oninput="liveSearchHardware()" placeholder="Ketik nama komponen atau tipe hardware..." class="custom-input-transparent">
                        </div>
                        <div class="sup-input-box flex-1">
                            <select id="filter-kategori" onchange="liveSearchHardware()" class="custom-select-transparent">
                                <option value="" class="select-opt">-- SEMUA KATEGORI --</option>
                                <?php foreach($list_kategori as $kat): ?>
                                    <option value="<?= htmlspecialchars($kat); ?>" class="select-opt"><?= htmlspecialchars($kat); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert-banner <?= $status_msg === 'success' ? 'alert-success' : 'alert-error'; ?>">
                        <?= htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- GRID STOK PRODUK -->
                <div class="sup-grid-card">
                    <div class="custom-scrollbar grid-scroll-area">
                        <div id="hardware-grid" class="hardware-grid-layout">
                            <?php foreach ($list_produk as $prod): ?>
                                <div class="product-item-card" data-nama="<?= strtolower($prod['nama_produk'] . ' ' . ($prod['socket_cpu'] ?? '')); ?>" data-kategori="<?= htmlspecialchars($prod['kategori']); ?>">
                                    <div>
                                        <span class="badge-kategori">
                                            <?= htmlspecialchars($prod['kategori']); ?>
                                        </span>
                                        
                                        <!-- Judul Produk -->
                                        <h4 class="product-title">
                                            <?= htmlspecialchars($prod['nama_produk']); ?>
                                        </h4>
                                        
                                        <!-- Detail Stok & Socket -->
                                        <div class="product-info-text">
                                            <span>Stok saat ini: <strong class="text-highlight-cyan"><?= $prod['stok']; ?></strong></span>
                                            <span style="font-weight: 600;"><?= htmlspecialchars($prod['socket_cpu'] ?? '-'); ?></span>
                                        </div>
                                    </div>
                                    <div>
                                        <!-- Harga Beli -->
                                        <div class="product-price-tag">
                                            Harga Beli: Rp <?= number_format($prod['harga_beli'], 0, ',', '.'); ?>
                                        </div>
                                        
                                        <!-- Tombol Restock -->
                                        <button type="button" onclick="tambahKeManifest(<?= $prod['id_produk']; ?>, '<?= htmlspecialchars(addslashes($prod['nama_produk'])); ?>', <?= $prod['harga_beli']; ?>)" class="btn-add">
                                            SELECT FOR RESTOCK
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div id="search-empty-msg" class="empty-search-text">NOT FOUND: Komponen tidak terdeteksi.</div>
                    </div>
                </div>
            </div>

            <!-- PANEL KANAN: LIVE BILLING MANIFEST (RESTOCK SUPPLIER) -->
            <div class="sup-right-panel">
                <h3 class="panel-section-title">
                    LIVE BILLING MANIFEST
                </h3>

                <!-- Seleksi Vendor Resmi -->
                <div class="vendor-select-group">
                    <label class="sup-field-label">VENDOR SUPPLIER</label>
                    <select name="id_supplier" required class="vendor-select-field">
                        <option value="">-- SELEKSI VENDOR RESMI --</option>
                        <?php foreach($list_supplier as $sup): ?>
                            <option value="<?= $sup['id_supplier']; ?>"><?= htmlspecialchars($sup['nama_supplier']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Container Item Terseleksi -->
                <div id="keranjang-container" class="cart-scroll-container custom-scrollbar">
                    <div id="cart-empty-msg" class="cart-empty-text">
                        NO ITEMS SELECTED
                    </div>
                </div>

                <!-- Bagian Kalkulasi Finansial & Input Biaya Tambahan -->
                <div class="financial-summary-card">
                    
                    <!-- Input Biaya Kirim -->
                    <div class="financial-row">
                        <label class="sup-field-label font-bold text-sub">BIAYA KIRIM *</label>
                        <input type="number" id="biaya_kirim" name="biaya_kirim" value="0" min="0" required oninput="hitungTotalFinansial()" class="cost-input cost-input-cyan">
                    </div>

                    <!-- Input Biaya Lainnya -->
                    <div class="financial-row">
                        <label class="sup-field-label font-bold text-muted">BIAYA LAINNYA</label>
                        <input type="number" id="biaya_lainnya" name="biaya_lainnya" value="0" min="0" oninput="hitungTotalFinansial()" class="cost-input cost-input-purple">
                    </div>

                    <div class="subtotal-row">
                        <span>Subtotal Pengeluaran</span>
                        <span id="label-subtotal" class="subtotal-val">Rp 0</span>
                    </div>

                    <div class="grandtotal-row">
                        <span class="grandtotal-title">TOTAL TAGIHAN</span>
                        <span id="grand-total-label" class="grandtotal-val">
                            Rp 0
                        </span>
                    </div>
                </div>

                <button type="submit" id="btn-checkout" class="btn-checkout" disabled>
                 CHECKOUT
                </button>
            </div>

        </div>
    </form>

    <?php include '../includes/footer.php'; ?>
</div>

<!-- ==========================================
// 3. ENGINE JAVASCRIPT LOGISTIK RESTOCK
// ========================================== -->
<script>
let manifestRestock = {};

window.addEventListener('DOMContentLoaded', () => {
    <?php if ($status_msg === 'success' && !is_null($id_supply_sukses)): ?>
        const urlCetak = `cetak_nota_preorder.php?id_supply=${<?= $id_supply_sukses; ?>}`;
        const lebar = 750, tinggi = 700;
        const kiri = (screen.width / 2) - (lebar / 2);
        const atas = (screen.height / 2) - (tinggi / 2);
        
        window.open(urlCetak, 'Cetak Nota Preorder', `width=${lebar},height=${tinggi},top=${atas},left=${kiri},toolbar=no,menubar=no,scrollbars=yes,resizable=yes`);
    <?php endif; ?>
});

function liveSearchHardware() {
    const inputSearch = document.getElementById('search-hardware').value.toLowerCase();
    const selectKategori = document.getElementById('filter-kategori').value;
    const cards = document.getElementsByClassName('product-item-card');
    
    let itemsFound = 0;

    for (let i = 0; i < cards.length; i++) {
        const cardName = cards[i].getAttribute('data-nama');
        const cardKategori = cards[i].getAttribute('data-kategori');

        const matchSearch = cardName.includes(inputSearch);
        const matchKategori = (selectKategori === "") || (cardKategori === selectKategori);

        if (matchSearch && matchKategori) {
            cards[i].style.display = 'flex';
            itemsFound++;
        } else {
            cards[i].style.display = 'none';
        }
    }
    document.getElementById('search-empty-msg').style.display = (itemsFound === 0) ? 'block' : 'none';
}

function ubahHargaBeliCustom(id, value) {
    let hargaBaru = parseInt(value, 10);
    if (isNaN(hargaBaru) || hargaBaru < 0) hargaBaru = 0;
    
    manifestRestock[id].hargaBeli = hargaBaru;
    
    let subtotalItem = hargaBaru * manifestRestock[id].jumlah;
    document.getElementById(`subtotal-label-${id}`).innerText = 'Rp ' + formatRupiah(subtotalItem);
    
    hitungTotalFinansial();
}

function ubahJumlahMasuk(id, value) {
    let val = parseInt(value, 10);
    if (isNaN(val) || val <= 0) {
        hapusDariManifest(id);
        return;
    }
    
    manifestRestock[id].jumlah = val;
    
    const hiddenInput = document.getElementById(`produk-hidden-${id}`);
    if(hiddenInput) hiddenInput.value = val;
    
    let subtotalItem = manifestRestock[id].hargaBeli * val;
    document.getElementById(`subtotal-label-${id}`).innerText = 'Rp ' + formatRupiah(subtotalItem);
    
    hitungTotalFinansial();
}

function hitungTotalFinansial() {
    let totalKotor = 0;
    const biayaKirim = parseInt(document.getElementById('biaya_kirim').value, 10) || 0;
    const biayaLainnya = parseInt(document.getElementById('biaya_lainnya').value, 10) || 0;

    for (let id in manifestRestock) {
        totalKotor += (manifestRestock[id].hargaBeli * manifestRestock[id].jumlah);
    }

    let totalAkhir = totalKotor + biayaKirim + biayaLainnya;

    document.getElementById('label-subtotal').innerText = 'Rp ' + formatRupiah(totalKotor);
    document.getElementById('grand-total-label').innerText = 'Rp ' + formatRupiah(totalAkhir);
}

function tambahKeManifest(id, nama, hargaBeliAwal) {
    const emptyMsg = document.getElementById('cart-empty-msg');
    if (emptyMsg) emptyMsg.style.display = 'none';

    if (manifestRestock[id]) {
        manifestRestock[id].jumlah += 1;
        document.getElementById(`qty-input-${id}`).value = manifestRestock[id].jumlah;
        ubahJumlahMasuk(id, manifestRestock[id].jumlah);
        return;
    }

    manifestRestock[id] = {
        nama: nama,
        hargaBeli: hargaBeliAwal,
        jumlah: 1
    };
    
    buildStrukturManifestHTML();
}

function hapusDariManifest(id) {
    delete manifestRestock[id];
    buildStrukturManifestHTML();
}

function buildStrukturManifestHTML() {
    const container = document.getElementById('keranjang-container');
    
    if (Object.keys(manifestRestock).length === 0) {
        container.innerHTML = `<div id="cart-empty-msg" class="cart-empty-text">NO ITEMS SELECTED</div>`;
        document.getElementById('btn-checkout').disabled = true;
        document.getElementById('btn-checkout').style.opacity = '0.5';
        hitungTotalFinansial();
        return;
    }

    let html = '';
    for (let id in manifestRestock) {
        let item = manifestRestock[id];
        let subtotalItem = item.hargaBeli * item.jumlah;

        html += `
        <div class="cart-item-card">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <span class="cart-item-title">${item.nama}</span>
                <button type="button" onclick="hapusDariManifest(${id})" class="btn-cancel-item">[BATAL]</button>
            </div>
            
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 5px;">
                <div style="display: flex; gap: 8px;">
                    <div style="display: flex; align-items: center; gap: 3px;">
                        <input type="hidden" id="produk-hidden-${id}" name="produk[${id}]" value="${item.jumlah}">
                        <span class="cart-meta-label">QTY:</span>
                        <input type="number" id="qty-input-${id}" value="${item.jumlah}" min="1" onchange="ubahJumlahMasuk(${id}, this.value)" class="cart-qty-input">
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 4px;">
                        <span class="cart-meta-label">COST_EDIT:</span>
                        <input type="number" name="harga_custom[${id}]" value="${item.hargaBeli}" oninput="ubahHargaBeliCustom(${id}, this.value)" class="cart-price-input">
                    </div>
                </div>
                
                <span id="subtotal-label-${id}" class="cart-item-subtotal">Rp ${formatRupiah(subtotalItem)}</span>
            </div>
        </div>
        `;
    }

    container.innerHTML = html;
    
    const btn = document.getElementById('btn-checkout');
    btn.disabled = false;
    btn.style.opacity = '1';
    
    hitungTotalFinansial();
}

function formatRupiah(angka) {
    return angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}
</script>

<style>
    /* ==========================================
       CSS VARIABLE SYSTEM & STYLING OVERRIDES
       ========================================== */
    :root {
        --bg-sup-body: #06080c;
        --bg-sup-card: rgba(11, 15, 25, 0.6);
        --bg-sup-box: #0b0f19;
        --bg-sup-item: #0d1322;
        --border-sup: rgba(255, 255, 255, 0.08);
        --text-sup-main: #ffffff;
        --text-sup-muted: #64748b;
        --text-sup-sub: #94a3b8;
        --accent-cyan: #00f2fe;
        --accent-purple: #a855f7;
    }

    /* Light Mode Variables Override */
    body.light-mode {
        --bg-sup-body: #f8fafc !important;
        --bg-sup-card: #ffffff !important;
        --bg-sup-box: #f1f5f9 !important;
        --bg-sup-item: #ffffff !important;
        --border-sup: #cbd5e1 !important;
        --text-sup-main: #0f172a !important;
        --text-sup-muted: #475569 !important;
        --text-sup-sub: #1e293b !important;
        --accent-cyan: #0284c7 !important;
        --accent-purple: #7e22ce !important;
    }

    .sup-page-container {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        height: calc(100vh - 70px);
        justify-content: space-between;
        box-sizing: border-box;
        background: var(--bg-sup-body);
        overflow: hidden;
        transition: background 0.3s ease;
    }

    .sup-main-form {
        margin: 0;
        display: flex;
        flex-direction: column;
        height: 100%;
        overflow: hidden;
    }

    .sup-content-grid {
        padding: 20px 30px 10px 30px;
        flex-grow: 1;
        display: flex;
        gap: 20px;
        overflow: hidden;
    }

    .sup-left-panel {
        flex: 1.1;
        display: flex;
        flex-direction: column;
        gap: 15px;
        overflow: hidden;
    }

    .sup-page-title {
        color: var(--accent-cyan);
        font-family: 'Orbitron', sans-serif;
        font-size: 1.4rem;
        font-weight: 900;
        margin: 0;
        letter-spacing: 1px;
    }

    .sup-search-row {
        display: flex;
        gap: 12px;
        margin-top: 12px;
        width: 100%;
    }

    .sup-input-box {
        display: flex;
        background: var(--bg-sup-box);
        border: 1px solid var(--border-sup);
        border-radius: 8px;
        padding: 8px 12px;
        align-items: center;
    }

    .flex-2 { flex: 2; }
    .flex-1 { flex: 1; }

    .search-label {
        color: var(--text-sup-muted);
        font-size: 0.8rem;
        margin-right: 8px;
        font-family: 'Orbitron', sans-serif;
    }

    .custom-input-transparent {
        background: transparent;
        border: none;
        color: var(--text-sup-main);
        font-size: 0.8rem;
        width: 100%;
        outline: none;
        font-family: 'Inter', sans-serif;
    }

    .custom-select-transparent {
        background: transparent;
        border: none;
        color: var(--text-sup-sub);
        font-size: 0.8rem;
        font-family: 'Inter', sans-serif;
        cursor: pointer;
        outline: none;
        width: 100%;
        height: 100%;
    }

    .select-opt {
        background: var(--bg-sup-card);
        color: var(--text-sup-main);
    }

    /* Alerts */
    .alert-banner {
        padding: 10px 16px;
        border-radius: 8px;
        font-size: 0.75rem;
        font-family: 'Orbitron', sans-serif;
        font-weight: 700;
        flex-shrink: 0;
    }
    .alert-success { background: rgba(16, 185, 129, 0.08); border: 1px solid #10b981; color: #10b981; }
    .alert-error { background: rgba(239, 68, 68, 0.08); border: 1px solid #ef4444; color: #ef4444; }

    /* Grid Area */
    .sup-grid-card {
        background: var(--bg-sup-card);
        border-radius: 16px;
        border: 1px solid var(--border-sup);
        padding: 15px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
        overflow: hidden;
    }

    .grid-scroll-area {
        flex-grow: 1;
        overflow-y: auto;
        padding-right: 5px;
    }

    .hardware-grid-layout {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
        gap: 12px;
    }

    .product-item-card {
        background-color: var(--bg-sup-item) !important;
        border: 1px solid var(--border-sup) !important;
        border-radius: 10px;
        padding: 12px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: all 0.2s;
    }

    body.light-mode .product-item-card {
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    .product-item-card:hover {
        border-color: var(--accent-cyan) !important;
        box-shadow: 0 4px 12px rgba(2, 132, 199, 0.12);
    }

    .badge-kategori {
        font-family: 'Orbitron', sans-serif;
        font-size: 0.55rem;
        background: rgba(2, 132, 199, 0.1);
        color: var(--accent-cyan);
        padding: 3px 8px;
        border-radius: 4px;
        font-weight: bold;
        text-transform: uppercase;
        border: 1px solid var(--accent-cyan);
    }

    .product-title {
        font-size: 0.85rem;
        margin: 10px 0 6px 0;
        font-weight: 700;
        line-height: 1.3;
        height: 36px;
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        color: var(--text-sup-main) !important;
    }

    .product-info-text {
        display: flex;
        justify-content: space-between;
        font-size: 0.7rem;
        margin-bottom: 8px;
        color: var(--text-sup-muted) !important;
    }

    .text-highlight-cyan { color: var(--accent-cyan); }

    .product-price-tag {
        color: var(--accent-cyan);
        font-family: 'Orbitron', sans-serif;
        font-weight: bold;
        font-size: 0.85rem;
        margin-bottom: 8px;
    }

    .btn-add {
        width: 100%;
        background: rgba(2, 132, 199, 0.1);
        border: 1px solid var(--accent-cyan);
        color: var(--accent-cyan);
        font-size: 0.7rem;
        padding: 7px 0;
        border-radius: 6px;
        font-family: 'Orbitron', sans-serif;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-add:hover {
        background: var(--accent-cyan) !important;
        color: #ffffff !important;
    }

    body.dark-mode .btn-add:hover {
        color: #000000 !important;
    }

    .empty-search-text {
        display: none;
        text-align: center;
        color: var(--text-sup-muted);
        font-family: 'Orbitron', sans-serif;
        font-size: 0.75rem;
        padding: 40px 0;
    }

    /* Right Panel (Billing Manifest) */
    .sup-right-panel {
        flex: 0.9;
        display: flex;
        flex-direction: column;
        background: var(--bg-sup-card);
        border: 1px solid var(--border-sup);
        border-radius: 16px;
        padding: 20px;
        box-sizing: border-box;
        overflow: hidden;
    }

    .panel-section-title {
        font-family: 'Orbitron', sans-serif;
        color: var(--text-sup-main);
        font-size: 0.9rem;
        margin-top: 0;
        margin-bottom: 15px;
        letter-spacing: 0.5px;
        border-bottom: 1px solid var(--border-sup);
        padding-bottom: 8px;
    }

    .vendor-select-group {
        margin-bottom: 15px;
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .sup-field-label {
        font-family: 'Orbitron', sans-serif;
        font-size: 0.65rem;
        color: var(--text-sup-muted);
        font-weight: bold;
    }

    .vendor-select-field {
        width: 100%;
        background: var(--bg-sup-box);
        border: 1px solid var(--border-sup);
        border-radius: 6px;
        padding: 8px;
        color: var(--text-sup-main);
        font-size: 0.8rem;
        font-family: 'Inter', sans-serif;
        outline: none;
        cursor: pointer;
    }

    .cart-scroll-container {
        flex-grow: 1;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-bottom: 15px;
        padding-right: 5px;
    }

    .cart-empty-text {
        text-align: center;
        color: var(--text-sup-muted);
        font-family: 'Orbitron', sans-serif;
        font-size: 0.7rem;
        margin-top: 50px;
    }

    .cart-item-card {
        background: var(--bg-sup-box);
        border: 1px solid var(--border-sup);
        border-radius: 8px;
        padding: 10px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .cart-item-title {
        color: var(--text-sup-main);
        font-size: 0.75rem;
        font-weight: 600;
        font-family: 'Inter', sans-serif;
        width: 80%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .btn-cancel-item {
        background: transparent;
        border: none;
        color: #ef4444;
        font-size: 0.7rem;
        cursor: pointer;
        font-family: 'Orbitron', sans-serif;
        font-weight: bold;
    }

    .cart-meta-label {
        font-size: 0.6rem;
        color: var(--text-sup-muted);
        font-family: 'Orbitron', sans-serif;
    }

    .cart-qty-input {
        width: 42px;
        background: var(--bg-sup-card);
        border: 1px solid var(--border-sup);
        border-radius: 4px;
        color: var(--text-sup-main);
        font-size: 0.7rem;
        padding: 2px;
        font-family: 'Orbitron', sans-serif;
        text-align: center;
        outline: none;
    }

    .cart-price-input {
        width: 90px;
        background: var(--bg-sup-card);
        border: 1px solid var(--accent-cyan);
        border-radius: 4px;
        color: var(--accent-cyan);
        font-size: 0.7rem;
        padding: 2px 4px;
        font-family: 'Orbitron', sans-serif;
        outline: none;
    }

    .cart-item-subtotal {
        font-family: 'Orbitron', sans-serif;
        font-size: 0.75rem;
        color: var(--accent-cyan);
        font-weight: bold;
    }

    /* Financial Summary Area */
    .financial-summary-card {
        background: var(--bg-sup-box);
        border: 1px solid var(--border-sup);
        border-radius: 10px;
        padding: 12px;
        display: flex;
        flex-direction: column;
        gap: 8px;
        flex-shrink: 0;
    }

    .financial-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--bg-sup-card);
        padding: 4px 8px;
        border-radius: 6px;
        border: 1px solid var(--border-sup);
    }

    .cost-input {
        width: 110px;
        background: var(--bg-sup-box);
        border-radius: 4px;
        font-size: 0.75rem;
        padding: 3px 6px;
        font-family: 'Orbitron', sans-serif;
        font-weight: bold;
        text-align: right;
        outline: none;
    }

    .cost-input-cyan {
        border: 1px solid var(--accent-cyan);
        color: var(--accent-cyan);
    }

    .cost-input-purple {
        border: 1px solid var(--border-sup);
        color: var(--accent-purple);
    }

    .subtotal-row {
        display: flex;
        justify-content: space-between;
        font-size: 0.7rem;
        color: var(--text-sup-muted);
        margin-top: 4px;
    }

    .subtotal-val {
        color: var(--text-sup-main);
        font-family: 'Orbitron', sans-serif;
    }

    .grandtotal-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-top: 1px dashed var(--border-sup);
        padding-top: 8px;
        margin-top: 2px;
    }

    .grandtotal-title {
        font-family: 'Orbitron', sans-serif;
        font-size: 0.75rem;
        color: var(--text-sup-sub);
        font-weight: bold;
    }

    .grandtotal-val {
        font-family: 'Orbitron', sans-serif;
        font-size: 1.15rem;
        color: var(--accent-cyan);
        font-weight: 900;
    }

    .btn-checkout {
        width: 100%;
        background: var(--accent-cyan);
        border: none;
        color: #ffffff;
        font-family: 'Orbitron', sans-serif;
        font-weight: 900;
        padding: 11px 0;
        border-radius: 8px;
        font-size: 0.85rem;
        margin-top: 12px;
        cursor: pointer;
        letter-spacing: 0.5px;
        box-shadow: 0 4px 15px rgba(2, 132, 199, 0.2);
        transition: all 0.2s;
    }

    body.dark-mode .btn-checkout {
        color: #000000;
    }

    .btn-checkout:hover:not([disabled]) {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(2, 132, 199, 0.35);
    }

    /* Scrollbars */
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: var(--accent-cyan); border-radius: 10px; opacity: 0.5; }

    input::-webkit-outer-spin-button, input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
</style>