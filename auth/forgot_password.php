<?php
// auth/forgot_password.php
session_start();

// Menghubungkan ke konfigurasi database PDO Anda
include '../config/koneksi.php'; 

$message = "";
$status = "";

if (isset($_POST['reset_password'])) {
    $email = trim($_POST['email']);
    $new_password = $_POST['new_password'];

    if (!empty($email) && !empty($new_password)) {
        try {
            // 1. Cek apakah email terdaftar di database
            $stmt = $pdo->prepare("SELECT id_user FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user) {
                // 2. Enkripsi password baru menggunakan bcrypt ($2y$10$)
                $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

                // 3. Langsung update password di database[cite: 1]
                $update_stmt = $pdo->prepare("UPDATE users SET password = :password WHERE email = :email");
                $update_stmt->execute([
                    ':password' => $hashed_password,
                    ':email' => $email
                ]);

                $status = "success";
                $message = "SUCCESS: Kata sandi terminal berhasil diperbarui. Silakan login kembali.";
            } else {
                $status = "error";
                $message = "ACCESS_DENIED: Alamat email tidak terdaftar dalam database.";
            }
        } catch (PDOException $e) {
            $status = "error";
            $message = "SYSTEM_ERROR: Gagal memperbarui data mainframe.";
        }
    } else {
        $status = "error";
        $message = "ERROR: Semua kolom input wajib diisi.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password // Cybercore</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Orbitron:wght@700;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            background-color: #06080c;
            color: #f1f5f9;
            font-family: 'Inter', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            overflow: hidden;
        }

        .auth-container {
            width: 100%;
            max-width: 400px;
            padding: 30px;
            background: rgba(11, 15, 25, 0.6);
            border: 1px solid rgba(0, 242, 254, 0.15);
            border-radius: 20px;
            box-shadow: 0 0 30px rgba(0, 242, 254, 0.05);
            backdrop-filter: blur(10px);
        }

        .header-title {
            text-align: center;
            margin-bottom: 25px;
        }

        .header-title h2 {
            font-family: 'Orbitron', sans-serif;
            font-weight: 900;
            font-size: 1.4rem;
            letter-spacing: 1px;
            color: #ffffff;
            text-shadow: 0 0 12px rgba(0, 242, 254, 0.25);
        }

        .header-title p {
            color: #64748b;
            font-size: 0.8rem;
            margin-top: 6px;
        }

        .alert-box {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.75rem;
            font-family: 'Orbitron', sans-serif;
            margin-bottom: 20px;
            font-weight: 700;
            line-height: 1.4;
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.05);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #10b981;
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.05);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #ef4444;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-family: 'Orbitron', sans-serif;
            font-size: 0.65rem;
            font-weight: 800;
            color: #475569;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            background: rgba(6, 8, 12, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            color: #ffffff;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #00f2fe;
            box-shadow: 0 0 10px rgba(0, 242, 254, 0.2);
            background: rgba(6, 8, 12, 0.8);
        }

        .btn-reset {
            width: 100%;
            background: #00f2fe;
            color: #0b0f19;
            border: 1px solid #00f2fe;
            padding: 12px;
            border-radius: 10px;
            font-family: 'Orbitron', sans-serif;
            font-size: 0.85rem;
            font-weight: 800;
            letter-spacing: 0.5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-reset:hover {
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.5);
            background: #ffffff;
            border-color: #ffffff;
        }

        .back-to-login {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #475569;
            text-decoration: none;
            font-size: 0.75rem;
            font-weight: 700;
            font-family: 'Orbitron', sans-serif;
            transition: all 0.25s ease;
        }

        .back-to-login:hover {
            color: #00f2fe;
            text-shadow: 0 0 8px rgba(0, 242, 254, 0.4);
        }
    </style>
</head>
<body>

    <div class="auth-container">
        <div class="header-title">
            <h2>UBAH PASSWORD </h2>
            <p>Masukkan email terdaftar dan kata sandi baru untuk memperbarui sistem.</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert-box <?= $status === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label for="email">REGISTRASI EMAIL ADDRESS</label>
                <input type="email" id="email" name="email" placeholder="nama@email.com" required>
            </div>

            <div class="form-group">
                <label for="new_password">NEW PASSWORD</label>
                <input type="password" id="new_password" name="new_password" placeholder="••••••••" required>
            </div>

            <button type="submit" name="reset_password" class="btn-reset">
                Eksekusi Perubahan Sandi
            </button>
        </form>

        <a href="../index.php" class="back-to-login">
            ← KEMBALI KE HALAMAN LOGIN
        </a>
    </div>

</body>
</html>