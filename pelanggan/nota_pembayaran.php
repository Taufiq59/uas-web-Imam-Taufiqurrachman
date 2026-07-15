<?php
// pelanggan/nota_pembayaran.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman Pelanggan
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pelanggan') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/koneksi.php';

if (!isset($_GET['nota']) || empty($_GET['nota'])) {
    die("CRITICAL_ERR: Nota parameter tidak ditemukan.");
}

$nota = trim($_GET['nota']);

// ENGINE BACKEND MENGGUNAKAN LEFT JOIN UNTUK PREVENSI DATA_NOT_FOUND PADA AKUN NULL
$stmt_order = $pdo->prepare("SELECT o.*, u.nama_lengkap, u.email FROM orders o 
                             LEFT JOIN users u ON o.id_user = u.id_user 
                             WHERE o.nota_transaksi = :nota LIMIT 1");
$stmt_order->execute([':nota' => $nota]);
$order = $stmt_order->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("DATA_NOT_FOUND: Kode register manifestasi tidak valid.");
}

// Ambil Detail Rincian Item Komponen Belanja
$stmt_detail = $pdo->prepare("SELECT od.*, p.nama_produk, p.kategori, p.gambar FROM order_details od 
                              JOIN products p ON od.id_produk = p.id_produk 
                              WHERE od.id_order = :id_order");
$stmt_detail->execute([':id_order' => $order['id_order']]);
$details = $stmt_detail->fetchAll(PDO::FETCH_ASSOC);

// Hitung subtotal hardware manual dari manifest item
$subtotal_hardware = 0;
foreach ($details as $d) {
    $subtotal_hardware += ($d['harga_satuan'] * $d['jumlah']);
}

// Penentuan teks status dinamis & instruksi alur logistik pembayaran
$watermark = "";
$instruksi_pembayaran = "";

if ($order['status_pesanan'] === 'Menunggu Harga Teknisi') {
    $watermark = "HOLD FOR REVIEW";
    $instruksi_pembayaran = "Pesanan diserahkan ke tim teknisi untuk penentuan nilai jasa perakitan hardware. Silakan periksa halaman Riwayat secara berkala untuk info tagihan final.";
} elseif ($order['status_pesanan'] === 'Verifikasi Pembayaran') {
    $watermark = "UNPAID SYSTEM";
    $instruksi_pembayaran = "Silakan lakukan pemindahan dana transfer nominal tagihan penuh ke Virtual Account Core Bank Mandiri: <strong>123-000-9988-771</strong> a.n CYBERCORE LOGISTIC.";
} else {
    $watermark = strtoupper($order['status_pesanan']);
    $instruksi_pembayaran = "Status transaksi terverifikasi sistem: " . $order['status_pesanan'];
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- CONTAINER INNER UTAMA (Menghilangkan layar hitam terpotong) -->
<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; position: relative; overflow: hidden;">
    
    <!-- WATERMARK FONT AGRESIF DI BACKGROUND LAYAR -->
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-25deg); font-family: 'Orbitron', sans-serif; font-size: 3.8rem; font-weight: 900; color: rgba(255, 255, 255, 0.02); border: 4px solid rgba(255, 255, 255, 0.015); padding: 10px 30px; border-radius: 16px; pointer-events: none; white-space: nowrap; z-index: 1; text-shadow: 0 0 20px rgba(255,255,255,0.01);">
        <?= $watermark; ?>
    </div>

    <!-- MAPPING LAYOUT DUA PANEL YANG IDENTIK DENGAN KERANJANG TERMINAL -->
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; gap: 20px; overflow: hidden; z-index: 2; position: relative;">
        
        <!-- PANEL KIRI: ITEM_MANIFEST_LIST (Rasio flex: 1.1) -->
        <div style="flex: 1.1; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
            
            <div style="flex-shrink: 0; display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h1 style="color: #00f2fe; font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 15px rgba(0, 242, 254, 0.4);">
                        INVOICE BILLING TERMINAL
                    </h1>
                    <p style="color: #64748b; font-size: 0.75rem; margin-top: 4px; margin-bottom: 0; font-family: 'Inter', sans-serif;">
                        Nota manifestasi perakitan hardware dan detail record transaksi jaringan logistik.
                    </p>
                </div>
            </div>

            <!-- GRID LIST MANIFEST DARI ITEM YANG SUDAH DIBELI -->
            <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.04); padding: 15px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; backdrop-filter: blur(10px);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-shrink: 0;">
                    <h3 style="color: #9d4edd; font-family: 'Orbitron', sans-serif; font-size: 0.85rem; margin: 0; letter-spacing: 0.5px;">ITEM MANIFEST LIST</h3>
                    <span style="font-family: 'Orbitron'; font-size: 0.75rem; color: #fff; font-weight: bold; background: rgba(255,255,255,0.03); padding: 2px 10px; border-radius: 4px; border: 1px solid rgba(255,255,255,0.05);">
                        <?= htmlspecialchars($order['nota_transaksi']); ?>
                    </span>
                </div>
                
                <div style="flex-grow: 1; overflow-y: auto; padding-right: 5px;" class="custom-scrollbar">
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <?php foreach ($details as $item): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.01); border: 1px solid rgba(255,255,255,0.03); padding: 12px 16px; border-radius: 10px;">
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <div style="position: relative;">
                                        <img src="../assets/images/produk/<?= htmlspecialchars($item['gambar']); ?>" onerror="this.src='../assets/images/produk/default.png'" style="width: 42px; height: 42px; object-fit: cover; border-radius: 6px; border: 1px solid rgba(255,255,255,0.08);">
                                    </div>
                                    <div>
                                        <h4 style="color: #fff; margin: 0; font-size: 0.8rem; font-family: 'Inter', sans-serif; font-weight: 600;"><?= htmlspecialchars($item['nama_produk']); ?></h4>
                                        <span style="font-size: 0.55rem; color: #9d4edd; font-family: 'Orbitron', sans-serif; background: rgba(157, 78, 221, 0.08); padding: 2px 6px; border-radius: 4px; margin-top: 4px; display: inline-block; text-transform: uppercase; font-weight: bold;">
                                            <?= htmlspecialchars($item['kategori']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div style="display: flex; align-items: center; gap: 18px;">
                                    <div style="text-align: right;">
                                        <span style="display: block; font-size: 0.65rem; color: #64748b; font-family: 'Orbitron', sans-serif;">QTY: <strong style="color: #fff;"><?= $item['jumlah']; ?></strong></span>
                                        <span style="display: block; font-size: 0.8rem; color: #38bdf8; font-family: 'Orbitron', sans-serif; font-weight: 700; margin-top: 2px;">Rp <?= number_format($item['harga_satuan'] * $item['jumlah'], 0, ',', '.'); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- PANEL KANAN: LIVE CHECKOUT MANIFEST (Rasio flex: 0.9) -->
        <div style="flex: 0.9; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
            
            <!-- BOX METADATA DESTINASI DAN TRACKING ROUTE -->
            <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255,255,255,0.04); padding: 15px; flex-shrink: 0; backdrop-filter: blur(10px); display: flex; flex-direction: column; gap: 12px;">
                <div>
                    <span style="display:block; color: #475569; font-family:'Orbitron'; font-size: 0.6rem; font-weight:bold; margin-bottom: 2px;">CUSTOMER DESTINATION</span>
                    <strong style="color: #fff; font-family: 'Inter'; font-size: 0.8rem;"><?= !empty($order['nama_lengkap']) ? htmlspecialchars($order['nama_lengkap']) : 'Online Customer / Guest'; ?></strong>
                    <span style="display: block; font-size: 0.7rem; color: #64748b; font-family: 'Inter';"><?= !empty($order['email']) ? htmlspecialchars($order['email']) : '-'; ?></span>
                </div>
                
                <div style="border-top: 1px dashed rgba(255,255,255,0.05); padding-top: 8px;">
                    <span style="display:block; color: #475569; font-family:'Orbitron'; font-size: 0.6rem; font-weight:bold; margin-bottom: 2px;">ROUTING TYPE</span>
                    <div style="font-family: 'Inter'; font-size: 0.72rem; color: #e2e8f0; display:flex; justify-content:space-between;">
                        <span>Kanal Penjualan:</span>
                        <strong style="color:#fff;"><?= htmlspecialchars($order['tipe_penjualan']); ?> System</strong>
                    </div>
                    <div style="font-family: 'Inter'; font-size: 0.72rem; color: #e2e8f0; display:flex; justify-content:space-between; margin-top: 3px;">
                        <span>Opsi Perakitan:</span>
                        <strong><?= $order['pakai_teknisi'] == 1 ? '<span style="color:#9d4edd;">Dengan Jasa Teknisi</span>' : '<span style="color:#64748b;">Rakit Mandiri</span>'; ?></strong>
                    </div>
                </div>
            </div>

            <!-- BOX TRANSACTION_SUMMARY & INSTRUKSI PENUH -->
            <div style="background: rgba(11, 15, 25, 0.4); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 16px; padding: 20px; display: flex; flex-direction: column; flex-grow: 1; justify-content: space-between; overflow: hidden; backdrop-filter: blur(10px);">
                
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <div>
                        <h3 style="font-family: 'Orbitron', sans-serif; color: #fff; font-size: 0.9rem; margin-top: 0; margin-bottom: 12px; letter-spacing: 0.5px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">
                            TRANSACTION SUMMARY
                        </h3>

                        <div style="background: #06080c; border: 1px solid rgba(255,255,255,0.04); border-radius: 10px; padding: 12px; display: flex; flex-direction: column; gap: 8px;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: #64748b; font-family: 'Inter', sans-serif;">
                                <span>Total Komponen</span>
                                <span style="color: #fff; font-family: 'Orbitron', sans-serif; font-weight: bold;">Rp <?= number_format($subtotal_hardware, 0, ',', '.'); ?></span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: #64748b; font-family: 'Inter', sans-serif;">
                                <span>Biaya Perakitan</span>
                                <span style="font-family: 'Orbitron', sans-serif; font-weight: bold; <?= $order['pakai_teknisi'] == 1 && $order['biaya_teknisi'] == 0 ? 'color:#9d4edd;' : 'color:#fff;' ?>">
                                    <?= $order['pakai_teknisi'] == 1 ? ($order['biaya_teknisi'] == 0 ? 'PENDING_CALC' : 'Rp '.number_format($order['biaya_teknisi'], 0, ',', '.')) : 'Rp 0'; ?>
                                </span>
                            </div>

                            <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed rgba(255,255,255,0.08); padding-top: 8px; margin-top: 2px;">
                                <span style="font-family: 'Orbitron', sans-serif; font-size: 0.75rem; color: #94a3b8; font-weight: bold;">FINAL TOTAL</span>
                                <span style="font-family: 'Orbitron', sans-serif; font-size: 1.15rem; color: #00f2fe; font-weight: 900; text-shadow: 0 0 10px rgba(0,242,254,0.3);">
                                    Rp <?= number_format($order['total_bayar'], 0, ',', '.'); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- CONTAINER INTRUKSI TRANSAKSI SISTEM -->
                    <div style="background: rgba(255, 255, 255, 0.01); border: 1px solid rgba(255, 255, 255, 0.03); border-radius: 10px; padding: 12px; font-family: 'Inter', sans-serif; font-size: 0.7rem; line-height: 1.4;">
                        <span style="display: block; font-family: 'Orbitron'; font-size: 0.6rem; color: #00f2fe; font-weight: bold; margin-bottom: 4px;">SYSTEM INSTRUCTION</span>
                        <div style="color: #94a3b8; margin: 0;"><?= $instruksi_pembayaran; ?></div>
                    </div>
                </div>

                <!-- BUTTON CONTROLLER BAWAH -->
                <a href="riwayat_transaksi.php" style="width: 100%; text-align: center; text-decoration: none; background: linear-gradient(135deg, #0072ff, #00f2fe); border: none; color: #000; font-family: 'Orbitron', sans-serif; font-weight: 900; padding: 11px 0; border-radius: 8px; font-size: 0.85rem; cursor: pointer; letter-spacing: 0.5px; box-shadow: 0 4px 15px rgba(0, 242, 254, 0.2); transition: all 0.2s; margin-top: 15px; display: block; box-sizing: border-box;" id="btn-monitor">
                    MELIHAT STATUS ORDER
                </a>
            </div>

        </div>

    </div>

    <?php include '../includes/footer.php'; ?>
</div>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.01); }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(0, 242, 254, 0.1); border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(0, 242, 254, 0.3); }
    #btn-monitor:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(0, 242, 254, 0.4); }
</style>