<?php
// includes/header.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['role'])) {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../notifikasi.php';

$current_role = $_SESSION['role'];
$current_user_name = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'User';
$current_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (isset($_SESSION['id_user']) ? $_SESSION['id_user'] : null);

$unread_notifications = getActiveNotifications($pdo, $current_role, $current_user_id);
$total_unread = count($unread_notifications);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CYBERCORE Mainframe</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@700;900&display=swap" rel="stylesheet">
    
    <style>
        /* ==================== 1. DARK MODE (DEFAULT PERTAMA KALI LOGIN) ==================== */
        :root {
            --bg-body: #06080c;
            --bg-header: rgba(11, 15, 25, 0.85);
            --bg-card: #0b0f19;
            --bg-footer: #0b0f19;
            --bg-hover: rgba(0, 242, 254, 0.08);
            --text-main: #f1f5f9;
            --text-muted: #64748b;
            --text-sub: #cbd5e1;
            --border-color: rgba(255, 255, 255, 0.08);
            --cyan-accent: #00f2fe;
            --purple-accent: #9d4edd;
            --shadow-color: rgba(0, 242, 254, 0.15);
        }

        /* ==================== 2. LIGHT MODE OVERRIDES ==================== */
        body.light-mode {
            --bg-body: #f0f4f8 !important;          /* Ice Blue Soft */
            --bg-header: rgba(255, 255, 255, 0.95) !important;
            --bg-card: #ffffff !important;          /* Latar Kontainer Putih */
            --bg-footer: #e2e8f0 !important;
            --bg-hover: rgba(2, 132, 199, 0.08) !important;
            
            --text-main: #0f172a !important;       /* Slate Hitam Pekat */
            --text-muted: #334155 !important;      /* Slate Gelap */
            --text-sub: #1e293b !important;        /* Slate Pekat */
            --border-color: #cbd5e1 !important;
            --cyan-accent: #0284c7 !important;     /* Cyan/Biru Pekat */
            --purple-accent: #7e22ce !important;   /* Ungu Pekat */
            --shadow-color: rgba(0, 0, 0, 0.05) !important;
        }

        /* Base Reset & Styling Body */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: var(--bg-body) !important; 
            color: var(--text-main) !important; 
            height: 100vh; 
            display: flex; 
            flex-direction: column; 
            overflow: hidden; 
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* ==================== 3. OVERRIDE KONTAINER LIGHT MODE ==================== */
        body.light-mode sidebar,
        body.light-mode .sidebar,
        body.light-mode aside,
        body.light-mode main,
        body.light-mode .card,
        body.light-mode .panel,
        body.light-mode .box,
        body.light-mode .stat-card,
        body.light-mode .content-wrapper,
        body.light-mode [class*="card"],
        body.light-mode [class*="box"],
        body.light-mode [class*="panel"],
        body.light-mode [class*="container"] {
            background-color: var(--bg-card) !important;
            background: var(--bg-card) !important;
            color: var(--text-main) !important;
            border-color: var(--border-color) !important;
        }

        body.light-mode div[style*="background: #06080c"],
        body.light-mode div[style*="background:#06080c"],
        body.light-mode div[style*="background: #0b0f19"],
        body.light-mode div[style*="background:#0b0f19"],
        body.light-mode div[style*="background: #0d1322"],
        body.light-mode div[style*="background:#0d1322"] {
            background-color: #f8fafc !important;
            background: #f8fafc !important;
            border: 1px solid var(--border-color) !important;
        }

        /* ==================== 4. PERBAIKAN TEKS (LIGHT MODE) ==================== */
        body.light-mode [style*="color: #64748b"],
        body.light-mode [style*="color:#64748b"],
        body.light-mode [style*="color: #94a3b8"],
        body.light-mode [style*="color:#94a3b8"],
        body.light-mode [style*="color: #cbd5e1"],
        body.light-mode [style*="color:#cbd5e1"],
        body.light-mode .text-muted,
        body.light-mode small,
        body.light-mode time,
        body.light-mode .date,
        body.light-mode .timestamp {
            color: #334155 !important;
            opacity: 1 !important;
        }

        body.light-mode th,
        body.light-mode thead tr,
        body.light-mode .table-header {
            color: #0f172a !important;
        }

        body.light-mode [style*="color: #00f2fe"],
        body.light-mode [style*="color:#00f2fe"],
        body.light-mode [style*="color: #38bdf8"],
        body.light-mode [style*="color:#38bdf8"],
        body.light-mode [style*="color: cyan"] {
            color: #0284c7 !important;
            text-shadow: none !important;
        }

        body.light-mode [style*="color: #ffffff"],
        body.light-mode [style*="color:#ffffff"],
        body.light-mode [style*="color: #f1f5f9"],
        body.light-mode [style*="color:#f1f5f9"] {
            color: #0f172a !important;
        }

        body.light-mode input, 
        body.light-mode select, 
        body.light-mode textarea {
            background-color: #ffffff !important;
            color: #0f172a !important;
            border: 1px solid #cbd5e1 !important;
            box-shadow: none !important;
        }

        body.light-mode input::placeholder {
            color: #64748b !important;
        }

        /* ==================== 5. OVERRIDE FOOTER ==================== */
        body.light-mode footer,
        body.light-mode .footer {
            background-color: var(--bg-footer) !important;
            background: var(--bg-footer) !important;
            border-color: var(--border-color) !important;
        }

        /* ==================== 6. HEADER & TOOLBAR STYLING ==================== */
        header { 
            background: var(--bg-header) !important;
            border-bottom: 1px solid var(--border-color) !important;
            transition: box-shadow 0.3s ease, border-color 0.3s ease; 
        }
        header:hover { 
            box-shadow: 0 8px 25px -5px var(--shadow-color); 
            border-bottom: 1px solid var(--cyan-accent) !important; 
        }

        .avatar-wrapper { 
            position: relative; 
            padding: 2px; 
            border-radius: 12px; 
            background: linear-gradient(135deg, var(--cyan-accent), var(--purple-accent)); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
        }
        .avatar-box { 
            width: 34px; 
            height: 34px; 
            background: var(--bg-card); 
            border-radius: 10px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            color: var(--cyan-accent); 
            font-family: 'Orbitron', sans-serif; 
            font-weight: 800; 
            font-size: 13px; 
            border: 2px solid var(--bg-card); 
        }

        .mainframe-container { 
            display: flex; 
            flex: 1; 
            width: 100%; 
            overflow: hidden; 
            position: relative; 
        }
        
        .notif-dropdown {
            display: none;
            position: absolute;
            top: 42px;
            right: 0;
            width: 330px;
            background: var(--bg-card);
            border: 1px solid var(--cyan-accent);
            border-radius: 12px;
            box-shadow: 0 10px 30px var(--shadow-color);
            z-index: 1000;
            overflow: hidden;
        }
        .notif-dropdown.show { 
            display: block; 
            animation: fadeIn 0.2s ease-out;
        }

        .notif-item { 
            padding: 12px 14px; 
            border-bottom: 1px solid var(--border-color); 
            font-size: 0.8rem; 
            text-decoration: none; 
            color: var(--text-main); 
            display: block; 
            transition: background 0.2s ease; 
        }
        .notif-item:hover { 
            background: var(--bg-hover); 
        }

        .theme-toggle-btn {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            padding: 6px 14px;
            border-radius: 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.75rem;
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .theme-toggle-btn:hover {
            border-color: var(--cyan-accent);
            color: var(--cyan-accent);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>

    <script>
        // MEMASIKAN DARK MODE ADALAH DEFAULT SAAT PERTAMA KALI LOGIN
        if (!localStorage.getItem('theme')) {
            localStorage.setItem('theme', 'dark');
        }
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.add('light-mode');
        }
    </script>
</head>
<body>

<script>
    if (localStorage.getItem('theme') === 'light') {
        document.body.classList.add('light-mode');
    }
</script>

<header style="backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); padding: 0.9rem 2.5rem; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 999;">
    
    <!-- Header Kiri: Branding CYBERCORE -->
    <div class="header-left" style="display: flex; align-items: center; gap: 12px;">
        <div style="width: 4px; height: 18px; background: var(--cyan-accent); border-radius: 10px; box-shadow: 0 0 8px var(--cyan-accent);"></div>
        <span style="font-family: 'Orbitron', sans-serif; font-weight: 900; letter-spacing: 2px; font-size: 1.1rem; color: var(--text-main); text-transform: uppercase;">
            INTEGRA TECH <span style="color: var(--cyan-accent); font-weight: 700; font-size: 0.85rem;"> SISTEM MANAJEMEN TOKO KOMPUTER</span>
        </span>
    </div>

    <!-- Header Kanan: Theme Switcher, Notifikasi & Profil User -->
    <div class="header-right" style="display: flex; align-items: center; gap: 20px;">
        
        <!-- Tombol Light / Dark Mode -->
        <button class="theme-toggle-btn" onclick="toggleTheme()" id="themeBtn" title="Ubah Mode Tampilan">
            <span id="themeIcon">☀️</span>
            <span id="themeText">Light</span>
        </button>

        <!-- Notifikasi Bell & Interactive Popover -->
        <div style="position: relative; cursor: pointer;" id="notifContainer">
            <div onclick="toggleNotifMenu()" style="color: var(--text-muted); transition: color 0.2s;" onmouseover="this.style.color='var(--cyan-accent)'" onmouseout="this.style.color='var(--text-muted)'">
                <span style="font-size: 1.2rem;">🔔</span>
                <?php if ($total_unread > 0): ?>
                    <span style="position: absolute; top: -2px; right: -4px; background: #f43f5e; color: #fff; font-size: 0.6rem; font-weight: bold; border-radius: 50%; padding: 2px 5px; border: 2px solid var(--bg-card); font-family: 'Orbitron', sans-serif;">
                        <?= $total_unread; ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Popover Dropdown Notifikasi -->
            <div class="notif-dropdown" id="notifMenu">
                <div style="padding: 10px 14px; background: var(--bg-hover); border-bottom: 1px solid var(--border-color); font-family: 'Orbitron', sans-serif; font-size: 0.7rem; font-weight: bold; color: var(--cyan-accent); display: flex; justify-content: space-between; align-items: center;">
                    <span>NOTIFIKASI SYSTEM</span>
                    <span style="background: var(--bg-hover); padding: 2px 6px; border-radius: 4px; font-size: 0.65rem; color: var(--cyan-accent);"><?= $total_unread; ?> UNREAD</span>
                </div>
                
                <div class="notif-scroll" style="max-height: 280px; overflow-y: auto;">
                    <?php if ($total_unread === 0): ?>
                        <div style="padding: 20px; text-align: center; color: var(--text-muted); font-size: 0.75rem;">
                            Sistem normal. Tidak ada notifikasi baru.
                        </div>
                    <?php else: ?>
                        <?php foreach ($unread_notifications as $n): ?>
                            <a href="<?= !empty($n['link']) ? htmlspecialchars($n['link']) : '#'; ?>" class="notif-item">
                                <div style="font-weight: bold; color: var(--cyan-accent); margin-bottom: 3px; font-family: 'Orbitron', sans-serif; font-size: 0.72rem; letter-spacing: 0.5px;">
                                    <?= htmlspecialchars($n['judul']); ?>
                                </div>
                                <div style="line-height: 1.3; color: var(--text-sub);"><?= htmlspecialchars($n['pesan']); ?></div>
                                <div style="font-size: 0.62rem; color: var(--text-muted); margin-top: 5px;">
                                    <?= date('d/m/Y H:i', strtotime($n['created_at'])); ?> WIB
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Info Profile User Logged-in -->
        <div style="display: flex; align-items: center; gap: 14px; padding-left: 20px; border-left: 1px solid var(--border-color);">
            <div style="text-align: right; line-height: 1.2;">
                <p style="margin: 0; font-size: 0.85rem; font-weight: 600; color: var(--text-main); letter-spacing: 0.3px;">
                    <?= htmlspecialchars($current_user_name); ?>
                </p>
                <small style="font-size: 0.65rem; color: var(--purple-accent); font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">
                    <?= htmlspecialchars($current_role); ?>
                </small>
            </div>
            
            <div class="avatar-wrapper">
                <div class="avatar-box">
                    <?= strtoupper(substr($current_user_name, 0, 2)); ?>
                </div>
            </div>
        </div>

    </div>
</header>

<script>
function toggleNotifMenu() {
    document.getElementById('notifMenu').classList.toggle('show');
}

window.addEventListener('click', function(e) {
    const container = document.getElementById('notifContainer');
    if (container && !container.contains(e.target)) {
        document.getElementById('notifMenu').classList.remove('show');
    }
});

function toggleTheme() {
    const isLight = document.body.classList.toggle('light-mode');
    document.documentElement.classList.toggle('light-mode', isLight);
    
    if (isLight) {
        localStorage.setItem('theme', 'light');
        updateThemeUI(true);
    } else {
        localStorage.setItem('theme', 'dark');
        updateThemeUI(false);
    }
}

function updateThemeUI(isLight) {
    const icon = document.getElementById('themeIcon');
    const text = document.getElementById('themeText');
    if (icon && text) {
        if (isLight) {
            icon.textContent = '🌙';
            text.textContent = 'Dark';
        } else {
            icon.textContent = '☀️';
            text.textContent = 'Light';
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    // Memastikan Dark Mode jika localStorage kosong atau bernilai 'dark'
    const isLight = localStorage.getItem('theme') === 'light';
    if (isLight) {
        document.body.classList.add('light-mode');
        document.documentElement.classList.add('light-mode');
    } else {
        document.body.classList.remove('light-mode');
        document.documentElement.classList.remove('light-mode');
    }
    updateThemeUI(isLight);
});
</script>

<div class="mainframe-container">