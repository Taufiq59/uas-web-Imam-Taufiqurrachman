<?php
// includes/sidebar.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengambil role user yang sedang login (Default: Pelanggan jika tidak terbaca)
$role = $_SESSION['role'] ?? 'Pelanggan';

// Mendapatkan nama file saat ini untuk menentukan class active pada menu
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Memanggil SweetAlert2 dari CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Mengunci posisi sidebar agar setinggi layar dan menggunakan posisi fixed/sticky -->
<aside class="sidebar" style="width: 260px; background: #0b0f19; color: #f1f5f9; height: 100vh; position: sticky; top: 0; border-right: 1px solid rgba(255, 255, 255, 0.05); display: flex; flex-direction: column; flex-shrink: 0; box-sizing: border-box; z-index: 99;">
    
    <!-- Header Sidebar (Tetap Diam di Atas) -->
    <div style="padding: 25px 20px; text-align: center; background: linear-gradient(180deg, rgba(0, 242, 254, 0.03) 0%, transparent 100%); border-bottom: 1px solid rgba(255, 255, 255, 0.05); flex-shrink: 0;">
        <div class="logo-box">
            <span style="font-size: 20px; filter: drop-shadow(0 0 5px #00f2fe);">🖥️</span>
        </div>
        <h3 style="color: #ffffff; font-family: 'Orbitron', sans-serif; letter-spacing: 2px; font-weight: 900; font-size: 1.1rem; margin: 0; text-shadow: 0 0 8px rgba(0, 242, 254, 0.2);">INTEGRA TECH</h3>
        <p style="color: #9d4edd; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; margin-top: 5px; font-weight: 700; letter-spacing: 1px;">SISTEM MANAJEMEN TOKO KOMPUTER</p>
    </div>
    
    <!-- Navigasi Menu (Hanya area ini yang boleh scroll jika menu penuh) -->
    <nav class="sidebar-nav-container" style="padding: 15px; flex-grow: 1; overflow-y: auto; box-sizing: border-box;">
        <ul style="list-style: none; padding: 0; margin: 0;">
            
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link <?= ($current_page == 'dashboard.php') ? 'active-core' : '' ?>">
                    <span class="icon">📊</span>
                    <span class="text">Dashboard Core</span>
                </a>
            </li>

            <!-- ==================== MENU KHUSUS ADMIN ==================== -->
            <?php if ($role === 'Admin') : ?>
                <li class="nav-label">MASTER DATA</li>
                <li class="nav-item">
                    <a href="manajemen_produk.php" class="nav-link <?= ($current_page == 'manajemen_produk.php') ? 'active-core' : '' ?>">
                        <span class="icon">📦</span>
                        <span class="text">Manajemen Produk</span>
                    </a>
                </li>

                <li class="nav-label">TRANSAKSI ONLINE</li>
                <li class="nav-item">
                    <a href="manajemen_pesanan.php" class="nav-link <?= ($current_page == 'manajemen_pesanan.php') ? 'active-core' : '' ?>">
                        <span class="icon">📥</span>
                        <span class="text">Manajemen Pesanan</span>
                    </a>
                </li>

                <li class="nav-label">WORKSTATION KASIR</li>
                <li class="nav-item">
                    <a href="kasir_offline.php" class="nav-link <?= ($current_page == 'kasir_offline.php') ? 'active-core' : '' ?>">
                        <span class="icon">💻</span>
                        <span class="text">Kasir Offline</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="riwayat_kasir.php" class="nav-link <?= ($current_page == 'riwayat_kasir.php') ? 'active-core' : '' ?>">
                        <span class="icon">📜</span>
                        <span class="text">Riwayat Kasir</span>
                    </a>
                </li>

                <li class="nav-label">SUPPLIER CONTROL</li>
                <li class="nav-item">
                    <a href="pembelian_supplier.php" class="nav-link <?= ($current_page == 'pembelian_supplier.php') ? 'active-core' : '' ?>">
                        <span class="icon">🚛</span>
                        <span class="text">Pembelian Supplier</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="riwayat_pembelian_supplier.php" class="nav-link <?= ($current_page == 'riwayat_pembelian_supplier.php') ? 'active-core' : '' ?>">
                        <span class="icon">🧾</span>
                        <span class="text">Riwayat Pembelian</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="data_supplier.php" class="nav-link <?= ($current_page == 'data_supplier.php') ? 'active-core' : '' ?>">
                        <span class="icon">👥</span>
                        <span class="text">Data Supplier</span>
                    </a>
                </li>

                <li class="nav-label">REKAP & UTILITAS</li>
                <li class="nav-item">
                    <a href="export_laporan.php" class="nav-link <?= ($current_page == 'export_laporan.php') ? 'active-core' : '' ?>">
                        <span class="icon">📈</span>
                        <span class="text">Export Laporan Lengkap</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="backup_db.php" class="nav-link <?= ($current_page == 'backup_db.php') ? 'active-core' : '' ?>">
                        <span class="icon">💾</span>
                        <span class="text">Backup Database</span>
                    </a>
                </li>
            <?php endif; ?>

            <!-- ==================== MENU KHUSUS TEKNISI ==================== -->
            <?php if ($role === 'Teknisi') : ?>
                <li class="nav-label">GUDANG & HARDWARE</li>
                <li class="nav-item">
                    <a href="cek_stok.php" class="nav-link <?= ($current_page == 'cek_stok.php') ? 'active-core' : '' ?>">
                        <span class="icon">🔍</span>
                        <span class="text">Cek Stok Komponen</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="tugas_perakitan.php" class="nav-link <?= ($current_page == 'tugas_perakitan.php') ? 'active-core' : '' ?>">
                        <span class="icon">🔧</span>
                        <span class="text">Tugas Perakitan</span>
                    </a>
                </li>
            <?php endif; ?>

            <!-- ==================== MENU KHUSUS PELANGGAN ==================== -->
            <?php if ($role === 'Pelanggan') : ?>
                <li class="nav-label">CYBER STATION</li>
                <li class="nav-item">
                    <a href="katalog.php" class="nav-link <?= ($current_page == 'katalog.php') ? 'active-core' : '' ?>">
                        <span class="icon">🖥️</span>
                        <span class="text">Katalog Komponen</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="simulasi_pc.php" class="nav-link <?= ($current_page == 'simulasi_pc.php') ? 'active-core' : '' ?>">
                        <span class="icon">⚡</span>
                        <span class="text">Simulasi Rakit PC</span>
                    </a>
                </li>

                <li class="nav-label">TRANSACTION & TERMINAL</li>
                <li class="nav-item">
                    <a href="keranjang.php" class="nav-link <?= ($current_page == 'keranjang.php') ? 'active-core' : '' ?>">
                        <span class="icon">🛒</span>
                        <span class="text">Keranjang Saya</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="riwayat_transaksi.php" class="nav-link <?= in_array($current_page, ['riwayat_transaksi.php', 'detail_transaksi.php', 'upload_bukti.php']) ? 'active-core' : '' ?>">
                        <span class="icon">📜</span>
                        <span class="text">Riwayat & Status Pesanan</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="profil.php" class="nav-link <?= ($current_page == 'profil.php') ? 'active-core' : '' ?>">
                        <span class="icon">👤</span>
                        <span class="text">Pengaturan Akun</span>
                    </a>
                </li>
            <?php endif; ?>

        </ul>
    </nav>

    <!-- BAGIAN LOGOUT -->
    <div style="padding: 20px 15px 40px 15px; border-top: 1px solid rgba(255, 255, 255, 0.05); background: #0b0f19; flex-shrink: 0;">
        <a href="javascript:void(0)" onclick="confirmLogout()" class="nav-link logout-btn" style="margin-bottom: 0;">
            <span class="icon">🔌</span>
            <span class="text">LOGOUT</span>
        </a>
        <div style="text-align: center; margin-top: 15px;">
            <p style="color: #334155; font-size: 0.65rem; margin: 0; font-family: 'Orbitron', sans-serif; letter-spacing: 0.5px;">v1.0.0 Mainframe</p>
        </div>
    </div>
</aside>

<style>
    /* Kustomisasi scrollbar internal menu */
    .sidebar-nav-container::-webkit-scrollbar {
        width: 5px;
    }
    .sidebar-nav-container::-webkit-scrollbar-track {
        background: transparent;
    }
    .sidebar-nav-container::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.05);
        border-radius: 10px;
    }
    .sidebar-nav-container::-webkit-scrollbar-thumb:hover {
        background: rgba(0, 242, 254, 0.2);
    }

    .nav-label { font-size: 0.65rem; font-weight: 700; color: #475569; padding: 18px 15px 6px; letter-spacing: 1px; font-family: 'Inter', sans-serif; }

    .logo-box { 
        width: 44px; height: 44px; background: rgba(0, 242, 254, 0.1); border-radius: 12px; 
        margin: 0 auto 15px; display: flex; align-items: center; justify-content: center; 
        border: 1px solid rgba(0, 242, 254, 0.2);
    }

    .nav-link {
        color: #94a3b8; text-decoration: none; display: flex; align-items: center; 
        padding: 12px 15px; border-radius: 12px; margin-bottom: 5px; 
        transition: all 0.3s ease;
    }

    .nav-link:hover { background: rgba(0, 242, 254, 0.05); color: #00f2fe; transform: translateX(4px); }
    
    .active-core {
        background: rgba(0, 242, 254, 0.08) !important;
        color: #00f2fe !important;
        border-left: 2px solid #00f2fe;
        border-radius: 0px 12px 12px 0px;
    }
    
    .nav-link .icon { margin-right: 12px; font-size: 1.1rem; }
    .nav-link .text { font-size: 0.85rem; font-weight: 500; }

    .logout-btn { background: rgba(244, 63, 94, 0.03); color: #f43f5e; font-weight: 600; border: 1px solid rgba(244, 63, 94, 0.1); }
    .logout-btn:hover { background: rgba(244, 63, 94, 0.12) !important; color: #fda4af !important; border-color: #f43f5e !important; transform: none; }
</style>

<script>
function confirmLogout() {
    // Memeriksa status Light Mode dari kelas body atau localStorage
    const isLight = document.body.classList.contains('light-mode') || localStorage.getItem('theme') === 'light';

    Swal.fire({
        title: 'TERMINAL DISCONNECT',
        text: "Putuskan koneksi enkripsi dari Core Terminal?",
        icon: 'warning',
        iconColor: isLight ? '#0284c7' : '#00f2fe',
        showCancelButton: true,
        confirmButtonText: 'Ya, Putuskan',
        cancelButtonText: 'Batal',
        
        /* PENYESUAIAN WARNA POPUP MENGIKUTI TEMA */
        background: isLight ? '#ffffff' : '#0b0f19',
        color: isLight ? '#0f172a' : '#f1f5f9',
        confirmButtonColor: isLight ? '#0284c7' : '#9d4edd',
        cancelButtonColor: isLight ? '#64748b' : '#334155',
        backdrop: isLight ? `rgba(15, 23, 42, 0.3)` : `rgba(6, 8, 12, 0.85)`
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "../auth/logout.php";
        }
    });
}
</script>