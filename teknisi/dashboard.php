<?php
// teknisi/dashboard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi halaman: Pastikan user login dan merupakan Teknisi
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Teknisi') {
    header("Location: ../index.php");
    exit();
}

// Integrasi Koneksi Database
try {
    $db = new PDO("mysql:host=localhost;dbname=toko_komputer;charset=utf8mb4", "root", "");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi Sistem Gagal: " . $e->getMessage());
}

// 1. Queue Perakitan
$stmtQueue = $db->prepare("SELECT COUNT(*) FROM orders WHERE pakai_teknisi = 1 AND status_pesanan IN ('Menunggu Harga Teknisi', 'Diproses', 'Merakit (Teknisi)')");
$stmtQueue->execute();
$queueCount = $stmtQueue->fetchColumn();

// 2. Stok Kritis (< 3)
$stmtStokKritis = $db->prepare("SELECT COUNT(*) FROM products WHERE stok < 3");
$stmtStokKritis->execute();
$stokKritisCount = $stmtStokKritis->fetchColumn();

// 3. Rig Completed
$stmtSelesai = $db->prepare("SELECT COUNT(*) FROM orders WHERE pakai_teknisi = 1 AND status_pesanan = 'Selesai'");
$stmtSelesai->execute();
$selesaiCount = $stmtSelesai->fetchColumn();

// 4. Bench Load
$maxLoad = 10;
$benchLoadPercentage = min(100, round(($queueCount / $maxLoad) * 100));

// 5. Manifes Perakitan Aktif
$queryManifes = "
    SELECT 
        o.id_order, 
        o.nota_transaksi, 
        o.tipe_penjualan, 
        o.status_pesanan,
        o.tanggal_transaksi,
        GROUP_CONCAT(CONCAT(p.nama_produk, ' (', od.jumlah, ')') SEPARATOR ', ') AS detail_komponen
    FROM orders o
    JOIN order_details od ON o.id_order = od.id_order
    JOIN products p ON od.id_produk = p.id_produk
    WHERE o.pakai_teknisi = 1 
      AND o.status_pesanan IN ('Menunggu Harga Teknisi', 'Verifikasi Pembayaran', 'Diproses', 'Merakit (Teknisi)')
    GROUP BY o.id_order
    ORDER BY o.tanggal_transaksi DESC
";
$stmtManifes = $db->query($queryManifes);
$manifesList = $stmtManifes->fetchAll(PDO::FETCH_ASSOC);

// 6. Alert Stok Menipis
$stmtAlertStok = $db->query("SELECT nama_produk, stok FROM products WHERE stok < 3 ORDER BY stok ASC LIMIT 4");
$alertStokList = $stmtAlertStok->fetchAll(PDO::FETCH_ASSOC);

// 7. Query Data Grafik 7 Hari Terakhir
$chartLabels = [];
$chartCounts = [];
for ($i = 6; $i >= 0; $i--) {
    $dateStr = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('d M', strtotime($dateStr));
    
    $stmtChart = $db->prepare("
        SELECT COUNT(*) FROM orders 
        WHERE pakai_teknisi = 1 
          AND status_pesanan = 'Selesai' 
          AND DATE(tanggal_transaksi) = :tanggal
    ");
    $stmtChart->execute([':tanggal' => $dateStr]);
    $chartCounts[] = (int)$stmtChart->fetchColumn();
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Include Chart.js via CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- WRAPPER UTAMA DENGAN OVERFLOW SAFETY -->
<div style="flex-grow: 1; width: 100%; min-width: 0; box-sizing: border-box; background: var(--bg-body); font-family: 'Inter', sans-serif; display: flex; flex-direction: column; justify-content: space-between;">

    <!-- AREA KONTEN CONTAINER -->
    <div style="padding: 20px; width: 100%; max-width: 100%; box-sizing: border-box; display: flex; flex-direction: column; gap: 20px; overflow-x: hidden;">
        
        <!-- TOP DECK: HEADER & WIDGET WAKTU REALTIME -->
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed var(--border-color); padding-bottom: 15px; flex-wrap: wrap; gap: 15px; width: 100%; box-sizing: border-box;">
            <div style="min-width: 250px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="width: 10px; height: 10px; background: var(--cyan-accent); border-radius: 50%; box-shadow: 0 0 12px var(--cyan-accent); animation: blink 1.5s infinite;"></span>
                    <h1 style="color: var(--text-main); font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1.5px; text-transform: uppercase;">
                        ENGINEERING BENCHTERMINAL
                    </h1>
                </div>
                <p style="color: var(--text-muted); font-size: 0.8rem; margin: 4px 0 0 20px;">
                    Sektor Workshop & Logistik Gudang. Rig Master On-Duty: <span style="color: var(--cyan-accent); font-weight: 700; font-family: 'Orbitron', sans-serif;"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Teknisi')); ?></span>
                </p>
            </div>
            
            <!-- Terminal System Info & Realtime Clock Widget -->
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <div style="background: var(--bg-card); padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-color); text-align: right;">
                    <span style="color: var(--text-muted); font-size: 0.55rem; display: block; font-family: 'Orbitron', sans-serif; font-weight: 700; letter-spacing: 1px;">NODE STATUS</span>
                    <span style="color: #10b981; font-size: 0.7rem; font-weight: 800; font-family: 'Orbitron', sans-serif; display: flex; align-items: center; justify-content: flex-end; gap: 5px;">
                        <svg width="8" height="8" viewBox="0 0 8 8"><circle cx="4" cy="4" r="4" fill="#10b981"/></svg> ONLINE
                    </span>
                </div>
                
                <div style="background: var(--bg-card); padding: 6px 14px; border-radius: 8px; border: 1px solid var(--cyan-accent); text-align: right;">
                    <span id="realtime-daydate" style="color: var(--text-muted); font-size: 0.6rem; display: block; font-family: 'Orbitron', sans-serif; font-weight: 700; text-transform: uppercase;">--,-- ----</span>
                    <span id="realtime-clock" style="color: var(--cyan-accent); font-size: 0.9rem; font-weight: 900; font-family: 'Orbitron', sans-serif; letter-spacing: 1px;">00:00:00 WIB</span>
                </div>
            </div>
        </div>

        <!-- MID DECK: 4 STAT CARDS GRID -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; width: 100%; box-sizing: border-box;">
            
            <!-- Widget 1: Queue Perakitan -->
            <div class="stat-card-cyber" style="background: var(--bg-card); padding: 16px; border-radius: 10px; border: 1px solid var(--border-color); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: var(--cyan-accent);"></div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <span style="color: var(--text-muted); font-size: 0.6rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 4px; font-family: 'Orbitron', sans-serif;">QUEUE PERAKITAN</span>
                        <span style="color: var(--text-main); font-size: 1.6rem; font-weight: 900; font-family: 'Orbitron', sans-serif; line-height: 1;"><?= $queueCount; ?> <span style="font-size: 0.75rem; color: var(--cyan-accent); font-family: 'Inter', sans-serif; font-weight: 500;">Builds</span></span>
                    </div>
                    <div style="width: 36px; height: 36px; background: rgba(2, 132, 199, 0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--cyan-accent);">
                        <svg width="18" height="18" fill="none" stroke="var(--cyan-accent)" stroke-width="2" viewBox="0 0 24 24"><path d="M12 15a3 3 0 100-6 3 3 0 000 6z"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
                    </div>
                </div>
                <a href="tugas_perakitan.php" class="cyber-link-cyan" style="color: var(--cyan-accent); text-decoration: none; font-size: 0.65rem; font-weight: 700; display: inline-flex; align-items: center; margin-top: 12px; gap: 4px; text-transform: uppercase; font-family: 'Orbitron', sans-serif;">
                    BUKA BLUEPRINT TUGAS <span>→</span>
                </a>
            </div>

            <!-- Widget 2: Stok Menipis -->
            <div class="stat-card-cyber" style="background: var(--bg-card); padding: 16px; border-radius: 10px; border: 1px solid var(--border-color); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #ef4444;"></div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <span style="color: var(--text-muted); font-size: 0.6rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 4px; font-family: 'Orbitron', sans-serif;">STOK MENIPIS (&lt; 3)</span>
                        <span style="color: #ef4444; font-size: 1.6rem; font-weight: 900; font-family: 'Orbitron', sans-serif; line-height: 1;"><?= $stokKritisCount; ?> <span style="font-size: 0.75rem; color: var(--text-muted); font-family: 'Inter', sans-serif; font-weight: 500;">Item</span></span>
                    </div>
                    <div style="width: 36px; height: 36px; background: rgba(239, 68, 68, 0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(239, 68, 68, 0.3);">
                        <svg width="18" height="18" fill="none" stroke="#ef4444" stroke-width="2" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0zM12 9v4M12 17h.01"/></svg>
                    </div>
                </div>
                <a href="cek_stok.php" class="cyber-link-red" style="color: #ef4444; text-decoration: none; font-size: 0.65rem; font-weight: 700; display: inline-flex; align-items: center; margin-top: 12px; gap: 4px; text-transform: uppercase; font-family: 'Orbitron', sans-serif;">
                    PERIKSA GUDANG <span>→</span>
                </a>
            </div>

            <!-- Widget 3: Rig Completed -->
            <div class="stat-card-cyber" style="background: var(--bg-card); padding: 16px; border-radius: 10px; border: 1px solid var(--border-color); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #10b981;"></div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <span style="color: var(--text-muted); font-size: 0.6rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 4px; font-family: 'Orbitron', sans-serif;">RIG COMPLETED</span>
                        <span style="color: var(--text-main); font-size: 1.6rem; font-weight: 900; font-family: 'Orbitron', sans-serif; line-height: 1;"><?= $selesaiCount; ?> <span style="font-size: 0.75rem; color: #10b981; font-family: 'Inter', sans-serif; font-weight: 500;">Units</span></span>
                    </div>
                    <div style="width: 36px; height: 36px; background: rgba(16, 185, 129, 0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(16, 185, 129, 0.3);">
                        <svg width="18" height="18" fill="none" stroke="#10b981" stroke-width="2" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg>
                    </div>
                </div>
                <span style="color: var(--text-muted); font-size: 0.65rem; display: block; margin-top: 14px; font-weight: 500;">Kinerja sistem operasional baik.</span>
            </div>

            <!-- Widget 4: Bench Load -->
            <div class="stat-card-cyber" style="background: var(--bg-card); padding: 16px; border-radius: 10px; border: 1px solid var(--border-color); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: var(--purple-accent);"></div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <span style="color: var(--text-muted); font-size: 0.6rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 4px; font-family: 'Orbitron', sans-serif;">BENCH LOAD</span>
                        <span style="color: var(--text-main); font-size: 1.6rem; font-weight: 900; font-family: 'Orbitron', sans-serif; line-height: 1;"><?= $benchLoadPercentage; ?>% <span style="font-size: 0.75rem; color: var(--purple-accent); font-family: 'Inter', sans-serif; font-weight: 500;">Busy</span></span>
                    </div>
                    <div style="width: 36px; height: 36px; background: rgba(157, 78, 221, 0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--purple-accent);">
                        <svg width="18" height="18" fill="none" stroke="var(--purple-accent)" stroke-width="2" viewBox="0 0 24 24"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                    </div>
                </div>
                <div style="width: 100%; height: 5px; background: var(--bg-body); border-radius: 3px; margin-top: 15px; overflow: hidden;">
                    <div style="width: <?= $benchLoadPercentage; ?>%; height: 100%; background: linear-gradient(90deg, var(--purple-accent), var(--cyan-accent)); border-radius: 3px;"></div>
                </div>
            </div>
        </div>

        <!-- LOWER DECK: MANIFES PERAKITAN AKTIF & GRAFIK (RESPONSIVE GRID) -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; width: 100%; box-sizing: border-box;">
            
            <!-- PANEL KIRI: MANIFES PERAKITAN AKTIF -->
            <div style="background: var(--bg-card); border-radius: 12px; border: 1px solid var(--border-color); padding: 18px; display: flex; flex-direction: column; box-shadow: 0 8px 30px var(--shadow-color); min-width: 0;">
                
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 12px; gap: 10px; flex-wrap: wrap;">
                    <h2 style="color: var(--text-main); font-size: 0.9rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 8px; font-family: 'Orbitron', sans-serif; letter-spacing: 0.5px;">
                        <span style="color: var(--cyan-accent);">[+]</span> MANIFES PERAKITAN AKTIF
                    </h2>
                    <a href="cek_stok.php" class="btn-cyber-opname" style="background: rgba(157, 78, 221, 0.12); color: var(--purple-accent); border: 1px solid var(--purple-accent); font-size: 0.65rem; font-weight: 800; padding: 6px 10px; border-radius: 6px; text-decoration: none; font-family: 'Orbitron', sans-serif; letter-spacing: 1px; transition: all 0.3s ease;">
                        STOK OPNAME
                    </a>
                </div>

                <!-- TABEL REALTIME DENGAN SCROLLBAR KECIL -->
                <div style="overflow-x: auto; margin-top: 12px; width: 100%;" class="cyber-table-scroll">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem; text-align: left;">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--border-color); font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--text-muted); letter-spacing: 1px;">
                                <th style="padding: 10px;">NOTA TRANSAKSI</th>
                                <th style="padding: 10px;">KOMPONEN RIG KLIEN</th>
                                <th style="padding: 10px;">TIPE</th>
                                <th style="padding: 10px; text-align: center;">STATUS KERJA</th>
                            </tr>
                        </thead>
                        <tbody style="color: var(--text-main);">
                            <?php if (count($manifesList) > 0): ?>
                                <?php foreach ($manifesList as $row): 
                                    $statusColor = '#d97706';
                                    $statusBg = 'rgba(217, 119, 6, 0.12)';
                                    $statusBorder = 'rgba(217, 119, 6, 0.3)';
                                    
                                    if ($row['status_pesanan'] === 'Verifikasi Pembayaran' || $row['status_pesanan'] === 'Menunggu Harga Teknisi') {
                                        $statusColor = '#ef4444'; 
                                        $statusBg = 'rgba(239, 68, 68, 0.12)';
                                        $statusBorder = 'rgba(239, 68, 68, 0.3)';
                                    } else if ($row['status_pesanan'] === 'Merakit (Teknisi)') {
                                        $statusColor = 'var(--cyan-accent)';
                                        $statusBg = 'rgba(2, 132, 199, 0.12)';
                                        $statusBorder = 'var(--cyan-accent)';
                                    }
                                    
                                    $tipeColor = $row['tipe_penjualan'] === 'Online' ? 'var(--cyan-accent)' : 'var(--purple-accent)';
                                    $tipeBg = $row['tipe_penjualan'] === 'Online' ? 'rgba(2, 132, 199, 0.1)' : 'rgba(157, 78, 221, 0.1)';
                                    $tipeBorder = $row['tipe_penjualan'] === 'Online' ? 'var(--cyan-accent)' : 'var(--purple-accent)';
                                ?>
                                    <tr style="border-bottom: 1px solid var(--border-color);" class="cyber-tr-hover">
                                        <td style="padding: 10px; font-weight: 700; color: var(--cyan-accent); font-family: 'Orbitron', sans-serif; white-space: nowrap; font-size: 0.72rem;"><?= htmlspecialchars($row['nota_transaksi']); ?></td>
                                        <td style="padding: 10px; font-weight: 500; font-size: 0.75rem; max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--text-main);" title="<?= htmlspecialchars($row['detail_komponen']); ?>">
                                            <?= htmlspecialchars($row['detail_komponen']); ?>
                                        </td>
                                        <td style="padding: 10px;">
                                            <span style="background: <?= $tipeBg; ?>; color: <?= $tipeColor; ?>; border: 1px solid <?= $tipeBorder; ?>; padding: 2px 5px; border-radius: 4px; font-size: 0.6rem; font-weight: bold; font-family: 'Orbitron', sans-serif;">
                                                <?= htmlspecialchars($row['tipe_penjualan']); ?>
                                            </span>
                                        </td>
                                        <td style="padding: 10px; text-align: center;">
                                            <span style="background: <?= $statusBg; ?>; color: <?= $statusColor; ?>; border: 1px solid <?= $statusBorder; ?>; padding: 3px 8px; border-radius: 5px; font-size: 0.6rem; font-weight: 800; font-family: 'Orbitron', sans-serif; display: inline-block; text-transform: uppercase; white-space: nowrap;">
                                                <?= htmlspecialchars($row['status_pesanan']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" style="padding: 30px 10px; text-align: center; color: var(--text-muted); font-family: 'Orbitron', sans-serif; font-size: 0.75rem;">
                                        [ SYSTEM CLEAR: BELUM ADA PESANAN DENGAN JASA TEKNISI ]
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PANEL KANAN: GRAFIK & NOTIFIKASI -->
            <div style="display: flex; flex-direction: column; gap: 20px; min-width: 0; width: 100%;">
                
                <!-- GRAFIK INTERAKTIF CHART.JS -->
                <div style="background: var(--bg-card); border-radius: 12px; border: 1px solid var(--border-color); padding: 18px; box-shadow: 0 8px 30px var(--shadow-color); min-width: 0; width: 100%; box-sizing: border-box;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <span style="color: var(--text-main); font-family: 'Orbitron', sans-serif; font-size: 0.7rem; font-weight: 800; letter-spacing: 0.5px;">
                            // GRAFIK PRODUKTIVITAS (7 HARI)
                        </span>
                        <span style="color: var(--cyan-accent); font-size: 0.6rem; font-family: 'Orbitron', sans-serif; font-weight: bold;">LIVE</span>
                    </div>
                    
                    <!-- Container Canvas dengan max-width 100% -->
                    <div style="position: relative; height: 160px; width: 100%; max-width: 100%; overflow: hidden;">
                        <canvas id="productivityChart"></canvas>
                    </div>
                </div>

                <!-- NOTIFIKASI RESTOCK ALERT -->
                <div style="background: var(--bg-card); border-radius: 12px; border: 1px solid var(--border-color); padding: 18px; box-shadow: 0 8px 30px var(--shadow-color);">
                    <span style="color: var(--text-main); font-family: 'Orbitron', sans-serif; font-size: 0.7rem; font-weight: 800; letter-spacing: 0.5px; margin-bottom: 10px; display: block;">
                        // RESTOCK ALERT & NOTIFIKASI
                    </span>
                    
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <div style="background: var(--bg-body); padding: 8px 10px; border-radius: 6px; border-left: 3px solid var(--purple-accent); border-top: 1px solid var(--border-color);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px;">
                                <span style="color: var(--text-main); font-size: 0.7rem; font-weight: 700;">QC Pass Standard</span>
                                <span style="color: var(--text-muted); font-size: 0.55rem; font-family: 'Orbitron', sans-serif;">STANDARD</span>
                            </div>
                            <p style="color: var(--text-muted); font-size: 0.65rem; margin: 0; line-height: 1.2;">Wajib lulus pengujian stress-test benchmark sebelum unit diserahkan.</p>
                        </div>

                        <?php if(count($alertStokList) > 0): ?>
                            <?php foreach($alertStokList as $stokAlert): ?>
                                <div style="background: var(--bg-body); padding: 8px 10px; border-radius: 6px; border-left: 3px solid #ef4444; border-top: 1px solid var(--border-color);">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px;">
                                        <span style="color: var(--text-main); font-size: 0.7rem; font-weight: 700;"><?= htmlspecialchars($stokAlert['nama_produk']); ?></span>
                                        <span style="color: #ef4444; font-size: 0.6rem; font-family: 'Orbitron', sans-serif; font-weight: bold;">STOK: <?= $stokAlert['stok']; ?></span>
                                    </div>
                                    <p style="color: var(--text-muted); font-size: 0.65rem; margin: 0;">Stok komponen berada di batas kritis.</p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="background: var(--bg-body); padding: 8px 10px; border-radius: 6px; border-left: 3px solid #10b981; border-top: 1px solid var(--border-color);">
                                <p style="color: var(--text-muted); font-size: 0.65rem; margin: 0;">Log Logistik Aman. Tidak ada stok kritis.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
        
    </div>

    <!-- FOOTER -->
    <?php include '../includes/footer.php'; ?>

</div>

<!-- JAVASCRIPT REALTIME CLOCK & CHART.JS -->
<script>
    function updateRealtimeClock() {
        const now = new Date();
        const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
        
        const dayName = days[now.getDay()];
        const dayDate = String(now.getDate()).padStart(2, '0');
        const monthName = months[now.getMonth()];
        const year = now.getFullYear();
        
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        
        document.getElementById('realtime-daydate').innerText = `${dayName}, ${dayDate} ${monthName} ${year}`;
        document.getElementById('realtime-clock').innerText = `${hours}:${minutes}:${seconds} WIB`;
    }

    setInterval(updateRealtimeClock, 1000);
    updateRealtimeClock();

    document.addEventListener("DOMContentLoaded", function () {
        const ctx = document.getElementById('productivityChart').getContext('2d');
        
        const gradient = ctx.createLinearGradient(0, 0, 0, 160);
        gradient.addColorStop(0, 'rgba(2, 132, 199, 0.4)');
        gradient.addColorStop(1, 'rgba(2, 132, 199, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($chartLabels); ?>,
                datasets: [{
                    label: 'Rig Selesai',
                    data: <?= json_encode($chartCounts); ?>,
                    borderColor: '#0284c7',
                    borderWidth: 2,
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.3,
                    pointBackgroundColor: '#0284c7',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 1,
                    pointRadius: 3,
                    pointHoverRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleFont: { family: 'Orbitron', size: 9 },
                        bodyFont: { family: 'Inter', size: 11 },
                        padding: 8,
                        borderColor: '#0284c7',
                        borderWidth: 1,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return `Selesai: ${context.parsed.y} Unit Rig`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#627b87', font: { family: 'Orbitron', size: 8 } }
                    },
                    y: {
                        grid: { color: 'rgba(255, 255, 255, 0.05)' },
                        ticks: { color: '#627b87', font: { family: 'Inter', size: 9 }, stepSize: 1 },
                        beginAtZero: true
                    }
                }
            }
        });
    });
</script>

<!-- STYLES FIX -->
<style>
    @keyframes blink {
        0%, 100% { opacity: 0.3; }
        50% { opacity: 1; }
    }

    .cyber-table-scroll::-webkit-scrollbar {
        width: 4px;
        height: 4px;
    }
    .cyber-table-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .cyber-table-scroll::-webkit-scrollbar-thumb {
        background: var(--border-color);
        border-radius: 4px;
    }

    .stat-card-cyber {
        transition: transform 0.2s ease, border-color 0.2s ease;
    }
    .stat-card-cyber:hover {
        transform: translateY(-2px);
        border-color: var(--cyan-accent) !important;
    }

    .cyber-tr-hover:hover {
        background: var(--bg-hover);
    }

    .btn-cyber-opname:hover {
        background: var(--purple-accent) !important;
        color: #ffffff !important;
    }
</style>