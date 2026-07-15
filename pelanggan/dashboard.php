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

// Integrasikan koneksi database Anda di sini
// include '../config/koneksi.php'; 
// Di bawah ini adalah contoh inisialisasi koneksi PDO/koneksi MySQLi bawaan
$conn = new mysqli("localhost", "root", "", "toko_komputer");
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$id_user = $_SESSION['id_user'] ?? 3; // Default fallback ke ID Budi Hartono jika session kosong untuk testing

// 1. Ambil Jumlah Item di Keranjang ($_SESSION)
$item_keranjang = 0;
if (isset($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $qty) {
        $item_keranjang += $qty;
    }
}

// 2. Kueri Hitung Pesanan Aktif (Belum Selesai)
$stmt_aktif = $conn->prepare("SELECT COUNT(*) AS total FROM orders WHERE id_user = ? AND status_pesanan NOT IN ('Selesai')");
$stmt_aktif->bind_param("i", $id_user);
$stmt_aktif->execute();
$res_aktif = $stmt_aktif->get_result()->fetch_assoc();
$pesanan_aktif = $res_aktif['total'] ?? 0;

// 3. Kueri Hitung Total Transaksi Selesai
$stmt_selesai = $conn->prepare("SELECT COUNT(*) AS total FROM orders WHERE id_user = ? AND status_pesanan = 'Selesai'");
$stmt_selesai->bind_param("i", $id_user);
$stmt_selesai->execute();
$res_selesai = $stmt_selesai->get_result()->fetch_assoc();
$total_selesai = $res_selesai['total'] ?? 0;

// 4. Kueri Grafik Batang: Pengeluaran 5 Transaksi Terakhir Pelanggan
$stmt_chart = $conn->prepare("SELECT nota_transaksi, total_bayar FROM orders WHERE id_user = ? ORDER BY tanggal_transaksi DESC LIMIT 5");
$stmt_chart->bind_param("i", $id_user);
$stmt_chart->execute();
$res_chart = $stmt_chart->get_result();

$chart_labels = [];
$chart_data = [];
while ($row = $res_chart->fetch_assoc()) {
    $chart_labels[] = substr($row['nota_transaksi'], 0, 12) . '...';
    $chart_data[] = $row['total_bayar'];
}
// Balik urutan agar tampil dari yang terlama ke terbaru di grafik
$chart_labels = array_reverse($chart_labels);
$chart_data = array_reverse($chart_data);

// 5. Kueri Ambil 4 Produk Terbaru untuk Komponen Hardware Terkini
$query_produk = "SELECT * FROM products ORDER BY id_produk DESC LIMIT 4";
$res_produk = $conn->query($query_produk);

// Memanggil file layout header dan sidebar
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Import Chart.js untuk grafik interaktif -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div style="flex-grow: 1; display: flex; flex-direction: column; min-height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; overflow-y: auto;">

    <!-- AREA ISI KONTEN -->
    <div style="padding: 25px 30px; display: flex; flex-direction: column; gap: 25px;">
        
        <!-- HEADER DASHBOARD -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <div>
                <h1 style="color: #ffffff; font-family: 'Orbitron', sans-serif; font-size: 1.8rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 15px rgba(0, 242, 254, 0.3);">
                    DASHBOARD PELANGGAN
                </h1>
                <p style="color: #64748b; font-size: 0.85rem; margin-top: 4px; font-family: 'Inter', sans-serif; margin-bottom: 0;">
                    Selamat datang kembali, <span style="color: #00f2fe; font-weight: 600;"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'User'); ?></span>. Sistem terminal siap.
                </p>
            </div>
            <!-- Penunjuk Waktu Sektor -->
            <div style="background: rgba(15, 23, 42, 0.6); padding: 10px 20px; border-radius: 12px; border: 1px solid rgba(56, 189, 248, 0.15); text-align: right;">
                <span style="color: #475569; font-size: 0.6rem; display: block; font-family: 'Orbitron', sans-serif; font-weight: 700;">CORE TIME</span>
                <span style="color: #38bdf8; font-size: 0.9rem; font-weight: 800; font-family: 'Orbitron', sans-serif;"><?= date('H:i'); ?> UTC+7</span>
            </div>
        </div>

        <!-- KARTU RINGKASAN DATA (STATS CARDS) -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">
            
            <!-- Stat 1: Isi Keranjang -->
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(11, 15, 25, 0.5) 100%); padding: 20px; border-radius: 14px; border: 1px solid rgba(0, 242, 254, 0.1); transition: all 0.3s ease;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span style="color: #475569; font-size: 0.7rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 6px; font-family: 'Orbitron', sans-serif;">KERANJANG SIMULASI</span>
                        <span style="color: #ffffff; font-size: 1.8rem; font-weight: 800; font-family: 'Orbitron', sans-serif;"><?= $item_keranjang; ?> <span style="font-size: 0.85rem; color: #475569; font-family: 'Inter', sans-serif; font-weight: 500;">Item</span></span>
                    </div>
                    <div style="width: 45px; height: 45px; background: rgba(0, 242, 254, 0.04); border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(0, 242, 254, 0.2);">
                        <span style="font-size: 1.2rem;">🛒</span>
                    </div>
                </div>
                <a href="keranjang.php" style="color: #00f2fe; text-decoration: none; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; margin-top: 14px; gap: 4px; font-family: 'Inter', sans-serif;" class="card-action-link">
                    Buka Slot Blueprint <span>→</span>
                </a>
            </div>

            <!-- Stat 2: Transaksi Berjalan -->
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(11, 15, 25, 0.5) 100%); padding: 20px; border-radius: 14px; border: 1px solid rgba(157, 78, 221, 0.1); transition: all 0.3s ease;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span style="color: #475569; font-size: 0.7rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 6px; font-family: 'Orbitron', sans-serif;">PESANAN AKTIF</span>
                        <span style="color: #ffffff; font-size: 1.8rem; font-weight: 800; font-family: 'Orbitron', sans-serif;"><?= $pesanan_aktif; ?> <span style="font-size: 0.85rem; color: #475569; font-family: 'Inter', sans-serif; font-weight: 500;">Build</span></span>
                    </div>
                    <div style="width: 45px; height: 45px; background: rgba(157, 78, 221, 0.04); border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(157, 78, 221, 0.2);">
                        <span style="font-size: 1.2rem;">⚡</span>
                    </div>
                </div>
                <a href="riwayat_transaksi.php" style="color: #9d4edd; text-decoration: none; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; margin-top: 14px; gap: 4px; font-family: 'Inter', sans-serif;" class="card-action-link pink-action">
                    Monitor Alur Konstruksi <span>→</span>
                </a>
            </div>

            <!-- Stat 3: Total Selesai -->
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(11, 15, 25, 0.5) 100%); padding: 20px; border-radius: 14px; border: 1px solid rgba(16, 185, 129, 0.1); transition: all 0.3s ease;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <span style="color: #475569; font-size: 0.7rem; font-weight: 800; letter-spacing: 1px; display: block; margin-bottom: 6px; font-family: 'Orbitron', sans-serif;">LOG TERMINAL</span>
                        <span style="color: #ffffff; font-size: 1.8rem; font-weight: 800; font-family: 'Orbitron', sans-serif;"><?= $total_selesai; ?> <span style="font-size: 0.85rem; color: #475569; font-family: 'Inter', sans-serif; font-weight: 500;">Order</span></span>
                    </div>
                    <div style="width: 45px; height: 45px; background: rgba(16, 185, 129, 0.04); border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(16, 185, 129, 0.2);">
                        <span style="font-size: 1.2rem;">✅</span>
                    </div>
                </div>
                <span style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 16px; font-weight: 500; font-family: 'Inter', sans-serif;">
                    Infrastruktur sistem stabil.
                </span>
            </div>
        </div>

        <!-- SEKSI ENGINES & GRAPHICS (DASHBOARD KEDUA) -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; flex-wrap: wrap;">
            <!-- Panel Grafik Real-time -->
            <div style="background: rgba(11, 15, 25, 0.5); border: 1px solid rgba(255, 255, 255, 0.04); padding: 20px; border-radius: 16px; backdrop-filter: blur(10px);">
                <h3 style="color: #f1f5f9; font-size: 1rem; font-family: 'Inter', sans-serif; font-weight: 700; margin-top:0; margin-bottom: 15px;">
                    📈 Log Pengeluaran Transaksi (5 Terakhir)
                </h3>
                <div style="height: 220px; width: 100%;">
                    <canvas id="analyticsChart"></canvas>
                </div>
            </div>

            <!-- Mini Tips / Status Kompatibilitas Sistem -->
            <div style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.05) 0%, rgba(11, 15, 25, 0.5) 100%); border: 1px solid rgba(6, 182, 212, 0.15); padding: 20px; border-radius: 16px; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <h4 style="color: #00f2fe; font-family: 'Orbitron', sans-serif; font-size: 0.85rem; margin: 0 0 10px 0;">SYSTEM RECOMMENDATION</h4>
                    <p style="color: #94a3b8; font-size: 0.78rem; line-height: 1.5; margin: 0; font-family: 'Inter', sans-serif;">
                        Gunakan fitur **Simulasi PC** untuk mendapatkan validasi otomatis kecocokan antara socket CPU (seperti AM5 atau LGA1700) dengan chipset Motherboard pilihan Anda demi menghindari kegagalan daya pasokan listrik (*wattage*).
                    </p>
                </div>
                <a href="simulasi_pc.php" style="background: rgba(6, 182, 212, 0.1); color: #00f2fe; text-align: center; padding: 10px; border-radius: 8px; text-decoration: none; font-size: 0.75rem; font-family: 'Orbitron', sans-serif; font-weight: 700; border: 1px solid rgba(6, 182, 212, 0.3); transition: all 0.3s;" onmouseover="this.style.background='#00f2fe'; this.style.color='#0b0f19';" onmouseout="this.style.background='rgba(6, 182, 212, 0.1)'; this.style.color='#00f2fe';">
                    LAUNCH SIMULATOR ENGINE
                </a>
            </div>
        </div>

        <!-- AREA UTAMA: KATALOG KOMPONEN TERBARU -->
        <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.04); padding: 20px; display: flex; flex-direction: column; backdrop-filter: blur(10px);">
            
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255, 255, 255, 0.05); padding-bottom: 15px; flex-shrink: 0;">
                <h2 style="color: #f1f5f9; font-size: 1.05rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 10px; font-family: 'Inter', sans-serif;">
                    <span style="color: #00f2fe; text-shadow: 0 0 10px #00f2fe;">✦</span> Komponen Hardware Terbaru Masuk Storage
                </h2>
                <a href="katalog.php" style="color: #38bdf8; text-decoration: none; font-size: 0.8rem; font-weight: 600; font-family: 'Inter', sans-serif;">
                    Lihat Semua Katalog →
                </a>
            </div>

            <!-- SCROLL BAR HORIZONTAL DINAMIS -->
            <div class="katalog-scroll-container" style="display: flex; gap: 18px; overflow-x: auto; padding: 15px 0;">
                
                <?php if ($res_produk && $res_produk->num_rows > 0): ?>
                    <?php while($row = $res_produk->fetch_assoc()): ?>
                        <!-- Item Produk Dinamis -->
                        <div class="product-item" style="flex: 0 0 230px; background: #0b0f19; border: 1px solid rgba(255, 255, 255, 0.03); border-radius: 14px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.3s ease;">
                            <div>
                                <div style="background: rgba(6, 8, 12, 0.8); border-radius: 10px; height: 120px; display: flex; align-items: center; justify-content: center; margin-bottom: 12px; overflow: hidden; border: 1px solid rgba(255,255,255,0.02);" class="img-wrapper">
                                    <img src="../assets/images/produk/<?= htmlspecialchars($row['gambar']); ?>" 
                                         alt="<?= htmlspecialchars($row['nama_produk']); ?>" 
                                         style="max-width: 100%; max-height: 100%; object-fit: contain; padding: 5px;"
                                         onerror="this.onerror=null; this.src='../assets/images/produk/default.png';">
                                </div>
                                <span style="color: #9d4edd; font-size: 0.65rem; font-weight: 800; display: block; margin-bottom: 4px; font-family: 'Orbitron', sans-serif; letter-spacing: 0.5px;">
                                    <?= strtoupper(htmlspecialchars($row['kategori'])); ?>
                                </span>
                                <h4 style="color: #f1f5f9; margin: 0 0 12px 0; font-size: 0.85rem; font-weight: 600; line-height: 1.4; font-family: 'Inter', sans-serif; height: 38px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                                    <?= htmlspecialchars($row['nama_produk']); ?>
                                </h4>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 10px;">
                                <span style="color: #38bdf8; font-weight: 800; font-size: 0.9rem; font-family: 'Orbitron', sans-serif;">
                                    Rp <?= number_format($row['harga_jual'], 0, ',', '.'); ?>
                                </span>
                                <a href="katalog.php?action=add&id=<?= $row['id_produk']; ?>" class="btn-add-part" style="text-decoration:none;">+ Add</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color: #475569; font-size: 0.85rem; font-family: 'Inter', sans-serif;">Tidak ada komponen di dalam database.</p>
                <?php endif; ?>

            </div>
        </div>
        
    </div>

    <!-- FOOTER -->
    <?php include '../includes/footer.php'; ?>

</div>

<!-- SCRIPT GRAPHICS GENERATOR (CHART.JS) -->
<script>
    const ctx = document.getElementById('analyticsChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Total Belanja (IDR)',
                data:  <?= json_encode($chart_data); ?>,
                backgroundColor: 'rgba(0, 242, 254, 0.15)',
                borderColor: 'rgba(0, 242, 254, 0.85)',
                borderWidth: 2,
                borderRadius: 6,
                hoverBackgroundColor: 'rgba(56, 189, 248, 0.4)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#64748b', font: { family: 'Orbitron', size: 9 } }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#64748b', font: { family: 'Inter', size: 9 } }
                }
            }
        }
    });
</script>

<style>
    /* Kustomisasi scrollbar internal katalog geser */
    .katalog-scroll-container::-webkit-scrollbar {
        height: 6px;
    }
    .katalog-scroll-container::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.01);
    }
    .katalog-scroll-container::-webkit-scrollbar-thumb {
        background: rgba(56, 189, 248, 0.15);
        border-radius: 10px;
    }
    .katalog-scroll-container::-webkit-scrollbar-thumb:hover {
        background: rgba(0, 242, 254, 0.5);
    }

    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);
    }

    .btn-add-part {
        background: rgba(56, 189, 248, 0.05); 
        border: 1px solid rgba(56, 189, 248, 0.2); 
        color: #38bdf8; 
        padding: 5px 12px; 
        border-radius: 6px; 
        cursor: pointer; 
        font-size: 0.75rem; 
        font-weight: 700; 
        font-family: 'Orbitron', sans-serif;
        transition: all 0.2s ease;
    }
    .btn-add-part:hover {
        background: #38bdf8;
        color: #0b0f19;
        border-color: #38bdf8;
        box-shadow: 0 0 10px rgba(56, 189, 248, 0.4);
    }

    .product-item:hover {
        border-color: rgba(56, 189, 248, 0.3) !important;
        transform: translateY(-4px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.5);
    }
    .product-item:hover .img-wrapper img {
        transform: scale(1.05);
    }
    .img-wrapper img {
        transition: transform 0.3s ease;
    }
</style>