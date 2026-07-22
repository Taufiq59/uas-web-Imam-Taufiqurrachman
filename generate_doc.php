<?php
// generate_doc.php - Script generator dokumen MS Word (.doc/.docx)
$doc_content = '<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta charset="utf-8">
<title>LAPORAN PROYEK AKHIR PEMROGRAMAN WEB</title>
<!--[if gte mso 9]>
<xml>
 <w:WordDocument>
  <w:View>Print</w:View>
  <w:Zoom>100</w:Zoom>
  <w:DoNotOptimizeForBrowser/>
 </w:WordDocument>
</xml>
<![endif]-->
<style>
@page {
    size: 21cm 29.7cm;
    margin: 2.54cm 2.54cm 2.54cm 2.54cm;
    mso-header-margin: 35.4pt;
    mso-footer-margin: 35.4pt;
    mso-paper-source: 0;
}
body {
    font-family: "Times New Roman", Times, serif;
    font-size: 12pt;
    line-height: 1.5;
    color: #000000;
}
.cover-title {
    font-size: 16pt;
    font-weight: bold;
    text-align: center;
    text-transform: uppercase;
    margin-top: 40pt;
    margin-bottom: 8pt;
}
.cover-subtitle {
    font-size: 14pt;
    font-weight: bold;
    text-align: center;
    text-transform: uppercase;
    margin-bottom: 120pt;
}
.cover-author {
    font-size: 12pt;
    text-align: center;
    margin-bottom: 140pt;
    line-height: 1.8;
}
.cover-institution {
    font-size: 12pt;
    font-weight: bold;
    text-align: center;
    line-height: 1.5;
}
h1 {
    font-size: 14pt;
    font-weight: bold;
    text-transform: uppercase;
    margin-top: 18pt;
    margin-bottom: 6pt;
}
h2 {
    font-size: 13pt;
    font-weight: bold;
    margin-top: 14pt;
    margin-bottom: 4pt;
}
h3 {
    font-size: 12pt;
    font-weight: bold;
    margin-top: 10pt;
    margin-bottom: 4pt;
}
p {
    text-align: justify;
    text-indent: 0.5in;
    margin-top: 0;
    margin-bottom: 6pt;
}
p.no-indent {
    text-indent: 0;
}
ol, ul {
    margin-top: 0;
    margin-bottom: 6pt;
    padding-left: 0.5in;
}
li {
    text-align: justify;
    margin-bottom: 3pt;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10pt;
    margin-bottom: 10pt;
}
table, th, td {
    border: 1pt solid #000000;
}
th {
    background-color: #f2f2f2;
    font-weight: bold;
    text-align: center;
    padding: 6pt;
}
td {
    padding: 6pt;
    vertical-align: top;
}
.prompt-box {
    background-color: #f8f9fa;
    border: 1pt solid #dcdcdc;
    padding: 8pt 12pt;
    margin-top: 4pt;
    margin-bottom: 10pt;
    font-style: italic;
}
code {
    font-family: "Consolas", "Courier New", monospace;
    font-size: 10.5pt;
    background-color: #f4f4f4;
    padding: 2pt 4pt;
}
</style>
</head>
<body>

<!-- HALAMAN 1: COVER PAGE -->
<div class="cover-title">LAPORAN PROYEK AKHIR PEMROGRAMAN WEB</div>
<div class="cover-subtitle">SISTEM MANAJEMEN TOKO KOMPUTER</div>

<div class="cover-author">
    <strong>Nama Pengembang</strong> : Imam Taufiqurrachman<br>
    <strong>Email</strong> : 1202407005@students.itspku.ac.id
</div>

<div class="cover-institution">
    <strong>Program Studi : S1 Informatika</strong><br>
    Fakultas Sains dan Teknologi, Universitas Muhammadiyah PKU Surakarta
</div>

<!-- PAGE BREAK -->
<br clear="all" style="page-break-before:always" />

<!-- HALAMAN 2: BAB 1 PENDAHULUAN -->
<h1>BAB 1 PENDAHULUAN</h1>

<h2>1.1 LATAR BELAKANG MASALAH</h2>
<p>Perkembangan teknologi informasi saat ini menuntut setiap sektor usaha, termasuk usaha perdagangan ritel perangkat keras dan aksesoris komputer (toko komputer), untuk mengadopsi sistem digital dalam operasional sehari-hari. Banyak toko komputer skala menengah yang masih menggunakan pencatatan manual atau pembukuan konvensional dalam mengelola inventaris barang, transaksi penjualan, pencatatan data pemasok (supplier), hingga rekapitulasi laporan keuangan. Cara ini rentan terhadap kesalahan manusia (human error), hilangnya data, kesulitan dalam memantau stok barang secara real-time, serta lambatnya proses pembuatan laporan berkala bagi pemilik usaha.</p>
<p>Untuk mengatasi permasalahan tersebut, dirancanglah sebuah aplikasi berbasis web bernama <strong>Sistem Manajemen Toko Komputer (CYBERCORE)</strong>. Aplikasi ini dirancang untuk mengotomatisasi proses bisnis internal toko, mulai dari manajemen data barang, transaksi kasir (POS), manajemen pelanggan dan supplier, hingga pelaporan otomatis berbasis digital.</p>

<h2>1.2 TUJUAN PROYEK</h2>
<ol>
    <li>Menganalisis kebutuhan fungsional dan non-fungsional dari sistem manajemen inventaris dan penjualan toko komputer.</li>
    <li>Merancang basis data relasional yang menampung entitas pengguna, produk, transaksi, kategori, dan supplier secara terstruktur.</li>
    <li>Mengimplementasikan sistem autentikasi dan otorisasi pengguna berbasis peran (role-based access control).</li>
    <li>Mengembangkan fitur CRUD (Create, Read, Update, Delete) menggunakan <strong>PHP Native (dengan PDO)</strong> dan <strong>MySQL/MariaDB</strong>.</li>
    <li>Menerapkan validasi keamanan baik pada sisi client (JavaScript) maupun server (PHP).</li>
    <li>Mengelola unggahan berkas, gambar produk, dan dokumen pendukung lainnya.</li>
    <li>Mengimplementasikan fitur import dan export data (Excel menggunakan Format CSV/XLSX dan PDF/Print Layout).</li>
    <li>Menggunakan kontrol versi <strong>Git</strong> dan platform <strong>GitHub</strong> dalam manajemen kode sumber pengembangan perangkat lunak.</li>
</ol>

<!-- PAGE BREAK -->
<br clear="all" style="page-break-before:always" />

<!-- HALAMAN 3: BAB 2 ANALISIS KEBUTUHAN DAN PERANCANGAN SISTEM -->
<h1>BAB 2 ANALISIS KEBUTUHAN DAN PERANCANGAN SISTEM</h1>

<h2>2.1 Analisis Pengguna & Hak Akses</h2>
<p class="no-indent">Aplikasi membagi pengguna ke dalam beberapa peran utama guna menjaga keamanan data:</p>
<ol>
    <li><strong>Administrator (Admin)</strong>: Memiliki hak akses penuh untuk mengelola data master (kategori, produk, supplier, pengguna/karyawan), memantau seluruh transaksi, mengunduh laporan keuangan, serta melakukan backup database.</li>
    <li><strong>Kasir / Staff Penjualan</strong>: Memiliki hak akses terbatas yang berfokus pada halaman transaksi penjualan (Point of Sales), pencatatan data pelanggan, dan melihat ketersediaan stok barang.</li>
    <li><strong>Teknisi</strong>: Memiliki akses khusus untuk memeriksa ketersediaan stok komponen serta memantau dan mengonfirmasi tugas perakitan PC pesanan pelanggan.</li>
    <li><strong>Pelanggan</strong>: Memiliki akses ke katalog barang, fitur simulasi rakit PC, keranjang belanja, checkout transaksi online, dan riwayat pesanan.</li>
</ol>

<h2>2.2 Kebutuhan Fungsional System</h2>
<ol>
    <li><strong>Teknologi Wajib Terpenuhi</strong>: PHP Native (8.0+ dengan PDO Extension), MySQL/MariaDB, HTML5, CSS3 (Vanilla & CSS Variables), JavaScript ES6.</li>
    <li><strong>Library (Pihak Ketiga) yang Diperbolehkan dan Digunakan</strong>:
        <ul>
            <li>Chart.js (Grafik Interaktif Dashboard Admin)</li>
            <li>SweetAlert2 (Notifikasi & Dialog Interaktif)</li>
            <li>QR Server API (Generator QR Code Verifikasi Nota)</li>
            <li>Google Fonts (Inter & Orbitron)</li>
        </ul>
    </li>
</ol>

<h2>D. FITUR PENGEMBANGAN UNTUK NILAI TAMBAHAN (BONUS)</h2>
<p class="no-indent">Proyek ini memaksimalkan fitur yang ada untuk mencapai poin tambahan dengan berhasil mengembangkan:</p>
<ol>
    <li><strong>Lupa dan Reset Kata Sandi via Email</strong>: Pengguna dapat memasukkan email mereka untuk menerima link reset password unik yang berlaku sekali (Token Based). (File: <code>auth/lupa_password.php</code>, <code>auth/reset_password.php</code>).</li>
    <li><strong>Verifikasi Email</strong>: Sistem memastikan alamat email valid dan terverifikasi menggunakan token verifikasi unik. (File: <code>auth/verifikasi.php</code>).</li>
    <li><strong>REST API Sederhana</strong>: <em>(Dilewati sesuai instruksi pengerjaan)</em>.</li>
    <li><strong>QR Code</strong>: Integrasi QR Code pada nota cetak penjualan dan bukti pembayaran untuk memverifikasi keaslian transaksi secara instan. (File: <code>admin/cetak_nota.php</code>, <code>pelanggan/nota_pembayaran.php</code>).</li>
    <li><strong>Notifikasi Email</strong>: Otomatisasi pengiriman pesan kepada user untuk aktivitas krusial keamanan dan perubahan status pesanan. (File: <code>notifikasi.php</code>).</li>
    <li><strong>Dark Mode</strong>: Aplikasi memiliki toggle Dark Mode/Light Mode yang mulus (menyimpan state di LocalStorage / CSS Variable root). (File: <code>includes/header.php</code>).</li>
    <li><strong>Backup Database melalui Aplikasi</strong>: Terdapat skrip utilitas khusus yang memungkinkan admin mengunduh backup (dump) dari struktur tabel dan isinya .sql langsung dari antarmuka/sistem. (File: <code>admin/backup_db.php</code>).</li>
    <li><strong>Export Laporan Lengkap</strong>: Mencakup laporan rinci tiap periode (Harian/Bulanan) yang dapat diekspor ke format Excel (.csv) dan PDF/Print View. (File: <code>admin/export_laporan.php</code>).</li>
    <li><strong>Grafik Interaktif</strong>: Menggunakan Chart.js pada halaman utama Admin (Dashboard) untuk memantau performa toko, grafik transaksi harian, dan distribusi status pesanan. (File: <code>admin/dashboard.php</code>).</li>
    <li><strong>Deployment VPS</strong>: <em>(Dilewati sesuai instruksi pengerjaan)</em>.</li>
</ol>

<!-- PAGE BREAK -->
<br clear="all" style="page-break-before:always" />

<!-- HALAMAN 4: STRUKTUR BASIS DATA RELASIONAL (ERD) -->
<h2>E. STRUKTUR BASIS DATA RELASIONAL (ERD)</h2>
<p class="no-indent">Sistem memiliki 8 Tabel Utama yang semuanya saling memiliki relasi fungsional (Primary Key dan Foreign Key terhubung dengan konsisten):</p>

<table>
    <thead>
        <tr>
            <th style="width: 25%;">Nama Tabel</th>
            <th style="width: 45%;">Struktur Kolom Utama</th>
            <th style="width: 30%;">Fungsi Entitas</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>users</strong></td>
            <td><code>id_user</code> (PK), <code>username</code>, <code>email</code>, <code>password</code>, <code>role</code>, <code>nama_lengkap</code>, <code>reset_token</code>, <code>is_verified</code></td>
            <td>Manajemen akun & hak akses otorisasi.</td>
        </tr>
        <tr>
            <td><strong>products</strong></td>
            <td><code>id_produk</code> (PK), <code>nama_produk</code>, <code>kategori</code>, <code>harga_jual</code>, <code>harga_beli</code>, <code>stok</code>, <code>gambar</code></td>
            <td>Katalog produk utama dan suku cadang komputer.</td>
        </tr>
        <tr>
            <td><strong>suppliers</strong></td>
            <td><code>id_supplier</code> (PK), <code>nama_supplier</code>, <code>kontak_person</code>, <code>telepon</code>, <code>alamat</code></td>
            <td>Data vendor pemasok barang.</td>
        </tr>
        <tr>
            <td><strong>supply_orders</strong></td>
            <td><code>id_supply</code> (PK), <code>nota_pembelian</code>, <code>id_supplier</code> (FK), <code>total_bayar</code>, <code>tanggal</code></td>
            <td>Mencatat aktivitas restock dari supplier.</td>
        </tr>
        <tr>
            <td><strong>supply_purchase_details</strong></td>
            <td><code>id_detail</code> (PK), <code>id_supply</code> (FK), <code>id_produk</code> (FK), <code>jumlah</code>, <code>harga_beli</code></td>
            <td>Rincian item barang yang di-restock.</td>
        </tr>
        <tr>
            <td><strong>orders</strong></td>
            <td><code>id_order</code> (PK), <code>nota_transaksi</code>, <code>id_user</code> (FK), <code>total_bayar</code>, <code>status_pesanan</code>, <code>tanggal_transaksi</code></td>
            <td>Rekapitulasi transaksi kasir & online final.</td>
        </tr>
        <tr>
            <td><strong>order_details</strong></td>
            <td><code>id_detail</code> (PK), <code>id_order</code> (FK), <code>id_produk</code> (FK), <code>jumlah</code>, <code>harga_satuan</code></td>
            <td>Rincian produk di keranjang belanja.</td>
        </tr>
        <tr>
            <td><strong>notifications</strong></td>
            <td><code>id_notification</code> (PK), <code>id_user</code> (FK), <code>judul</code>, <code>pesan</code>, <code>is_read</code></td>
            <td>Sistem notifikasi internal aplikasi.</td>
        </tr>
    </tbody>
</table>

<h2>F. STRUKTUR, ALUR, DAN KEAMANAN KODE PROGRAM</h2>

<h3>1. Struktur Kode (Directory Layout)</h3>
<p class="no-indent">Aplikasi didesain secara modular Include-Based untuk menghindari penulisan ulang (Don\'t Repeat Yourself - DRY):</p>
<ul>
    <li><code>config/koneksi.php</code>: Konfigurasi koneksi database PDO terpusat.</li>
    <li><code>includes/header.php</code>, <code>includes/sidebar.php</code> & <code>includes/footer.php</code>: Komponen tampilan umum & navigasi sidebar sesuai Role User.</li>
    <li><code>admin/</code>: Modul khusus Administrator (dashboard, manajemen produk/pesanan, kasir offline, export laporan, backup database).</li>
    <li><code>pelanggan/</code>: Modul khusus Pelanggan (katalog, simulasi PC, keranjang, riwayat pesanan).</li>
    <li><code>teknisi/</code>: Modul khusus Teknisi (cek stok komponen, tugas perakitan).</li>
    <li><code>auth/</code>: Modul autentikasi (login, register, lupa password token, verifikasi email).</li>
    <li><code>notifikasi.php</code>: Skrip sistem notifikasi aplikasi & pengiriman email.</li>
</ul>

<h3>2. Keamanan Aplikasi (Security Measures)</h3>
<ol>
    <li><strong>Pencegahan SQL Injection</strong>: Seluruh pertukaran parameter database (Query SELECT, INSERT, UPDATE, DELETE) MENGGUNAKAN <strong>Prepared Statements bawaan PDO</strong>.</li>
    <li><strong>Cross-Site Scripting (XSS)</strong>: Setiap output dari database ke antarmuka disaring melewati fungsi <code>htmlspecialchars()</code>.</li>
    <li><strong>Session Protection</strong>: Pengamanan halaman berbasis pengecekan <code>$_SESSION[\'role\']</code> untuk mencegah URL bypass.</li>
    <li><strong>Password Hashing</strong>: Kata sandi disimpan dengan enkripsi asimetris algoritma <code>password_hash()</code> bcrypt modern.</li>
</ol>

<!-- PAGE BREAK -->
<br clear="all" style="page-break-before:always" />

<!-- HALAMAN 5-6: PENGGUNAAN AI -->
<h2>G. PENGGUNAAN AI (LAMPIRAN PROMPT)</h2>
<p class="no-indent">Dalam proses pengerjaan proyek akhir ini, saya menggunakan kecerdasan buatan (Google Gemini) untuk mendukung penyusunan logika boilerplate dan penulisan skrip efisien. Daftar Prompt AI Utama yang Digunakan:</p>

<ol>
    <li>
        <strong>Pembuatan Desain & Dark Mode:</strong>
        <div class="prompt-box">
            "Buatkan template Dashboard admin toko komputer menggunakan CSS Cybercore Neon Dark Mode. Sertakan Sidebar di kiri, header navigasi di atas dengan tombol Dark Mode, dan area konten utama yang rapi. Buat gaya yang terlihat sangat premium."
        </div>
    </li>
    <li>
        <strong>Login dan Registrasi Lanjut:</strong>
        <div class="prompt-box">
            "Tuliskan saya skrip PHP Native 8.0+ untuk halaman Login dan Register yang aman. Gunakan password_hash(). Tambahkan juga fitur Lupa Password (Lupa Kata Sandi) berbasis token unik 32 karakter dan verifikasi email. Sertakan logic validasi agar tidak ada SQL Injection menggunakan PDO."
        </div>
    </li>
    <li>
        <strong>Export Laporan (PDF & Excel):</strong>
        <div class="prompt-box">
            "Saya memiliki tabel data \'orders\' beserta rincian \'order_details\' di MySQL. Tolong buatkan file PHP untuk meng-export tabel ini ke format .csv (Excel) dan cetak PDF berformat A4."
        </div>
    </li>
    <li>
        <strong>Cart System (Keranjang Belanja) & Simulasi Rakit PC:</strong>
        <div class="prompt-box">
            "Buatkan algoritma keranjang belanja dan simulasi rakit PC menggunakan PHP Session. Saya butuh fungsi Add to Cart, Update Cart, Remove Cart, dan penanganan Checkout."
        </div>
    </li>
    <li>
        <strong>Penyusunan Laporan Proyek Akhir:</strong>
        <div class="prompt-box">
            "Berdasarkan file PDF rubrik penilaian tugas mata kuliah ini dan file-file di repository toko_komputer yang telah saya kerjakan, buatkan saya laporan akhir yang LENGKAP dan rapi dalam format Markdown yang mencakup Deskripsi, Fitur, Database ERD, Keamanan, dan lampiran prompt AI."
        </div>
    </li>
</ol>

</body>
</html>';

file_put_contents('LAPORAN_PROYEK_AKHIR.doc', $doc_content);
file_put_contents('LAPORAN_PROYEK_AKHIR.docx', $doc_content);
echo "SUCCESS_DOC_GENERATED";
?>
