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

// 1. Ambil hitungan antrean perakitan/proses yang menggunakan jasa teknisi (pakai_teknisi = 1)
$stmtQueue = $db->prepare("SELECT COUNT(*) FROM orders WHERE pakai_teknisi = 1 AND status_pesanan IN ('Diproses', 'Merakit (Teknisi)')");
$stmtQueue->execute();
$queueCount = $stmtQueue->fetchColumn();

// 2. Ambil jumlah produk dengan stok kritis (< 3)
$stmtStokKritis = $db->prepare("SELECT COUNT(*) FROM products WHERE stok < 3");
$stmtStokKritis->execute();
$stokKritisCount = $stmtStokKritis->fetchColumn();

// 3. Ambil jumlah PC/Rig selesai yang menggunakan jasa teknisi (Selesai & pakai_teknisi = 1)
$stmtSelesai = $db->prepare("SELECT COUNT(*) FROM orders WHERE pakai_teknisi = 1 AND status_pesanan = 'Selesai'");
$stmtSelesai->execute();
$selesaiCount = $stmtSelesai->fetchColumn();

// 4. Hitung persentase Bench Load secara dinamis
$maxLoad = 10;
$benchLoadPercentage = min(100, round(($queueCount / $maxLoad) * 100));

// 5. Mengambil daftar Manifes Perakitan Aktif (Hanya yang memilih jasa teknisi)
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
      AND o.status_pesanan IN ('Verifikasi Pembayaran', 'Diproses', 'Merakit (Teknisi)')
    GROUP BY o.id_order
    ORDER BY o.tanggal_transaksi DESC
";
$stmtManifes = $db->query($queryManifes);
$manifesList = $stmtManifes->fetchAll(PDO::FETCH_ASSOC);

// 6. Mengambil daftar item spesifik yang stoknya menipis
$stmtAlertStok = $db->query("SELECT nama_produk, stok FROM products WHERE stok < 3 LIMIT 2");
$alertStokList = $stmtAlertStok->fetchAll(PDO::FETCH_ASSOC);

// 7. Ambil data performa rakitan 7 hari terakhir untuk Grafik SVG secara dinamis
$chartData = [];
for ($i = 6; $i >= 0; $i--) {
    $dateStr = date('Y-m-d', strtotime("-$i days"));
    $dayLabel = strtoupper(date('D', strtotime($dateStr))); // e.g. MON, TUE...
    
    // Hitung jumlah order teknisi yang selesai pada tanggal tersebut
    $stmtChart = $db->prepare("
        SELECT COUNT(*) FROM orders 
        WHERE pakai_teknisi = 1 
          AND status_pesanan = 'Selesai' 
          AND DATE(tanggal_transaksi) = :tanggal
    ");
    $stmtChart->execute([':tanggal' => $dateStr]);
    $count = $stmtChart->fetchColumn();
    
    $chartData[] = [
        'label' => $dayLabel,
        'count' => (int)$count
    ];
}

// Konversi data database ke koordinat grafik SVG secara dinamis (Tinggi maksimal SVG = 100)
// Di mana y=90 adalah titik dasar (0 unit) dan y=15 adalah batas atas grafis (misal skala max 5 unit)
$svgCoordinates = "";
$svgPoints = [];
$maxChartScale = 5; // Asumsi skala maksimal koordinat visual adalah 5 pesanan/hari

foreach ($chartData as $index => $data) {
    $x = 10 + ($index * 46.6); // Jarak antar node X (distribusi rata dari x=10 hingga x=290)
    $y = 90 - (min($maxChartScale, $data['count']) / $maxChartScale * 75); // kalkulasi tinggi Y
    $svgPoints[] = "$x $y";
}
$svgPathCoords = "M " . implode(" L ", $svgPoints);
$svgAreaCoords = "M 10 90 L " . implode(" L ", $svgPoints) . " L 290 90 Z";

// Memanggil layout header & sidebar
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- WRAPPER UTAMA: Mengunci proporsi layar dengan glitch-background modern -->
<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #07090e; overflow: hidden; font-family: 'Inter', sans-serif;">

    <!-- AREA ISI KONTEN (Terkunci, Scroll internal otomatis) -->
    <div style="padding: 25px 30px 15px 30px; flex-grow: 1; display: flex; flex-direction: column; gap: 20px; overflow-y: auto;">
        
        <!-- TOP DECK: HEADER & CORE SYSTEM CLOCK -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-shrink: 0; border-bottom: 1px dashed rgba(0, 242, 254, 0.15); padding-bottom: 15px;">
            <div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="width: 8px; height: 8px; background: #00f2fe; border-radius: 50%; box-shadow: 0 0 10px #00f2fe; animation: blink 1.5s infinite;"></span>
                    <h1 style="color: #ffffff; font-family: 'Orbitron', sans-serif; font-size: 1.7rem; font-weight: 900; margin: 0; letter-spacing: 2px; text-transform: uppercase; background: linear-gradient(to right, #ffffff, #00f2fe); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                        ENGINEERING BENCHTERMINAL
                    </h1>
                </div>
                <p style="color: #627b87; font-size: 0.8rem; margin: 6px 0 0 18px;">
                    Sektor Workshop & Logistik Gudang. Wilayah Kerja Rig Master: <span style="color: #00f2fe; font-weight: 600; font-family: 'Orbitron', sans-serif;"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Teknisi')); ?></span>
                </p>
            </div>
            
            <!-- Terminal System Info -->
            <div style="display: flex; gap: 15px; align-items: center;">
                <div style="background: rgba(12, 22, 29, 0.6); padding: 6px 14px; border-radius: 8px; border: 1px solid #132735; text-align: right;">
                    <span style="color: #475569; font-size: 0.55rem; display: block; font-family: 'Orbitron', sans-serif; font-weight: 700;">NODE STATUS</span>
                    <span style="color: #00e5ff; font-size: 0.75rem; font-weight: 800; font-family: 'Orbitron', sans-serif;">ONLINE // SECURE</span>
                </div>
                <div style="background: rgba(12, 22, 29, 0.6); padding: 6px 14px; border-radius: 8px; border: 1px solid #132735; text-align: right;">
                    <span style="color: #475569; font-size: 0.55rem; display: block; font-family: 'Orbitron', sans-serif; font-weight: 700;">WORKBENCH CLOCK</span>
                    <span style="color: #bd00ff; font-size: 0.75rem; font-weight: 800; font-family: 'Orbitron', sans-serif; text-shadow: 0 0 8px rgba(189,0,255,0.4);"><?= date('H:i'); ?> UTC+7</span>
                </div>
            </div>
        </div>

        <!-- MID DECK: WIDGET GRID (4 KOLOM) -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; flex-shrink: 0;">
            
            <!-- Widget 1: Queue Perakitan -->
            <div class="stat-card-cyber" style="background: #0c161d; padding: 20px; border-radius: 12px; border: 1px solid #132735; box-shadow: 0 4px 15px rgba(0,0,0,0.3); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #00e5ff;"></div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <span style="color: #627b87; font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 6px; font-family: 'Orbitron', sans-serif;">QUEUE PERAKITAN</span>
                        <span style="color: #ffffff; font-size: 1.8rem; font-weight: 900; font-family: 'Orbitron', sans-serif; line-height: 1;"><?= $queueCount; ?> <span style="font-size: 0.85rem; color: #00e5ff; font-family: 'Inter', sans-serif; font-weight: 500;">Builds</span></span>
                    </div>
                    <div style="width: 36px; height: 36px; background: rgba(0, 229, 255, 0.05); border-radius: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(0, 229, 255, 0.2);">
                        <span style="font-size: 1.1rem; color: #00e5ff;">⚙️</span>
                    </div>
                </div>
                <a href="tugas_perakitan.php" class="cyber-link-cyan" style="color: #00e5ff; text-decoration: none; font-size: 0.7rem; font-weight: 700; display: inline-flex; align-items: center; margin-top: 15px; gap: 5px; text-transform: uppercase; font-family: 'Orbitron', sans-serif;">
                    Buka Blueprint Tugas <span>→</span>
                </a>
            </div>

            <!-- Widget 2: Stok Menipis -->
            <div class="stat-card-cyber" style="background: #0c161d; padding: 20px; border-radius: 12px; border: 1px solid #132735; box-shadow: 0 4px 15px rgba(0,0,0,0.3); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #ff0055;"></div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <span style="color: #627b87; font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 6px; font-family: 'Orbitron', sans-serif;">STOK MENIPIS (< 3)</span>
                        <span style="color: #ff0055; font-size: 1.8rem; font-weight: 900; font-family: 'Orbitron', sans-serif; line-height: 1; text-shadow: 0 0 10px rgba(255,0,85,0.2);"><?= $stokKritisCount; ?> <span style="font-size: 0.85rem; color: #627b87; font-family: 'Inter', sans-serif; font-weight: 500;">Item</span></span>
                    </div>
                    <div style="width: 36px; height: 36px; background: rgba(255, 0, 85, 0.05); border-radius: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255, 0, 85, 0.2);">
                        <span style="font-size: 1.1rem; color: #ff0055;">⚠️</span>
                    </div>
                </div>
                <a href="cek_stok.php" class="cyber-link-red" style="color: #ff0055; text-decoration: none; font-size: 0.7rem; font-weight: 700; display: inline-flex; align-items: center; margin-top: 15px; gap: 5px; text-transform: uppercase; font-family: 'Orbitron', sans-serif;">
                    Periksa Gudang <span>→</span>
                </a>
            </div>

            <!-- Widget 3: Rig Terakit / Selesai -->
            <div class="stat-card-cyber" style="background: #0c161d; padding: 20px; border-radius: 12px; border: 1px solid #132735; box-shadow: 0 4px 15px rgba(0,0,0,0.3); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #00ff66;"></div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <span style="color: #627b87; font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 6px; font-family: 'Orbitron', sans-serif;">RIG COMPLETED</span>
                        <span style="color: #ffffff; font-size: 1.8rem; font-weight: 900; font-family: 'Orbitron', sans-serif; line-height: 1;"><?= $selesaiCount; ?> <span style="font-size: 0.85rem; color: #00ff66; font-family: 'Inter', sans-serif; font-weight: 500;">Units</span></span>
                    </div>
                    <div style="width: 36px; height: 36px; background: rgba(0, 255, 102, 0.05); border-radius: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(0, 255, 102, 0.2);">
                        <span style="font-size: 1.1rem; color: #00ff66;">✅</span>
                    </div>
                </div>
                <span style="color: #627b87; font-size: 0.65rem; display: block; margin-top: 17px; font-weight: 500;">Kinerja sistem operasional terekam baik.</span>
            </div>

            <!-- Widget 4: Utilisasi Kapasitas Kerja -->
            <div class="stat-card-cyber" style="background: #0c161d; padding: 20px; border-radius: 12px; border: 1px solid #132735; box-shadow: 0 4px 15px rgba(0,0,0,0.3); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #bd00ff;"></div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <span style="color: #627b87; font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 6px; font-family: 'Orbitron', sans-serif;">BENCH LOAD</span>
                        <span style="color: #ffffff; font-size: 1.8rem; font-weight: 900; font-family: 'Orbitron', sans-serif; line-height: 1;"><?= $benchLoadPercentage; ?>% <span style="font-size: 0.85rem; color: #bd00ff; font-family: 'Inter', sans-serif; font-weight: 500;">Busy</span></span>
                    </div>
                    <div style="width: 36px; height: 36px; background: rgba(189, 0, 255, 0.05); border-radius: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(189, 0, 255, 0.2);">
                        <span style="font-size: 1.1rem; color: #bd00ff;">⚡</span>
                    </div>
                </div>
                <!-- Mini Cyber Progress Bar -->
                <div style="width: 100%; height: 4px; background: #070f15; border-radius: 2px; margin-top: 18px; overflow: hidden;">
                    <div style="width: <?= $benchLoadPercentage; ?>%; height: 100%; background: linear-gradient(to right, #bd00ff, #00e5ff); border-radius: 2px;"></div>
                </div>
            </div>
        </div>

        <!-- LOWER DECK: UTAMA LOG & DIAGRAM PERFORMA -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; flex-grow: 1; min-height: 0; overflow: hidden;">
            
            <!-- PANEL KIRI: MANIFES PERAKITAN AKTIF -->
            <div style="background: #0c161d; border-radius: 14px; border: 1px solid #132735; padding: 20px; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 8px 30px rgba(0,0,0,0.4);">
                
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #132735; padding-bottom: 15px; flex-shrink: 0;">
                    <h2 style="color: #ffffff; font-size: 1.05rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 10px; font-family: 'Orbitron', sans-serif; letter-spacing: 0.5px;">
                        <span style="color: #00e5ff;">[+]</span> MANIFES PERAKITAN AKTIF
                    </h2>
                    <a href="cek_stok.php" class="btn-cyber-opname" style="background: rgba(189, 0, 255, 0.1); color: #bd00ff; border: 1px solid rgba(189, 0, 255, 0.3); font-size: 0.7rem; font-weight: 800; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-family: 'Orbitron', sans-serif; letter-spacing: 1px; transition: all 0.3s ease;">
                        STOK OPNAME KOMPONEN
                    </a>
                </div>

                <!-- TABEL SCROLLING INTERNAL -->
                <div style="flex-grow: 1; overflow-y: auto; margin-top: 15px;" class="cyber-table-scroll">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem; text-align: left;">
                        <thead>
                            <tr style="border-bottom: 1px solid #132735; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #627b87; letter-spacing: 1px;">
                                <th style="padding: 12px 10px;">NOTA TRANSAKSI</th>
                                <th style="padding: 12px 10px;">KOMPONEN RIG KLIEN</th>
                                <th style="padding: 12px 10px;">TIPE</th>
                                <th style="padding: 12px 10px;">TANGGAL MASUK</th>
                                <th style="padding: 12px 10px; text-align: center;">STATUS KERJA</th>
                            </tr>
                        </thead>
                        <tbody style="color: #e2f1f8;">
                            <?php if (count($manifesList) > 0): ?>
                                <?php foreach ($manifesList as $row): 
                                    $statusColor = '#eab308';
                                    $statusBg = 'rgba(234, 179, 8, 0.08)';
                                    $statusBorder = 'rgba(234, 179, 8, 0.2)';
                                    
                                    if ($row['status_pesanan'] === 'Verifikasi Pembayaran') {
                                        $statusColor = '#ff0055'; 
                                        $statusBg = 'rgba(255, 0, 85, 0.08)';
                                        $statusBorder = 'rgba(255, 0, 85, 0.2)';
                                    }
                                    
                                    $tipeColor = $row['tipe_penjualan'] === 'Online' ? '#00e5ff' : '#bd00ff';
                                    $tipeBg = $row['tipe_penjualan'] === 'Online' ? 'rgba(0, 229, 255, 0.06)' : 'rgba(189, 0, 255, 0.06)';
                                    $tipeBorder = $row['tipe_penjualan'] === 'Online' ? 'rgba(0, 229, 255, 0.15)' : 'rgba(189, 0, 255, 0.15)';
                                ?>
                                    <tr style="border-bottom: 1px solid rgba(19, 39, 53, 0.4);" class="cyber-tr-hover">
                                        <td style="padding: 14px 10px; font-weight: 700; color: #00e5ff; font-family: 'Orbitron', sans-serif;"><?= htmlspecialchars($row['nota_transaksi']); ?></td>
                                        <td style="padding: 14px 10px; font-weight: 500; font-size:0.8rem; max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($row['detail_komponen']); ?>">
                                            <?= htmlspecialchars($row['detail_komponen']); ?>
                                        </td>
                                        <td style="padding: 14px 10px;">
                                            <span style="background: <?= $tipeBg; ?>; color: <?= $tipeColor; ?>; border: 1px solid <?= $tipeBorder; ?>; padding: 2px 6px; border-radius: 4px; font-size: 0.65rem; font-weight: bold; font-family: 'Orbitron', sans-serif;">
                                                <?= htmlspecialchars($row['tipe_penjualan']); ?>
                                            </span>
                                        </td>
                                        <td style="padding: 14px 10px; color: #627b87; font-size: 0.8rem;"><?= date('d M Y, H:i', strtotime($row['tanggal_transaksi'])); ?></td>
                                        <td style="padding: 14px 10px; text-align: center;">
                                            <span style="background: <?= $statusBg; ?>; color: <?= $statusColor; ?>; border: 1px solid <?= $statusBorder; ?>; padding: 5px 12px; border-radius: 6px; font-size: 0.7rem; font-weight: 800; font-family: 'Orbitron', sans-serif; display: inline-block; width: 130px; text-transform: uppercase;">
                                                <?= htmlspecialchars($row['status_pesanan']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="padding: 50px 20px; text-align: center; color: #627b87; font-family: 'Orbitron', sans-serif; font-size: 0.8rem; letter-spacing: 1px;">
                                        <div style="font-size: 2rem; margin-bottom: 10px;">📡</div>
                                        [ SYSTEM CLEAR: BELUM ADA PESANAN DENGAN JASA TEKNISI ]
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PANEL KANAN: GRAFIK PRODUKTIVITAS & ANTARMUKA HARDWARE -->
            <div style="display: flex; flex-direction: column; gap: 20px; overflow: hidden;">
                
                <!-- Sub-Panel 1: Grafik Performa Rakitan Mingguan (Dinamis Berbasis Database) -->
                <div style="background: #0c161d; border-radius: 14px; border: 1px solid #132735; padding: 18px; box-shadow: 0 8px 30px rgba(0,0,0,0.4); display: flex; flex-direction: column;">
                    <span style="color: #ffffff; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.5px; margin-bottom: 15px; display: block;">
                        // GRAFIK REBUILT RIG (7 HARI TERAKHIR)
                    </span>
                    
                    <!-- Line Chart Realisasi SVG -->
                    <div style="width: 100%; height: 110px; display: flex; align-items: flex-end; justify-content: center;">
                        <svg viewBox="0 0 300 100" style="width: 100%; height: 100%;">
                            <!-- Grid Lines -->
                            <line x1="0" y1="20" x2="300" y2="20" stroke="#132735" stroke-dasharray="2,2"/>
                            <line x1="0" y1="50" x2="300" y2="50" stroke="#132735" stroke-dasharray="2,2"/>
                            <line x1="0" y1="80" x2="300" y2="80" stroke="#132735" stroke-dasharray="2,2"/>
                            
                            <!-- Area Gradient under line -->
                            <path d="<?= $svgAreaCoords; ?>" fill="url(#cyan-grad)" opacity="0.15"/>
                            
                            <!-- Line Chart -->
                            <path d="<?= $svgPathCoords; ?>" fill="none" stroke="#00e5ff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                            
                            <!-- Data Nodes Dots -->
                            <?php foreach ($chartData as $index => $data): 
                                $x = 10 + ($index * 46.6);
                                $y = 90 - (min($maxChartScale, $data['count']) / $maxChartScale * 75);
                            ?>
                                <circle cx="<?= $x; ?>" cy="<?= $y; ?>" r="3.5" fill="#0c161d" stroke="#00e5ff" stroke-width="2">
                                    <title><?= $data['label'] . ': ' . $data['count']; ?> Rig</title>
                                </circle>
                            <?php endforeach; ?>
                            
                            <!-- Definitions -->
                            <defs>
                                <linearGradient id="cyan-grad" x1="0%" y1="0%" x2="0%" y2="100%">
                                    <stop offset="0%" stop-color="#00e5ff"/>
                                    <stop offset="100%" stop-color="#00e5ff" stop-opacity="0"/>
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>
                    
                    <!-- Label Hari Dinamis -->
                    <div style="display: flex; justify-content: space-between; color: #475569; font-size: 0.6rem; font-family: 'Orbitron', sans-serif; font-weight: 700; padding-top: 8px; border-top: 1px solid rgba(19, 39, 53, 0.5);">
                        <?php foreach ($chartData as $data): ?>
                            <span><?= $data['label']; ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Sub-Panel 2: Tugas Terkini & Alert Stok Sistem Kritis -->
                <div style="background: #0c161d; border-radius: 14px; border: 1px solid #132735; padding: 18px; box-shadow: 0 8px 30px rgba(0,0,0,0.4); flex-grow: 1; display: flex; flex-direction: column; overflow: hidden;">
                    <span style="color: #ffffff; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.5px; margin-bottom: 12px; display: block;">
                        // TUGAS & NOTIFIKASI TERKINI
                    </span>
                    
                    <div style="flex-grow: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 10px;" class="cyber-table-scroll">
                        <!-- Notif 1: Status Statis QC Bench -->
                        <div style="background: rgba(6, 8, 12, 0.4); padding: 10px 12px; border-radius: 8px; border-left: 3px solid #bd00ff; border-top: 1px solid rgba(255,255,255,0.02);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                <span style="color: #e2f1f8; font-size: 0.75rem; font-weight: 700;">QC Pass Standard</span>
                                <span style="color: #475569; font-size: 0.6rem; font-family: 'Orbitron', sans-serif;">ACTIVE</span>
                            </div>
                            <p style="color: #627b87; font-size: 0.7rem; margin: 0; line-height: 1.3;">Semua pesanan perakitan PC wajib melalui pengujian kestabilan benchmark hardware sebelum diserahkan.</p>
                        </div>

                        <!-- Notif 2: Alert Stok Kritis -->
                        <?php if(count($alertStokList) > 0): ?>
                            <?php foreach($alertStokList as $stokAlert): ?>
                                <div style="background: rgba(6, 8, 12, 0.4); padding: 10px 12px; border-radius: 8px; border-left: 3px solid #eab308; border-top: 1px solid rgba(255,255,255,0.02);">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                        <span style="color: #e2f1f8; font-size: 0.75rem; font-weight: 700;">Restock Alert</span>
                                        <span style="color: #475569; font-size: 0.6rem; font-family: 'Orbitron', sans-serif;">DATABASE LOG</span>
                                    </div>
                                    <p style="color: #627b87; font-size: 0.7rem; margin: 0; line-height: 1.3;">Stok <strong style="color: #eab308;"><?= htmlspecialchars($stokAlert['nama_produk']); ?></strong> kritis, tersisa <span style="color: #ff0055; font-weight: bold;"><?= $stokAlert['stok']; ?></span> unit di gudang.</p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="background: rgba(6, 8, 12, 0.4); padding: 10px 12px; border-radius: 8px; border-left: 3px solid #00ff66; border-top: 1px solid rgba(255,255,255,0.02);">
                                <p style="color: #627b87; font-size: 0.7rem; margin: 0;">Log Logistik Aman. Tidak ada stok kritis.</p>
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

<!-- EMBEDDED CYBERPUNK COMPONENT STYLES -->
<style>
    @keyframes blink {
        0%, 100% { opacity: 0.3; }
        50% { opacity: 1; }
    }

    .cyber-table-scroll::-webkit-scrollbar {
        width: 4px;
    }
    .cyber-table-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .cyber-table-scroll::-webkit-scrollbar-thumb {
        background: #132735;
        border-radius: 4px;
    }
    .cyber-table-scroll::-webkit-scrollbar-thumb:hover {
        background: #00e5ff;
    }

    .stat-card-cyber {
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.25s ease;
    }
    .stat-card-cyber:hover {
        transform: translateY(-2px);
        border-color: #00e5ff !important;
    }

    .cyber-tr-hover {
        transition: background 0.2s ease;
    }
    .cyber-tr-hover:hover {
        background: rgba(19, 39, 53, 0.25);
    }

    .cyber-link-cyan:hover { gap: 8px; text-shadow: 0 0 8px #00e5ff; }
    .cyber-link-red:hover { gap: 8px; text-shadow: 0 0 8px #ff0055; }

    .btn-cyber-opname:hover {
        background: #bd00ff !important;
        color: #06080c !important;
        box-shadow: 0 0 15px rgba(189, 0, 255, 0.5);
    }
</style>