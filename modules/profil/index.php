<?php
require_once __DIR__ . '/../../config/app.php';
auth_require();

$pageTitle    = 'Profil Saya';
$pageCategory = 'Manajemen & Pengaturan';
$currentMenu  = 'profil';
$db = getDB();
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'update_profil') {
        $nama = trim($_POST['nama_lengkap']);
        $email = trim($_POST['email']);
        $db->prepare("UPDATE pengguna SET nama_lengkap = :n, email = :e WHERE id_pengguna = :id")->execute(['n' => $nama, 'e' => $email, 'id' => $uid]);
        $_SESSION['user_nama'] = $nama;
        $_SESSION['user_email'] = $email;
        log_activity('Update Profil', 'Memperbarui informasi profil pribadi.', 'info');
        set_flash('success', 'Profil berhasil diperbarui.');
    } elseif ($act === 'ganti_password') {
        $old = $_POST['password_lama'] ?? '';
        $new = $_POST['password_baru'] ?? '';
        $stmt = $db->prepare("SELECT password FROM pengguna WHERE id_pengguna = :id");
        $stmt->execute(['id' => $uid]);
        $hash = $stmt->fetchColumn();
        if (password_verify($old, $hash)) {
            $newHash = password_hash($new, PASSWORD_BCRYPT);
            $db->prepare("UPDATE pengguna SET password = :p WHERE id_pengguna = :id")->execute(['p' => $newHash, 'id' => $uid]);
            log_activity('Ganti Password', 'Mengubah kata sandi akun.', 'warning');
            set_flash('success', 'Password berhasil diubah.');
        } else {
            set_flash('danger', 'Password lama yang Anda masukkan salah!');
        }
    }
    header('Location: ' . BASE_URL . 'modules/profil/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM pengguna WHERE id_pengguna = :id");
$stmt->execute(['id' => $uid]);
$user = $stmt->fetch();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
    <div class="card">
        <div class="card-header"><div class="card-title"><i data-lucide="user"></i><span>Informasi Akun</span></div></div>
        <form method="POST"><input type="hidden" name="action" value="update_profil">
            <div class="card-body">
                <div class="form-group"><label class="form-label">Username</label><input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" readonly></div>
                <div class="form-group"><label class="form-label">Nama Lengkap</label><input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required></div>
                <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required></div>
                <div class="form-group"><label class="form-label">Peran Aktif</label><input type="text" class="form-control" value="<?= htmlspecialchars(active_role()) ?>" readonly></div>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    <div class="card" id="security">
        <div class="card-header"><div class="card-title"><i data-lucide="key"></i><span>Keamanan &amp; Ganti Password</span></div></div>
        <form method="POST"><input type="hidden" name="action" value="ganti_password">
            <div class="card-body">
                <div class="form-group"><label class="form-label">Password Lama</label><input type="password" name="password_lama" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Password Baru</label><input type="password" name="password_baru" class="form-control" minlength="6" required></div>
                <button type="submit" class="btn btn-pink">Perbarui Password</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
