<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi', 'Dosen', 'Asisten Dosen']);

$pageTitle    = 'Jadwal & Jurnal Asistensi';
$pageCategory = 'Pengajaran & Asistensi';
$currentMenu  = 'asistensi';
$db = getDB();
$role = active_role();
$idAsdos = $_SESSION['user_id_asdos'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'tambah_jurnal') {
        $stmt = $db->prepare("INSERT INTO jurnal_asistensi (id_jadwal_asistensi, tanggal, materi_asistensi, jumlah_hadir, catatan) VALUES (:j, :t, :m, :h, :c)");
        $stmt->execute([
            'j' => (int)$_POST['id_jadwal_asistensi'],
            't' => $_POST['tanggal'],
            'm' => trim($_POST['materi_asistensi']),
            'h' => (int)$_POST['jumlah_hadir'],
            'c' => trim($_POST['catatan'])
        ]);
        log_activity('Catat Jurnal Asistensi', "Mencatat jurnal asistensi: {$_POST['materi_asistensi']}", 'success');
        set_flash('success', 'Jurnal asistensi berhasil disimpan.');
    }
    header('Location: ' . BASE_URL . 'modules/asistensi/index.php');
    exit;
}

$whereJadwal = ($role === 'Asisten Dosen' && $idAsdos) ? "WHERE ja.id_asdos = " . (int)$idAsdos : "";
$jadwalList = $db->query("
    SELECT ja.*, k.nama_kelas, mk.kode_mk, mk.nama_mk, ad.nama_asdos
    FROM jadwal_asistensi ja
    JOIN kelas k ON ja.id_kelas = k.id_kelas
    JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
    JOIN asisten_dosen ad ON ja.id_asdos = ad.id_asdos
    $whereJadwal
    ORDER BY FIELD(ja.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), ja.jam_mulai
")->fetchAll();

$whereJurnal = ($role === 'Asisten Dosen' && $idAsdos) ? "WHERE ja.id_asdos = " . (int)$idAsdos : "";
$jurnalList = $db->query("
    SELECT jr.*, ja.hari, ja.jenis_kegiatan, k.nama_kelas, mk.kode_mk, mk.nama_mk, ad.nama_asdos
    FROM jurnal_asistensi jr
    JOIN jadwal_asistensi ja ON jr.id_jadwal_asistensi = ja.id_jadwal_asistensi
    JOIN kelas k ON ja.id_kelas = k.id_kelas
    JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
    JOIN asisten_dosen ad ON ja.id_asdos = ad.id_asdos
    $whereJurnal
    ORDER BY jr.tanggal DESC, jr.id_jurnal DESC
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="calendar"></i><span>Jadwal Asistensi &amp; Praktikum</span></div>
            <div class="card-subtitle">Jadwal tugas pendampingan kelas</div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Hari &amp; Jam</th><th>Mata Kuliah &amp; Kelas</th><th>Asisten Dosen</th><th>Jenis</th></tr></thead>
                <tbody>
                    <?php foreach ($jadwalList as $j): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($j['hari']) ?></strong> (<?= substr($j['jam_mulai'],0,5) ?> - <?= substr($j['jam_selesai'],0,5) ?>)</td>
                        <td><?= htmlspecialchars($j['kode_mk'].' - '.$j['nama_mk']) ?> <span class="badge badge-primary"><?= htmlspecialchars($j['nama_kelas']) ?></span></td>
                        <td><?= htmlspecialchars($j['nama_asdos']) ?></td>
                        <td><span class="badge badge-info"><?= htmlspecialchars($j['jenis_kegiatan']) ?></span></td>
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
            <div class="card-title"><i data-lucide="clipboard-list"></i><span>Jurnal Kegiatan Asistensi</span></div>
            <div class="card-subtitle">Catatan pelaksanaan praktikum, materi, dan jumlah kehadiran mahasiswa</div>
        </div>
        <?php if (in_array($role, ['Asisten Dosen', 'Admin Prodi'])): ?>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalJurnal')"><i data-lucide="plus"></i><span>Catat Jurnal</span></button>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Tanggal</th><th>Kelas &amp; Asdos</th><th>Materi Asistensi</th><th>Hadir</th></tr></thead>
                <tbody>
                    <?php foreach ($jurnalList as $jr): ?>
                    <tr>
                        <td><?= format_tanggal($jr['tanggal']) ?></td>
                        <td><strong><?= htmlspecialchars($jr['kode_mk'].' ('.$jr['nama_kelas'].')') ?></strong><br><small><?= htmlspecialchars($jr['nama_asdos']) ?></small></td>
                        <td>
                            <div style="font-weight: 600;"><?= htmlspecialchars($jr['materi_asistensi']) ?></div>
                            <small style="color: var(--text-secondary);"><?= htmlspecialchars($jr['catatan']) ?></small>
                        </td>
                        <td><span class="badge badge-success"><?= (int)$jr['jumlah_hadir'] ?> Mhs</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="modalJurnal">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Catat Jurnal Asistensi</h3><button type="button" class="modal-close" onclick="closeModal('modalJurnal')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_jurnal">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Jadwal Asistensi</label>
                    <select name="id_jadwal_asistensi" class="form-control">
                        <?php foreach ($jadwalList as $j): ?>
                            <option value="<?= $j['id_jadwal_asistensi'] ?>"><?= htmlspecialchars($j['kode_mk'].' ('.$j['nama_kelas'].') - '.$j['hari'].' '.substr($j['jam_mulai'],0,5)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">Tanggal</label><input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="form-group"><label class="form-label">Jumlah Hadir</label><input type="number" name="jumlah_hadir" class="form-control" value="36" min="0" required></div>
                </div>
                <div class="form-group"><label class="form-label">Materi Asistensi / Praktikum</label><input type="text" name="materi_asistensi" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Catatan Pelaksanaan</label><textarea name="catatan" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalJurnal')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
