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

<!-- KONTAINER UTAMA DENGAN VARIABEL CSS UNTUK SUPPORT DARK & LIGHT MODE -->
<div class="page-container">
    <div class="page-content">
        
        <!-- BARIS UTAMA: JUDUL & TOMBOL TAMBAH -->
        <div class="header-action-row">
            <div>
                <h1 class="page-title">MANAJEMEN DATABASE PRODUK</h1>
                <p class="page-subtitle">Terminal sinkronisasi database untuk komponen PC Mainframe.</p>
            </div>
            <button onclick="openModal('add')" class="btn-primary-accent">
                + TAMBAH KOMPONEN
            </button>
        </div>

        <!-- BARIS PANEL FILTER & PENCARIAN -->
        <div class="filter-card">
            <form action="" method="GET" class="filter-form">
                <div class="filter-group flex-grow-1">
                    <label class="input-label">SEARCH KEYWORD</label>
                    <div class="input-box">
                        <input type="text" name="search" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" placeholder="Cari nama komponen, spesifikasi socket, atau deskripsi..." class="custom-input">
                    </div>
                </div>

                <div class="filter-group width-select">
                    <label class="input-label">FILTER CATEGORY</label>
                    <select name="filter_kategori" class="custom-select">
                        <option value="">-- SEMUA KATEGORI --</option>
                        <?php foreach($existing_categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat); ?>" <?= (isset($_GET['filter_kategori']) && $_GET['filter_kategori'] === $cat) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-buttons">
                    <button type="submit" class="btn-scan">SCAN SYSTEM</button>
                    <?php if(isset($_GET['search']) || isset($_GET['filter_kategori'])): ?>
                        <a href="manajemen_produk.php" class="btn-reset">RESET</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- NOTIFIKASI SYSTEM -->
        <?php if (!empty($message)): ?>
            <div class="alert-box <?= $status === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- BOX TABEL UTAMA -->
        <div class="table-card">
            <div class="table-wrapper custom-scrollbar">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th style="width: 60px; text-align: center;">FOTO</th>
                            <th>NAMA KOMPONEN HARDWARE</th>
                            <th style="width: 110px;">KATEGORI</th>
                            <th style="width: 80px; text-align: center;">STATUS</th>
                            <th style="width: 150px;">SPESIFIKASI</th>
                            <th style="width: 120px;">HARGA BELI</th>
                            <th style="width: 120px;">HARGA JUAL</th>
                            <th style="width: 60px; text-align: center;">STOK</th>
                            <th style="width: 120px; text-align: center;">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($list_produk)): ?>
                            <tr>
                                <td colspan="10" class="empty-table-msg">NO DATA FOUND: Manifes hardware tidak ditemukan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($list_produk as $row): ?>
                                <tr class="table-row-hover">
                                    <td class="col-id">#<?= $row['id_produk']; ?></td>
                                    <td style="text-align: center;">
                                        <img src="<?= $target_dir . htmlspecialchars($row['gambar']); ?>" onerror="this.src='<?= $target_dir; ?>default.png'" class="product-img">
                                    </td>
                                    <td>
                                        <div class="product-name"><?= htmlspecialchars($row['nama_produk']); ?></div>
                                        <div class="product-desc">
                                            <?= htmlspecialchars($row['deskripsi'] ?? 'Tanpa deskripsi.'); ?>
                                        </div>
                                    </td>
                                    <td><span class="badge-category"><?= htmlspecialchars($row['kategori']); ?></span></td>
                                    
                                    <!-- Status Wajib / Opsional -->
                                    <td style="text-align: center;">
                                        <?php if ($row['is_wajib'] == 1): ?>
                                            <span class="badge-status badge-wajib">WAJIB</span>
                                        <?php else: ?>
                                            <span class="badge-status badge-opsional">OPSIONAL</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="col-spec">
                                        <?php 
                                            $specs = [];
                                            if(!empty($row['socket_cpu'])) $specs[] = "Socket: ".$row['socket_cpu'];
                                            if(!empty($row['tipe_ram'])) $specs[] = "RAM: ".$row['tipe_ram'];
                                            if(!empty($row['wattage'])) $specs[] = $row['wattage']."W";
                                            if(!empty($row['form_factor'])) $specs[] = $row['form_factor'];
                                            echo !empty($specs) ? implode(' | ', $specs) : '-';
                                        ?>
                                    </td>
                                    <td class="col-harga-beli">Rp <?= number_format($row['harga_beli'], 0, ',', '.'); ?></td>
                                    <td class="col-harga-jual">Rp <?= number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                                    <td class="col-stok <?= $row['stok'] <= 3 ? 'stok-low' : 'stok-normal'; ?>"><?= $row['stok']; ?></td>
                                    <td style="text-align: center;">
                                        <div class="action-btn-group">
                                            <button onclick="openModal('edit', <?= htmlspecialchars(json_encode($row)); ?>)" class="btn-action-edit">EDIT</button>
                                            <form action="" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus komponen ini?');" style="display:inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id_produk" value="<?= $row['id_produk']; ?>">
                                                <button type="submit" class="btn-action-delete">HAPUS</button>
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
    <div id="crudModal" class="modal-backdrop">
        <div class="modal-card custom-scrollbar">
            <h3 id="modalTitle" class="modal-title">NEW HARDWARE MODULE</h3>
            
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" id="modalAction" name="action" value="add">
                <input type="hidden" id="modalId" name="id_produk" value="">

                <div class="form-group">
                    <label class="input-label">NAMA KOMPONEN</label>
                    <input type="text" id="modalNama" name="nama_produk" required class="custom-input" placeholder="e.g. AMD Ryzen 5 7500F">
                </div>

                <div class="form-group">
                    <label class="input-label">KATEGORI MODULE</label>
                    <select id="modalKategori" name="kategori" required onchange="checkCategory(this.value)" class="custom-select">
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

                <!-- CONTAINER INPUT KATEGORI BARU & TOGGLE WAJIB -->
                <div id="newCategoryWrapper" class="new-category-box">
                    <div>
                        <label class="input-label highlight-label">KATEGORI BARU TEXT</label>
                        <input type="text" id="modalKategoriBaru" name="kategori_baru" class="custom-input highlight-border" placeholder="Masukkan nama kategori baru">
                    </div>
                    
                    <div>
                        <label class="input-label highlight-label">TIPE KATEGORI BARU</label>
                        <div class="radio-group-box">
                            <label class="radio-label">
                                <input type="radio" name="is_wajib_baru" value="1" checked class="custom-radio"> 
                                <span>Wajib (Core Component)</span>
                            </label>
                            <label class="radio-label">
                                <input type="radio" name="is_wajib_baru" value="0" class="custom-radio"> 
                                <span>Opsional (Supporting/Accessories)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- DUA INPUT HARGA BERDAMPINGAN -->
                <div class="grid-2-col">
                    <div>
                        <label class="input-label">HARGA BELI (RP)</label>
                        <input type="number" id="modalHargaBeli" name="harga_beli" required class="custom-input" placeholder="2400000">
                    </div>
                    <div>
                        <label class="input-label">HARGA JUAL (RP)</label>
                        <input type="number" id="modalHargaJual" name="harga_jual" required class="custom-input" placeholder="2800000">
                    </div>
                </div>

                <div class="form-group">
                    <label class="input-label">STOK QUANTITY</label>
                    <input type="number" id="modalStok" name="stok" required class="custom-input" placeholder="15">
                </div>

                <div class="form-group">
                    <label class="input-label">UPLOAD HARDWARE IMAGE</label>
                    <input type="file" name="gambar" accept="image/*" class="custom-file-input">
                </div>

                <div class="form-group">
                    <label class="input-label">DESKRIPSI PRODUK</label>
                    <textarea id="modalDeskripsi" name="deskripsi" rows="3" class="custom-textarea" placeholder="Tuliskan detail deskripsi spesifikasi modul hardware di sini..."></textarea>
                </div>

                <!-- SPECIFICATIONS METADATA (OPTIONAL) -->
                <div class="metadata-section">
                    <span class="metadata-title">SPECIFICATIONS METADATA (OPTIONAL)</span>
                    
                    <div class="grid-2-col" style="margin-bottom: 12px;">
                        <div>
                            <label class="input-label">SOCKET CPU</label>
                            <input type="text" id="modalSocket" name="socket_cpu" class="custom-input" placeholder="e.g. AM5, LGA1700">
                        </div>
                        <div>
                            <label class="input-label">TIPE RAM</label>
                            <input type="text" id="modalTipeRam" name="tipe_ram" class="custom-input" placeholder="e.g. DDR4, DDR5">
                        </div>
                    </div>

                    <div class="grid-2-col">
                        <div>
                            <label class="input-label">WATTAGE (W)</label>
                            <input type="number" id="modalWattage" name="wattage" class="custom-input" placeholder="e.g. 650, 750">
                        </div>
                        <div>
                            <label class="input-label">FORM FACTOR</label>
                            <input type="text" id="modalFormFactor" name="form_factor" class="custom-input" placeholder="e.g. ATX, Micro-ATX">
                        </div>
                    </div>
                </div>

                <div class="modal-footer-btns">
                    <button type="button" onclick="closeModal()" class="btn-cancel">BATAL</button>
                    <button type="submit" class="btn-save">SIMPAN DATA</button>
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
        title.innerText = 'NEW ARDWARE MODULE';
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
        title.innerText = 'UPDATEEXISTING MODULE';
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
            
            const isWajibRadios = document.getElementsByName('is wajib baru');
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
    /* ==========================================
       CSS STYLING & VARIABLE LIGHT/DARK MODE 
       ========================================== */
    
    /* Variable Default (Dark Mode) */
    :root {
        --bg-primary: #06080c;
        --bg-card: rgba(11, 15, 25, 0.6);
        --bg-input: #06080c;
        --border-color: rgba(255, 255, 255, 0.08);
        --accent-color: #00f2fe;
        --text-primary: #ffffff;
        --text-muted: #64748b;
        --text-sub: #94a3b8;
        --table-header-color: #475569;
        --btn-text: #0b0f19;
        --row-hover: rgba(255, 255, 255, 0.02);
        --modal-bg: #0b0f19;
    }

    /* Override untuk Light Mode */
    body.light-mode {
        --bg-primary: #f8fafc !important;
        --bg-card: #ffffff !important;
        --bg-input: #f1f5f9 !important;
        --border-color: #cbd5e1 !important;
        --accent-color: #0284c7 !important;
        --text-primary: #0f172a !important;
        --text-muted: #334155 !important;
        --text-sub: #475569 !important;
        --table-header-color: #1e293b !important;
        --btn-text: #ffffff !important;
        --row-hover: #f1f5f9 !important;
        --modal-bg: #ffffff !important;
    }

    /* Container Layout */
    .page-container {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        height: calc(100vh - 70px);
        justify-content: space-between;
        box-sizing: border-box;
        background: var(--bg-primary);
        overflow: hidden;
        transition: background 0.3s ease;
    }

    .page-content {
        padding: 20px 30px 10px 30px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        gap: 15px;
        overflow: hidden;
    }

    .header-action-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-shrink: 0;
    }

    .page-title {
        color: var(--accent-color);
        font-family: 'Orbitron', sans-serif;
        font-size: 1.4rem;
        font-weight: 900;
        margin: 0;
        letter-spacing: 1px;
    }

    .page-subtitle {
        color: var(--text-muted);
        font-size: 0.75rem;
        margin-top: 4px;
        font-family: 'Inter', sans-serif;
        margin-bottom: 0;
    }

    .btn-primary-accent {
        background: var(--accent-color);
        color: var(--btn-text);
        font-family: 'Orbitron', sans-serif;
        font-size: 0.75rem;
        font-weight: 800;
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        box-shadow: 0 0 12px rgba(0, 242, 254, 0.2);
        transition: all 0.3s ease;
    }

    /* Filter Panel */
    .filter-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        padding: 12px 20px;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(0,0,0,0.02);
    }

    .filter-form {
        display: flex;
        gap: 15px;
        align-items: center;
        flex-wrap: wrap;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .flex-grow-1 { flex-grow: 1; min-width: 250px; }
    .width-select { width: 220px; }

    .input-label {
        font-family: 'Orbitron', sans-serif;
        font-size: 0.6rem;
        color: var(--text-muted);
        font-weight: bold;
        letter-spacing: 0.5px;
    }

    .input-box {
        display: flex;
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 8px 12px;
    }

    .custom-input, .custom-select, .custom-textarea {
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 8px 12px;
        color: var(--text-primary);
        font-size: 0.8rem;
        outline: none;
        font-family: 'Inter', sans-serif;
        width: 100%;
        box-sizing: border-box;
    }

    .custom-textarea {
        resize: none;
    }

    .filter-buttons {
        display: flex;
        gap: 8px;
        align-self: flex-end;
        margin-bottom: 2px;
    }

    .btn-scan {
        background: rgba(2, 132, 199, 0.1);
        border: 1px solid var(--accent-color);
        color: var(--accent-color);
        padding: 8px 20px;
        border-radius: 8px;
        font-family: 'Orbitron', sans-serif;
        font-size: 0.75rem;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-reset {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        color: var(--text-muted);
        padding: 8px 14px;
        border-radius: 8px;
        font-family: 'Orbitron', sans-serif;
        font-size: 0.75rem;
        font-weight: bold;
        text-decoration: none;
        text-align: center;
        line-height: 1.2;
    }

    /* Alerts */
    .alert-box {
        padding: 10px 16px;
        border-radius: 8px;
        font-size: 0.75rem;
        font-family: 'Orbitron', sans-serif;
        font-weight: 700;
        flex-shrink: 0;
    }

    .alert-success { background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; color: #10b981; }
    .alert-error { background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #ef4444; }

    /* Table Component */
    .table-card {
        background: var(--bg-card);
        border-radius: 16px;
        border: 1px solid var(--border-color);
        padding: 20px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
        overflow: hidden;
        backdrop-filter: blur(10px);
    }

    .table-wrapper {
        flex-grow: 1;
        overflow-y: auto;
    }

    .custom-table {
        width: 100%;
        border-collapse: collapse;
        font-family: 'Inter', sans-serif;
        font-size: 0.85rem;
        text-align: left;
    }

    .custom-table thead tr {
        border-bottom: 1px solid var(--border-color);
        font-family: 'Orbitron', sans-serif;
        font-size: 0.65rem;
        color: var(--table-header-color);
        letter-spacing: 0.5px;
    }

    .custom-table th {
        padding: 12px 10px;
    }

    .custom-table td {
        padding: 12px 10px;
        border-bottom: 1px solid var(--border-color);
        color: var(--text-primary);
    }

    .table-row-hover:hover {
        background: var(--row-hover);
    }

    .empty-table-msg {
        text-align: center;
        padding: 30px;
        color: var(--text-muted);
        font-family: 'Orbitron', sans-serif;
        font-size: 0.75rem;
    }

    .col-id {
        font-weight: 700;
        color: var(--text-muted);
        font-family: 'Orbitron', sans-serif;
    }

    .product-img {
        width: 38px;
        height: 38px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid var(--border-color);
    }

    .product-name {
        font-weight: 600;
        color: var(--text-primary);
    }

    .product-desc {
        font-size: 0.7rem;
        color: var(--text-muted);
        font-weight: normal;
        margin-top: 2px;
        max-width: 260px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* Badges */
    .badge-category {
        background: rgba(157, 78, 221, 0.1);
        border: 1px solid rgba(157, 78, 221, 0.3);
        color: #9d4edd;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 0.7rem;
        font-weight: bold;
        font-family: 'Orbitron', sans-serif;
    }

    body.light-mode .badge-category {
        background: rgba(126, 34, 206, 0.1);
        border-color: #7e22ce;
        color: #7e22ce;
    }

    .badge-status {
        padding: 2px 6px;
        border-radius: 4px;
        font-size: 0.65rem;
        font-weight: bold;
        font-family: 'Inter', sans-serif;
    }

    .badge-wajib { background: rgba(244, 63, 94, 0.1); border: 1px solid rgba(244, 63, 94, 0.3); color: #f43f5e; }
    .badge-opsional { background: rgba(0, 242, 254, 0.1); border: 1px solid var(--accent-color); color: var(--accent-color); }

    .col-spec { font-size: 0.75rem; color: var(--text-sub); }
    .col-harga-beli { font-weight: 600; color: var(--text-sub); font-family: 'Orbitron', sans-serif; }
    .col-harga-jual { font-weight: 700; color: var(--accent-color); font-family: 'Orbitron', sans-serif; }

    .col-stok { font-weight: bold; text-align: center; }
    .stok-low { color: #ef4444; }
    .stok-normal { color: #10b981; }

    .action-btn-group { display: flex; gap: 6px; justify-content: center; }

    .btn-action-edit {
        background: rgba(56, 189, 248, 0.08);
        border: 1px solid rgba(56, 189, 248, 0.3);
        color: #0284c7;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.7rem;
        cursor: pointer;
        font-family: 'Orbitron', sans-serif;
        font-weight: 700;
    }

    .btn-action-delete {
        background: rgba(239, 68, 68, 0.08);
        border: 1px solid rgba(239, 68, 68, 0.3);
        color: #ef4444;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.7rem;
        cursor: pointer;
        font-family: 'Orbitron', sans-serif;
        font-weight: 700;
    }

    /* Modal Styling */
    .modal-backdrop {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(5px);
        z-index: 9999;
        justify-content: center;
        align-items: center;
    }

    .modal-card {
        background: var(--modal-bg);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        width: 100%;
        max-width: 520px;
        padding: 25px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        max-height: 90vh;
        overflow-y: auto;
    }

    .modal-title {
        color: var(--text-primary);
        font-family: 'Orbitron', sans-serif;
        font-size: 1.1rem;
        margin-top: 0;
        margin-bottom: 20px;
        letter-spacing: 1px;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 10px;
    }

    .form-group { margin-bottom: 12px; }

    .new-category-box {
        margin-bottom: 12px;
        display: none;
        flex-direction: column;
        gap: 12px;
    }

    .highlight-label { color: var(--accent-color); }
    .highlight-border { border-color: var(--accent-color); }

    .radio-group-box {
        display: flex;
        gap: 20px;
        align-items: center;
        background: var(--bg-input);
        padding: 12px;
        border-radius: 8px;
        border: 1px dashed var(--border-color);
    }

    .radio-label {
        color: var(--text-primary);
        font-size: 0.8rem;
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        font-family: 'Inter', sans-serif;
    }

    .custom-radio { accent-color: var(--accent-color); }
    .grid-2-col { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

    .custom-file-input {
        width: 100%;
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 8px;
        color: var(--text-muted);
        font-size: 0.8rem;
        box-sizing: border-box;
    }

    .metadata-section {
        border-top: 1px dashed var(--border-color);
        padding-top: 12px;
        margin-bottom: 20px;
    }

    .metadata-title {
        display: block;
        font-family: 'Orbitron', sans-serif;
        font-size: 0.7rem;
        color: var(--accent-color);
        font-weight: 800;
        margin-bottom: 10px;
    }

    .modal-footer-btns {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
    }

    .btn-cancel {
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        color: var(--text-muted);
        padding: 10px 16px;
        border-radius: 8px;
        cursor: pointer;
        font-family: 'Orbitron', sans-serif;
        font-size: 0.75rem;
        font-weight: 700;
    }

    .btn-save {
        background: var(--accent-color);
        border: none;
        color: var(--btn-text);
        padding: 10px 16px;
        border-radius: 8px;
        cursor: pointer;
        font-family: 'Orbitron', sans-serif;
        font-size: 0.75rem;
        font-weight: 800;
        box-shadow: 0 0 10px rgba(0, 242, 254, 0.2);
    }

    /* Scrollbar */
    .custom-scrollbar::-webkit-scrollbar { width: 5px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: var(--accent-color); border-radius: 10px; opacity: 0.5; }
</style>