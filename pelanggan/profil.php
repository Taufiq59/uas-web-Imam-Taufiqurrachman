<?php
// Mulai session dan pastikan user sudah login
session_start();

// Menggunakan PDO dari config/koneksi.php
require_once '../config/koneksi.php'; 

// Proteksi Halaman
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Pelanggan') {
    header("Location: ../index.php");
    exit;
}

$id_user = $_SESSION['user_id'];

// --- LOGIKA UTAMA: PROSES UPDATE PROFILE ---
$success_msg = "";
$error_msg = "";

// 1. Ambil Data User Saat Ini menggunakan PDO
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = :id_user");
    $stmt->execute(['id_user' => $id_user]);
    $user = $stmt->fetch();
    
    if (!$user) {
        die("Data user tidak ditemukan.");
    }
} catch (PDOException $e) {
    die("Error Database: " . $e->getMessage());
}

if (isset($_POST['update_profile'])) {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $email        = trim($_POST['email']);
    $telepon      = trim($_POST['telepon']);
    $alamat       = trim($_POST['alamat']);
    
    // Inisialisasi variabel untuk foto profil
    $foto_nama = $user['foto_profil']; 
    $upload_ok = true;

    // Logika Mengunggah Foto Profil Baru
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
        $file_tmp  = $_FILES['foto_profil']['tmp_name'];
        $file_name = $_FILES['foto_profil']['name'];
        $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Validasi Ekstensi Gambar
        $allowed_ext = ['jpg', 'jpeg', 'png'];
        if (in_array($file_ext, $allowed_ext)) {
            // Generate nama file unik agar tidak bentrok
            $foto_nama = "PROFIL_" . $id_user . "_" . time() . "." . $file_ext;
            $target_dir = "../assets/images/profil/" . $foto_nama;

            // Buat direktori jika belum ada
            if (!is_dir('../assets/images/profil/')) {
                mkdir('../assets/images/profil/', 0755, true);
            }

            // Pindahkan file dari temp ke folder tujuan
            if (move_uploaded_file($file_tmp, $target_dir)) {
                // Hapus foto profil lama jika bukan default_avatar.jpg
                if ($user['foto_profil'] !== 'default_avatar.jpg' && file_exists("../assets/images/profil/" . $user['foto_profil'])) {
                    unlink("../assets/images/profil/" . $user['foto_profil']);
                }
            } else {
                $error_msg = "Gagal mengunggah foto profil baru.";
                $upload_ok = false;
            }
        } else {
            $error_msg = "Format file tidak valid! Hanya diperbolehkan JPG, JPEG, dan PNG.";
            $upload_ok = false;
        }
    }

    if ($upload_ok) {
        // Logika Ganti Password jika diisi
        $password_query = "";
        $params = [
            'nama_lengkap' => $nama_lengkap,
            'email'        => $email,
            'telepon'      => $telepon,
            'alamat'       => $alamat,
            'foto_profil'  => $foto_nama,
            'id_user'      => $id_user
        ];

        if (!empty($_POST['new_password'])) {
            $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $password_query = ", password = :password";
            $params['password'] = $new_password;
        }

        try {
            // Pembaruan Data ke Database via PDO Prepared Statements
            $sql = "UPDATE users SET 
                        nama_lengkap = :nama_lengkap, 
                        email = :email, 
                        telepon = :telepon, 
                        alamat = :alamat,
                        foto_profil = :foto_profil
                        $password_query 
                    WHERE id_user = :id_user";
            
            $stmt_update = $pdo->prepare($sql);
            $update = $stmt_update->execute($params);

            if ($update) {
                $success_msg = "Pengaturan akun berhasil diperbarui!";
                // Update data session agar sinkron
                $_SESSION['nama'] = $nama_lengkap;
                // Refresh data halaman
                header("Refresh:1");
            } else {
                $error_msg = "Gagal memperbarui pengaturan akun.";
            }
        } catch (PDOException $e) {
            $error_msg = "System Error: " . $e->getMessage();
        }
    }
}

// -------------------------------------------------------------
// Perbaikan Jalur Pemanggilan File Modular Layout (Mundur 1 Direktori)
// -------------------------------------------------------------
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Pembungkus Konten Utama agar layout sejajar di sebelah kanan sidebar -->
<main style="flex: 1; overflow-y: auto; display: flex; flex-direction: column; min-height: 0;">

    <style>
        :root {
            --bg-dark: #070f15;
            --panel-dark: #0c161d;
            --neon-cyan: #00e5ff;
            --neon-purple: #bd00ff;
            --text-light: #e2f1f8;
            --text-muted: #627b87;
            --border-glow: #132735;
        }

        /* Modifikasi penampung luar agar menyesuaikan struktur layout */
        .account-settings-container {
            max-width: 1000px;
            width: 100%;
            margin: 0 auto;
            padding: 40px 30px;
            box-sizing: border-box;
        }

        .header-title {
            font-size: 26px;
            font-weight: 900;
            color: var(--neon-cyan);
            letter-spacing: 2px;
            text-transform: uppercase;
            font-family: 'Orbitron', sans-serif;
            text-shadow: 0 0 10px rgba(0, 229, 255, 0.3);
            margin-bottom: 5px;
        }

        .header-subtitle {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 30px;
            font-family: 'Inter', sans-serif;
        }

        .alert {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-weight: bold;
            font-size: 14px;
        }
        .alert-success {
            background: rgba(0, 229, 255, 0.1);
            color: var(--neon-cyan);
            border: 1px solid var(--neon-cyan);
        }
        .alert-error {
            background: rgba(255, 0, 85, 0.1);
            color: #ff0055;
            border: 1px solid #ff0055;
        }

        .settings-grid {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 30px;
            align-items: start;
        }

        @media (max-width: 768px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }
        }

        /* ==================== STYLING CARD (DARK MODE - DEFAULT) ==================== */
        .profile-card {
            background-color: #0b0f19;
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }

        .avatar-circle {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.3);
            border: 2px solid #00f2fe;
            overflow: hidden;
            background-color: #06080c;
        }

        .avatar-circle img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Perbaikan: Mengunci warna nama di profile card agar selalu terlihat terang di Dark Mode */
        .profile-card h3.user-profile-name {
            margin: 10px 0 5px 0;
            font-size: 18px;
            color: #ffffff !important;
            font-weight: 700;
        }

        .profile-card p {
            margin: 0;
            font-size: 11px;
            color: #9d4edd;
            font-family: 'Orbitron', sans-serif;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .form-panel {
            background-color: #0b0f19;
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 35px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-size: 11px;
            color: #64748b;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
            font-family: 'Orbitron', sans-serif;
        }

        .form-control {
            width: 100%;
            padding: 14px;
            background-color: rgba(6, 8, 12, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            color: #f1f5f9;
            font-size: 14px;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #00f2fe;
            box-shadow: 0 0 10px rgba(0, 242, 254, 0.15);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 90px;
        }

        .section-divider {
            height: 1px;
            background-color: rgba(255, 255, 255, 0.05);
            margin: 30px 0 25px 0;
        }

        .btn-cyber {
            background: transparent;
            color: #00f2fe;
            border: 1px solid #00f2fe;
            padding: 12px 30px;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            cursor: pointer;
            border-radius: 8px;
            font-family: 'Orbitron', sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 0 5px rgba(0, 242, 254, 0.1);
        }

        .btn-cyber:hover {
            background: #00f2fe;
            color: #06080c;
            box-shadow: 0 0 15px #00f2fe;
        }

        /* ==================== DUKUNGAN LIGHT MODE ==================== */
        body.light-mode .profile-card,
        body.light-mode .form-panel {
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05) !important;
        }

        body.light-mode .profile-card h3.user-profile-name {
            color: #0f172a !important; /* Mengubah warna nama menjadi gelap di Mode Terang */
        }

        body.light-mode .form-group label {
            color: #475569 !important;
        }

        body.light-mode .form-control {
            background-color: #f8fafc !important;
            border: 1px solid #cbd5e1 !important;
            color: #0f172a !important;
        }

        body.light-mode .form-control:disabled {
            background-color: #e2e8f0 !important;
            color: #64748b !important;
        }
    </style>

    <div class="account-settings-container">
        <div class="header-title">PENGATURAN AKUN</div>
        <div class="header-subtitle">Kelola informasi profil enkripsi workstation, alamat pengiriman kargo komponen, dan konfigurasi kredensial keamanan akun Anda.</div>

        <!-- Alert Status Integrasi -->
        <?php if(!empty($success_msg)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success_msg); ?></div>
        <?php endif; ?>
        <?php if(!empty($error_msg)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error_msg); ?></div>
        <?php endif; ?>

        <div class="settings-grid">
            <!-- Kolom Kiri: Avatar & Role Info -->
            <div class="profile-card">
                <div class="avatar-circle">
                    <?php 
                    $path_foto = "../assets/images/profil/" . $user['foto_profil'];
                    if (!empty($user['foto_profil']) && file_exists($path_foto)) {
                        $img_src = $path_foto;
                    } else {
                        $img_src = "../assets/images/profil/default_avatar.jpg";
                    }
                    ?>
                    <img src="<?= $img_src; ?>" alt="Foto Profil">
                </div>
                <!-- Perbaikan: Tambahkan class user-profile-name untuk kontrol warna terisolasi -->
                <h3 class="user-profile-name"><?= htmlspecialchars($user['nama_lengkap']); ?></h3>
                <p><?= htmlspecialchars($user['role']); ?></p>
            </div>

            <!-- Kolom Kanan: Detail Inputan Pengaturan -->
            <div class="form-panel">
                <form action="" method="POST" enctype="multipart/form-data">
                    
                    <div class="form-group">
                        <label>Username (Tidak Dapat Diubah)</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']); ?>" disabled style="opacity: 0.6; cursor: not-allowed;">
                    </div>

                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($user['nama_lengkap']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Nomor Telepon</label>
                        <input type="text" name="telepon" class="form-control" value="<?= htmlspecialchars($user['telepon']); ?>">
                    </div>

                    <div class="form-group">
                        <label>Alamat Pengiriman</label>
                        <textarea name="alamat" class="form-control"><?= htmlspecialchars($user['alamat']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Ganti Foto Profil (Format: JPG/JPEG/PNG)</label>
                        <input type="file" name="foto_profil" class="form-control" accept="image/png, image/jpeg, image/jpg" style="padding: 10px;">
                    </div>

                    <div class="section-divider"></div>
                    
                    <div class="form-group">
                        <label>Password Baru (Kosongkan jika tidak ingin diubah)</label>
                        <input type="password" name="new_password" class="form-control" placeholder="••••••••">
                    </div>

                    <div style="text-align: right; margin-top: 25px;">
                        <button type="submit" name="update_profile" class="btn-cyber">SIMPAN PERUBAHAN</button>
                    </div>

                </form>
            </div>
        </div>
    </div>

<?php
// Pemanggilan Footer Modular
include '../includes/footer.php';
?>