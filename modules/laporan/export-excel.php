<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi', 'Kaprodi']);
$db = getDB();
$jenis = $_GET['jenis'] ?? 'beban_mengajar';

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

$filename = "laporan_sipadja_{$jenis}_" . date('Ymd') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=\"$filename\"");
echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel

$out = fopen('php://output', 'w');
if (!empty($rows)) {
    fputcsv($out, array_keys($rows[0]));
    foreach ($rows as $r) {
        fputcsv($out, $r);
    }
}
fclose($out);
exit;
