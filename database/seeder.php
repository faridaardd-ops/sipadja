<?php
/**
 * Password Seeder / Verifier SIPADJA
 * Jalankan jika ingin memperbarui hash bcrypt menggunakan PHP native: php database/seeder.php
 */
require_once __DIR__ . '/../config/database.php';

$pdo = getDB();
$accounts = [
    'admin'   => 'admin123',
    'admin2'  => 'admin123',
    'kaprodi' => 'kaprodi123',
    'dosen1'  => 'dosen123',
    'dosen2'  => 'dosen123',
    'dosen3'  => 'dosen123',
    'dosen4'  => 'dosen123',
    'asdos1'  => 'asdos123',
    'asdos2'  => 'asdos123',
    'asdos3'  => 'asdos123',
    'asdos4'  => 'asdos123',
    'asdos5'  => 'asdos123',
];

$stmt = $pdo->prepare("UPDATE pengguna SET password = :p WHERE username = :u");
foreach ($accounts as $user => $plain) {
    $stmt->execute(['p' => password_hash($plain, PASSWORD_BCRYPT), 'u' => $user]);
}

echo "Berhasil memperbarui hash password untuk " . count($accounts) . " akun SIPADJA.\n";
