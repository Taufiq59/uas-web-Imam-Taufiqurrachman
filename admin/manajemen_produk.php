<?php
// admin/manajemen_produk.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi halaman
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/koneksi.php';

$message = '';
$status = '';

// Folder penyimpanan gambar produk
$target_dir = "../assets/images/produk/";

// ==========================================
// 1. PROSES AKSI (TAMBAH, EDIT, HAPUS)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // AKSI: TAMBAH / EDIT PRODUK
    if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
        $action      = $_POST['action'];
        $nama_produk = trim($_POST['nama_produk']);
        
        // Logika penentuan Kategori dan status Wajib/Opsional
        $kategori = trim($_POST['kategori']);
        if ($kategori === 'Lainnya' && !empty($_POST['kategori_baru'])) {
            $kategori = trim($_POST['kategori_baru']);
            // Tangkap apakah kategori baru diatur sebagai Wajib (1) atau Opsional (0)
            $is_wajib = isset($_POST['is_wajib_baru']) ? intval($_POST['is_wajib_baru']) : 0;
        } else {
            // Jika memilih kategori yang sudah ada, samakan nilai is_wajib dengan data sejenis di DB
            $stmt_check = $pdo->prepare("SELECT is_wajib FROM products WHERE kategori = :kat LIMIT 1");
            $stmt_check->execute([':kat' => $kategori]);
            $row_check = $stmt_check->fetch();
            if ($row_check) {
                $is_wajib = intval($row_check['is_wajib']);
            } else {
                $is_wajib = 1; // Default fallback ke core component
            }
        }
        
        $harga_beli  = intval($_POST['harga_beli']);
        $harga_jual  = intval($_POST['harga_jual']);
        $stok        = intval($_POST['stok']);
        $deskripsi   = trim($_POST['deskripsi']);
        $socket_cpu  = !empty($_POST['socket_cpu']) ? trim($_POST['socket_cpu']) : null;
        $tipe_ram    = !empty($_POST['tipe_ram']) ? trim($_POST['tipe_ram']) : null;
        $wattage     = !empty($_POST['wattage']) ? intval($_POST['wattage']) : null;
        $form_factor = !empty($_POST['form_factor']) ? trim($_POST['form_factor']) : null;
        
        $gambar_name = 'default.png';
        if ($action === 'edit') {
            $id_produk = intval($_POST['id_produk']);
            $stmt_old = $pdo->prepare("SELECT gambar, is_wajib FROM products WHERE id_produk = :id");
            $stmt_old->execute([':id' => $id_produk]);
            $old_prod = $stmt_old->fetch();
            if ($old_prod) {
                $gambar_name = $old_prod['gambar'];
                // Mode edit mempertahankan is_wajib asli kecuali kategorinya diganti ke 'Lainnya'
                if ($_POST['kategori'] !== 'Lainnya') {
                    $is_wajib = $old_prod['is_wajib'];
                }
            }
        }

        // Proses Upload Gambar
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $file_tmp  = $_FILES['gambar']['tmp_name'];
            $file_name = $_FILES['gambar']['name'];
            $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed   = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($file_ext, $allowed)) {
                $new_file_name = time() . '_' . preg_replace("/[^a-zA-Z0-9]/", "", $nama_produk) . '.' . $file_ext;
                
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }

                if (move_uploaded_file($file_tmp, $target_dir . $new_file_name)) {
                    if ($action === 'edit' && $gambar_name !== 'default.png' && file_exists($target_dir . $gambar_name)) {
                        unlink($target_dir . $gambar_name);
                    }
                    $gambar_name = $new_file_name;
                }
            } else {
                $status = 'error';
                $message = "UPLOAD_FAILED: Ekstensi file tidak diizinkan.";
            }
        }

        if ($status !== 'error') {
            try {
                if ($action === 'add') {
                    $stmt = $pdo->prepare("INSERT INTO products (nama_produk, kategori, is_wajib, harga_beli, harga_jual, stok, gambar, deskripsi, socket_cpu, tipe_ram, wattage, form_factor) 
                                           VALUES (:nama, :kategori, :is_wajib, :harga_beli, :harga_jual, :stok, :gambar, :deskripsi, :socket_cpu, :tipe_ram, :wattage, :form_factor)");
                    $stmt->execute([
                        ':nama'        => $nama_produk, ':kategori' => $kategori, ':is_wajib' => $is_wajib, ':harga_beli' => $harga_beli, ':harga_jual' => $harga_jual, ':stok' => $stok,
                        ':gambar'      => $gambar_name, ':deskripsi' => $deskripsi, ':socket_cpu' => $socket_cpu, 
                        ':tipe_ram'    => $tipe_ram, ':wattage' => $wattage, ':form_factor' => $form_factor
                    ]);
                    $status = 'success';
                    $message = "SUCCESS: Komponen baru berhasil disuntikkan ke database.";
                } else {
                    $stmt = $pdo->prepare("UPDATE products SET nama_produk = :nama, kategori = :kategori, is_wajib = :is_wajib, harga_beli = :harga_beli, harga_jual = :harga_jual, 
                                           stok = :stok, gambar = :gambar, deskripsi = :deskripsi, socket_cpu = :socket_cpu, 
                                           tipe_ram = :tipe_ram, wattage = :wattage, form_factor = :form_factor WHERE id_produk = :id");
                    $stmt->execute([
                        ':nama'        => $nama_produk, ':kategori' => $kategori, ':is_wajib' => $is_wajib, ':harga_beli' => $harga_beli, ':harga_jual' => $harga_jual, ':stok' => $stok,
                        ':gambar'      => $gambar_name, ':deskripsi' => $deskripsi, ':socket_cpu' => $socket_cpu, 
                        ':tipe_ram'    => $tipe_ram, ':wattage' => $wattage, ':form_factor' => $form_factor, ':id' => $id_produk
                    ]);
                    $status = 'success';
                    $message = "SUCCESS: Data modul hardware telah diperbarui.";
                }
            } catch (PDOException $e) {
                $status = 'error';
                $message = "SYSTEM_ERROR: " . $e->getMessage();
            }
        }
    }

    // AKSI: HAPUS PRODUK
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id_produk = intval($_POST['id_produk']);
        try {
            $stmt_img = $pdo->prepare("SELECT gambar FROM products WHERE id_produk = :id");
            $stmt_img->execute([':id' => $id_produk]);
            $prod = $stmt_img->fetch();
            
            if ($prod && $prod['gambar'] !== 'default.png' && file_exists($target_dir . $prod['gambar'])) {
                unlink($target_dir . $prod['gambar']);
            }

            $stmt = $pdo->prepare("DELETE FROM products WHERE id_produk = :id");
            $stmt->execute([':id' => $id_produk]);
            $status = 'success';
            $message = "DELETED: Komponen berhasil dihapus dari katalog.";
        } catch (PDOException $e) {
            $status = 'error';
            $message = "SYSTEM_ERROR: Gagal menghapus komponen.";
        }
    }
}

// ==========================================
// 2. ENGINE FILTER & PENCARIAN VARIABEL
// ==========================================
$conditions = [];
$params = [];

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = "%" . trim($_GET['search']) . "%";
    $conditions[] = "(nama_produk LIKE :search OR socket_cpu LIKE :search OR tipe_ram LIKE :search OR form_factor LIKE :search OR deskripsi LIKE :search)";
    $params[':search'] = $search;
}

if (isset($_GET['filter_kategori']) && !empty(trim($_GET['filter_kategori']))) {
    $conditions[] = "kategori = :filter_kategori";
    $params[':filter_kategori'] = trim($_GET['filter_kategori']);
}

$where_sql = !empty($conditions) ? " WHERE " . implode(" AND ", $conditions) : "";

try {
    $query = $pdo->prepare("SELECT * FROM products" . $where_sql . " ORDER BY id_produk DESC");
    $query->execute($params);
    $list_produk = $query->fetchAll(PDO::FETCH_ASSOC);

    $cat_query = $pdo->query("SELECT DISTINCT kategori FROM products WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori ASC");
    $existing_categories = $cat_query->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $list_produk = [];
    $existing_categories = [];
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; overflow: hidden;">
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
        
        <!-- BARIS UTAMA: JUDUL (CYAN) & TOMBOL TAMBAH -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-shrink: 0;">
            <div>
                <h1 style="color: #00f2fe; font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 15px rgba(0, 242, 254, 0.4);">
                    MANAJEMEN DATABASE PRODUK
                </h1>
                <p style="color: #64748b; font-size: 0.75rem; margin-top: 4px; font-family: 'Inter', sans-serif; margin-bottom: 0;">
                    Terminal sinkronisasi database untuk komponen PC Mainframe.
                </p>
            </div>
            <button onclick="openModal('add')" style="background: #00f2fe; color: #0b0f19; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: 800; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; box-shadow: 0 0 12px rgba(0, 242, 254, 0.2); transition: all 0.3s ease;">
                + TAMBAH KOMPONEN
            </button>
        </div>

        <!-- BARIS PANEL FILTER & PENCARIAN -->
        <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 12px; padding: 12px 20px; flex-shrink: 0;">
            <form action="" method="GET" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <div style="display: flex; flex-direction: column; gap: 4px; flex-grow: 1; min-width: 250px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">SEARCH KEYWORD</label>
                    <div style="display: flex; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 8px 12px;">
                        <input type="text" name="search" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" placeholder="Cari nama komponen, spesifikasi socket, atau deskripsi..." style="background: transparent; border: none; color: #fff; font-size: 0.8rem; width: 100%; outline: none; font-family: 'Inter', sans-serif;">
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 4px; width: 220px;">
                    <label style="font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: #475569; font-weight: bold; letter-spacing: 0.5px;">FILTER CATEGORY</label>
                    <select name="filter_kategori" style="background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 8px 12px; color: #fff; font-size: 0.8rem; outline: none; font-family: 'Inter', sans-serif; cursor: pointer; width: 100%;">
                        <option value="">-- SEMUA KATEGORI --</option>
                        <?php foreach($existing_categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat); ?>" <?= (isset($_GET['filter_kategori']) && $_GET['filter_kategori'] === $cat) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display: flex; gap: 8px; align-self: flex-end; margin-bottom: 2px;">
                    <button type="submit" style="background: rgba(0, 242, 254, 0.1); border: 1px solid #00f2fe; color: #00f2fe; padding: 8px 20px; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: bold; cursor: pointer; transition: all 0.2s;">
                        SCAN SYSTEM
                    </button>
                    <?php if(isset($_GET['search']) || isset($_GET['filter_kategori'])): ?>
                        <a href="manajemen_produk.php" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.1); color: #64748b; padding: 8px 14px; border-radius: 8px; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: bold; text-decoration: none; text-align: center; line-height: 1.2;">
                            RESET
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- NOTIFIKASI SYSTEM -->
        <?php if (!empty($message)): ?>
            <div style="padding: 10px 16px; border-radius: 8px; font-size: 0.75rem; font-family: 'Orbitron', sans-serif; font-weight: 700; flex-shrink: 0; <?= $status === 'success' ? 'background: rgba(16, 185, 129, 0.08); border: 1px solid #10b981; color: #10b981;' : 'background: rgba(239, 68, 68, 0.08); border: 1px solid #ef4444; color: #ef4444;'; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- BOX TABEL UTAMA -->
        <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.04); padding: 20px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; backdrop-filter: blur(10px);">
            <div style="flex-grow: 1; overflow-y: auto;" class="custom-scrollbar">
                <table style="width: 100%; border-collapse: collapse; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; letter-spacing: 0.5px;">
                            <th style="padding: 12px 10px; width: 50px;">ID</th>
                            <th style="padding: 12px 10px; width: 60px; text-align: center;">FOTO</th>
                            <th style="padding: 12px 10px;">NAMA KOMPONEN HARDWARE</th>
                            <th style="padding: 12px 10px; width: 110px;">KATEGORI</th>
                            <th style="padding: 12px 10px; width: 60px; text-align: center;">STATUS</th>
                            <th style="padding: 12px 10px; width: 150px;">SPESIFIKASI</th>
                            <th style="padding: 12px 10px; width: 120px;">HARGA BELI</th>
                            <th style="padding: 12px 10px; width: 120px;">HARGA JUAL</th>
                            <th style="padding: 12px 10px; width: 60px; text-align: center;">STOK</th>
                            <th style="padding: 12px 10px; width: 120px; text-align: center;">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody style="color: #e2e8f0;">
                        <?php if (empty($list_produk)): ?>
                            <tr>
                                <td colspan="10" style="text-align: center; padding: 30px; color: #64748b; font-family: 'Orbitron', sans-serif; font-size: 0.75rem;">NO_DATA_FOUND: Manifes hardware tidak ditemukan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($list_produk as $row): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);" class="table-row-hover">
                                    <td style="padding: 12px 10px; font-weight: 700; color: #64748b; font-family: 'Orbitron', sans-serif;">#<?= $row['id_produk']; ?></td>
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <img src="<?= $target_dir . htmlspecialchars($row['gambar']); ?>" onerror="this.src='<?= $target_dir; ?>default.png'" style="width: 38px; height: 38px; object-fit: cover; border-radius: 6px; border: 1px solid rgba(255,255,255,0.08);">
                                    </td>
                                    <td style="padding: 12px 10px; font-weight: 600; color: #ffffff;">
                                        <?= htmlspecialchars($row['nama_produk']); ?>
                                        <div style="font-size: 0.7rem; color: #64748b; font-weight: normal; margin-top: 2px; max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            <?= htmlspecialchars($row['deskripsi'] ?? 'Tanpa deskripsi.'); ?>
                                        </div>
                                    </td>
                                    <td style="padding: 12px 10px;"><span style="background: rgba(157, 78, 221, 0.08); border: 1px solid rgba(157, 78, 221, 0.2); color: #9d4edd; padding: 2px 8px; border-radius: 4px; font-size: 0.7rem; font-weight: bold; font-family: 'Orbitron', sans-serif;"><?= htmlspecialchars($row['kategori']); ?></span></td>
                                    
                                    <!-- Menampilkan Status Wajib / Opsional -->
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <?php if ($row['is_wajib'] == 1): ?>
                                            <span style="background: rgba(244, 63, 94, 0.1); border: 1px solid rgba(244, 63, 94, 0.3); color: #f43f5e; padding: 2px 6px; border-radius: 4px; font-size: 0.65rem; font-weight: bold; font-family: 'Inter';">WAJIB</span>
                                        <?php else: ?>
                                            <span style="background: rgba(0, 242, 254, 0.1); border: 1px solid rgba(0, 242, 254, 0.3); color: #00f2fe; padding: 2px 6px; border-radius: 4px; font-size: 0.65rem; font-weight: bold; font-family: 'Inter';">OPSIONAL</span>
                                        <?php endif; ?>
                                    </td>

                                    <td style="padding: 12px 10px; font-size: 0.75rem; color: #94a3b8;">
                                        <?php 
                                            $specs = [];
                                            if(!empty($row['socket_cpu'])) $specs[] = "Socket: ".$row['socket_cpu'];
                                            if(!empty($row['tipe_ram'])) $specs[] = "RAM: ".$row['tipe_ram'];
                                            if(!empty($row['wattage'])) $specs[] = $row['wattage']."W";
                                            if(!empty($row['form_factor'])) $specs[] = $row['form_factor'];
                                            echo !empty($specs) ? implode(' | ', $specs) : '-';
                                        ?>
                                    </td>
                                    <td style="padding: 12px 10px; font-weight: 600; color: #94a3b8; font-family: 'Orbitron', sans-serif;">Rp <?= number_format($row['harga_beli'], 0, ',', '.'); ?></td>
                                    <td style="padding: 12px 10px; font-weight: 700; color: #00f2fe; font-family: 'Orbitron', sans-serif;">Rp <?= number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                                    <td style="padding: 12px 10px; text-align: center; font-weight: bold; color: <?= $row['stok'] <= 3 ? '#ef4444' : '#10b981'; ?>"><?= $row['stok']; ?></td>
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <div style="display: flex; gap: 6px; justify-content: center;">
                                            <button onclick="openModal('edit', <?= htmlspecialchars(json_encode($row)); ?>)" style="background: rgba(56, 189, 248, 0.05); border: 1px solid rgba(56, 189, 248, 0.2); color: #38bdf8; padding: 4px 8px; border-radius: 4px; font-size: 0.7rem; cursor: pointer; font-family: 'Orbitron', sans-serif; font-weight: 700;">EDIT</button>
                                            <form action="" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus komponen ini?');" style="display:inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id_produk" value="<?= $row['id_produk']; ?>">
                                                <button type="submit" style="background: rgba(239, 68, 68, 0.05); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; padding: 4px 8px; border-radius: 4px; font-size: 0.7rem; cursor: pointer; font-family: 'Orbitron', sans-serif; font-weight: 700;">HAPUS</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL POPUP FORM TAMBAH / EDIT -->
    <div id="crudModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(6, 8, 12, 0.85); backdrop-filter: blur(5px); z-index: 9999; justify-content: center; align-items: center;">
        <div style="background: #0b0f19; border: 1px solid rgba(0, 242, 254, 0.2); border-radius: 16px; width: 100%; max-width: 520px; padding: 25px; box-shadow: 0 0 30px rgba(0,242,254,0.15); max-height: 90vh; overflow-y: auto;" class="custom-scrollbar">
            <h3 id="modalTitle" style="color: #ffffff; font-family: 'Orbitron', sans-serif; font-size: 1.1rem; margin-top: 0; margin-bottom: 20px; letter-spacing: 1px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">INITIALIZE_NEW_HARDWARE_MODULE</h3>
            
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" id="modalAction" name="action" value="add">
                <input type="hidden" id="modalId" name="id_produk" value="">

                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; font-weight: 800; margin-bottom: 6px;">NAMA_KOMPONEN</label>
                    <input type="text" id="modalNama" name="nama_produk" required style="width: 100%; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 10px; color: #fff; font-size: 0.85rem; box-sizing: border-box;" placeholder="e.g. AMD Ryzen 5 7500F">
                </div>

                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; font-weight: 800; margin-bottom: 6px;">KATEGORI_MODULE</label>
                    <select id="modalKategori" name="kategori" required onchange="checkCategory(this.value)" style="width: 100%; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 10px; color: #fff; font-size: 0.85rem; box-sizing: border-box;">
                        <option value="Prosesor">Prosesor</option>
                        <option value="Motherboard">Motherboard</option>
                        <option value="RAM">RAM</option>
                        <option value="Storage">Storage</option>
                        <option value="PSU">PSU</option>
                        <option value="Casing">Casing</option>
                        <option value="Aksesoris">Aksesoris</option>
                        <?php foreach($existing_categories as $cat): ?>
                            <?php if(!in_array($cat, ['Prosesor', 'Motherboard', 'RAM', 'Storage', 'PSU', 'Casing', 'Aksesoris'])): ?>
                                <option value="<?= htmlspecialchars($cat); ?>"><?= htmlspecialchars($cat); ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <option value="Lainnya">++ Tambah Kategori Baru... ++</option>
                    </select>
                </div>

                <!-- CONTAINER INPUT KATEGORI BARU & TOGGLE WAJIB (Dihide secara default) -->
                <div id="newCategoryWrapper" style="margin-bottom: 12px; display: none; flex-direction: column; gap: 12px;">
                    <div>
                        <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #00f2fe; font-weight: 800; margin-bottom: 6px;">KATEGORI_BARU_TEXT</label>
                        <input type="text" id="modalKategoriBaru" name="kategori_baru" style="width: 100%; background: #06080c; border: 1px solid #00f2fe; border-radius: 8px; padding: 10px; color: #fff; font-size: 0.85rem; box-sizing: border-box;" placeholder="Masukkan nama kategori baru">
                    </div>
                    
                    <div>
                        <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #00f2fe; font-weight: 800; margin-bottom: 6px;">TIPE_KATEGORI_BARU</label>
                        <div style="display: flex; gap: 20px; align-items: center; background: rgba(6, 8, 12, 0.4); padding: 12px; border-radius: 8px; border: 1px dashed rgba(0, 242, 254, 0.2);">
                            <label style="color: #ffffff; font-size: 0.8rem; display: flex; align-items: center; gap: 8px; cursor: pointer; font-family: 'Inter', sans-serif;">
                                <input type="radio" name="is_wajib_baru" value="1" checked style="accent-color: #00f2fe;"> 
                                <span>Wajib (Core Component)</span>
                            </label>
                            <label style="color: #ffffff; font-size: 0.8rem; display: flex; align-items: center; gap: 8px; cursor: pointer; font-family: 'Inter', sans-serif;">
                                <input type="radio" name="is_wajib_baru" value="0" style="accent-color: #00f2fe;"> 
                                <span>Opsional (Supporting/Accessories)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- DUA INPUT HARGA (BELI DAN JUAL) BERDAMPINGAN -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                    <div>
                        <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; font-weight: 800; margin-bottom: 6px;">HARGA BELI (RP)</label>
                        <input type="number" id="modalHargaBeli" name="harga_beli" required style="width: 100%; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 10px; color: #fff; font-size: 0.85rem; box-sizing: border-box;" placeholder="2400000">
                    </div>
                    <div>
                        <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; font-weight: 800; margin-bottom: 6px;">HARGA JUAL (RP)</label>
                        <input type="number" id="modalHargaJual" name="harga_jual" required style="width: 100%; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 10px; color: #fff; font-size: 0.85rem; box-sizing: border-box;" placeholder="2800000">
                    </div>
                </div>

                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; font-weight: 800; margin-bottom: 6px;">STOK QUANTITY</label>
                    <input type="number" id="modalStok" name="stok" required style="width: 100%; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 10px; color: #fff; font-size: 0.85rem; box-sizing: border-box;" placeholder="15">
                </div>

                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; font-weight: 800; margin-bottom: 6px;">UPLOAD_HARDWARE_IMAGE</label>
                    <input type="file" name="gambar" accept="image/*" style="width: 100%; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 8px; color: #64748b; font-size: 0.8rem; box-sizing: border-box;">
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; font-weight: 800; margin-bottom: 6px;">DESKRIPSI_PRODUK</label>
                    <textarea id="modalDeskripsi" name="deskripsi" rows="3" style="width: 100%; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 10px; color: #fff; font-size: 0.85rem; box-sizing: border-box; font-family: 'Inter', sans-serif; resize: none;" placeholder="Tuliskan detail deskripsi spesifikasi modul hardware di sini..."></textarea>
                </div>

                <!-- SPECIFICATIONS METADATA (OPTIONAL) -->
                <div style="border-top: 1px dashed rgba(255,255,255,0.05); padding-top: 12px; margin-bottom: 20px;">
                    <span style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.7rem; color: #00f2fe; font-weight: 800; margin-bottom: 10px;">SPECIFICATIONS_METADATA (OPTIONAL)</span>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                        <div>
                            <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; margin-bottom: 4px;">SOCKET CPU</label>
                            <input type="text" id="modalSocket" name="socket_cpu" style="width: 100%; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 8px; color: #fff; font-size: 0.8rem; box-sizing: border-box;" placeholder="e.g. AM5, LGA1700">
                        </div>
                        <div>
                            <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; margin-bottom: 4px;">TIPE RAM</label>
                            <input type="text" id="modalTipeRam" name="tipe_ram" style="width: 100%; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 8px; color: #fff; font-size: 0.8rem; box-sizing: border-box;" placeholder="e.g. DDR4, DDR5">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; margin-bottom: 4px;">WATTAGE (W)</label>
                            <input type="number" id="modalWattage" name="wattage" style="width: 100%; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 8px; color: #fff; font-size: 0.8rem; box-sizing: border-box;" placeholder="e.g. 650, 750">
                        </div>
                        <div>
                            <label style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; margin-bottom: 4px;">FORM FACTOR</label>
                            <input type="text" id="modalFormFactor" name="form_factor" style="width: 100%; background: #06080c; border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 8px; color: #fff; font-size: 0.8rem; box-sizing: border-box;" placeholder="e.g. ATX, Micro-ATX">
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="closeModal()" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); color: #64748b; padding: 10px 16px; border-radius: 8px; cursor: pointer; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: 700;">BATAL</button>
                    <button type="submit" style="background: #00f2fe; border: none; color: #0b0f19; padding: 10px 16px; border-radius: 8px; cursor: pointer; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: 800; box-shadow: 0 0 10px rgba(0, 242, 254, 0.4);">SIMPAN_DATA</button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</div>

<script>
function checkCategory(value) {
    const wrapper = document.getElementById('newCategoryWrapper');
    const input = document.getElementById('modalKategoriBaru');
    if (value === 'Lainnya') {
        wrapper.style.display = 'flex';
        input.required = true;
    } else {
        wrapper.style.display = 'none';
        input.required = false;
        input.value = '';
    }
}

function openModal(type, data = null) {
    const modal = document.getElementById('crudModal');
    const title = document.getElementById('modalTitle');
    const action = document.getElementById('modalAction');
    const idField = document.getElementById('modalId');
    const namaField = document.getElementById('modalNama');
    const kategoriField = document.getElementById('modalKategori');
    const hargaBeliField = document.getElementById('modalHargaBeli');
    const hargaJualField = document.getElementById('modalHargaJual');
    const stokField = document.getElementById('modalStok');
    const deskripsiField = document.getElementById('modalDeskripsi');
    
    const socketField = document.getElementById('modalSocket');
    const ramField = document.getElementById('modalTipeRam');
    const wattField = document.getElementById('modalWattage');
    const formField = document.getElementById('modalFormFactor');

    document.getElementById('newCategoryWrapper').style.display = 'none';
    document.getElementById('modalKategoriBaru').required = false;

    modal.style.display = 'flex';

    if (type === 'add') {
        title.innerText = 'INITIALIZE_NEW_HARDWARE_MODULE';
        action.value = 'add';
        idField.value = '';
        namaField.value = '';
        kategoriField.selectedIndex = 0;
        hargaBeliField.value = '';
        hargaJualField.value = '';
        stokField.value = '';
        deskripsiField.value = '';
        socketField.value = '';
        ramField.value = '';
        wattField.value = '';
        formField.value = '';
    } else if (type === 'edit' && data) {
        title.innerText = 'UPDATE_EXISTING_MODULE_CORE';
        action.value = 'edit';
        idField.value = data.id_produk;
        namaField.value = data.nama_produk;
        hargaBeliField.value = data.harga_beli;
        hargaJualField.value = data.harga_jual;
        stokField.value = data.stok;
        deskripsiField.value = data.deskripsi || '';
        socketField.value = data.socket_cpu || '';
        ramField.value = data.tipe_ram || '';
        wattField.value = data.wattage || '';
        formField.value = data.form_factor || '';

        let match = false;
        for (let i = 0; i < kategoriField.options.length; i++) {
            if (kategoriField.options[i].value === data.kategori) {
                kategoriField.value = data.kategori;
                match = true;
                break;
            }
        }
        if (!match) {
            kategoriField.value = 'Lainnya';
            checkCategory('Lainnya');
            document.getElementById('modalKategoriBaru').value = data.kategori;
            
            // Set radio button status wajib/opsional sesuai data edit
            const isWajibRadios = document.getElementsByName('is_wajib_baru');
            if (parseInt(data.is_wajib) === 1) {
                isWajibRadios[0].checked = true;
            } else {
                isWajibRadios[1].checked = true;
            }
        }
    }
}

function closeModal() {
    document.getElementById('crudModal').style.display = 'none';
}
</script>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 5px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.01); }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(0, 242, 254, 0.1); border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(0, 242, 254, 0.3); }
    .table-row-hover:hover { background: rgba(255, 255, 255, 0.01); }
</style>