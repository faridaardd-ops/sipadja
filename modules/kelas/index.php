<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi']);

$pageTitle    = 'Kelas, Jadwal & Penugasan';
$pageCategory = 'Data Master Akademik';
$currentMenu  = 'kelas';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'tambah_kelas') {
        $stmt = $db->prepare("INSERT INTO kelas (kode_mk, id_semester, nama_kelas, kuota, metode_kuliah) VALUES (:mk, :sem, :nk, :k, :m)");
        $stmt->execute(['mk' => $_POST['kode_mk'], 'sem' => (int)$_POST['id_semester'], 'nk' => trim($_POST['nama_kelas']), 'k' => (int)$_POST['kuota'], 'm' => $_POST['metode_kuliah']]);
        log_activity('Tambah Kelas', "Membuat kelas {$_POST['kode_mk']} ({$_POST['nama_kelas']})", 'success');
        set_flash('success', 'Kelas perkuliahan berhasil dibuat.');
    } elseif ($act === 'assign_dosen') {
        try {
            $stmt = $db->prepare("INSERT INTO mengampu (nidn, id_kelas, peran_pengampu) VALUES (:n, :k, :p)");
            $stmt->execute(['n' => $_POST['nidn'], 'k' => (int)$_POST['id_kelas'], 'p' => $_POST['peran_pengampu']]);
            set_flash('success', 'Dosen pengampu berhasil ditugaskan.');
        } catch (Exception $e) {
            set_flash('warning', 'Dosen tersebut sudah ditugaskan pada kelas ini.');
        }
    } elseif ($act === 'assign_asdos') {
        try {
            $stmt = $db->prepare("INSERT INTO mendampingi (id_asdos, id_kelas, tugas) VALUES (:a, :k, :t)");
            $stmt->execute(['a' => (int)$_POST['id_asdos'], 'k' => (int)$_POST['id_kelas'], 't' => trim($_POST['tugas'])]);
            set_flash('success', 'Asisten dosen berhasil ditugaskan.');
        } catch (Exception $e) {
            set_flash('warning', 'Asisten dosen tersebut sudah mendampingi kelas ini.');
        }
    } elseif ($act === 'tambah_jadwal_kelas') {
        $stmt = $db->prepare("INSERT INTO jadwal_kelas (id_kelas, kode_ruang, hari, jam_mulai, jam_selesai, jenis_sesi) VALUES (:k, :r, :h, :jm, :js, :j)");
        $stmt->execute(['k' => (int)$_POST['id_kelas'], 'r' => $_POST['kode_ruang'], 'h' => $_POST['hari'], 'jm' => $_POST['jam_mulai'], 'js' => $_POST['jam_selesai'], 'j' => $_POST['jenis_sesi']]);
        set_flash('success', 'Jadwal kelas berhasil ditambahkan.');
    } elseif ($act === 'tambah_jadwal_asistensi') {
        $stmt = $db->prepare("INSERT INTO jadwal_asistensi (id_kelas, id_asdos, hari, jam_mulai, jam_selesai, jenis_kegiatan) VALUES (:k, :a, :h, :jm, :js, :j)");
        $stmt->execute(['k' => (int)$_POST['id_kelas'], 'a' => (int)$_POST['id_asdos'], 'h' => $_POST['hari'], 'jm' => $_POST['jam_mulai'], 'js' => $_POST['jam_selesai'], 'j' => $_POST['jenis_kegiatan']]);
        set_flash('success', 'Jadwal asistensi berhasil ditambahkan.');
    }
    header('Location: ' . BASE_URL . 'modules/kelas/index.php');
    exit;
}

$kelasList = $db->query("
    SELECT k.*, mk.nama_mk, ta.tahun_ajaran, s.jenis_semester,
           GROUP_CONCAT(DISTINCT CONCAT(d.nama_dosen, ' (', mg.peran_pengampu, ')') SEPARATOR ', ') as dosen_pengampu,
           GROUP_CONCAT(DISTINCT ad.nama_asdos SEPARATOR ', ') as asdos_pendamping
    FROM kelas k
    JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
    JOIN semester s ON k.id_semester = s.id_semester
    JOIN tahun_akademik ta ON s.id_tahun = ta.id_tahun
    LEFT JOIN mengampu mg ON k.id_kelas = mg.id_kelas
    LEFT JOIN dosen d ON mg.nidn = d.nidn
    LEFT JOIN mendampingi md ON k.id_kelas = md.id_kelas
    LEFT JOIN asisten_dosen ad ON md.id_asdos = ad.id_asdos
    GROUP BY k.id_kelas
    ORDER BY k.id_kelas DESC
")->fetchAll();

$jadwalKelas = $db->query("
    SELECT jk.*, k.nama_kelas, mk.kode_mk, mk.nama_mk, r.nama_ruang
    FROM jadwal_kelas jk
    JOIN kelas k ON jk.id_kelas = k.id_kelas
    JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
    JOIN ruangan r ON jk.kode_ruang = r.kode_ruang
    ORDER BY FIELD(jk.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jk.jam_mulai
")->fetchAll();

$jadwalAsistensi = $db->query("
    SELECT ja.*, k.nama_kelas, mk.kode_mk, mk.nama_mk, ad.nama_asdos
    FROM jadwal_asistensi ja
    JOIN kelas k ON ja.id_kelas = k.id_kelas
    JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
    JOIN asisten_dosen ad ON ja.id_asdos = ad.id_asdos
    ORDER BY FIELD(ja.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), ja.jam_mulai
")->fetchAll();

$mkList = $db->query("SELECT kode_mk, nama_mk FROM mata_kuliah ORDER BY kode_mk")->fetchAll();
$semList = $db->query("SELECT s.id_semester, ta.tahun_ajaran, s.jenis_semester FROM semester s JOIN tahun_akademik ta ON s.id_tahun = ta.id_tahun ORDER BY s.id_semester DESC")->fetchAll();
$dosenList = $db->query("SELECT nidn, nama_dosen FROM dosen WHERE status_dosen = 'Aktif'")->fetchAll();
$asdosList = $db->query("SELECT id_asdos, nama_asdos, nim FROM asisten_dosen WHERE status_asdos = 'aktif'")->fetchAll();
$ruangList = $db->query("SELECT kode_ruang, nama_ruang FROM ruangan")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="layers"></i><span>Daftar Kelas &amp; Penugasan Pengajar</span></div>
            <div class="card-subtitle">Admin membuat kelas, menugaskan dosen dan asisten dosen pendamping</div>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalAssignDosen')"><i data-lucide="user-plus"></i><span>Tugaskan Dosen</span></button>
            <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalAssignAsdos')"><i data-lucide="users"></i><span>Tugaskan Asdos</span></button>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalTambahKelas')"><i data-lucide="plus"></i><span>Buat Kelas</span></button>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Mata Kuliah &amp; Kelas</th><th>Semester</th><th>Metode</th><th>Dosen Pengampu</th><th>Asisten Dosen</th></tr></thead>
                <tbody>
                    <?php foreach ($kelasList as $k): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($k['kode_mk']) ?> - <?= htmlspecialchars($k['nama_mk']) ?></strong><br><span class="badge badge-primary">Kelas <?= htmlspecialchars($k['nama_kelas']) ?> (Kuota <?= (int)$k['kuota'] ?>)</span></td>
                        <td><?= htmlspecialchars($k['jenis_semester'].' '.$k['tahun_ajaran']) ?></td>
                        <td><span class="badge badge-info"><?= htmlspecialchars($k['metode_kuliah']) ?></span></td>
                        <td><?= htmlspecialchars($k['dosen_pengampu'] ?: 'Belum ditetapkan') ?></td>
                        <td><?= htmlspecialchars($k['asdos_pendamping'] ?: '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
    <div class="card">
        <div class="card-header">
            <div><div class="card-title"><i data-lucide="clock"></i><span>Jadwal Kelas</span></div></div>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalJadwalKelas')"><i data-lucide="plus"></i><span>Tambah</span></button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table-modern">
                    <thead><tr><th>Hari &amp; Jam</th><th>Kelas</th><th>Ruang &amp; Sesi</th></tr></thead>
                    <tbody>
                        <?php foreach ($jadwalKelas as $jk): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($jk['hari']) ?></strong><br><small><?= substr($jk['jam_mulai'],0,5) ?> - <?= substr($jk['jam_selesai'],0,5) ?></small></td>
                            <td><?= htmlspecialchars($jk['kode_mk'].' ('.$jk['nama_kelas'].')') ?></td>
                            <td><?= htmlspecialchars($jk['nama_ruang']) ?> <span class="badge badge-secondary"><?= htmlspecialchars($jk['jenis_sesi']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><div class="card-title"><i data-lucide="calendar-check"></i><span>Jadwal Asistensi</span></div></div>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalJadwalAsistensi')"><i data-lucide="plus"></i><span>Tambah</span></button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table-modern">
                    <thead><tr><th>Hari &amp; Jam</th><th>Kelas</th><th>Asisten &amp; Kegiatan</th></tr></thead>
                    <tbody>
                        <?php foreach ($jadwalAsistensi as $ja): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($ja['hari']) ?></strong><br><small><?= substr($ja['jam_mulai'],0,5) ?> - <?= substr($ja['jam_selesai'],0,5) ?></small></td>
                            <td><?= htmlspecialchars($ja['kode_mk'].' ('.$ja['nama_kelas'].')') ?></td>
                            <td><?= htmlspecialchars($ja['nama_asdos']) ?> <span class="badge badge-primary"><?= htmlspecialchars($ja['jenis_kegiatan']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modals -->
<div class="modal-backdrop" id="modalTambahKelas">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Buat Kelas Baru</h3><button type="button" class="modal-close" onclick="closeModal('modalTambahKelas')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_kelas">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Mata Kuliah</label><select name="kode_mk" class="form-control"><?php foreach ($mkList as $m): ?><option value="<?= htmlspecialchars($m['kode_mk']) ?>"><?= htmlspecialchars($m['kode_mk'].' - '.$m['nama_mk']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Semester</label><select name="id_semester" class="form-control"><?php foreach ($semList as $s): ?><option value="<?= $s['id_semester'] ?>"><?= htmlspecialchars($s['jenis_semester'].' '.$s['tahun_ajaran']) ?></option><?php endforeach; ?></select></div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">Nama Kelas</label><input type="text" name="nama_kelas" class="form-control" placeholder="3-C" required></div>
                    <div class="form-group"><label class="form-label">Kuota</label><input type="number" name="kuota" class="form-control" value="40" required></div>
                    <div class="form-group"><label class="form-label">Metode</label><select name="metode_kuliah" class="form-control"><option value="Luring">Luring</option><option value="Daring">Daring</option><option value="Hybrid">Hybrid</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalTambahKelas')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalAssignDosen">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Tugaskan Dosen Pengampu</h3><button type="button" class="modal-close" onclick="closeModal('modalAssignDosen')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="assign_dosen">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Kelas</label><select name="id_kelas" class="form-control"><?php foreach ($kelasList as $k): ?><option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['kode_mk'].' - '.$k['nama_mk'].' ('.$k['nama_kelas'].')') ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Dosen</label><select name="nidn" class="form-control"><?php foreach ($dosenList as $d): ?><option value="<?= htmlspecialchars($d['nidn']) ?>"><?= htmlspecialchars($d['nama_dosen']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Peran Pengampu</label><select name="peran_pengampu" class="form-control"><option value="Koordinator">Koordinator</option><option value="Anggota">Anggota</option></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAssignDosen')">Batal</button><button type="submit" class="btn btn-primary">Tugaskan</button></div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalAssignAsdos">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Tugaskan Asisten Dosen</h3><button type="button" class="modal-close" onclick="closeModal('modalAssignAsdos')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="assign_asdos">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Kelas</label><select name="id_kelas" class="form-control"><?php foreach ($kelasList as $k): ?><option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['kode_mk'].' - '.$k['nama_mk'].' ('.$k['nama_kelas'].')') ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Asisten Dosen</label><select name="id_asdos" class="form-control"><?php foreach ($asdosList as $a): ?><option value="<?= $a['id_asdos'] ?>"><?= htmlspecialchars($a['nama_asdos'].' ('.$a['nim'].')') ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Tugas</label><input type="text" name="tugas" class="form-control" value="Asisten Praktikum" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAssignAsdos')">Batal</button><button type="submit" class="btn btn-primary">Tugaskan</button></div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalJadwalKelas">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Tambah Jadwal Kelas</h3><button type="button" class="modal-close" onclick="closeModal('modalJadwalKelas')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_jadwal_kelas">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Kelas</label><select name="id_kelas" class="form-control"><?php foreach ($kelasList as $k): ?><option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['kode_mk'].' ('.$k['nama_kelas'].')') ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Ruangan</label><select name="kode_ruang" class="form-control"><?php foreach ($ruangList as $r): ?><option value="<?= htmlspecialchars($r['kode_ruang']) ?>"><?= htmlspecialchars($r['nama_ruang']) ?></option><?php endforeach; ?></select></div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">Hari</label><select name="hari" class="form-control"><option>Senin</option><option>Selasa</option><option>Rabu</option><option>Kamis</option><option>Jumat</option><option>Sabtu</option></select></div>
                    <div class="form-group"><label class="form-label">Jam Mulai</label><input type="time" name="jam_mulai" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">Jam Selesai</label><input type="time" name="jam_selesai" class="form-control" required></div>
                </div>
                <div class="form-group"><label class="form-label">Jenis Sesi</label><select name="jenis_sesi" class="form-control"><option>Teori</option><option>Praktikum</option><option>Responsi</option></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalJadwalKelas')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalJadwalAsistensi">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Tambah Jadwal Asistensi</h3><button type="button" class="modal-close" onclick="closeModal('modalJadwalAsistensi')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_jadwal_asistensi">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Kelas</label><select name="id_kelas" class="form-control"><?php foreach ($kelasList as $k): ?><option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['kode_mk'].' ('.$k['nama_kelas'].')') ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Asisten Dosen</label><select name="id_asdos" class="form-control"><?php foreach ($asdosList as $a): ?><option value="<?= $a['id_asdos'] ?>"><?= htmlspecialchars($a['nama_asdos']) ?></option><?php endforeach; ?></select></div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">Hari</label><select name="hari" class="form-control"><option>Senin</option><option>Selasa</option><option>Rabu</option><option>Kamis</option><option>Jumat</option><option>Sabtu</option></select></div>
                    <div class="form-group"><label class="form-label">Jam Mulai</label><input type="time" name="jam_mulai" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">Jam Selesai</label><input type="time" name="jam_selesai" class="form-control" required></div>
                </div>
                <div class="form-group"><label class="form-label">Jenis Kegiatan</label><select name="jenis_kegiatan" class="form-control"><option>Praktikum</option><option>Asistensi</option><option>Tutorial</option></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalJadwalAsistensi')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
