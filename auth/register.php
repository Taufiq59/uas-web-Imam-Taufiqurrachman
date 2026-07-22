<?php
// auth/register.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika user sudah login, arahkan ke dashboard masing-masing
if (isset($_SESSION['role'])) {
    header("Location: ../" . strtolower($_SESSION['role']) . "/dashboard.php");
    exit();
}

// Menghubungkan ke database dengan PDO
require_once '../config/koneksi.php'; 

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $email        = trim($_POST['email']);
    $username     = trim($_POST['username']);
    $password     = $_POST['password'];
    $telepon      = trim($_POST['telepon']);
    $alamat       = trim($_POST['alamat']);
    
    // Peran dikunci sebagai 'Pelanggan'
    $role = 'Pelanggan'; 

    if (!empty($username) && !empty($password) && !empty($nama_lengkap) && !empty($email)) {
        try {
            // 1. Cek apakah username atau email sudah terdaftar menggunakan PDO
            $check_stmt = $pdo->prepare("SELECT id_user, username, email FROM users WHERE username = :username OR email = :email LIMIT 1");
            $check_stmt->execute([
                ':username' => $username,
                ':email'    => $email
            ]);
            $existing_user = $check_stmt->fetch();
            
            if ($existing_user) {
                if ($existing_user['username'] === $username) {
                    $error_message = "Username sudah digunakan oleh mainframe lain!";
                } else if ($existing_user['email'] === $email) {
                    $error_message = "Alamat email sudah terdaftar di sistem terminal!";
                }
            } else {
                // 2. Amankan password menggunakan enkripsi password_hash()
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // 3. Insert data menggunakan Prepared Statements PDO termasuk kolom email
                $insert_sql = "INSERT INTO users (username, email, password, role, nama_lengkap, telepon, alamat) 
                               VALUES (:username, :email, :password, :role, :nama_lengkap, :telepon, :alamat)";
                
                $insert_stmt = $pdo->prepare($insert_sql);
                $insert_stmt->execute([
                    ':username'     => $username,
                    ':email'        => $email,
                    ':password'     => $hashed_password,
                    ':role'         => $role,
                    ':nama_lengkap' => $nama_lengkap,
                    ':telepon'      => !empty($telepon) ? $telepon : null,
                    ':alamat'       => !empty($alamat) ? $alamat : null
                ]);

                // Menampilkan SweetAlert2 jika sukses
                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            title: 'ACCESS GRANTED',
                            text: 'Akun Pelanggan berhasil didaftarkan!',
                            icon: 'success',
                            background: '#0b0f19',
                            color: '#f1f5f9',
                            confirmButtonColor: '#00f2fe'
                        }).then(() => {
                            window.location.href = '../index.php';
                        });
                    });
                </script>";
            }
        } catch (PDOException $e) {
            $error_message = "Gagal menyuntikkan data ke database sistem: " . $e->getMessage();
        }
    } else {
        $error_message = "Kolom Nama Lengkap, Email, Username, dan Password wajib diisi!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CYBERCORE - Register Terminal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@700;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            margin: 0; padding: 0; background-color: #06080c; font-family: 'Inter', sans-serif; color: #f1f5f9;
            display: flex; justify-content: center; align-items: center; min-height: 100vh;
            background-image: radial-gradient(circle at 50% 50%, rgba(0, 242, 254, 0.03) 0%, transparent 80%);
            padding: 20px 0;
        }
        .register-container { width: 100%; max-width: 450px; background: #0b0f19; border: 1px solid rgba(0, 242, 254, 0.15); border-radius: 20px; padding: 40px 30px; box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5); box-sizing: border-box; }
        .brand-header { text-align: center; margin-bottom: 30px; }
        .brand-logo { width: 48px; height: 48px; background: rgba(0, 242, 254, 0.1); border-radius: 12px; margin: 0 auto 15px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(0, 242, 254, 0.2); color: #00f2fe; font-size: 22px; }
        .brand-title { font-family: 'Orbitron', sans-serif; font-size: 1.4rem; font-weight: 900; color: #ffffff; margin: 0; letter-spacing: 2px; text-shadow: 0 0 10px rgba(0, 242, 254, 0.2); }
        .brand-subtitle { color: #00f2fe; font-family: 'Orbitron', sans-serif; font-size: 0.7rem; margin: 5px 0 0 0; font-weight: 700; letter-spacing: 1px; }
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; font-family: 'Orbitron', sans-serif; font-size: 0.65rem; font-weight: 800; color: #475569; margin-bottom: 8px; letter-spacing: 0.5px; text-transform: uppercase; }
        .form-input { width: 100%; background: #06080c; border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 10px; padding: 12px 16px; color: #ffffff; font-size: 0.9rem; box-sizing: border-box; transition: all 0.3s ease; }
        .form-input:focus { outline: none; border-color: #00f2fe; background: rgba(0, 242, 254, 0.02); box-shadow: 0 0 10px rgba(0, 242, 254, 0.1); }
        textarea.form-input { resize: none; min-height: 80px; }
        .alert-error { background: rgba(244, 63, 94, 0.1); border: 1px solid rgba(244, 63, 94, 0.2); color: #f43f5e; padding: 12px; border-radius: 10px; font-size: 0.8rem; margin-bottom: 20px; text-align: center; font-weight: 500; font-family: 'Orbitron', sans-serif; }
        .btn-submit { width: 100%; background: #00f2fe; color: #0b0f19; font-family: 'Orbitron', sans-serif; font-size: 0.9rem; font-weight: 800; padding: 14px; border: none; border-radius: 10px; cursor: pointer; transition: all 0.3s ease; margin-top: 10px; letter-spacing: 0.5px; }
        .btn-submit:hover { box-shadow: 0 0 15px rgba(0, 242, 254, 0.5); opacity: 0.9; background: #ffffff; }
        .redirect-link { text-align: center; margin-top: 25px; font-size: 0.8rem; color: #64748b; }
        .redirect-link a { color: #00f2fe; text-decoration: none; font-weight: 600; transition: all 0.2s; font-family: 'Orbitron', sans-serif; font-size: 0.75rem; }
        .redirect-link a:hover { text-shadow: 0 0 5px rgba(0, 242, 254, 0.4); }
    </style>
</head>
<body>

<div class="register-container">
    <div class="brand-header">
        <div class="brand-logo">🖥️</div>
        <h2 class="brand-title">INTEGRA TECH</h2>
        <p class="brand-subtitle">BUAT AKUN PELANGGAN</p>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert-error"><?= $error_message; ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="form-group">
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="nama_lengkap" class="form-input" placeholder="Masukkan nama lengkap" required>
        </div>

        <div class="form-group">
            <label class="form-label">Secure Email Address</label>
            <input type="email" name="email" class="form-input" placeholder="nama@email.com" required>
        </div>

        <div class="form-group">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-input" placeholder="Buat kode ID / Username" required>
        </div>

        <div class="form-group">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-input" placeholder="••••••••" required>
        </div>

        <div class="form-group">
            <label class="form-label">Nomor Telepon</label>
            <input type="text" name="telepon" class="form-input" placeholder="Contoh: 08123456xxx">
        </div>

        <div class="form-group">
            <label class="form-label">Alamat Pengiriman</label>
            <textarea name="alamat" class="form-input" placeholder="Alamat lengkap untuk pengiriman komponen..."></textarea>
        </div>

        <button type="submit" class="btn-submit">REGISTRASI</button>
    </form>

    <div class="redirect-link">
        Sudah memiliki akun? <a href="../index.php">LOGIN</a>
    </div>
</div>

</body>
</html>