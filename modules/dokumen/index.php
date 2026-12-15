<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi', 'Dosen']);

$pageTitle    = 'Dokumen Bukti & Pemetaan Butir';
$pageCategory = 'Tridharma & Jabatan';
$currentMenu  = 'dokumen';
$db = getDB();
$role = active_role();
$nidn = $_SESSION['user_nidn'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'unggah_dokumen') {
        $targetNidn = $nidn ?: $_POST['nidn'];
        $idJenis = (int)$_POST['id_jenis_dokumen'];
        $judul = trim($_POST['judul_dokumen']);
        $versi = (int)($_POST['versi'] ?? 1);

        $namaFile = 'dokumen_' . time() . '.pdf';
        $pathFile = 'assets/uploads/dokumen/' . $namaFile;

        if (!empty($_FILES['file_bukti']['name']) && $_FILES['file_bukti']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['file_bukti']['name'], PATHINFO_EXTENSION);
            $safeName = 'bukti_' . $targetNidn . '_' . time() . '.' . $ext;
            if (!is_dir(DOKUMEN_DIR)) { mkdir(DOKUMEN_DIR, 0775, true); }
            if (move_uploaded_file($_FILES['file_bukti']['tmp_name'], DOKUMEN_DIR . $safeName)) {
                $namaFile = $safeName;
                $pathFile = 'assets/uploads/dokumen/' . $safeName;
            }
        }

        $stmt = $db->prepare("INSERT INTO dokumen_bukti (id_jenis_dokumen, nidn, judul_dokumen, nama_file, path_file, versi, tgl_unggah) VALUES (:j, :n, :jd, :nf, :pf, :v, CURDATE())");
        $stmt->execute(['j' => $idJenis, 'n' => $targetNidn, 'jd' => $judul, 'nf' => $namaFile, 'pf' => $pathFile, 'v' => $versi]);
        $dokId = $db->lastInsertId();

        // Buat antrean verifikasi otomatis (assign ke Kaprodi aktif atau user saat ini)
        $kapUid = $db->query("SELECT d.id_pengguna FROM kaprodi kp JOIN dosen d ON kp.nidn = d.nidn WHERE kp.status_aktif = 'aktif' LIMIT 1")->fetchColumn() ?: $_SESSION['user_id'];
        $db->prepare("INSERT INTO verifikasi_bukti (id_dokumen, id_pengguna, status_verif, catatan_verifikator) VALUES (:d, :u, 'Menunggu', 'Menunggu pemeriksaan Kaprodi.')")
           ->execute(['d' => $dokId, 'u' => $kapUid]);

        // Jika langsung dipetakan ke butir pelaporan
        if (!empty($_POST['id_butir'])) {
            $idRekap = !empty($_POST['id_rekap']) ? (int)$_POST['id_rekap'] : null;
            $db->prepare("INSERT INTO dipetakan_ke (id_dokumen, id_butir, id_rekap, tgl_pemetaan) VALUES (:d, :b, :r, CURDATE())")
               ->execute(['d' => $dokId, 'b' => (int)$_POST['id_butir'], 'r' => $idRekap]);
        }

        log_activity('Unggah Dokumen Bukti', "Mengunggah dokumen: $judul", 'success');
        set_flash('success', 'Dokumen bukti berhasil diunggah dan masuk antrean verifikasi.');
    } elseif ($act === 'petakan_butir') {
        try {
            $idRekap = !empty($_POST['id_rekap']) ? (int)$_POST['id_rekap'] : null;
            $db->prepare("INSERT INTO dipetakan_ke (id_dokumen, id_butir, id_rekap, tgl_pemetaan) VALUES (:d, :b, :r, CURDATE())")
               ->execute(['d' => (int)$_POST['id_dokumen'], 'b' => (int)$_POST['id_butir'], 'r' => $idRekap]);
            set_flash('success', 'Dokumen berhasil dipetakan ke butir pelaporan (total SKS terupdate otomatis).');
        } catch (Exception $e) {
            set_flash('warning', 'Dokumen tersebut sudah dipetakan ke butir pelaporan yang dipilih.');
        }
    }
    header('Location: ' . BASE_URL . 'modules/dokumen/index.php');
    exit;
}

$whereDok = ($role === 'Dosen' && $nidn) ? "WHERE db.nidn = " . $db->quote($nidn) : "";
$dokList = $db->query("
    SELECT db.*, jdb.nama_jenis, jdb.kategori, d.nama_dosen,
           COALESCE(MAX(vb.status_verif), 'Menunggu') as status_verif, MAX(vb.catatan_verifikator) as catatan_verifikator,
           GROUP_CONCAT(CONCAT(bp.kode_butir, ' (', bp.bobot_sks, ' SKS)') SEPARATOR ', ') as butir_terkait
    FROM dokumen_bukti db
    JOIN jenis_dokumen_bukti jdb ON db.id_jenis_dokumen = jdb.id_jenis_dokumen
    JOIN dosen d ON db.nidn = d.nidn
    LEFT JOIN verifikasi_bukti vb ON db.id_dokumen = vb.id_dokumen
    LEFT JOIN dipetakan_ke dk ON db.id_dokumen = dk.id_dokumen
    LEFT JOIN butir_pelaporan bp ON dk.id_butir = bp.id_butir
    $whereDok
    GROUP BY db.id_dokumen
    ORDER BY db.id_dokumen DESC
")->fetchAll();

$jenisList = $db->query("SELECT * FROM jenis_dokumen_bukti ORDER BY kategori, nama_jenis")->fetchAll();
$butirList = $db->query("SELECT * FROM butir_pelaporan ORDER BY kode_butir")->fetchAll();
$rekapList = $db->query("SELECT rp.*, d.nama_dosen FROM rekap_pelaporan rp JOIN dosen d ON rp.nidn = d.nidn ORDER BY rp.id_rekap DESC")->fetchAll();
$dosenList = $db->query("SELECT nidn, nama_dosen FROM dosen")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="folder-up"></i><span>Arsip Dokumen Bukti Kegiatan</span></div>
            <div class="card-subtitle">Unggah dokumen bukti &amp; petakan ke butir pelaporan BKD/SISTER</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalPetakan')"><i data-lucide="link"></i><span>Petakan ke Butir</span></button>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalUnggah')"><i data-lucide="upload"></i><span>Unggah Bukti</span></button>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Judul Dokumen</th><th>Jenis &amp; Dosen</th><th>Butir Pelaporan</th><th>Status Verifikasi</th><th>Tgl Unggah</th></tr></thead>
                <tbody>
                    <?php foreach ($dokList as $dk): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($dk['judul_dokumen']) ?></strong><br>
                            <small style="color: var(--text-secondary);">File: <?= htmlspecialchars($dk['nama_file']) ?> (v<?= (int)$dk['versi'] ?>)</small>
                        </td>
                        <td><span class="badge badge-info"><?= htmlspecialchars($dk['kategori']) ?></span><br><small><?= htmlspecialchars($dk['nama_dosen']) ?></small></td>
                        <td><small><?= htmlspecialchars($dk['butir_terkait'] ?: 'Belum dipetakan') ?></small></td>
                        <td>
                            <?= badge_status($dk['status_verif']) ?>
                            <?php if (!empty($dk['catatan_verifikator'])): ?>
                                <div style="font-size: 0.74rem; color: var(--text-secondary); margin-top: 3px;"><?= htmlspecialchars($dk['catatan_verifikator']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= format_tanggal($dk['tgl_unggah']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Unggah -->
<div class="modal-backdrop" id="modalUnggah">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Unggah Dokumen Bukti</h3><button type="button" class="modal-close" onclick="closeModal('modalUnggah')">&times;</button></div>
        <form method="POST" enctype="multipart/form-data"><input type="hidden" name="action" value="unggah_dokumen">
            <div class="modal-body">
                <?php if (!$nidn): ?><div class="form-group"><label class="form-label">Dosen</label><select name="nidn" class="form-control"><?php foreach ($dosenList as $d): ?><option value="<?= htmlspecialchars($d['nidn']) ?>"><?= htmlspecialchars($d['nama_dosen']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
                <div class="form-group"><label class="form-label">Jenis Dokumen</label><select name="id_jenis_dokumen" class="form-control"><?php foreach ($jenisList as $j): ?><option value="<?= $j['id_jenis_dokumen'] ?>"><?= htmlspecialchars($j['kategori'].' - '.$j['nama_jenis']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Judul Dokumen</label><input type="text" name="judul_dokumen" class="form-control" required></div>
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">File Bukti (PDF/JPG/DOCX)</label><input type="file" name="file_bukti" class="form-control"></div>
                    <div class="form-group"><label class="form-label">Versi</label><input type="number" name="versi" class="form-control" value="1" min="1"></div>
                </div>
                <div class="form-group"><label class="form-label">Langsung Petakan ke Butir Pelaporan (Opsional)</label>
                    <select name="id_butir" class="form-control"><option value="">-- Nanti saja --</option><?php foreach ($butirList as $b): ?><option value="<?= $b['id_butir'] ?>"><?= htmlspecialchars($b['kode_butir'].' - '.$b['nama_butir'].' ('.$b['bobot_sks'].' SKS)') ?></option><?php endforeach; ?></select>
                </div>
                <div class="form-group"><label class="form-label">Masukkan ke Rekap Pelaporan</label>
                    <select name="id_rekap" class="form-control"><option value="">-- Pilih Rekap --</option><?php foreach ($rekapList as $rp): ?><option value="<?= $rp['id_rekap'] ?>"><?= htmlspecialchars($rp['nama_dosen'].' - '.$rp['periode_lapor']) ?></option><?php endforeach; ?></select>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalUnggah')">Batal</button><button type="submit" class="btn btn-primary">Unggah &amp; Simpan</button></div>
        </form>
    </div>
</div>

<!-- Modal Petakan -->
<div class="modal-backdrop" id="modalPetakan">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Petakan Dokumen ke Butir Pelaporan</h3><button type="button" class="modal-close" onclick="closeModal('modalPetakan')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="petakan_butir">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Dokumen Bukti</label><select name="id_dokumen" class="form-control"><?php foreach ($dokList as $dk): ?><option value="<?= $dk['id_dokumen'] ?>"><?= htmlspecialchars($dk['judul_dokumen']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Butir Pelaporan</label><select name="id_butir" class="form-control"><?php foreach ($butirList as $b): ?><option value="<?= $b['id_butir'] ?>"><?= htmlspecialchars($b['kode_butir'].' - '.$b['nama_butir'].' ('.$b['bobot_sks'].' SKS)') ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="form-label">Rekap Pelaporan</label><select name="id_rekap" class="form-control"><option value="">-- Tanpa Rekap --</option><?php foreach ($rekapList as $rp): ?><option value="<?= $rp['id_rekap'] ?>"><?= htmlspecialchars($rp['nama_dosen'].' - '.$rp['periode_lapor']) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalPetakan')">Batal</button><button type="submit" class="btn btn-primary">Petakan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
