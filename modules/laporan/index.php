<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi', 'Kaprodi']);

$pageTitle    = 'Laporan & Rekapitulasi Akademik';
$pageCategory = 'Manajemen & Pengaturan';
$currentMenu  = 'laporan';
$db = getDB();

$jenisLaporan = $_GET['jenis'] ?? 'beban_mengajar';
$results = [];

if ($jenisLaporan === 'beban_mengajar') {
    // Laporan 1: JOIN + COUNT + SUM (Beban Mengajar & Realisasi Pertemuan per Dosen)
    $results = $db->query("
        SELECT d.nidn, d.nama_dosen, d.jabatan_fungsional,
               COUNT(DISTINCT k.id_kelas) AS jumlah_kelas,
               COALESCE(SUM(mk.sks_teori + mk.sks_praktikum), 0) AS total_sks_ajar,
               COUNT(pk.id_pertemuan) AS total_pertemuan
        FROM dosen d
        LEFT JOIN mengampu mg ON d.nidn = mg.nidn
        LEFT JOIN kelas k ON mg.id_kelas = k.id_kelas
        LEFT JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
        LEFT JOIN pertemuan_kuliah pk ON k.id_kelas = pk.id_kelas
        GROUP BY d.nidn, d.nama_dosen, d.jabatan_fungsional
        ORDER BY total_sks_ajar DESC
    ")->fetchAll();
} elseif ($jenisLaporan === 'verifikasi_dokumen') {
    // Laporan 2: JOIN + COUNT + SUM CASE (Rekap Verifikasi Dokumen Bukti & Bobot SKS per Dosen)
    $results = $db->query("
        SELECT d.nidn, d.nama_dosen,
               COUNT(DISTINCT db.id_dokumen) AS total_dokumen,
               SUM(CASE WHEN vb.status_verif = 'Disetujui' THEN 1 ELSE 0 END) AS disetujui,
               SUM(CASE WHEN vb.status_verif IN ('Menunggu','Revisi') THEN 1 ELSE 0 END) AS menunggu_revisi,
               COALESCE(SUM(bp.bobot_sks), 0) AS total_bobot_sks
        FROM dosen d
        LEFT JOIN dokumen_bukti db ON d.nidn = db.nidn
        LEFT JOIN verifikasi_bukti vb ON db.id_dokumen = vb.id_dokumen
        LEFT JOIN dipetakan_ke dk ON db.id_dokumen = dk.id_dokumen
        LEFT JOIN butir_pelaporan bp ON dk.id_butir = bp.id_butir
        GROUP BY d.nidn, d.nama_dosen
        ORDER BY total_dokumen DESC
    ")->fetchAll();
} elseif ($jenisLaporan === 'kelayakan_jabatan') {
    // Laporan 3: JOIN + COUNT + SUM (Kesiapan Kenaikan Jabatan Akademik Dosen)
    $results = $db->query("
        SELECT d.nidn, d.nama_dosen, d.jabatan_fungsional, d.golongan,
               ekj.target_golongan_jabatan, ekj.status_kelayakan, ekj.status_usulan,
               COUNT(pad.id_pemenuhan) AS total_aspek,
               SUM(CASE WHEN pad.status_terpenuhi = 'Terpenuhi' THEN 1 ELSE 0 END) AS aspek_terpenuhi
        FROM evaluasi_kenaikan_jabatan ekj
        JOIN dosen d ON ekj.nidn = d.nidn
        LEFT JOIN pemenuhan_aspek_dosen pad ON ekj.id_evaluasi = pad.id_evaluasi
        GROUP BY ekj.id_evaluasi, d.nidn, d.nama_dosen, d.jabatan_fungsional, d.golongan, ekj.target_golongan_jabatan, ekj.status_kelayakan, ekj.status_usulan
        ORDER BY aspek_terpenuhi DESC
    ")->fetchAll();
} elseif ($jenisLaporan === 'nilai_kelas') {
    // Laporan 4: JOIN + AVG + SUM (Rekapitulasi Nilai & Kelulusan per Mata Kuliah)
    $results = $db->query("
        SELECT mk.kode_mk, mk.nama_mk,
               COUNT(rnk.id_rekap_nilai) AS jumlah_kelas_dinilai,
               ROUND(AVG(rnk.rata_rata_nilai), 2) AS rata_rata_keseluruhan,
               SUM(rnk.jumlah_lulus) AS total_mahasiswa_lulus
        FROM mata_kuliah mk
        JOIN kelas k ON mk.kode_mk = k.kode_mk
        JOIN rekap_nilai_kelas rnk ON k.id_kelas = rnk.id_kelas
        GROUP BY mk.kode_mk, mk.nama_mk
        ORDER BY rata_rata_keseluruhan DESC
    ")->fetchAll();
} else {
    // Laporan 5: JOIN + COUNT (Rekapitulasi Tridharma Dosen: Penelitian, Artikel, Pembimbingan)
    $results = $db->query("
        SELECT d.nidn, d.nama_dosen,
               COUNT(DISTINCT tp.id_penelitian) AS jml_penelitian,
               COUNT(DISTINCT mn.id_artikel) AS jml_artikel,
               COUNT(DISTINCT mp.id_pembimbingan) AS jml_pembimbingan
        FROM dosen d
        LEFT JOIN terlibat_penelitian tp ON d.nidn = tp.nidn
        LEFT JOIN menulis mn ON d.nidn = mn.nidn
        LEFT JOIN melakukan_pembimbingan mp ON d.nidn = mp.nidn
        GROUP BY d.nidn, d.nama_dosen
        ORDER BY jml_penelitian DESC
    ")->fetchAll();
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="bar-chart-3"></i><span>Pusat Laporan Agregasi (SQL JOIN &amp; Aggregate)</span></div>
            <div class="card-subtitle">Laporan resmi terintegrasi lintas data pengajaran, tridharma, dokumen, dan jabatan</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="<?= BASE_URL ?>modules/laporan/cetak.php?jenis=<?= urlencode($jenisLaporan) ?>" target="_blank" class="btn btn-outline btn-sm">
                <i data-lucide="printer"></i><span>Cetak Laporan</span>
            </a>
            <a href="<?= BASE_URL ?>modules/laporan/export-excel.php?jenis=<?= urlencode($jenisLaporan) ?>" class="btn btn-primary btn-sm">
                <i data-lucide="download"></i><span>Ekspor Excel (.CSV)</span>
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
            <div class="form-group" style="margin-bottom: 0; min-width: 320px;">
                <label class="form-label">Pilih Jenis Laporan</label>
                <select name="jenis" class="form-control" onchange="this.form.submit()">
                    <option value="beban_mengajar" <?= $jenisLaporan==='beban_mengajar'?'selected':'' ?>>1. Rekapitulasi Beban Mengajar &amp; Pertemuan Dosen</option>
                    <option value="verifikasi_dokumen" <?= $jenisLaporan==='verifikasi_dokumen'?'selected':'' ?>>2. Rekapitulasi Verifikasi Dokumen Bukti &amp; SKS</option>
                    <option value="kelayakan_jabatan" <?= $jenisLaporan==='kelayakan_jabatan'?'selected':'' ?>>3. Rekapitulasi Kesiapan Kenaikan Jabatan Dosen</option>
                    <option value="nilai_kelas" <?= $jenisLaporan==='nilai_kelas'?'selected':'' ?>>4. Rekapitulasi Rata-rata Nilai &amp; Kelulusan MK</option>
                    <option value="tridharma" <?= $jenisLaporan==='tridharma'?'selected':'' ?>>5. Rekapitulasi Kinerja Tridharma Dosen</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Tampilkan</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern">
                <?php if ($jenisLaporan === 'beban_mengajar'): ?>
                    <thead><tr><th>NIDN</th><th>Nama Dosen</th><th>Jabatan</th><th>Jml Kelas</th><th>Total SKS</th><th>Total Pertemuan</th></tr></thead>
                    <tbody>
                        <?php foreach ($results as $r): ?>
                        <tr><td><?= htmlspecialchars($r['nidn']) ?></td><td><strong><?= htmlspecialchars($r['nama_dosen']) ?></strong></td><td><?= htmlspecialchars($r['jabatan_fungsional']) ?></td><td><?= (int)$r['jumlah_kelas'] ?></td><td><span class="badge badge-primary"><?= (int)$r['total_sks_ajar'] ?> SKS</span></td><td><?= (int)$r['total_pertemuan'] ?> Sesi</td></tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($jenisLaporan === 'verifikasi_dokumen'): ?>
                    <thead><tr><th>NIDN</th><th>Nama Dosen</th><th>Total Dokumen</th><th>Disetujui</th><th>Menunggu/Revisi</th><th>Total Bobot SKS</th></tr></thead>
                    <tbody>
                        <?php foreach ($results as $r): ?>
                        <tr><td><?= htmlspecialchars($r['nidn']) ?></td><td><strong><?= htmlspecialchars($r['nama_dosen']) ?></strong></td><td><?= (int)$r['total_dokumen'] ?></td><td><span class="badge badge-success"><?= (int)$r['disetujui'] ?></span></td><td><span class="badge badge-warning"><?= (int)$r['menunggu_revisi'] ?></span></td><td><strong><?= number_format((float)$r['total_bobot_sks'], 2) ?> SKS</strong></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($jenisLaporan === 'kelayakan_jabatan'): ?>
                    <thead><tr><th>Dosen</th><th>Jabatan &amp; Golongan</th><th>Target</th><th>Aspek Terpenuhi</th><th>Kelayakan</th><th>Usulan</th></tr></thead>
                    <tbody>
                        <?php foreach ($results as $r): ?>
                        <tr><td><strong><?= htmlspecialchars($r['nama_dosen']) ?></strong></td><td><?= htmlspecialchars($r['jabatan_fungsional'].' ('.$r['golongan'].')') ?></td><td><?= htmlspecialchars($r['target_golongan_jabatan']) ?></td><td><span class="badge badge-primary"><?= (int)$r['aspek_terpenuhi'] ?> / <?= (int)$r['total_aspek'] ?></span></td><td><?= badge_status($r['status_kelayakan']) ?></td><td><?= badge_status($r['status_usulan']) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($jenisLaporan === 'nilai_kelas'): ?>
                    <thead><tr><th>Kode MK</th><th>Mata Kuliah</th><th>Kelas Dinilai</th><th>Rata-rata Nilai</th><th>Total Mahasiswa Lulus</th></tr></thead>
                    <tbody>
                        <?php foreach ($results as $r): ?>
                        <tr><td><strong><?= htmlspecialchars($r['kode_mk']) ?></strong></td><td><?= htmlspecialchars($r['nama_mk']) ?></td><td><?= (int)$r['jumlah_kelas_dinilai'] ?></td><td><span class="badge badge-success"><?= number_format((float)$r['rata_rata_keseluruhan'], 2) ?></span></td><td><?= (int)$r['total_mahasiswa_lulus'] ?> Mhs</td></tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php else: ?>
                    <thead><tr><th>NIDN</th><th>Nama Dosen</th><th>Penelitian</th><th>Artikel Jurnal</th><th>Pembimbingan</th></tr></thead>
                    <tbody>
                        <?php foreach ($results as $r): ?>
                        <tr><td><?= htmlspecialchars($r['nidn']) ?></td><td><strong><?= htmlspecialchars($r['nama_dosen']) ?></strong></td><td><span class="badge badge-primary"><?= (int)$r['jml_penelitian'] ?></span></td><td><span class="badge badge-info"><?= (int)$r['jml_artikel'] ?></span></td><td><span class="badge badge-success"><?= (int)$r['jml_pembimbingan'] ?></span></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
