<?php
/**
 * Database Configuration
 * SIPADJA - Sistem Informasi Pengelolaan Administrasi Pengajaran dan Jabatan Akademik Dosen
 * Menggunakan user MySQL khusus (bukan root) sesuai ketentuan basis data.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'sipadja_user');
define('DB_PASS', 'Sipadja2026!');
define('DB_NAME', 'db_sipadja');
define('DB_PORT', '3306');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("Koneksi Database Gagal: " . htmlspecialchars($e->getMessage()) . "<br><small>Pastikan database <code>db_sipadja</code> dan user MySQL <code>sipadja_user</code> sudah diimpor dari <code>database/schema.sql</code>.</small>");
        }
    }
    return $pdo;
}
