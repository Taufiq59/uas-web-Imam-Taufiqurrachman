<?php
// admin/data_supplier.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/koneksi.php';

$message = '';
$status_msg = '';

// ==========================================
// 1. ENGINE AKSI CRUD SUPPLIER (POST)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // A. TAMBAH SUPPLIER
    if (isset($_POST['action']) && $_POST['action'] === 'add_supplier') {
        $nama_supplier = trim($_POST['nama_supplier']);
        $kontak_person = trim($_POST['kontak_person']);
        $telepon       = trim($_POST['telepon']);
        $alamat        = trim($_POST['alamat']);

        if (empty($nama_supplier)) {
            $status_msg = 'error';
            $message = "VALIDATION_ERROR: Nama Supplier / Perusahaan wajib diisi.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO suppliers (nama_supplier, kontak_person, telepon, alamat) VALUES (:nama_supplier, :kontak_person, :telepon, :alamat)");
                $stmt->execute([
                    ':nama_supplier' => $nama_supplier,
                    ':kontak_person' => $kontak_person,
                    ':telepon'       => $telepon,
                    ':alamat'        => $alamat
                ]);
                $status_msg = 'success';
                $message = "SUCCESS: Vendor baru berhasil didaftarkan ke sistem.";
            } catch (PDOException $e) {
                $status_msg = 'error';
                $message = "DATABASE_ERROR: Gagal menyimpan data vendor.";
            }
        }
    }

    // B. EDIT SUPPLIER
    if (isset($_POST['action']) && $_POST['action'] === 'edit_supplier') {
        $id_supplier   = intval($_POST['id_supplier']);
        $nama_supplier = trim($_POST['nama_supplier']);
        $kontak_person = trim($_POST['kontak_person']);
        $telepon       = trim($_POST['telepon']);
        $alamat        = trim($_POST['alamat']);

        if ($id_supplier <= 0 || empty($nama_supplier)) {
            $status_msg = 'error';
            $message = "VALIDATION_ERROR: Data pembaruan tidak valid.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE suppliers SET nama_supplier = :nama_supplier, kontak_person = :kontak_person, telepon = :telepon, alamat = :alamat WHERE id_supplier = :id");
                $stmt->execute([
                    ':nama_supplier' => $nama_supplier,
                    ':kontak_person' => $kontak_person,
                    ':telepon'       => $telepon,
                    ':alamat'        => $alamat,
                    ':id'            => $id_supplier
                ]);
                $status_msg = 'success';
                $message = "SUCCESS: Manifes data vendor ID #$id_supplier berhasil diperbarui.";
            } catch (PDOException $e) {
                $status_msg = 'error';
                $message = "DATABASE_ERROR: Gagal memperbarui data.";
            }
        }
    }

    // C. HAPUS SUPPLIER
    if (isset($_POST['action']) && $_POST['action'] === 'delete_supplier') {
        $id_supplier = intval($_POST['id_supplier']);

        if ($id_supplier > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id_supplier = :id");
                $stmt->execute([':id' => $id_supplier]);
                $status_msg = 'success';
                $message = "SUCCESS: Terhapus! Kontak vendor ID #$id_supplier dicabut dari sistem.";
            } catch (PDOException $e) {
                $status_msg = 'error';
                $message = "PROTECTION_ERROR: Gagal menghapus. Vendor mungkin terkait dengan riwayat restock.";
            }
        }
    }
}

// ==========================================
// 2. RETRIEVE ALL SUPPLIERS DATA
// ==========================================
try {
    $query = $pdo->query("SELECT * FROM suppliers ORDER BY id_supplier DESC");
    $all_suppliers = $query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $all_suppliers = [];
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="dashboard-main-wrapper" style="flex-grow: 1; display: flex; flex-direction: column; min-height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; overflow-y: auto;">
    <div class="supplier-page-wrapper" style="flex: 1; padding: 25px 30px;">
    
    <!-- HEADER PANEL -->
    <div class="supplier-header">
        <h1 class="supplier-title">
            SUPPLIER DATABASE REGISTRY
        </h1>
        <p class="supplier-subtitle">
            Manajemen direktori vendor resmi, kontak perusahaan, dan asal distribusi komponen.
        </p>
    </div>

    <!-- NOTIFIKASI SYSTEM -->
    <?php if (!empty($message)): ?>
        <div class="sys-alert <?= $status_msg === 'success' ? 'alert-success' : 'alert-error'; ?>">
            <?= htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- CONTENT WRAPPER -->
    <div class="supplier-content-wrapper">
        
        <!-- FORM INPUT / EDIT SUPPLIER (KIRI) -->
        <div class="form-card">
            <h3 id="form-title" class="form-card-title">
                REGISTER NEW VENDOR
            </h3>
            
            <form id="form-supplier" action="" method="POST" style="margin:0; display:flex; flex-direction:column; gap:12px;">
                <input type="hidden" name="action" id="form-action" value="add_supplier">
                <input type="hidden" name="id_supplier" id="form-id" value="">

                <div>
                    <label class="form-label">NAMA VENDOR / PERUSAHAAN *</label>
                    <input type="text" name="nama_supplier" id="input-nama" required placeholder="Contoh: PT. Nusantara Komputindo" class="form-input">
                </div>

                <div>
                    <label class="form-label">NAMA CONTACT PERSON</label>
                    <input type="text" name="kontak_person" id="input-kontak" placeholder="Contoh: Bapak Andi" class="form-input">
                </div>

                <div>
                    <label class="form-label">NOMOR TELEPON</label>
                    <input type="text" name="telepon" id="input-telp" placeholder="Contoh: 0812XXXXXXXX" class="form-input font-orbitron">
                </div>

                <div>
                    <label class="form-label">ALAMAT OPERASIONAL VENDOR</label>
                    <textarea name="alamat" id="input-alamat" rows="3" placeholder="Alamat lengkap distributor..." class="form-input form-textarea"></textarea>
                </div>

                <div style="display:flex; gap:10px; margin-top:5px;">
                    <button type="submit" id="btn-submit" class="btn-primary-yellow">
                        SAVE REGISTRY
                    </button>
                    <button type="button" id="btn-cancel" onclick="resetFormToNormal()" class="btn-cancel-light">
                        CANCEL
                    </button>
                </div>
            </form>
        </div>

        <!-- LIST DAFTAR SUPPLIER DATA TABLE (KANAN) -->
        <div class="table-card">
            
            <!-- ENGINE FILTER ENGINE LIVE SEARCH -->
            <div class="search-box">
                <span style="margin-right: 8px; font-size: 0.85rem;">🔍</span>
                <input type="text" id="tableSearch" onkeyup="filterSupplierTable()" placeholder="Cari manifest berdasarkan Nama Vendor atau Contact Person..." class="search-input">
            </div>

            <div style="flex-grow: 1; overflow-y: auto; padding-right: 5px;" class="custom-scrollbar">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.75rem;" id="supplierTable">
                    <thead>
                        <tr class="table-head-row">
                            <th style="padding: 10px 8px; font-weight: bold; width: 5%;">ID</th>
                            <th style="padding: 10px 8px; font-weight: bold; width: 45%;">VENDOR / UTAMA</th>
                            <th style="padding: 10px 8px; font-weight: bold; width: 20%;">KONTAK</th>
                            <th style="padding: 10px 8px; font-weight: bold; width: 20%;">ALAMAT</th>
                            <th style="padding: 10px 8px; font-weight: bold; text-align: right; width: 10%;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($all_suppliers)): ?>
                            <tr class="no-data-row">
                                <td colspan="5" class="no-data-cell">
                                    NO SUPPLIERS FOUND IN REGISTRY
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($all_suppliers as $sup): ?>
                                <tr class="table-row-item">
                                    <td style="padding: 12px 8px; font-family: 'Orbitron', sans-serif;" class="text-muted-color">#<?= $sup['id_supplier']; ?></td>
                                    <td style="padding: 12px 8px;">
                                        <div style="font-weight: bold;" class="search-name text-main-color"><?= htmlspecialchars($sup['nama_supplier']); ?></div>
                                        <div style="font-size: 0.65rem; font-family: 'Orbitron', sans-serif; margin-top: 2px;" class="search-cp text-accent-yellow">CP: <?= htmlspecialchars($sup['kontak_person'] ?: '-'); ?></div>
                                    </td>
                                    <td style="padding: 12px 8px; font-family: 'Orbitron', sans-serif;">
                                        <span class="text-phone-color"><?= htmlspecialchars($sup['telepon'] ?: '-'); ?></span>
                                    </td>
                                    <td style="padding: 12px 8px; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" class="text-sub-color" title="<?= htmlspecialchars($sup['alamat']); ?>">
                                        <?= htmlspecialchars($sup['alamat'] ?: '-'); ?>
                                    </td>
                                    <td style="padding: 12px 8px; text-align: right;">
                                        <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                            <!-- Tombol Trigger Edit via JS -->
                                            <button type="button" onclick="prepareEditSupplier(<?= htmlspecialchars(json_encode($sup)); ?>)" class="btn-action-edit">[EDIT]</button>
                                            
                                            <!-- Form Hapus Langsung -->
                                            <form action="" method="POST" onsubmit="return confirm('Peringatan: Cabut registrasi supplier ini?');" style="margin:0;">
                                                <input type="hidden" name="action" value="delete_supplier">
                                                <input type="hidden" name="id_supplier" value="<?= $sup['id_supplier']; ?>">
                                                <button type="submit" class="btn-action-delete">[DROP]</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="noMatchesRow" style="display: none;">
                                <td colspan="5" class="no-data-cell">
                                    NO MATCHING SUPPLIERS FOUND
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</div>

<style>
    /* STYLING UTAMA */
    .supplier-page-wrapper {
        flex-grow: 1; 
        display: flex; 
        flex-direction: column; 
        height: calc(100vh - 70px); 
        box-sizing: border-box; 
        background: var(--bg-body, #06080c); 
        padding: 25px 30px; 
        overflow: hidden;
        transition: background-color 0.3s ease;
    }

    /* HEADER */
    .supplier-header { flex-shrink: 0; margin-bottom: 20px; }
    .supplier-title {
        color: #eab308; 
        font-family: 'Orbitron', sans-serif; 
        font-size: 1.4rem; 
        font-weight: 900; 
        margin: 0; 
        letter-spacing: 1px; 
        text-shadow: 0 0 15px rgba(234, 179, 8, 0.3);
    }
    body.light-mode .supplier-title {
        color: #a16207 !important;
        text-shadow: none !important;
    }

    .supplier-subtitle {
        color: #64748b; 
        font-size: 0.75rem; 
        font-family: 'Inter', sans-serif; 
        margin: 4px 0 0 0;
    }
    body.light-mode .supplier-subtitle { color: #475569 !important; }

    /* ALERT NOTIFIKASI */
    .sys-alert {
        padding: 10px 16px; 
        border-radius: 8px; 
        font-size: 0.75rem; 
        font-family: 'Orbitron', sans-serif; 
        font-weight: 700; 
        margin-bottom: 15px; 
        flex-shrink: 0;
    }
    .alert-success { background: rgba(16, 185, 129, 0.08); border: 1px solid #10b981; color: #10b981; }
    .alert-error { background: rgba(239, 68, 68, 0.08); border: 1px solid #ef4444; color: #ef4444; }

    body.light-mode .alert-success { background: #dcfce7 !important; border-color: #22c55e !important; color: #15803d !important; }
    body.light-mode .alert-error { background: #fee2e2 !important; border-color: #ef4444 !important; color: #b91c1c !important; }

    /* CONTENT LAYOUT */
    .supplier-content-wrapper { display: flex; gap: 25px; flex-grow: 1; overflow: hidden; width: 100%; }

    /* FORM CARD (KIRI) */
    .form-card {
        flex: 0.7; 
        background: rgba(11, 15, 25, 0.5); 
        border: 1px solid rgba(255,255,255,0.04); 
        border-radius: 14px; 
        padding: 20px; 
        display: flex; 
        flex-direction: column; 
        gap: 12px; 
        height: fit-content;
        transition: all 0.3s ease;
    }
    body.light-mode .form-card {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04) !important;
    }

    .form-card-title {
        font-family: 'Orbitron', sans-serif; 
        color: #fff; 
        font-size: 0.85rem; 
        margin: 0 0 8px 0; 
        border-bottom: 1px solid rgba(255,255,255,0.05); 
        padding-bottom: 8px; 
        letter-spacing: 0.5px;
    }
    body.light-mode .form-card-title {
        color: #0f172a !important;
        border-bottom-color: #e2e8f0 !important;
    }

    .form-label {
        font-family: 'Orbitron', sans-serif; 
        font-size: 0.65rem; 
        color: #64748b; 
        font-weight: bold; 
        display: block; 
        margin-bottom: 5px;
    }
    body.light-mode .form-label { color: #475569 !important; }

    .form-input {
        width: 100%; 
        background: #06080c; 
        border: 1px solid rgba(255,255,255,0.08); 
        border-radius: 6px; 
        color: #fff; 
        font-size: 0.75rem; 
        padding: 8px 10px; 
        box-sizing: border-box; 
        outline: none; 
        font-family: 'Inter', sans-serif;
    }
    body.light-mode .form-input {
        background: #f8fafc !important;
        border: 1px solid #cbd5e1 !important;
        color: #0f172a !important;
    }
    .form-input.font-orbitron { font-family: 'Orbitron', sans-serif; }
    .form-textarea { resize: none; }

    #form-supplier input:focus, #form-supplier textarea:focus { 
        border-color: #eab308 !important; 
        box-shadow: 0 0 8px rgba(234,179,8,0.15); 
    }
    body.light-mode #form-supplier input:focus, 
    body.light-mode #form-supplier textarea:focus {
        border-color: #ca8a04 !important;
        box-shadow: 0 0 8px rgba(202, 138, 4, 0.2) !important;
    }

    .btn-primary-yellow {
        flex: 1; 
        background: linear-gradient(135deg, #ca8a04, #eab308); 
        border: none; 
        color: #000; 
        font-family: 'Orbitron', sans-serif; 
        font-weight: 900; 
        padding: 9px 0; 
        border-radius: 6px; 
        font-size: 0.75rem; 
        cursor: pointer; 
        box-shadow: 0 4px 12px rgba(234, 179, 8, 0.15);
    }
    .btn-primary-yellow:hover { filter: brightness(1.1); box-shadow: 0 4px 15px rgba(234, 179, 8, 0.3); }

    .btn-cancel-light {
        display: none; 
        background: rgba(255,255,255,0.05); 
        border: 1px solid rgba(255,255,255,0.1); 
        color: #94a3b8; 
        font-family: 'Orbitron', sans-serif; 
        font-weight: bold; 
        padding: 9px 12px; 
        border-radius: 6px; 
        font-size: 0.75rem; 
        cursor: pointer;
    }
    body.light-mode .btn-cancel-light {
        background: #f1f5f9 !important;
        border-color: #cbd5e1 !important;
        color: #475569 !important;
    }

    /* TABLE CARD (KANAN) */
    .table-card {
        flex: 1.3; 
        background: rgba(11, 15, 25, 0.4); 
        border: 1px solid rgba(255,255,255,0.04); 
        border-radius: 14px; 
        padding: 15px; 
        display: flex; 
        flex-direction: column; 
        overflow: hidden;
    }
    body.light-mode .table-card {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04) !important;
    }

    /* SEARCH BAR */
    .search-box {
        margin-bottom: 12px; 
        display: flex; 
        background: #06080c; 
        border: 1px solid rgba(255,255,255,0.06); 
        border-radius: 8px; 
        padding: 8px 12px; 
        align-items: center;
    }
    body.light-mode .search-box {
        background: #f8fafc !important;
        border-color: #cbd5e1 !important;
    }

    .search-input {
        background: transparent; 
        border: none; 
        color: #fff; 
        font-size: 0.75rem; 
        width: 100%; 
        outline: none; 
        font-family: 'Inter', sans-serif;
    }
    body.light-mode .search-input { color: #0f172a !important; }

    /* TABEL STYLING */
    .table-head-row {
        border-bottom: 1px solid rgba(255,255,255,0.08); 
        font-family: 'Orbitron', sans-serif; 
        color: #64748b;
    }
    body.light-mode .table-head-row {
        border-bottom-color: #cbd5e1 !important;
        color: #475569 !important;
    }

    .table-row-item {
        border-bottom: 1px solid rgba(255,255,255,0.02); 
        transition: background 0.2s;
    }
    .table-row-item:hover { background: rgba(255, 255, 255, 0.02); }
    body.light-mode .table-row-item { border-bottom-color: #f1f5f9 !important; }
    body.light-mode .table-row-item:hover { background: #f8fafc !important; }

    .text-main-color { color: #ffffff; }
    body.light-mode .text-main-color { color: #0f172a !important; }

    .text-muted-color { color: #64748b; }
    body.light-mode .text-muted-color { color: #64748b !important; }

    .text-accent-yellow { color: #ca8a04; }
    body.light-mode .text-accent-yellow { color: #a16207 !important; }

    .text-phone-color { color: #38bdf8; }
    body.light-mode .text-phone-color { color: #0284c7 !important; }

    .text-sub-color { color: #94a3b8; }
    body.light-mode .text-sub-color { color: #475569 !important; }

    .no-data-cell {
        text-align: center; 
        color: #475569; 
        font-family: 'Orbitron', sans-serif; 
        padding: 40px 0;
    }
    body.light-mode .no-data-cell { color: #94a3b8 !important; }

    /* TOMBOL AKSI TABEL */
    .btn-action-edit {
        background: transparent; 
        border: none; 
        color: #eab308; 
        cursor: pointer; 
        font-family: 'Orbitron', sans-serif; 
        font-size: 0.65rem; 
        font-weight: bold;
    }
    body.light-mode .btn-action-edit { color: #ca8a04 !important; }

    .btn-action-delete {
        background: transparent; 
        border: none; 
        color: #ef4444; 
        cursor: pointer; 
        font-family: 'Orbitron', sans-serif; 
        font-size: 0.65rem; 
        font-weight: bold;
    }
    body.light-mode .btn-action-delete { color: #dc2626 !important; }

    /* SCROLLBAR CUSTOM */
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.01); }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(234, 179, 8, 0.1); border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(234, 179, 8, 0.3); }

    body.light-mode .custom-scrollbar::-webkit-scrollbar-track { background: rgba(0, 0, 0, 0.02); }
    body.light-mode .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(202, 138, 4, 0.2); }
    body.light-mode .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(202, 138, 4, 0.4); }
</style>

<!-- ==========================================
// 3. ENGINE JAVASCRIPT BINDING & LIVE FILTER
// ========================================== -->
<script>
function filterSupplierTable() {
    const input = document.getElementById("tableSearch");
    const filter = input.value.toUpperCase();
    const table = document.getElementById("supplierTable");
    const tr = table.getElementsByClassName("table-row-item");
    const noMatchesRow = document.getElementById("noMatchesRow");
    let hasMatches = false;

    for (let i = 0; i < tr.length; i++) {
        const nameDiv = tr[i].getElementsByClassName("search-name")[0];
        const cpDiv = tr[i].getElementsByClassName("search-cp")[0];
        
        if (nameDiv || cpDiv) {
            const txtValueName = nameDiv.textContent || nameDiv.innerText;
            const txtValueCp = cpDiv.textContent || cpDiv.innerText;
            
            if (txtValueName.toUpperCase().indexOf(filter) > -1 || txtValueCp.toUpperCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
                hasMatches = true;
            } else {
                tr[i].style.display = "none";
            }
        }
    }

    if(noMatchesRow) {
        noMatchesRow.style.display = (tr.length > 0 && !hasMatches) ? "" : "none";
    }
}

function prepareEditSupplier(dataObj) {
    // Ubah status form ke Mode Edit
    document.getElementById('form-title').innerText = `MODIFY_REGISTRY_ID #${dataObj.id_supplier}`;
    document.getElementById('form-action').value = 'edit_supplier';
    document.getElementById('form-id').value = dataObj.id_supplier;
    
    // Lempar data ke Input Form
    document.getElementById('input-nama').value = dataObj.nama_supplier;
    document.getElementById('input-kontak').value = dataObj.kontak_person ? dataObj.kontak_person : '';
    document.getElementById('input-telp').value = dataObj.telepon ? dataObj.telepon : '';
    document.getElementById('input-alamat').value = dataObj.alamat ? dataObj.alamat : '';
    
    // Munculkan tombol cancel modifikasi
    document.getElementById('btn-cancel').style.display = 'inline-block';
    document.getElementById('btn-submit').innerText = 'UPDATE_REGISTRY';
    document.getElementById('form-supplier').scrollIntoView({ behavior: 'smooth' });
}

function resetFormToNormal() {
    // Kembalikan form ke keadaan default tambah data
    document.getElementById('form-title').innerText = 'REGISTER_NEW_VENDOR';
    document.getElementById('form-action').value = 'add_supplier';
    document.getElementById('form-id').value = '';
    
    document.getElementById('form-supplier').reset();
    
    document.getElementById('btn-cancel').style.display = 'none';
    </div>
    <?php include '../includes/footer.php'; ?>
 </main>
</script>