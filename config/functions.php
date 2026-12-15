<?php
/**
 * Helper Functions & Role-Based Access Control (RBAC + Dual-Role Switcher)
 * SIPADJA
 */

function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

function auth_check() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function auth_user() {
    if (!auth_check()) {
        return null;
    }
    return [
        'id_pengguna'  => $_SESSION['user_id'] ?? null,
        'nama_lengkap' => $_SESSION['user_nama'] ?? '',
        'username'     => $_SESSION['user_username'] ?? '',
        'email'        => $_SESSION['user_email'] ?? '',
        'role'         => $_SESSION['active_role'] ?? 'Dosen',
        'roles'        => $_SESSION['user_roles'] ?? [],
        'foto'         => $_SESSION['user_foto'] ?? 'default_avatar.png',
        'nidn'         => $_SESSION['user_nidn'] ?? null,
        'id_kaprodi'   => $_SESSION['user_id_kaprodi'] ?? null,
        'id_asdos'     => $_SESSION['user_id_asdos'] ?? null,
    ];
}

function active_role() {
    return $_SESSION['active_role'] ?? 'Dosen';
}

function auth_roles() {
    return $_SESSION['user_roles'] ?? [];
}

function is_role($role) {
    return active_role() === $role;
}

function auth_require() {
    if (!auth_check()) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses SIPADJA.');
        header('Location: ' . BASE_URL . 'auth/login.php');
        exit;
    }
}

function auth_require_role($allowed_roles = ['Admin Prodi']) {
    auth_require();
    $current = active_role();
    if (!in_array($current, (array)$allowed_roles)) {
        set_flash('danger', "Akses ditolak! Peran aktif Anda ($current) tidak memiliki izin untuk halaman tersebut.");
        header('Location: ' . BASE_URL . 'modules/dashboard/index.php');
        exit;
    }
}

function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function log_activity($aksi, $deskripsi, $tipe = 'info') {
    try {
        $db = getDB();
        $user = auth_user();
        $userId = $user['id_pengguna'] ?? null;
        $userName = $user['nama_lengkap'] ?? 'System';
        $peranAktif = $user['role'] ?? 'System';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $stmt = $db->prepare("INSERT INTO aktivitas (id_pengguna, nama_user, peran_aktif, aksi, deskripsi, tipe, ip_address)
                              VALUES (:uid, :uname, :peran, :aksi, :desk, :tipe, :ip)");
        $stmt->execute([
            'uid'   => $userId,
            'uname' => $userName,
            'peran' => $peranAktif,
            'aksi'  => $aksi,
            'desk'  => $deskripsi,
            'tipe'  => $tipe,
            'ip'    => $ip
        ]);
    } catch (Exception $e) {
        error_log("Gagal mencatat log aktivitas: " . $e->getMessage());
    }
}

function format_tanggal($date_str, $with_time = false) {
    if (empty($date_str) || $date_str === '0000-00-00' || $date_str === '0000-00-00 00:00:00') {
        return '-';
    }
    $timestamp = strtotime($date_str);
    if (!$timestamp) return '-';

    $bulanIndo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $hari = date('d', $timestamp);
    $bulan = $bulanIndo[(int)date('m', $timestamp)];
    $tahun = date('Y', $timestamp);

    $hasil = "$hari $bulan $tahun";
    if ($with_time) {
        $hasil .= ' ' . date('H:i', $timestamp) . ' WIB';
    }
    return $hasil;
}

function badge_status($status) {
    $map = [
        'aktif'               => 'badge-success',
        'Aktif'               => 'badge-success',
        'Disetujui'           => 'badge-success',
        'Terverifikasi'       => 'badge-success',
        'Terpenuhi'           => 'badge-success',
        'Layak'               => 'badge-success',
        'Published'           => 'badge-success',
        'Menunggu'            => 'badge-warning',
        'Diajukan'            => 'badge-primary',
        'Dalam Proses'        => 'badge-primary',
        'Sebagian'            => 'badge-warning',
        'Perlu Tindak Lanjut' => 'badge-warning',
        'Accepted'            => 'badge-primary',
        'Submitted'           => 'badge-info',
        'Revisi'              => 'badge-warning',
        'Draft'               => 'badge-secondary',
        'Belum Diajukan'      => 'badge-secondary',
        'nonaktif'            => 'badge-danger',
        'Ditolak'             => 'badge-danger',
        'Belum Terpenuhi'     => 'badge-danger',
        'Belum Layak'         => 'badge-danger',
        'Ditunda'             => 'badge-danger',
    ];
    $cls = $map[$status] ?? 'badge-primary';
    return '<span class="badge ' . $cls . '">' . htmlspecialchars($status) . '</span>';
}
