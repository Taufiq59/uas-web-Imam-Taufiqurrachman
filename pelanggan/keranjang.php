<?php
// pelanggan/keranjang.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman Pelanggan
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pelanggan') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/koneksi.php';

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// --- LOGIKA ENGINE TRANSAKSI (POST ACTION) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Hapus Item tertentu dari manifest
    if (isset($_POST['action']) && $_POST['action'] === 'remove') {
        $id_hapus = intval($_POST['id_produk']);
        unset($_SESSION['keranjang'][$id_hapus]);
        header("Location: keranjang.php");
        exit();
    }

    // 2. Proses Checkout
    if (isset($_POST['action']) && $_POST['action'] === 'checkout') {
        if (empty($_SESSION['keranjang'])) {
            $error = "SYSTEM_ERROR: Modul keranjang kosong. Gagal memproses manifest.";
        } else {
            // Mengambil session id_user dengan fallback ke session id lainnya jika berbeda nama kunci
            $id_user = null;
            if (isset($_SESSION['id_user'])) {
                $id_user = $_SESSION['id_user'];
            } elseif (isset($_SESSION['id'])) {
                $id_user = $_SESSION['id'];
            } elseif (isset($_SESSION['user_id'])) {
                $id_user = $_SESSION['user_id'];
            }

            // Validasi tambahan jika user ID benar-benar tidak terdeteksi di session
            if (empty($id_user)) {
                $error = "SYSTEM_ERROR: Sesi otentikasi user tidak ditemukan. Silakan login kembali.";
            } else {
                $pakai_teknisi = isset($_POST['pakai_teknisi']) ? 1 : 0;
                $nota_transaksi = "ON-" . date('YmdHis') . rand(10, 99);
                
                $subtotal_komponen = 0;
                $items_to_save = [];
                
                foreach ($_SESSION['keranjang'] as $id_p => $qty) {
                    $stmt_p = $pdo->prepare("SELECT id_produk, harga_jual FROM products WHERE id_produk = :id");
                    $stmt_p->execute([':id' => $id_p]);
                    $prod = $stmt_p->fetch(PDO::FETCH_ASSOC);
                    if ($prod) {
                        $subtotal_komponen += ($prod['harga_jual'] * $qty);
                        $items_to_save[] = [
                            'id_produk' => $prod['id_produk'],
                            'jumlah' => $qty,
                            'harga_satuan' => $prod['harga_jual']
                        ];
                    }
                }

                // INTEGRASI: Jika mencentang teknisi, status awal = Menunggu Harga Teknisi
                $status_pesanan = ($pakai_teknisi === 1) ? 'Menunggu Harga Teknisi' : 'Verifikasi Pembayaran';

                try {
                    $pdo->beginTransaction();

                    $stmt_order = $pdo->prepare("INSERT INTO orders (nota_transaksi, id_user, pakai_teknisi, tipe_penjualan, total_bayar, biaya_teknisi, diskon, pajak, status_pesanan) 
                                                 VALUES (:nota, :id_user, :teknisi, 'Online', :total, 0, 0, 0, :status)");
                    $stmt_order->execute([
                        ':nota' => $nota_transaksi,
                        ':id_user' => $id_user,
                        ':teknisi' => $pakai_teknisi,
                        ':total' => $subtotal_komponen,
                        ':status' => $status_pesanan
                    ]);

                    $id_order_baru = $pdo->lastInsertId();

                    $stmt_detail = $pdo->prepare("INSERT INTO order_details (id_order, id_produk, jumlah, harga_satuan) VALUES (:id_order, :id_produk, :jumlah, :harga)");
                    foreach ($items_to_save as $item) {
                        $stmt_detail->execute([
                            ':id_order' => $id_order_baru,
                            ':id_produk' => $item['id_produk'],
                            ':jumlah' => $item['jumlah'],
                            ':harga' => $item['harga_satuan']
                        ]);
                    }

                    $pdo->commit();
                    $_SESSION['keranjang'] = [];

                    // PERUBAHAN UTAMA: Dialihkan langsung ke detail transaksi dengan menyertakan parameter nota transaksi
                    header("Location: detail_transaksi.php?nota=" . urlencode($nota_transaksi));
                    exit();

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = "CHECKOUT_FAILED: " . $e->getMessage();
                }
            }
        }
    }
}

// Ambil Detail Data Produk di Keranjang
$products_in_cart = [];
$total_estimasi = 0;
if (!empty($_SESSION['keranjang'])) {
    $ids = array_keys($_SESSION['keranjang']);
    $in_clause = implode(',', array_fill(0, count($ids), '?'));
    $stmt_cart = $pdo->prepare("SELECT * FROM products WHERE id_produk IN ($in_clause)");
    $stmt_cart->execute($ids);
    $rows = $stmt_cart->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($rows as $row) {
        $qty = $_SESSION['keranjang'][$row['id_produk']];
        $sub = $row['harga_jual'] * $qty;
        $total_estimasi += $sub;
        $row['qty'] = $qty;
        $row['subtotal'] = $sub;
        $products_in_cart[] = $row;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- CONTAINER INNER UTAMA -->
<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: var(--bg-body); color: var(--text-main); overflow: hidden;">
    
    <!-- FORM INDUK (Membungkus totalitas layout panel kiri & kanan) -->
    <form action="" method="POST" style="margin: 0; display: flex; flex-direction: column; height: 100%; overflow: hidden;">
        <input type="hidden" name="action" value="checkout">

        <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; gap: 20px; overflow: hidden;">
            
            <!-- PANEL KIRI: ITEM_MANIFEST_LIST (Rasio flex: 1.1) -->
            <div style="flex: 1.1; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
                
                <div style="flex-shrink: 0;">
                    <h1 style="color: var(--cyan-accent); font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 15px rgba(0, 242, 254, 0.4);">
                        KERANJANG 
                    </h1>
                    <p style="color: var(--text-sub); font-size: 0.75rem; margin-top: 4px; margin-bottom: 0; font-family: 'Inter', sans-serif;">
                        Manajemen manifestasi hardware dan modul rakitan sebelum dieksekusi ke jaringan logistik.
                    </p>
                </div>

                <?php if(isset($error)): ?>
                    <div style="padding: 10px 16px; background: rgba(239, 68, 68, 0.08); border: 1px solid #ef4444; color: #ef4444; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; flex-shrink: 0;">
                        <?= $error; ?>
                    </div>
                <?php endif; ?>

                <!-- GRID LIST MANIFEST -->
                <div style="background: var(--bg-card); border-radius: 16px; border: 1px solid var(--border-color); padding: 15px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; backdrop-filter: blur(10px);">
                    <h3 style="color: #9d4edd; font-family: 'Orbitron', sans-serif; font-size: 0.85rem; margin-top: 0; margin-bottom: 12px; letter-spacing: 0.5px; flex-shrink: 0;">ITEM MANIFEST LIST</h3>
                    
                    <div style="flex-grow: 1; overflow-y: auto; padding-right: 5px;" class="custom-scrollbar">
                        <?php if (empty($products_in_cart)): ?>
                            <div style="text-align: center; padding: 60px 20px; color: var(--text-muted); font-family: 'Orbitron', sans-serif; font-size: 0.75rem;">
                                [ EMPTY CART LOG: Belum ada modul hardware terpasang ]
                                <br>
                                <a href="katalog.php" style="color: var(--cyan-accent); text-decoration: none; display: inline-block; margin-top: 15px; font-size: 0.75rem; border: 1px solid var(--cyan-accent); padding: 6px 12px; border-radius: 6px; font-family: 'Orbitron', sans-serif; font-weight: bold; transition: all 0.2s;" class="btn-back">KEMBALI KE RIG ENGINE</a>
                            </div>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                <?php foreach ($products_in_cart as $item): ?>
                                    <div style="display: flex; justify-content: space-between; align-items: center; background: var(--bg-body); border: 1px solid var(--border-color); padding: 12px 16px; border-radius: 10px;">
                                        <div style="display: flex; align-items: center; gap: 15px;">
                                            <div style="position: relative;">
                                                <img src="../assets/images/produk/<?= htmlspecialchars($item['gambar']); ?>" onerror="this.src='../assets/images/produk/default.png'" style="width: 42px; height: 42px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border-color);">
                                            </div>
                                            <div>
                                                <h4 style="color: var(--text-main); margin: 0; font-size: 0.8rem; font-family: 'Inter', sans-serif; font-weight: 600;"><?= htmlspecialchars($item['nama_produk']); ?></h4>
                                                <span style="font-size: 0.55rem; color: #9d4edd; font-family: 'Orbitron', sans-serif; background: rgba(157, 78, 221, 0.08); padding: 2px 6px; border-radius: 4px; margin-top: 4px; display: inline-block; text-transform: uppercase; font-weight: bold;">
                                                    <?= htmlspecialchars($item['kategori'] ?? 'Hardware'); ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div style="display: flex; align-items: center; gap: 18px;">
                                            <div style="text-align: right;">
                                                <span style="display: block; font-size: 0.65rem; color: var(--text-muted); font-family: 'Orbitron', sans-serif;">QTY: <strong style="color: var(--text-main);"><?= $item['qty']; ?></strong></span>
                                                <span style="display: block; font-size: 0.8rem; color: var(--cyan-accent); font-family: 'Orbitron', sans-serif; font-weight: 700; margin-top: 2px;">Rp <?= number_format($item['subtotal'], 0, ',', '.'); ?></span>
                                            </div>
                                            <!-- Tombol Eject / Remove Modul -->
                                            <button type="submit" name="action" value="remove" onclick="this.form.appendChild(Object.assign(document.createElement('input'),{type:'hidden',name:'id_produk',value:'<?= $item['id_produk']; ?>'}))" style="background: transparent; border: none; color: #ef4444; font-size: 0.7rem; cursor: pointer; font-family: 'Orbitron', sans-serif; font-weight: bold; padding: 4px;">[EJECT]</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- PANEL KANAN: LIVE CHECKOUT MANIFEST (Rasio flex: 0.9) -->
            <div style="flex: 0.9; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
                
                <!-- BOX GUNA_JASA_TEKNISI -->
                <div style="background: var(--bg-card); border-radius: 16px; border: 1px solid var(--border-color); padding: 15px; flex-shrink: 0; backdrop-filter: blur(10px);">
                    <div style="display: flex; gap: 12px; align-items: flex-start;">
                        <input type="checkbox" name="pakai_teknisi" id="chkTeknisi" value="1" onchange="toggleTeknisiView(this.checked)" style="width: 15px; height: 15px; accent-color: var(--cyan-accent); cursor: pointer; margin-top: 2px;">
                        <div>
                            <label for="chkTeknisi" style="color: var(--text-main); font-family: 'Orbitron', sans-serif; font-size: 0.8rem; font-weight: 700; cursor: pointer; display: block; letter-spacing: 0.5px;">GUNA JASA TEKNISI</label>
                            <p style="color: var(--text-sub); font-size: 0.7rem; margin: 4px 0 0 0; font-family: 'Inter', sans-serif; line-height: 1.4;">
                                Centang opsi ini jika Anda ingin sistem dirakit langsung secara profesional oleh <span style="color: #9d4edd; font-weight: bold;">Alex Rig Builder (Teknisi)</span>.
                            </p>
                        </div>
                    </div>
                    
                    <div id="teknisiInfoBox" style="display: none; margin-top: 10px; padding: 8px 12px; background: rgba(157, 78, 221, 0.05); border: 1px solid rgba(157, 78, 221, 0.2); border-radius: 8px; font-size: 0.68rem; color: #d8b4fe; font-family: 'Inter', sans-serif; line-height: 1.4;">
                        <strong>SYSTEM_NOTICE:</strong> Pembayaran ditangguhkan sementara hingga Teknisi selesai memverifikasi dan memasukkan biaya perakitan di sistem.
                    </div>
                </div>

                <!-- BOX TRANSACTION_SUMMARY & TOMBOL UTAMA -->
                <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 20px; display: flex; flex-direction: column; flex-grow: 1; justify-content: space-between; overflow: hidden; backdrop-filter: blur(10px);">
                    
                    <div>
                        <h3 style="font-family: 'Orbitron', sans-serif; color: var(--text-main); font-size: 0.9rem; margin-top: 0; margin-bottom: 15px; letter-spacing: 0.5px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                            RINGKASAN TRANSAKSI
                        </h3>

                        <div style="background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 10px; padding: 12px; display: flex; flex-direction: column; gap: 8px;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: var(--text-sub); font-family: 'Inter', sans-serif;">
                                <span>Total Komponen</span>
                                <span style="color: var(--text-main); font-family: 'Orbitron', sans-serif; font-weight: bold;">Rp <?= number_format($total_estimasi, 0, ',', '.'); ?></span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: var(--text-sub); font-family: 'Inter', sans-serif;">
                                <span>Biaya Perakitan</span>
                                <span id="txtBiayaTeknisi" style="color: var(--text-muted); font-family: 'Orbitron', sans-serif;">Rp 0</span>
                            </div>

                            <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed var(--border-color); padding-top: 8px; margin-top: 2px;">
                                <span style="font-family: 'Orbitron', sans-serif; font-size: 0.75rem; color: var(--text-muted); font-weight: bold;">TOTAL BELANJA</span>
                                <span id="finalTotalDisplay" style="font-family: 'Orbitron', sans-serif; font-size: 1.15rem; color: var(--cyan-accent); font-weight: 900; text-shadow: 0 0 10px rgba(0,242,254,0.3);">
                                    Rp <?= number_format($total_estimasi, 0, ',', '.'); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol checkout -->
                    <button type="submit" name="action" value="checkout" <?= empty($products_in_cart) ? 'disabled' : ''; ?> style="width: 100%; background: linear-gradient(135deg, #0072ff, var(--cyan-accent)); border: none; color: #000; font-family: 'Orbitron', sans-serif; font-weight: 900; padding: 11px 0; border-radius: 8px; font-size: 0.85rem; cursor: pointer; letter-spacing: 0.5px; box-shadow: 0 4px 15px rgba(0, 242, 254, 0.2); transition: all 0.2s; margin-top: 15px;" id="btn-checkout">
                        EXECUTE_CHECKOUT_SYS
                    </button>
                </div>

            </div>

        </div>
    </form>

    <?php include '../includes/footer.php'; ?>
</div>

<!-- ENGINE SCRIPT TEKNISI VIEW -->
<script>
function toggleTeknisiView(isChecked) {
    const infoBox = document.getElementById('teknisiInfoBox');
    const txtBiaya = document.getElementById('txtBiayaTeknisi');
    
    if (isChecked) {
        infoBox.style.display = 'block';
        txtBiaya.innerText = 'WAITING_CALC';
        txtBiaya.style.color = '#9d4edd';
        txtBiaya.style.fontWeight = 'bold';
    } else {
        infoBox.style.display = 'none';
        txtBiaya.innerText = 'Rp 0';
        txtBiaya.style.color = 'var(--text-muted)';
        txtBiaya.style.fontWeight = 'normal';
    }
}
</script>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(0, 242, 254, 0.2); border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: var(--cyan-accent); }
    .btn-back:hover { background: var(--cyan-accent) !important; color: #000 !important; box-shadow: 0 0 10px rgba(0,242,254,0.4); }
    #btn-checkout:hover:not([disabled]) { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(0, 242, 254, 0.4); }
    #btn-checkout:disabled { background: var(--border-color) !important; color: var(--text-muted) !important; cursor: not-allowed !important; box-shadow: none !important; opacity: 0.5; }
</style>