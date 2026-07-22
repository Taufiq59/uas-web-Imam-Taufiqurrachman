<?php
// pelanggan/katalog.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi halaman: Pastikan user login dan merupakan Pelanggan
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pelanggan') {
    header("Location: ../index.php");
    exit();
}

// Hubungkan ke database toko_komputer
$conn = new mysqli("localhost", "root", "", "toko_komputer");
if ($conn->connect_error) {
    die("Terminal gagal terhubung ke inti database: " . $conn->connect_error);
}

// LOGIKA ADD TO CART (Masukkan ke Keranjang Belanja)
$notif_sukses = "";
if (isset($_GET['action']) && $_GET['action'] === 'add' && isset($_GET['id'])) {
    $id_add = intval($_GET['id']);
    
    // Cek apakah produk valid di database
    $check_prod = $conn->prepare("SELECT nama_produk, stok FROM products WHERE id_produk = ?");
    $check_prod->bind_param("i", $id_add);
    $check_prod->execute();
    $res_prod = $check_prod->get_result()->fetch_assoc();
    
    if ($res_prod && $res_prod['stok'] > 0) {
        // Inisialisasi session keranjang jika belum ada
        if (!isset($_SESSION['keranjang'])) {
            $_SESSION['keranjang'] = [];
        }
        
        // Tambahkan kuantitas produk
        if (isset($_SESSION['keranjang'][$id_add])) {
            $_SESSION['keranjang'][$id_add]++;
        } else {
            $_SESSION['keranjang'][$id_add] = 1;
        }
        $notif_sukses = htmlspecialchars($res_prod['nama_produk']) . " berhasil diunggah ke slot blueprint keranjang!";
    }
}

// Ambil daftar kategori yang unik untuk filter tab
$kat_query = "SELECT DISTINCT kategori FROM products";
$kat_result = $conn->query($kat_query);

// Ambil seluruh data produk dari database beserta spesifikasi rincinya
$query_all = "SELECT * FROM products ORDER BY kategori ASC, nama_produk ASC";
$result_all = $conn->query($query_all);

// Memanggil file layout header dan sidebar
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Tambahkan Font Awesome untuk ikon keranjang belanja yang halus -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div style="flex-grow: 1; display: flex; flex-direction: column; min-height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: var(--bg-body); color: var(--text-main); overflow-y: auto;">

    <!-- AREA ISI KONTEN -->
    <div style="padding: 25px 30px; display: flex; flex-direction: column; gap: 20px;">
        
        <!-- HEADER HALAMAN -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <div>
                <h1 style="color: var(--text-main); font-family: 'Orbitron', sans-serif; font-size: 1.6rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 15px rgba(0, 242, 254, 0.2);">
                    KATALOG PRODUK 
                </h1>
                <p style="color: var(--text-sub); font-size: 0.85rem; margin-top: 4px; font-family: 'Inter', sans-serif; margin-bottom: 0;">
                    Klik pada kartu komponen untuk melihat detail teknis berspesifikasi tinggi[cite: 6].
                </p>
            </div>
            
            <!-- Bilah Pencarian Modern -->
            <div style="position: relative;">
                <input type="text" id="search_input" onkeyup="filterProduk()" placeholder="Cari kode/nama komponen..." style="background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-main); padding: 10px 16px; padding-left: 35px; border-radius: 8px; font-family: 'Inter', sans-serif; font-size: 0.85rem; width: 250px; outline: none; transition: all 0.3s;" onfocus="this.style.borderColor='var(--cyan-accent)'; this.style.boxShadow='0 0 10px rgba(0,242,254,0.2)';">
                <span style="position: absolute; left: 12px; top: 11px; color: var(--text-muted); font-size: 0.9rem;">🔍</span>
            </div>
        </div>

        <!-- NOTIFIKASI BERHASIL ADD TO CART -->
        <?php if (!empty($notif_sukses)): ?>
            <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); color: #10b981; padding: 12px 16px; border-radius: 8px; font-family: 'Inter', sans-serif; font-size: 0.85rem; display: flex; align-items: center; gap: 10px;">
                <span>✅</span> <?= $notif_sukses; ?>
            </div>
        <?php endif; ?>

        <!-- NAVIGASI FILTER KATEGORI (TABS) -->
        <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 5px; border-bottom: 1px solid var(--border-color); padding-bottom: 15px;">
            <button class="tab-btn active" onclick="filterKategori('all')">ALL MODULES</button>
            <?php if ($kat_result && $kat_result->num_rows > 0): ?>
                <?php while ($kat = $kat_result->fetch_assoc()): ?>
                    <button class="tab-btn" onclick="filterKategori('<?= htmlspecialchars($kat['kategori']); ?>')">
                        <?= strtoupper(htmlspecialchars($kat['kategori'])); ?>
                    </button>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>

        <!-- GRID KATALOG PRODUK -->
        <div id="catalog_grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 20px; margin-top: 10px;">
            
            <?php if ($result_all && $result_all->num_rows > 0): ?>
                <?php while ($row = $result_all->fetch_assoc()): ?>
                    
                    <!-- KARTU PRODUK -->
                    <div class="prod-card" 
                         data-nama="<?= strtolower(htmlspecialchars($row['nama_produk'])); ?>" 
                         data-kategori="<?= htmlspecialchars($row['kategori']); ?>" 
                         style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 18px; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); position: relative; overflow: hidden; cursor: pointer;">
                        
                        <!-- Area Pemicu Modal klik (Semua info kecuali tombol add-to-cart) -->
                        <div onclick="bukaModalDetail(<?= htmlspecialchars(json_encode($row)); ?>)" style="flex-grow:1;">
                            <!-- Lencana Stok -->
                            <div style="position: absolute; top: 12px; right: 12px; background: var(--bg-body); padding: 4px 8px; border-radius: 6px; border: 1px solid var(--border-color); font-size: 0.65rem; color: var(--text-sub); font-family: 'Orbitron', sans-serif;">
                                STOK: <span style="color: <?= $row['stok'] > 3 ? '#10b981' : '#f43f5e'; ?>; font-weight: bold;"><?= $row['stok']; ?></span>
                            </div>

                            <!-- Wadah Gambar Berkas asli -->
                            <div class="img-container" style="background: var(--bg-body); border-radius: 12px; height: 150px; display: flex; align-items: center; justify-content: center; margin-bottom: 14px; overflow: hidden; border: 1px solid var(--border-color);">
                                <img src="../assets/images/produk/<?= htmlspecialchars($row['gambar']); ?>" 
                                     alt="<?= htmlspecialchars($row['nama_produk']); ?>" 
                                     style="max-width: 90%; max-height: 90%; object-fit: contain; transition: transform 0.4s ease;"
                                     onerror="this.onerror=null; this.src='../assets/images/produk/default.png';">
                            </div>

                            <!-- Label Kategori Metatag -->
                            <span style="color: #9d4edd; font-size: 0.65rem; font-weight: 800; display: block; margin-bottom: 4px; font-family: 'Orbitron', sans-serif; letter-spacing: 0.5px;">
                                💾 <?= strtoupper(htmlspecialchars($row['kategori'])); ?>
                            </span>

                            <!-- Judul Produk -->
                            <h3 style="color: var(--text-main); margin: 0 0 6px 0; font-size: 0.95rem; font-weight: 700; line-height: 1.4; font-family: 'Inter', sans-serif;">
                                <?= htmlspecialchars($row['nama_produk']); ?>
                            </h3>

                            <!-- Atribut Spesifikasi Tambahan Mini -->
                            <div style="display: flex; gap: 6px; margin-bottom: 12px; flex-wrap: wrap;">
                                <?php if (!empty($row['socket_cpu'])): ?>
                                    <span class="spec-badge">Socket <?= htmlspecialchars($row['socket_cpu']); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($row['tipe_ram'])): ?>
                                    <span class="spec-badge"><?= htmlspecialchars($row['tipe_ram']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Footer Kartu: Harga & Tombol Kontrol Keranjang Baru -->
                        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-color); padding-top: 12px; position: relative; z-index: 5;">
                            <div style="display: flex; flex-direction: column;" onclick="bukaModalDetail(<?= htmlspecialchars(json_encode($row)); ?>)">
                                <span style="color: var(--text-muted); font-size: 0.55rem; font-family: 'Orbitron', sans-serif;">PRICE VALUE</span>
                                <span style="color: var(--cyan-accent); font-weight: 800; font-size: 1rem; font-family: 'Orbitron', sans-serif; text-shadow: 0 0 8px rgba(0,242,254,0.2);">
                                    Rp <?= number_format($row['harga_jual'], 0, ',', '.'); ?>
                                </span>
                            </div>

                            <!-- Mengganti Teks Menjadi Ikon + Keranjang Belanja -->
                            <?php if ($row['stok'] > 0): ?>
                                <a href="katalog.php?action=add&id=<?= $row['id_produk']; ?>" class="btn-add-blueprint" title="Masukkan ke keranjang">
                                    <i class="fa-solid fa-plus" style="font-size: 0.7rem; margin-right: 2px;"></i> <i class="fa-solid fa-cart-shopping"></i>
                                </a>
                            <?php else: ?>
                                <button class="btn-add-blueprint" style="background: rgba(244,63,94,0.05); color: #f43f5e; border-color: rgba(244,63,94,0.2); cursor: not-allowed;" disabled>
                                    <i class="fa-solid fa-ban"></i>
                                </button>
                            <?php endif; ?>
                        </div>

                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 50px; color: var(--text-muted); font-family: 'Inter', sans-serif;">
                    📡 Transmisi kosong. Tidak ditemukan komponen hardware di hangar database[cite: 6].
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- MODERN MODAL POP-UP DETAIL PRODUK -->
    <div id="detailModal" class="modal-overlay" onclick="tutupModalDetail(event)">
        <div class="modal-content" onclick="event.stopPropagation()">
            <button class="modal-close" onclick="tutupModalDetail(null)">&times;</button>
            
            <div class="modal-body-layout">
                <!-- Sisi Kiri: Gambar -->
                <div class="modal-img-frame">
                    <img id="modal_image" src="" alt="Komponen">
                </div>
                
                <!-- Sisi Kanan: Spesifikasi Rinci -->
                <div class="modal-info-frame">
                    <span id="modal_kategori" class="modal-tag"></span>
                    <h2 id="modal_nama" class="modal-title"></h2>
                    
                    <div class="modal-price-tag">
                        <span style="font-size: 0.65rem; color: var(--text-muted); display:block; font-family: 'Orbitron', sans-serif;">ESTIMATED PRICE</span>
                        <span id="modal_harga" style="color: var(--cyan-accent);"></span>
                    </div>

                    <!-- Tabel Spesifikasi Komponen Rig -->
                    <table class="modal-spec-table">
                        <tr>
                            <td><i class="fa-solid fa-microchip"></i> Socket CPU</td>
                            <td id="modal_socket">-</td>
                        </tr>
                        <tr>
                            <td><i class="fa-solid fa-memory"></i> Tipe Memory</td>
                            <td id="modal_ram">-</td>
                        </tr>
                        <tr>
                            <td><i class="fa-solid fa-bolt"></i> Konsumsi Daya</td>
                            <td id="modal_watt">-</td>
                        </tr>
                        <tr>
                            <td><i class="fa-solid fa-layer-group"></i> Form Factor</td>
                            <td id="modal_form">-</td>
                        </tr>
                        <tr>
                            <td><i class="fa-solid fa-boxes-stacked"></i> Sisa Unit</td>
                            <td id="modal_stok">-</td>
                        </tr>
                    </table>

                    <h4 style="color: var(--text-main); font-family: 'Orbitron', sans-serif; margin: 15px 0 5px 0; font-size: 0.8rem; letter-spacing: 0.5px;">SYSTEM MANIFEST DESCRIPTION</h4>
                    <p id="modal_deskripsi" class="modal-desc"></p>
                    
                    <div style="margin-top: 20px; display:flex; justify-content:flex-end;" id="modal_action_container">
                        <!-- Tombol Keranjang dinamis di-inject via JS -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <?php include '../includes/footer.php'; ?>
</div>

<!-- SCRIPT FILTER ENGINE DAN DETAIL MODAL -->
<script>
    // Membuka modal detail rincian produk
    function bukaModalDetail(data) {
        document.getElementById('modal_image').src = "../assets/images/produk/" + (data.gambar ? data.gambar : 'default.png');
        document.getElementById('modal_kategori').innerText = "💾 " + data.kategori.toUpperCase();
        document.getElementById('modal_nama').innerText = data.nama_produk;
        
        // Format Rupiah
        const hargaFormatted = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(data.harga_jual);
        document.getElementById('modal_harga').innerText = hargaFormatted;
        
        // Isi spesifikasi detail hardware
        document.getElementById('modal_socket').innerText = data.socket_cpu ? data.socket_cpu : 'N/A';
        document.getElementById('modal_ram').innerText = data.tipe_ram ? data.tipe_ram : 'N/A';
        document.getElementById('modal_watt').innerText = data.wattage ? data.wattage + ' Watt' : 'N/A';
        document.getElementById('modal_form').innerText = data.form_factor ? data.form_factor : 'N/A';
        document.getElementById('modal_stok').innerText = data.stok + ' Unit';
        
        document.getElementById('modal_deskripsi').innerText = data.deskripsi ? data.deskripsi : 'Tidak ada manifes deskripsi tambahan untuk modul hardware ini.';
        
        // Atur tombol aksi di dalam modal
        const actionContainer = document.getElementById('modal_action_container');
        if(parseInt(data.stok) > 0) {
            actionContainer.innerHTML = `<a href="katalog.php?action=add&id=${data.id_produk}" class="btn-add-blueprint" style="padding: 10px 20px; font-size:0.8rem;"><i class="fa-solid fa-plus"></i> <i class="fa-solid fa-cart-shopping"></i> Add to Cargo</a>`;
        } else {
            actionContainer.innerHTML = `<button class="btn-add-blueprint" style="padding: 10px 20px; font-size:0.8rem; background: rgba(244,63,94,0.05); color: #f43f5e; border-color: rgba(244,63,94,0.2); cursor: not-allowed;" disabled>Out of Stock</button>`;
        }

        // Tampilkan overlay modal
        const modal = document.getElementById('detailModal');
        modal.classList.add('active');
    }

    // Menutup modal detail rincian produk
    function tutupModalDetail(e) {
        const modal = document.getElementById('detailModal');
        modal.classList.remove('active');
    }

    function filterKategori(kategori) {
        const buttons = document.querySelectorAll('.tab-btn');
        buttons.forEach(btn => btn.classList.remove('active'));
        event.currentTarget.classList.add('active');

        const cards = document.querySelectorAll('.prod-card');
        cards.forEach(card => {
            const cardKat = card.getAttribute('data-kategori');
            if (kategori === 'all' || cardKat === kategori) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function filterProduk() {
        const input = document.getElementById('search_input').value.toLowerCase();
        const cards = document.querySelectorAll('.prod-card');
        
        cards.forEach(card => {
            const nama = card.getAttribute('data-nama');
            if (nama.includes(input)) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }
</script>

<style>
    /* STYLING UTAMA */
    .tab-btn {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        color: var(--text-sub);
        padding: 8px 16px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 0.75rem;
        font-weight: 700;
        font-family: 'Orbitron', sans-serif;
        transition: all 0.3s ease;
    }
    .tab-btn:hover {
        color: var(--text-main);
        border-color: var(--cyan-accent);
        background: var(--bg-hover);
    }
    .tab-btn.active {
        background: rgba(0, 242, 254, 0.1);
        color: var(--cyan-accent);
        border-color: var(--cyan-accent);
        text-shadow: 0 0 8px rgba(0, 242, 254, 0.4);
        box-shadow: 0 0 10px rgba(0, 242, 254, 0.1);
    }

    .spec-badge {
        background: var(--bg-hover);
        border: 1px solid var(--border-color);
        color: var(--text-sub);
        font-size: 0.65rem;
        padding: 2px 6px;
        border-radius: 4px;
        font-family: 'Inter', sans-serif;
    }

    .btn-add-blueprint {
        background: rgba(0, 242, 254, 0.04);
        border: 1px solid var(--cyan-accent);
        color: var(--cyan-accent);
        padding: 8px 14px;
        border-radius: 8px;
        font-size: 0.8rem;
        font-weight: 700;
        font-family: 'Orbitron', sans-serif;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        transition: all 0.2s ease;
    }
    .btn-add-blueprint:hover {
        background: var(--cyan-accent);
        color: #000000;
        border-color: var(--cyan-accent);
        box-shadow: 0 0 12px rgba(0, 242, 254, 0.4);
    }

    .prod-card:hover {
        border-color: var(--cyan-accent) !important;
        transform: translateY(-4px);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.3);
    }
    .prod-card:hover .img-container img {
        transform: scale(1.06);
    }

    /* SYSTEM MODAL CSS */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.75);
        backdrop-filter: blur(8px);
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.3s ease;
    }
    .modal-overlay.active {
        opacity: 1;
        pointer-events: auto;
    }
    .modal-content {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        box-shadow: 0 0 30px rgba(0, 242, 254, 0.15);
        border-radius: 20px;
        width: 90%;
        max-width: 680px;
        position: relative;
        overflow: hidden;
        transform: scale(0.9);
        transition: transform 0.3s ease;
    }
    .modal-overlay.active .modal-content {
        transform: scale(1);
    }
    .modal-close {
        position: absolute;
        top: 15px;
        right: 20px;
        background: none;
        border: none;
        color: var(--text-sub);
        font-size: 1.8rem;
        cursor: pointer;
        transition: color 0.2s;
        z-index: 10;
    }
    .modal-close:hover {
        color: #f43f5e;
    }
    .modal-body-layout {
        display: grid;
        grid-template-columns: 1fr 1.3fr;
    }
    @media (max-width: 600px) {
        .modal-body-layout { grid-template-columns: 1fr; }
        .modal-img-frame { height: 200px !important; }
    }
    .modal-img-frame {
        background: var(--bg-body);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 30px;
        border-right: 1px solid var(--border-color);
    }
    .modal-img-frame img {
        max-width: 100%;
        max-height: 240px;
        object-fit: contain;
    }
    .modal-info-frame {
        padding: 30px;
        display: flex;
        flex-direction: column;
    }
    .modal-tag {
        color: #9d4edd;
        font-family: 'Orbitron', sans-serif;
        font-size: 0.7rem;
        font-weight: bold;
    }
    .modal-title {
        color: var(--text-main);
        margin: 5px 0 15px 0;
        font-size: 1.3rem;
        font-family: 'Inter', sans-serif;
        font-weight: 700;
    }
    .modal-price-tag {
        background: var(--bg-body);
        border-left: 3px solid var(--cyan-accent);
        padding: 8px 12px;
        border-radius: 0 8px 8px 0;
        margin-bottom: 15px;
    }
    .modal-price-tag span:last-child {
        font-family: 'Orbitron', sans-serif;
        font-weight: 800;
        font-size: 1.2rem;
    }
    .modal-spec-table {
        width: 100%;
        border-collapse: collapse;
        font-family: 'Inter', sans-serif;
        font-size: 0.8rem;
        margin-bottom: 10px;
    }
    .modal-spec-table td {
        padding: 6px 0;
        color: var(--text-sub);
    }
    .modal-spec-table td:first-child {
        color: var(--text-muted);
        width: 45%;
        font-weight: 600;
    }
    .modal-spec-table td i {
        margin-right: 5px;
        width: 15px;
    }
    .modal-desc {
        color: var(--text-sub);
        font-family: 'Inter', sans-serif;
        font-size: 0.78rem;
        line-height: 1.5;
        margin: 0;
    }
</style>