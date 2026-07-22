<?php
// admin/backup_db.php - Backup Database melalui Aplikasi (Export SQL Dump)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') { die("Akses Ditolak: Khusus Administrator."); }

require_once '../config/koneksi.php';

// Jika request download dikirim
if (isset($_GET['action']) && $_GET['action'] === 'download') {
    $tables = array();
    $result = $pdo->query("SHOW TABLES");
    while ($row = $result->fetch(PDO::FETCH_NUM)) {
        $tables[] = $row[0];
    }

    $return = "-- CYBERCORE DATABASE BACKUP DUMP\n";
    $return .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    $return .= "-- Host: " . $host . "\n";
    $return .= "-- Database: " . $db . "\n\n";
    $return .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        $result = $pdo->query("SELECT * FROM `$table` font");
        $num_fields = $result->columnCount();

        $return .= "DROP TABLE IF EXISTS `$table`;\n";
        $row2 = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
        $return .= "\n\n" . $row2[1] . ";\n\n";

        $result = $pdo->query("SELECT * FROM `$table`");
        while ($row = $result->fetch(PDO::FETCH_NUM)) {
            $return .= "INSERT INTO `$table` VALUES(";
            for ($j = 0; $j < $num_fields; $j++) {
                if (isset($row[$j])) {
                    $return .= '"' . addslashes($row[$j]) . '"';
                } else {
                    $return .= 'NULL';
                }
                if ($j < ($num_fields - 1)) {
                    $return .= ',';
                }
            }
            $return .= ");\n";
        }
        $return .= "\n\n";
    }

    $return .= "SET FOREIGN_KEY_CHECKS=1;\n";

    $filename = 'backup_toko_komputer_' . date('Ymd_His') . '.sql';

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($return));
    echo $return;
    exit();
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="dashboard-main-wrapper" style="flex-grow: 1; display: flex; flex-direction: column; min-height: calc(100vh - 70px); justify-content: space-between; box-sizing: border-box; overflow-y: auto;">
    <div style="padding: 30px; flex: 1;">
        <div style="background: var(--bg-card); border: 1px solid var(--cyan-accent); border-radius: 16px; padding: 30px; max-width: 650px; margin: 0 auto; box-shadow: 0 0 25px var(--shadow-color);">
            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                <div style="font-size: 2.5rem; color: var(--cyan-accent);">💾</div>
                <div>
                    <h2 style="font-family: 'Orbitron', sans-serif; font-size: 1.3rem; margin: 0; color: var(--text-main);">BACKUP DATABASE SYSTEM</h2>
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 4px;">Unduh dump cadangan struktur tabel dan seluruh data database toko komputer (.sql).</p>
                </div>
            </div>

            <div style="background: rgba(0, 242, 254, 0.05); border: 1px solid var(--border-color); border-radius: 10px; padding: 15px; margin-bottom: 25px; font-size: 0.85rem; line-height: 1.6;">
                <strong>Informasi Utilitas:</strong>
                <ul style="margin-left: 20px; margin-top: 5px;">
                    <li>Mencakup tabel: <code>users, products, orders, order_details, suppliers, supply orders, supply purchase details, notifications</code>.</li>
                    <li>Format berkas: Standar SQL Script Executable (.sql).</li>
                    <li>Gunakan skrip ini secara berkala untuk mencegah kehilangan data inventaris dan transaksi.</li>
                </ul>
            </div>

            <div style="text-align: center;">
                <a href="backup_db.php?action=download" style="display: inline-flex; align-items: center; gap: 10px; background: linear-gradient(135deg, var(--cyan-accent), var(--purple-accent)); color: #0b0f19; font-family: 'Orbitron', sans-serif; font-weight: 800; font-size: 0.9rem; padding: 14px 28px; border-radius: 10px; text-decoration: none; transition: transform 0.2s ease, box-shadow 0.2s ease;">
                    <span>⚡ UNDUH BACKUP DATABASE (.SQL)</span>
                </a>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
