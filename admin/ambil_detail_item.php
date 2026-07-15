<?php
// admin/ambil_detail_item.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') { exit(json_encode([])); }

require_once '../config/koneksi.php';

$id_order = isset($_GET['id_order']) ? intval($_GET['id_order']) : 0;

try {
    // Menyesuaikan dengan tabel 'order_details' dan 'products' dari database toko_komputer
    $stmt = $pdo->prepare("SELECT od.*, p.nama_produk 
                           FROM order_details od
                           INNER JOIN products p ON od.id_produk = p.id_produk
                           WHERE od.id_order = :id_order");
    $stmt->execute([':id_order' => $id_order]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode($items);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode([]);
}