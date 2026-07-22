<?php
// pelanggan/detail_transaksi.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pelanggan') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/koneksi.php';

if (!isset($_GET['nota']) || empty($_GET['nota'])) {
    header("Location: riwayat_transaksi.php");
    exit();
}

$nota = trim($_GET['nota']);
$id_user = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (isset($_SESSION['id_user']) ? $_SESSION['id_user'] : null);

// Aksi Pesanan Selesai via Detail Halaman (Hanya diproses jika status saat ini 'Diterima')
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_selesai_detail'])) {
    try {
        $stmt_selesai = $pdo->prepare("UPDATE orders SET status_pesanan = 'Selesai' WHERE nota_transaksi = :nota AND id_user = :id_user AND status_pesanan = 'Diterima'");
        $stmt_selesai->execute([':nota' => $nota, ':id_user' => $id_user]);
        header("Location: detail_transaksi.php?nota=" . urlencode($nota));
        exit();
    } catch (PDOException $e) {
        die("DATABASE_ERROR: Gagal memperbarui status.");
    }
}

// Query mengambil data induk order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE nota_transaksi = :nota AND id_user = :id_user LIMIT 1");
$stmt->execute([':nota' => $nota, ':id_user' => $id_user]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("CRITICAL_ERR: Manifest data tidak ditemukan atau akses ditolak.");
}

// Query mengambil rincian item hardware di dalamnya
$stmt_detail = $pdo->prepare("SELECT od.*, p.nama_produk, p.kategori, p.gambar FROM order_details od 
                              JOIN products p ON od.id_produk = p.id_produk 
                              WHERE od.id_order = :id_order");
$stmt_detail->execute([':id_order' => $order['id_order']]);
$details = $stmt_detail->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div style="flex-grow: 1; display: flex; flex-direction: column; min-height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: var(--bg-body); color: var(--text-main); overflow: hidden;">
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; gap: 20px; overflow: hidden;">
        
        <!-- GRID KIRI: LIST COMPONENT HARDWARE -->
        <div style="flex: 1.2; display: flex; flex-direction: column; gap: 12px; overflow: hidden;">
            <div>
                <a href="riwayat_transaksi.php" style="color: var(--text-sub); font-size: 0.75rem; text-decoration: none; font-family: 'Orbitron', sans-serif; transition: color 0.2s;" onmouseover="this.style.color='var(--cyan-accent)'" onmouseout="this.style.color='var(--text-sub)'">< BALIK KE RIWAYAT</a>
                <h2 style="color: var(--cyan-accent); font-family: 'Orbitron', sans-serif; font-size: 1.2rem; margin: 4px 0 0 0; font-weight: 900;">DAFTAR COMPONENTS</h2>
            </div>

            <div style="background: var(--bg-card); border-radius: 16px; border: 1px solid var(--border-color); padding: 15px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; backdrop-filter: blur(10px);">
                <div style="flex-grow: 1; overflow-y: auto; padding-right: 5px;" class="custom-scrollbar">
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <?php foreach ($details as $item): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; background: var(--bg-body); border: 1px solid var(--border-color); padding: 12px 16px; border-radius: 10px;">
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <img src="../assets/images/produk/<?= htmlspecialchars($item['gambar']); ?>" onerror="this.src='../assets/images/produk/default.png'" style="width: 40px; height: 40px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border-color);">
                                    <div>
                                        <h4 style="color: var(--text-main); margin: 0; font-size: 0.8rem; font-family: 'Inter', sans-serif; font-weight: 600;"><?= htmlspecialchars($item['nama_produk']); ?></h4>
                                        <span style="font-size: 0.55rem; color: #9d4edd; font-family: 'Orbitron', sans-serif; background: rgba(157, 78, 221, 0.1); padding: 1px 5px; border-radius: 4px; margin-top: 3px; display: inline-block; font-weight: bold; text-transform: uppercase;">
                                            <?= htmlspecialchars($item['kategori']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <span style="display: block; font-size: 0.65rem; color: var(--text-sub); font-family: 'Orbitron', sans-serif;">QTY: <strong style="color: var(--text-main);"><?= $item['jumlah']; ?></strong></span>
                                    <span style="display: block; font-size: 0.8rem; color: var(--cyan-accent); font-family: 'Orbitron', sans-serif; font-weight: 700; margin-top: 1px;">Rp <?= number_format($item['harga_satuan'] * $item['jumlah'], 0, ',', '.'); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- GRID KANAN: FINANCIAL LOGS, PIPELINE STATUS, & METHOD PAYMENT NOTES -->
        <div style="flex: 0.8; display: flex; flex-direction: column; gap: 15px; overflow-y: auto;" class="custom-scrollbar">
            <div style="height: 15px; flex-shrink: 0;"></div>
            
            <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 20px; backdrop-filter: blur(10px); display: flex; flex-direction: column; gap: 15px;">
                <h3 style="font-family: 'Orbitron', sans-serif; color: var(--text-main); font-size: 0.85rem; margin: 0; letter-spacing: 0.5px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    TRANSAKSI
                </h3>

                <div style="display: flex; flex-direction: column; gap: 6px; font-family: 'Inter', sans-serif; font-size: 0.75rem;">
                    <div style="display:flex; justify-content:space-between;"><span style="color:var(--text-sub);">Nota Manifest:</span><strong style="color:var(--cyan-accent); font-family:'Orbitron', sans-serif;"><?= $order['nota_transaksi']; ?></strong></div>
                    <div style="display:flex; justify-content:space-between;"><span style="color:var(--text-sub);">Tanggal Jaringan:</span><span style="color:var(--text-main);"><?= date('d/m/Y H:i', strtotime($order['tanggal_transaksi'])); ?></span></div>
                    <div style="display:flex; justify-content:space-between;"><span style="color:var(--text-sub);">Opsi Jasa Perakitan:</span><span style="color:var(--text-main); font-weight:bold;"><?= $order['pakai_teknisi'] == 1 ? '<span style="color:#9d4edd;">Dedicated Technician</span>' : 'Self Assembly'; ?></span></div>
                </div>

                <div style="background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 10px; padding: 12px; display: flex; flex-direction: column; gap: 6px;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: var(--text-sub);">
                        <span>Biaya Teknisi</span>
                        <span style="color:var(--text-main); font-family:'Orbitron', sans-serif;"><?= $order['biaya_teknisi'] == 0 && $order['pakai_teknisi'] == 1 ? 'PENDING_REVIEW' : 'Rp '.number_format($order['biaya_teknisi'], 0, ',', '.'); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: var(--text-sub);">
                        <span>Pajak System (PPN)</span>
                        <span style="color:var(--text-main); font-family:'Orbitron', sans-serif;">Rp <?= number_format($order['pajak'], 0, ',', '.'); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed var(--border-color); padding-top: 6px; margin-top: 2px;">
                        <span style="font-family: 'Orbitron', sans-serif; font-size: 0.7rem; color: var(--text-sub); font-weight: bold;">TOTAL CHARGED</span>
                        <span style="font-family: 'Orbitron', sans-serif; font-size: 1.1rem; color: var(--cyan-accent); font-weight: 900;">Rp <?= number_format($order['total_bayar'], 0, ',', '.'); ?></span>
                    </div>
                </div>

                <div>
                    <span style="display: block; font-family: 'Orbitron', sans-serif; font-size: 0.6rem; color: var(--text-muted); font-weight: bold; margin-bottom: 4px;">PIPELINE STATUS</span>
                    <?php
                        $st = $order['status_pesanan'];
                        $badge_color = '#eab308';
                        if ($st === 'Menunggu Harga Teknisi') $badge_color = '#9d4edd';
                        elseif ($st === 'Diproses') $badge_color = '#a855f7';
                        elseif ($st === 'Dikirim') $badge_color = '#38bdf8';
                        elseif ($st === 'Diterima') $badge_color = '#ec4899';
                        elseif ($st === 'Selesai') $badge_color = '#10b981';
                        elseif ($st === 'Dibatalkan') $badge_color = '#ef4444';
                    ?>
                    <div style="background: var(--bg-body); border: 1px solid <?= $badge_color; ?>; padding: 10px; border-radius: 8px; text-align: center; font-family:'Orbitron', sans-serif; font-size:0.8rem; font-weight:bold; color:<?= $badge_color; ?>; letter-spacing:1px; margin-bottom:10px;">
                        <?= strtoupper($st); ?>
                    </div>
                    
                    <!-- Form Tombol Selesai (HANYA MUNCUL JIKA STATUS 'DITERIMA') -->
                    <?php if ($order['status_pesanan'] === 'Diterima'): ?>
                        <form action="" method="POST" onsubmit="return confirm('Apakah Anda yakin barang telah diterima dengan baik dan menyelesaikan pesanan ini?');" style="margin-bottom: 10px;">
                            <button type="submit" name="aksi_selesai_detail" style="width: 100%; padding: 10px 0; background:#10b981; border:none; color:#000000; font-family:'Orbitron', sans-serif; font-weight:900; border-radius:8px; cursor:pointer; font-size:0.8rem; transition: background 0.2s;">
                                TANDAI PESANAN SELESAI
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- NOTES METODE PEMBAYARAN -->
                <div style="background: var(--bg-body); border: 1px dashed var(--border-color); border-radius: 10px; padding: 12px; font-family: 'Inter', sans-serif; font-size: 0.7rem; color: var(--text-sub); display: flex; flex-direction: column; gap: 6px;">
                    <span style="font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #eab308; font-weight: bold; display: flex; align-items: center; gap: 4px;">
                        ⚠️ PAYMENT METHOD NOTICE
                    </span>
                    <p style="margin: 0; line-height: 1.4;">
                        1. Pembayaran dilakukan tergantung dengan metode pembayaran yang dipilih pada menu upload bukti. Bisa melalui <strong>Transfer Bank</strong> ke rekening resmi Virtual Account toko yang tertera pada menu upload bukti, atau melalui <strong>QRIS</strong>
                    </p>
                    <p style="margin: 0; line-height: 1.4;">
                        2. Jika Anda memilih opsi rakitan <em>Dedicated Technician</em>, pastikan untuk menunggu peninjauan harga dari teknisi sebelum mentransfer dan mengunggah bukti bayar.
                    </p>
                    <p style="margin: 0; line-height: 1.4;">
                        3. Pembatalan transaksi (Tombol Batal) hanya diizinkan selama status pesanan berada dalam siklus awal dan <strong>belum ada file bukti transfer yang dikirim</strong>.
                    </p>
                </div>

                <!-- TOMBOL KEMBALI DI BAGIAN BAWAH DATA -->
                <a href="riwayat_transaksi.php" style="display: block; width: 100%; box-sizing: border-box; text-align: center; padding: 10px 0; background: var(--bg-hover); border: 1px solid var(--border-color); color: var(--text-main); font-family: 'Orbitron', sans-serif; font-weight: bold; border-radius: 8px; cursor: pointer; font-size: 0.75rem; text-decoration: none; transition: all 0.2s;" onmouseover="this.style.background='var(--border-color)'; this.style.color='var(--cyan-accent)';" onmouseout="this.style.background='var(--bg-hover)'; this.style.color='var(--text-main)';">
                    BACK TO HISTORY LIST
                </a>

            </div>
            <div style="height: 15px; flex-shrink: 0;"></div>
        </div>

    </div>
    <?php include '../includes/footer.php'; ?>
</div>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: var(--bg-body); }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: var(--border-color); border-radius: 10px; }
</style>