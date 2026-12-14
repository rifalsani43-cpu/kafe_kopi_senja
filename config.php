<?php
// Konfigurasi Koneksi Database MariaDB (XAMPP Port 3307)
$db_host = '127.0.0.1';
$db_port = 3307;
$db_user = 'root';
$db_pass = '';
$db_name = 'db_kafe_kopi_senja';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('<div style="font-family:sans-serif;padding:24px;color:#7f1d1d;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;max-width:640px;margin:40px auto;">
        <h3 style="margin-top:0;">Koneksi Database Gagal</h3>
        <p>Pastikan MySQL/MariaDB di XAMPP sudah aktif pada port <strong>' . $db_port . '</strong> dan database <code>' . $db_name . '</code> sudah diimpor.</p>
        <small>Detail: ' . htmlspecialchars($e->getMessage()) . '</small>
    </div>');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($val): string {
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah($angka): string {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
