<?php
require_once __DIR__ . '/../config/app.php';
auth_require();

$targetRole = trim($_GET['role'] ?? '');
$userRoles = auth_roles();

if (!empty($targetRole) && in_array($targetRole, $userRoles)) {
    $_SESSION['active_role'] = $targetRole;
    log_activity('Ganti Konteks Peran', "Beralih konteks peran aktif menjadi: $targetRole", 'info');
    set_flash('success', "Konteks peran berhasil dialihkan ke: $targetRole.");
} else {
    set_flash('danger', 'Anda tidak memiliki akses untuk peran tersebut.');
}

header('Location: ' . BASE_URL . 'modules/dashboard/index.php');
exit;
