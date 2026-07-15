<?php
// admin/ambil_detail_pembelian.php
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// Proteksi Halaman Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') { 
    header('Content-Type: application/json');
    exit(json_encode([])); 
}

require_once '../config/koneksi.php';

$id_supply = isset($_GET['id_supply']) ? intval($_GET['id_supply']) : 0;

try {
    // Menyesuaikan dengan tabel 'supply_purchase_details' dan 'products' dari database toko_komputer
    $stmt = $pdo->prepare("SELECT spd.*, p.nama_produk 
                           FROM supply_purchase_details spd
                           INNER JOIN products p ON spd.id_produk = p.id_produk
                           WHERE spd.id_supply = :id_supply");
    $stmt->execute([':id_supply' => $id_supply]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode($items);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode([]);
}