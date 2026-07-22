<?php
// notifikasi.php - Root Directory
// Fungsi Terpusat Pengelolaan Notifikasi CYBERCORE

require_once __DIR__ . '/config/koneksi.php';

/**
 * 1. Fungsi Membuat Notifikasi Baru (General Helper)
 */
function createNotification($pdo, $target_role, $judul, $pesan, $id_user = null, $link = null) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (id_user, target_role, judul, pesan, link)
            VALUES (:id_user, :target_role, :judul, :pesan, :link)
        ");
        return $stmt->execute([
            ':id_user'     => $id_user,
            ':target_role' => $target_role,
            ':judul'       => $judul,
            ':pesan'       => $pesan,
            ':link'        => $link
        ]);
    } catch (PDOException $e) {
        error_log("Error createNotification: " . $e->getMessage());
        return false;
    }
}

/**
 * 2. Fungsi Notifikasi PELANGGAN: Perubahan Status Transaksi
 */
function notifyPelangganStatusUpdate($pdo, $id_user, $nota_transaksi, $status_baru) {
    $judul = "Status Transaksi Diperbarui";
    $pesan = "Pesanan Anda dengan Nota [ {$nota_transaksi} ] telah berubah status menjadi: " . strtoupper($status_baru) . ".";
    $link  = "pelanggan/riwayat_transaksi.php?search=" . urlencode($nota_transaksi);
    
    return createNotification($pdo, 'Pelanggan', $judul, $pesan, $id_user, $link);
}

/**
 * 3. Fungsi Notifikasi TEKNISI: Pesanan Baru Membutuhkan Jasa Teknisi
 */
function notifyTeknisiNewTask($pdo, $nota_transaksi, $id_order) {
    $judul = "Pesanan Rakit PC Baru";
    $pesan = "Ada pesanan baru [ {$nota_transaksi} ] yang membutuhkan jasa perakitan/pemeriksaan teknisi.";
    $link  = "teknisi/pengerjaan.php?id_order=" . $id_order;
    
    return createNotification($pdo, 'Teknisi', $judul, $pesan, null, $link);
}

/**
 * 4. Fungsi Notifikasi ADMIN: Pesanan Masuk & Perubahan Status
 */
function notifyAdminOrderEvent($pdo, $nota_transaksi, $tipe_event, $details = '') {
    if ($tipe_event === 'pesanan_masuk') {
        $judul = "Pesanan Online Masuk";
        $pesan = "Pesanan baru telah diterima [ {$nota_transaksi} ]. Silakan lakukan verifikasi.";
    } else {
        $judul = "Update Status Pesanan";
        $pesan = "Status Nota [ {$nota_transaksi} ] diperbarui: {$details}.";
    }
    $link = "admin/manajemen_pesanan.php?search=" . urlencode($nota_transaksi);
    
    return createNotification($pdo, 'Admin', $judul, $pesan, null, $link);
}

/**
 * 5. Fungsi Notifikasi ADMIN: Pelanggan Telah Mengunggah Bukti Pembayaran
 */
function notifyAdminPaymentUploaded($pdo, $nota_transaksi) {
    $judul = "Bukti Pembayaran Diunggah";
    $pesan = "Pelanggan telah mengunggah bukti pembayaran untuk Nota [ {$nota_transaksi} ]. Silakan lakukan verifikasi.";
    $link  = "admin/manajemen_pesanan.php?search=" . urlencode($nota_transaksi);
    
    return createNotification($pdo, 'Admin', $judul, $pesan, null, $link);
}

/**
 * 6. Fungsi Notifikasi ADMIN: Cek Stok Produk Kritis (Stok <= 2)
 */
function checkAndNotifyLowStock($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT id_produk, nama_produk, stok FROM products WHERE stok <= 2");
        $stmt->execute();
        $low_stock_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($low_stock_products as $produk) {
            $judul = "Peringatan Stok Kritis! (Stok <= 2)";
            $pesan = "Produk [ {$produk['nama_produk']} ] tersisa {$produk['stok']} unit. Segera lakukan pembelian untuk mengisi stok baru.";
            $link  = "admin/manajemen_produk.php?search=" . urlencode($produk['nama_produk']);

            $stmt_check = $pdo->prepare("
                SELECT COUNT(*) FROM notifications 
                WHERE target_role = 'Admin' 
                  AND is_read = 0 
                  AND pesan LIKE :prod_name
            ");
            $stmt_check->execute([':prod_name' => "%" . $produk['nama_produk'] . "%"]);
            
            if ($stmt_check->fetchColumn() == 0) {
                createNotification($pdo, 'Admin', $judul, $pesan, null, $link);
            }
        }
    } catch (PDOException $e) {
        error_log("Error checkAndNotifyLowStock: " . $e->getMessage());
    }
}

/**
 * 7. Fungsi Retrieval: Mengambil Daftar Notifikasi Aktif Sesuai Role & User ID
 */
function getActiveNotifications($pdo, $role, $id_user = null) {
    if ($role === 'Admin') {
        checkAndNotifyLowStock($pdo);
    }

    try {
        $sql = "SELECT * FROM notifications 
                WHERE is_read = 0 
                  AND (target_role = :role OR target_role = 'Semua') ";
        
        $params = [':role' => $role];

        if ($role === 'Pelanggan' && $id_user) {
            $sql .= " AND (id_user = :id_user OR id_user IS NULL) ";
            $params[':id_user'] = $id_user;
        }

        $sql .= " ORDER BY created_at DESC LIMIT 10";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getActiveNotifications: " . $e->getMessage());
        return [];
    }
}

/**
 * 8. Fungsi Tandai Notifikasi Telah Dibaca
 */
function markNotificationAsRead($pdo, $id_notification) {
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id_notification = :id");
        return $stmt->execute([':id' => $id_notification]);
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * =========================================================================
 * FUNGSI BARU: FITUR DELETE NOTIFIKASI (CRUD DELETE)
 * =========================================================================
 */

/**
 * 9. Fungsi Menghapus Satu Notifikasi Spesifik (Hard Delete)
 */
function deleteNotification($pdo, $id_notification) {
    try {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id_notification = :id");
        return $stmt->execute([':id' => $id_notification]);
    } catch (PDOException $e) {
        error_log("Error deleteNotification: " . $e->getMessage());
        return false;
    }
}

/**
 * 10. Fungsi Menghapus Semua Notifikasi Milik User/Role Terkait (Clear All)
 */
function deleteAllNotifications($pdo, $role, $id_user = null) {
    try {
        $sql = "DELETE FROM notifications WHERE (target_role = :role OR target_role = 'Semua')";
        $params = [':role' => $role];

        if ($role === 'Pelanggan' && $id_user) {
            $sql .= " AND (id_user = :id_user OR id_user IS NULL)";
            $params[':id_user'] = $id_user;
        }

        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    } catch (PDOException $e) {
        error_log("Error deleteAllNotifications: " . $e->getMessage());
        return false;
    }
}