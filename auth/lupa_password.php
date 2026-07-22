<?php
// auth/lupa_password.php - Fitur Token-Based Password Reset via Email
session_start();
include '../config/koneksi.php';
require_once '../notifikasi.php';

$message = "";
$status = "";
$reset_link_simulated = "";

// Pastikan kolom reset_token & reset_token_expiry tersedia di tabel users
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_token VARCHAR(64) NULL");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_token_expiry DATETIME NULL");
} catch (Exception $e) {
    // Abaikan jika sudah ada atau DB permission terikat
}

if (isset($_POST['kirim_reset'])) {
    $email = trim($_POST['email']);

    if (!empty($email)) {
        try {
            $stmt = $pdo->prepare("SELECT id_user, nama_lengkap FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user) {
                // Generate token unik 32 karakter
                $token = bin2hex(random_bytes(16));
                $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $update_stmt = $pdo->prepare("UPDATE users SET reset_token = :token, reset_token_expiry = :expiry WHERE id_user = :id_user");
                $update_stmt->execute([
                    ':token' => $token,
                    ':expiry' => $expiry,
                    ':id_user' => $user['id_user']
                ]);

                // Buat link reset
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'];
                $reset_link = "$protocol://$host/toko_komputer/auth/reset_password.php?token=$token";
                $reset_link_simulated = $reset_link;

                // Kirim notifikasi email via helper
                kirimNotifikasiEmail($email, "Reset Kata Sandi // CYBERCORE", "Halo {$user['nama_lengkap']},\n\nPermintaan reset kata sandi Anda telah diterima. Klik tautan berikut untuk membuat kata sandi baru (Berlaku 1 jam):\n$reset_link\n\nJika Anda tidak meminta ini, abaikan pesan ini.");

                $status = "success";
                $message = "SUCCESS: Link reset password telah dikirimkan ke email ($email).";
            } else {
                $status = "error";
                $message = "ACCESS_DENIED: Alamat email tidak terdaftar.";
            }
        } catch (PDOException $e) {
            $status = "error";
            $message = "SYSTEM_ERROR: Gagal memproses permintaan: " . $e->getMessage();
        }
    } else {
        $status = "error";
        $message = "ERROR: Silakan masukkan email terdaftar.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi  Integra Tech</title>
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
            min-height: 100vh;
            padding: 20px;
        }
        .auth-container {
            width: 100%;
            max-width: 440px;
            padding: 30px;
            background: rgba(11, 15, 25, 0.75);
            border: 1px solid rgba(0, 242, 254, 0.2);
            border-radius: 20px;
            box-shadow: 0 0 30px rgba(0, 242, 254, 0.08);
            backdrop-filter: blur(12px);
        }
        .header-title { text-align: center; margin-bottom: 25px; }
        .header-title h2 {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.4rem;
            color: #ffffff;
            text-shadow: 0 0 12px rgba(0, 242, 254, 0.3);
        }
        .header-title p { color: #64748b; font-size: 0.8rem; margin-top: 6px; }
        .alert-box {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.8rem;
            margin-bottom: 20px;
            line-height: 1.4;
        }
        .alert-success { background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; color: #10b981; }
        .alert-error { background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #ef4444; }
        .token-simulation {
            background: rgba(0, 242, 254, 0.05);
            border: 1px dashed #00f2fe;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            word-break: break-all;
            font-size: 0.75rem;
            color: #00f2fe;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-family: 'Orbitron', sans-serif;
            font-size: 0.65rem;
            color: #64748b;
            margin-bottom: 8px;
            letter-spacing: 1px;
        }
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            background: rgba(6, 8, 12, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            color: #ffffff;
            font-size: 0.9rem;
        }
        .form-group input:focus { outline: none; border-color: #00f2fe; box-shadow: 0 0 10px rgba(0, 242, 254, 0.2); }
        .btn-submit {
            width: 100%;
            background: #00f2fe;
            color: #0b0f19;
            border: none;
            padding: 12px;
            border-radius: 10px;
            font-family: 'Orbitron', sans-serif;
            font-size: 0.85rem;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-submit:hover { background: #ffffff; box-shadow: 0 0 15px rgba(0, 242, 254, 0.5); }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #64748b;
            text-decoration: none;
            font-size: 0.8rem;
            font-family: 'Orbitron', sans-serif;
        }
        .back-link:hover { color: #00f2fe; }
    </style>
</head>
<body>

    <div class="auth-container">
        <div class="header-title">
            <h2>LUPA KATA SANDI</h2>
            <p>Masukkan email terdaftar untuk menerima link reset kata sandi unik.</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert-box <?= $status === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($reset_link_simulated)): ?>
            <div class="token-simulation">
                <strong>[SMTP/EMAIL SIMULATION LINK]:</strong><br>
                <a href="<?= $reset_link_simulated ?>" style="color:#00f2fe; font-weight:bold;"><?= $reset_link_simulated ?></a>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label for="email">ALAMAT EMAIL TERDAFTAR</label>
                <input type="email" id="email" name="email" placeholder="nama@email.com" required>
            </div>

            <button type="submit" name="kirim_reset" class="btn-submit">
                Kirim Link Reset Password
            </button>
        </form>

        <a href="../index.php" class="back-link">← KEMBALI KE LOGIN</a>
    </div>

</body>
</html>
