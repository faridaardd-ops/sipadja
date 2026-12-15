<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi']);

$pageTitle    = 'Data Ruangan';
$pageCategory = 'Data Master Akademik';
$currentMenu  = 'ruangan';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'tambah') {
        try {
            $stmt = $db->prepare("INSERT INTO ruangan (kode_ruang, nama_ruang, gedung, kapasitas, jenis_ruang) VALUES (:k, :n, :g, :kap, :j)");
            $stmt->execute([
                'k' => strtoupper(trim($_POST['kode_ruang'])),
                'n' => trim($_POST['nama_ruang']),
                'g' => trim($_POST['gedung']),
                'kap' => (int)$_POST['kapasitas'],
                'j' => $_POST['jenis_ruang']
            ]);
            log_activity('Tambah Ruangan', "Menambahkan ruangan {$_POST['kode_ruang']}", 'success');
            set_flash('success', 'Ruangan berhasil ditambahkan.');
        } catch (Exception $e) {
            set_flash('danger', 'Kode ruangan sudah terdaftar.');
        }
    } elseif ($act === 'hapus') {
        try {
            $db->prepare("DELETE FROM ruangan WHERE kode_ruang = :k")->execute(['k' => $_POST['kode_ruang']]);
            set_flash('success', 'Ruangan dihapus.');
        } catch (Exception $e) {
            set_flash('danger', 'Ruangan tidak dapat dihapus karena sedang digunakan pada jadwal kelas.');
        }
    }
    header('Location: ' . BASE_URL . 'modules/ruangan/index.php');
    exit;
}

$ruanganList = $db->query("SELECT * FROM ruangan ORDER BY kode_ruang ASC")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="building-2"></i><span>Kelola Ruangan Perkuliahan &amp; Lab</span></div>
            <div class="card-subtitle">Data ruangan kelas teori, laboratorium, dan seminar</div>
        </div>
        <button type="button" class="btn btn-primary" onclick="openModal('modalTambahRuang')"><i data-lucide="plus"></i><span>Tambah Ruangan</span></button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Kode Ruang</th><th>Nama Ruangan</th><th>Gedung</th><th>Kapasitas</th><th>Jenis</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($ruanganList as $r): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($r['kode_ruang']) ?></strong></td>
                        <td><?= htmlspecialchars($r['nama_ruang']) ?></td>
                        <td><?= htmlspecialchars($r['gedung']) ?></td>
                        <td><?= (int)$r['kapasitas'] ?> Kursi</td>
                        <td><span class="badge badge-primary"><?= htmlspecialchars($r['jenis_ruang']) ?></span></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Hapus ruangan ini?')">
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="kode_ruang" value="<?= htmlspecialchars($r['kode_ruang']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm"><i data-lucide="trash-2"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="modalTambahRuang">
    <div class="modal-dialog">
        <div class="modal-header"><h3 class="modal-title">Tambah Ruangan</h3><button type="button" class="modal-close" onclick="closeModal('modalTambahRuang')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Kode Ruang</label><input type="text" name="kode_ruang" class="form-control" placeholder="FPMIPA-C301" required></div>
                <div class="form-group"><label class="form-label">Nama Ruangan</label><input type="text" name="nama_ruang" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Gedung</label><input type="text" name="gedung" class="form-control" required></div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">Kapasitas</label><input type="number" name="kapasitas" class="form-control" value="40" required></div>
                    <div class="form-group"><label class="form-label">Jenis Ruang</label><select name="jenis_ruang" class="form-control"><option value="Teori">Teori</option><option value="Lab/Praktikum">Lab/Praktikum</option><option value="Seminar">Seminar</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalTambahRuang')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
