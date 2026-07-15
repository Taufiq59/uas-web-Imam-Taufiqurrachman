<?php
// teknisi/tugas_perakitan.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman Teknisi
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Teknisi') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/koneksi.php';

$message = '';
$status_msg = '';

// ==========================================
// ACTION ENGINE: INPUT TARIF & UPDATE STATUS
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id_order = intval($_POST['id_order']);
    
    try {
        // Cek status pesanan saat ini di database sebelum memproses tindakan apa pun
        $stmt_check = $pdo->prepare("SELECT status_pesanan FROM orders WHERE id_order = :id");
        $stmt_check->execute([':id' => $id_order]);
        $current_order = $stmt_check->fetch(PDO::FETCH_ASSOC);

        // PROTEKSI ABSOLUT: Jika pesanan sudah dibatalkan oleh pelanggan, tolak semua modifikasi
        if ($current_order && $current_order['status_pesanan'] === 'Dibatalkan') {
            $status_msg = 'error';
            $message = "SECURITY_BREACH: Nota #$id_order telah DIBATALKAN oleh pelanggan. Aksi modifikasi ditolak oleh sistem.";
        } else {
            
            // 1. Aksi Input Tarif Teknisi
            if ($_POST['action'] === 'input_tarif') {
                $biaya_teknisi = intval($_POST['biaya_teknisi']);
                
                if ($biaya_teknisi <= 0) {
                    $status_msg = 'error';
                    $message = "VALIDATION_FAILED: Tarif teknisi harus lebih besar dari 0.";
                } else {
                    $pdo->beginTransaction();
                    
                    // Ambil total bayar awal (komponen saja)
                    $stmt_get = $pdo->prepare("SELECT total_bayar FROM orders WHERE id_order = :id");
                    $stmt_get->execute([':id' => $id_order]);
                    $order = $stmt_get->fetch(PDO::FETCH_ASSOC);
                    
                    if ($order) {
                        $total_baru = $order['total_bayar'] + $biaya_teknisi;
                        
                        // Update biaya, total bayar, dan alihkan status agar pelanggan bisa bayar
                        $stmt_update = $pdo->prepare("UPDATE orders SET 
                                                        biaya_teknisi = :biaya, 
                                                        total_bayar = :total, 
                                                        status_pesanan = 'Verifikasi Pembayaran' 
                                                      WHERE id_order = :id AND status_pesanan = 'Menunggu Harga Teknisi'");
                        $stmt_update->execute([
                            ':biaya' => $biaya_teknisi,
                            ':total' => $total_baru,
                            ':id' => $id_order
                        ]);
                        
                        $pdo->commit();
                        $status_msg = 'success';
                        $message = "TARIF_SET: Tarif berhasil ditentukan. Status pesanan beralih ke Verifikasi Pembayaran.";
                    }
                }
            }
            
            // 2. Aksi Update Progress Perakitan (Dari Merakit -> Diproses)
            if ($_POST['action'] === 'selesai_merakit') {
                $stmt = $pdo->prepare("UPDATE orders SET status_pesanan = 'Diproses' WHERE id_order = :id AND status_pesanan = 'Merakit (Teknisi)'");
                $stmt->execute([':id' => $id_order]);
                
                $status_msg = 'success';
                $message = "RIG_ASSEMBLED: Perakitan selesai! Status dikembalikan ke Admin untuk pengiriman.";
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $status_msg = 'error';
        $message = "DATABASE_ERROR: Gagal memproses data tugas perakitan.";
    }
}

// Retrieve Data Tugas Perakitan (Hanya yang mencentang pakai_teknisi = 1)
try {
    $stmt = $pdo->prepare("SELECT orders.*, users.nama_lengkap 
                           FROM orders 
                           INNER JOIN users ON orders.id_user = users.id_user 
                           WHERE orders.pakai_teknisi = 1 
                           ORDER BY orders.tanggal_transaksi DESC");
    $stmt->execute();
    $list_tugas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $list_tugas = [];
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div style="flex-grow: 1; display: flex; flex-direction: column; height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; background: #06080c; overflow: hidden;">
    <div style="padding: 20px 30px 10px 30px; flex-grow: 1; display: flex; flex-direction: column; gap: 15px; overflow: hidden;">
        
        <div>
            <h1 style="color: #00f2fe; font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; margin: 0; letter-spacing: 1px; text-shadow: 0 0 15px rgba(0, 242, 254, 0.4);">
                RIG ASSEMBLY TASKS
            </h1>
            <p style="color: #64748b; font-size: 0.75rem; margin-top: 4px; font-family: 'Inter', sans-serif; margin-bottom: 0;">
                Penentuan tarif awal perakitan hardware dan eksekusi integrasi pemasangan komponen client.
            </p>
        </div>

        <?php if (!empty($message)): ?>
            <div style="padding: 10px 16px; border-radius: 8px; font-size: 0.75rem; font-family: 'Orbitron', sans-serif; font-weight: 700; flex-shrink: 0; <?= $status_msg === 'success' ? 'background: rgba(16, 185, 129, 0.08); border: 1px solid #10b981; color: #10b981;' : 'background: rgba(239, 68, 68, 0.08); border: 1px solid #ef4444; color: #ef4444;'; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div style="background: rgba(11, 15, 25, 0.4); border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.04); padding: 20px; display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; backdrop-filter: blur(10px);">
            <div style="flex-grow: 1; overflow-y: auto;" class="custom-scrollbar">
                <table style="width: 100%; border-collapse: collapse; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); font-family: 'Orbitron', sans-serif; font-size: 0.65rem; color: #475569; letter-spacing: 0.5px;">
                            <th style="padding: 12px 10px; width: 60px;">ORDER_ID</th>
                            <th style="padding: 12px 10px; width: 150px;">NOTA TRANSAKSI</th>
                            <th style="padding: 12px 10px;">PELANGGAN</th>
                            <th style="padding: 12px 10px; width: 130px;">TARIF JASA</th>
                            <th style="padding: 12px 10px; width: 130px;">TOTAL TAGIHAN</th>
                            <th style="padding: 12px 10px; width: 150px; text-align: center;">STATUS</th>
                            <th style="padding: 12px 10px; width: 220px; text-align: center;">AKSI INTERAKSI</th>
                        </tr>
                    </thead>
                    <tbody style="color: #e2e8f0;">
                        <?php if (empty($list_tugas)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 30px; color: #64748b; font-family: 'Orbitron', sans-serif; font-size: 0.75rem;">EMPTY TASKS: Tidak ada antrean jasa perakitan PC.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($list_tugas as $row): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);">
                                    <td style="padding: 12px 10px; font-weight: 700; color: #64748b; font-family: 'Orbitron', sans-serif;">#<?= $row['id_order']; ?></td>
                                    <td style="padding: 12px 10px; font-weight: bold; color: #38bdf8; font-family: 'Orbitron', sans-serif;"><?= htmlspecialchars($row['nota_transaksi']); ?></td>
                                    <td style="padding: 12px 10px;"><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                                    <td style="padding: 12px 10px; color: #9d4edd; font-weight: bold;">
                                        <?= $row['biaya_teknisi'] > 0 ? 'Rp '.number_format($row['biaya_teknisi'], 0, ',', '.') : ($row['status_pesanan'] === 'Dibatalkan' ? 'Rp 0' : 'Belum Ditentukan'); ?>
                                    </td>
                                    <td style="padding: 12px 10px; font-weight: 700;">Rp <?= number_format($row['total_bayar'], 0, ',', '.'); ?></td>
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <?php 
                                            $st = $row['status_pesanan'];
                                            $badge = 'background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1);';
                                            if ($st === 'Menunggu Harga Teknisi') $badge = 'background: rgba(157, 78, 221, 0.1); color: #9d4edd; border: 1px solid #9d4edd;';
                                            elseif ($st === 'Verifikasi Pembayaran') $badge = 'background: rgba(234, 179, 8, 0.06); color: #eab308; border: 1px solid rgba(234, 179, 8, 0.2);';
                                            elseif ($st === 'Merakit (Teknisi)') $badge = 'background: rgba(0, 242, 254, 0.1); color: #00f2fe; border: 1px solid #00f2fe;';
                                            elseif ($st === 'Diproses') $badge = 'background: rgba(16, 185, 129, 0.06); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2);';
                                            elseif ($st === 'Dibatalkan') $badge = 'background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid #ef4444;'; // Badge Dibatalkan baru
                                        ?>
                                        <span style="display: inline-block; padding: 4px 8px; border-radius: 6px; font-size: 0.7rem; font-weight: bold; font-family: 'Orbitron'; <?= $badge; ?>">
                                            <?= strtoupper($st); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center;">
                                        <?php if ($st === 'Dibatalkan'): ?>
                                            <!-- Interface Kunci jika pesanan berstatus Dibatalkan -->
                                            <span style="color: #ef4444; font-size: 0.75rem; font-family: 'Orbitron'; font-weight: bold; border: 1px dashed #ef4444; padding: 4px 10px; border-radius: 6px;">
                                                🔒 LOCKED_ORDER_CANCELLED
                                            </span>
                                        <?php elseif ($st === 'Menunggu Harga Teknisi'): ?>
                                            <form action="" method="POST" style="margin:0; display: flex; gap: 5px;">
                                                <input type="hidden" name="action" value="input_tarif">
                                                <input type="hidden" name="id_order" value="<?= $row['id_order']; ?>">
                                                <input type="number" name="biaya_teknisi" placeholder="Tarif Rp" required style="background: #06080c; border: 1px solid rgba(255,255,255,0.1); color: #fff; border-radius: 6px; padding: 4px 8px; font-size: 0.75rem; width: 90px; outline: none;">
                                                <button type="submit" style="background: #9d4edd; border: none; color: #fff; font-size: 0.7rem; font-family: 'Orbitron'; font-weight: bold; padding: 5px 8px; border-radius: 6px; cursor: pointer;">SET</button>
                                            </form>
                                        <?php elseif ($st === 'Merakit (Teknisi)'): ?>
                                            <form action="" method="POST" style="margin:0;">
                                                <input type="hidden" name="action" value="selesai_merakit">
                                                <input type="hidden" name="id_order" value="<?= $row['id_order']; ?>">
                                                <button type="submit" style="background: #10b981; border: none; color: #000; font-size: 0.7rem; font-family: 'Orbitron'; font-weight: bold; padding: 6px 12px; border-radius: 6px; cursor: pointer; width: 100%;">
                                                    SELESAI MERAKIT
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: #64748b; font-size: 0.75rem; font-family: 'Orbitron';">NO_ACTION_REQUIRED</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</div>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 5px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.01); }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(0, 242, 254, 0.1); border-radius: 10px; }
    .table-row-hover:hover { background: rgba(255, 255, 255, 0.01); }
</style>