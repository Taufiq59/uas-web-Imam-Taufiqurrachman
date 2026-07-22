<?php
// admin/dashboard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi halaman: Pastikan user login dan merupakan Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}

// Integrasi koneksi database PDO / MySQLi
require_once '../config/koneksi.php';

// 1. Query Stat Cards Admin
// Total Produk
$stmt_prod = $pdo->query("SELECT COUNT(*) FROM products");
$total_produk = $stmt_prod->fetchColumn() ?: 0;

// Pesanan Perlu Diproses (Pending / Diproses)
$stmt_orders_pending = $pdo->query("SELECT COUNT(*) FROM orders WHERE status_pesanan NOT IN ('Selesai', 'Dibatalkan')");
$pesanan_pending = $stmt_orders_pending->fetchColumn() ?: 0;

// Total Pelanggan
$stmt_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Pelanggan'");
$total_pelanggan = $stmt_users->fetchColumn() ?: 0;

// Total Pendapatan (Pesanan Selesai)
$stmt_income = $pdo->query("SELECT SUM(total_bayar) FROM orders WHERE status_pesanan = 'Selesai'");
$total_pendapatan = $stmt_income->fetchColumn() ?: 0;

// 2. Query Data Grafik 1: Pendapatan 6 Transaksi Terakhir (Selesai)
$stmt_chart_bar = $pdo->query("
    SELECT nota_transaksi, total_bayar, tanggal_transaksi 
    FROM orders 
    WHERE status_pesanan = 'Selesai'
    ORDER BY tanggal_transaksi DESC LIMIT 6
");
$raw_bar = $stmt_chart_bar->fetchAll(PDO::FETCH_ASSOC);

$bar_labels = [];
$bar_data = [];
foreach (array_reverse($raw_bar) as $row) {
    $bar_labels[] = date('d/m/Y', strtotime($row['tanggal_transaksi']));
    $bar_data[] = (int)$row['total_bayar'];
}

// 3. Query Data Grafik 2: Distribusi Status Seluruh Pesanan (Donut Chart)
$stmt_chart_donut = $pdo->query("
    SELECT status_pesanan, COUNT(*) AS jumlah 
    FROM orders 
    GROUP BY status_pesanan
");
$raw_donut = $stmt_chart_donut->fetchAll(PDO::FETCH_ASSOC);

$donut_labels = [];
$donut_data = [];
foreach ($raw_donut as $row) {
    $donut_labels[] = $row['status_pesanan'];
    $donut_data[] = (int)$row['jumlah'];
}

// 4. Query 5 Pesanan Terbaru untuk Ringkasan Admin
$stmt_latest_orders = $pdo->prepare("
    SELECT o.*, u.nama_lengkap 
    FROM orders o 
    LEFT JOIN users u ON o.id_user = u.id_user 
    ORDER BY o.id_order DESC LIMIT 5
");
$stmt_latest_orders->execute();
$pesanan_terbaru = $stmt_latest_orders->fetchAll(PDO::FETCH_ASSOC);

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
                    ADMIN CONTROL CENTER
                </h1>
                <p class="dash-sub">
                    Selamat datang kembali, <span class="accent-text"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? ($_SESSION['nama'] ?? 'Administrator')); ?></span>. Sesi terminal aktif.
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
            
            <!-- Stat 1: Total Pendapatan -->
            <div class="stat-card">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span class="stat-label">TOTAL PENDAPATAN</span>
                        <span class="stat-value" style="font-size: 1.3rem;">Rp <?= number_format($total_pendapatan, 0, ',', '.'); ?></span>
                    </div>
                    <div class="stat-icon-box green-icon">
                        <span style="font-size: 1.3rem;">💰</span>
                    </div>
                </div>
                <a href="laporan.php" class="stat-link green-link">
                    Laporan Keuangan <span>→</span>
                </a>
            </div>

            <!-- Stat 2: Pesanan Diproses -->
            <div class="stat-card">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span class="stat-label">PESANAN DIPROSES</span>
                        <span class="stat-value"><?= $pesanan_pending; ?> <span class="stat-unit">Order</span></span>
                    </div>
                    <div class="stat-icon-box purple-icon">
                        <span style="font-size: 1.3rem;">⚡</span>
                    </div>
                </div>
                <a href="kelola_pesanan.php" class="stat-link purple-link">
                    Kelola Transaksi <span>→</span>
                </a>
            </div>

            <!-- Stat 3: Total Produk -->
            <div class="stat-card">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span class="stat-label">TOTAL HARDWARE</span>
                        <span class="stat-value"><?= $total_produk; ?> <span class="stat-unit">Item</span></span>
                    </div>
                    <div class="stat-icon-box cyan-icon">
                        <span style="font-size: 1.3rem;">🖥️</span>
                    </div>
                </div>
                <a href="kelola_produk.php" class="stat-link cyan-link">
                    Kelola Stok <span>→</span>
                </a>
            </div>

            <!-- Stat 4: Total Pelanggan -->
            <div class="stat-card stat-yellow-card">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span class="stat-label">TOTAL PELANGGAN</span>
                        <span class="stat-value"><?= $total_pelanggan; ?> <span class="stat-unit">User</span></span>
                    </div>
                    <div class="stat-icon-box yellow-icon">
                        <span style="font-size: 1.3rem;">👥</span>
                    </div>
                </div>
                <a href="kelola_user.php" class="stat-link yellow-link">
                    Data User <span>→</span>
                </a>
            </div>

        </div>

        <!-- SEKSI GRAFIK INTERAKTIF ANALITIK -->
        <div class="chart-grid-container">
            
            <!-- Grafik 1: Bar Chart Tren Pendapatan -->
            <div class="dash-card chart-box">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div>
                        <h3 class="section-heading">
                            📊 TREN PENDAPATAN TRANSAKSI
                        </h3>
                        <span class="section-subtext">Riwayat pemasukan dari transaksi yang telah selesai</span>
                    </div>
                    <span class="badge-realtime">REAL-TIME</span>
                </div>
                <div style="height: 230px; width: 100%;">
                    <canvas id="barSpendChart"></canvas>
                </div>
            </div>

            <!-- Grafik 2: Donut Chart Status Pesanan -->
            <div class="dash-card chart-box">
                <div style="margin-bottom: 10px;">
                    <h3 class="section-heading">
                        🍩 STATUS PESANAN GLOBAL
                    </h3>
                    <span class="section-subtext">Distribusi seluruh transaksi di sistem</span>
                </div>
                <div style="height: 190px; width: 100%; position: relative; display: flex; justify-content: center; align-items: center;">
                    <canvas id="donutStatusChart"></canvas>
                </div>
                <div style="text-align: center; margin-top: 8px;">
                    <span class="section-subtext">Total Catatan: <strong class="text-main-color"><?= array_sum($donut_data); ?> Transaksi</strong></span>
                </div>
            </div>

        </div>

        <!-- SEKSI PESANAN TERBARU (TABEL RINGKASAN ADMIN) -->
        <div class="dash-card" style="padding: 22px;">
            
            <div class="katalog-header">
                <div>
                    <h2 class="section-heading" style="font-size: 1rem;">
                        <span class="accent-text">✦</span> PESANAN TERBARU
                    </h2>
                    <span class="section-subtext">Transaksi masuk yang perlu ditinjau</span>
                </div>
                <a href="kelola_pesanan.php" class="explore-link">
                    LIHAT SEMUA →
                </a>
            </div>

            <div style="overflow-x: auto; margin-top: 15px;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-family: 'Inter', sans-serif; font-size: 0.82rem; color: var(--text-main, #f1f5f9);">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.1); font-family: 'Orbitron', sans-serif; font-size: 0.75rem; color: #38bdf8;">
                            <th style="padding: 10px;">NOTA</th>
                            <th style="padding: 10px;">PELANGGAN</th>
                            <th style="padding: 10px;">TANGGAL</th>
                            <th style="padding: 10px;">TOTAL</th>
                            <th style="padding: 10px;">STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($pesanan_terbaru)): ?>
                            <?php foreach ($pesanan_terbaru as $order): ?>
                                <?php 
                                    // Penyesuaian Warna Badge Sesuai Status & Simbol Kecil
                                    $status = $order['status_pesanan'];
                                    switch ($status) {
                                        case 'Selesai':
                                            $badge_class = 'status-selesai';
                                            $icon = '✓';
                                            break;
                                        case 'Verifikasi Pembayaran':
                                        case 'Verifikasi':
                                        case 'Menunggu Verifikasi':
                                            $badge_class = 'status-verifikasi';
                                            $icon = '💳';
                                            break;
                                        case 'Menunggu Teknisi':
                                        case 'Menunggu Konfirmasi Teknisi':
                                            $badge_class = 'status-teknisi';
                                            $icon = '👨‍🔧';
                                            break;
                                        case 'Diproses':
                                            $badge_class = 'status-diproses';
                                            $icon = '⚙️';
                                            break;
                                        case 'Merakit':
                                        case 'Sedang Dirakit':
                                            $badge_class = 'status-merakit';
                                            $icon = '🔧';
                                            break;
                                        case 'Dibatalkan':
                                            $badge_class = 'status-dibatalkan';
                                            $icon = '✕';
                                            break;
                                        default:
                                            $badge_class = 'status-diproses';
                                            $icon = 'ℹ️';
                                            break;
                                    }
                                ?>
                                <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.04);">
                                    <td style="padding: 12px 10px; font-weight: 700; font-family: 'Orbitron', sans-serif;"><?= htmlspecialchars($order['nota_transaksi'] ?? '#'.$order['id_order']); ?></td>
                                    <td style="padding: 12px 10px;"><?= htmlspecialchars($order['nama_lengkap'] ?? 'Pelanggan'); ?></td>
                                    <td style="padding: 12px 10px;"><?= date('d/m/Y H:i', strtotime($order['tanggal_transaksi'])); ?></td>
                                    <td style="padding: 12px 10px; font-weight: 700; color: #00f2fe;">Rp <?= number_format($order['total_bayar'], 0, ',', '.'); ?></td>
                                    <td style="padding: 12px 10px;">
                                        <span class="status-badge <?= $badge_class; ?>">
                                            <span style="font-size: 0.75rem; vertical-align: middle;"><?= $icon; ?></span> <?= htmlspecialchars($status); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="padding: 15px; text-align: center; color: var(--text-muted, #64748b);">Belum ada transaksi masuk.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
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

    /* GRAFIK & TABEL */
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

    /* BADGE STATUS CUSTOM */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px; 
        border-radius: 6px; 
        font-size: 0.7rem; 
        font-weight: 700; 
        font-family: 'Orbitron', sans-serif;
    }

    /* Selesai (#10b981 - Hijau) */
    .status-selesai {
        background: rgba(16, 185, 129, 0.12);
        color: #10b981;
        border: 1px solid rgba(16, 185, 129, 0.3);
    }

    /* Verifikasi Pembayaran (#eab308 - Kuning) */
    .status-verifikasi {
        background: rgba(234, 179, 8, 0.12);
        color: #eab308;
        border: 1px solid rgba(234, 179, 8, 0.3);
    }

    /* Menunggu Teknisi (#00f2fe - Cyan / Biru Neon) */
    .status-teknisi {
        background: rgba(0, 242, 254, 0.12);
        color: #00f2fe;
        border: 1px solid rgba(0, 242, 254, 0.35);
        box-shadow: 0 0 8px rgba(0, 242, 254, 0.15);
    }

    /* Diproses (#0284c7 - Biru) */
    .status-diproses {
        background: rgba(2, 132, 199, 0.12);
        color: #38bdf8;
        border: 1px solid rgba(56, 189, 248, 0.3);
    }

    /* Merakit (#9d4edd - Ungu) */
    .status-merakit {
        background: rgba(157, 78, 221, 0.12);
        color: #9d4edd;
        border: 1px solid rgba(157, 78, 221, 0.3);
    }

    /* Dibatalkan (#ef4444 - Merah) */
    .status-dibatalkan {
        background: rgba(239, 68, 68, 0.12);
        color: #ef4444;
        border: 1px solid rgba(239, 68, 68, 0.3);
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

        // --- 1. BAR CHART: TREN PENDAPATAN ---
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
                    label: 'Pendapatan (Rp)',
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
                        '#10b981', // Selesai
                        '#eab308', // Verifikasi Pembayaran
                        '#00f2fe', // Menunggu Teknisi
                        '#0284c7', // Diproses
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