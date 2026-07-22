<?php
// teknisi/cek_stok.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi halaman: Hanya untuk Teknisi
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

// Proses Update Stok via POST (Proses Instan)
$updateSuccess = false;
$updateError = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_stok') {
    $id_produk = filter_input(INPUT_POST, 'id_produk', FILTER_VALIDATE_INT);
    $stok_baru = filter_input(INPUT_POST, 'stok', FILTER_VALIDATE_INT);

    if ($id_produk !== false && $stok_baru !== false && $stok_baru >= 0) {
        try {
            $stmtUpdate = $db->prepare("UPDATE products SET stok = :stok WHERE id_produk = :id_produk");
            $stmtUpdate->execute([
                ':stok' => $stok_baru,
                ':id_produk' => $id_produk
            ]);
            $updateSuccess = true;
        } catch (PDOException $e) {
            $updateError = "Gagal memperbarui database: " . $e->getMessage();
        }
    } else {
        $updateError = "Input stok tidak valid.";
    }
}

// Menangkap parameter filter dan pencarian
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';

// Mengambil daftar kategori unik untuk dropdown filter
$stmtKategori = $db->query("SELECT DISTINCT kategori FROM products ORDER BY kategori ASC");
$kategoriList = $stmtKategori->fetchAll(PDO::FETCH_COLUMN);

// Menyusun query pencarian produk
$queryProducts = "SELECT id_produk, nama_produk, kategori, stok, harga_jual, gambar FROM products WHERE 1=1";
$params = [];

if ($search !== '') {
    $queryProducts .= " AND nama_produk LIKE :search";
    $params[':search'] = "%$search%";
}

if ($filter_kategori !== '') {
    $queryProducts .= " AND kategori = :kategori";
    $params[':kategori'] = $filter_kategori;
}

$queryProducts .= " ORDER BY nama_produk ASC";
$stmtProducts = $db->prepare($queryProducts);
$stmtProducts->execute($params);
$products = $stmtProducts->fetchAll(PDO::FETCH_ASSOC);

// Memanggil layout header & sidebar
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- WRAPPER UTAMA -->
<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: var(--bg-body); overflow: hidden; font-family: 'Inter', sans-serif;">

    <!-- AREA ISI KONTEN -->
    <div style="padding: 25px 30px 15px 30px; flex-grow: 1; display: flex; flex-direction: column; gap: 20px; overflow-y: auto;">
        
        <!-- TOP DECK: HEADER -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-shrink: 0; border-bottom: 1px dashed var(--border-color); padding-bottom: 15px;">
            <div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="width: 8px; height: 8px; background: var(--purple-accent); border-radius: 50%; box-shadow: 0 0 10px var(--purple-accent);"></span>
                    <h1 style="color: var(--text-main); font-family: 'Orbitron', sans-serif; font-size: 1.7rem; font-weight: 900; margin: 0; letter-spacing: 2px; text-transform: uppercase;">
                        INVENTORY MONITOR
                    </h1>
                </div>
                <p style="color: var(--text-muted); font-size: 0.8rem; margin: 6px 0 0 18px;">
                    Sistem pemantauan stok komponen hardware & penyesuaian unit opname instan.
                </p>
            </div>
            
            <div style="background: var(--bg-card); padding: 6px 14px; border-radius: 8px; border: 1px solid var(--border-color); text-align: right; box-shadow: 0 2px 8px var(--shadow-color);">
                <span style="color: var(--text-muted); font-size: 0.55rem; display: block; font-family: 'Orbitron', sans-serif; font-weight: 700;">GUDANG UTAMA</span>
                <span style="color: #10b981; font-size: 0.75rem; font-weight: 800; font-family: 'Orbitron', sans-serif;">DATABASE SYNCED</span>
            </div>
        </div>

        <!-- NOTIFICATION ALERTS -->
        <?php if ($updateSuccess): ?>
            <div style="background: rgba(16, 185, 129, 0.12); border: 1px solid #10b981; color: #10b981; padding: 12px; border-radius: 8px; font-size: 0.85rem; font-family: 'Orbitron', sans-serif; font-weight: bold;">
                [✔] STOK ITEM BERHASIL DI-UPDATE DAN DISINKRONISASI KE DATABASE!
            </div>
        <?php endif; ?>
        <?php if ($updateError !== ""): ?>
            <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid #ef4444; color: #ef4444; padding: 12px; border-radius: 8px; font-size: 0.85rem; font-family: 'Orbitron', sans-serif; font-weight: bold;">
                [✖] ERROR: <?= htmlspecialchars($updateError); ?>
            </div>
        <?php endif; ?>

        <!-- FILTER & SEARCH PANEL -->
        <div style="background: var(--bg-card); border-radius: 12px; border: 1px solid var(--border-color); padding: 15px; flex-shrink: 0; box-shadow: 0 4px 15px var(--shadow-color);">
            <form method="GET" action="" style="display: flex; flex-wrap: wrap; gap: 15px; align-items: center;">
                <div style="flex-grow: 1; min-width: 200px;">
                    <input type="text" name="search" value="<?= htmlspecialchars($search); ?>" placeholder="Cari nama komponen..." style="width: 100%; background: var(--bg-body); border: 1px solid var(--border-color); padding: 10px 15px; border-radius: 8px; color: var(--text-main); font-size: 0.85rem; outline: none; box-sizing: border-box; transition: border-color 0.3s ease;">
                </div>
                
                <div style="min-width: 180px;">
                    <select name="kategori" style="width: 100%; background: var(--bg-body); border: 1px solid var(--border-color); padding: 10px 15px; border-radius: 8px; color: var(--text-main); font-size: 0.85rem; outline: none; box-sizing: border-box; cursor: pointer;">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($kategoriList as $kat): ?>
                            <option value="<?= htmlspecialchars($kat); ?>" <?= $filter_kategori === $kat ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($kat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn-cyber-submit" style="background: var(--cyan-accent); color: #ffffff; border: none; font-weight: 800; font-family: 'Orbitron', sans-serif; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 0.8rem; letter-spacing: 1px; transition: all 0.3s ease;">
                        APPLY FILTER
                    </button>
                    <?php if ($search !== '' || $filter_kategori !== ''): ?>
                        <a href="cek_stok.php" style="background: var(--bg-body); color: var(--text-muted); border: 1px solid var(--border-color); padding: 10px 15px; border-radius: 8px; text-decoration: none; font-size: 0.8rem; font-family: 'Orbitron', sans-serif; transition: all 0.3s ease; display: inline-flex; align-items: center; justify-content: center;">
                            RESET
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- MAIN STOCK TABLE PANEL -->
        <div style="background: var(--bg-card); border-radius: 14px; border: 1px solid var(--border-color); padding: 20px; display: flex; flex-direction: column; overflow: hidden; flex-grow: 1; box-shadow: 0 8px 30px var(--shadow-color);">
            
            <div style="flex-grow: 1; overflow-y: auto;" class="cyber-table-scroll">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color); font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: var(--text-muted); letter-spacing: 1px;">
                            <th style="padding: 12px 10px; width: 80px;">GAMBAR</th>
                            <th style="padding: 12px 10px;">NAMA KOMPONEN</th>
                            <th style="padding: 12px 10px;">KATEGORI</th>
                            <th style="padding: 12px 10px;">HARGA JUAL</th>
                            <th style="padding: 12px 10px; text-align: center; width: 120px;">STOK SEKARANG</th>
                            <th style="padding: 12px 10px; text-align: center; width: 200px;">AKSI UPDATE</th>
                        </tr>
                    </thead>
                    <tbody style="color: var(--text-main);">
                        <?php if (count($products) > 0): ?>
                            <?php foreach ($products as $p): 
                                $isKritis = ($p['stok'] < 3);
                                $stokColor = $isKritis ? '#ef4444' : '#10b981';
                                $stokBg = $isKritis ? 'rgba(239, 68, 68, 0.12)' : 'rgba(16, 185, 129, 0.12)';
                                $stokBorder = $isKritis ? 'rgba(239, 68, 68, 0.3)' : 'rgba(16, 185, 129, 0.3)';
                                
                                // Deteksi path gambar produk ke folder: assets/images/produk
                                $gambarPath = "../assets/images/produk/" . $p['gambar'];
                                if (empty($p['gambar']) || !file_exists($gambarPath)) {
                                    $gambarPath = "../assets/images/produk/default.png";
                                }
                            ?>
                                <tr style="border-bottom: 1px solid var(--border-color);" class="cyber-tr-hover">
                                    <!-- Image Column -->
                                    <td style="padding: 10px;">
                                        <div style="width: 55px; height: 55px; background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 8px; display: flex; align-items: center; justify-content: center; overflow: hidden; box-shadow: inset 0 0 8px rgba(0,0,0,0.1);">
                                            <img src="<?= htmlspecialchars($gambarPath); ?>" alt="<?= htmlspecialchars($p['nama_produk']); ?>" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s ease;" class="product-img-zoom">
                                        </div>
                                    </td>
                                    
                                    <!-- Name -->
                                    <td style="padding: 14px 10px; font-weight: 700; color: var(--text-main);">
                                        <?= htmlspecialchars($p['nama_produk']); ?>
                                        <?php if ($isKritis): ?>
                                            <span style="display: block; font-size: 0.65rem; color: #ef4444; font-family: 'Orbitron', sans-serif; font-weight: 900; margin-top: 4px; letter-spacing: 0.5px;">⚠️ RE-STOCK REQUIRED</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <!-- Category -->
                                    <td style="padding: 14px 10px; color: var(--text-muted); font-weight: 600; font-family: 'Orbitron', sans-serif; font-size: 0.75rem;">
                                        <?= htmlspecialchars($p['kategori']); ?>
                                    </td>
                                    
                                    <!-- Price -->
                                    <td style="padding: 14px 10px; font-weight: 600; color: var(--text-main); font-family: 'Orbitron', sans-serif;">
                                        Rp <?= number_format($p['harga_jual'], 0, ',', '.'); ?>
                                    </td>
                                    
                                    <!-- Current Stock (Visual Badge) -->
                                    <td style="padding: 14px 10px; text-align: center;">
                                        <span style="background: <?= $stokBg; ?>; color: <?= $stokColor; ?>; border: 1px solid <?= $stokBorder; ?>; padding: 4px 12px; border-radius: 6px; font-size: 0.85rem; font-weight: bold; font-family: 'Orbitron', sans-serif; display: inline-block; min-width: 40px;">
                                            <?= $p['stok']; ?>
                                        </span>
                                    </td>
                                    
                                    <!-- Fast Update Form -->
                                    <td style="padding: 14px 10px; text-align: center;">
                                        <form method="POST" action="" style="display: flex; gap: 8px; justify-content: center; align-items: center; margin: 0;">
                                            <input type="hidden" name="action" value="update_stok">
                                            <input type="hidden" name="id_produk" value="<?= $p['id_produk']; ?>">
                                            <input type="number" name="stok" value="<?= $p['stok']; ?>" min="0" style="width: 60px; background: var(--bg-body); border: 1px solid var(--border-color); padding: 6px; border-radius: 6px; color: var(--text-main); font-family: 'Orbitron', sans-serif; text-align: center; font-size: 0.8rem; outline: none; box-sizing: border-box;">
                                            <button type="submit" class="btn-cyber-update" style="background: rgba(157, 78, 221, 0.15); color: var(--purple-accent); border: 1px solid var(--purple-accent); padding: 6px 12px; border-radius: 6px; font-size: 0.65rem; font-weight: 800; font-family: 'Orbitron', sans-serif; cursor: pointer; text-transform: uppercase; letter-spacing: 0.5px; transition: all 0.25s ease;">
                                                SET
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="padding: 50px 20px; text-align: center; color: var(--text-muted); font-family: 'Orbitron', sans-serif; font-size: 0.8rem; letter-spacing: 1px;">
                                    <div style="font-size: 2rem; margin-bottom: 10px;">🔍</div>
                                    [ PRODUK TIDAK DITEMUKAN ]
                                </td>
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

<!-- EMBEDDED STYLES -->
<style>
    .cyber-table-scroll::-webkit-scrollbar {
        width: 5px;
    }
    .cyber-table-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .cyber-table-scroll::-webkit-scrollbar-thumb {
        background: var(--border-color);
        border-radius: 4px;
    }
    .cyber-table-scroll::-webkit-scrollbar-thumb:hover {
        background: var(--purple-accent);
    }

    .cyber-tr-hover {
        transition: background 0.2s ease;
    }
    .cyber-tr-hover:hover {
        background: var(--bg-hover);
    }
    .cyber-tr-hover:hover .product-img-zoom {
        transform: scale(1.1);
    }

    .btn-cyber-submit:hover {
        opacity: 0.9;
        box-shadow: 0 0 12px var(--shadow-color);
    }

    .btn-cyber-update:hover {
        background: var(--purple-accent) !important;
        color: #ffffff !important;
        box-shadow: 0 0 10px rgba(157, 78, 221, 0.4);
    }
</style>