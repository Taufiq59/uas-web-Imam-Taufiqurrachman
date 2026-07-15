<?php
// config/koneksi.php

// Konfigurasi Database
$host = "localhost";
$user = "root";
$pass = "";
$db   = "toko_komputer";
$charset = "utf8mb4";

// Mengatur opsi PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Mengubah error database menjadi Exception agar bisa ditangkap try-catch
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Hasil query otomatis berupa array asosiatif (nama kolom)
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Menonaktifkan emulasi prepared statements untuk keamanan SQL Injection yang lebih hakiki
];

try {
    // Membuat koneksi ke server MySQL menggunakan PDO
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Baris di bawah ini bisa kamu aktifkan (hilangkan tanda comment //) 
    // jika ingin menguji apakah koneksi berhasil saat pertama kali dicoba.
    // echo "Koneksi ke server pusat berhasil dibangun!";
    
} catch (PDOException $e) {
    // Jika koneksi gagal, hentikan skrip dan tampilkan pesan kesalahan secara aman
    // Catatan: Pada tahap produksi/live, disarankan pesan $e->getMessage() tidak ditampilkan ke publik demi keamanan.
    die("Kabel koneksi sistem terputus: " . $e->getMessage());
}
?>