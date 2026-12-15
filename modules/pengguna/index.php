<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi']);

$pageTitle    = 'Manajemen Pengguna, Peran & Dosen';
$pageCategory = 'Manajemen & Pengaturan';
$currentMenu  = 'pengguna';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'tambah_pengguna') {
        $hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
        try {
            $stmt = $db->prepare("INSERT INTO pengguna (username, email, password, nama_lengkap, status_aktif) VALUES (:u, :e, :p, :n, 'aktif')");
            $stmt->execute(['u' => trim($_POST['username']), 'e' => trim($_POST['email']), 'p' => $hash, 'n' => trim($_POST['nama_lengkap'])]);
            $uid = $db->lastInsertId();
            foreach (($_POST['peran_ids'] ?? []) as $pid) {
                $db->prepare("INSERT INTO memiliki_peran (id_pengguna, id_peran, tgl_ditetapkan) VALUES (:u, :p, CURDATE())")->execute(['u' => $uid, 'p' => (int)$pid]);
            }
            log_activity('Tambah Pengguna', "Menambahkan pengguna {$_POST['username']}", 'success');
            set_flash('success', 'Pengguna & peran berhasil ditambahkan.');
        } catch (Exception $e) {
            set_flash('danger', 'Username atau email sudah terdaftar.');
        }
    } elseif ($act === 'toggle_status') {
        $uid = (int)$_POST['id_pengguna'];
        $newSt = $_POST['status_aktif'] === 'aktif' ? 'nonaktif' : 'aktif';
        $db->prepare("UPDATE pengguna SET status_aktif = :st WHERE id_pengguna = :id")->execute(['st' => $newSt, 'id' => $uid]);
        set_flash('success', 'Status pengguna diperbarui.');
    } elseif ($act === 'tambah_peran_user') {
        try {
            $db->prepare("INSERT INTO memiliki_peran (id_pengguna, id_peran, tgl_ditetapkan) VALUES (:u, :p, CURDATE())")
               ->execute(['u' => (int)$_POST['id_pengguna'], 'p' => (int)$_POST['id_peran']]);
            set_flash('success', 'Peran tambahan berhasil diberikan ke pengguna.');
        } catch (Exception $e) {
            set_flash('warning', 'Pengguna tersebut sudah memiliki peran ini.');
        }
    }
    header('Location: ' . BASE_URL . 'modules/pengguna/index.php');
    exit;
}

$users = $db->query("
    SELECT pg.*, GROUP_CONCAT(pr.nama_peran ORDER BY pr.id_peran SEPARATOR ', ') as daftar_peran
    FROM pengguna pg
    LEFT JOIN memiliki_peran mp ON pg.id_pengguna = mp.id_pengguna
    LEFT JOIN peran pr ON mp.id_peran = pr.id_peran
    GROUP BY pg.id_pengguna
    ORDER BY pg.id_pengguna ASC
")->fetchAll();

$dosenList = $db->query("SELECT * FROM dosen ORDER BY nama_dosen")->fetchAll();
$kaprodiList = $db->query("SELECT kp.*, d.nama_dosen FROM kaprodi kp JOIN dosen d ON kp.nidn = d.nidn ORDER BY kp.status_aktif ASC, kp.tgl_mulai DESC")->fetchAll();
$asdosList = $db->query("SELECT * FROM asisten_dosen ORDER BY angkatan DESC, nama_asdos ASC")->fetchAll();
$peranList = $db->query("SELECT * FROM peran ORDER BY id_peran")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="shield-check"></i><span>Akun Pengguna &amp; Hak Akses</span></div>
            <div class="card-subtitle">Pengguna dapat memiliki peran ganda (contoh: Kaprodi sekaligus Dosen)</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalTambahPeran')"><i data-lucide="key"></i><span>Tambah Peran User</span></button>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalTambahUser')"><i data-lucide="user-plus"></i><span>Tambah Pengguna</span></button>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Nama Lengkap</th><th>Username &amp; Email</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($u['nama_lengkap']) ?></strong></td>
                        <td><code><?= htmlspecialchars($u['username']) ?></code><br><small><?= htmlspecialchars($u['email']) ?></small></td>
                        <td><span class="badge badge-primary"><?= htmlspecialchars($u['daftar_peran'] ?: '-') ?></span></td>
                        <td><?= badge_status($u['status_aktif']) ?></td>
                        <td>
                            <?php if ((int)$u['id_pengguna'] !== (int)$_SESSION['user_id']): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="id_pengguna" value="<?= $u['id_pengguna'] ?>">
                                <input type="hidden" name="status_aktif" value="<?= $u['status_aktif'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm"><?= $u['status_aktif']==='aktif'?'Nonaktifkan':'Aktifkan' ?></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
    <div class="card">
        <div class="card-header"><div class="card-title"><i data-lucide="user-check"></i><span>Data Dosen &amp; Jabatan Saat Ini</span></div></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table-modern">
                    <thead><tr><th>NIDN / NIP</th><th>Nama Dosen</th><th>Jabatan &amp; Gol</th></tr></thead>
                    <tbody>
                        <?php foreach ($dosenList as $d): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($d['nidn']) ?></strong><br><small><?= htmlspecialchars($d['nip']) ?></small></td>
                            <td><?= htmlspecialchars($d['nama_dosen'].', '.$d['gelar']) ?></td>
                            <td><span class="badge badge-info"><?= htmlspecialchars($d['jabatan_fungsional']) ?> (<?= htmlspecialchars($d['golongan']) ?>)</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><div class="card-title"><i data-lucide="award"></i><span>Kaprodi &amp; Asisten Dosen</span></div></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table-modern">
                    <thead><tr><th>Nama</th><th>NIM / Periode</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($kaprodiList as $kp): if ($kp['status_aktif']!=='aktif') continue; ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($kp['nama_dosen']) ?></strong> <span class="badge badge-pink">Kaprodi</span></td>
                            <td>Periode <?= htmlspecialchars($kp['periode_jabatan']) ?></td>
                            <td><?= badge_status($kp['status_aktif']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php foreach ($asdosList as $ad): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($ad['nama_asdos']) ?></strong> <span class="badge badge-secondary">Asdos</span></td>
                            <td>NIM <?= htmlspecialchars($ad['nim']) ?> (<?= htmlspecialchars($ad['angkatan']) ?>)</td>
                            <td><?= badge_status($ad['status_asdos']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modals -->
<div class="modal-backdrop" id="modalTambahUser">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Tambah Pengguna Baru</h3><button type="button" class="modal-close" onclick="closeModal('modalTambahUser')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_pengguna">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Nama Lengkap</label><input type="text" name="nama_lengkap" class="form-control" required></div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">Username</label><input type="text" name="username" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
                </div>
                <div class="form-group"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Pilih Peran</label>
                    <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 6px;">
                        <?php foreach ($peranList as $pr): ?>
                        <label style="display: flex; align-items: center; gap: 6px; font-size: 0.85rem;">
                            <input type="checkbox" name="peran_ids[]" value="<?= $pr['id_peran'] ?>"> <?= htmlspecialchars($pr['nama_peran']) ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalTambahUser')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalTambahPeran">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Tambahkan Peran ke Pengguna</h3><button type="button" class="modal-close" onclick="closeModal('modalTambahPeran')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_peran_user">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Pengguna</label><select name="id_pengguna" class="form-control"><?php foreach ($users as $u): ?><option value="<?= $u['id_pengguna'] ?>"><?= htmlspecialchars($u['nama_lengkap'].' ('.$u['username'].')') ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Peran</label><select name="id_peran" class="form-control"><?php foreach ($peranList as $pr): ?><option value="<?= $pr['id_peran'] ?>"><?= htmlspecialchars($pr['nama_peran']) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalTambahPeran')">Batal</button><button type="submit" class="btn btn-primary">Tambahkan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
