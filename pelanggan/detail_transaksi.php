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

// Aksi Pesanan Selesai via Detail Halaman
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_selesai_detail'])) {
    try {
        $stmt_selesai = $pdo->prepare("UPDATE orders SET status_pesanan = 'Selesai' WHERE nota_transaksi = :nota AND id_user = :id_user");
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

<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; overflow: hidden;">
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; gap: 20px; overflow: hidden;">
        
        <!-- GRID KIRI: LIST COMPONENT HARDWARE -->
        <div style="flex: 1.2; display: flex; flex-direction: column; gap: 12px; overflow: hidden;">
            <div>
                <a href="riwayat_transaksi.php" style="color: #64748b; font-size: 0.75rem; text-decoration: none; font-family: 'Orbitron';">< BALIK KE RIWAYAT</a>
                <h2 style="color: #00f2fe; font-family: 'Orbitron', sans-serif; font-size: 1.2rem; margin: 4px 0 0 0; font-weight: 900;">INBOUND ITEMS MANIFEST</h2>
            </div>

            <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.04); padding: 15px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; backdrop-filter: blur(10px);">
                <div style="flex-grow: 1; overflow-y: auto; padding-right: 5px;" class="custom-scrollbar">
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <?php foreach ($details as $item): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.01); border: 1px solid rgba(255,255,255,0.03); padding: 12px 16px; border-radius: 10px;">
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <img src="../assets/images/produk/<?= htmlspecialchars($item['gambar']); ?>" onerror="this.src='../assets/images/produk/default.png'" style="width: 40px; height: 40px; object-fit: cover; border-radius: 6px; border: 1px solid rgba(255,255,255,0.08);">
                                    <div>
                                        <h4 style="color: #fff; margin: 0; font-size: 0.8rem; font-family: 'Inter'; font-weight: 600;"><?= htmlspecialchars($item['nama_produk']); ?></h4>
                                        <span style="font-size: 0.55rem; color: #9d4edd; font-family: 'Orbitron'; background: rgba(157, 78, 221, 0.08); padding: 1px 5px; border-radius: 4px; margin-top: 3px; display: inline-block; font-weight: bold; text-transform: uppercase;">
                                            <?= htmlspecialchars($item['kategori']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <span style="display: block; font-size: 0.65rem; color: #64748b; font-family: 'Orbitron';">QTY: <strong style="color: #fff;"><?= $item['jumlah']; ?></strong></span>
                                    <span style="display: block; font-size: 0.8rem; color: #38bdf8; font-family: 'Orbitron'; font-weight: 700; margin-top: 1px;">Rp <?= number_format($item['harga_satuan'] * $item['jumlah'], 0, ',', '.'); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- GRID KANAN: FINANCIAL LOGS & PIPELINE STATUS -->
        <div style="flex: 0.8; display: flex; flex-direction: column; gap: 15px;">
            <div style="height: 28px;"></div>
            
            <div style="background: rgba(11, 15, 25, 0.4); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 16px; padding: 20px; backdrop-filter: blur(10px); display: flex; flex-direction: column; gap: 15px;">
                <h3 style="font-family: 'Orbitron'; color: #fff; font-size: 0.85rem; margin: 0; letter-spacing: 0.5px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">
                    TRANSACTION METADATA
                </h3>

                <div style="display: flex; flex-direction: column; gap: 6px; font-family: 'Inter'; font-size: 0.75rem;">
                    <div style="display:flex; justify-content:space-between;"><span style="color:#64748b;">Nota Manifest:</span><strong style="color:#38bdf8; font-family:'Orbitron';"><?= $order['nota_transaksi']; ?></strong></div>
                    <div style="display:flex; justify-content:space-between;"><span style="color:#64748b;">Tanggal Jaringan:</span><span style="color:#fff;"><?= date('d/m/Y H:i', strtotime($order['tanggal_transaksi'])); ?></span></div>
                    <div style="display:flex; justify-content:space-between;"><span style="color:#64748b;">Opsi Jasa Perakitan:</span><span style="color:#fff; font-weight:bold;"><?= $order['pakai_teknisi'] == 1 ? '<span style="color:#9d4edd;">Dedicated Technician</span>' : 'Self Assembly'; ?></span></div>
                </div>

                <div style="background: #06080c; border: 1px solid rgba(255,255,255,0.04); border-radius: 10px; padding: 12px; display: flex; flex-direction: column; gap: 6px;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: #64748b;">
                        <span>Biaya Teknisi</span>
                        <span style="color:#fff; font-family:'Orbitron';"><?= $order['biaya_teknisi'] == 0 && $order['pakai_teknisi'] == 1 ? 'PENDING_REVIEW' : 'Rp '.number_format($order['biaya_teknisi'], 0, ',', '.'); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: #64748b;">
                        <span>Pajak System (PPN)</span>
                        <span style="color:#fff; font-family:'Orbitron';">Rp <?= number_format($order['pajak'], 0, ',', '.'); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed rgba(255,255,255,0.08); padding-top: 6px; margin-top: 2px;">
                        <span style="font-family: 'Orbitron'; font-size: 0.7rem; color: #94a3b8; font-weight: bold;">TOTAL CHARGED</span>
                        <span style="font-family: 'Orbitron'; font-size: 1.1rem; color: #00f2fe; font-weight: 900;">Rp <?= number_format($order['total_bayar'], 0, ',', '.'); ?></span>
                    </div>
                </div>

                <div>
                    <span style="display: block; font-family: 'Orbitron'; font-size: 0.6rem; color: #475569; font-weight: bold; margin-bottom: 4px;">PIPELINE STATUS</span>
                    <div style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); padding: 10px; border-radius: 8px; text-align: center; font-family:'Orbitron'; font-size:0.8rem; font-weight:bold; color:#eab308; letter-spacing:1px; margin-bottom:10px;">
                        <?= strtoupper($order['status_pesanan']); ?>
                    </div>
                    
                    <!-- Form Tombol Selesai Tambahan Dalam Detail Halaman -->
                    <?php if (in_array($order['status_pesanan'], ['Dikirim', 'Diterima'])): ?>
                        <form action="" method="POST" onsubmit="return confirm('Apakah Anda yakin barang telah diterima dengan baik dan menyelesaikan pesanan ini?');">
                            <button type="submit" name="aksi_selesai_detail" style="width: 100%; padding: 10px 0; background:#10b981; border:none; color:#000; font-family:'Orbitron'; font-weight:900; border-radius:8px; cursor:pointer; font-size:0.8rem;">
                                TANDAI PESANAN SELESAI
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
    <?php include '../includes/footer.php'; ?>
</div>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.01); }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(0, 242, 254, 0.1); border-radius: 10px; }
</style>