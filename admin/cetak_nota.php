<?php
// admin/cetak_nota.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') { die("Akses Ditolak."); }

require_once '../config/koneksi.php';

$id_order = isset($_GET['id_order']) ? intval($_GET['id_order']) : 0;

try {
    // 1. Ambil Data Utama Order & User (Cocok dengan tabel 'orders' & 'users')
    $stmt = $pdo->prepare("SELECT orders.*, users.nama_lengkap, users.email, users.telepon 
                           FROM orders 
                           INNER JOIN users ON orders.id_user = users.id_user 
                           WHERE orders.id_order = :id");
    $stmt->execute([':id' => $id_order]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) { die("Data Transaksi Tidak Ditemukan."); }

    // 2. Ambil Rincian Item Produk (Disamakan dengan tabel 'order_details' & 'products')
    $stmt_items = $pdo->prepare("SELECT od.*, p.nama_produk 
                                 FROM order_details od
                                 INNER JOIN products p ON od.id_produk = p.id_produk
                                 WHERE od.id_order = :id");
    $stmt_items->execute([':id' => $id_order]);
    $items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice_<?= htmlspecialchars($order['nota_transaksi']); ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; color: #000; background: #fff; margin: 20px; font-size: 12px; position: relative; }
        .invoice-box { max-width: 700px; margin: auto; padding: 20px; border: 1px dashed #000; position: relative; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        .company-title { font-size: 18px; font-weight: bold; }
        .watermark-lunas {
            position: absolute;
            top: 45%;
            left: 30%;
            transform: rotate(-25deg);
            font-size: 75px;
            color: rgba(26, 188, 156, 0.20);
            border: 8px solid rgba(26, 188, 156, 0.20);
            padding: 10px 30px;
            font-weight: 900;
            letter-spacing: 5px;
            text-transform: uppercase;
            pointer-events: none;
            font-family: 'Arial', sans-serif;
        }
        table { width: 100%; border-collapse: collapse; text-align: left; margin-top: 15px; }
        table th { border-bottom: 1px solid #000; padding: 6px; font-weight: bold; }
        table td { padding: 6px; vertical-align: top; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .total-row { font-weight: bold; }
        .border-top-dashed { border-top: 1px dashed #000; }
        .footer-note { text-align: center; margin-top: 40px; font-size: 10px; border-top: 1px solid #000; padding-top: 10px; }
        
        @media print {
            body { margin: 0; }
            .invoice-box { border: none; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

<div class="no-print" style="max-width: 700px; margin: 0 auto 10px auto; text-align: right;">
    <button onclick="window.print();" style="padding: 6px 15px; background: #10b981; color:#fff; border:none; border-radius:4px; cursor:pointer; font-weight:bold; font-family: 'Arial', sans-serif;">CETAK NOTA (PRINT)</button>
</div>

<div class="invoice-box">
    <!-- Watermark Stamp Tergantung Status -->
    <?php if ($order['status_pesanan'] === 'Selesai' || $order['status_pesanan'] === 'Diterima' || $order['status_pesanan'] === 'Dikirim'): ?>
        <div class="watermark-lunas">LUNAS</div>
    <?php endif; ?>

    <div class="header">
        <div>
            <div class="company-title">TOKO KOMPUTER CORE</div>
            <div>Mangga Dua Mall, Jakarta, Indonesia</div>
        </div>
        <div class="text-right">
            <div style="font-size: 16px; font-weight: bold;">NOTA INVOICE</div>
            <div>Nota Ref: <strong><?= htmlspecialchars($order['nota_transaksi']); ?></strong></div>
            <div>Tanggal: <?= date('d M Y H:i', strtotime($order['tanggal_transaksi'])); ?></div>
        </div>
    </div>

    <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
        <div>
            <strong>DITUJUKAN KEPADA:</strong><br>
            Nama Klien : <?= htmlspecialchars($order['nama_lengkap']); ?><br>
            ID Member  : UID-<?= $order['id_user']; ?><br>
            Telepon    : <?= $order['telepon'] ? htmlspecialchars($order['telepon']) : '-'; ?><br>
            Email      : <?= htmlspecialchars($order['email']); ?>
        </div>
        <div class="text-right">
            <strong>METODE & STATUS:</strong><br>
            Tipe Trx : Penjualan <?= htmlspecialchars($order['tipe_penjualan']); ?><br>
            Status   : <span style="text-transform: uppercase; font-weight: bold;"><?= htmlspecialchars($order['status_pesanan']); ?></span>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>DESKRIPSI PRODUK</th>
                <th class="text-center" style="width: 50px;">QTY</th>
                <th class="text-right" style="width: 120px;">HARGA SATUAN</th>
                <th class="text-right" style="width: 130px;">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $subtotal_produk = 0;
            foreach ($items as $item): 
                $subtotal_item = $item['harga_satuan'] * $item['jumlah'];
                $subtotal_produk += $subtotal_item;
            ?>
                <tr>
                    <td><?= htmlspecialchars($item['nama_produk']); ?></td>
                    <td class="text-center"><?= $item['jumlah']; ?></td>
                    <td class="text-right">Rp <?= number_format($item['harga_satuan'], 0, ',', '.'); ?></td>
                    <td class="text-right">Rp <?= number_format($subtotal_item, 0, ',', '.'); ?></td>
                </tr>
            <?php endforeach; ?>
            
            <!-- Perhitungan Akuntansi Sesuai Kolom Database Anda -->
            <tr class="total-row border-top-dashed">
                <td colspan="3" class="text-right">SUBTOTAL PRODUK:</td>
                <td class="text-right">Rp <?= number_format($subtotal_produk, 0, ',', '.'); ?></td>
            </tr>
            
            <?php if ($order['diskon'] > 0): ?>
            <tr class="total-row">
                <td colspan="3" class="text-right" style="color: #d32f2f;">DISKON (-):</td>
                <td class="text-right" style="color: #d32f2f;">Rp <?= number_format($order['diskon'], 0, ',', '.'); ?></td>
            </tr>
            <?php endif; ?>

            <?php if ($order['pajak'] > 0): ?>
            <tr class="total-row">
                <td colspan="3" class="text-right">PAJAK (+):</td>
                <td class="text-right">Rp <?= number_format($order['pajak'], 0, ',', '.'); ?></td>
            </tr>
            <?php endif; ?>

            <tr class="total-row border-top-dashed" style="font-size: 13px;">
                <td colspan="3" class="text-right">TOTAL BERSIH (GRAND TOTAL):</td>
                <td class="text-right">Rp <?= number_format($order['total_bayar'], 0, ',', '.'); ?></td>
            </tr>
        </tbody>
    </table>

    <div class="footer-note" style="display: flex; align-items: center; justify-content: space-between; margin-top: 30px; border-top: 1px solid #000; padding-top: 15px;">
        <div style="text-align: left; font-size: 10px;">
            Terima kasih telah berbelanja di Toko Komputer Core.<br>
            *Nota ini dikeluarkan secara resmi melalui sistem komputerisasi internal dan sah tanpa tanda tangan basah*<br>
            <strong>Scan QR Code di samping untuk verifikasi keaslian nota transaksi.</strong>
        </div>
        <div style="text-align: right;">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=90x90&data=<?= urlencode('VERIFY-NOTA:' . $order['nota_transaksi'] . '|TOTAL:' . $order['total_bayar']); ?>" alt="QR Code Nota" style="width: 80px; height: 80px; border: 1px solid #ccc; padding: 3px;">
        </div>
    </div>
</div>

</body>
</html>