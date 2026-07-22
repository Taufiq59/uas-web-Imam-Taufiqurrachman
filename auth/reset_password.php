<?php
// auth/reset_password.php - Halaman Reset Password Berbasis Token Unik
session_start();
include '../config/koneksi.php';
require_once '../notifikasi.php';

$token = trim($_GET['token'] ?? '');
$message = "";
$status = "";
$valid_token = false;
$user_id = null;

if (!empty($token)) {
    try {
        $stmt = $pdo->prepare("SELECT id_user, email, reset_token_expiry FROM users WHERE reset_token = :token");
        $stmt->execute([':token' => $token]);
        $user = $stmt->fetch();

        if ($user) {
            $now = date('Y-m-d H:i:s');
            if ($user['reset_token_expiry'] >= $now) {
                $valid_token = true;
                $user_id = $user['id_user'];
            } else {
                $status = "error";
                $message = "TOKEN_EXPIRED: Token reset password telah kedaluwarsa. Silakan minta link baru.";
            }
        } else {
            $status = "error";
            $message = "INVALID_TOKEN: Token reset password tidak valid.";
        }
    } catch (PDOException $e) {
        $status = "error";
        $message = "SYSTEM_ERROR: Gagal memverifikasi token.";
    }
} else {
    $status = "error";
    $message = "MISSING_TOKEN: Tautan reset password tidak lengkap.";
}

if (isset($_POST['submit_new_password']) && $valid_token && $user_id) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (!empty($new_password) && $new_password === $confirm_password) {
        try {
            $hashed = password_hash($new_password, PASSWORD_BCRYPT);
            $update = $pdo->prepare("UPDATE users SET password = :pass, reset_token = NULL, reset_token_expiry = NULL WHERE id_user = :id");
            $update->execute([':pass' => $hashed, ':id' => $user_id]);

            $status = "success";
            $message = "SUCCESS: Kata sandi berhasil diperbarui! Silakan login kembali dengan kata sandi baru Anda.";
            $valid_token = false; // Mencegah submit ulang dengan token sama
        } catch (PDOException $e) {
            $status = "error";
            $message = "SYSTEM_ERROR: Gagal memperbarui kata sandi.";
        }
    } else {
        $status = "error";
        $message = "ERROR: Konfirmasi kata sandi tidak cocok.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Kata Sandi Baru // Cybercore</title>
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
            <h2>RESET_KATA_SANDI</h2>
            <p>Buat kata sandi baru untuk akun terverifikasi Anda.</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert-box <?= $status === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($valid_token): ?>
            <form action="" method="POST">
                <div class="form-group">
                    <label for="new_password">KATA SANDI BARU</label>
                    <input type="password" id="new_password" name="new_password" placeholder="••••••••" required minlength="6">
                </div>

                <div class="form-group">
                    <label for="confirm_password">KONFIRMASI KATA SANDI BARU</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="••••••••" required minlength="6">
                </div>

                <button type="submit" name="submit_new_password" class="btn-submit">
                    Simpan Kata Sandi Baru
                </button>
            </form>
        <?php endif; ?>

        <a href="../index.php" class="back-link">← KEMBALI KE LOGIN</a>
    </div>

</body>
</html>
