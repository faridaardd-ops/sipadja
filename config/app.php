<?php
/**
 * Application Core Configuration
 * SIPADJA - Sistem Informasi Pengelolaan Administrasi Pengajaran dan Jabatan Akademik Dosen
 */

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'SIPADJA');
define('APP_FULL_NAME', 'Sistem Informasi Pengelolaan Administrasi Pengajaran dan Jabatan Akademik Dosen');
define('APP_SHORT_NAME', 'SIPADJA');
define('APP_VERSION', '1.0.0');

// Base URL Auto-detection
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? 'C:/laragon/www'));
    $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));

    $relative = str_replace($docRoot, '', $appRoot);
    $relative = '/' . trim($relative, '/');
    if ($relative === '/') {
        $baseUrl = $protocol . $host . '/';
    } else {
        $baseUrl = $protocol . $host . $relative . '/';
    }

    define('BASE_URL', $baseUrl);
}

define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('DOKUMEN_DIR', __DIR__ . '/../assets/uploads/dokumen/');
define('USER_DIR', __DIR__ . '/../assets/uploads/users/');

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';
