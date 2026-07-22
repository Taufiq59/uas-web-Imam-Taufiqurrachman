<?php
// auth/logout.php
session_start();

// Menghapus seluruh sesi pengguna secara bersih
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout - Integra Tech</title>
    <!-- Memuat Font Orbitron dan Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Orbitron:wght@700;900&display=swap" rel="stylesheet">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        /* Dark Mode Default Body */
        body {
            background-color: #06080c;
            color: #f1f5f9;
            font-family: 'Inter', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            overflow: hidden;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* Light Mode Body */
        body.light-mode {
            background-color: #e6f7ff !important;
            color: #0f172a !important;
        }

        .terminal-box {
            text-align: center;
            background: rgba(11, 15, 25, 0.6);
            padding: 40px 50px;
            border-radius: 20px;
            border: 1px solid rgba(0, 242, 254, 0.15);
            box-shadow: 0 0 30px rgba(0, 242, 254, 0.05);
            backdrop-filter: blur(10px);
            animation: bootIn 0.5s cubic-bezier(0.16, 1, 0.3, 1);
        }

        body.light-mode .terminal-box {
            background: #cff4fc !important;
            border: 2px solid #00f2fe !important;
            box-shadow: 0 10px 30px rgba(0, 242, 254, 0.25) !important;
        }

        .disconnect-icon {
            font-size: 50px;
            margin-bottom: 20px;
            display: inline-block;
            filter: drop-shadow(0 0 12px rgba(0, 242, 254, 0.6));
            animation: pulseGlow 2s ease-in-out infinite;
        }

        h2 { 
            font-family: 'Orbitron', sans-serif; 
            font-weight: 900; 
            font-size: 1.5rem; 
            letter-spacing: 1.5px; 
            color: #ffffff;
            margin-bottom: 8px;
            text-shadow: 0 0 15px rgba(0, 242, 254, 0.3);
        }

        body.light-mode h2 {
            color: #005f73 !important;
            text-shadow: none !important;
        }

        p { 
            color: #64748b; 
            font-size: 0.85rem; 
            letter-spacing: 0.5px;
            font-family: 'Inter', sans-serif;
        }

        body.light-mode p {
            color: #087e8b !important;
            font-weight: 500;
        }

        /* Progress Bar khas Cybercore */
        .progress-wrapper {
            width: 300px;
            height: 3px;
            background: rgba(30, 41, 59, 0.5);
            border-radius: 10px;
            margin: 35px auto 10px auto;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.03);
        }

        body.light-mode .progress-wrapper {
            background: #a5f3fc;
            border-color: #00f2fe;
        }

        .progress-bar {
            width: 0%;
            height: 100%;
            background: linear-gradient(90deg, #38bdf8, #00f2fe);
            box-shadow: 0 0 15px #00f2fe;
            animation: fillProgress 1.6s cubic-bezier(0.4, 0, 0.2, 1) forwards;
        }

        /* Animasi */
        @keyframes fillProgress { 
            0% { width: 0%; } 
            100% { width: 100%; } 
        }
        @keyframes pulseGlow { 
            0%, 100% { transform: scale(1); filter: drop-shadow(0 0 12px rgba(0, 242, 254, 0.6)); } 
            50% { transform: scale(1.05); filter: drop-shadow(0 0 20px rgba(0, 242, 254, 0.9)); } 
        }
        @keyframes bootIn { 
            from { opacity: 0; transform: translateY(15px) scale(0.98); } 
            to { opacity: 1; transform: translateY(0) scale(1); } 
        }
    </style>
</head>
<body>

    <div class="terminal-box">
        <div class="disconnect-icon">🔌</div>
        <h2>LOGOUT</h2>
        <p>Menghapus otentikasi sesi & mengenkripsi data log...</p>
        
        <div class="progress-wrapper">
            <div class="progress-bar"></div>
        </div>
    </div>

    <script>
        // Memastikan Light Mode Terbaca Dari LocalStorage
        if (localStorage.getItem('theme') === 'light') {
            document.body.classList.add('light-mode');
        }

        // Dialihkan keluar dari folder 'auth' menuju 'index.php' di folder root utama
        setTimeout(function() {
            window.location.href = "../index.php";
        }, 1800); 
    </script>
</body>
</html>