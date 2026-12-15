<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi']);

$pageTitle    = 'Tahun Akademik, Semester & Kurikulum';
$pageCategory = 'Data Master Akademik';
$currentMenu  = 'akademik';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'tambah_tahun') {
        $ta = trim($_POST['tahun_ajaran'] ?? '');
        $st = $_POST['status_aktif'] ?? 'nonaktif';
        if ($ta) {
            if ($st === 'aktif') { $db->exec("UPDATE tahun_akademik SET status_aktif = 'nonaktif'"); }
            $stmt = $db->prepare("INSERT INTO tahun_akademik (tahun_ajaran, status_aktif) VALUES (:ta, :st)");
            $stmt->execute(['ta' => $ta, 'st' => $st]);
            log_activity('Tambah Tahun Akademik', "Menambahkan tahun ajaran $ta ($st)", 'success');
            set_flash('success', "Tahun ajaran $ta berhasil ditambahkan.");
        }
    } elseif ($act === 'aktifkan_tahun') {
        $id = (int)($_POST['id_tahun'] ?? 0);
        $db->exec("UPDATE tahun_akademik SET status_aktif = 'nonaktif'");
        $db->prepare("UPDATE tahun_akademik SET status_aktif = 'aktif' WHERE id_tahun = :id")->execute(['id' => $id]);
        set_flash('success', 'Tahun akademik aktif berhasil diperbarui.');
    } elseif ($act === 'tambah_semester') {
        $stmt = $db->prepare("INSERT INTO semester (id_tahun, jenis_semester, tgl_mulai, tgl_selesai) VALUES (:t, :j, :m, :s)");
        $stmt->execute(['t' => (int)$_POST['id_tahun'], 'j' => $_POST['jenis_semester'], 'm' => $_POST['tgl_mulai'], 's' => $_POST['tgl_selesai']]);
        log_activity('Tambah Semester', "Menambahkan semester {$_POST['jenis_semester']}", 'success');
        set_flash('success', 'Semester berhasil ditambahkan.');
    } elseif ($act === 'tambah_kurikulum') {
        $stmt = $db->prepare("INSERT INTO kurikulum (nama_kurikulum, tahun_berlaku, status) VALUES (:n, :tb, :st)");
        $stmt->execute(['n' => trim($_POST['nama_kurikulum']), 'tb' => (int)$_POST['tahun_berlaku'], 'st' => $_POST['status']]);
        log_activity('Tambah Kurikulum', "Menambahkan kurikulum {$_POST['nama_kurikulum']}", 'success');
        set_flash('success', 'Kurikulum berhasil ditambahkan.');
    } elseif ($act === 'hapus_kurikulum') {
        try {
            $db->prepare("DELETE FROM kurikulum WHERE id_kurikulum = :id")->execute(['id' => (int)$_POST['id_kurikulum']]);
            set_flash('success', 'Kurikulum dihapus.');
        } catch (Exception $e) {
            set_flash('danger', 'Kurikulum tidak dapat dihapus karena masih digunakan oleh mata kuliah.');
        }
    }
    header('Location: ' . BASE_URL . 'modules/akademik/index.php');
    exit;
}

$tahunList = $db->query("SELECT * FROM tahun_akademik ORDER BY tahun_ajaran DESC")->fetchAll();
$semesterList = $db->query("SELECT s.*, ta.tahun_ajaran FROM semester s JOIN tahun_akademik ta ON s.id_tahun = ta.id_tahun ORDER BY s.id_semester DESC")->fetchAll();
$kurikulumList = $db->query("SELECT k.*, (SELECT COUNT(*) FROM mata_kuliah mk WHERE mk.id_kurikulum = k.id_kurikulum) as jml_mk FROM kurikulum k ORDER BY k.tahun_berlaku DESC")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">
    <!-- Tahun Akademik -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title"><i data-lucide="calendar"></i><span>Tahun Akademik</span></div>
                <div class="card-subtitle">Pengaturan tahun ajaran aktif program studi</div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalTahun')"><i data-lucide="plus"></i><span>Tambah</span></button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table-modern">
                    <thead><tr><th>Tahun Ajaran</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($tahunList as $t): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($t['tahun_ajaran']) ?></strong></td>
                            <td><?= badge_status($t['status_aktif']) ?></td>
                            <td>
                                <?php if ($t['status_aktif'] !== 'aktif'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="aktifkan_tahun">
                                    <input type="hidden" name="id_tahun" value="<?= $t['id_tahun'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">Set Aktif</button>
                                </form>
                                <?php else: ?>
                                <span style="font-size: 0.78rem; color: var(--success-green); font-weight: 600;">Sedang Berjalan</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Kurikulum -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title"><i data-lucide="book-marked"></i><span>Kurikulum</span></div>
                <div class="card-subtitle">Daftar kurikulum yang berlaku</div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalKurikulum')"><i data-lucide="plus"></i><span>Tambah</span></button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table-modern">
                    <thead><tr><th>Nama Kurikulum</th><th>Tahun</th><th>MK</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($kurikulumList as $k): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($k['nama_kurikulum']) ?></strong></td>
                            <td><?= htmlspecialchars($k['tahun_berlaku']) ?></td>
                            <td><span class="badge badge-primary"><?= (int)$k['jml_mk'] ?></span></td>
                            <td><?= badge_status($k['status']) ?></td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Hapus kurikulum ini?')">
                                    <input type="hidden" name="action" value="hapus_kurikulum">
                                    <input type="hidden" name="id_kurikulum" value="<?= $k['id_kurikulum'] ?>">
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
</div>

<!-- Semester -->
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="calendar-range"></i><span>Daftar Semester</span></div>
            <div class="card-subtitle">Periode semester Ganjil, Genap, dan Pendek</div>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalSemester')"><i data-lucide="plus"></i><span>Tambah Semester</span></button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <thead><tr><th>Tahun Ajaran</th><th>Jenis Semester</th><th>Tanggal Mulai</th><th>Tanggal Selesai</th></tr></thead>
                <tbody>
                    <?php foreach ($semesterList as $s): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($s['tahun_ajaran']) ?></strong></td>
                        <td><span class="badge badge-primary"><?= htmlspecialchars($s['jenis_semester']) ?></span></td>
                        <td><?= format_tanggal($s['tgl_mulai']) ?></td>
                        <td><?= format_tanggal($s['tgl_selesai']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modals -->
<div class="modal-backdrop" id="modalTahun">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Tambah Tahun Akademik</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalTahun')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah_tahun">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Tahun Ajaran</label>
                    <input type="text" name="tahun_ajaran" class="form-control" placeholder="Contoh: 2027/2028" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status_aktif" class="form-control">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalTahun')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalSemester">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Tambah Semester</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalSemester')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah_semester">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Tahun Akademik</label>
                    <select name="id_tahun" class="form-control" required>
                        <?php foreach ($tahunList as $t): ?>
                            <option value="<?= $t['id_tahun'] ?>"><?= htmlspecialchars($t['tahun_ajaran']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Jenis Semester</label>
                    <select name="jenis_semester" class="form-control" required>
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                        <option value="Pendek">Pendek</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" name="tgl_mulai" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Selesai</label>
                    <input type="date" name="tgl_selesai" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalSemester')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalKurikulum">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Tambah Kurikulum</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalKurikulum')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah_kurikulum">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Kurikulum</label>
                    <input type="text" name="nama_kurikulum" class="form-control" placeholder="Contoh: Kurikulum OBE 2026" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tahun Berlaku</label>
                    <input type="number" name="tahun_berlaku" class="form-control" value="2026" min="2000" max="2099" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalKurikulum')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
