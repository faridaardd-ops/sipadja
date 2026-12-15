<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi']);

$pageTitle    = 'Mata Kuliah & Capaian Pembelajaran (CPMK)';
$pageCategory = 'Data Master Akademik';
$currentMenu  = 'matakuliah';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'tambah_mk') {
        $stmt = $db->prepare("INSERT INTO mata_kuliah (kode_mk, id_kurikulum, nama_mk, sks_teori, sks_praktikum, sifat_mk) VALUES (:k, :kur, :n, :st, :sp, :sf)");
        try {
            $stmt->execute([
                'k' => strtoupper(trim($_POST['kode_mk'])),
                'kur' => (int)$_POST['id_kurikulum'],
                'n' => trim($_POST['nama_mk']),
                'st' => (int)$_POST['sks_teori'],
                'sp' => (int)$_POST['sks_praktikum'],
                'sf' => $_POST['sifat_mk']
            ]);
            log_activity('Tambah Mata Kuliah', "Menambahkan MK {$_POST['kode_mk']} - {$_POST['nama_mk']}", 'success');
            set_flash('success', 'Mata kuliah berhasil ditambahkan.');
        } catch (Exception $e) {
            set_flash('danger', 'Gagal menambahkan mata kuliah: ' . $e->getMessage());
        }
    } elseif ($act === 'hapus_mk') {
        try {
            $db->prepare("DELETE FROM mata_kuliah WHERE kode_mk = :k")->execute(['k' => $_POST['kode_mk']]);
            set_flash('success', 'Mata kuliah berhasil dihapus.');
        } catch (Exception $e) {
            set_flash('danger', 'Mata kuliah tidak dapat dihapus karena sudah memiliki kelas.');
        }
    } elseif ($act === 'tambah_cpmk') {
        $stmt = $db->prepare("INSERT INTO capaian_pembelajaran (kode_cpmk, deskripsi_cpmk, kategori_cpl) VALUES (:k, :d, :kat)");
        $stmt->execute(['k' => strtoupper(trim($_POST['kode_cpmk'])), 'd' => trim($_POST['deskripsi_cpmk']), 'kat' => trim($_POST['kategori_cpl'])]);
        set_flash('success', 'CPMK baru berhasil ditambahkan.');
    } elseif ($act === 'map_cpmk') {
        try {
            $stmt = $db->prepare("INSERT INTO memiliki_capaian (kode_mk, id_cpmk) VALUES (:mk, :c)");
            $stmt->execute(['mk' => $_POST['kode_mk'], 'c' => (int)$_POST['id_cpmk']]);
            set_flash('success', 'CPMK berhasil dipetakan ke mata kuliah.');
        } catch (Exception $e) {
            set_flash('warning', 'Pemetaan CPMK tersebut sudah ada.');
        }
    }
    header('Location: ' . BASE_URL . 'modules/matakuliah/index.php');
    exit;
}

$mkList = $db->query("
    SELECT mk.*, k.nama_kurikulum,
           GROUP_CONCAT(cp.kode_cpmk ORDER BY cp.kode_cpmk SEPARATOR ', ') as daftar_cpmk
    FROM mata_kuliah mk
    JOIN kurikulum k ON mk.id_kurikulum = k.id_kurikulum
    LEFT JOIN memiliki_capaian mc ON mk.kode_mk = mc.kode_mk
    LEFT JOIN capaian_pembelajaran cp ON mc.id_cpmk = cp.id_cpmk
    GROUP BY mk.kode_mk
    ORDER BY mk.kode_mk ASC
")->fetchAll();
$kurikulumList = $db->query("SELECT * FROM kurikulum ORDER BY tahun_berlaku DESC")->fetchAll();
$cpmkList = $db->query("SELECT * FROM capaian_pembelajaran ORDER BY kode_cpmk ASC")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="book-open"></i><span>Daftar Mata Kuliah</span></div>
            <div class="card-subtitle">Kelola mata kuliah dan pemetaan CPMK</div>
        </div>
        <div style="display: flex; gap: 10px;">
            <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalMapCpmk')"><i data-lucide="link"></i><span>Petakan CPMK</span></button>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalTambahMK')"><i data-lucide="plus"></i><span>Tambah Mata Kuliah</span></button>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Mata Kuliah</th>
                        <th>Kurikulum</th>
                        <th>SKS (T/P)</th>
                        <th>Sifat</th>
                        <th>CPMK Terpetakan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mkList as $m): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($m['kode_mk']) ?></strong></td>
                        <td><?= htmlspecialchars($m['nama_mk']) ?></td>
                        <td><small><?= htmlspecialchars($m['nama_kurikulum']) ?></small></td>
                        <td><?= (int)$m['sks_teori'] ?>T / <?= (int)$m['sks_praktikum'] ?>P (Total <?= $m['sks_teori']+$m['sks_praktikum'] ?>)</td>
                        <td><span class="badge <?= $m['sifat_mk']==='Wajib'?'badge-primary':'badge-info' ?>"><?= htmlspecialchars($m['sifat_mk']) ?></span></td>
                        <td><small><?= htmlspecialchars($m['daftar_cpmk'] ?: '-') ?></small></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Hapus mata kuliah ini?')">
                                <input type="hidden" name="action" value="hapus_mk">
                                <input type="hidden" name="kode_mk" value="<?= htmlspecialchars($m['kode_mk']) ?>">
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

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="target"></i><span>Capaian Pembelajaran Mata Kuliah (CPMK)</span></div>
            <div class="card-subtitle">Referensi capaian pembelajaran lulusan &amp; mata kuliah</div>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalTambahCpmk')"><i data-lucide="plus"></i><span>Tambah CPMK</span></button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Kode CPMK</th><th>Kategori CPL</th><th>Deskripsi</th></tr></thead>
                <tbody>
                    <?php foreach ($cpmkList as $c): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($c['kode_cpmk']) ?></strong></td>
                        <td><span class="badge badge-primary"><?= htmlspecialchars($c['kategori_cpl']) ?></span></td>
                        <td><?= htmlspecialchars($c['deskripsi_cpmk']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modals -->
<div class="modal-backdrop" id="modalTambahMK">
    <div class="modal-dialog">
        <div class="modal-header"><h3 class="modal-title">Tambah Mata Kuliah</h3><button type="button" class="modal-close" onclick="closeModal('modalTambahMK')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_mk">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Kode MK</label><input type="text" name="kode_mk" class="form-control" placeholder="IK405" required></div>
                <div class="form-group"><label class="form-label">Nama Mata Kuliah</label><input type="text" name="nama_mk" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Kurikulum</label>
                    <select name="id_kurikulum" class="form-control"><?php foreach ($kurikulumList as $k): ?><option value="<?= $k['id_kurikulum'] ?>"><?= htmlspecialchars($k['nama_kurikulum']) ?></option><?php endforeach; ?></select>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px;">
                    <div class="form-group"><label class="form-label">SKS Teori</label><input type="number" name="sks_teori" class="form-control" value="2" min="0" required></div>
                    <div class="form-group"><label class="form-label">SKS Praktikum</label><input type="number" name="sks_praktikum" class="form-control" value="1" min="0" required></div>
                    <div class="form-group"><label class="form-label">Sifat</label><select name="sifat_mk" class="form-control"><option value="Wajib">Wajib</option><option value="Pilihan">Pilihan</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalTambahMK')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalTambahCpmk">
    <div class="modal-dialog">
        <div class="modal-header"><h3 class="modal-title">Tambah CPMK</h3><button type="button" class="modal-close" onclick="closeModal('modalTambahCpmk')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="tambah_cpmk">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Kode CPMK</label><input type="text" name="kode_cpmk" class="form-control" placeholder="CPMK-07" required></div>
                <div class="form-group"><label class="form-label">Kategori CPL</label><input type="text" name="kategori_cpl" class="form-control" placeholder="Pengetahuan / Keterampilan Khusus" required></div>
                <div class="form-group"><label class="form-label">Deskripsi CPMK</label><textarea name="deskripsi_cpmk" class="form-control" rows="3" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalTambahCpmk')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalMapCpmk">
    <div class="modal-dialog">
        <div class="modal-header"><h3 class="modal-title">Petakan CPMK ke Mata Kuliah</h3><button type="button" class="modal-close" onclick="closeModal('modalMapCpmk')">&times;</button></div>
        <form method="POST"><input type="hidden" name="action" value="map_cpmk">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Mata Kuliah</label>
                    <select name="kode_mk" class="form-control"><?php foreach ($mkList as $m): ?><option value="<?= htmlspecialchars($m['kode_mk']) ?>"><?= htmlspecialchars($m['kode_mk'].' - '.$m['nama_mk']) ?></option><?php endforeach; ?></select>
                </div>
                <div class="form-group"><label class="form-label">CPMK</label>
                    <select name="id_cpmk" class="form-control"><?php foreach ($cpmkList as $c): ?><option value="<?= $c['id_cpmk'] ?>"><?= htmlspecialchars($c['kode_cpmk'].' ('.$c['kategori_cpl'].')') ?></option><?php endforeach; ?></select>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalMapCpmk')">Batal</button><button type="submit" class="btn btn-primary">Petakan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
