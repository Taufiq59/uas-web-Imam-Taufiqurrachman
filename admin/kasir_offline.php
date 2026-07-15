<?php
// admin/kasir_offline.php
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
$id_order_sukses = null; 

// ==========================================
// 1. ENGINE PROSES TRANSAKSI KASIR (POST)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout_offline') {
    $produk_dipilih = $_POST['produk'] ?? []; 
    $harga_custom   = $_POST['harga_custom'] ?? []; 
    $diskon_input   = isset($_POST['diskon_global']) ? intval($_POST['diskon_global']) : 0;
    
    if (empty($produk_dipilih)) {
        $status_msg = 'error';
        $message = "TRANSACTION_FAILED: Keranjang belanja kosong. Gagal memproses manifes.";
    } else {
        try {
            $pdo->beginTransaction();

            $nota_transaksi = "OFF-" . date('YmdHis') . rand(10, 99);
            $id_admin = $_SESSION['id_user'] ?? 1;

            $subtotal_kotor = 0;
            $items_to_insert = [];

            foreach ($produk_dipilih as $id_produk => $jumlah) {
                $jumlah = intval($jumlah);
                if ($jumlah <= 0) continue;

                $stmt_prod = $pdo->prepare("SELECT stok, nama_produk FROM products WHERE id_produk = :id");
                $stmt_prod->execute([':id' => $id_produk]);
                $product = $stmt_prod->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    throw new Exception("PRODUCT_NOT_FOUND: Komponen ID #$id_produk tidak terdaftar.");
                }

                if ($product['stok'] < $jumlah) {
                    throw new Exception("STOCK_OUT: Stok '" . $product['nama_produk'] . "' tidak mencukupi.");
                }

                $harga_final_per_item = (isset($harga_custom[$id_produk]) && intval($harga_custom[$id_produk]) >= 0) 
                                        ? intval($harga_custom[$id_produk]) 
                                        : 0;

                $subtotal_kotor += ($harga_final_per_item * $jumlah);

                $items_to_insert[] = [
                    'id_produk' => $id_produk,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $harga_final_per_item
                ];
            }

            $setelah_diskon = $subtotal_kotor - $diskon_input;
            if ($setelah_diskon < 0) $setelah_diskon = 0;
            
            $pajak_kalkulasi = round($setelah_diskon * 0.11);
            $grand_total_akhir = $setelah_diskon + $pajak_kalkulasi;

            $stmt_order = $pdo->prepare("INSERT INTO orders (nota_transaksi, id_user, tipe_penjualan, total_bayar, diskon, pajak, status_pesanan) 
                                         VALUES (:nota, :id_user, 'Offline', :total, :diskon, :pajak, 'Selesai')");
            $stmt_order->execute([
                ':nota' => $nota_transaksi,
                ':id_user' => $id_admin,
                ':total' => $grand_total_akhir,
                ':diskon' => $diskon_input,
                ':pajak' => $pajak_kalkulasi
            ]);

            $id_order_baru = $pdo->lastInsertId();
            $id_order_sukses = $id_order_baru; 

            $stmt_detail = $pdo->prepare("INSERT INTO order_details (id_order, id_produk, jumlah, harga_satuan) 
                                          VALUES (:id_order, :id_produk, :jumlah, :harga)");
            $stmt_update_stok = $pdo->prepare("UPDATE products SET stok = stok - :jumlah WHERE id_produk = :id_produk");

            foreach ($items_to_insert as $item) {
                $stmt_detail->execute([
                    ':id_order' => $id_order_baru,
                    ':id_produk' => $item['id_produk'],
                    ':jumlah' => $item['jumlah'],
                    ':harga' => $item['harga_satuan']
                ]);

                $stmt_update_stok->execute([
                    ':jumlah' => $item['jumlah'],
                    ':id_produk' => $item['id_produk']
                ]);
            }

            $pdo->commit();
            $status_msg = 'success';
            $message = "TRANSACTION_SUCCESS: Manifes $nota_transaksi berhasil disimpan.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $status_msg = 'error';
            $message = $e->getMessage();
            $id_order_sukses = null;
        }
    }
}

// ==========================================
// 2. RETRIEVE MASTER INVENTARIS PRODUK
// ==========================================
try {
    $query_prod = $pdo->query("SELECT * FROM products WHERE stok > 0 ORDER BY kategori ASC, nama_produk ASC");
    $list_produk = $query_prod->fetchAll(PDO::FETCH_ASSOC);
    
    $query_kat = $pdo->query("SELECT DISTINCT kategori FROM products WHERE stok > 0 ORDER BY kategori ASC");
    $list_kategori = $query_kat->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $list_produk = [];
    $list_kategori = [];
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; overflow: hidden;">
    <form action="" method="POST" style="margin: 0; display: flex; flex-direction: column; height: 100%; overflow: hidden;">
        <input type="hidden" name="action" value="checkout_offline">

        <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; gap: 20px; overflow: hidden;">
            
            <!-- PANEL KIRI: DAFTAR PRODUK & KONTROL FILTER -->
            <div style="flex: 1.1; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
                
                <div style="flex-shrink: 0;">
                    <h1 style="color: #00f2fe; font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 15px rgba(0, 242, 254, 0.4);">
                        TERMINAL KASIR OFFLINE
                    </h1>
                    
                    <div style="display: flex; gap: 12px; margin-top: 12px; width: 100%;">
                        <div style="flex: 2; display: flex; background: #0b0f19; border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 8px 12px; align-items: center;">
                            <span style="color: #64748b; font-size: 0.8rem; margin-right: 8px; font-family: 'Orbitron', sans-serif;">SEARCH:</span>
                            <input type="text" id="search-hardware" oninput="liveSearchHardware()" placeholder="Ketik nama komponen PC atau tipe socket..." style="background: transparent; border: none; color: #fff; font-size: 0.8rem; width: 100%; outline: none; font-family: 'Inter', sans-serif;">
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
                                            <span>Stok: <strong style="color: #e2e8f0;"><?= $prod['stok']; ?></strong></span>
                                            <span><?= htmlspecialchars($prod['socket_cpu'] ?? '-'); ?></span>
                                        </div>
                                    </div>
                                    <div>
                                        <div style="color: #38bdf8; font-family: 'Orbitron', sans-serif; font-weight: bold; font-size: 0.85rem; margin-bottom: 8px;">
                                            Rp <?= number_format($prod['harga_jual'], 0, ',', '.'); ?>
                                        </div>
                                        <!-- FIX: Pemisahan Tag PHP Argumen Harga & Stok Teratasi Di Sini -->
                                        <button type="button" onclick="tambahKeKeranjang(<?= $prod['id_produk']; ?>, '<?= htmlspecialchars(addslashes($prod['nama_produk'])); ?>', <?= $prod['harga_jual']; ?>, <?= $prod['stok']; ?>)" style="width: 100%; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); color: #e2e8f0; font-size: 0.7rem; padding: 6px 0; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-weight: bold; cursor: pointer; transition: all 0.2s;" class="btn-add">
                                            ADD TO CART
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div id="search-empty-msg" style="display: none; text-align: center; color: #475569; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; padding: 40px 0;">NOT FOUND: Komponen tidak terdeteksi.</div>
                    </div>
                </div>
            </div>

            <!-- PANEL KANAN: LIVE BILLING MANIFEST -->
            <div style="flex: 0.9; display: flex; flex-direction: column; background: rgba(11, 15, 25, 0.6); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 16px; padding: 20px; box-sizing: border-box; overflow: hidden;">
                <h3 style="font-family: 'Orbitron', sans-serif; color: #fff; font-size: 0.9rem; margin-top: 0; margin-bottom: 15px; letter-spacing: 0.5px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">
                    LIVE BILLING MANIFEST
                </h3>

                <div id="keranjang-container" style="flex-grow: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; margin-bottom: 15px; padding-right: 5px;" class="custom-scrollbar">
                    <div id="cart-empty-msg" style="text-align: center; color: #475569; font-family: 'Orbitron', sans-serif; font-size: 0.7rem; margin-top: 50px;">
                        NO ITEMS SELECTED
                    </div>
                </div>

                <div style="background: #06080c; border: 1px solid rgba(255,255,255,0.04); border-radius: 10px; padding: 12px; display: flex; flex-direction: column; gap: 8px; flex-shrink: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.01); padding: 4px 8px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.03);">
                        <label style="font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #64748b; font-weight: bold;">INPUT DISKON (Rp)</label>
                        <input type="number" id="diskon_global" name="diskon_global" value="0" min="0" oninput="hitungTotalFinansial()" style="width: 110px; background: #0b0f19; border: 1px solid rgba(255,255,255,0.08); border-radius: 4px; color: #f43f5e; font-size: 0.75rem; padding: 3px 6px; font-family: 'Orbitron', sans-serif; font-weight: bold; text-align: right; outline: none;">
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: #64748b;">
                        <span>Subtotal Kotor</span>
                        <span id="label-subtotal" style="color: #fff; font-family: 'Orbitron', sans-serif;">Rp 0</span>
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: #64748b;">
                        <span>Pajak PPn (11%)</span>
                        <span id="label-pajak" style="color: #eab308; font-family: 'Orbitron', sans-serif; font-weight: bold;">Rp 0</span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed rgba(255,255,255,0.08); padding-top: 8px; margin-top: 2px;">
                        <span style="font-family: 'Orbitron', sans-serif; font-size: 0.75rem; color: #94a3b8; font-weight: bold;">TOTAL TAGIHAN</span>
                        <span id="grand-total-label" style="font-family: 'Orbitron', sans-serif; font-size: 1.15rem; color: #00f2fe; font-weight: 900; text-shadow: 0 0 10px rgba(0,242,254,0.3);">
                            Rp 0
                        </span>
                    </div>
                </div>

                <button type="submit" style="width: 100%; background: linear-gradient(135deg, #0072ff, #00f2fe); border: none; color: #000; font-family: 'Orbitron', sans-serif; font-weight: 900; padding: 11px 0; border-radius: 8px; font-size: 0.85rem; margin-top: 12px; cursor: pointer; letter-spacing: 0.5px; box-shadow: 0 4px 15px rgba(0, 242, 254, 0.2); transition: all 0.2s;" id="btn-checkout" disabled>
                    EXECUTE CHECKOUT
                </button>
            </div>

        </div>
    </form>

    <?php include '../includes/footer.php'; ?>
</div>

<!-- ==========================================
// 3. ENGINE JAVASCRIPT KASIR
// ========================================== -->
<script>
let keranjang = {};

window.addEventListener('DOMContentLoaded', () => {
    <?php if ($status_msg === 'success' && !is_null($id_order_sukses)): ?>
        const urlCetak = `cetak_nota.php?id_order=${<?= $id_order_sukses; ?>}`;
        const lebar = 750, tinggi = 700;
        const kiri = (screen.width / 2) - (lebar / 2);
        const atas = (screen.height / 2) - (tinggi / 2);
        
        window.open(urlCetak, 'Cetak Nota Offline', `width=${lebar},height=${tinggi},top=${atas},left=${kiri},toolbar=no,menubar=no,scrollbars=yes,resizable=yes`);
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

function ubahHargaCustom(id, value) {
    let hargaBaru = parseInt(value, 10);
    if (isNaN(hargaBaru) || hargaBaru < 0) hargaBaru = 0;
    
    keranjang[id].hargaDeal = hargaBaru;
    
    let subtotalItem = hargaBaru * keranjang[id].jumlah;
    document.getElementById(`subtotal-label-${id}`).innerText = 'Rp ' + formatRupiah(subtotalItem);
    
    hitungTotalFinansial();
}

function ubahJumlah(id, value) {
    let val = parseInt(value, 10);
    if (isNaN(val) || val <= 0) {
        hapusDariKeranjang(id);
        return;
    }
    if (val > keranjang[id].stokMax) {
        alert(`Batas Stok Maksimum adalah ${keranjang[id].stokMax}`);
        val = keranjang[id].stokMax;
        document.getElementById(`qty-input-${id}`).value = val;
    }
    
    keranjang[id].jumlah = val;
    
    const hiddenInput = document.getElementById(`produk-hidden-${id}`);
    if(hiddenInput) hiddenInput.value = val;
    
    let subtotalItem = keranjang[id].hargaDeal * val;
    document.getElementById(`subtotal-label-${id}`).innerText = 'Rp ' + formatRupiah(subtotalItem);
    
    hitungTotalFinansial();
}

function hitungTotalFinansial() {
    let subtotalKotor = 0;
    const diskonGlobal = parseInt(document.getElementById('diskon_global').value, 10) || 0;

    for (let id in keranjang) {
        subtotalKotor += (keranjang[id].hargaDeal * keranjang[id].jumlah);
    }

    let setelahDiskon = subtotalKotor - diskonGlobal;
    if(setelahDiskon < 0) setelahDiskon = 0;

    let pajak11 = Math.round(setelahDiskon * 0.11);
    let totalAkhir = setelahDiskon + pajak11;

    document.getElementById('label-subtotal').innerText = 'Rp ' + formatRupiah(subtotalKotor);
    document.getElementById('label-pajak').innerText = 'Rp ' + formatRupiah(pajak11);
    document.getElementById('grand-total-label').innerText = 'Rp ' + formatRupiah(totalAkhir);
}

function tambahKeKeranjang(id, nama, hargaAsli, stokMax) {
    const emptyMsg = document.getElementById('cart-empty-msg');
    if (emptyMsg) emptyMsg.style.display = 'none';

    if (keranjang[id]) {
        if (keranjang[id].jumlah >= stokMax) {
            alert(`Aktivitas Ditolak: Batas maksimum stok tercapai.`);
            return;
        }
        keranjang[id].jumlah += 1;
        document.getElementById(`qty-input-${id}`).value = keranjang[id].jumlah;
        ubahJumlah(id, keranjang[id].jumlah);
        return;
    }

    keranjang[id] = {
        nama: nama,
        hargaDefault: hargaAsli,
        hargaDeal: hargaAsli,
        jumlah: 1,
        stokMax: stokMax
    };
    
    buildStrukturKeranjangHTML();
}

function hapusDariKeranjang(id) {
    delete keranjang[id];
    buildStrukturKeranjangHTML();
}

function buildStrukturKeranjangHTML() {
    const container = document.getElementById('keranjang-container');
    
    if (Object.keys(keranjang).length === 0) {
        container.innerHTML = `<div id="cart-empty-msg" style="text-align: center; color: #475569; font-family: 'Orbitron', sans-serif; font-size: 0.7rem; margin-top: 50px;">NO_ITEMS_SELECTED</div>`;
        document.getElementById('btn-checkout').disabled = true;
        document.getElementById('btn-checkout').style.opacity = '0.5';
        hitungTotalFinansial();
        return;
    }

    let html = '';
    for (let id in keranjang) {
        let item = keranjang[id];
        let subtotalItem = item.hargaDeal * item.jumlah;

        html += `
        <div style="background: rgba(255,255,255,0.01); border: 1px solid rgba(255,255,255,0.04); border-radius: 8px; padding: 10px; display: flex; flex-direction: column; gap: 6px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <span style="color: #fff; font-size: 0.75rem; font-weight: 600; font-family: 'Inter', sans-serif; width: 80%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${item.nama}</span>
                <button type="button" onclick="hapusDariKeranjang(${id})" style="background: transparent; border: none; color: #ef4444; font-size: 0.7rem; cursor: pointer; font-family: 'Orbitron', sans-serif; font-weight: bold;">[BATAL]</button>
            </div>
            
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 5px;">
                <div style="display: flex; gap: 8px;">
                    <div style="display: flex; align-items: center; gap: 3px;">
                        <input type="hidden" id="produk-hidden-${id}" name="produk[${id}]" value="${item.jumlah}">
                        <span style="font-size: 0.6rem; color: #64748b; font-family: 'Orbitron', sans-serif;">QTY:</span>
                        <input type="number" id="qty-input-${id}" value="${item.jumlah}" min="1" max="${item.stokMax}" onchange="ubahJumlah(${id}, this.value)" style="width: 42px; background: #06080c; border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: #fff; font-size: 0.7rem; padding: 2px; font-family: 'Orbitron', sans-serif; text-align: center; outline: none;">
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 4px;">
                        <span style="font-size: 0.6rem; color: #64748b; font-family: 'Orbitron', sans-serif;">PRICE_EDIT:</span>
                        <input type="number" name="harga_custom[${id}]" value="${item.hargaDeal}" oninput="ubahHargaCustom(${id}, this.value)" style="width: 90px; background: #06080c; border: 1px solid rgba(0, 242, 254, 0.2); border-radius: 4px; color: #00f2fe; font-size: 0.7rem; padding: 2px 4px; font-family: 'Orbitron', sans-serif; outline: none;">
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

fn = formatRupiah;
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