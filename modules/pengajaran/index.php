<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi', 'Dosen']);

$pageTitle    = 'RPS & Pertemuan Kuliah';
$pageCategory = 'Pengajaran & Asistensi';
$currentMenu  = 'pengajaran';
$db = getDB();
$role = active_role();
$nidn = $_SESSION['user_nidn'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'tambah_rps') {
        $useNidn = $nidn ?: $_POST['nidn'];
        $stmt = $db->prepare("INSERT INTO rps (id_kelas, nidn, nomor_dokumen, tgl_sah, deskripsi_singkat) VALUES (:k, :n, :no, :t, :d)");
        try {
            $stmt->execute(['k' => (int)$_POST['id_kelas'], 'n' => $useNidn, 'no' => trim($_POST['nomor_dokumen']), 't' => $_POST['tgl_sah'], 'd' => trim($_POST['deskripsi_singkat'])]);
            log_activity('Tambah RPS', "Menambahkan RPS {$_POST['nomor_dokumen']}", 'success');
            set_flash('success', 'Dokumen RPS berhasil disimpan.');
        } catch (Exception $e) {
            set_flash('danger', 'Gagal menyimpan RPS: ' . $e->getMessage());
        }
    } elseif ($act === 'tambah_rps_mingguan') {
        $stmt = $db->prepare("INSERT INTO rps_mingguan (id_rps, minggu_ke, materi_ajar, metode_pembelajaran) VALUES (:r, :m, :mat, :met)");
        $stmt->execute(['r' => (int)$_POST['id_rps'], 'm' => (int)$_POST['minggu_ke'], 'mat' => trim($_POST['materi_ajar']), 'met' => trim($_POST['metode_pembelajaran'])]);
        set_flash('success', 'Rencana mingguan RPS ditambahkan.');
    } elseif ($act === 'tambah_pertemuan') {
        $stmt = $db->prepare("INSERT INTO pertemuan_kuliah (id_kelas, pertemuan_ke, tanggal, topik_bahasan, berita_acara) VALUES (:k, :p, :t, :top, :ba)");
        $stmt->execute(['k' => (int)$_POST['id_kelas'], 'p' => (int)$_POST['pertemuan_ke'], 't' => $_POST['tanggal'], 'top' => trim($_POST['topik_bahasan']), 'ba' => trim($_POST['berita_acara'])]);
        log_activity('Catat Pertemuan', "Mencatat pertemuan ke-{$_POST['pertemuan_ke']}", 'success');
        set_flash('success', 'Berita acara pertemuan kuliah berhasil dicatat.');
    }
    header('Location: ' . BASE_URL . 'modules/pengajaran/index.php');
    exit;
}

// Kelas yang tersedia sesuai peran
if ($role === 'Dosen' && $nidn) {
    $stmtK = $db->prepare("SELECT k.id_kelas, k.nama_kelas, mk.kode_mk, mk.nama_mk FROM kelas k JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk JOIN mengampu m ON k.id_kelas = m.id_kelas WHERE m.nidn = :n");
    $stmtK->execute(['n' => $nidn]);
    $kelasList = $stmtK->fetchAll();
} else {
    $kelasList = $db->query("SELECT k.id_kelas, k.nama_kelas, mk.kode_mk, mk.nama_mk FROM kelas k JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk")->fetchAll();
}

$filterWhere = ($role === 'Dosen' && $nidn) ? "WHERE r.nidn = " . $db->quote($nidn) : "";
$rpsList = $db->query("
    SELECT r.*, k.nama_kelas, mk.kode_mk, mk.nama_mk, d.nama_dosen,
           (SELECT COUNT(*) FROM rps_mingguan rm WHERE rm.id_rps = r.id_rps) as jml_minggu
    FROM rps r
    JOIN kelas k ON r.id_kelas = k.id_kelas
    JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
    JOIN dosen d ON r.nidn = d.nidn
    $filterWhere
    ORDER BY r.id_rps DESC
")->fetchAll();

$pertWhere = ($role === 'Dosen' && $nidn) ? "WHERE k.id_kelas IN (SELECT id_kelas FROM mengampu WHERE nidn = " . $db->quote($nidn) . ")" : "";
$pertemuanList = $db->query("
    SELECT pk.*, k.nama_kelas, mk.kode_mk, mk.nama_mk
    FROM pertemuan_kuliah pk
    JOIN kelas k ON pk.id_kelas = k.id_kelas
    JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
    $pertWhere
    ORDER BY pk.tanggal DESC, pk.pertemuan_ke DESC
    LIMIT 30
")->fetchAll();

$dosenList = $db->query("SELECT nidn, nama_dosen FROM dosen")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="file-text"></i><span>Rencana Pembelajaran Semester (RPS)</span></div>
            <div class="card-subtitle">Penyusunan RPS dan rincian materi mingguan per kelas</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalRpsMingguan')"><i data-lucide="list-plus"></i><span>Tambah RPS Mingguan</span></button>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalTambahRps')"><i data-lucide="plus"></i><span>Buat RPS</span></button>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>No. Dokumen</th><th>Mata Kuliah &amp; Kelas</th><th>Dosen Penyusun</th><th>Tgl Pengesahan</th><th>RPS Mingguan</th></tr></thead>
                <tbody>
                    <?php foreach ($rpsList as $r): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($r['nomor_dokumen']) ?></strong><br><small style="color: var(--text-secondary);"><?= htmlspecialchars(mb_strimwidth($r['deskripsi_singkat'], 0, 70, '...')) ?></small></td>
                        <td><?= htmlspecialchars($r['kode_mk'].' - '.$r['nama_mk']) ?> <span class="badge badge-primary"><?= htmlspecialchars($r['nama_kelas']) ?></span></td>
                        <td><?= htmlspecialchars($r['nama_dosen']) ?></td>
                        <td><?= format_tanggal($r['tgl_sah']) ?></td>
                        <td><span class="badge badge-success"><?= (int)$r['jml_minggu'] ?> Minggu</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="calendar-days"></i><span>Berita Acara Pertemuan Kuliah</span></div>
            <div class="card-subtitle">Pencatatan pelaksanaan perkuliahan setiap pertemuan</div>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalPertemuan')"><i data-lucide="plus"></i><span>Catat Pertemuan</span></button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Tanggal</th><th>Kelas</th><th>Ke-</th><th>Topik Bahasan &amp; Berita Acara</th></tr></thead>
                <tbody>
                    <?php foreach ($pertemuanList as $p): ?>
                    <tr>
                        <td><?= format_tanggal($p['tanggal']) ?></td>
                        <td><strong><?= htmlspecialchars($p['kode_mk'].' ('.$p['nama_kelas'].')') ?></strong></td>
                        <td><span class="badge badge-primary">#<?= (int)$p['pertemuan_ke'] ?></span></td>
                        <td>
                            <div style="font-weight: 600;"><?= htmlspecialchars($p['topik_bahasan']) ?></div>
                            <small style="color: var(--text-secondary);"><?= htmlspecialchars($p['berita_acara']) ?></small>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modals -->
<div class="modal-backdrop" id="modalTambahRps">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Buat Dokumen RPS</h3><button type="button" class="modal-close" onclick="closeModal('modalTambahRps')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_rps">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Kelas</label><select name="id_kelas" class="form-control"><?php foreach ($kelasList as $k): ?><option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['kode_mk'].' - '.$k['nama_mk'].' ('.$k['nama_kelas'].')') ?></option><?php endforeach; ?></select></div>
                <?php if (!$nidn): ?>
                <div class="form-group"><label class="form-label">Dosen Penyusun</label><select name="nidn" class="form-control"><?php foreach ($dosenList as $d): ?><option value="<?= htmlspecialchars($d['nidn']) ?>"><?= htmlspecialchars($d['nama_dosen']) ?></option><?php endforeach; ?></select></div>
                <?php endif; ?>
                <div class="form-group"><label class="form-label">Nomor Dokumen RPS</label><input type="text" name="nomor_dokumen" class="form-control" placeholder="RPS/IK301/2026/007" required></div>
                <div class="form-group"><label class="form-label">Tanggal Pengesahan</label><input type="date" name="tgl_sah" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                <div class="form-group"><label class="form-label">Deskripsi Singkat</label><textarea name="deskripsi_singkat" class="form-control" rows="3" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalTambahRps')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalRpsMingguan">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Tambah RPS Mingguan</h3><button type="button" class="modal-close" onclick="closeModal('modalRpsMingguan')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_rps_mingguan">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Dokumen RPS</label><select name="id_rps" class="form-control"><?php foreach ($rpsList as $r): ?><option value="<?= $r['id_rps'] ?>"><?= htmlspecialchars($r['nomor_dokumen'].' - '.$r['nama_mk']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Minggu Ke-</label><input type="number" name="minggu_ke" class="form-control" min="1" max="16" value="1" required></div>
                <div class="form-group"><label class="form-label">Materi Ajar</label><textarea name="materi_ajar" class="form-control" rows="2" required></textarea></div>
                <div class="form-group"><label class="form-label">Metode Pembelajaran</label><input type="text" name="metode_pembelajaran" class="form-control" placeholder="Ceramah, Diskusi & Praktikum" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalRpsMingguan')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalPertemuan">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Catat Pertemuan Kuliah</h3><button type="button" class="modal-close" onclick="closeModal('modalPertemuan')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_pertemuan">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Kelas</label><select name="id_kelas" class="form-control"><?php foreach ($kelasList as $k): ?><option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['kode_mk'].' - '.$k['nama_mk'].' ('.$k['nama_kelas'].')') ?></option><?php endforeach; ?></select></div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">Pertemuan Ke-</label><input type="number" name="pertemuan_ke" class="form-control" min="1" max="16" value="1" required></div>
                    <div class="form-group"><label class="form-label">Tanggal</label><input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                </div>
                <div class="form-group"><label class="form-label">Topik Bahasan</label><input type="text" name="topik_bahasan" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Berita Acara Pelaksanaan</label><textarea name="berita_acara" class="form-control" rows="3" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalPertemuan')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
