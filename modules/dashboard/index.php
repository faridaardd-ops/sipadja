<?php
require_once __DIR__ . '/../../config/app.php';
auth_require();

$pageTitle    = 'Dashboard';
$pageCategory = 'Menu Utama';
$currentMenu  = 'dashboard';

$db = getDB();
$role = active_role();
$nidn = $_SESSION['user_nidn'] ?? null;
$idAsdos = $_SESSION['user_id_asdos'] ?? null;

// Stat queries based on role
if ($role === 'Dosen' && $nidn) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM mengampu WHERE nidn = :n");
    $stmt->execute(['n' => $nidn]);
    $stat1 = ['label' => 'Kelas Diampu', 'val' => (int)$stmt->fetchColumn(), 'unit' => 'Kelas', 'meta' => 'Semester aktif', 'icon' => 'layers', 'color' => 'blue'];

    $stmt = $db->prepare("SELECT COUNT(*) FROM pertemuan_kuliah pk JOIN mengampu m ON pk.id_kelas = m.id_kelas WHERE m.nidn = :n");
    $stmt->execute(['n' => $nidn]);
    $stat2 = ['label' => 'Pertemuan Tercatat', 'val' => (int)$stmt->fetchColumn(), 'unit' => 'Sesi', 'meta' => 'Berita acara kuliah', 'icon' => 'file-text', 'color' => 'pink'];

    $stmt = $db->prepare("SELECT COUNT(*) FROM dokumen_bukti WHERE nidn = :n");
    $stmt->execute(['n' => $nidn]);
    $stat3 = ['label' => 'Dokumen Bukti Saya', 'val' => (int)$stmt->fetchColumn(), 'unit' => 'Berkas', 'meta' => 'Terpetakan ke butir', 'icon' => 'folder-check', 'color' => 'green'];

    $stmt = $db->prepare("SELECT COALESCE(MAX(total_sks_kegiatan), 0) FROM rekap_pelaporan WHERE nidn = :n");
    $stmt->execute(['n' => $nidn]);
    $stat4 = ['label' => 'Total SKS Pelaporan', 'val' => number_format((float)$stmt->fetchColumn(), 1), 'unit' => 'SKS', 'meta' => 'Rekap BKD/SISTER', 'icon' => 'award', 'color' => 'orange'];
} elseif ($role === 'Asisten Dosen' && $idAsdos) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM mendampingi WHERE id_asdos = :a");
    $stmt->execute(['a' => $idAsdos]);
    $stat1 = ['label' => 'Kelas Didampingi', 'val' => (int)$stmt->fetchColumn(), 'unit' => 'Kelas', 'meta' => 'Penugasan aktif', 'icon' => 'layers', 'color' => 'blue'];

    $stmt = $db->prepare("SELECT COUNT(*) FROM jadwal_asistensi WHERE id_asdos = :a");
    $stmt->execute(['a' => $idAsdos]);
    $stat2 = ['label' => 'Jadwal Asistensi', 'val' => (int)$stmt->fetchColumn(), 'unit' => 'Sesi/Mg', 'meta' => 'Praktikum & Tutorial', 'icon' => 'calendar', 'color' => 'pink'];

    $stmt = $db->prepare("SELECT COUNT(*) FROM jurnal_asistensi ja JOIN jadwal_asistensi j ON ja.id_jadwal_asistensi = j.id_jadwal_asistensi WHERE j.id_asdos = :a");
    $stmt->execute(['a' => $idAsdos]);
    $stat3 = ['label' => 'Jurnal Asistensi', 'val' => (int)$stmt->fetchColumn(), 'unit' => 'Entri', 'meta' => 'Kegiatan terlaksana', 'icon' => 'clipboard-list', 'color' => 'green'];

    $stmt = $db->prepare("SELECT COALESCE(ROUND(AVG(ja.jumlah_hadir), 0), 0) FROM jurnal_asistensi ja JOIN jadwal_asistensi j ON ja.id_jadwal_asistensi = j.id_jadwal_asistensi WHERE j.id_asdos = :a");
    $stmt->execute(['a' => $idAsdos]);
    $stat4 = ['label' => 'Rata-rata Kehadiran', 'val' => (int)$stmt->fetchColumn(), 'unit' => 'Mhs', 'meta' => 'Per sesi asistensi', 'icon' => 'users', 'color' => 'orange'];
} else {
    // Admin Prodi & Kaprodi
    $stat1 = ['label' => 'Dosen Aktif', 'val' => (int)$db->query("SELECT COUNT(*) FROM dosen WHERE status_dosen = 'Aktif'")->fetchColumn(), 'unit' => 'Dosen', 'meta' => (int)$db->query("SELECT COUNT(*) FROM asisten_dosen WHERE status_asdos = 'aktif'")->fetchColumn() . ' Asisten Dosen aktif', 'icon' => 'users', 'color' => 'blue'];
    $stat2 = ['label' => 'Kelas Perkuliahan', 'val' => (int)$db->query("SELECT COUNT(*) FROM kelas")->fetchColumn(), 'unit' => 'Kelas', 'meta' => (int)$db->query("SELECT COUNT(*) FROM pertemuan_kuliah")->fetchColumn() . ' Pertemuan tercatat', 'icon' => 'layers', 'color' => 'pink'];
    $stat3 = ['label' => 'Menunggu Verifikasi', 'val' => (int)$db->query("SELECT COUNT(*) FROM verifikasi_bukti WHERE status_verif IN ('Menunggu','Revisi')")->fetchColumn(), 'unit' => 'Dokumen', 'meta' => (int)$db->query("SELECT COUNT(*) FROM verifikasi_bukti WHERE status_verif = 'Disetujui'")->fetchColumn() . ' Disetujui', 'icon' => 'check-square', 'color' => 'green'];
    $stat4 = ['label' => 'Dosen Layak Naik Jabatan', 'val' => (int)$db->query("SELECT COUNT(*) FROM evaluasi_kenaikan_jabatan WHERE status_kelayakan = 'Layak'")->fetchColumn(), 'unit' => 'Dosen', 'meta' => (int)$db->query("SELECT COUNT(*) FROM evaluasi_kenaikan_jabatan WHERE status_kelayakan <> 'Layak'")->fetchColumn() . ' Perlu tindak lanjut', 'icon' => 'trending-up', 'color' => 'orange'];
}

// Chart 1: Distribusi Dokumen Bukti per Kategori
$katDok = $db->query("
    SELECT jdb.kategori, COUNT(db.id_dokumen) as total
    FROM jenis_dokumen_bukti jdb
    LEFT JOIN dokumen_bukti db ON jdb.id_jenis_dokumen = db.id_jenis_dokumen
    GROUP BY jdb.kategori
    ORDER BY total DESC
")->fetchAll();
$katLabels = array_column($katDok, 'kategori');
$katTotals = array_map('intval', array_column($katDok, 'total'));

// Chart 2: Status Verifikasi Dokumen
$verData = $db->query("
    SELECT status_verif, COUNT(*) as total
    FROM verifikasi_bukti
    GROUP BY status_verif
")->fetchAll();
$verLabels = array_column($verData, 'status_verif');
$verTotals = array_map('intval', array_column($verData, 'total'));

// Kesiapan Jabatan (from View v_kesiapan_jabatan_dosen)
if ($role === 'Dosen' && $nidn) {
    $stmtEval = $db->prepare("SELECT * FROM v_kesiapan_jabatan_dosen WHERE nidn = :n");
    $stmtEval->execute(['n' => $nidn]);
    $evaluasiList = $stmtEval->fetchAll();
} else {
    $evaluasiList = $db->query("SELECT * FROM v_kesiapan_jabatan_dosen ORDER BY FIELD(status_kelayakan, 'Perlu Tindak Lanjut', 'Belum Layak', 'Layak')")->fetchAll();
}

// Recent Activities
$recentActivities = $db->query("SELECT * FROM aktivitas ORDER BY id DESC LIMIT 6")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<!-- STATS GRID -->
<div class="stats-grid">
    <?php foreach ([$stat1, $stat2, $stat3, $stat4] as $st): ?>
    <div class="stat-card <?= $st['color'] ?>">
        <div class="stat-content">
            <div class="stat-label"><?= htmlspecialchars($st['label']) ?></div>
            <div class="stat-value"><?= htmlspecialchars($st['val']) ?> <span style="font-size: 0.9rem; font-weight: 500; color: var(--text-secondary);"><?= htmlspecialchars($st['unit']) ?></span></div>
            <div class="stat-meta">
                <i data-lucide="info" style="width: 14px; height: 14px; color: var(--primary-blue);"></i>
                <span><?= htmlspecialchars($st['meta']) ?></span>
            </div>
        </div>
        <div class="stat-icon-wrap">
            <i data-lucide="<?= $st['icon'] ?>" style="width: 26px; height: 26px;"></i>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- CHARTS ROW -->
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 24px;">
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title"><i data-lucide="bar-chart-2"></i><span>Distribusi Dokumen Bukti per Kategori</span></div>
                <div class="card-subtitle">Rekapitulasi unggahan bukti pengajaran, penelitian, publikasi, dan pembimbingan</div>
            </div>
        </div>
        <div class="card-body">
            <canvas id="kategoriDokChart" height="110"></canvas>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title"><i data-lucide="pie-chart"></i><span>Status Verifikasi Bukti</span></div>
                <div class="card-subtitle">Persentase kelayakan dokumen bukti</div>
            </div>
        </div>
        <div class="card-body" style="display: flex; align-items: center; justify-content: center;">
            <canvas id="verifChart" height="200"></canvas>
        </div>
    </div>
</div>

<!-- BOTTOM ROW: Kesiapan Jabatan & Pengingat Kaprodi + Aktivitas Terbaru -->
<div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 24px;">
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title"><i data-lucide="trending-up"></i><span>Pemantauan Kenaikan Jabatan &amp; Pengingat Kaprodi</span></div>
                <div class="card-subtitle">Status kelayakan, pemenuhan aspek, dan pengingat tindak lanjut dari Kaprodi</div>
            </div>
            <?php if (in_array($role, ['Admin Prodi', 'Kaprodi', 'Dosen'])): ?>
            <a href="<?= BASE_URL ?>modules/jabatan/index.php" class="btn btn-outline btn-sm">Lihat Detail</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Dosen</th>
                            <th>Target Jabatan</th>
                            <th>Aspek</th>
                            <th>Kelayakan &amp; Pengingat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($evaluasiList as $ev): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 600;"><?= htmlspecialchars($ev['nama_dosen']) ?></div>
                                <small style="color: var(--text-secondary);"><?= htmlspecialchars($ev['jabatan_saat_ini']) ?> (<?= htmlspecialchars($ev['golongan_saat_ini']) ?>)</small>
                            </td>
                            <td><?= htmlspecialchars($ev['target_golongan_jabatan']) ?></td>
                            <td>
                                <span class="badge badge-primary"><?= (int)$ev['aspek_terpenuhi'] ?> / <?= (int)$ev['total_aspek_dinilai'] ?></span>
                            </td>
                            <td>
                                <?= badge_status($ev['status_kelayakan']) ?>
                                <?php if (!empty($ev['pengingat_kaprodi'])): ?>
                                    <div style="font-size: 0.76rem; color: var(--text-secondary); margin-top: 4px;"><?= htmlspecialchars($ev['pengingat_kaprodi']) ?></div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($evaluasiList)): ?>
                        <tr><td colspan="4" style="text-align: center; color: var(--text-muted);">Belum ada data evaluasi jabatan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title"><i data-lucide="activity"></i><span>Aktivitas Sistem Terbaru</span></div>
                <div class="card-subtitle">Jejak audit operasional SIPADJA</div>
            </div>
        </div>
        <div class="card-body">
            <?php foreach ($recentActivities as $act): ?>
            <div style="display: flex; gap: 12px; padding-bottom: 12px; margin-bottom: 12px; border-bottom: 1px solid var(--border-light);">
                <div style="width: 34px; height: 34px; border-radius: 10px; background: var(--light-blue); color: var(--primary-blue); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i data-lucide="bell" style="width: 16px; height: 16px;"></i>
                </div>
                <div style="flex: 1;">
                    <div style="font-weight: 600; font-size: 0.85rem;"><?= htmlspecialchars($act['aksi']) ?>
                        <?php if (!empty($act['peran_aktif'])): ?>
                            <span class="badge badge-secondary" style="font-size: 0.68rem;"><?= htmlspecialchars($act['peran_aktif']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size: 0.78rem; color: var(--text-secondary);"><?= htmlspecialchars($act['deskripsi']) ?></div>
                    <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 2px;"><?= htmlspecialchars($act['nama_user']) ?> &bull; <?= format_tanggal($act['created_at'], true) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx1 = document.getElementById('kategoriDokChart');
    if (ctx1) {
        new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: <?= json_encode($katLabels) ?>,
                datasets: [{
                    label: 'Jumlah Dokumen Bukti',
                    data: <?= json_encode($katTotals) ?>,
                    backgroundColor: ['#2563EB', '#EC4899', '#10B981', '#F59E0B', '#6366F1'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    }

    const ctx2 = document.getElementById('verifChart');
    if (ctx2) {
        new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($verLabels) ?>,
                datasets: [{
                    data: <?= json_encode($verTotals) ?>,
                    backgroundColor: ['#10B981', '#F59E0B', '#EF4444', '#2563EB'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
