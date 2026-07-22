<?php
// pelanggan/dashboard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi halaman: Pastikan user login dan merupakan Pelanggan
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pelanggan') {
    header("Location: ../login.php");
    exit();
}

// Integrasi koneksi database PDO / MySQLi
require_once '../config/koneksi.php';

// Jika menggunakan $pdo dari koneksi.php
$id_user = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (isset($_SESSION['id_user']) ? $_SESSION['id_user'] : 4);

// 1. Hitung Item di Keranjang ($_SESSION)
$item_keranjang = 0;
if (isset($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $qty) {
        $item_keranjang += $qty;
    }
}

// 2. Query Stat Cards
$stmt_stats = $pdo->prepare("
    SELECT 
        COUNT(CASE WHEN status_pesanan NOT IN ('Selesai', 'Dibatalkan') THEN 1 END) AS pesanan_aktif,
        COUNT(CASE WHEN status_pesanan = 'Selesai' THEN 1 END) AS total_selesai
    FROM orders 
    WHERE id_user = :id_user
");
$stmt_stats->execute([':id_user' => $id_user]);
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

$pesanan_aktif = $stats['pesanan_aktif'] ?? 0;
$total_selesai = $stats['total_selesai'] ?? 0;

// 3. Query Data Grafik 1: Tren Pengeluaran 6 Transaksi Terakhir (Selesai)
$stmt_chart_bar = $pdo->prepare("
    SELECT nota_transaksi, total_bayar, tanggal_transaksi 
    FROM orders 
    WHERE id_user = :id_user AND status_pesanan = 'Selesai'
    ORDER BY tanggal_transaksi DESC LIMIT 6
");
$stmt_chart_bar->execute([':id_user' => $id_user]);
$raw_bar = $stmt_chart_bar->fetchAll(PDO::FETCH_ASSOC);

$bar_labels = [];
$bar_data = [];
foreach (array_reverse($raw_bar) as $row) {
    $bar_labels[] = date('d/m/Y', strtotime($row['tanggal_transaksi']));
    $bar_data[] = (int)$row['total_bayar'];
}

// 4. Query Data Grafik 2: Distribusi Status Pesanan Pelanggan (Donut Chart)
$stmt_chart_donut = $pdo->prepare("
    SELECT status_pesanan, COUNT(*) AS jumlah 
    FROM orders 
    WHERE id_user = :id_user 
    GROUP BY status_pesanan
");
$stmt_chart_donut->execute([':id_user' => $id_user]);
$raw_donut = $stmt_chart_donut->fetchAll(PDO::FETCH_ASSOC);

$donut_labels = [];
$donut_data = [];
foreach ($raw_donut as $row) {
    $donut_labels[] = $row['status_pesanan'];
    $donut_data[] = (int)$row['jumlah'];
}

// 5. Query 5 Katalog Komponen Terbaru
$stmt_produk = $pdo->prepare("SELECT * FROM products ORDER BY id_produk DESC LIMIT 5");
$stmt_produk->execute();
$produk_terbaru = $stmt_produk->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Import Chart.js & Plugin Gradient -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="dashboard-main-wrapper">

    <div style="padding: 25px 30px; display: flex; flex-direction: column; gap: 25px;">
        
        <!-- HEADER DASHBOARD -->
        <div class="dash-card header-banner">
            <div>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 4px;">
                    <span style="width: 8px; height: 8px; background: #10b981; border-radius: 50%; box-shadow: 0 0 10px #10b981; display: inline-block;"></span>
                    <span style="color: #10b981; font-family: 'Orbitron', sans-serif; font-size: 0.7rem; font-weight: 700; letter-spacing: 1px;">SYSTEM ONLINE</span>
                </div>
                <h1 class="dash-title">
                    DASHBOARD 
                </h1>
                <p class="dash-sub">
                    Selamat datang kembali, <span class="accent-text"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? ($_SESSION['nama'] ?? 'Pelanggan')); ?></span>. Sesi terminal aktif.
                </p>
            </div>

            <!-- WIDGET JAM, HARI, DAN TANGGAL -->
            <div class="clock-widget">
                <div id="live-date" class="clock-date">
                    --
                </div>
                <div id="live-clock" class="clock-time">
                    00:00:00
                </div>
            </div>
        </div>

        <!-- CARDS STATISTIK (4 GRID) -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px;">
            
            <!-- Stat 1: Isi Keranjang -->
            <div class="stat-card">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span class="stat-label">KERANJANG BELANJA</span>
                        <span class="stat-value"><?= $item_keranjang; ?> <span class="stat-unit">Item</span></span>
                    </div>
                    <div class="stat-icon-box cyan-icon">
                        <span style="font-size: 1.3rem;">🛒</span>
                    </div>
                </div>
                <a href="keranjang.php" class="stat-link cyan-link">
                    Lihat Keranjang <span>→</span>
                </a>
            </div>

            <!-- Stat 2: Pesanan Aktif -->
            <div class="stat-card">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span class="stat-label">PESANAN DIPROSES</span>
                        <span class="stat-value"><?= $pesanan_aktif; ?> <span class="stat-unit">Build</span></span>
                    </div>
                    <div class="stat-icon-box purple-icon">
                        <span style="font-size: 1.3rem;">⚡</span>
                    </div>
                </div>
                <a href="riwayat_transaksi.php" class="stat-link purple-link">
                    Lacak Pengiriman <span>→</span>
                </a>
            </div>

            <!-- Stat 3: Transaksi Selesai -->
            <div class="stat-card">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span class="stat-label">TRANSAKSI SELESAI</span>
                        <span class="stat-value"><?= $total_selesai; ?> <span class="stat-unit">Order</span></span>
                    </div>
                    <div class="stat-icon-box green-icon">
                        <span style="font-size: 1.3rem;">✅</span>
                    </div>
                </div>
                <a href="riwayat_transaksi.php" class="stat-link green-link">
                    Riwayat Nota <span>→</span>
                </a>
            </div>

            <!-- Stat 4: Simulator Quick Access -->
            <div class="stat-card stat-yellow-card">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span style="color: #eab308; font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 6px; font-family: 'Orbitron', sans-serif;">SIMULASI RAKIT PC</span>
                        <span class="stat-value" style="font-size: 1.1rem;">AUTO CHECK</span>
                    </div>
                    <div class="stat-icon-box yellow-icon">
                        <span style="font-size: 1.3rem;">🖥️</span>
                    </div>
                </div>
                <a href="simulasi_pc.php" class="stat-link yellow-link">
                    Mulai Rakit PC <span>→</span>
                </a>
            </div>

        </div>

        <!-- SEKSI GRAFIK INTERAKTIF ANALITIK -->
        <div class="chart-grid-container">
            
            <!-- Grafik 1: Bar Chart Tren Belanja -->
            <div class="dash-card chart-box">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div>
                        <h3 class="section-heading">
                            📊 TREN PENGELUARAN TRANSAKSI
                        </h3>
                        <span class="section-subtext">Riwayat belanja berdasarkan transaksi yang telah selesai</span>
                    </div>
                    <span class="badge-realtime">REAL-TIME</span>
                </div>
                <div style="height: 230px; width: 100%;">
                    <canvas id="barSpendChart"></canvas>
                </div>
            </div>

            <!-- Grafik 2: Donut Chart Status Transaksi -->
            <div class="dash-card chart-box">
                <div style="margin-bottom: 10px;">
                    <h3 class="section-heading">
                        🍩 STATUS PESANAN
                    </h3>
                    <span class="section-subtext">Distribusi alur transaksi Anda</span>
                </div>
                <div style="height: 190px; width: 100%; position: relative; display: flex; justify-content: center; align-items: center;">
                    <canvas id="donutStatusChart"></canvas>
                </div>
                <div style="text-align: center; margin-top: 8px;">
                    <span class="section-subtext">Total Catatan: <strong class="text-main-color"><?= array_sum($donut_data); ?> Transaksi</strong></span>
                </div>
            </div>

        </div>

        <!-- SEKSI KATALOG PRODUK TERBARU -->
        <div class="dash-card" style="padding: 22px;">
            
            <div class="katalog-header">
                <div>
                    <h2 class="section-heading" style="font-size: 1rem;">
                        <span class="accent-text">✦</span> KATALOG HARDWARE TERBARU
                    </h2>
                    <span class="section-subtext">Komponen PC pilihan terbaik siap dipesan</span>
                </div>
                <a href="katalog.php" class="explore-link">
                    EXPLORE ALL →
                </a>
            </div>

            <!-- CONTAINER SCROLL HORIZONTAL -->
            <div class="katalog-scroll-container">
                <?php if (!empty($produk_terbaru)): ?>
                    <?php foreach ($produk_terbaru as $p): ?>
                        <div class="product-card">
                            <div>
                                <div class="img-wrapper">
                                    <img src="../assets/images/produk/<?= htmlspecialchars($p['gambar']); ?>" 
                                         alt="<?= htmlspecialchars($p['nama_produk']); ?>" 
                                         style="max-width: 90%; max-height: 90%; object-fit: contain;"
                                         onerror="this.onerror=null; this.src='../assets/images/default.png';">
                                </div>
                                <span class="product-category">
                                    <?= strtoupper(htmlspecialchars($p['kategori'])); ?>
                                </span>
                                <h4 class="product-title">
                                    <?= htmlspecialchars($p['nama_produk']); ?>
                                </h4>
                            </div>
                            <div class="product-footer">
                                <span class="product-price">
                                    Rp <?= number_format($p['harga_jual'], 0, ',', '.'); ?>
                                </span>
                                <a href="katalog.php?action=add&id=<?= $p['id_produk']; ?>" class="btn-add-part">+ Add</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="section-subtext">Belum ada hardware di dalam database.</p>
                <?php endif; ?>
            </div>

        </div>

    </div>

    <!-- FOOTER -->
    <?php include '../includes/footer.php'; ?>

</div>

<style>
    /* STYLING DASAR & VARIAN KARTU DASHBOARD */
    .dashboard-main-wrapper {
        flex-grow: 1; 
        display: flex; 
        flex-direction: column; 
        min-height: calc(100vh - 70px); 
        justify-content: space-between; 
        box-sizing: border-box; 
        background: var(--bg-body, #06080c); 
        overflow-y: auto;
        transition: background-color 0.3s ease;
    }

    .dash-card {
        background: rgba(11, 15, 25, 0.6);
        border-radius: 16px;
        border: 1px solid var(--border-color, rgba(0, 242, 254, 0.1));
        backdrop-filter: blur(10px);
        transition: all 0.3s ease;
    }

    body.light-mode .dash-card {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04) !important;
    }

    .header-banner {
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        flex-wrap: wrap; 
        gap: 15px; 
        padding: 20px 25px;
    }

    .dash-title {
        color: var(--text-main, #ffffff); 
        font-family: 'Orbitron', sans-serif; 
        font-size: 1.8rem; 
        font-weight: 900; 
        margin: 0; 
        letter-spacing: 1px; 
        text-shadow: 0 0 15px rgba(0, 242, 254, 0.3);
    }

    body.light-mode .dash-title {
        color: #0f172a !important;
        text-shadow: none !important;
    }

    .dash-sub {
        color: var(--text-muted, #64748b); 
        font-size: 0.85rem; 
        margin-top: 4px; 
        font-family: 'Inter', sans-serif; 
        margin-bottom: 0;
    }

    body.light-mode .dash-sub {
        color: #475569 !important;
    }

    .accent-text {
        color: var(--cyan-accent, #00f2fe);
        font-weight: 600;
    }

    body.light-mode .accent-text {
        color: #0284c7 !important;
    }

    /* WIDGET JAM */
    .clock-widget {
        background: rgba(15, 23, 42, 0.8); 
        padding: 10px 18px; 
        border-radius: 12px; 
        border: 1px solid rgba(0, 242, 254, 0.25); 
        text-align: right; 
        box-shadow: 0 0 15px rgba(0, 242, 254, 0.05);
    }

    body.light-mode .clock-widget {
        background: #f1f5f9 !important;
        border-color: #cbd5e1 !important;
        box-shadow: none !important;
    }

    .clock-date {
        color: #38bdf8; 
        font-size: 0.7rem; 
        font-family: 'Orbitron', sans-serif; 
        font-weight: 700; 
        letter-spacing: 1px; 
        text-transform: uppercase;
    }

    body.light-mode .clock-date {
        color: #0284c7 !important;
    }

    .clock-time {
        color: #00f2fe; 
        font-size: 1.3rem; 
        font-weight: 900; 
        font-family: 'Orbitron', sans-serif; 
        text-shadow: 0 0 10px rgba(0, 242, 254, 0.4); 
        margin-top: 2px;
    }

    body.light-mode .clock-time {
        color: #0369a1 !important;
        text-shadow: none !important;
    }

    /* STAT CARDS */
    .stat-card {
        background: linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(11, 15, 25, 0.6) 100%); 
        padding: 20px; 
        border-radius: 14px; 
        border: 1px solid var(--border-color, rgba(0, 242, 254, 0.15)); 
        transition: all 0.3s ease;
    }

    body.light-mode .stat-card {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03) !important;
    }

    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 25px rgba(0, 242, 254, 0.1);
    }

    .stat-label {
        color: var(--text-muted, #64748b); 
        font-size: 0.65rem; 
        font-weight: 800; 
        letter-spacing: 1px; 
        display: block; 
        margin-bottom: 6px; 
        font-family: 'Orbitron', sans-serif;
    }

    body.light-mode .stat-label {
        color: #475569 !important;
    }

    .stat-value {
        color: var(--text-main, #ffffff); 
        font-size: 1.8rem; 
        font-weight: 900; 
        font-family: 'Orbitron', sans-serif;
    }

    body.light-mode .stat-value {
        color: #0f172a !important;
    }

    .stat-unit {
        font-size: 0.8rem; 
        color: var(--text-muted, #64748b); 
        font-family: 'Inter', sans-serif;
    }

    body.light-mode .stat-unit {
        color: #64748b !important;
    }

    .stat-icon-box {
        width: 48px; 
        height: 48px; 
        border-radius: 12px; 
        display: flex; 
        align-items: center; 
        justify-content: center;
    }

    .cyan-icon { background: rgba(0, 242, 254, 0.05); border: 1px solid rgba(0, 242, 254, 0.2); }
    .purple-icon { background: rgba(157, 78, 221, 0.05); border: 1px solid rgba(157, 78, 221, 0.2); }
    .green-icon { background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.2); }
    .yellow-icon { background: rgba(234, 179, 8, 0.05); border: 1px solid rgba(234, 179, 8, 0.2); }

    body.light-mode .cyan-icon { background: #e0f2fe !important; border-color: #7dd3fc !important; }
    body.light-mode .purple-icon { background: #f3e8ff !important; border-color: #d8b4fe !important; }
    body.light-mode .green-icon { background: #dcfce7 !important; border-color: #86efac !important; }
    body.light-mode .yellow-icon { background: #fef9c3 !important; border-color: #fde047 !important; }

    .stat-link {
        text-decoration: none; 
        font-size: 0.75rem; 
        font-weight: 700; 
        display: inline-flex; 
        align-items: center; 
        margin-top: 14px; 
        gap: 6px; 
        font-family: 'Inter', sans-serif;
    }

    .cyan-link { color: #00f2fe; }
    .purple-link { color: #9d4edd; }
    .green-link { color: #10b981; }
    .yellow-link { color: #eab308; }

    body.light-mode .cyan-link { color: #0284c7 !important; }
    body.light-mode .purple-link { color: #7e22ce !important; }
    body.light-mode .green-link { color: #15803d !important; }
    body.light-mode .yellow-link { color: #a16207 !important; }

    /* GRAFIK & KATALOG */
    .chart-grid-container {
        display: grid; 
        grid-template-columns: 2fr 1fr; 
        gap: 20px; 
        align-items: stretch;
    }

    @media (max-width: 900px) {
        .chart-grid-container { grid-template-columns: 1fr; }
    }

    .chart-box {
        padding: 22px; 
        display: flex; 
        flex-direction: column; 
        justify-content: space-between;
    }

    .section-heading {
        color: var(--text-main, #f1f5f9); 
        font-size: 0.95rem; 
        font-family: 'Orbitron', sans-serif; 
        font-weight: 700; 
        margin: 0;
    }

    body.light-mode .section-heading {
        color: #0f172a !important;
    }

    .section-subtext {
        color: var(--text-muted, #64748b); 
        font-size: 0.72rem; 
        font-family: 'Inter', sans-serif;
    }

    body.light-mode .section-subtext {
        color: #475569 !important;
    }

    .text-main-color {
        color: var(--text-main, #f1f5f9);
    }

    body.light-mode .text-main-color {
        color: #0f172a !important;
    }

    .badge-realtime {
        background: rgba(0, 242, 254, 0.1); 
        color: #00f2fe; 
        font-size: 0.65rem; 
        font-family: 'Orbitron', sans-serif; 
        padding: 4px 10px; 
        border-radius: 20px; 
        border: 1px solid rgba(0,242,254,0.2);
    }

    body.light-mode .badge-realtime {
        background: #e0f2fe !important;
        color: #0284c7 !important;
        border-color: #38bdf8 !important;
    }

    .katalog-header {
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        border-bottom: 1px solid var(--border-color, rgba(255, 255, 255, 0.05)); 
        padding-bottom: 15px;
    }

    .explore-link {
        color: #38bdf8; 
        text-decoration: none; 
        font-size: 0.8rem; 
        font-weight: 700; 
        font-family: 'Orbitron', sans-serif;
    }

    body.light-mode .explore-link {
        color: #0284c7 !important;
    }

    .katalog-scroll-container {
        display: flex; 
        gap: 18px; 
        overflow-x: auto; 
        padding: 18px 0 5px 0;
    }

    .katalog-scroll-container::-webkit-scrollbar { height: 5px; }
    .katalog-scroll-container::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.02); }
    .katalog-scroll-container::-webkit-scrollbar-thumb { background: rgba(56, 189, 248, 0.2); border-radius: 10px; }
    .katalog-scroll-container::-webkit-scrollbar-thumb:hover { background: rgba(0, 242, 254, 0.6); }

    .product-card {
        flex: 0 0 220px; 
        background: #0b0f19; 
        border: 1px solid rgba(255, 255, 255, 0.04); 
        border-radius: 14px; 
        padding: 16px; 
        display: flex; 
        flex-direction: column; 
        justify-content: space-between; 
        transition: all 0.3s ease;
    }

    body.light-mode .product-card {
        background: #f8fafc !important;
        border: 1px solid #e2e8f0 !important;
    }

    .product-card:hover {
        border-color: rgba(56, 189, 248, 0.3) !important;
        transform: translateY(-4px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.2);
    }

    .img-wrapper {
        background: rgba(6, 8, 12, 0.9); 
        border-radius: 10px; 
        height: 120px; 
        display: flex; 
        align-items: center; 
        justify-content: center; 
        margin-bottom: 12px; 
        overflow: hidden; 
        border: 1px solid rgba(255,255,255,0.03);
    }

    body.light-mode .img-wrapper {
        background: #ffffff !important;
        border-color: #cbd5e1 !important;
    }

    .product-category {
        color: #9d4edd; 
        font-size: 0.62rem; 
        font-weight: 800; 
        display: block; 
        margin-bottom: 4px; 
        font-family: 'Orbitron', sans-serif; 
        letter-spacing: 0.5px;
    }

    body.light-mode .product-category {
        color: #7e22ce !important;
    }

    .product-title {
        color: var(--text-main, #f1f5f9); 
        margin: 0 0 10px 0; 
        font-size: 0.82rem; 
        font-weight: 600; 
        line-height: 1.4; 
        font-family: 'Inter', sans-serif; 
        height: 36px; 
        overflow: hidden; 
        display: -webkit-box; 
        -webkit-line-clamp: 2; 
        -webkit-box-orient: vertical;
    }

    body.light-mode .product-title {
        color: #0f172a !important;
    }

    .product-footer {
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        border-top: 1px solid var(--border-color, rgba(255,255,255,0.05)); 
        padding-top: 10px; 
        margin-top: 5px;
    }

    .product-price {
        color: #38bdf8; 
        font-weight: 800; 
        font-size: 0.85rem; 
        font-family: 'Orbitron', sans-serif;
    }

    body.light-mode .product-price {
        color: #0284c7 !important;
    }

    .btn-add-part {
        background: rgba(56, 189, 248, 0.08); 
        border: 1px solid rgba(56, 189, 248, 0.3); 
        color: #38bdf8; 
        padding: 5px 12px; 
        border-radius: 6px; 
        text-decoration: none;
        font-size: 0.72rem; 
        font-weight: 700; 
        font-family: 'Orbitron', sans-serif;
        transition: all 0.2s ease;
    }

    body.light-mode .btn-add-part {
        background: #0284c7 !important;
        color: #ffffff !important;
        border: none !important;
    }

    .btn-add-part:hover {
        background: #38bdf8;
        color: #0b0f19;
        box-shadow: 0 0 10px rgba(56, 189, 248, 0.5);
    }

    body.light-mode .btn-add-part:hover {
        background: #0369a1 !important;
        color: #ffffff !important;
    }
</style>

<!-- SCRIPT REALTIME CLOCK & CHART.JS ADAPTIF TEMA -->
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // --- LIVE CLOCK & DATE SCRIPT ---
        function updateClock() {
            const now = new Date();
            
            // Format Hari dan Tanggal
            const optionsDate = { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' };
            const formattedDate = now.toLocaleDateString('id-ID', optionsDate);
            
            // Format Jam (HH:MM:SS)
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            const formattedTime = `${hours}:${minutes}:${seconds} WIB`;

            const elDate = document.getElementById('live-date');
            const elClock = document.getElementById('live-clock');
            if (elDate) elDate.textContent = formattedDate;
            if (elClock) elClock.textContent = formattedTime;
        }

        updateClock();
        setInterval(updateClock, 1000);

        // Menentukan Warna Grafik Berdasarkan Tema
        const isLight = document.body.classList.contains('light-mode');
        const gridColor = isLight ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255, 255, 255, 0.04)';
        const textColor = isLight ? '#334155' : '#64748b';
        const legendColor = isLight ? '#0f172a' : '#94a3b8';

        // --- 1. BAR CHART: TREN PENGELUARAN ---
        const ctxBar = document.getElementById('barSpendChart').getContext('2d');
        
        const barGradient = ctxBar.createLinearGradient(0, 0, 0, 200);
        if (isLight) {
            barGradient.addColorStop(0, 'rgba(2, 132, 199, 0.85)');
            barGradient.addColorStop(1, 'rgba(2, 132, 199, 0.1)');
        } else {
            barGradient.addColorStop(0, 'rgba(0, 242, 254, 0.8)');
            barGradient.addColorStop(1, 'rgba(0, 242, 254, 0.05)');
        }

        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: <?= json_encode($bar_labels); ?>,
                datasets: [{
                    label: 'Pengeluaran (Rp)',
                    data: <?= json_encode($bar_data); ?>,
                    backgroundColor: barGradient,
                    borderColor: isLight ? '#0284c7' : '#00f2fe',
                    borderWidth: 1.5,
                    borderRadius: 6,
                    hoverBackgroundColor: isLight ? '#0369a1' : '#38bdf8'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' Total: Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        grid: { color: gridColor },
                        ticks: { 
                            color: textColor, 
                            font: { family: 'Orbitron', size: 8 },
                            callback: function(value) {
                                return 'Rp ' + (value / 1000).toLocaleString('id-ID') + 'k';
                            }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: textColor, font: { family: 'Inter', size: 9 } }
                    }
                }
            }
        });

        // --- 2. DONUT CHART: DISTRIBUSI STATUS PESANAN ---
        const ctxDonut = document.getElementById('donutStatusChart').getContext('2d');
        new Chart(ctxDonut, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($donut_labels); ?>,
                datasets: [{
                    data: <?= json_encode($donut_data); ?>,
                    backgroundColor: [
                        '#10b981', // Selesai / Success
                        '#eab308', // Verifikasi / Warning
                        '#0284c7', // Diproses / Info
                        '#9d4edd', // Merakit
                        '#ef4444'  // Dibatalkan
                    ],
                    borderWidth: 2,
                    borderColor: isLight ? '#ffffff' : '#0b0f19'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            color: legendColor,
                            font: { family: 'Inter', size: 9 },
                            boxWidth: 10,
                            padding: 8
                        }
                    }
                }
            }
        });
    });
</script>