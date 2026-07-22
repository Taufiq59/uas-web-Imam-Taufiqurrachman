<?php
// includes/footer.php
?>

    <!-- 
      FOOTER KONTEN UTAMA: Adaptif terhadap Light Mode & Dark Mode
      menggunakan CSS Variables dari header.php
    -->
    <footer style="
        background: var(--bg-footer, #0b0f19); 
        backdrop-filter: blur(8px); 
        -webkit-backdrop-filter: blur(8px); 
        color: var(--text-muted, #64748b); 
        padding: 15px 30px; 
        border-top: 1px solid var(--border-color, rgba(0, 242, 254, 0.1)); 
        margin-top: auto; /* Memaksa footer duduk di paling bawah konten */
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-sizing: border-box;
        transition: background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
    ">
        <!-- Bagian Kiri: Copyright & Identitas Terminal -->
        <div style="display: flex; align-items: center; gap: 12px;">
            <span style="
                background: var(--bg-hover, rgba(0, 242, 254, 0.05)); 
                color: var(--cyan-accent, #00f2fe); 
                padding: 4px 8px; 
                border-radius: 6px; 
                font-size: 10px; 
                font-weight: 800;
                font-family: 'Orbitron', sans-serif;
                border: 1px solid var(--border-color, rgba(0, 242, 254, 0.15));
                letter-spacing: 0.5px;
            ">
                &copy; <?= date('Y'); ?> 
            </span>
            <span style="font-size: 12px; letter-spacing: 0.3px; font-family: 'Inter', sans-serif; color: var(--text-muted, #64748b);">
                <strong style="color: var(--text-main, #f1f5f9); font-family: 'Orbitron', sans-serif; font-weight: 700;">INTEGRA TECH</strong> 
                <span style="margin: 0 6px; opacity: 0.3; color: var(--cyan-accent, #00f2fe);">|</span> 
                SISTEM MANAJEMEN TOKO KOMPUTER
            </span>
        </div>

        <!-- Bagian Kanan: Status & Links -->
        <div style="display: flex; align-items: center; gap: 24px;">
            <!-- Indikator Status Enkripsi/Sistem (Pulse Cyan) -->
            <div style="display: flex; align-items: center; gap: 8px;">
                <div class="pulse-cyan-status"></div>
                <span style="font-size: 11px; font-weight: 700; color: var(--cyan-accent, #38bdf8); font-family: 'Orbitron', sans-serif; letter-spacing: 0.5px;">SISTEM ONLINE</span>
            </div>

            <!-- Tombol Bantuan Mini -->
            <a href="#" class="cyber-footer-link">
                <span>SUPPORT CENTER</span>
            </a>
        </div>
    </footer>

</main> <!-- Penutup tag <main> dari sidebar.php -->
</div> <!-- Penutup tag mainframe-container dari header.php -->

<style>
    /* Animasi Titik Status Bertema Neon Cyan (Pulse) */
    .pulse-cyan-status {
        width: 6px;
        height: 6px;
        background: var(--cyan-accent, #00f2fe);
        border-radius: 50%;
        box-shadow: 0 0 0 0 rgba(0, 242, 254, 0.5);
        animation: pulse-cyber-cyan 2s infinite;
    }

    @keyframes pulse-cyber-cyan {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(0, 242, 254, 0.6); }
        70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(0, 242, 254, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(0, 242, 254, 0); }
    }

    /* Gaya Link Footer Kustom Terminal */
    .cyber-footer-link {
        color: var(--text-muted, #475569);
        text-decoration: none;
        font-size: 11px;
        font-weight: 700;
        font-family: 'Orbitron', sans-serif;
        transition: all 0.25s ease;
        padding: 4px 10px;
        border-radius: 6px;
        border: 1px solid transparent;
        letter-spacing: 0.5px;
    }

    .cyber-footer-link:hover {
        color: var(--cyan-accent, #00f2fe);
        background: var(--bg-hover, rgba(0, 242, 254, 0.03));
        border-color: var(--border-color, rgba(0, 242, 254, 0.15));
    }

    /* Penyesuaian warna teks khusus Light Mode pada footer */
    body.light-mode footer {
        background-color: var(--bg-footer, #e2e8f0) !important;
    }
</style>