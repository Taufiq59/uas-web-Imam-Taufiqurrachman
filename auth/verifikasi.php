<?php
// auth/verifikasi.php - Fitur Verifikasi Email
session_start();
include '../config/koneksi.php';

$token = trim($_GET['token'] ?? '');
$message = "";
$status = "";

// Pastikan kolom verification_token & is_verified tersedia di tabel users
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS verification_token VARCHAR(64) NULL");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_verified TINYINT(1) DEFAULT 1");
} catch (Exception $e) {
    // Abaikan jika sudah ada
}

if (!empty($token)) {
    try {
        $stmt = $pdo->prepare("SELECT id_user, email, nama_lengkap, is_verified FROM users WHERE verification_token = :token");
        $stmt->execute([':token' => $token]);
        $user = $stmt->fetch();

        if ($user) {
            if ($user['is_verified'] == 1) {
                $status = "info";
                $message = "EMAIL_ALREADY_VERIFIED: Alamat email {$user['email']} sudah terverifikasi sebelumnya.";
            } else {
                $update = $pdo->prepare("UPDATE users SET is_verified = 1, verification_token = NULL WHERE id_user = :id");
                $update->execute([':id' => $user['id_user']]);

                $status = "success";
                $message = "VERIFICATION_SUCCESS: Terima kasih {$user['nama_lengkap']}, email ({$user['email']}) berhasil diverifikasi!";
            }
        } else {
            $status = "error";
            $message = "INVALID_TOKEN: Token verifikasi tidak valid atau telah kedaluwarsa.";
        }
    } catch (PDOException $e) {
        $status = "error";
        $message = "SYSTEM_ERROR: Gagal memproses verifikasi email.";
    }
} else {
    $status = "error";
    $message = "MISSING_TOKEN: Silakan sertakan token verifikasi dari email Anda.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email // Integra Tech</title>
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
            max-width: 460px;
            padding: 35px;
            background: rgba(11, 15, 25, 0.75);
            border: 1px solid rgba(0, 242, 254, 0.2);
            border-radius: 20px;
            box-shadow: 0 0 30px rgba(0, 242, 254, 0.08);
            backdrop-filter: blur(12px);
            text-align: center;
        }
        .header-title h2 {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.4rem;
            color: #ffffff;
            text-shadow: 0 0 12px rgba(0, 242, 254, 0.3);
            margin-bottom: 15px;
        }
        .alert-box {
            padding: 16px;
            border-radius: 12px;
            font-size: 0.85rem;
            margin-bottom: 25px;
            line-height: 1.5;
        }
        .alert-success { background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; color: #10b981; }
        .alert-info { background: rgba(59, 130, 246, 0.1); border: 1px solid #3b82f6; color: #60a5fa; }
        .alert-error { background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #ef4444; }
        .btn-login {
            display: inline-block;
            background: #00f2fe;
            color: #0b0f19;
            padding: 12px 25px;
            border-radius: 10px;
            font-family: 'Orbitron', sans-serif;
            font-size: 0.85rem;
            font-weight: 800;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .btn-login:hover { background: #ffffff; box-shadow: 0 0 15px rgba(0, 242, 254, 0.5); }
    </style>
</head>
<body>

    <div class="auth-container">
        <div class="header-title">
            <h2>VERIFIKASI EMAIL</h2>
        </div>

        <div class="alert-box <?= $status === 'success' ? 'alert-success' : ($status === 'info' ? 'alert-info' : 'alert-error'); ?>">
            <?= htmlspecialchars($message); ?>
        </div>

        <a href="../index.php" class="btn-login">LOGIN KE TERMINAL</a>
    </div>

</body>
</html>
