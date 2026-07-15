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
            
            // Simpan log master supply (Menyimpan total pengeluaran termasuk biaya logistik tambahan)
            $subtotal_kotor = 0;
            foreach ($produk_masuk as $id_produk => $jumlah) {
                $jumlah = intval($jumlah);
                $harga_beli_satuan = isset($harga_beli_input[$id_produk]) ? intval($harga_beli_input[$id_produk]) : 0;
                $subtotal_kotor += ($harga_beli_satuan * $jumlah);
            }
            $grand_total_supply = $subtotal_kotor + $biaya_kirim + $biaya_lainnya;

            // Query insert ke tabel supply_orders / supply_purchases log utama (Sesuaikan nama tabel Anda)
            // Di sini diasumsikan skema mencatat id_supplier, total_bayar, biaya_kirim, biaya_lainnya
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

<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; overflow: hidden;">
    <form action="" method="POST" style="margin: 0; display: flex; flex-direction: column; height: 100%; overflow: hidden;">
        <input type="hidden" name="action" value="restock_supplier">

        <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; gap: 20px; overflow: hidden;">
            
            <!-- PANEL KIRI: DAFTAR INVENTARIS HARDWARE -->
            <div style="flex: 1.1; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
                
                <div style="flex-shrink: 0;">
                    <h1 style="color: #00f2fe; font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 15px rgba(0, 242, 254, 0.4);">
                        SUPPLIER KOMPONEN 
                    </h1>
                    
                    <div style="display: flex; gap: 12px; margin-top: 12px; width: 100%;">
                        <div style="flex: 2; display: flex; background: #0b0f19; border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 8px 12px; align-items: center;">
                            <span style="color: #64748b; font-size: 0.8rem; margin-right: 8px; font-family: 'Orbitron', sans-serif;">SEARCH:</span>
                            <input type="text" id="search-hardware" oninput="liveSearchHardware()" placeholder="Ketik nama komponen atau tipe hardware..." style="background: transparent; border: none; color: #fff; font-size: 0.8rem; width: 100%; outline: none; font-family: 'Inter', sans-serif;">
                        </div>
                        <div style="flex: 1; display: flex; background: #0b0f19; border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 0 8px; align-items: center;">
                            <select id="filter-kategori" onchange="liveSearchHardware()" style="background: transparent; border: none; color: #94a3b8; font-size: 0.8rem; font-family: 'Inter', sans-serif; cursor: pointer; outline: none; width: 100%; height: 100%;">
                                <option value="" style="background: #06080c;">-- SEMUA KATEGORI --</option>
                                <?php foreach($list_kategori as $kat): ?>
                                    <option value="<?= htmlspecialchars($kat); ?>" style="background: #06080c;"><?= htmlspecialchars($kat); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <?php if (!empty($message)): ?>
                    <div style="padding: 10px 16px; border-radius: 8px; font-size: 0.75rem; font-family: 'Orbitron', sans-serif; font-weight: 700; flex-shrink: 0; <?= $status_msg === 'success' ? 'background: rgba(16, 185, 129, 0.08); border: 1px solid #10b981; color: #10b981;' : 'background: rgba(239, 68, 68, 0.08); border: 1px solid #ef4444; color: #ef4444;'; ?>">
                        <?= htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- GRID STOK PRODUK -->
                <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.04); padding: 15px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; backdrop-filter: blur(10px);">
                    <div style="flex-grow: 1; overflow-y: auto; padding-right: 5px;" class="custom-scrollbar">
                        <div id="hardware-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 12px;">
                            <?php foreach ($list_produk as $prod): ?>
                                <div class="product-item-card" data-nama="<?= strtolower($prod['nama_produk'] . ' ' . ($prod['socket_cpu'] ?? '')); ?>" data-kategori="<?= htmlspecialchars($prod['kategori']); ?>" style="background: rgba(255,255,255,0.01); border: 1px solid rgba(255,255,255,0.03); border-radius: 10px; padding: 12px; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s;">
                                    <div>
                                        <span style="font-family: 'Orbitron', sans-serif; font-size: 0.55rem; background: rgba(0, 242, 254, 0.08); color: #00f2fe; padding: 2px 6px; border-radius: 4px; font-weight: bold; text-transform: uppercase;">
                                            <?= htmlspecialchars($prod['kategori']); ?>
                                        </span>
                                        <h4 style="color: #fff; font-size: 0.8rem; margin: 8px 0 4px 0; font-weight: 600; line-height: 1.3; height: 34px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                                            <?= htmlspecialchars($prod['nama_produk']); ?>
                                        </h4>
                                        <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: #64748b; margin-bottom: 8px;">
                                            <span>Stok saat ini: <strong style="color: #e2e8f0;"><?= $prod['stok']; ?></strong></span>
                                            <span><?= htmlspecialchars($prod['socket_cpu'] ?? '-'); ?></span>
                                        </div>
                                    </div>
                                    <div>
                                        <div style="color: #38bdf8; font-family: 'Orbitron', sans-serif; font-weight: bold; font-size: 0.85rem; margin-bottom: 8px;">
                                            Harga Beli: Rp <?= number_format($prod['harga_beli'], 0, ',', '.'); ?>
                                        </div>
                                        <button type="button" onclick="tambahKeManifest(<?= $prod['id_produk']; ?>, '<?= htmlspecialchars(addslashes($prod['nama_produk'])); ?>', <?= $prod['harga_beli']; ?>)" style="width: 100%; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); color: #e2e8f0; font-size: 0.7rem; padding: 6px 0; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-weight: bold; cursor: pointer; transition: all 0.2s;" class="btn-add">
                                            SELECT FOR RESTOCK
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div id="search-empty-msg" style="display: none; text-align: center; color: #475569; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; padding: 40px 0;">NOT_FOUND: Komponen tidak terdeteksi.</div>
                    </div>
                </div>
            </div>

            <!-- PANEL KANAN: LIVE BILLING MANIFEST (RESTOCK SUPPLIER) -->
            <div style="flex: 0.9; display: flex; flex-direction: column; background: rgba(11, 15, 25, 0.6); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 16px; padding: 20px; box-sizing: border-box; overflow: hidden;">
                <h3 style="font-family: 'Orbitron', sans-serif; color: #fff; font-size: 0.9rem; margin-top: 0; margin-bottom: 15px; letter-spacing: 0.5px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">
                    LIVE BILLING MANIFEST
                </h3>

                <!-- Seleksi Vendor Resmi -->
                <div style="margin-bottom: 15px; display: flex; flex-direction: column; gap: 5px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #64748b; font-weight: bold;">VENDOR SUPPLIER</label>
                    <select name="id_supplier" required style="width: 100%; background: #06080c; border: 1px solid rgba(0, 242, 254, 0.2); border-radius: 6px; padding: 8px; color: #fff; font-size: 0.8rem; font-family: 'Inter', sans-serif; outline: none; cursor: pointer;">
                        <option value="">-- SELEKSI VENDOR RESMI --</option>
                        <?php foreach($list_supplier as $sup): ?>
                            <option value="<?= $sup['id_supplier']; ?>"><?= htmlspecialchars($sup['nama_supplier']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Container Item Terseleksi -->
                <div id="keranjang-container" style="flex-grow: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; margin-bottom: 15px; padding-right: 5px;" class="custom-scrollbar">
                    <div id="cart-empty-msg" style="text-align: center; color: #475569; font-family: 'Orbitron', sans-serif; font-size: 0.7rem; margin-top: 50px;">
                        NO_ITEMS_SELECTED
                    </div>
                </div>

                <!-- Bagian Kalkulasi Finansial & Input Biaya Tambahan -->
                <div style="background: #06080c; border: 1px solid rgba(255,255,255,0.04); border-radius: 10px; padding: 12px; display: flex; flex-direction: column; gap: 8px; flex-shrink: 0;">
                    
                    <!-- Input Biaya Kirim (Wajib) -->
                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.01); padding: 4px 8px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.03);">
                        <label style="font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #94a3b8; font-weight: bold;">BIAYA KIRIM *</label>
                        <input type="number" id="biaya_kirim" name="biaya_kirim" value="0" min="0" required oninput="hitungTotalFinansial()" style="width: 110px; background: #0b0f19; border: 1px solid rgba(0, 242, 254, 0.3); border-radius: 4px; color: #fff; font-size: 0.75rem; padding: 3px 6px; font-family: 'Orbitron', sans-serif; font-weight: bold; text-align: right; outline: none;">
                    </div>

                    <!-- Input Biaya Lainnya (Opsional) -->
                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.01); padding: 4px 8px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.03);">
                        <label style="font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #64748b; font-weight: bold;">BIAYA LAINNYA</label>
                        <input type="number" id="biaya_lainnya" name="biaya_lainnya" value="0" min="0" oninput="hitungTotalFinansial()" style="width: 110px; background: #0b0f19; border: 1px solid rgba(255,255,255,0.08); border-radius: 4px; color: #a855f7; font-size: 0.75rem; padding: 3px 6px; font-family: 'Orbitron', sans-serif; font-weight: bold; text-align: right; outline: none;">
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: #64748b; margin-top: 4px;">
                        <span>Subtotal Pengeluaran</span>
                        <span id="label-subtotal" style="color: #fff; font-family: 'Orbitron', sans-serif;">Rp 0</span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed rgba(255,255,255,0.08); padding-top: 8px; margin-top: 2px;">
                        <span style="font-family: 'Orbitron', sans-serif; font-size: 0.75rem; color: #94a3b8; font-weight: bold;">TOTAL TAGIHAN</span>
                        <span id="grand-total-label" style="font-family: 'Orbitron', sans-serif; font-size: 1.15rem; color: #00f2fe; font-weight: 900; text-shadow: 0 0 10px rgba(0,242,254,0.3);">
                            Rp 0
                        </span>
                    </div>
                </div>

                <button type="submit" style="width: 100%; background: linear-gradient(135deg, #0072ff, #00f2fe); border: none; color: #000; font-family: 'Orbitron', sans-serif; font-weight: 900; padding: 11px 0; border-radius: 8px; font-size: 0.85rem; margin-top: 12px; cursor: pointer; letter-spacing: 0.5px; box-shadow: 0 4px 15px rgba(0, 242, 254, 0.2); transition: all 0.2s;" id="btn-checkout" disabled>
                    EXECUTE_CHECKOUT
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
    // REDIRECT / PRINT TRIGGER: Menghubungkan tombol execute langsung ke cetak nota preorder setelah sukses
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
        container.innerHTML = `<div id="cart-empty-msg" style="text-align: center; color: #475569; font-family: 'Orbitron', sans-serif; font-size: 0.7rem; margin-top: 50px;">NO_ITEMS_SELECTED</div>`;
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
        <div style="background: rgba(255,255,255,0.01); border: 1px solid rgba(255,255,255,0.04); border-radius: 8px; padding: 10px; display: flex; flex-direction: column; gap: 6px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <span style="color: #fff; font-size: 0.75rem; font-weight: 600; font-family: 'Inter', sans-serif; width: 80%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${item.nama}</span>
                <button type="button" onclick="hapusDariManifest(${id})" style="background: transparent; border: none; color: #ef4444; font-size: 0.7rem; cursor: pointer; font-family: 'Orbitron', sans-serif; font-weight: bold;">[BATAL]</button>
            </div>
            
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 5px;">
                <div style="display: flex; gap: 8px;">
                    <div style="display: flex; align-items: center; gap: 3px;">
                        <input type="hidden" id="produk-hidden-${id}" name="produk[${id}]" value="${item.jumlah}">
                        <span style="font-size: 0.6rem; color: #64748b; font-family: 'Orbitron', sans-serif;">QTY:</span>
                        <input type="number" id="qty-input-${id}" value="${item.jumlah}" min="1" onchange="ubahJumlahMasuk(${id}, this.value)" style="width: 42px; background: #06080c; border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: #fff; font-size: 0.7rem; padding: 2px; font-family: 'Orbitron', sans-serif; text-align: center; outline: none;">
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 4px;">
                        <span style="font-size: 0.6rem; color: #64748b; font-family: 'Orbitron', sans-serif;">COST_EDIT:</span>
                        <input type="number" name="harga_custom[${id}]" value="${item.hargaBeli}" oninput="ubahHargaBeliCustom(${id}, this.value)" style="width: 90px; background: #06080c; border: 1px solid rgba(0, 242, 254, 0.2); border-radius: 4px; color: #00f2fe; font-size: 0.7rem; padding: 2px 4px; font-family: 'Orbitron', sans-serif; outline: none;">
                    </div>
                </div>
                
                <span id="subtotal-label-${id}" style="font-family: 'Orbitron', sans-serif; font-size: 0.75rem; color: #38bdf8; font-weight: bold;">Rp ${formatRupiah(subtotalItem)}</span>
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
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.01); }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(0, 242, 254, 0.1); border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(0, 242, 254, 0.3); }
    .product-item-card:hover { border-color: rgba(0, 242, 254, 0.2) !important; background: rgba(255,255,255,0.03) !important; }
    .btn-add:hover { background: #00f2fe !important; color: #000 !important; border-color: #00f2fe !important; box-shadow: 0 0 10px rgba(0,242,254,0.3); }
    #btn-checkout:hover:not([disabled]) { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(0, 242, 254, 0.4); }
    input::-webkit-outer-spin-button, input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
</style>