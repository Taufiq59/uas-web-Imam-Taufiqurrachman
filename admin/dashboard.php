<?php
// admin/dashboard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi halaman: Pastikan user login dan merupakan Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

// Menghubungkan ke database menggunakan PDO sesuai file konfigurasi Anda
include '../config/koneksi.php'; 

try {
    // ==========================================
    // 1. QUERY REAL-TIME UNTUK WIDGET STATISTIK
    // ==========================================

    // Stat 1: Total Pendapatan dari order yang berhasil (Selain Verifikasi Pembayaran)
    $stmt_pendapatan = $pdo->query("SELECT SUM(total_bayar) AS total FROM orders WHERE status_pesanan != 'Verifikasi Pembayaran'");
    $data_pendapatan = $stmt_pendapatan->fetch();
    $total_pendapatan = $data_pendapatan['total'] ?? 0;

    // Stat 2: Antrean Validasi Pesanan Online (Status: Verifikasi Pembayaran & Tipe: Online)
    $stmt_pending = $pdo->query("SELECT COUNT(*) AS total FROM orders WHERE status_pesanan = 'Verifikasi Pembayaran' AND tipe_penjualan = 'Online'");
    $data_pending = $stmt_pending->fetch();
    $total_pending = $data_pending['total'] ?? 0;

    // Stat 3: Total Stok Hardware (Jumlah total unit dari seluruh produk)
    $stmt_stok = $pdo->query("SELECT SUM(stok) AS total FROM products");
    $data_stok = $stmt_stok->fetch();
    $total_stok = $data_stok['total'] ?? 0;

    // Stat 4: Total User/Pelanggan Terdaftar
    $stmt_user = $pdo->query("SELECT COUNT(*) AS total FROM users WHERE role = 'Pelanggan'");
    $data_user = $stmt_user->fetch();
    $total_user = $data_user['total'] ?? 0;

    // ==========================================
    // 2. QUERY CHART.JS: PENDAPATAN BULANAN
    // ==========================================
    $tahun_ini = date('Y');
    $stmt_chart = $pdo->prepare("
        SELECT MONTH(tanggal_transaksi) as bulan, SUM(total_bayar) as omset 
        FROM orders 
        WHERE YEAR(tanggal_transaksi) = :tahun AND status_pesanan != 'Verifikasi Pembayaran'
        GROUP BY MONTH(tanggal_transaksi)
        ORDER BY MONTH(tanggal_transaksi) ASC
    ");
    $stmt_chart->execute(['tahun' => $tahun_ini]);
    
    // Inisialisasi array 12 bulan dengan nilai 0
    $omset_bulanan = array_fill(1, 12, 0);
    while ($row = $stmt_chart->fetch()) {
        $omset_bulanan[(int)$row['bulan']] = (int)$row['omset'];
    }
    $json_omset = json_encode(array_values($omset_bulanan));

    // ==========================================
    // 3. QUERY LOG TRANSAKSI TERBARU (LIMIT 5)
    // ==========================================
    $stmt_log = $pdo->query("
        SELECT o.*, u.nama_lengkap 
        FROM orders o 
        LEFT JOIN users u ON o.id_user = u.id_user 
        ORDER BY o.tanggal_transaksi DESC 
        LIMIT 5
    ");
    $logs = $stmt_log->fetchAll();

} catch (PDOException $e) {
    // Penanganan error database secara aman
    die("Gagal memuat data mainframe dashboard: " . $e->getMessage());
}

// Memanggil file layout header dan sidebar khusus admin
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Load Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- WRAPPER UTAMA -->
<div style="flex-grow: 1; display: flex; flex-direction: column; min-height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; overflow-y: auto;">

    <!-- AREA ISI KONTEN -->
    <div style="padding: 20px 30px; display: flex; flex-direction: column; gap: 20px;">
        
        <!-- HEADER DASHBOARD ADMIN -->
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1 style="color: #ffffff; font-family: 'Orbitron', sans-serif; font-size: 1.6rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 12px rgba(0, 242, 254, 0.25);">
                    COMMAND CENTER CENTRAL
                </h1>
                <p style="color: #64748b; font-size: 0.8rem; margin-top: 4px; font-family: 'Inter', sans-serif; margin-bottom: 0;">
                    Hak akses level tinggi aktif. Selamat bekerja, <span style="color: #00f2fe; font-weight: 600;"><?= htmlspecialchars($_SESSION['nama'] ?? 'Administrator'); ?></span>.
                </p>
            </div>
            <!-- Penunjuk Waktu Sektor -->
            <div style="background: rgba(15, 23, 42, 0.5); padding: 8px 16px; border-radius: 10px; border: 1px solid rgba(56, 189, 248, 0.1); text-align: right;">
                <span style="color: #475569; font-size: 0.6rem; display: block; font-family: 'Orbitron', sans-serif; font-weight: 700;">SYSTEM OPERATIONAL</span>
                <span style="color: #38bdf8; font-size: 0.85rem; font-weight: 800; font-family: 'Orbitron', sans-serif;"><?= date('H:i'); ?> UTC+7</span>
            </div>
        </div>

        <!-- KARTU RINGKASAN DATA (STATS CARDS) -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px;">
            
            <!-- Stat 1: Pendapatan Total Real-Time -->
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(11, 15, 25, 0.5) 100%); padding: 18px 22px; border-radius: 14px; border: 1px solid rgba(0, 242, 254, 0.08); position: relative; transition: all 0.3s ease;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span style="color: #475569; font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 4px; font-family: 'Orbitron', sans-serif;">TOTAL PENDAPATAN</span>
                        <span style="color: #00f2fe; font-size: 1.4rem; font-weight: 800; font-family: 'Orbitron', sans-serif;">Rp <?= number_format($total_pendapatan, 0, ',', '.'); ?></span>
                    </div>
                    <div style="width: 40px; height: 40px; background: rgba(0, 242, 254, 0.04); border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(0, 242, 254, 0.15);">
                        <span style="font-size: 1.1rem;">💰</span>
                    </div>
                </div>
                <div style="color: #64748b; font-size: 0.65rem; margin-top: 12px; font-family: 'Inter', sans-serif;">
                    Kombinasi Transaksi Online & Kasir
                </div>
            </div>

            <!-- Stat 2: Antrean Validasi Pesanan Online -->
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(11, 15, 25, 0.5) 100%); padding: 18px 22px; border-radius: 14px; border: 1px solid rgba(157, 78, 221, 0.08); position: relative; transition: all 0.3s ease;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span style="color: #475569; font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 4px; font-family: 'Orbitron', sans-serif;">VALIDASI PESANAN</span>
                        <span style="color: #ffffff; font-size: 1.6rem; font-weight: 800; font-family: 'Orbitron', sans-serif;"><?= $total_pending; ?> <span style="font-size: 0.8rem; color: #ef4444; font-family: 'Inter', sans-serif; font-weight: 700;">Pending</span></span>
                    </div>
                    <div style="width: 40px; height: 40px; background: rgba(157, 78, 221, 0.04); border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(157, 78, 221, 0.15);">
                        <span style="font-size: 1.1rem;">⏳</span>
                    </div>
                </div>
                <a href="manajemen_pesanan.php" style="color: #9d4edd;" class="card-action-link pink-action">
                    Periksa Bukti Bayar Online <span>→</span>
                </a>
            </div>

            <!-- Stat 3: Total Stok Hardware -->
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(11, 15, 25, 0.5) 100%); padding: 18px 22px; border-radius: 14px; border: 1px solid rgba(16, 185, 129, 0.08); position: relative; transition: all 0.3s ease;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span style="color: #475569; font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 4px; font-family: 'Orbitron', sans-serif;">TOTAL STOK HARDWARE</span>
                        <span style="color: #ffffff; font-size: 1.6rem; font-weight: 800; font-family: 'Orbitron', sans-serif;"><?= $total_stok; ?> <span style="font-size: 0.8rem; color: #10b981; font-family: 'Inter', sans-serif; font-weight: 500;">Unit</span></span>
                    </div>
                    <div style="width: 40px; height: 40px; background: rgba(16, 185, 129, 0.04); border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(16, 185, 129, 0.15);">
                        <span style="font-size: 1.1rem;">📦</span>
                    </div>
                </div>
                <a href="manajemen_produk.php" style="color: #10b981;" class="card-action-link green-action">
                    Kelola Database CRUD Komponen <span>→</span>
                </a>
            </div>

            <!-- Stat 4: User Clients -->
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(56, 189, 248, 0.05) 0%, rgba(11, 15, 25, 0.5) 100%); padding: 18px 22px; border-radius: 14px; border: 1px solid rgba(56, 189, 248, 0.15); position: relative; transition: all 0.3s ease;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span style="color: #475569; font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 4px; font-family: 'Orbitron', sans-serif;">USER CLIENTS</span>
                        <span style="color: #ffffff; font-size: 1.6rem; font-weight: 800; font-family: 'Orbitron', sans-serif;"><?= $total_user; ?> <span style="font-size: 0.8rem; color: #38bdf8; font-family: 'Inter', sans-serif; font-weight: 500;">Akun</span></span>
                    </div>
                    <div style="width: 40px; height: 40px; background: rgba(56, 189, 248, 0.04); border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(56, 189, 248, 0.3);">
                        <span style="font-size: 1.1rem;">👥</span>
                    </div>
                </div>
                <div style="color: #64748b; font-size: 0.65rem; margin-top: 12px; font-family: 'Inter', sans-serif;">
                    Jumlah pelanggan terintegrasi sistem
                </div>
            </div>
        </div>

        <!-- MIDDLE SECTION: WIDGET GRAFIK OMSET & QUICK ACTIONS -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; min-height: 280px;">
            
            <!-- GRAFIK LAPORAN OMSET BULANAN -->
            <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.04); padding: 20px; display: flex; flex-direction: column; backdrop-filter: blur(10px);">
                <h2 style="color: #f1f5f9; font-size: 1.05rem; font-weight: 800; margin: 0 0 15px 0; font-family: 'Inter', sans-serif;">
                    <span style="color: #38bdf8; text-shadow: 0 0 10px #38bdf8;">📊</span> Grafik Omset Penjualan Bulanan (<?= $tahun_ini; ?>)
                </h2>
                <div style="flex-grow: 1; position: relative; height: 200px;">
                    <canvas id="omsetChart"></canvas>
                </div>
            </div>

            <!-- QUICK ACTIONS BAR -->
            <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.04); padding: 20px; display: flex; flex-direction: column; justify-content: space-between; backdrop-filter: blur(10px);">
                <div>
                    <h2 style="color: #f1f5f9; font-size: 1.05rem; font-weight: 800; margin: 0 0 8px 0; font-family: 'Inter', sans-serif;">
                        <span style="color: #00f2fe;">⚙️</span> Quick Actions
                    </h2>
                    <p style="color: #64748b; font-size: 0.75rem; margin: 0 0 15px 0; font-family: 'Inter', sans-serif;">Akses cepat fitur operasional utama.</p>
                </div>
                
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a href="kasir_offline.php" style="background: #38bdf8; color: #06080c; text-decoration: none; font-size: 0.75rem; font-weight: 800; padding: 12px; border-radius: 8px; text-align: center; font-family: 'Orbitron', sans-serif; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <span>🖥️</span> BUKA TERMINAL KASIR
                    </a>
                    <a href="pembelian_supplier.php" style="background: rgba(157, 78, 221, 0.1); color: #9d4edd; border: 1px solid rgba(157, 78, 221, 0.3); text-decoration: none; font-size: 0.75rem; font-weight: 800; padding: 12px; border-radius: 8px; text-align: center; font-family: 'Orbitron', sans-serif; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <span>📦</span> RESTOCK SUPPLIER
                    </a>
                </div>
            </div>
        </div>

        <!-- AREA UTAMA: LOG TRANSAKSI TERBARU -->
        <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.04); padding: 20px; display: flex; flex-direction: column; backdrop-filter: blur(10px);">
            
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255, 255, 255, 0.05); padding-bottom: 12px;">
                <h2 style="color: #f1f5f9; font-size: 1.05rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 10px; font-family: 'Inter', sans-serif;">
                    <span style="color: #00f2fe; text-shadow: 0 0 10px #00f2fe;">✦</span> Arus Penjualan Terkini (Real-Time)
                </h2>
                <div style="display: flex; gap: 10px;">
                    <a href="riwayat_kasir.php" style="background: rgba(255,255,255,0.03); color: #64748b; border: 1px solid rgba(255,255,255,0.05); font-size: 0.7rem; font-weight: 700; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-family: 'Orbitron', sans-serif;">Log Kasir</a>
                    <a href="riwayat_pembelian_supplier.php" style="background: rgba(255,255,255,0.03); color: #64748b; border: 1px solid rgba(255,255,255,0.05); font-size: 0.7rem; font-weight: 700; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-family: 'Orbitron', sans-serif;">Log Supplier</a>
                </div>
            </div>

            <!-- TABEL PEMANTAUAN LOG SYSTEM -->
            <div style="overflow-x: auto; margin-top: 15px;" class="admin-table-container">
                <table style="width: 100%; border-collapse: collapse; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; letter-spacing: 0.5px;">
                            <th style="padding: 10px;">INVOICE / ID</th>
                            <th style="padding: 10px;">PELANGGAN</th>
                            <th style="padding: 10px;">METODE</th>
                            <th style="padding: 10px;">TOTAL BIAYA</th>
                            <th style="padding: 10px;">STATUS MAINFRAME</th>
                        </tr>
                    </thead>
                    <tbody style="color: #e2e8f0;">
                        <?php if (count($logs) > 0): ?>
                            <?php foreach ($logs as $row): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);" class="table-row-hover">
                                    <td style="padding: 12px 10px; font-weight: 700; color: #38bdf8; font-family: 'Orbitron', sans-serif;"><?= $row['nota_transaksi']; ?></td>
                                    <td style="padding: 12px 10px;"><?= htmlspecialchars($row['nama_lengkap'] ?? 'Walk-in Customer'); ?></td>
                                    <td style="padding: 12px 10px;">
                                        <?php if ($row['tipe_penjualan'] == 'Online'): ?>
                                            <span style="background: rgba(0,242,254,0.05); color: #00f2fe; padding: 2px 6px; border-radius: 4px; font-size: 0.7rem; font-weight: bold;">Online</span>
                                        <?php else: ?>
                                            <span style="background: rgba(56,189,248,0.1); color: #38bdf8; padding: 2px 6px; border-radius: 4px; font-size: 0.7rem; font-weight: bold;">Offline (Kasir)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 12px 10px; font-weight: 600;">Rp <?= number_format($row['total_bayar'], 0, ',', '.'); ?></td>
                                    <td style="padding: 12px 10px;">
                                        <?php 
                                        if ($row['status_pesanan'] == 'Verifikasi Pembayaran') {
                                            echo '<span style="color: #ef4444; font-weight: 700; font-size: 0.75rem; font-family: \'Orbitron\', sans-serif;">⚠️ Menunggu Validasi</span>';
                                        } elseif (in_array($row['status_pesanan'], ['Diproses', 'Dikirim', 'Diterima'])) {
                                            echo '<span style="color: #fbbf24; font-weight: 700; font-size: 0.75rem; font-family: \'Orbitron\', sans-serif;">⚡ ' . $row['status_pesanan'] . '</span>';
                                        } else {
                                            echo '<span style="color: #10b981; font-weight: 700; font-size: 0.75rem; font-family: \'Orbitron\', sans-serif;">✅ Selesai</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="padding: 20px; text-align: center; color: #64748b;">Belum ada data penjualan masuk.</td>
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
    .admin-table-container::-webkit-scrollbar { width: 5px; height: 5px; }
    .admin-table-container::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.01); }
    .admin-table-container::-webkit-scrollbar-thumb { background: rgba(0, 242, 254, 0.1); border-radius: 10px; }
    .admin-table-container::-webkit-scrollbar-thumb:hover { background: rgba(0, 242, 254, 0.3); }

    .stat-card:hover { transform: translateY(-2px); border-color: rgba(0, 242, 254, 0.2) !important; }
    .table-row-hover:hover { background: rgba(255, 255, 255, 0.01); }

    .card-action-link {
        text-decoration: none; font-size: 0.7rem; font-weight: 700; display: inline-flex; 
        align-items: center; margin-top: 12px; gap: 4px; font-family: 'Inter', sans-serif; transition: all 0.2s ease;
    }
    .card-action-link:hover { gap: 7px; opacity: 0.8; }
</style>

<!-- RENDER GRAPH SCRIPT -->
<script>
    const ctx = document.getElementById('omsetChart').getContext('2d');
    const omset_data = <?= $json_omset; ?>;
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            datasets: [{
                label: 'Omset Penjualan (Rp)',
                data: omset_data,
                borderColor: '#00f2fe',
                backgroundColor: 'rgba(0, 242, 254, 0.05)',
                borderWidth: 2,
                pointBackgroundColor: '#38bdf8',
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    grid: { color: 'rgba(255, 255, 255, 0.03)' },
                    ticks: { color: '#64748b', font: { family: 'Orbitron', size: 9 } }
                },
                y: {
                    grid: { color: 'rgba(255, 255, 255, 0.03)' },
                    ticks: { 
                        color: '#64748b', 
                        font: { family: 'Inter', size: 9 },
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                }
            }
        }
    });
</script>