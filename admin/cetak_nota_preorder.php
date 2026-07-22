<?php
// admin/cetak_nota_preorder.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    exit("Akses ditolak.");
}

require_once '../config/koneksi.php';

// Menangkap parameter id_supply dari URL sesuai screenshot (?id_supply=2)
$id_supply = isset($_GET['id_supply']) ? intval($_GET['id_supply']) : 0;

try {
    // Get Manifest Header dari tabel supply_orders
    $stmt = $pdo->prepare("SELECT so.*, s.nama_supplier 
                           FROM supply_orders so 
                           LEFT JOIN suppliers s ON so.id_supplier = s.id_supplier 
                           WHERE so.id_supply = :id_supply");
    $stmt->execute([':id_supply' => $id_supply]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        exit("MANIFEST_NOT_FOUND: ID Supply Transaksi tidak valid.");
    }

    // Get Manifest Details dari tabel supply_purchase_details
    $stmt_detail = $pdo->prepare("SELECT spd.*, p.nama_produk, p.kategori 
                                  FROM supply_purchase_details spd 
                                  JOIN products p ON spd.id_produk = p.id_produk 
                                  WHERE spd.id_supply = :id_supply");
    $stmt_detail->execute([':id_supply' => $id_supply]);
    $details = $stmt_detail->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    exit("DATABASE_ERROR: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MANIFEST_INBOUND_<?= htmlspecialchars($order['nota_pembelian']); ?></title>
    <style>
        body { 
            font-family: 'Courier New', Courier, monospace; 
            background: #fff; 
            color: #000; 
            margin: 20px; 
            padding: 0; 
            font-size: 12px; 
        }
        .nota-box { 
            max-width: 700px; 
            margin: auto; 
            border: 1px solid #000; 
            padding: 20px; 
        }
        .header-title { 
            font-weight: bold; 
            font-size: 16px; 
            margin-bottom: 5px; 
            text-transform: uppercase; 
        }
        .meta-table, .item-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 15px; 
        }
        .item-table th, .item-table td { 
            border-bottom: 1px dashed #000; 
            padding: 6px; 
            text-align: left; 
        }
        .item-table th { 
            border-top: 1px solid #000; 
            border-bottom: 1px solid #000; 
        }
        .text-right { 
            text-align: right !important; 
        }
        .footer-note { 
            margin-top: 30px; 
            text-align: center; 
            font-size: 10px; 
            border-top: 1px dashed #000; 
            padding-top: 10px; 
        }
        @media print {
            body { 
                margin: 0; 
                padding: 10px; 
            }
            .nota-box { 
                border: none; 
                max-width: 100%; 
            }
        }
    </style>
</head>
<body onload="window.print();">

<div class="nota-box">
    <!-- Header Nota -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
        <div>
            <div class="header-title">CYBERCORE HARDWARE REVOLUTION</div>
            <div>Rig Station & Log System Procurement</div>
            <div>Status: SUPPLY ORDER / INBOUND VERIFIED</div>
        </div>
        <div class="text-right">
            <strong>MANIFEST_ID: <?= htmlspecialchars($order['nota_pembelian']); ?></strong><br>
            Tanggal: <?= date('d/m/Y H:i:s', strtotime($order['tanggal'] ?? date('Y-m-d H:i:s'))); ?>
        </div>
    </div>

    <!-- Meta Informasi -->
    <table class="meta-table">
        <tr>
            <td style="width: 18%;">SUPPLIER VENDOR</td>
            <td style="width: 42%;">: <strong><?= htmlspecialchars($order['nama_supplier'] ?? '-'); ?></strong></td>
            <td style="width: 15%;">SYSTEM_LOG</td>
            <td style="width: 25%;">: AUTOMATIC_INBOUND</td>
        </tr>
    </table>

    <!-- Tabel Item Manifest -->
    <table class="item-table">
        <thead>
            <tr>
                <th style="width: 5%;">NO</th>
                <th style="width: 15%;">KATEGORI</th>
                <th style="width: 45%;">DESKRIPSI KOMPONEN</th>
                <th style="width: 10%;" class="text-right">QTY</th>
                <th style="width: 12%;" class="text-right">HARGA BELI</th>
                <th style="width: 13%;" class="text-right">SUBTOTAL</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            $total_qty = 0;
            $subtotal_komponen = 0;
            
            foreach ($details as $item): 
                $subtotal_item = $item['harga_beli'] * $item['jumlah'];
                $subtotal_komponen += $subtotal_item;
                $total_qty += $item['jumlah'];
            ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td>[<?= htmlspecialchars($item['kategori']); ?>]</td>
                    <td><?= htmlspecialchars($item['nama_produk']); ?></td>
                    <td class="text-right"><?= number_format($item['jumlah'], 0, ',', '.'); ?></td>
                    <td class="text-right"><?= number_format($item['harga_beli'], 0, ',', '.'); ?></td>
                    <td class="text-right"><?= number_format($subtotal_item, 0, ',', '.'); ?></td>
                </tr>
            <?php endforeach; ?>
            
            <!-- Summary Section -->
            <tr>
                <td colspan="3" class="text-right" style="border: none; font-weight: bold;">TOTAL QUANTITY:</td>
                <td class="text-right" style="border: none; font-weight: bold;"><?= number_format($total_qty, 0, ',', '.'); ?></td>
                <td class="text-right" style="border: none;">Subtotal:</td>
                <td class="text-right" style="border: none;">Rp <?= number_format($subtotal_komponen, 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td colspan="4" style="border: none;"></td>
                <td class="text-right" style="border: none;">Biaya Kirim:</td>
                <td class="text-right" style="border: none;">Rp <?= number_format($order['biaya_kirim'], 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td colspan="4" style="border: none;"></td>
                <td class="text-right" style="border: none;">Biaya Lainnya:</td>
                <td class="text-right" style="border: none;">Rp <?= number_format($order['biaya_lainnya'], 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td colspan="4" style="border: none;"></td>
                <td class="text-right" style="font-weight: bold; border-top: 1px solid #000;">GRAND TOTAL:</td>
                <td class="text-right" style="font-weight: bold; border-top: 1px solid #000; font-size: 13px;">Rp <?= number_format($order['total_bayar'], 0, ',', '.'); ?></td>
            </tr>
        </tbody>
    </table>

    <!-- Footer Nota -->
    <div class="footer-note">
        <p>Dokumen ini merupakan bukti manifes restock inventaris resmi yang sah.<br>Data komponen otomatis di-append ke master database.</p>
    </div>
</div>

</body>
</html>