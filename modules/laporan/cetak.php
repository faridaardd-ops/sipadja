<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi', 'Kaprodi']);
$db = getDB();
$jenis = $_GET['jenis'] ?? 'beban_mengajar';

$titles = [
    'beban_mengajar' => 'Laporan Rekapitulasi Beban Mengajar & Pertemuan Dosen',
    'verifikasi_dokumen' => 'Laporan Rekapitulasi Verifikasi Dokumen Bukti & Bobot SKS',
    'kelayakan_jabatan' => 'Laporan Kesiapan Kenaikan Jabatan Akademik Dosen',
    'nilai_kelas' => 'Laporan Rata-rata Nilai & Kelulusan Mata Kuliah',
    'tridharma' => 'Laporan Rekapitulasi Kinerja Tridharma Dosen'
];
$judul = $titles[$jenis] ?? $titles['beban_mengajar'];

if ($jenis === 'beban_mengajar') {
    $rows = $db->query("SELECT d.nidn, d.nama_dosen, d.jabatan_fungsional, COUNT(DISTINCT k.id_kelas) AS jml_kelas, COALESCE(SUM(mk.sks_teori+mk.sks_praktikum),0) AS total_sks, COUNT(pk.id_pertemuan) AS total_pertemuan FROM dosen d LEFT JOIN mengampu mg ON d.nidn=mg.nidn LEFT JOIN kelas k ON mg.id_kelas=k.id_kelas LEFT JOIN mata_kuliah mk ON k.kode_mk=mk.kode_mk LEFT JOIN pertemuan_kuliah pk ON k.id_kelas=pk.id_kelas GROUP BY d.nidn, d.nama_dosen, d.jabatan_fungsional")->fetchAll();
} elseif ($jenis === 'verifikasi_dokumen') {
    $rows = $db->query("SELECT d.nidn, d.nama_dosen, COUNT(DISTINCT db.id_dokumen) AS total_dokumen, SUM(CASE WHEN vb.status_verif='Disetujui' THEN 1 ELSE 0 END) AS disetujui, COALESCE(SUM(bp.bobot_sks),0) AS total_sks FROM dosen d LEFT JOIN dokumen_bukti db ON d.nidn=db.nidn LEFT JOIN verifikasi_bukti vb ON db.id_dokumen=vb.id_dokumen LEFT JOIN dipetakan_ke dk ON db.id_dokumen=dk.id_dokumen LEFT JOIN butir_pelaporan bp ON dk.id_butir=bp.id_butir GROUP BY d.nidn, d.nama_dosen")->fetchAll();
} elseif ($jenis === 'kelayakan_jabatan') {
    $rows = $db->query("SELECT d.nidn, d.nama_dosen, d.jabatan_fungsional, ekj.target_golongan_jabatan, ekj.status_kelayakan, ekj.status_usulan FROM evaluasi_kenaikan_jabatan ekj JOIN dosen d ON ekj.nidn=d.nidn")->fetchAll();
} elseif ($jenis === 'nilai_kelas') {
    $rows = $db->query("SELECT mk.kode_mk, mk.nama_mk, COUNT(rnk.id_rekap_nilai) AS jml_kelas, ROUND(AVG(rnk.rata_rata_nilai),2) AS rata_rata, SUM(rnk.jumlah_lulus) AS total_lulus FROM mata_kuliah mk JOIN kelas k ON mk.kode_mk=k.kode_mk JOIN rekap_nilai_kelas rnk ON k.id_kelas=rnk.id_kelas GROUP BY mk.kode_mk, mk.nama_mk")->fetchAll();
} else {
    $rows = $db->query("SELECT d.nidn, d.nama_dosen, COUNT(DISTINCT tp.id_penelitian) AS penelitian, COUNT(DISTINCT mn.id_artikel) AS artikel, COUNT(DISTINCT mp.id_pembimbingan) AS pembimbingan FROM dosen d LEFT JOIN terlibat_penelitian tp ON d.nidn=tp.nidn LEFT JOIN menulis mn ON d.nidn=mn.nidn LEFT JOIN melakukan_pembimbingan mp ON d.nidn=mp.nidn GROUP BY d.nidn, d.nama_dosen")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($judul) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; color: #1e293b; }
        .kop { border-bottom: 3px double #000; padding-bottom: 12px; margin-bottom: 20px; text-align: center; }
        .kop h2 { margin: 0; font-size: 18px; }
        .kop p { margin: 4px 0 0; font-size: 12px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 13px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #f1f5f9; }
        .ttd { margin-top: 40px; float: right; text-align: center; font-size: 13px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <button class="no-print" onclick="window.print()" style="padding: 8px 16px; margin-bottom: 16px; cursor: pointer;">Cetak / Simpan PDF</button>
    <div class="kop">
        <h2>UNIVERSITAS PENDIDIKAN INDONESIA &mdash; FPMIPA</h2>
        <p>SIPADJA (Sistem Informasi Pengelolaan Administrasi Pengajaran dan Jabatan Akademik Dosen)</p>
    </div>
    <h3 style="text-align: center; margin-bottom: 6px;"><?= htmlspecialchars($judul) ?></h3>
    <p style="text-align: center; font-size: 12px; color: #64748b;">Dicetak pada: <?= format_tanggal(date('Y-m-d H:i:s'), true) ?></p>

    <table>
        <?php if (!empty($rows)): ?>
        <thead><tr><?php foreach (array_keys($rows[0]) as $col): ?><th><?= htmlspecialchars(ucwords(str_replace('_', ' ', $col))) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
            <tr><?php foreach ($r as $val): ?><td><?= htmlspecialchars((string)$val) ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
        </tbody>
        <?php endif; ?>
    </table>

    <div class="ttd">
        Bandung, <?= format_tanggal(date('Y-m-d')) ?><br>
        Ketua Program Studi,<br><br><br><br>
        <strong>Dr. Budi Hartono, M.Kom.</strong><br>
        NIP. 197804152005011002
    </div>
</body>
</html>
