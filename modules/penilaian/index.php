<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi', 'Dosen']);

$pageTitle    = 'Komponen & Rekap Nilai Kelas';
$pageCategory = 'Pengajaran & Asistensi';
$currentMenu  = 'penilaian';
$db = getDB();
$role = active_role();
$nidn = $_SESSION['user_nidn'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'tambah_komponen') {
        $stmt = $db->prepare("INSERT INTO komponen_nilai (id_kelas, nama_komponen, bobot_persen) VALUES (:k, :n, :b)");
        $stmt->execute(['k' => (int)$_POST['id_kelas'], 'n' => trim($_POST['nama_komponen']), 'b' => (float)$_POST['bobot_persen']]);
        set_flash('success', 'Komponen penilaian berhasil ditambahkan.');
    } elseif ($act === 'tambah_rekap') {
        $stmt = $db->prepare("INSERT INTO rekap_nilai_kelas (id_kelas, rata_rata_nilai, jumlah_lulus, tgl_rilis) VALUES (:k, :r, :j, :t)");
        $stmt->execute(['k' => (int)$_POST['id_kelas'], 'r' => (float)$_POST['rata_rata_nilai'], 'j' => (int)$_POST['jumlah_lulus'], 't' => $_POST['tgl_rilis']]);
        log_activity('Rilis Rekap Nilai', "Merilis rekap nilai kelas ID {$_POST['id_kelas']}", 'success');
        set_flash('success', 'Rekap nilai kelas berhasil disimpan.');
    }
    header('Location: ' . BASE_URL . 'modules/penilaian/index.php');
    exit;
}

if ($role === 'Dosen' && $nidn) {
    $stmtK = $db->prepare("SELECT k.id_kelas, k.nama_kelas, mk.kode_mk, mk.nama_mk FROM kelas k JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk JOIN mengampu m ON k.id_kelas = m.id_kelas WHERE m.nidn = :n");
    $stmtK->execute(['n' => $nidn]);
    $kelasList = $stmtK->fetchAll();
    $where = "WHERE k.id_kelas IN (SELECT id_kelas FROM mengampu WHERE nidn = " . $db->quote($nidn) . ")";
} else {
    $kelasList = $db->query("SELECT k.id_kelas, k.nama_kelas, mk.kode_mk, mk.nama_mk FROM kelas k JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk")->fetchAll();
    $where = "";
}

$komponenList = $db->query("
    SELECT kn.*, k.nama_kelas, mk.kode_mk, mk.nama_mk
    FROM komponen_nilai kn
    JOIN kelas k ON kn.id_kelas = k.id_kelas
    JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
    $where
    ORDER BY kn.id_kelas, kn.id_komponen
")->fetchAll();

$rekapList = $db->query("
    SELECT rnk.*, k.nama_kelas, k.kuota, mk.kode_mk, mk.nama_mk
    FROM rekap_nilai_kelas rnk
    JOIN kelas k ON rnk.id_kelas = k.id_kelas
    JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
    $where
    ORDER BY rnk.tgl_rilis DESC
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
    <div class="card">
        <div class="card-header">
            <div><div class="card-title"><i data-lucide="sliders"></i><span>Komponen Penilaian</span></div></div>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalKomponen')"><i data-lucide="plus"></i><span>Tambah</span></button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table-modern">
                    <thead><tr><th>Kelas</th><th>Komponen</th><th>Bobot</th></tr></thead>
                    <tbody>
                        <?php foreach ($komponenList as $kn): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($kn['kode_mk'].' ('.$kn['nama_kelas'].')') ?></strong></td>
                            <td><?= htmlspecialchars($kn['nama_komponen']) ?></td>
                            <td><span class="badge badge-primary"><?= number_format((float)$kn['bobot_persen'], 0) ?>%</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><div class="card-title"><i data-lucide="award"></i><span>Rekap Nilai Kelas</span></div></div>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalRekap')"><i data-lucide="plus"></i><span>Rilis Rekap</span></button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table-modern">
                    <thead><tr><th>Kelas</th><th>Rata-rata</th><th>Lulus</th><th>Tgl Rilis</th></tr></thead>
                    <tbody>
                        <?php foreach ($rekapList as $rn): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($rn['kode_mk'].' ('.$rn['nama_kelas'].')') ?></strong></td>
                            <td><span class="badge badge-success"><?= number_format((float)$rn['rata_rata_nilai'], 2) ?></span></td>
                            <td><?= (int)$rn['jumlah_lulus'] ?> / <?= (int)$rn['kuota'] ?> Mhs</td>
                            <td><?= format_tanggal($rn['tgl_rilis']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="modalKomponen">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Tambah Komponen Nilai</h3><button type="button" class="modal-close" onclick="closeModal('modalKomponen')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_komponen">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Kelas</label><select name="id_kelas" class="form-control"><?php foreach ($kelasList as $k): ?><option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['kode_mk'].' ('.$k['nama_kelas'].')') ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Nama Komponen</label><input type="text" name="nama_komponen" class="form-control" placeholder="Kuis / Tugas Besar" required></div>
                <div class="form-group"><label class="form-label">Bobot (%)</label><input type="number" step="0.5" name="bobot_persen" class="form-control" value="20" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalKomponen')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalRekap">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Rilis Rekap Nilai Kelas</h3><button type="button" class="modal-close" onclick="closeModal('modalRekap')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_rekap">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Kelas</label><select name="id_kelas" class="form-control"><?php foreach ($kelasList as $k): ?><option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['kode_mk'].' ('.$k['nama_kelas'].')') ?></option><?php endforeach; ?></select></div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">Rata-rata Nilai</label><input type="number" step="0.01" name="rata_rata_nilai" class="form-control" value="83.50" required></div>
                    <div class="form-group"><label class="form-label">Jumlah Lulus</label><input type="number" name="jumlah_lulus" class="form-control" value="38" required></div>
                </div>
                <div class="form-group"><label class="form-label">Tanggal Rilis</label><input type="date" name="tgl_rilis" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalRekap')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
