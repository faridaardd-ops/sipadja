<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi', 'Dosen']);

$pageTitle    = 'Tridharma: Penelitian, Publikasi & Pembimbingan';
$pageCategory = 'Tridharma & Jabatan';
$currentMenu  = 'tridharma';
$db = getDB();
$role = active_role();
$nidn = $_SESSION['user_nidn'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $targetNidn = $nidn ?: $_POST['nidn'];
    if ($act === 'tambah_penelitian') {
        $stmt = $db->prepare("INSERT INTO penelitian (judul_penelitian, skema, sumber_dana, tahun_pelaksanaan) VALUES (:j, :s, :sd, :t)");
        $stmt->execute(['j' => trim($_POST['judul_penelitian']), 's' => trim($_POST['skema']), 'sd' => trim($_POST['sumber_dana']), 't' => (int)$_POST['tahun_pelaksanaan']]);
        $pid = $db->lastInsertId();
        $db->prepare("INSERT INTO terlibat_penelitian (nidn, id_penelitian, peran_peneliti) VALUES (:n, :p, :pr)")->execute(['n' => $targetNidn, 'p' => $pid, 'pr' => $_POST['peran_peneliti']]);
        log_activity('Tambah Penelitian', "Menambahkan penelitian: {$_POST['judul_penelitian']}", 'success');
        set_flash('success', 'Data penelitian berhasil disimpan.');
    } elseif ($act === 'tambah_artikel') {
        $stmt = $db->prepare("INSERT INTO artikel_jurnal (judul_artikel, nama_jurnal, issn_atau_doi, tahun_terbit, status_publikasi) VALUES (:j, :nj, :id, :t, :st)");
        $stmt->execute(['j' => trim($_POST['judul_artikel']), 'nj' => trim($_POST['nama_jurnal']), 'id' => trim($_POST['issn_atau_doi']), 't' => (int)$_POST['tahun_terbit'], 'st' => $_POST['status_publikasi']]);
        $aid = $db->lastInsertId();
        $db->prepare("INSERT INTO menulis (nidn, id_artikel, urutan_penulis) VALUES (:n, :a, :u)")->execute(['n' => $targetNidn, 'a' => $aid, 'u' => (int)$_POST['urutan_penulis']]);
        log_activity('Tambah Artikel Jurnal', "Menambahkan artikel: {$_POST['judul_artikel']}", 'success');
        set_flash('success', 'Data artikel jurnal berhasil disimpan.');
    } elseif ($act === 'tambah_pembimbingan') {
        $stmt = $db->prepare("INSERT INTO pembimbingan (jenis_bimbingan, judul_atau_lomba, peran_pembimbing, tanggal_kegiatan) VALUES (:jb, :j, :p, :t)");
        $stmt->execute(['jb' => $_POST['jenis_bimbingan'], 'j' => trim($_POST['judul_atau_lomba']), 'p' => $_POST['peran_pembimbing'], 't' => $_POST['tanggal_kegiatan']]);
        $bid = $db->lastInsertId();
        $db->prepare("INSERT INTO melakukan_pembimbingan (nidn, id_pembimbingan, peran) VALUES (:n, :b, :p)")->execute(['n' => $targetNidn, 'b' => $bid, 'p' => $_POST['peran_pembimbing']]);
        log_activity('Tambah Pembimbingan', "Menambahkan pembimbingan: {$_POST['judul_atau_lomba']}", 'success');
        set_flash('success', 'Data pembimbingan berhasil disimpan.');
    }
    header('Location: ' . BASE_URL . 'modules/tridharma/index.php');
    exit;
}

$wDosenP = ($role === 'Dosen' && $nidn) ? "WHERE tp.nidn = " . $db->quote($nidn) : "";
$penelitianList = $db->query("
    SELECT p.*, GROUP_CONCAT(CONCAT(d.nama_dosen, ' (', tp.peran_peneliti, ')') SEPARATOR ', ') as tim
    FROM penelitian p
    JOIN terlibat_penelitian tp ON p.id_penelitian = tp.id_penelitian
    JOIN dosen d ON tp.nidn = d.nidn
    $wDosenP
    GROUP BY p.id_penelitian ORDER BY p.tahun_pelaksanaan DESC
")->fetchAll();

$wDosenA = ($role === 'Dosen' && $nidn) ? "WHERE mn.nidn = " . $db->quote($nidn) : "";
$artikelList = $db->query("
    SELECT a.*, GROUP_CONCAT(CONCAT(d.nama_dosen, ' (Penulis ', mn.urutan_penulis, ')') SEPARATOR ', ') as penulis
    FROM artikel_jurnal a
    JOIN menulis mn ON a.id_artikel = mn.id_artikel
    JOIN dosen d ON mn.nidn = d.nidn
    $wDosenA
    GROUP BY a.id_artikel ORDER BY a.tahun_terbit DESC
")->fetchAll();

$wDosenB = ($role === 'Dosen' && $nidn) ? "WHERE mp.nidn = " . $db->quote($nidn) : "";
$bimbingList = $db->query("
    SELECT pb.*, GROUP_CONCAT(CONCAT(d.nama_dosen, ' (', mp.peran, ')') SEPARATOR ', ') as pembimbing
    FROM pembimbingan pb
    JOIN melakukan_pembimbingan mp ON pb.id_pembimbingan = mp.id_pembimbingan
    JOIN dosen d ON mp.nidn = d.nidn
    $wDosenB
    GROUP BY pb.id_pembimbingan ORDER BY pb.tanggal_kegiatan DESC
")->fetchAll();

$dosenList = $db->query("SELECT nidn, nama_dosen FROM dosen")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<!-- Penelitian -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <div><div class="card-title"><i data-lucide="microscope"></i><span>Kegiatan Penelitian</span></div><div class="card-subtitle">Daftar kegiatan penelitian dan tim peneliti dosen</div></div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalPenelitian')"><i data-lucide="plus"></i><span>Tambah Penelitian</span></button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Judul Penelitian</th><th>Skema &amp; Sumber Dana</th><th>Tahun</th><th>Tim Peneliti</th></tr></thead>
                <tbody>
                    <?php foreach ($penelitianList as $p): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['judul_penelitian']) ?></strong></td>
                        <td><?= htmlspecialchars($p['skema']) ?><br><small style="color: var(--text-secondary);"><?= htmlspecialchars($p['sumber_dana']) ?></small></td>
                        <td><span class="badge badge-primary"><?= htmlspecialchars($p['tahun_pelaksanaan']) ?></span></td>
                        <td><small><?= htmlspecialchars($p['tim']) ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Artikel Jurnal -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <div><div class="card-title"><i data-lucide="newspaper"></i><span>Publikasi Artikel Jurnal</span></div><div class="card-subtitle">Daftar publikasi artikel jurnal ilmiah dosen</div></div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalArtikel')"><i data-lucide="plus"></i><span>Tambah Artikel</span></button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Judul Artikel</th><th>Jurnal &amp; DOI/ISSN</th><th>Tahun</th><th>Status</th><th>Penulis</th></tr></thead>
                <tbody>
                    <?php foreach ($artikelList as $a): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($a['judul_artikel']) ?></strong></td>
                        <td><?= htmlspecialchars($a['nama_jurnal']) ?><br><small style="color: var(--text-secondary);"><?= htmlspecialchars($a['issn_atau_doi']) ?></small></td>
                        <td><?= htmlspecialchars($a['tahun_terbit']) ?></td>
                        <td><?= badge_status($a['status_publikasi']) ?></td>
                        <td><small><?= htmlspecialchars($a['penulis']) ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Pembimbingan -->
<div class="card">
    <div class="card-header">
        <div><div class="card-title"><i data-lucide="users"></i><span>Pembimbingan Mahasiswa</span></div><div class="card-subtitle">Daftar kegiatan pembimbingan skripsi, tesis, lomba, dan akademik</div></div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalBimbing')"><i data-lucide="plus"></i><span>Tambah Pembimbingan</span></button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Jenis</th><th>Judul / Nama Lomba</th><th>Tanggal</th><th>Pembimbing</th></tr></thead>
                <tbody>
                    <?php foreach ($bimbingList as $b): ?>
                    <tr>
                        <td><span class="badge badge-info"><?= htmlspecialchars($b['jenis_bimbingan']) ?></span></td>
                        <td><strong><?= htmlspecialchars($b['judul_atau_lomba']) ?></strong></td>
                        <td><?= format_tanggal($b['tanggal_kegiatan']) ?></td>
                        <td><small><?= htmlspecialchars($b['pembimbing']) ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modals -->
<div class="modal-backdrop" id="modalPenelitian">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Tambah Penelitian</h3><button type="button" class="modal-close" onclick="closeModal('modalPenelitian')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_penelitian">
            <div class="modal-body">
                <?php if (!$nidn): ?><div class="form-group"><label class="form-label">Dosen</label><select name="nidn" class="form-control"><?php foreach ($dosenList as $d): ?><option value="<?= htmlspecialchars($d['nidn']) ?>"><?= htmlspecialchars($d['nama_dosen']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
                <div class="form-group"><label class="form-label">Judul Penelitian</label><input type="text" name="judul_penelitian" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Skema</label><input type="text" name="skema" class="form-control" placeholder="Penelitian Terapan" required></div>
                <div class="form-group"><label class="form-label">Sumber Dana</label><input type="text" name="sumber_dana" class="form-control" placeholder="LPPM UPI" required></div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">Tahun</label><input type="number" name="tahun_pelaksanaan" class="form-control" value="2026" required></div>
                    <div class="form-group"><label class="form-label">Peran</label><select name="peran_peneliti" class="form-control"><option>Ketua</option><option>Anggota</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalPenelitian')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalArtikel">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Tambah Artikel Jurnal</h3><button type="button" class="modal-close" onclick="closeModal('modalArtikel')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_artikel">
            <div class="modal-body">
                <?php if (!$nidn): ?><div class="form-group"><label class="form-label">Dosen</label><select name="nidn" class="form-control"><?php foreach ($dosenList as $d): ?><option value="<?= htmlspecialchars($d['nidn']) ?>"><?= htmlspecialchars($d['nama_dosen']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
                <div class="form-group"><label class="form-label">Judul Artikel</label><input type="text" name="judul_artikel" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Nama Jurnal</label><input type="text" name="nama_jurnal" class="form-control" required></div>
                <div class="form-group"><label class="form-label">ISSN / DOI</label><input type="text" name="issn_atau_doi" class="form-control" required></div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">Tahun</label><input type="number" name="tahun_terbit" class="form-control" value="2026" required></div>
                    <div class="form-group"><label class="form-label">Status</label><select name="status_publikasi" class="form-control"><option>Draft</option><option>Submitted</option><option>Accepted</option><option>Published</option></select></div>
                    <div class="form-group"><label class="form-label">Penulis Ke-</label><input type="number" name="urutan_penulis" class="form-control" value="1" min="1" required></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalArtikel')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalBimbing">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Tambah Pembimbingan</h3><button type="button" class="modal-close" onclick="closeModal('modalBimbing')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_pembimbingan">
            <div class="modal-body">
                <?php if (!$nidn): ?><div class="form-group"><label class="form-label">Dosen</label><select name="nidn" class="form-control"><?php foreach ($dosenList as $d): ?><option value="<?= htmlspecialchars($d['nidn']) ?>"><?= htmlspecialchars($d['nama_dosen']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
                <div class="form-group"><label class="form-label">Jenis Bimbingan</label><select name="jenis_bimbingan" class="form-control"><option>Skripsi</option><option>Tesis</option><option>PKM/Lomba</option><option>Akademik</option></select></div>
                <div class="form-group"><label class="form-label">Judul / Nama Lomba</label><input type="text" name="judul_atau_lomba" class="form-control" required></div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">Peran</label><select name="peran_pembimbing" class="form-control"><option>Pembimbing Utama</option><option>Pembimbing Pendamping</option><option>Pembimbing Lomba</option></select></div>
                    <div class="form-group"><label class="form-label">Tanggal</label><input type="date" name="tanggal_kegiatan" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalBimbing')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
