<?php
// index.php (Pintu Utama - Form Login Minimalis Neon Tech)
session_start();
require_once 'config/koneksi.php';

// Jika user sudah terlanjur login, langsung arahkan ke wilayahnya masing-masing
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'Admin') {
        header("Location: admin/dashboard.php");
        exit;
    } elseif ($_SESSION['role'] === 'Teknisi') {
        header("Location: teknisi/dashboard.php");
        exit;
    } elseif ($_SESSION['role'] === 'Pelanggan') {
        header("Location: pelanggan/dashboard.php");
        exit;
    }
}

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->execute(['username' => $username]);
    $row = $stmt->fetch();

    if ($row) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id']   = $row['id_user'];
            $_SESSION['username']  = $row['username'];
            $_SESSION['nama']      = $row['nama_lengkap'];
            $_SESSION['role']      = $row['role'];

            // PERBAIKAN BUG: Langsung redirect setelah session diset
            if ($row['role'] === 'Admin') {
                header("Location: admin/dashboard.php");
                exit;
            } elseif ($row['role'] === 'Teknisi') {
                header("Location: teknisi/dashboard.php");
                exit;
            } else {
                header("Location: pelanggan/dashboard.php");
                exit;
            }
        }
    }

    // Jika baris user tidak ditemukan atau password_verify bernilai false
    $error = true;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>INTEGRA TECH | SISTEM MANAJEMEN TOKO KOMPUTER </title>
    <!-- Menambahkan Orbitron untuk Judul dan Inter untuk Form -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --cyan-glow: #00f2fe;
            --purple-glow: #9d4edd;
            --primary-gradient: linear-gradient(135deg, var(--cyan-glow), var(--purple-glow)); 
            --bg-overlay: linear-gradient(rgba(10, 15, 30, 0.75), rgba(6, 8, 12, 0.85)); 
            --card-bg: rgba(22, 28, 45, 0.6); 
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
            position: relative;
            background-color: #06080c;
        }

        /* Latar Belakang Komponen / Sparepart Komputer Rig Premium */
        body::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background-image: var(--bg-overlay), 
                              url('https://images.unsplash.com/photo-1591488320449-011701bb6704?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            z-index: -1;
        }

        /* Kotak Panel Login Minimalis Sesuai Gambar Referensi */
        .login-box {
            background: var(--card-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 50px 40px;
            border-radius: 24px;
            width: 100%;
            max-width: 440px;
            border: 1px solid rgba(0, 242, 254, 0.15); /* Pendaran cyan tipis di pinggir kotak */
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6),
                        inset 0 0 15px rgba(0, 242, 254, 0.03);
            text-align: center;
        }

        /* Judul Menu Toko - Menggunakan Gradasi Warna Neon */
        h2 { 
            font-family: 'Orbitron', sans-serif;
            font-size: 2.3rem; 
            font-weight: 900; 
            margin-bottom: 8px; 
            letter-spacing: 6px;
            text-transform: uppercase;
            background: linear-gradient(135deg, #ffffff, var(--cyan-glow));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 0 8px rgba(0, 242, 254, 0.3));
        }

        /* Subtitle dengan warna Cyan Meredup */
        .subtitle { 
            color: #64748b; 
            font-size: 14px; 
            margin-bottom: 40px; 
            letter-spacing: 1px;
            font-weight: 500;
            text-transform: uppercase;
        }

        .form-group { 
            margin-bottom: 20px; 
            text-align: left; 
            position: relative; /* Untuk memposisikan ikon mata di dalam input */
        }

        input {
            width: 100%; 
            padding: 15px 18px; 
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            background: rgba(10, 15, 26, 0.7); 
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px; 
            color: #ffffff; 
            transition: all 0.3s ease;
        }

        /* Memberi ruang kanan pada input password agar teks tidak tertutup ikon mata */
        .input-password {
            padding-right: 50px;
        }

        /* Warna teks placeholder input */
        input::placeholder { color: #475569; }

        input:focus { 
            outline: none; 
            border-color: var(--cyan-glow); 
            background: rgba(10, 15, 26, 0.9);
            box-shadow: 0 0 10px rgba(0, 242, 254, 0.2);
            color: var(--cyan-glow); /* Teks yang diketik berubah jadi cyan cerah saat fokus */
        }

        /* ==========================================
           DESAIN TOMBOL MATA (PASSWORD TOGGLE)
           ========================================== */
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #00f2fe; /* Warna Cyan Terang Neon */
            font-size: 18px;
            cursor: pointer;
            padding: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            /* Memberikan Efek Neon Glow Berpijar */
            filter: drop-shadow(0 0 6px rgba(0, 242, 254, 0.8));
            opacity: 0.95;
            z-index: 10;
        }

        .toggle-password:hover {
            color: #ffffff;
            filter: drop-shadow(0 0 10px #00f2fe);
            transform: translateY(-50%) scale(1.15);
        }

        /* Wadah Tautan Lupa Password */
        .forgot-container {
            display: flex; 
            justify-content: flex-end; 
            margin-top: -10px; 
            margin-bottom: 30px;
        }

        .link-forgot {
            font-size: 13px; 
            color: #475569; 
            text-decoration: none; 
            transition: color 0.2s ease;
        }
        
        .link-forgot:hover { color: var(--purple-glow); text-shadow: 0 0 5px rgba(157, 78, 221, 0.5); }

        /* Tombol Utama (Initialize Core) */
        .btn-login {
            width: 100%; 
            padding: 15px; 
            font-family: 'Orbitron', sans-serif; 
            font-size: 15px;
            font-weight: 700;
            background: var(--primary-gradient);
            border: none; 
            border-radius: 12px; 
            color: #06080c; /* Teks gelap di atas tombol terang agar kontras tinggi */
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            letter-spacing: 1px;
        }

        .btn-login:hover { 
            transform: translateY(-1px);
            box-shadow: 0 0 20px rgba(0, 242, 254, 0.4);
        }

        .separator { 
            margin: 30px 0 20px 0; 
            color: #334155; 
            font-size: 13px; 
        }

        /* Tombol Buat Akun Pelanggan Berwarna Cyan Sesuai Referensi Gambar */
        .btn-register {
            display: inline-block;
            width: 100%; 
            padding: 15px; 
            color: var(--cyan-glow); 
            font-family: 'Inter', sans-serif;
            text-decoration: none; 
            font-weight: 600; 
            font-size: 15px; 
            border-radius: 12px; 
            border: 1px solid rgba(0, 242, 254, 0.2);
            background: rgba(0, 242, 254, 0.01); 
            transition: all 0.3s ease;
            text-shadow: 0 0 8px rgba(0, 242, 254, 0.3);
        }

        .btn-register:hover { 
            background: rgba(0, 242, 254, 0.08); 
            border-color: var(--cyan-glow);
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.2);
        }

        .alert-error {
            background: rgba(244, 63, 94, 0.15); 
            border: 1px solid #f43f5e;
            color: #fda4af; 
            padding: 12px; 
            border-radius: 12px;
            font-size: 14px; 
            margin-bottom: 20px;
            font-weight: 500;
        }
    </style>
</head>
<body>

    <div class="login-box">
        <h2>INTEGRA TECH</h2>
        <p class="subtitle">SISTEM MANAJEMEN TOKO KOMPUTER</p>
        
        <?php if(isset($error)) : ?>
            <div class="alert-error">DECRYPT ERROR: Terminal ID atau Sandi salah!</div>
        <?php endif; ?>
        
        <form action="" method="post">
            <div class="form-group">
                <input type="text" name="username" placeholder="Terminal ID / Username" required autocomplete="off">
            </div>

            <div class="form-group">
                <input type="password" name="password" id="passwordInput" class="input-password" placeholder="Access Crypt / Password" required>
                <!-- Tombol Mata Berwarna Cyan Neon Terang -->
                <button type="button" class="toggle-password" id="toggleBtn" onclick="togglePasswordVisibility()" aria-label="Toggle password visibility">
                    👁️
                </button>
            </div>

            <div class="forgot-container">
                <a href="auth/forgot_password.php" class="link-forgot">Forgot Password?</a>
            </div>

            <button type="submit" name="login" class="btn-login">LOGIN </button>
        </form>

        <div class="separator">Belum terdaftar?</div>

        <a href="auth/register.php" class="btn-register">Buat Akun Pelanggan </a>
    </div>

    <script>
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('passwordInput');
            const toggleBtn = document.getElementById('toggleBtn');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleBtn.innerHTML = '🙈'; // Ikon mata tertutup
            } else {
                passwordInput.type = 'password';
                toggleBtn.innerHTML = '👁️'; // Ikon mata terbuka
            }
        }
    </script>

</body>
</html>