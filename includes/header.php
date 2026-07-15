<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi dasar: jika belum login, tendang ke halaman utama
if (!isset($_SESSION['role'])) {
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CYBERCORE Mainframe</title>
    <!-- Google Fonts: Orbitron untuk aksen tech, Inter untuk UI umum -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@700;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #06080c;
            color: #f1f5f9;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* Efek Glow pada Header saat Hover / Scroll (Sticky) */
        header {
            transition: box-shadow 0.3s ease, border-color 0.3s ease;
        }
        
        header:hover {
            box-shadow: 0 8px 25px -5px rgba(0, 242, 254, 0.15);
            border-bottom: 1px solid rgba(0, 242, 254, 0.3) !important;
        }

        /* Animasi Keren pada Avatar Komputer */
        .avatar-wrapper {
            position: relative;
            padding: 2px;
            border-radius: 12px; /* Model kotak melengkung modern ala panel PC */
            background: linear-gradient(135deg, #00f2fe, #9d4edd);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .avatar-wrapper:hover {
            transform: scale(1.05) translateY(-1px);
            box-shadow: 0 0 12px rgba(0, 242, 254, 0.4);
        }

        .avatar-box {
            width: 34px; 
            height: 34px; 
            background: #0b0f19; 
            border-radius: 10px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            color: #00f2fe; 
            font-family: 'Orbitron', sans-serif;
            font-weight: 800;
            font-size: 13px;
            border: 2px solid #0b0f19;
            letter-spacing: 0.5px;
        }

        /* Tata letak pembungkus konten utama (Sidebar + Main Content Area) */
        .mainframe-container {
            display: flex;
            flex: 1;
            width: 100%;
            overflow: hidden;
            position: relative;
        }
    </style>
</head>
<body>

<header style="
    background: rgba(11, 15, 25, 0.85); 
    backdrop-filter: blur(16px); 
    -webkit-backdrop-filter: blur(16px); 
    color: #f1f5f9; 
    padding: 0.9rem 2.5rem; 
    display: flex; 
    justify-content: space-between; 
    align-items: center; 
    border-bottom: 1px solid rgba(255, 255, 255, 0.06); 
    position: sticky; 
    top: 0; 
    z-index: 999;
">
    <!-- Bagian Kiri: Identitas Brand / Sistem Toko Komputer -->
    <div class="header-left" style="display: flex; align-items: center; gap: 12px;">
        <div style="width: 4px; height: 18px; background: #00f2fe; border-radius: 10px; box-shadow: 0 0 8px #00f2fe;"></div>
        <span style="
            font-family: 'Orbitron', sans-serif;
            font-weight: 900; 
            letter-spacing: 2px; 
            font-size: 1.1rem;
            color: #ffffff;
            text-transform: uppercase;
        ">
            INTEGRA TECH <span style="color: #00f2fe; font-weight: 700; font-size: 0.85rem; tracking: 1px;"> |SISTEM MANAJEMENT</span>
        </span>
    </div>

    <!-- Bagian Kanan: User Profile & Notification Area -->
    <div class="header-right" style="display: flex; align-items: center; gap: 20px;">
        <!-- Notifikasi Badge (Warna Pink/Rose dipertahankan karena kontras & cocok dengan tema dark) -->
        <div style="position: relative; cursor: pointer; color: #475569; transition: color 0.2s;" onmouseover="this.style.color='#00f2fe'" onmouseout="this.style.color='#475569'">
            <span style="font-size: 1.2rem;">🔔</span>
            <span style="position: absolute; top: -1px; right: -1px; width: 8px; height: 8px; background: #f43f5e; border-radius: 50%; border: 2px solid #0b0f19; box-shadow: 0 0 6px #f43f5e;"></span>
        </div>

        <!-- Info Pengguna Komputer -->
        <div style="display: flex; align-items: center; gap: 14px; padding-left: 20px; border-left: 1px solid rgba(255, 255, 255, 0.08);">
            <div style="text-align: right; line-height: 1.2;">
                <p style="margin: 0; font-size: 0.85rem; font-weight: 600; color: #f1f5f9; letter-spacing: 0.3px;">
                    <?= htmlspecialchars($_SESSION['nama']); ?>
                </p>
                <small style="font-size: 0.65rem; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #9d4edd;">
                    <?= $_SESSION['role']; ?>
                </small>
            </div>
            
            <!-- Avatar Kotak Melengkung dengan Efek Gradasi Futuristik -->
            <div class="avatar-wrapper">
                <div class="avatar-box">
                    <?= strtoupper(substr($_SESSION['nama'], 0, 2)); ?>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Wrapper Utama untuk menyatukan Sidebar dan Konten (Akan ditutup di footer) -->
<div class="mainframe-container">