<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi', 'Kaprodi', 'Dosen']);

$pageTitle    = 'Verifikasi Bukti & Rekap Pelaporan';
$pageCategory = 'Tridharma & Jabatan';
$currentMenu  = 'verifikasi';
$db = getDB();
$role = active_role();
$nidn = $_SESSION['user_nidn'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'verifikasi' && in_array($role, ['Kaprodi', 'Admin Prodi'])) {
        $idVerif = (int)$_POST['id_verifikasi'];
        $status  = $_POST['status_verif'];
        $catatan = trim($_POST['catatan_verifikator']);
        $stmt = $db->prepare("UPDATE verifikasi_bukti SET status_verif = :st, catatan_verifikator = :cat, id_pengguna = :uid, tgl_verif = CURDATE() WHERE id_verifikasi = :id");
        $stmt->execute(['st' => $status, 'cat' => $catatan, 'uid' => $_SESSION['user_id'], 'id' => $idVerif]);
        log_activity('Verifikasi Bukti', "Mengubah status verifikasi ID #$idVerif menjadi $status", 'info');
        set_flash('success', "Status verifikasi dokumen berhasil diperbarui menjadi '$status'.");
    } elseif ($act === 'hitung_sp' && in_array($role, ['Kaprodi', 'Admin Prodi'])) {
        $nidnTarget = $_POST['nidn'] ?? '';
        $semTarget  = (int)($_POST['id_semester'] ?? 0);
        try {
            $stmt = $db->prepare("CALL sp_hitung_rekap_pelaporan(:n, :s)");
            $stmt->execute(['n' => $nidnTarget, 's' => $semTarget]);
            $stmt->closeCursor();
        } catch (Exception $e) {
            // Fallback query jika user MySQL belum memiliki hak EXECUTE
            $stmtSum = $db->prepare("
                SELECT COALESCE(SUM(bp.bobot_sks), 0)
                FROM dipetakan_ke dk
                JOIN butir_pelaporan bp ON dk.id_butir = bp.id_butir
                JOIN dokumen_bukti db ON dk.id_dokumen = db.id_dokumen
                WHERE db.nidn = :n
            ");
            $stmtSum->execute(['n' => $nidnTarget]);
            $vTotal = (float)$stmtSum->fetchColumn();
            $db->prepare("UPDATE rekap_pelaporan SET total_sks_kegiatan = :t, tgl_rekap = CURDATE() WHERE nidn = :n AND id_semester = :s")
               ->execute(['t' => $vTotal, 'n' => $nidnTarget, 's' => $semTarget]);
        }
        $stmtGet = $db->prepare("SELECT total_sks_kegiatan FROM rekap_pelaporan WHERE nidn = :n AND id_semester = :s LIMIT 1");
        $stmtGet->execute(['n' => $nidnTarget, 's' => $semTarget]);
        $sksNow = number_format((float)$stmtGet->fetchColumn(), 2);
        log_activity('Hitung Ulang Rekap SKS', "Menghitung ulang rekap SKS dosen NIDN $nidnTarget ($sksNow SKS).", 'info');
        set_flash('success', "Rekap SKS berhasil dihitung ulang (Total saat ini: $sksNow SKS).");
    } elseif ($act === 'ubah_status_rekap' && in_array($role, ['Kaprodi', 'Admin Prodi'])) {
        $db->prepare("UPDATE rekap_pelaporan SET status_laporan = :st WHERE id_rekap = :id")
           ->execute(['st' => $_POST['status_laporan'], 'id' => (int)$_POST['id_rekap']]);
        set_flash('success', 'Status rekap pelaporan diperbarui.');
    }
    header('Location: ' . BASE_URL . 'modules/verifikasi/index.php');
    exit;
}

$whereV = ($role === 'Dosen' && $nidn) ? "WHERE db.nidn = " . $db->quote($nidn) : "";
$verifList = $db->query("
    SELECT vb.*, db.judul_dokumen, db.nama_file, db.tgl_unggah, jdb.nama_jenis, d.nama_dosen, p.nama_lengkap as verifikator
    FROM verifikasi_bukti vb
    JOIN dokumen_bukti db ON vb.id_dokumen = db.id_dokumen
    JOIN jenis_dokumen_bukti jdb ON db.id_jenis_dokumen = jdb.id_jenis_dokumen
    JOIN dosen d ON db.nidn = d.nidn
    LEFT JOIN pengguna p ON vb.id_pengguna = p.id_pengguna
    $whereV
    ORDER BY FIELD(vb.status_verif, 'Menunggu', 'Revisi', 'Disetujui', 'Ditolak'), vb.id_verifikasi DESC
")->fetchAll();

$whereR = ($role === 'Dosen' && $nidn) ? "WHERE rp.nidn = " . $db->quote($nidn) : "";
$rekapList = $db->query("
    SELECT rp.*, d.nama_dosen, ta.tahun_ajaran, s.jenis_semester
    FROM rekap_pelaporan rp
    JOIN dosen d ON rp.nidn = d.nidn
    JOIN semester s ON rp.id_semester = s.id_semester
    JOIN tahun_akademik ta ON s.id_tahun = ta.id_tahun
    $whereR
    ORDER BY rp.id_rekap DESC
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="check-square"></i><span>Pemeriksaan &amp; Verifikasi Dokumen Bukti</span></div>
            <div class="card-subtitle"><?= ($role === 'Dosen') ? 'Status pemeriksaan dokumen bukti pribadi Anda' : 'Kaprodi memeriksa kelayakan dokumen bukti kegiatan dosen' ?></div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Dokumen &amp; Dosen</th><th>Jenis</th><th>Status</th><th>Catatan Verifikator</th><?php if (in_array($role, ['Kaprodi','Admin Prodi'])): ?><th>Aksi</th><?php endif; ?></tr></thead>
                <tbody>
                    <?php foreach ($verifList as $v): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($v['judul_dokumen']) ?></strong><br><small><?= htmlspecialchars($v['nama_dosen']) ?> &bull; <?= format_tanggal($v['tgl_unggah']) ?></small></td>
                        <td><small><?= htmlspecialchars($v['nama_jenis']) ?></small></td>
                        <td><?= badge_status($v['status_verif']) ?></td>
                        <td><small><?= htmlspecialchars($v['catatan_verifikator'] ?: '-') ?></small></td>
                        <?php if (in_array($role, ['Kaprodi','Admin Prodi'])): ?>
                        <td>
                            <button type="button" class="btn btn-primary btn-sm"
                                onclick="bukaVerif(<?= $v['id_verifikasi'] ?>, '<?= htmlspecialchars(addslashes($v['judul_dokumen'])) ?>', '<?= $v['status_verif'] ?>', '<?= htmlspecialchars(addslashes($v['catatan_verifikator'] ?? '')) ?>')">
                                <i data-lucide="edit-3"></i><span>Periksa</span>
                            </button>
                        </td>
                        <?php endif; ?>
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
            <div class="card-title"><i data-lucide="clipboard-check"></i><span>Rekap Pelaporan Kinerja Dosen (BKD / SISTER)</span></div>
            <div class="card-subtitle">Akumulasi bobot SKS dari pemetaan dokumen bukti &amp; trigger otomatis</div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Dosen</th><th>Periode Lapor</th><th>Total SKS Kegiatan</th><th>Status Laporan</th><?php if (in_array($role, ['Kaprodi','Admin Prodi'])): ?><th>Aksi</th><?php endif; ?></tr></thead>
                <tbody>
                    <?php foreach ($rekapList as $rp): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($rp['nama_dosen']) ?></strong></td>
                        <td><?= htmlspecialchars($rp['periode_lapor']) ?></td>
                        <td><span class="badge badge-primary"><?= number_format((float)$rp['total_sks_kegiatan'], 2) ?> SKS</span></td>
                        <td><?= badge_status($rp['status_laporan']) ?></td>
                        <?php if (in_array($role, ['Kaprodi','Admin Prodi'])): ?>
                        <td style="display: flex; gap: 6px;">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="hitung_sp">
                                <input type="hidden" name="nidn" value="<?= htmlspecialchars($rp['nidn']) ?>">
                                <input type="hidden" name="id_semester" value="<?= (int)$rp['id_semester'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm" title="Hitung Ulang via Stored Procedure"><i data-lucide="refresh-cw"></i></button>
                            </form>
                            <form method="POST" style="display:inline-flex; gap: 4px;">
                                <input type="hidden" name="action" value="ubah_status_rekap">
                                <input type="hidden" name="id_rekap" value="<?= (int)$rp['id_rekap'] ?>">
                                <select name="status_laporan" class="form-control" style="padding: 4px 8px; font-size: 0.78rem; width: auto;" onchange="this.form.submit()">
                                    <option <?= $rp['status_laporan']==='Draft'?'selected':'' ?>>Draft</option>
                                    <option <?= $rp['status_laporan']==='Diajukan'?'selected':'' ?>>Diajukan</option>
                                    <option <?= $rp['status_laporan']==='Terverifikasi'?'selected':'' ?>>Terverifikasi</option>
                                </select>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Verifikasi -->
<div class="modal-backdrop" id="modalVerif">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Verifikasi Dokumen Bukti</h3><button type="button" class="modal-close" onclick="closeModal('modalVerif')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="verifikasi">
            <input type="hidden" name="id_verifikasi" id="v_id">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Dokumen</label><input type="text" id="v_judul" class="form-control" readonly></div>
                <div class="form-group"><label class="form-label">Status Verifikasi</label>
                    <select name="status_verif" id="v_status" class="form-control">
                        <option value="Menunggu">Menunggu</option>
                        <option value="Disetujui">Disetujui</option>
                        <option value="Revisi">Revisi</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Catatan Verifikator</label><textarea name="catatan_verifikator" id="v_catatan" class="form-control" rows="3"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalVerif')">Batal</button><button type="submit" class="btn btn-primary">Simpan Keputusan</button></div>
        </form>
    </div>
</div>

<script>
function bukaVerif(id, judul, status, catatan) {
    document.getElementById('v_id').value = id;
    document.getElementById('v_judul').value = judul;
    document.getElementById('v_status').value = status;
    document.getElementById('v_catatan').value = catatan;
    openModal('modalVerif');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
