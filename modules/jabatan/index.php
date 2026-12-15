<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi', 'Kaprodi', 'Dosen']);

$pageTitle    = 'Evaluasi & Kenaikan Jabatan Akademik';
$pageCategory = 'Tridharma & Jabatan';
$currentMenu  = 'jabatan';
$db = getDB();
$role = active_role();
$nidn = $_SESSION['user_nidn'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($role, ['Kaprodi', 'Admin Prodi'])) {
    $act = $_POST['action'] ?? '';
    if ($act === 'update_evaluasi') {
        $stmt = $db->prepare("UPDATE evaluasi_kenaikan_jabatan SET status_kelayakan = :sk, status_usulan = :su, pengingat_kaprodi = :pk, tgl_cek = CURDATE() WHERE id_evaluasi = :id");
        $stmt->execute([
            'sk' => $_POST['status_kelayakan'],
            'su' => $_POST['status_usulan'],
            'pk' => trim($_POST['pengingat_kaprodi']),
            'id' => (int)$_POST['id_evaluasi']
        ]);
        log_activity('Evaluasi Jabatan', "Memperbarui evaluasi jabatan ID #{$_POST['id_evaluasi']} ({$_POST['status_kelayakan']})", 'info');
        set_flash('success', 'Evaluasi & pengingat Kaprodi berhasil disimpan.');
    } elseif ($act === 'update_pemenuhan') {
        $stmt = $db->prepare("UPDATE pemenuhan_aspek_dosen SET status_terpenuhi = :st, keterangan_kekurangan = :ket, tgl_evaluasi = CURDATE() WHERE id_pemenuhan = :id");
        $stmt->execute(['st' => $_POST['status_terpenuhi'], 'ket' => trim($_POST['keterangan_kekurangan']), 'id' => (int)$_POST['id_pemenuhan']]);
        // Hitung ulang otomatis lewat Stored Procedure
        $stmtSp = $db->prepare("CALL sp_evaluasi_kelayakan_dosen(:ev)");
        $stmtSp->execute(['ev' => (int)$_POST['id_evaluasi']]);
        $stmtSp->closeCursor();
        set_flash('success', 'Pemenuhan aspek diperbarui & kelayakan dihitung ulang via Stored Procedure.');
    }
    header('Location: ' . BASE_URL . 'modules/jabatan/index.php');
    exit;
}

$whereE = ($role === 'Dosen' && $nidn) ? "WHERE v.nidn = " . $db->quote($nidn) : "";
$evalList = $db->query("SELECT * FROM v_kesiapan_jabatan_dosen v $whereE ORDER BY v.id_evaluasi ASC")->fetchAll();

$whereP = ($role === 'Dosen' && $nidn) ? "WHERE pad.nidn = " . $db->quote($nidn) : "";
$pemenuhanList = $db->query("
    SELECT pad.*, d.nama_dosen, aj.kode_aspek, aj.nama_aspek, aj.syarat_minimal
    FROM pemenuhan_aspek_dosen pad
    JOIN dosen d ON pad.nidn = d.nidn
    JOIN aspek_jabatan aj ON pad.id_aspek = aj.id_aspek
    $whereP
    ORDER BY d.nama_dosen, aj.kode_aspek
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="trending-up"></i><span>Evaluasi Kelayakan Kenaikan Jabatan &amp; Golongan</span></div>
            <div class="card-subtitle">Pemantauan kelayakan, status usulan, dan pengingat terstruktur dari Kaprodi</div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Dosen</th><th>Jabatan Saat Ini &rarr; Target</th><th>Aspek</th><th>Kelayakan</th><th>Status Usulan</th><th>Pengingat Kaprodi</th><?php if (in_array($role,['Kaprodi','Admin Prodi'])): ?><th>Aksi</th><?php endif; ?></tr></thead>
                <tbody>
                    <?php foreach ($evalList as $e): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($e['nama_dosen']) ?></strong><br><small>NIDN: <?= htmlspecialchars($e['nidn']) ?></small></td>
                        <td><?= htmlspecialchars($e['jabatan_saat_ini']) ?> (<?= htmlspecialchars($e['golongan_saat_ini']) ?>)<br><span style="color: var(--primary-blue); font-weight: 600;">&rarr; <?= htmlspecialchars($e['target_golongan_jabatan']) ?></span></td>
                        <td><span class="badge badge-primary"><?= (int)$e['aspek_terpenuhi'] ?> / <?= (int)$e['total_aspek_dinilai'] ?></span></td>
                        <td><?= badge_status($e['status_kelayakan']) ?></td>
                        <td><?= badge_status($e['status_usulan']) ?></td>
                        <td><small><?= htmlspecialchars($e['pengingat_kaprodi'] ?: '-') ?></small></td>
                        <?php if (in_array($role,['Kaprodi','Admin Prodi'])): ?>
                        <td>
                            <button type="button" class="btn btn-primary btn-sm"
                                onclick="bukaEval(<?= $e['id_evaluasi'] ?>, '<?= htmlspecialchars(addslashes($e['nama_dosen'])) ?>', '<?= $e['status_kelayakan'] ?>', '<?= $e['status_usulan'] ?>', '<?= htmlspecialchars(addslashes($e['pengingat_kaprodi'] ?? '')) ?>')">
                                <i data-lucide="edit"></i><span>Evaluasi</span>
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
            <div class="card-title"><i data-lucide="list-checks"></i><span>Rincian Pemenuhan Aspek Jabatan Dosen</span></div>
            <div class="card-subtitle">Pemetaan syarat minimal per aspek kenaikan jabatan akademik</div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Dosen</th><th>Aspek &amp; Syarat Minimal</th><th>Status</th><th>Keterangan Kekurangan</th><?php if (in_array($role,['Kaprodi','Admin Prodi'])): ?><th>Aksi</th><?php endif; ?></tr></thead>
                <tbody>
                    <?php foreach ($pemenuhanList as $pm): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($pm['nama_dosen']) ?></strong></td>
                        <td><strong><?= htmlspecialchars($pm['kode_aspek'].' - '.$pm['nama_aspek']) ?></strong><br><small style="color: var(--text-secondary);">Syarat: <?= htmlspecialchars($pm['syarat_minimal']) ?></small></td>
                        <td><?= badge_status($pm['status_terpenuhi']) ?></td>
                        <td><small><?= htmlspecialchars($pm['keterangan_kekurangan'] ?: '-') ?></small></td>
                        <?php if (in_array($role,['Kaprodi','Admin Prodi'])): ?>
                        <td>
                            <button type="button" class="btn btn-outline btn-sm"
                                onclick="bukaPemenuhan(<?= $pm['id_pemenuhan'] ?>, <?= $pm['id_evaluasi'] ?>, '<?= $pm['status_terpenuhi'] ?>', '<?= htmlspecialchars(addslashes($pm['keterangan_kekurangan'] ?? '')) ?>')">
                                <i data-lucide="check-circle"></i>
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

<!-- Modal Evaluasi -->
<div class="modal-backdrop" id="modalEval">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Evaluasi &amp; Pengingat Kaprodi</h3><button type="button" class="modal-close" onclick="closeModal('modalEval')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="update_evaluasi">
            <input type="hidden" name="id_evaluasi" id="ev_id">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Dosen</label><input type="text" id="ev_nama" class="form-control" readonly></div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">Status Kelayakan</label>
                        <select name="status_kelayakan" id="ev_kelayakan" class="form-control"><option>Layak</option><option>Perlu Tindak Lanjut</option><option>Belum Layak</option></select>
                    </div>
                    <div class="form-group"><label class="form-label">Status Usulan</label>
                        <select name="status_usulan" id="ev_usulan" class="form-control"><option>Belum Diajukan</option><option>Dalam Proses</option><option>Disetujui</option><option>Ditunda</option></select>
                    </div>
                </div>
                <div class="form-group"><label class="form-label">Pengingat Kaprodi</label><textarea name="pengingat_kaprodi" id="ev_pengingat" class="form-control" rows="3"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalEval')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<!-- Modal Pemenuhan -->
<div class="modal-backdrop" id="modalPemenuhan">
    <div class="modal-dialog"><div class="modal-header"><h3 class="modal-title">Ubah Pemenuhan Aspek</h3><button type="button" class="modal-close" onclick="closeModal('modalPemenuhan')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="update_pemenuhan">
            <input type="hidden" name="id_pemenuhan" id="pm_id">
            <input type="hidden" name="id_evaluasi" id="pm_eval_id">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Status Terpenuhi</label>
                    <select name="status_terpenuhi" id="pm_status" class="form-control"><option>Terpenuhi</option><option>Sebagian</option><option>Belum Terpenuhi</option></select>
                </div>
                <div class="form-group"><label class="form-label">Keterangan / Kekurangan</label><textarea name="keterangan_kekurangan" id="pm_ket" class="form-control" rows="3"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalPemenuhan')">Batal</button><button type="submit" class="btn btn-primary">Simpan &amp; Hitung Ulang</button></div>
        </form>
    </div>
</div>

<script>
function bukaEval(id, nama, kel, usul, pengingat) {
    document.getElementById('ev_id').value = id;
    document.getElementById('ev_nama').value = nama;
    document.getElementById('ev_kelayakan').value = kel;
    document.getElementById('ev_usulan').value = usul;
    document.getElementById('ev_pengingat').value = pengingat;
    openModal('modalEval');
}
function bukaPemenuhan(id, evalId, st, ket) {
    document.getElementById('pm_id').value = id;
    document.getElementById('pm_eval_id').value = evalId;
    document.getElementById('pm_status').value = st;
    document.getElementById('pm_ket').value = ket;
    openModal('modalPemenuhan');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
