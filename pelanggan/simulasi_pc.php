<?php
// pelanggan/simulasi_pc.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pelanggan') {
    header("Location: ../index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "toko_komputer");
if ($conn->connect_error) {
    die("Gagal terhubung ke database: " . $conn->connect_error);
}

// Aksi Eksekusi Hasil Simulasi Dinamis ke Keranjang Belanja
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'export_simulasi') {
    if (!isset($_SESSION['keranjang'])) {
        $_SESSION['keranjang'] = [];
    }
    
    // Ambil seluruh komponen (baik yang wajib dari select default, maupun opsional dinamis)
    if (isset($_POST['komponen']) && is_array($_POST['komponen'])) {
        foreach ($_POST['komponen'] as $id_prod) {
            if (!empty($id_prod)) {
                $id_prod = intval($id_prod);
                if (isset($_SESSION['keranjang'][$id_prod])) {
                    $_SESSION['keranjang'][$id_prod]++;
                } else {
                    $_SESSION['keranjang'][$id_prod] = 1;
                }
            }
        }
    }
    header("Location: keranjang.php");
    exit();
}

// 1. Ambil data produk aktif untuk di-render ke Javascript Object
$all_products = [];
$res_all = $conn->query("SELECT * FROM products WHERE stok > 0");
while($r = $res_all->fetch_assoc()) {
    $all_products[$r['id_produk']] = $r;
}

// 2. Kelompokkan kategori secara dinamis berdasarkan flag is_wajib
$kategori_wajib = [];
$kategori_opsional = [];

// Query aman yang mengambil kategori unik aktif
$res_kat = $conn->query("SELECT kategori, MAX(is_wajib) as is_wajib FROM products WHERE stok > 0 GROUP BY kategori ORDER BY is_wajib DESC, kategori ASC");
while($k = $res_kat->fetch_assoc()) {
    if($k['is_wajib'] == 1) {
        $kategori_wajib[] = $k['kategori'];
    } else {
        $kategori_opsional[] = $k['kategori'];
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div style="flex-grow: 1; display: flex; flex-direction: column; min-height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; overflow-y: auto;">
    <div style="padding: 25px 30px; display: flex; flex-direction: column; gap: 25px;">
        
        <div>
            <h1 style="color: #ffffff; font-family: 'Orbitron', sans-serif; font-size: 1.6rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 15px rgba(0, 242, 254, 0.3);">
                SIMULASI BUILD PC
            </h1>
            <p style="color: #64748b; font-size: 0.85rem; margin-top: 4px; font-family: 'Inter', sans-serif; margin-bottom: 0;">
                Sistem perakitan PC otomatis. Anda dapat menambahkan slot komponen pendukung/opsional (seperti VGA, Storage, atau Aksesoris) lebih dari satu secara fleksibel.
            </p>
        </div>

        <div style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 25px; align-items: start;">
            
            <!-- FORM DYNAMIC SLOTS -->
            <form method="POST" action="" style="display: flex; flex-direction: column; gap: 25px;">
                <input type="hidden" name="action" value="export_simulasi">

                <!-- PANEL 1: KOMPONEN UTAMA (WAJIB) -->
                <div class="section-group-box">
                    <div class="group-title"><i class="fa-solid fa-layer-group"></i> 1. KOMPONEN INTI PC (WAJIB)</div>
                    <div style="display: flex; flex-direction: column; gap: 15px; margin-top: 15px;">
                        <?php foreach($kategori_wajib as $index => $kat): ?>
                            <div class="simulasi-row" data-wajib="1" data-kategori="<?= htmlspecialchars($kat); ?>">
                                <div class="slot-badge"><span class="badge-req">WAJIB</span> SLOT <?= str_pad($index+1, 2, '0', STR_PAD_LEFT); ?>: <?= strtoupper($kat); ?></div>
                                <div style="display: flex; gap: 15px; align-items: center; margin-top: 10px;">
                                    <div class="preview-img-box">
                                        <img id="img_<?= md5($kat); ?>" src="../assets/images/produk/default.png" alt="Preview">
                                    </div>
                                    <div style="flex-grow: 1;">
                                        <select name="komponen[<?= htmlspecialchars($kat); ?>]" id="select_<?= md5($kat); ?>" class="cyber-select dynamic-select" data-kategori="<?= htmlspecialchars($kat); ?>" onchange="refreshEngine('<?= md5($kat); ?>', '<?= htmlspecialchars($kat); ?>')">
                                            <option value="">-- Pilih <?= htmlspecialchars($kat); ?> --</option>
                                            <?php 
                                            foreach($all_products as $prod) {
                                                if($prod['kategori'] === $kat) {
                                                    echo "<option value='{$prod['id_produk']}'>".htmlspecialchars($prod['nama_produk'])."</option>";
                                                }
                                            }
                                            ?>
                                        </select>
                                        <div id="meta_<?= md5($kat); ?>" class="meta-info-text">Spesifikasi: -</div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- PANEL 2: KOMPONEN PENDUKUNG & AKSESORIS (MUTABLE / DINAMIS) -->
                <div class="section-group-box">
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
                        <div class="group-title" style="color: #00f2fe; border: none; padding: 0;"><i class="fa-solid fa-puzzle-piece"></i> 2. MODUL PENDUKUNG & AKSESORIS (OPSIONAL MULTI-SLOT)</div>
                    </div>
                    
                    <!-- Container untuk Slot Opsional Dinamis -->
                    <div id="optional_container" style="display: flex; flex-direction: column; gap: 15px; margin-top: 15px;">
                        <!-- Baris opsional akan dirender melalui JavaScript agar pengguna bisa tambah sesuka hati -->
                    </div>

                    <!-- Pilihan Menambahkan Kategori Opsional -->
                    <div style="margin-top: 20px; display: flex; gap: 10px; background: rgba(6, 8, 12, 0.4); padding: 12px; border-radius: 8px; border: 1px dashed rgba(0, 242, 254, 0.2);">
                        <div style="flex-grow: 1;">
                            <select id="add_kategori_select" class="cyber-select" style="border-color: rgba(0, 242, 254, 0.3);">
                                <option value="">-- Pilih Kategori untuk Ditambahkan --</option>
                                <?php foreach($kategori_opsional as $kat_opt): ?>
                                    <option value="<?= htmlspecialchars($kat_opt); ?>"><?= strtoupper($kat_opt); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="button" onclick="addOptionalRow()" class="cyber-btn-add">
                            <i class="fa-solid fa-plus-circle"></i> Tambah Slot
                        </button>
                    </div>
                </div>

                <button type="submit" id="btn_submit_simulasi" class="cyber-btn-submit" disabled>
                    <i class="fa-solid fa-cart-plus"></i> Pindahkan Seluruh Rakitan Ke Keranjang
                </button>
            </form>

            <!-- DIAGNOSTIC BAR KANAN -->
            <div style="background: #0b111e; border: 1px solid rgba(0, 242, 254, 0.15); border-radius: 16px; padding: 25px; display: flex; flex-direction: column; gap: 20px; position: sticky; top: 20px;">
                <h3 style="color: #ffffff; font-family: 'Orbitron'; margin: 0; font-size: 1.05rem; letter-spacing: 0.5px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 12px;">
                    <i class="fa-solid fa-gauge-high" style="color:#00f2fe;"></i> LIVE MONITOR
                </h3>
                
                <div id="diagnostic_box" class="diag-card default">
                    <div style="font-size: 1.2rem;" id="diag_icon"><i class="fa-solid fa-circle-info"></i></div>
                    <div>
                        <div style="font-weight: 700; font-size: 0.85rem;" id="diag_title">Menunggu Komponen Utama</div>
                        <div style="font-size: 0.75rem; margin-top: 2px; opacity: 0.7;" id="diag_desc">Seluruh Komponen Utama (Wajib) harus dipilih agar PC fungsional sebelum diekspor ke keranjang belanja.</div>
                    </div>
                </div>

                <div style="background: rgba(6, 8, 12, 0.6); padding: 15px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.02);">
                    <span style="color: #475569; font-size: 0.65rem; font-family: 'Orbitron'; display: block;">TOTAL ACCUMULATED ESTIMATE</span>
                    <span id="total_harga_simulasi" style="color: #00f2fe; font-size: 1.5rem; font-weight: 800; font-family: 'Orbitron'; text-shadow: 0 0 10px rgba(0,242,254,0.2);">
                        Rp 0
                    </span>
                </div>
            </div>

        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</div>

<script>
    const dbProduk = <?= json_encode($all_products); ?>;
    let optionalRowCounter = 0;

    // Tambah slot opsional baru secara tak terbatas (bisa multi VGA, multi storage, dsb)
    function addOptionalRow() {
        const katSelect = document.getElementById('add_kategori_select');
        const kategori = katSelect.value;
        if (!kategori) {
            alert('Silakan pilih kategori terlebih dahulu!');
            return;
        }

        optionalRowCounter++;
        const uniqueId = 'opt_' + optionalRowCounter;
        const container = document.getElementById('optional_container');

        // Filter produk yang sesuai dengan kategori yang dipilih
        let optionsHtml = `<option value="">-- Lewati / Pilih ${kategori} --</option>`;
        for (const [id, prod] of Object.entries(dbProduk)) {
            if (prod.kategori === kategori) {
                optionsHtml += `<option value="${prod.id_produk}">${prod.nama_produk}</option>`;
            }
        }

        const rowHtml = `
            <div class="simulasi-row dynamic-optional-row" id="row_${uniqueId}" data-wajib="0" data-kategori="${kategori}">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div class="slot-badge" style="color: #00f2fe;">
                        <span class="badge-opt">OPSIONAL</span> SLOT: ${kategori.toUpperCase()}
                    </div>
                    <button type="button" onclick="removeOptionalRow('${uniqueId}')" class="btn-delete-row" title="Hapus Slot">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
                <div style="display: flex; gap: 15px; align-items: center; margin-top: 10px;">
                    <div class="preview-img-box">
                        <img id="img_${uniqueId}" src="../assets/images/produk/default.png" alt="Preview">
                    </div>
                    <div style="flex-grow: 1;">
                        <select name="komponen[]" id="select_${uniqueId}" class="cyber-select dynamic-select" data-kategori="${kategori}" onchange="refreshEngine('${uniqueId}', '${kategori}')">
                            ${optionsHtml}
                        </select>
                        <div id="meta_${uniqueId}" class="meta-info-text">Spesifikasi: -</div>
                    </div>
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', rowHtml);
        katSelect.value = ""; // Reset dropdown pilihan kategori
        refreshEngine(uniqueId, kategori);
    }

    function removeOptionalRow(uniqueId) {
        const row = document.getElementById('row_' + uniqueId);
        if (row) {
            row.remove();
            refreshEngine(null, null); // Hitung ulang kecocokan & total harga
        }
    }

    function refreshEngine(uniqueId, kategoriAsli) {
        // 1. Render data visual baris pembuat perubahan (jika dipanggil dari row tertentu)
        if(uniqueId) {
            const selectEl = document.getElementById('select_' + uniqueId);
            const imgEl = document.getElementById('img_' + uniqueId);
            const metaEl = document.getElementById('meta_' + uniqueId);
            const val = selectEl.value;

            if(val && dbProduk[val]) {
                imgEl.src = "../assets/images/produk/" + dbProduk[val].gambar;
                let metaTxt = "Harga: Rp " + parseInt(dbProduk[val].harga_jual).toLocaleString('id-ID');
                if(dbProduk[val].socket_cpu) metaTxt += " | Socket: " + dbProduk[val].socket_cpu;
                if(dbProduk[val].tipe_ram) metaTxt += " | RAM: " + dbProduk[val].tipe_ram;
                metaEl.innerText = metaTxt;
            } else {
                imgEl.src = "../assets/images/produk/default.png";
                metaEl.innerText = "Spesifikasi: -";
            }
        }

        // 2. Evaluasi Menyeluruh Terhadap Seluruh Dropdown Terpilih
        const allSelects = document.querySelectorAll('.dynamic-select');
        let totalHarga = 0;
        let adaKosongWajib = false;
        
        let selectedSocketCpu = null;
        let selectedSocketMobo = null;
        let selectedRamMobo = null;
        let selectedRamType = null;

        allSelects.forEach(sel => {
            const pVal = sel.value;
            const parentRow = sel.closest('.simulasi-row');
            const isWajibRow = parentRow.getAttribute('data-wajib') === '1';
            
            if (pVal && dbProduk[pVal]) {
                totalHarga += parseInt(dbProduk[pVal].harga_jual);
                
                // Ambil parameter arsitektur untuk pencocokan hardware
                if(dbProduk[pVal].kategori === 'Prosesor') selectedSocketCpu = dbProduk[pVal].socket_cpu;
                if(dbProduk[pVal].kategori === 'Motherboard') {
                    selectedSocketMobo = dbProduk[pVal].socket_cpu;
                    selectedRamMobo = dbProduk[pVal].tipe_ram;
                }
                if(dbProduk[pVal].kategori === 'RAM') selectedRamType = dbProduk[pVal].tipe_ram;
            } else {
                if(isWajibRow) {
                    adaKosongWajib = true; 
                }
            }
        });

        // Format total harga ke rupiah
        document.getElementById('total_harga_simulasi').innerText = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(totalHarga);

        // 3. Algoritma Validasi Kecocokan Rakitan PC
        const diagBox = document.getElementById('diagnostic_box');
        const diagIcon = document.getElementById('diag_icon');
        const diagTitle = document.getElementById('diag_title');
        const diagDesc = document.getElementById('diag_desc');
        const btnSubmit = document.getElementById('btn_submit_simulasi');

        diagBox.className = "diag-card";

        if(adaKosongWajib) {
            diagBox.classList.add('default');
            diagIcon.innerHTML = `<i class="fa-solid fa-circle-info"></i>`;
            diagTitle.innerText = "Komponen Inti Belum Lengkap";
            diagDesc.innerText = "Anda wajib melengkapi seluruh pilihan item di zona Komponen Utama agar PC Anda bisa dirakit dan menyala normal.";
            btnSubmit.disabled = true;
        } 
        else if (selectedSocketCpu && selectedSocketMobo && selectedSocketCpu !== selectedSocketMobo) {
            diagBox.classList.add('error');
            diagIcon.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i>`;
            diagTitle.innerText = "CRITICAL ERROR: SOCKET MISMATCH!";
            diagDesc.innerText = `Prosesor membutuhkan socket ${selectedSocketCpu}, namun Motherboard yang dipilih memiliki slot ${selectedSocketMobo}. Pin hardware tidak cocok!`;
            btnSubmit.disabled = true;
        } 
        else if (selectedRamMobo && selectedRamType && selectedRamMobo !== selectedRamType) {
            diagBox.classList.add('error');
            diagIcon.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i>`;
            diagTitle.innerText = "CRITICAL ERROR: RAM INCOMPATIBLE";
            diagDesc.innerText = `Motherboard membutuhkan tipe memory ${selectedRamMobo}, sedangkan RAM yang Anda pasang bertipe ${selectedRamType}.`;
            btnSubmit.disabled = true;
        } 
        else {
            diagBox.classList.add('success');
            diagIcon.innerHTML = `<i class="fa-solid fa-square-check"></i>`;
            diagTitle.innerText = "RIG SYSTEM APPROVED";
            diagDesc.innerText = "Seluruh komponen utama lengkap dan lulus uji kompatibilitas arsitektur. Anda siap melakukan checkout rakitan!";
            btnSubmit.disabled = false;
        }
    }

    // Jalankan kalkulasi perdana saat dokumen terbuka
    window.addEventListener('DOMContentLoaded', () => {
        refreshEngine(null, null);
    });
</script>

<style>
    .section-group-box {
        background: #0b0f19;
        border: 1px solid rgba(255, 255, 255, 0.02);
        border-radius: 16px;
        padding: 20px;
    }
    .group-title {
        font-family: 'Orbitron';
        font-size: 0.85rem;
        color: #9d4edd;
        font-weight: 900;
        letter-spacing: 0.5px;
    }
    .simulasi-row {
        background: rgba(6, 8, 12, 0.6);
        border: 1px solid rgba(255, 255, 255, 0.04);
        border-radius: 12px;
        padding: 16px;
        font-family: 'Inter', sans-serif;
    }
    .slot-badge {
        font-family: 'Orbitron';
        font-size: 0.72rem;
        color: #94a3b8;
        font-weight: bold;
    }
    .badge-req { background: #f43f5e; color:#fff; font-size:0.6rem; padding: 2px 6px; border-radius:4px; margin-right:6px; font-family:'Inter'; }
    .badge-opt { background: #00f2fe; color:#06080c; font-size:0.6rem; padding: 2px 6px; border-radius:4px; margin-right:6px; font-family:'Inter'; font-weight:bold; }
    .preview-img-box {
        background: rgba(6, 8, 12, 0.9);
        border: 1px solid rgba(255, 255, 255, 0.05);
        border-radius: 8px;
        width: 65px;
        height: 65px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .preview-img-box img { max-width: 85%; max-height: 85%; object-fit: contain; }
    .cyber-select {
        width: 100%;
        background: rgba(15, 23, 42, 0.7);
        border: 1px solid rgba(56, 189, 248, 0.15);
        color: #ffffff;
        padding: 10px;
        border-radius: 6px;
        font-size: 0.85rem;
        outline: none;
    }
    .meta-info-text { font-size: 0.7rem; color: #475569; margin-top: 5px; font-family: 'Orbitron'; }
    .diag-card { display: flex; gap: 12px; padding: 14px; border-radius: 8px; font-family: 'Inter'; line-height: 1.4; }
    .diag-card.default { background: rgba(30, 41, 59, 0.2); border: 1px solid rgba(148, 163, 184, 0.2); color: #94a3b8; }
    .diag-card.success { background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.25); color: #10b981; }
    .diag-card.error { background: rgba(244, 63, 94, 0.08); border: 1px solid rgba(244, 63, 94, 0.25); color: #f43f5e; }
    
    /* Tombol Tambah & Hapus Dinamis */
    .cyber-btn-add {
        background: rgba(0, 242, 254, 0.1);
        border: 1px solid #00f2fe;
        color: #00f2fe;
        border-radius: 6px;
        padding: 10px 18px;
        font-family: 'Orbitron';
        font-size: 0.75rem;
        cursor: pointer;
        transition: 0.2s;
    }
    .cyber-btn-add:hover {
        background: #00f2fe;
        color: #06080c;
        box-shadow: 0 0 12px rgba(0, 242, 254, 0.3);
    }
    .btn-delete-row {
        background: transparent;
        border: none;
        color: #f43f5e;
        font-size: 0.95rem;
        cursor: pointer;
        transition: 0.2s;
    }
    .btn-delete-row:hover {
        color: #ff123f;
        transform: scale(1.1);
    }

    .cyber-btn-submit {
        background: rgba(0, 242, 254, 0.06); border: 1px solid #00f2fe; color: #00f2fe;
        width: 100%; padding: 15px; border-radius: 8px; font-family: 'Orbitron'; font-weight: bold; cursor: pointer; transition: all 0.3s;
    }
    .cyber-btn-submit:hover:not(:disabled) { background: #00f2fe; color: #06080c; box-shadow: 0 0 20px rgba(0, 242, 254, 0.4); }
    .cyber-btn-submit:disabled { border-color: rgba(255,255,255,0.05); background: rgba(255,255,255,0.02); color: #475569; cursor: not-allowed; }
</style>