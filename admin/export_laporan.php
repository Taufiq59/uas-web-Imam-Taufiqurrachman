<?php
// admin/export_laporan.php - Modul Export Laporan Lengkap (Excel & PDF Print)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') { die("Akses Ditolak: Khusus Administrator."); }

require_once '../config/koneksi.php';

$jenis_laporan = $_GET['jenis'] ?? 'penjualan';
$tgl_mulai     = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tgl_selesai   = $_GET['tgl_selesai'] ?? date('Y-m-d');
$action        = $_GET['action'] ?? '';

// Handle Export Excel / CSV
if ($action === 'export_excel') {
    $filename = "laporan_{$jenis_laporan}_" . date('Ymd', strtotime($tgl_mulai)) . "_" . date('Ymd', strtotime($tgl_selesai)) . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    // Add UTF-8 BOM for Excel
    fputs($output, $bom = chr(0xEF) . chr(0xBB) . chr(0xBF));

    if ($jenis_laporan === 'penjualan') {
        fputcsv($output, ['ID Order', 'Nota Transaksi', 'Tanggal', 'Pelanggan', 'Tipe Penjualan', 'Metode Bayar', 'Status', 'Total Bayar']);
        $stmt = $pdo->prepare("
            SELECT o.id_order, o.nota_transaksi, o.tanggal_transaksi, COALESCE(u.nama_lengkap, 'Guest Offline') as pelanggan, 
                   o.tipe_penjualan, o.metode_pembayaran, o.status_pesanan, o.total_bayar 
            FROM orders o 
            LEFT JOIN users u ON o.id_user = u.id_user 
            WHERE DATE(o.tanggal_transaksi) BETWEEN :tgl_mulai AND :tgl_selesai 
            ORDER BY o.tanggal_transaksi DESC
        ");
        $stmt->execute([':tgl_mulai' => $tgl_mulai, ':tgl_selesai' => $tgl_selesai]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
    } else {
        fputcsv($output, ['ID Supply', 'Nota Pembelian', 'Tanggal', 'Supplier', 'Biaya Kirim', 'Total Bayar']);
        $stmt = $pdo->prepare("
            SELECT s.id_supply, s.nota_pembelian, s.tanggal, sup.nama_supplier, s.biaya_kirim, s.total_bayar 
            FROM supply_orders s 
            JOIN suppliers sup ON s.id_supplier = sup.id_supplier 
            WHERE DATE(s.tanggal) BETWEEN :tgl_mulai AND :tgl_selesai 
            ORDER BY s.tanggal DESC
        ");
        $stmt->execute([':tgl_mulai' => $tgl_mulai, ':tgl_selesai' => $tgl_selesai]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
    }
    fclose($output);
    exit();
}

// Handle Print / PDF View
if ($action === 'export_pdf') {
    if ($jenis_laporan === 'penjualan') {
        $stmt = $pdo->prepare("
            SELECT o.*, COALESCE(u.nama_lengkap, 'Guest Offline') as pelanggan 
            FROM orders o 
            LEFT JOIN users u ON o.id_user = u.id_user 
            WHERE DATE(o.tanggal_transaksi) BETWEEN :tgl_mulai AND :tgl_selesai 
            ORDER BY o.tanggal_transaksi DESC
        ");
        $stmt->execute([':tgl_mulai' => $tgl_mulai, ':tgl_selesai' => $tgl_selesai]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare("
            SELECT s.*, sup.nama_supplier 
            FROM supply_orders s 
            JOIN suppliers sup ON s.id_supplier = sup.id_supplier 
            WHERE DATE(s.tanggal) BETWEEN :tgl_mulai AND :tgl_selesai 
            ORDER BY s.tanggal DESC
        ");
        $stmt->execute([':tgl_mulai' => $tgl_mulai, ':tgl_selesai' => $tgl_selesai]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Laporan_<?= ucfirst($jenis_laporan) ?>_<?= $tgl_mulai ?>_<?= $tgl_selesai ?></title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; color: #000; }
            h2, h4 { margin: 5px 0; text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 15px; }
            table th, table td { border: 1px solid #000; padding: 6px; text-align: left; }
            table th { background: #eee; font-weight: bold; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
            @media print { .no-print { display: none; } }
        </style>
    </head>
    <body>
        <div class="no-print" style="text-align: right; margin-bottom: 15px;">
            <button onclick="window.print();" style="padding: 8px 16px; background: #00f2fe; border: none; border-radius: 4px; font-weight: bold; cursor: pointer;">CETAK / SAVE PDF</button>
        </div>
        <h2>LAPORAN REKAPITULASI <?= STRTOUPPER($jenis_laporan); ?></h2>
        <h4>TOKO KOMPUTER CORE - PERIODE: <?= date('d/m/Y', strtotime($tgl_mulai)); ?> s/d <?= date('d/m/Y', strtotime($tgl_selesai)); ?></h4>

        <table>
            <thead>
                <?php if ($jenis_laporan === 'penjualan'): ?>
                    <tr>
                        <th>No</th>
                        <th>Nota</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Tipe</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th class="text-right">Total Bayar</th>
                    </tr>
                <?php else: ?>
                    <tr>
                        <th>No</th>
                        <th>Nota Pembelian</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th class="text-right">Biaya Kirim</th>
                        <th class="text-right">Total Bayar</th>
                    </tr>
                <?php endif; ?>
            </thead>
            <tbody>
                <?php 
                $no = 1; 
                $grand_total = 0;
                foreach ($rows as $r): 
                    $grand_total += $r['total_bayar'];
                ?>
                    <?php if ($jenis_laporan === 'penjualan'): ?>
                        <tr>
                            <td class="text-center"><?= $no++; ?></td>
                            <td><?= htmlspecialchars($r['nota_transaksi']); ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($r['tanggal_transaksi'])); ?></td>
                            <td><?= htmlspecialchars($r['pelanggan']); ?></td>
                            <td><?= htmlspecialchars($r['tipe_penjualan']); ?></td>
                            <td><?= htmlspecialchars($r['metode_pembayaran']); ?></td>
                            <td><?= htmlspecialchars($r['status_pesanan']); ?></td>
                            <td class="text-right">Rp <?= number_format($r['total_bayar'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td class="text-center"><?= $no++; ?></td>
                            <td><?= htmlspecialchars($r['nota_pembelian']); ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($r['tanggal'])); ?></td>
                            <td><?= htmlspecialchars($r['nama_supplier']); ?></td>
                            <td class="text-right">Rp <?= number_format($r['biaya_kirim'], 0, ',', '.'); ?></td>
                            <td class="text-right">Rp <?= number_format($r['total_bayar'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                <tr style="font-weight: bold; background: #f9f9f9;">
                    <td colspan="<?= $jenis_laporan === 'penjualan' ? '7' : '5' ?>" class="text-right">TOTAL KESELURUHAN:</td>
                    <td class="text-right">Rp <?= number_format($grand_total, 0, ',', '.'); ?></td>
                </tr>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    exit();
}

// Data Tampilan Normal Admin Panel
if ($jenis_laporan === 'penjualan') {
    $stmt = $pdo->prepare("
        SELECT o.*, COALESCE(u.nama_lengkap, 'Guest Offline') as pelanggan 
        FROM orders o 
        LEFT JOIN users u ON o.id_user = u.id_user 
        WHERE DATE(o.tanggal_transaksi) BETWEEN :tgl_mulai AND :tgl_selesai 
        ORDER BY o.tanggal_transaksi DESC
    ");
    $stmt->execute([':tgl_mulai' => $tgl_mulai, ':tgl_selesai' => $tgl_selesai]);
    $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("
        SELECT s.*, sup.nama_supplier 
        FROM supply_orders s 
        JOIN suppliers sup ON s.id_supplier = sup.id_supplier 
        WHERE DATE(s.tanggal) BETWEEN :tgl_mulai AND :tgl_selesai 
        ORDER BY s.tanggal DESC
    ");
    $stmt->execute([':tgl_mulai' => $tgl_mulai, ':tgl_selesai' => $tgl_selesai]);
    $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="dashboard-main-wrapper" style="flex-grow: 1; display: flex; flex-direction: column; min-height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; overflow-y: auto;">
    <div style="padding: 25px 30px; flex: 1;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <div>
                <h1 style="font-family: 'Orbitron', sans-serif; font-size: 1.5rem; margin: 0; color: var(--text-main);">REKAPITULASI LAPORAN</h1>
                <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 4px;">Filter dan ekspor laporan transaksi penjualan serta pembelian supplier.</p>
            </div>
        </div>

        <!-- FILTER CARD -->
        <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; padding: 20px; margin-bottom: 25px;">
            <form action="export_laporan.php" method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
                <div>
                    <label style="display: block; font-size: 0.75rem; font-family: 'Orbitron', sans-serif; color: var(--text-muted); margin-bottom: 6px;">JENIS LAPORAN</label>
                    <select name="jenis" style="padding: 10px 14px; border-radius: 8px; background: var(--bg-body); border: 1px solid var(--border-color); color: var(--text-main);">
                        <option value="penjualan" <?= $jenis_laporan === 'penjualan' ? 'selected' : '' ?>>Penjualan (Sales)</option>
                        <option value="pembelian" <?= $jenis_laporan === 'pembelian' ? 'selected' : '' ?>>Pembelian Supplier (Restock)</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; font-family: 'Orbitron', sans-serif; color: var(--text-muted); margin-bottom: 6px;">TANGGAL MULAI</label>
                    <input type="date" name="tgl_mulai" value="<?= htmlspecialchars($tgl_mulai) ?>" style="padding: 10px 14px; border-radius: 8px; background: var(--bg-body); border: 1px solid var(--border-color); color: var(--text-main);">
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; font-family: 'Orbitron', sans-serif; color: var(--text-muted); margin-bottom: 6px;">TANGGAL SELESAI</label>
                    <input type="date" name="tgl_selesai" value="<?= htmlspecialchars($tgl_selesai) ?>" style="padding: 10px 14px; border-radius: 8px; background: var(--bg-body); border: 1px solid var(--border-color); color: var(--text-main);">
                </div>
                <button type="submit" style="padding: 10px 20px; background: var(--cyan-accent); color: #0b0f19; border: none; border-radius: 8px; font-weight: 700; cursor: pointer;">🔍 FILTER DATA</button>
                <a href="export_laporan.php?jenis=<?= $jenis_laporan ?>&tgl_mulai=<?= $tgl_mulai ?>&tgl_selesai=<?= $tgl_selesai ?>&action=export_excel" style="padding: 10px 18px; background: #10b981; color: #fff; border-radius: 8px; text-decoration: none; font-weight: 700;">📊 EXPORT EXCEL (.CSV)</a>
                <a href="export_laporan.php?jenis=<?= $jenis_laporan ?>&tgl_mulai=<?= $tgl_mulai ?>&tgl_selesai=<?= $tgl_selesai ?>&action=export_pdf" target="_blank" style="padding: 10px 18px; background: #ef4444; color: #fff; border-radius: 8px; text-decoration: none; font-weight: 700;">📄 CETAK PDF</a>
            </form>
        </div>

        <!-- TABLE RESULT -->
        <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; overflow: hidden;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                <thead>
                    <tr style="background: rgba(255,255,255,0.03); border-bottom: 1px solid var(--border-color); color: var(--cyan-accent); text-align: left;">
                        <th style="padding: 14px;">No</th>
                        <th style="padding: 14px;">Nota</th>
                        <th style="padding: 14px;">Tanggal</th>
                        <th style="padding: 14px;"><?= $jenis_laporan === 'penjualan' ? 'Pelanggan' : 'Supplier' ?></th>
                        <th style="padding: 14px;"><?= $jenis_laporan === 'penjualan' ? 'Status' : 'Biaya Kirim' ?></th>
                        <th style="padding: 14px; text-align: right;">Total Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    $sum_total = 0;
                    foreach ($report_data as $row): 
                        $sum_total += $row['total_bayar'];
                    ?>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 12px 14px;"><?= $no++; ?></td>
                            <td style="padding: 12px 14px; font-weight: bold;"><?= htmlspecialchars($row['nota_transaksi'] ?? $row['nota_pembelian']); ?></td>
                            <td style="padding: 12px 14px;"><?= date('d/m/Y H:i', strtotime($row['tanggal_transaksi'] ?? $row['tanggal'])); ?></td>
                            <td style="padding: 12px 14px;"><?= htmlspecialchars($row['pelanggan'] ?? $row['nama_supplier']); ?></td>
                            <td style="padding: 12px 14px;"><?= htmlspecialchars($row['status_pesanan'] ?? ('Rp ' . number_format($row['biaya_kirim'], 0, ',', '.'))); ?></td>
                            <td style="padding: 12px 14px; text-align: right; font-weight: bold; color: var(--cyan-accent);">Rp <?= number_format($row['total_bayar'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($report_data)): ?>
                        <tr>
                            <td colspan="6" style="padding: 20px; text-align: center; color: var(--text-muted);">Tidak ada data transaksi pada periode ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</main>
