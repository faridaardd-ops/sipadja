-- ============================================================
-- DATABASE SCHEMA: SIPADJA
-- Sistem Informasi Pengelolaan Administrasi Pengajaran dan
-- Jabatan Akademik Dosen
-- Total Tabel Utama: 31 Entitas + 8 Relasi Many-to-Many = 39 Tabel
-- (+ 1 Tabel Audit Aktivitas Sistem)
-- ============================================================

CREATE DATABASE IF NOT EXISTS `db_sipadja` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_sipadja`;

-- User MySQL Khusus Aplikasi (Bukan Root)
CREATE USER IF NOT EXISTS 'sipadja_user'@'localhost' IDENTIFIED BY 'Sipadja2026!';
GRANT ALL PRIVILEGES ON `db_sipadja`.* TO 'sipadja_user'@'localhost';
FLUSH PRIVILEGES;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `aktivitas`;
DROP TABLE IF EXISTS `dipetakan_ke`;
DROP TABLE IF EXISTS `melakukan_pembimbingan`;
DROP TABLE IF EXISTS `menulis`;
DROP TABLE IF EXISTS `terlibat_penelitian`;
DROP TABLE IF EXISTS `mendampingi`;
DROP TABLE IF EXISTS `mengampu`;
DROP TABLE IF EXISTS `memiliki_capaian`;
DROP TABLE IF EXISTS `memiliki_peran`;
DROP TABLE IF EXISTS `pemenuhan_aspek_dosen`;
DROP TABLE IF EXISTS `evaluasi_kenaikan_jabatan`;
DROP TABLE IF EXISTS `aspek_jabatan`;
DROP TABLE IF EXISTS `rekap_pelaporan`;
DROP TABLE IF EXISTS `butir_pelaporan`;
DROP TABLE IF EXISTS `verifikasi_bukti`;
DROP TABLE IF EXISTS `dokumen_bukti`;
DROP TABLE IF EXISTS `jenis_dokumen_bukti`;
DROP TABLE IF EXISTS `pembimbingan`;
DROP TABLE IF EXISTS `artikel_jurnal`;
DROP TABLE IF EXISTS `penelitian`;
DROP TABLE IF EXISTS `rekap_nilai_kelas`;
DROP TABLE IF EXISTS `komponen_nilai`;
DROP TABLE IF EXISTS `jurnal_asistensi`;
DROP TABLE IF EXISTS `pertemuan_kuliah`;
DROP TABLE IF EXISTS `rps_mingguan`;
DROP TABLE IF EXISTS `rps`;
DROP TABLE IF EXISTS `jadwal_asistensi`;
DROP TABLE IF EXISTS `jadwal_kelas`;
DROP TABLE IF EXISTS `kelas`;
DROP TABLE IF EXISTS `ruangan`;
DROP TABLE IF EXISTS `capaian_pembelajaran`;
DROP TABLE IF EXISTS `mata_kuliah`;
DROP TABLE IF EXISTS `kurikulum`;
DROP TABLE IF EXISTS `semester`;
DROP TABLE IF EXISTS `tahun_akademik`;
DROP TABLE IF EXISTS `asisten_dosen`;
DROP TABLE IF EXISTS `kaprodi`;
DROP TABLE IF EXISTS `dosen`;
DROP TABLE IF EXISTS `peran`;
DROP TABLE IF EXISTS `pengguna`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Pengguna
CREATE TABLE `pengguna` (
  `id_pengguna` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `foto` VARCHAR(255) NOT NULL DEFAULT 'default_avatar.png',
  `status_aktif` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Peran
CREATE TABLE `peran` (
  `id_peran` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_peran` VARCHAR(50) NOT NULL UNIQUE,
  `deskripsi_akses` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 32. Relasi M:N memiliki_peran (Pengguna <-> Peran)
CREATE TABLE `memiliki_peran` (
  `id_pengguna` INT NOT NULL,
  `id_peran` INT NOT NULL,
  `tgl_ditetapkan` DATE NOT NULL DEFAULT (CURRENT_DATE),
  PRIMARY KEY (`id_pengguna`, `id_peran`),
  FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna`(`id_pengguna`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_peran`) REFERENCES `peran`(`id_peran`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Dosen
CREATE TABLE `dosen` (
  `nidn` VARCHAR(20) PRIMARY KEY,
  `id_pengguna` INT NOT NULL UNIQUE,
  `nip` VARCHAR(30) NOT NULL UNIQUE,
  `nama_dosen` VARCHAR(120) NOT NULL,
  `gelar` VARCHAR(60) DEFAULT NULL,
  `jabatan_fungsional` ENUM('Tenaga Pengajar', 'Asisten Ahli', 'Lektor', 'Lektor Kepala', 'Guru Besar') NOT NULL DEFAULT 'Asisten Ahli',
  `golongan` VARCHAR(10) NOT NULL DEFAULT 'III/b',
  `tmt_jabatan` DATE NOT NULL,
  `status_dosen` ENUM('Aktif', 'Cuti', 'Tugas Belajar', 'Pensiun') NOT NULL DEFAULT 'Aktif',
  FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna`(`id_pengguna`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Kaprodi
CREATE TABLE `kaprodi` (
  `id_kaprodi` INT AUTO_INCREMENT PRIMARY KEY,
  `nidn` VARCHAR(20) NOT NULL,
  `periode_jabatan` VARCHAR(30) NOT NULL,
  `tgl_mulai` DATE NOT NULL,
  `tgl_selesai` DATE NOT NULL,
  `status_aktif` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Asisten Dosen
CREATE TABLE `asisten_dosen` (
  `id_asdos` INT AUTO_INCREMENT PRIMARY KEY,
  `id_pengguna` INT NOT NULL UNIQUE,
  `nim` VARCHAR(20) NOT NULL UNIQUE,
  `nama_asdos` VARCHAR(120) NOT NULL,
  `angkatan` YEAR NOT NULL,
  `status_asdos` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna`(`id_pengguna`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Tahun Akademik
CREATE TABLE `tahun_akademik` (
  `id_tahun` INT AUTO_INCREMENT PRIMARY KEY,
  `tahun_ajaran` VARCHAR(20) NOT NULL UNIQUE,
  `status_aktif` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'nonaktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Semester
CREATE TABLE `semester` (
  `id_semester` INT AUTO_INCREMENT PRIMARY KEY,
  `id_tahun` INT NOT NULL,
  `jenis_semester` ENUM('Ganjil', 'Genap', 'Pendek') NOT NULL,
  `tgl_mulai` DATE NOT NULL,
  `tgl_selesai` DATE NOT NULL,
  UNIQUE KEY `uq_tahun_semester` (`id_tahun`, `jenis_semester`),
  FOREIGN KEY (`id_tahun`) REFERENCES `tahun_akademik`(`id_tahun`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Kurikulum
CREATE TABLE `kurikulum` (
  `id_kurikulum` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kurikulum` VARCHAR(120) NOT NULL,
  `tahun_berlaku` YEAR NOT NULL,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Mata Kuliah
CREATE TABLE `mata_kuliah` (
  `kode_mk` VARCHAR(20) PRIMARY KEY,
  `id_kurikulum` INT NOT NULL,
  `nama_mk` VARCHAR(150) NOT NULL,
  `sks_teori` INT NOT NULL DEFAULT 2,
  `sks_praktikum` INT NOT NULL DEFAULT 0,
  `sifat_mk` ENUM('Wajib', 'Pilihan') NOT NULL DEFAULT 'Wajib',
  FOREIGN KEY (`id_kurikulum`) REFERENCES `kurikulum`(`id_kurikulum`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Capaian Pembelajaran
CREATE TABLE `capaian_pembelajaran` (
  `id_cpmk` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_cpmk` VARCHAR(25) NOT NULL UNIQUE,
  `deskripsi_cpmk` TEXT NOT NULL,
  `kategori_cpl` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 33. Relasi M:N memiliki_capaian (Mata Kuliah <-> Capaian Pembelajaran)
CREATE TABLE `memiliki_capaian` (
  `kode_mk` VARCHAR(20) NOT NULL,
  `id_cpmk` INT NOT NULL,
  PRIMARY KEY (`kode_mk`, `id_cpmk`),
  FOREIGN KEY (`kode_mk`) REFERENCES `mata_kuliah`(`kode_mk`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_cpmk`) REFERENCES `capaian_pembelajaran`(`id_cpmk`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Ruangan
CREATE TABLE `ruangan` (
  `kode_ruang` VARCHAR(20) PRIMARY KEY,
  `nama_ruang` VARCHAR(100) NOT NULL,
  `gedung` VARCHAR(80) NOT NULL,
  `kapasitas` INT NOT NULL DEFAULT 40,
  `jenis_ruang` ENUM('Teori', 'Lab/Praktikum', 'Seminar') NOT NULL DEFAULT 'Teori'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. Kelas
CREATE TABLE `kelas` (
  `id_kelas` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_mk` VARCHAR(20) NOT NULL,
  `id_semester` INT NOT NULL,
  `nama_kelas` VARCHAR(20) NOT NULL,
  `kuota` INT NOT NULL DEFAULT 40,
  `metode_kuliah` ENUM('Luring', 'Daring', 'Hybrid') NOT NULL DEFAULT 'Luring',
  FOREIGN KEY (`kode_mk`) REFERENCES `mata_kuliah`(`kode_mk`) ON UPDATE CASCADE ON DELETE RESTRICT,
  FOREIGN KEY (`id_semester`) REFERENCES `semester`(`id_semester`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 34. Relasi M:N mengampu (Dosen <-> Kelas)
CREATE TABLE `mengampu` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_kelas` INT NOT NULL,
  `peran_pengampu` ENUM('Koordinator', 'Anggota') NOT NULL DEFAULT 'Koordinator',
  PRIMARY KEY (`nidn`, `id_kelas`),
  FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_kelas`) REFERENCES `kelas`(`id_kelas`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 35. Relasi M:N mendampingi (Asisten Dosen <-> Kelas)
CREATE TABLE `mendampingi` (
  `id_asdos` INT NOT NULL,
  `id_kelas` INT NOT NULL,
  `tugas` VARCHAR(100) NOT NULL DEFAULT 'Asisten Praktikum',
  PRIMARY KEY (`id_asdos`, `id_kelas`),
  FOREIGN KEY (`id_asdos`) REFERENCES `asisten_dosen`(`id_asdos`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_kelas`) REFERENCES `kelas`(`id_kelas`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. Jadwal Kelas
CREATE TABLE `jadwal_kelas` (
  `id_jadwal` INT AUTO_INCREMENT PRIMARY KEY,
  `id_kelas` INT NOT NULL,
  `kode_ruang` VARCHAR(20) NOT NULL,
  `hari` ENUM('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu') NOT NULL,
  `jam_mulai` TIME NOT NULL,
  `jam_selesai` TIME NOT NULL,
  `jenis_sesi` ENUM('Teori', 'Praktikum', 'Responsi') NOT NULL DEFAULT 'Teori',
  FOREIGN KEY (`id_kelas`) REFERENCES `kelas`(`id_kelas`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`kode_ruang`) REFERENCES `ruangan`(`kode_ruang`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 14. Jadwal Asistensi
CREATE TABLE `jadwal_asistensi` (
  `id_jadwal_asistensi` INT AUTO_INCREMENT PRIMARY KEY,
  `id_kelas` INT NOT NULL,
  `id_asdos` INT NOT NULL,
  `hari` ENUM('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu') NOT NULL,
  `jam_mulai` TIME NOT NULL,
  `jam_selesai` TIME NOT NULL,
  `jenis_kegiatan` ENUM('Praktikum', 'Asistensi', 'Tutorial') NOT NULL DEFAULT 'Praktikum',
  FOREIGN KEY (`id_kelas`) REFERENCES `kelas`(`id_kelas`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_asdos`) REFERENCES `asisten_dosen`(`id_asdos`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 15. RPS
CREATE TABLE `rps` (
  `id_rps` INT AUTO_INCREMENT PRIMARY KEY,
  `id_kelas` INT NOT NULL,
  `nidn` VARCHAR(20) NOT NULL,
  `nomor_dokumen` VARCHAR(60) NOT NULL UNIQUE,
  `tgl_sah` DATE NOT NULL,
  `deskripsi_singkat` TEXT NOT NULL,
  FOREIGN KEY (`id_kelas`) REFERENCES `kelas`(`id_kelas`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 16. RPS Mingguan
CREATE TABLE `rps_mingguan` (
  `id_rps_mingguan` INT AUTO_INCREMENT PRIMARY KEY,
  `id_rps` INT NOT NULL,
  `minggu_ke` INT NOT NULL,
  `materi_ajar` TEXT NOT NULL,
  `metode_pembelajaran` VARCHAR(120) NOT NULL,
  FOREIGN KEY (`id_rps`) REFERENCES `rps`(`id_rps`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 17. Pertemuan Kuliah
CREATE TABLE `pertemuan_kuliah` (
  `id_pertemuan` INT AUTO_INCREMENT PRIMARY KEY,
  `id_kelas` INT NOT NULL,
  `pertemuan_ke` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `topik_bahasan` VARCHAR(255) NOT NULL,
  `berita_acara` TEXT NOT NULL,
  FOREIGN KEY (`id_kelas`) REFERENCES `kelas`(`id_kelas`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 18. Jurnal Asistensi
CREATE TABLE `jurnal_asistensi` (
  `id_jurnal` INT AUTO_INCREMENT PRIMARY KEY,
  `id_jadwal_asistensi` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `materi_asistensi` VARCHAR(255) NOT NULL,
  `jumlah_hadir` INT NOT NULL DEFAULT 0,
  `catatan` TEXT DEFAULT NULL,
  FOREIGN KEY (`id_jadwal_asistensi`) REFERENCES `jadwal_asistensi`(`id_jadwal_asistensi`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 19. Komponen Nilai
CREATE TABLE `komponen_nilai` (
  `id_komponen` INT AUTO_INCREMENT PRIMARY KEY,
  `id_kelas` INT NOT NULL,
  `nama_komponen` VARCHAR(100) NOT NULL,
  `bobot_persen` DECIMAL(5,2) NOT NULL,
  FOREIGN KEY (`id_kelas`) REFERENCES `kelas`(`id_kelas`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 20. Rekap Nilai Kelas
CREATE TABLE `rekap_nilai_kelas` (
  `id_rekap_nilai` INT AUTO_INCREMENT PRIMARY KEY,
  `id_kelas` INT NOT NULL,
  `rata_rata_nilai` DECIMAL(5,2) NOT NULL,
  `jumlah_lulus` INT NOT NULL DEFAULT 0,
  `tgl_rilis` DATE NOT NULL,
  FOREIGN KEY (`id_kelas`) REFERENCES `kelas`(`id_kelas`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 21. Penelitian
CREATE TABLE `penelitian` (
  `id_penelitian` INT AUTO_INCREMENT PRIMARY KEY,
  `judul_penelitian` VARCHAR(255) NOT NULL,
  `skema` VARCHAR(100) NOT NULL,
  `sumber_dana` VARCHAR(120) NOT NULL,
  `tahun_pelaksanaan` YEAR NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 36. Relasi M:N terlibat_penelitian (Dosen <-> Penelitian)
CREATE TABLE `terlibat_penelitian` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_penelitian` INT NOT NULL,
  `peran_peneliti` ENUM('Ketua', 'Anggota') NOT NULL DEFAULT 'Ketua',
  PRIMARY KEY (`nidn`, `id_penelitian`),
  FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_penelitian`) REFERENCES `penelitian`(`id_penelitian`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 22. Artikel Jurnal
CREATE TABLE `artikel_jurnal` (
  `id_artikel` INT AUTO_INCREMENT PRIMARY KEY,
  `judul_artikel` VARCHAR(255) NOT NULL,
  `nama_jurnal` VARCHAR(150) NOT NULL,
  `issn_atau_doi` VARCHAR(120) NOT NULL,
  `tahun_terbit` YEAR NOT NULL,
  `status_publikasi` ENUM('Draft', 'Submitted', 'Accepted', 'Published') NOT NULL DEFAULT 'Published'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 37. Relasi M:N menulis (Dosen <-> Artikel Jurnal)
CREATE TABLE `menulis` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_artikel` INT NOT NULL,
  `urutan_penulis` INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`nidn`, `id_artikel`),
  FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_artikel`) REFERENCES `artikel_jurnal`(`id_artikel`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 23. Pembimbingan
CREATE TABLE `pembimbingan` (
  `id_pembimbingan` INT AUTO_INCREMENT PRIMARY KEY,
  `jenis_bimbingan` ENUM('Skripsi', 'Tesis', 'PKM/Lomba', 'Akademik') NOT NULL,
  `judul_atau_lomba` VARCHAR(255) NOT NULL,
  `peran_pembimbing` ENUM('Pembimbing Utama', 'Pembimbing Pendamping', 'Pembimbing Lomba') NOT NULL,
  `tanggal_kegiatan` DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 38. Relasi M:N melakukan_pembimbingan (Dosen <-> Pembimbingan)
CREATE TABLE `melakukan_pembimbingan` (
  `nidn` VARCHAR(20) NOT NULL,
  `id_pembimbingan` INT NOT NULL,
  `peran` VARCHAR(80) NOT NULL DEFAULT 'Pembimbing Utama',
  PRIMARY KEY (`nidn`, `id_pembimbingan`),
  FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_pembimbingan`) REFERENCES `pembimbingan`(`id_pembimbingan`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 24. Jenis Dokumen Bukti
CREATE TABLE `jenis_dokumen_bukti` (
  `id_jenis_dokumen` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_jenis` VARCHAR(120) NOT NULL UNIQUE,
  `kategori` ENUM('Pengajaran', 'Penelitian', 'Publikasi', 'Pembimbingan', 'Penunjang') NOT NULL,
  `wajib_verif` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 25. Dokumen Bukti
CREATE TABLE `dokumen_bukti` (
  `id_dokumen` INT AUTO_INCREMENT PRIMARY KEY,
  `id_jenis_dokumen` INT NOT NULL,
  `nidn` VARCHAR(20) NOT NULL,
  `judul_dokumen` VARCHAR(255) NOT NULL,
  `nama_file` VARCHAR(255) NOT NULL,
  `path_file` VARCHAR(255) NOT NULL,
  `versi` INT NOT NULL DEFAULT 1,
  `tgl_unggah` DATE NOT NULL,
  FOREIGN KEY (`id_jenis_dokumen`) REFERENCES `jenis_dokumen_bukti`(`id_jenis_dokumen`) ON UPDATE CASCADE ON DELETE RESTRICT,
  FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 26. Verifikasi Bukti
CREATE TABLE `verifikasi_bukti` (
  `id_verifikasi` INT AUTO_INCREMENT PRIMARY KEY,
  `id_dokumen` INT NOT NULL,
  `id_pengguna` INT NOT NULL,
  `status_verif` ENUM('Menunggu', 'Disetujui', 'Revisi', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
  `catatan_verifikator` TEXT DEFAULT NULL,
  `tgl_verif` DATE DEFAULT NULL,
  FOREIGN KEY (`id_dokumen`) REFERENCES `dokumen_bukti`(`id_dokumen`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna`(`id_pengguna`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 27. Butir Pelaporan
CREATE TABLE `butir_pelaporan` (
  `id_butir` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_butir` VARCHAR(30) NOT NULL UNIQUE,
  `nama_butir` VARCHAR(255) NOT NULL,
  `sumber_laporan` ENUM('BKD', 'SISTER', 'SKP', 'PAK') NOT NULL DEFAULT 'BKD',
  `bobot_sks` DECIMAL(5,2) NOT NULL DEFAULT 1.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 28. Rekap Pelaporan
CREATE TABLE `rekap_pelaporan` (
  `id_rekap` INT AUTO_INCREMENT PRIMARY KEY,
  `nidn` VARCHAR(20) NOT NULL,
  `id_semester` INT NOT NULL,
  `periode_lapor` VARCHAR(50) NOT NULL,
  `total_sks_kegiatan` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `status_laporan` ENUM('Draft', 'Diajukan', 'Terverifikasi') NOT NULL DEFAULT 'Draft',
  `tgl_rekap` DATE NOT NULL,
  FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_semester`) REFERENCES `semester`(`id_semester`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 39. Relasi M:N dipetakan_ke (Dokumen Bukti <-> Butir Pelaporan)
CREATE TABLE `dipetakan_ke` (
  `id_dokumen` INT NOT NULL,
  `id_butir` INT NOT NULL,
  `id_rekap` INT DEFAULT NULL,
  `tgl_pemetaan` DATE NOT NULL DEFAULT (CURRENT_DATE),
  PRIMARY KEY (`id_dokumen`, `id_butir`),
  FOREIGN KEY (`id_dokumen`) REFERENCES `dokumen_bukti`(`id_dokumen`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_butir`) REFERENCES `butir_pelaporan`(`id_butir`) ON UPDATE CASCADE ON DELETE RESTRICT,
  FOREIGN KEY (`id_rekap`) REFERENCES `rekap_pelaporan`(`id_rekap`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 29. Aspek Jabatan
CREATE TABLE `aspek_jabatan` (
  `id_aspek` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_aspek` VARCHAR(30) NOT NULL UNIQUE,
  `nama_aspek` VARCHAR(150) NOT NULL,
  `target_golongan_jabatan` VARCHAR(100) NOT NULL,
  `syarat_minimal` VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 30. Evaluasi Kenaikan Jabatan
CREATE TABLE `evaluasi_kenaikan_jabatan` (
  `id_evaluasi` INT AUTO_INCREMENT PRIMARY KEY,
  `nidn` VARCHAR(20) NOT NULL,
  `id_kaprodi` INT NOT NULL,
  `target_golongan_jabatan` VARCHAR(100) NOT NULL,
  `status_kelayakan` ENUM('Layak', 'Belum Layak', 'Perlu Tindak Lanjut') NOT NULL DEFAULT 'Belum Layak',
  `pengingat_kaprodi` TEXT DEFAULT NULL,
  `status_usulan` ENUM('Belum Diajukan', 'Dalam Proses', 'Disetujui', 'Ditunda') NOT NULL DEFAULT 'Belum Diajukan',
  `tgl_cek` DATE NOT NULL,
  FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_kaprodi`) REFERENCES `kaprodi`(`id_kaprodi`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 31. Pemenuhan Aspek Dosen
CREATE TABLE `pemenuhan_aspek_dosen` (
  `id_pemenuhan` INT AUTO_INCREMENT PRIMARY KEY,
  `nidn` VARCHAR(20) NOT NULL,
  `id_aspek` INT NOT NULL,
  `id_evaluasi` INT NOT NULL,
  `status_terpenuhi` ENUM('Terpenuhi', 'Belum Terpenuhi', 'Sebagian') NOT NULL DEFAULT 'Belum Terpenuhi',
  `keterangan_kekurangan` TEXT DEFAULT NULL,
  `tgl_evaluasi` DATE NOT NULL,
  FOREIGN KEY (`nidn`) REFERENCES `dosen`(`nidn`) ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (`id_aspek`) REFERENCES `aspek_jabatan`(`id_aspek`) ON UPDATE CASCADE ON DELETE RESTRICT,
  FOREIGN KEY (`id_evaluasi`) REFERENCES `evaluasi_kenaikan_jabatan`(`id_evaluasi`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 40. Tabel Audit Trail Aktivitas Sistem
CREATE TABLE `aktivitas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_pengguna` INT DEFAULT NULL,
  `nama_user` VARCHAR(120) NOT NULL,
  `peran_aktif` VARCHAR(50) DEFAULT NULL,
  `aksi` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `tipe` ENUM('info', 'success', 'warning', 'danger') NOT NULL DEFAULT 'info',
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna`(`id_pengguna`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- VIEWS, TRIGGERS & STORED PROCEDURES (NILAI TAMBAH)
-- ============================================================

-- View 1: Rekap Beban Mengajar Dosen per Kelas & Semester
CREATE OR REPLACE VIEW `v_rekap_beban_mengajar` AS
SELECT 
    d.nidn,
    d.nama_dosen,
    d.jabatan_fungsional,
    mk.kode_mk,
    mk.nama_mk,
    (mk.sks_teori + mk.sks_praktikum) AS total_sks,
    k.id_kelas,
    k.nama_kelas,
    ta.tahun_ajaran,
    s.jenis_semester,
    mg.peran_pengampu,
    COUNT(pk.id_pertemuan) AS jumlah_pertemuan_terlaksana
FROM dosen d
JOIN mengampu mg ON d.nidn = mg.nidn
JOIN kelas k ON mg.id_kelas = k.id_kelas
JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
JOIN semester s ON k.id_semester = s.id_semester
JOIN tahun_akademik ta ON s.id_tahun = ta.id_tahun
LEFT JOIN pertemuan_kuliah pk ON k.id_kelas = pk.id_kelas
GROUP BY d.nidn, d.nama_dosen, d.jabatan_fungsional, mk.kode_mk, mk.nama_mk, k.id_kelas, k.nama_kelas, ta.tahun_ajaran, s.jenis_semester, mg.peran_pengampu;

-- View 2: Status Verifikasi Dokumen Bukti Dosen
CREATE OR REPLACE VIEW `v_status_verifikasi_dokumen` AS
SELECT
    db.id_dokumen,
    db.judul_dokumen,
    db.nama_file,
    db.tgl_unggah,
    db.versi,
    jdb.nama_jenis,
    jdb.kategori,
    d.nidn,
    d.nama_dosen,
    COALESCE(vb.status_verif, 'Menunggu') AS status_verif,
    vb.catatan_verifikator,
    vb.tgl_verif,
    p.nama_lengkap AS nama_verifikator
FROM dokumen_bukti db
JOIN jenis_dokumen_bukti jdb ON db.id_jenis_dokumen = jdb.id_jenis_dokumen
JOIN dosen d ON db.nidn = d.nidn
LEFT JOIN verifikasi_bukti vb ON db.id_dokumen = vb.id_dokumen
LEFT JOIN pengguna p ON vb.id_pengguna = p.id_pengguna;

-- View 3: Kesiapan Kenaikan Jabatan Akademik Dosen
CREATE OR REPLACE VIEW `v_kesiapan_jabatan_dosen` AS
SELECT
    ekj.id_evaluasi,
    d.nidn,
    d.nama_dosen,
    d.jabatan_fungsional AS jabatan_saat_ini,
    d.golongan AS golongan_saat_ini,
    ekj.target_golongan_jabatan,
    ekj.status_kelayakan,
    ekj.status_usulan,
    ekj.pengingat_kaprodi,
    ekj.tgl_cek,
    COUNT(pad.id_pemenuhan) AS total_aspek_dinilai,
    SUM(CASE WHEN pad.status_terpenuhi = 'Terpenuhi' THEN 1 ELSE 0 END) AS aspek_terpenuhi
FROM evaluasi_kenaikan_jabatan ekj
JOIN dosen d ON ekj.nidn = d.nidn
LEFT JOIN pemenuhan_aspek_dosen pad ON ekj.id_evaluasi = pad.id_evaluasi
GROUP BY ekj.id_evaluasi, d.nidn, d.nama_dosen, d.jabatan_fungsional, d.golongan, ekj.target_golongan_jabatan, ekj.status_kelayakan, ekj.status_usulan, ekj.pengingat_kaprodi, ekj.tgl_cek;

DELIMITER $$

-- Trigger 1: Otomatis update total_sks_kegiatan pada rekap_pelaporan saat pemetaan dokumen ditambah
CREATE TRIGGER `trg_after_insert_dipetakan_ke`
AFTER INSERT ON `dipetakan_ke`
FOR EACH ROW
BEGIN
    IF NEW.id_rekap IS NOT NULL THEN
        UPDATE `rekap_pelaporan` rp
        SET rp.total_sks_kegiatan = (
            SELECT COALESCE(SUM(bp.bobot_sks), 0)
            FROM `dipetakan_ke` dk
            JOIN `butir_pelaporan` bp ON dk.id_butir = bp.id_butir
            WHERE dk.id_rekap = NEW.id_rekap
        )
        WHERE rp.id_rekap = NEW.id_rekap;
    END IF;
END$$

-- Trigger 2: Otomatis hitung ulang total_sks_kegiatan saat pemetaan dokumen dihapus
CREATE TRIGGER `trg_after_delete_dipetakan_ke`
AFTER DELETE ON `dipetakan_ke`
FOR EACH ROW
BEGIN
    IF OLD.id_rekap IS NOT NULL THEN
        UPDATE `rekap_pelaporan` rp
        SET rp.total_sks_kegiatan = (
            SELECT COALESCE(SUM(bp.bobot_sks), 0)
            FROM `dipetakan_ke` dk
            JOIN `butir_pelaporan` bp ON dk.id_butir = bp.id_butir
            WHERE dk.id_rekap = OLD.id_rekap
        )
        WHERE rp.id_rekap = OLD.id_rekap;
    END IF;
END$$

-- Trigger 3: Set tgl_verif otomatis jika status bukan Menunggu
CREATE TRIGGER `trg_before_update_verifikasi`
BEFORE UPDATE ON `verifikasi_bukti`
FOR EACH ROW
BEGIN
    IF NEW.status_verif <> 'Menunggu' AND NEW.tgl_verif IS NULL THEN
        SET NEW.tgl_verif = CURRENT_DATE();
    END IF;
END$$

-- Stored Procedure 1: Hitung ulang total SKS pada Rekap Pelaporan
CREATE PROCEDURE `sp_hitung_rekap_pelaporan`(IN p_nidn VARCHAR(20), IN p_id_semester INT)
BEGIN
    DECLARE v_total DECIMAL(6,2) DEFAULT 0.00;
    SELECT COALESCE(SUM(bp.bobot_sks), 0) INTO v_total
    FROM `dipetakan_ke` dk
    JOIN `butir_pelaporan` bp ON dk.id_butir = bp.id_butir
    JOIN `dokumen_bukti` db ON dk.id_dokumen = db.id_dokumen
    WHERE db.nidn = p_nidn;

    UPDATE `rekap_pelaporan`
    SET `total_sks_kegiatan` = v_total,
        `tgl_rekap` = CURRENT_DATE()
    WHERE `nidn` = p_nidn AND `id_semester` = p_id_semester;
END$$

-- Stored Procedure 2: Evaluasi kelayakan kenaikan jabatan dosen berdasarkan pemenuhan aspek
CREATE PROCEDURE `sp_evaluasi_kelayakan_dosen`(IN p_id_evaluasi INT)
BEGIN
    DECLARE v_belum INT DEFAULT 0;
    DECLARE v_total INT DEFAULT 0;

    SELECT COUNT(*), SUM(CASE WHEN status_terpenuhi <> 'Terpenuhi' THEN 1 ELSE 0 END)
    INTO v_total, v_belum
    FROM `pemenuhan_aspek_dosen`
    WHERE `id_evaluasi` = p_id_evaluasi;

    IF v_total > 0 AND v_belum = 0 THEN
        UPDATE `evaluasi_kenaikan_jabatan`
        SET `status_kelayakan` = 'Layak', `tgl_cek` = CURRENT_DATE()
        WHERE `id_evaluasi` = p_id_evaluasi;
    ELSEIF v_total > 0 AND v_belum <= 2 THEN
        UPDATE `evaluasi_kenaikan_jabatan`
        SET `status_kelayakan` = 'Perlu Tindak Lanjut', `tgl_cek` = CURRENT_DATE()
        WHERE `id_evaluasi` = p_id_evaluasi;
    ELSE
        UPDATE `evaluasi_kenaikan_jabatan`
        SET `status_kelayakan` = 'Belum Layak', `tgl_cek` = CURRENT_DATE()
        WHERE `id_evaluasi` = p_id_evaluasi;
    END IF;
END$$

DELIMITER ;

-- ============================================================
-- SEED DATA LENGKAP (39 TABEL + AKTIVITAS)
-- ============================================================
INSERT INTO `pengguna` (`id_pengguna`, `username`, `email`, `password`, `nama_lengkap`, `status_aktif`) VALUES
(1, 'admin', 'admin.prodi@upi.edu', '$2b$12$tbeMJP1M1fDGvSkAgNIrK.DZ1foMpfnmVrj5NBb/IS83LbT6CAP4q', 'Rina Marlina, S.Kom.', 'aktif'),
(2, 'kaprodi', 'kaprodi.ilkom@upi.edu', '$2b$12$aC1m4V.AeHnW74cxePLWneXNBVZelKZMPMObezhWpV9g4A3KUxn0O', 'Dr. Budi Hartono, M.Kom.', 'aktif'),
(3, 'dosen1', 'andi.pratama@upi.edu', '$2b$12$VmFkGaD6Y37AQ9YqtCi97ugobXt45nogVTkCwDpfEdlXfnSgwtpAK', 'Dr. Andi Pratama, M.T.', 'aktif'),
(4, 'dosen2', 'siti.aminah@upi.edu', '$2b$12$VmFkGaD6Y37AQ9YqtCi97ugobXt45nogVTkCwDpfEdlXfnSgwtpAK', 'Siti Aminah, M.Kom.', 'aktif'),
(5, 'dosen3', 'hendra.wijaya@upi.edu', '$2b$12$VmFkGaD6Y37AQ9YqtCi97ugobXt45nogVTkCwDpfEdlXfnSgwtpAK', 'Prof. Dr. Hendra Wijaya, M.Sc.', 'aktif'),
(6, 'dosen4', 'dewi.kartika@upi.edu', '$2b$12$VmFkGaD6Y37AQ9YqtCi97ugobXt45nogVTkCwDpfEdlXfnSgwtpAK', 'Dewi Kartika, M.Cs.', 'aktif'),
(7, 'asdos1', 'neng.siti@upi.edu', '$2b$12$wpk1GlrXZGbWHL0nd/IbWOMyZXoRsaW9NyZNFBTlMNYx/GO7eDVeS', 'Neng Siti Nurparidah', 'aktif'),
(8, 'asdos2', 'fajar.ramadhan@upi.edu', '$2b$12$wpk1GlrXZGbWHL0nd/IbWOMyZXoRsaW9NyZNFBTlMNYx/GO7eDVeS', 'Fajar Ramadhan', 'aktif'),
(9, 'asdos3', 'nadia.putri@upi.edu', '$2b$12$wpk1GlrXZGbWHL0nd/IbWOMyZXoRsaW9NyZNFBTlMNYx/GO7eDVeS', 'Nadia Putri Lestari', 'aktif'),
(10, 'asdos4', 'rizky.maulana@upi.edu', '$2b$12$wpk1GlrXZGbWHL0nd/IbWOMyZXoRsaW9NyZNFBTlMNYx/GO7eDVeS', 'Rizky Maulana', 'aktif'),
(11, 'asdos5', 'alya.zahra@upi.edu', '$2b$12$wpk1GlrXZGbWHL0nd/IbWOMyZXoRsaW9NyZNFBTlMNYx/GO7eDVeS', 'Alya Zahra Khairunnisa', 'aktif'),
(12, 'admin2', 'staf.akademik@upi.edu', '$2b$12$tbeMJP1M1fDGvSkAgNIrK.DZ1foMpfnmVrj5NBb/IS83LbT6CAP4q', 'Dian Permata, S.Pd.', 'aktif');

INSERT INTO `peran` (`id_peran`, `nama_peran`, `deskripsi_akses`) VALUES
(1, 'Admin Prodi', 'Mengelola data master akademik, kurikulum, mata kuliah, ruangan, kelas, jadwal, penugasan dosen/asdos, dan pengguna.'),
(2, 'Dosen', 'Mengelola RPS, pertemuan kuliah, komponen & rekap nilai kelas, penelitian, artikel jurnal, pembimbingan, dokumen bukti, dan pemetaan pelaporan.'),
(3, 'Asisten Dosen', 'Melihat jadwal asistensi kelas yang didampingi dan mencatat jurnal kegiatan asistensi/praktikum.'),
(4, 'Kaprodi', 'Memverifikasi dokumen bukti dosen, memantau rekap pelaporan, mengevaluasi pemenuhan aspek & kelayakan kenaikan jabatan, dan memberi pengingat.'),
(5, 'Penjaminan Mutu', 'Akses baca untuk audit mutu internal dan rekapitulasi laporan akademik prodi.');

INSERT INTO `memiliki_peran` (`id_pengguna`, `id_peran`, `tgl_ditetapkan`) VALUES
(1, 1, '2025-08-01'),
(2, 4, '2025-08-01'),
(2, 2, '2025-08-01'),
(3, 2, '2025-08-01'),
(4, 2, '2025-08-01'),
(5, 2, '2025-08-01'),
(6, 2, '2025-08-01'),
(7, 3, '2026-01-15'),
(8, 3, '2026-01-15'),
(9, 3, '2026-01-15'),
(10, 3, '2026-01-15'),
(11, 3, '2026-01-15'),
(12, 1, '2025-08-01');

INSERT INTO `dosen` (`nidn`, `id_pengguna`, `nip`, `nama_dosen`, `gelar`, `jabatan_fungsional`, `golongan`, `tmt_jabatan`, `status_dosen`) VALUES
('0015047801', 2, '197804152005011002', 'Budi Hartono', 'Dr., M.Kom.', 'Lektor Kepala', 'IV/a', '2022-04-01', 'Aktif'),
('0021088302', 3, '198308212010121003', 'Andi Pratama', 'Dr., M.T.', 'Lektor', 'III/d', '2022-10-01', 'Aktif'),
('0012058903', 4, '198905122015042001', 'Siti Aminah', 'M.Kom.', 'Asisten Ahli', 'III/b', '2023-03-01', 'Aktif'),
('0005117004', 5, '197011051998021001', 'Hendra Wijaya', 'Prof. Dr., M.Sc.', 'Guru Besar', 'IV/d', '2020-01-01', 'Aktif'),
('0019099105', 6, '199109192019032004', 'Dewi Kartika', 'M.Cs.', 'Asisten Ahli', 'III/b', '2024-02-01', 'Aktif');

INSERT INTO `kaprodi` (`id_kaprodi`, `nidn`, `periode_jabatan`, `tgl_mulai`, `tgl_selesai`, `status_aktif`) VALUES
(1, '0015047801', '2025-2029', '2025-01-01', '2029-01-01', 'aktif'),
(2, '0005117004', '2021-2025', '2021-01-01', '2024-12-31', 'nonaktif'),
(3, '0021088302', '2017-2021', '2017-01-01', '2020-12-31', 'nonaktif'),
(4, '0005117004', '2013-2017', '2013-01-01', '2016-12-31', 'nonaktif'),
(5, '0015047801', '2024 (Plt)', '2024-06-01', '2024-12-31', 'nonaktif');

INSERT INTO `asisten_dosen` (`id_asdos`, `id_pengguna`, `nim`, `nama_asdos`, `angkatan`, `status_asdos`) VALUES
(1, 7, '2502125', 'Neng Siti Nurparidah', 2025, 'aktif'),
(2, 8, '2401102', 'Fajar Ramadhan', 2024, 'aktif'),
(3, 9, '2403415', 'Nadia Putri Lestari', 2024, 'aktif'),
(4, 10, '2305210', 'Rizky Maulana', 2023, 'aktif'),
(5, 11, '2501889', 'Alya Zahra Khairunnisa', 2025, 'aktif');

INSERT INTO `tahun_akademik` (`id_tahun`, `tahun_ajaran`, `status_aktif`) VALUES
(1, '2022/2023', 'nonaktif'),
(2, '2023/2024', 'nonaktif'),
(3, '2024/2025', 'nonaktif'),
(4, '2025/2026', 'nonaktif'),
(5, '2026/2027', 'aktif');

INSERT INTO `semester` (`id_semester`, `id_tahun`, `jenis_semester`, `tgl_mulai`, `tgl_selesai`) VALUES
(1, 3, 'Ganjil', '2024-09-02', '2025-01-17'),
(2, 3, 'Genap', '2025-02-03', '2025-06-20'),
(3, 4, 'Ganjil', '2025-09-01', '2026-01-16'),
(4, 4, 'Genap', '2026-02-02', '2026-06-19'),
(5, 5, 'Ganjil', '2026-09-01', '2027-01-15'),
(6, 5, 'Genap', '2027-02-01', '2027-06-18');

INSERT INTO `kurikulum` (`id_kurikulum`, `nama_kurikulum`, `tahun_berlaku`, `status`) VALUES
(1, 'Kurikulum KKNI 2016', 2016, 'nonaktif'),
(2, 'Kurikulum Merdeka Belajar (MBKM) 2020', 2020, 'nonaktif'),
(3, 'Kurikulum OBE Ilmu Komputer 2023', 2023, 'aktif'),
(4, 'Kurikulum OBE Pendidikan Ilkom 2024', 2024, 'aktif'),
(5, 'Kurikulum Pascasarjana 2025', 2025, 'aktif');

INSERT INTO `mata_kuliah` (`kode_mk`, `id_kurikulum`, `nama_mk`, `sks_teori`, `sks_praktikum`, `sifat_mk`) VALUES
('IK301', 3, 'Sistem Basis Data', 2, 1, 'Wajib'),
('IK302', 3, 'Algoritma dan Pemrograman', 2, 1, 'Wajib'),
('IK303', 3, 'Rekayasa Perangkat Lunak', 3, 0, 'Wajib'),
('IK304', 3, 'Jaringan Komputer', 2, 1, 'Wajib'),
('IK401', 3, 'Kecerdasan Buatan', 2, 1, 'Pilihan'),
('IK402', 4, 'Pemrograman Web Lanjut', 2, 1, 'Wajib');

INSERT INTO `capaian_pembelajaran` (`id_cpmk`, `kode_cpmk`, `deskripsi_cpmk`, `kategori_cpl`) VALUES
(1, 'CPMK-01', 'Mampu merancang model konseptual ERD dan skema relasional ternormalisasi minimal 3NF.', 'Pengetahuan'),
(2, 'CPMK-02', 'Mampu mengimplementasikan DDL, DML, Join, Agregasi, View, Trigger, dan Stored Procedure pada DBMS.', 'Keterampilan Khusus'),
(3, 'CPMK-03', 'Mampu menganalisis kompleksitas algoritma dan struktur data secara efisien.', 'Pengetahuan'),
(4, 'CPMK-04', 'Mampu merancang arsitektur perangkat lunak berbasis kebutuhan pengguna.', 'Keterampilan Umum'),
(5, 'CPMK-05', 'Mampu membangun aplikasi web dinamis terintegrasi basis data relasional.', 'Keterampilan Khusus'),
(6, 'CPMK-06', 'Mampu bekerja dalam tim dan mendokumentasikan proyek teknologi informasi secara profesional.', 'Sikap');

INSERT INTO `memiliki_capaian` (`kode_mk`, `id_cpmk`) VALUES
('IK301', 1), ('IK301', 2), ('IK301', 6),
('IK302', 3), ('IK303', 4), ('IK303', 6),
('IK401', 3), ('IK402', 5);

INSERT INTO `ruangan` (`kode_ruang`, `nama_ruang`, `gedung`, `kapasitas`, `jenis_ruang`) VALUES
('FPMIPA-A101', 'Ruang Kuliah A101', 'Gedung JICA FPMIPA', 45, 'Teori'),
('FPMIPA-A102', 'Ruang Kuliah A102', 'Gedung JICA FPMIPA', 45, 'Teori'),
('LAB-IK1', 'Laboratorium Basis Data & SI', 'Gedung Ilmu Komputer', 40, 'Lab/Praktikum'),
('LAB-IK2', 'Laboratorium Rekayasa Perangkat Lunak', 'Gedung Ilmu Komputer', 40, 'Lab/Praktikum'),
('SEM-201', 'Ruang Seminar Utama', 'Gedung JICA FPMIPA', 80, 'Seminar'),
('FPMIPA-B204', 'Ruang Kuliah B204', 'Gedung FPMIPA B', 50, 'Teori');

INSERT INTO `kelas` (`id_kelas`, `kode_mk`, `id_semester`, `nama_kelas`, `kuota`, `metode_kuliah`) VALUES
(1, 'IK301', 5, '3-A', 40, 'Luring'),
(2, 'IK301', 5, '3-B', 40, 'Luring'),
(3, 'IK302', 5, '1-A', 42, 'Hybrid'),
(4, 'IK303', 5, '5-A', 38, 'Luring'),
(5, 'IK401', 5, '5-B', 35, 'Daring'),
(6, 'IK402', 5, '3-A', 40, 'Luring');

INSERT INTO `mengampu` (`nidn`, `id_kelas`, `peran_pengampu`) VALUES
('0021088302', 1, 'Koordinator'),
('0012058903', 1, 'Anggota'),
('0021088302', 2, 'Koordinator'),
('0015047801', 3, 'Koordinator'),
('0005117004', 4, 'Koordinator'),
('0005117004', 5, 'Koordinator'),
('0019099105', 6, 'Koordinator');

INSERT INTO `mendampingi` (`id_asdos`, `id_kelas`, `tugas`) VALUES
(1, 1, 'Asisten Praktikum Basis Data 3-A'),
(2, 2, 'Asisten Praktikum Basis Data 3-B'),
(3, 3, 'Asisten Praktikum Algoritma 1-A'),
(4, 4, 'Asisten Tutorial RPL 5-A'),
(5, 6, 'Asisten Praktikum Pemrograman Web 3-A'),
(1, 6, 'Asisten Pendamping Web 3-A');

INSERT INTO `jadwal_kelas` (`id_jadwal`, `id_kelas`, `kode_ruang`, `hari`, `jam_mulai`, `jam_selesai`, `jenis_sesi`) VALUES
(1, 1, 'FPMIPA-A101', 'Senin', '07:30:00', '09:10:00', 'Teori'),
(2, 2, 'FPMIPA-A102', 'Selasa', '09:30:00', '11:10:00', 'Teori'),
(3, 3, 'LAB-IK1', 'Rabu', '13:00:00', '15:30:00', 'Praktikum'),
(4, 4, 'FPMIPA-B204', 'Kamis', '08:00:00', '10:30:00', 'Teori'),
(5, 5, 'SEM-201', 'Jumat', '09:00:00', '11:30:00', 'Teori'),
(6, 6, 'LAB-IK2', 'Senin', '13:00:00', '15:30:00', 'Praktikum');

INSERT INTO `jadwal_asistensi` (`id_jadwal_asistensi`, `id_kelas`, `id_asdos`, `hari`, `jam_mulai`, `jam_selesai`, `jenis_kegiatan`) VALUES
(1, 1, 1, 'Rabu', '07:30:00', '09:10:00', 'Praktikum'),
(2, 2, 2, 'Kamis', '09:30:00', '11:10:00', 'Praktikum'),
(3, 3, 3, 'Jumat', '13:00:00', '14:40:00', 'Asistensi'),
(4, 4, 4, 'Selasa', '15:00:00', '16:40:00', 'Tutorial'),
(5, 6, 5, 'Rabu', '13:00:00', '14:40:00', 'Praktikum'),
(6, 1, 1, 'Jumat', '15:00:00', '16:40:00', 'Tutorial');

INSERT INTO `rps` (`id_rps`, `id_kelas`, `nidn`, `nomor_dokumen`, `tgl_sah`, `deskripsi_singkat`) VALUES
(1, 1, '0021088302', 'RPS/IK301/2026/001', '2026-08-25', 'RPS Mata Kuliah Sistem Basis Data Kelas 3-A mencakup pemodelan ERD, Normalisasi, SQL, View, Trigger, dan Stored Procedure.'),
(2, 2, '0021088302', 'RPS/IK301/2026/002', '2026-08-25', 'RPS Mata Kuliah Sistem Basis Data Kelas 3-B berbasis studi kasus proyek web.'),
(3, 3, '0015047801', 'RPS/IK302/2026/003', '2026-08-26', 'RPS Algoritma dan Pemrograman dasar menggunakan bahasa C/Python.'),
(4, 4, '0005117004', 'RPS/IK303/2026/004', '2026-08-26', 'RPS Rekayasa Perangkat Lunak dengan metodologi Agile dan UML.'),
(5, 5, '0005117004', 'RPS/IK401/2026/005', '2026-08-27', 'RPS Kecerdasan Buatan meliputi pencarian heuristik, logika, dan machine learning.'),
(6, 6, '0019099105', 'RPS/IK402/2026/006', '2026-08-28', 'RPS Pemrograman Web Lanjut menggunakan PHP Native, PDO MySQL, dan arsitektur modular.');

INSERT INTO `rps_mingguan` (`id_rps_mingguan`, `id_rps`, `minggu_ke`, `materi_ajar`, `metode_pembelajaran`) VALUES
(1, 1, 1, 'Pengantar Sistem Basis Data & Arsitektur DBMS', 'Ceramah & Diskusi'),
(2, 1, 2, 'Model Data Relasional & Kunci Relasi', 'Studi Kasus'),
(3, 1, 3, 'Entity Relationship Diagram (ERD) & Kardinalitas', 'Workshop Pemodelan'),
(4, 1, 4, 'Normalisasi Basis Data (1NF, 2NF, 3NF, BCNF)', 'Latihan Terbimbing'),
(5, 1, 5, 'Data Definition Language (DDL) & Constraint SQL', 'Praktikum Lab'),
(6, 1, 6, 'Data Manipulation Language (DML) & Query Dasar', 'Praktikum Lab'),
(7, 1, 7, 'Relasi JOIN, Subquery, dan Fungsi Agregat', 'Praktikum Lab'),
(8, 1, 8, 'Ujian Tengah Semester (UTS)', 'Evaluasi Tertulis'),
(9, 1, 9, 'Database Views, Indexes, dan Optimasi Query', 'Demonstrasi & Praktikum'),
(10, 1, 10, 'Stored Procedure, Function, dan Trigger', 'Praktikum Lab'),
(11, 1, 11, 'Manajemen Transaksi, Concurrency, dan Keamanan User', 'Studi Kasus'),
(12, 1, 12, 'Integrasi Basis Data dengan Aplikasi Web (PDO)', 'Project-Based Learning'),
(13, 1, 13, 'Presentasi Progres Proyek Besar Basis Data', 'Presentasi Kelompok'),
(14, 1, 14, 'Review Materi & Evaluasi Akhir Proyek', 'Presentasi & Demo'),
(15, 2, 1, 'Pengantar Sistem Basis Data & Arsitektur DBMS (Kelas 3-B)', 'Ceramah & Diskusi'),
(16, 2, 2, 'Model Data Relasional & Kunci Relasi (Kelas 3-B)', 'Studi Kasus'),
(17, 2, 3, 'Entity Relationship Diagram (ERD) & Kardinalitas (Kelas 3-B)', 'Workshop Pemodelan'),
(18, 2, 4, 'Normalisasi Basis Data (1NF, 2NF, 3NF, BCNF) (Kelas 3-B)', 'Latihan Terbimbing'),
(19, 2, 5, 'Data Definition Language (DDL) & Constraint SQL (Kelas 3-B)', 'Praktikum Lab'),
(20, 2, 6, 'Data Manipulation Language (DML) & Query Dasar (Kelas 3-B)', 'Praktikum Lab');

INSERT INTO `pertemuan_kuliah` (`id_pertemuan`, `id_kelas`, `pertemuan_ke`, `tanggal`, `topik_bahasan`, `berita_acara`) VALUES
(1, 1, 1, '2026-09-03', 'Pengantar Sistem Basis Data & Arsitektur DBMS', 'Perkuliahan berjalan lancar, dihadiri 38 mahasiswa. Diskusi aktif mengenai Pengantar Sistem Basis Data & Arsitektur DBMS.'),
(2, 1, 2, '2026-09-05', 'Model Data Relasional & Kunci Relasi', 'Perkuliahan berjalan lancar, dihadiri 38 mahasiswa. Diskusi aktif mengenai Model Data Relasional & Kunci Relasi.'),
(3, 1, 3, '2026-09-07', 'Entity Relationship Diagram (ERD) & Kardinalitas', 'Perkuliahan berjalan lancar, dihadiri 38 mahasiswa. Diskusi aktif mengenai Entity Relationship Diagram (ERD) & Kardinalitas.'),
(4, 1, 4, '2026-09-09', 'Normalisasi Basis Data (1NF, 2NF, 3NF, BCNF)', 'Perkuliahan berjalan lancar, dihadiri 38 mahasiswa. Diskusi aktif mengenai Normalisasi Basis Data (1NF, 2NF, 3NF, BCNF).'),
(5, 1, 5, '2026-10-04', 'Data Definition Language (DDL) & Constraint SQL', 'Perkuliahan berjalan lancar, dihadiri 38 mahasiswa. Diskusi aktif mengenai Data Definition Language (DDL) & Constraint SQL.'),
(6, 1, 6, '2026-10-08', 'Data Manipulation Language (DML) & Query Dasar', 'Perkuliahan berjalan lancar, dihadiri 38 mahasiswa. Diskusi aktif mengenai Data Manipulation Language (DML) & Query Dasar.'),
(7, 1, 7, '2026-10-12', 'Relasi JOIN, Subquery, dan Fungsi Agregat', 'Perkuliahan berjalan lancar, dihadiri 38 mahasiswa. Diskusi aktif mengenai Relasi JOIN, Subquery, dan Fungsi Agregat.'),
(8, 1, 8, '2026-10-16', 'Ujian Tengah Semester (UTS)', 'Perkuliahan berjalan lancar, dihadiri 38 mahasiswa. Diskusi aktif mengenai Ujian Tengah Semester (UTS).'),
(9, 1, 9, '2026-11-05', 'Database Views, Indexes, dan Optimasi Query', 'Perkuliahan berjalan lancar, dihadiri 38 mahasiswa. Diskusi aktif mengenai Database Views, Indexes, dan Optimasi Query.'),
(10, 1, 10, '2026-11-10', 'Stored Procedure, Function, dan Trigger', 'Perkuliahan berjalan lancar, dihadiri 38 mahasiswa. Diskusi aktif mengenai Stored Procedure, Function, dan Trigger.'),
(11, 1, 11, '2026-11-15', 'Manajemen Transaksi, Concurrency, dan Keamanan User', 'Perkuliahan berjalan lancar, dihadiri 38 mahasiswa. Diskusi aktif mengenai Manajemen Transaksi, Concurrency, dan Keamanan User.'),
(12, 1, 12, '2026-11-20', 'Integrasi Basis Data dengan Aplikasi Web (PDO)', 'Perkuliahan berjalan lancar, dihadiri 38 mahasiswa. Diskusi aktif mengenai Integrasi Basis Data dengan Aplikasi Web (PDO).'),
(13, 2, 1, '2026-09-05', 'Pengantar Sistem Basis Data & Arsitektur DBMS', 'Perkuliahan Kelas 3-B terlaksana sesuai RPS minggu ke-1.'),
(14, 2, 2, '2026-09-10', 'Model Data Relasional & Kunci Relasi', 'Perkuliahan Kelas 3-B terlaksana sesuai RPS minggu ke-2.'),
(15, 2, 3, '2026-09-15', 'Entity Relationship Diagram (ERD) & Kardinalitas', 'Perkuliahan Kelas 3-B terlaksana sesuai RPS minggu ke-3.'),
(16, 2, 4, '2026-09-20', 'Normalisasi Basis Data (1NF, 2NF, 3NF, BCNF)', 'Perkuliahan Kelas 3-B terlaksana sesuai RPS minggu ke-4.'),
(17, 6, 1, '2026-09-06', 'Konsep Web Modular & Koneksi PDO Pertemuan 1', 'Mahasiswa mempraktikkan koneksi database MySQL non-root menggunakan PDO.'),
(18, 6, 2, '2026-09-11', 'Konsep Web Modular & Koneksi PDO Pertemuan 2', 'Mahasiswa mempraktikkan koneksi database MySQL non-root menggunakan PDO.'),
(19, 6, 3, '2026-09-16', 'Konsep Web Modular & Koneksi PDO Pertemuan 3', 'Mahasiswa mempraktikkan koneksi database MySQL non-root menggunakan PDO.'),
(20, 6, 4, '2026-09-21', 'Konsep Web Modular & Koneksi PDO Pertemuan 4', 'Mahasiswa mempraktikkan koneksi database MySQL non-root menggunakan PDO.');

INSERT INTO `jurnal_asistensi` (`id_jurnal`, `id_jadwal_asistensi`, `tanggal`, `materi_asistensi`, `jumlah_hadir`, `catatan`) VALUES
(1, 1, '2026-09-03', 'Praktikum Modul 2: Implementasi Query & Latihan Terbimbing', 35, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(2, 2, '2026-09-06', 'Praktikum Modul 3: Implementasi Query & Latihan Terbimbing', 36, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(3, 3, '2026-09-09', 'Praktikum Modul 4: Implementasi Query & Latihan Terbimbing', 37, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(4, 4, '2026-09-12', 'Praktikum Modul 5: Implementasi Query & Latihan Terbimbing', 38, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(5, 5, '2026-09-15', 'Praktikum Modul 6: Implementasi Query & Latihan Terbimbing', 39, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(6, 1, '2026-09-18', 'Praktikum Modul 7: Implementasi Query & Latihan Terbimbing', 34, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(7, 2, '2026-09-21', 'Praktikum Modul 8: Implementasi Query & Latihan Terbimbing', 35, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(8, 3, '2026-09-24', 'Praktikum Modul 9: Implementasi Query & Latihan Terbimbing', 36, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(9, 4, '2026-10-03', 'Praktikum Modul 10: Implementasi Query & Latihan Terbimbing', 37, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(10, 5, '2026-10-06', 'Praktikum Modul 1: Implementasi Query & Latihan Terbimbing', 38, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(11, 1, '2026-10-09', 'Praktikum Modul 2: Implementasi Query & Latihan Terbimbing', 39, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(12, 2, '2026-10-12', 'Praktikum Modul 3: Implementasi Query & Latihan Terbimbing', 34, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(13, 3, '2026-10-15', 'Praktikum Modul 4: Implementasi Query & Latihan Terbimbing', 35, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(14, 4, '2026-10-18', 'Praktikum Modul 5: Implementasi Query & Latihan Terbimbing', 36, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(15, 5, '2026-10-21', 'Praktikum Modul 6: Implementasi Query & Latihan Terbimbing', 37, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(16, 1, '2026-10-24', 'Praktikum Modul 7: Implementasi Query & Latihan Terbimbing', 38, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(17, 2, '2026-11-03', 'Praktikum Modul 8: Implementasi Query & Latihan Terbimbing', 39, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(18, 3, '2026-11-06', 'Praktikum Modul 9: Implementasi Query & Latihan Terbimbing', 34, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(19, 4, '2026-11-09', 'Praktikum Modul 10: Implementasi Query & Latihan Terbimbing', 35, 'Mahasiswa menyelesaikan modul latihan tepat waktu.'),
(20, 5, '2026-11-12', 'Praktikum Modul 1: Implementasi Query & Latihan Terbimbing', 36, 'Mahasiswa menyelesaikan modul latihan tepat waktu.');

INSERT INTO `komponen_nilai` (`id_komponen`, `id_kelas`, `nama_komponen`, `bobot_persen`) VALUES
(1, 1, 'Kehadiran & Partisipasi', 10.00),
(2, 1, 'Tugas & Praktikum', 25.00),
(3, 1, 'UTS', 30.00),
(4, 1, 'UAS / Proyek Besar', 35.00),
(5, 2, 'Kehadiran & Partisipasi', 10.00),
(6, 2, 'Tugas & Praktikum', 25.00),
(7, 2, 'UTS', 30.00),
(8, 2, 'UAS / Proyek Besar', 35.00),
(9, 3, 'Kehadiran & Partisipasi', 10.00),
(10, 3, 'Tugas & Praktikum', 25.00),
(11, 3, 'UTS', 30.00),
(12, 3, 'UAS / Proyek Besar', 35.00),
(13, 4, 'Kehadiran & Partisipasi', 10.00),
(14, 4, 'Tugas & Praktikum', 25.00),
(15, 4, 'UTS', 30.00),
(16, 4, 'UAS / Proyek Besar', 35.00),
(17, 5, 'Kehadiran & Partisipasi', 10.00),
(18, 5, 'Tugas & Praktikum', 25.00),
(19, 5, 'UTS', 30.00),
(20, 5, 'UAS / Proyek Besar', 35.00);

INSERT INTO `rekap_nilai_kelas` (`id_rekap_nilai`, `id_kelas`, `rata_rata_nilai`, `jumlah_lulus`, `tgl_rilis`) VALUES
(1, 1, 84.50, 39, '2026-12-10'),
(2, 2, 82.10, 37, '2026-12-10'),
(3, 3, 79.80, 40, '2026-12-11'),
(4, 4, 85.40, 37, '2026-12-11'),
(5, 5, 81.25, 33, '2026-12-12'),
(6, 6, 86.00, 39, '2026-12-12');

INSERT INTO `penelitian` (`id_penelitian`, `judul_penelitian`, `skema`, `sumber_dana`, `tahun_pelaksanaan`) VALUES
(1, 'Optimasi Query Basis Data Terdistribusi untuk Sistem Informasi Akademik', 'Penelitian Dasar Unggulan', 'DRTPM Kemendikbudristek', 2026),
(2, 'Pengembangan Model Machine Learning untuk Deteksi Dini Mahasiswa Berisiko', 'Penelitian Terapan', 'LPPM UPI', 2026),
(3, 'Arsitektur Microservices pada Layanan Administrasi Perguruan Tinggi', 'Penelitian Mandiri', 'Mandiri', 2025),
(4, 'Analisis Kinerja Indeks B-Tree vs Hash pada PostgreSQL dan MySQL', 'Penelitian Pembinaan', 'FPMIPA UPI', 2025),
(5, 'Gamifikasi Pembelajaran Normalisasi Basis Data untuk Mahasiswa Informatika', 'Penelitian Pengembangan', 'LPPM UPI', 2026);

INSERT INTO `terlibat_penelitian` (`nidn`, `id_penelitian`, `peran_peneliti`) VALUES
('0021088302', 1, 'Ketua'),
('0012058903', 1, 'Anggota'),
('0015047801', 2, 'Ketua'),
('0005117004', 2, 'Anggota'),
('0019099105', 3, 'Ketua'),
('0021088302', 4, 'Ketua'),
('0012058903', 5, 'Ketua');

INSERT INTO `artikel_jurnal` (`id_artikel`, `judul_artikel`, `nama_jurnal`, `issn_atau_doi`, `tahun_terbit`, `status_publikasi`) VALUES
(1, 'Query Optimization Strategies in Academic Information Systems', 'Jurnal Ilmu Komputer dan Informasi (JIKI)', '10.21609/jiki.v19i1.1234', 2026, 'Published'),
(2, 'Early Warning System for Student Retention Using Random Forest', 'IEEE Access', '10.1109/ACCESS.2026.99812', 2026, 'Accepted'),
(3, 'Evaluasi Kebergunaan Sistem Pengelolaan Jabatan Akademik Dosen', 'Jurnal Sistem Informasi (JSI)', '10.21609/jsi.v22i2.5678', 2025, 'Published'),
(4, 'Perbandingan Performansi Storage Engine InnoDB pada Skala Data Besar', 'Jurnal RESTI', '10.29207/resti.v10i3.4412', 2025, 'Published'),
(5, 'Gamification Impact on Database Normalization Mastery', 'International Journal of Emerging Technologies in Learning', '10.3991/ijet.v21i4.8891', 2026, 'Submitted');

INSERT INTO `menulis` (`nidn`, `id_artikel`, `urutan_penulis`) VALUES
('0021088302', 1, 1),
('0012058903', 1, 2),
('0015047801', 2, 1),
('0005117004', 2, 2),
('0019099105', 3, 1),
('0021088302', 4, 1),
('0012058903', 5, 1);

INSERT INTO `pembimbingan` (`id_pembimbingan`, `jenis_bimbingan`, `judul_atau_lomba`, `peran_pembimbing`, `tanggal_kegiatan`) VALUES
(1, 'Skripsi', 'Rancang Bangun Sistem Informasi Pengelolaan Jabatan Akademik Dosen (SIPADJA)', 'Pembimbing Utama', '2026-10-15'),
(2, 'PKM/Lomba', 'GEMASTIK XIX Divisi Pengembangan Perangkat Lunak', 'Pembimbing Lomba', '2026-09-20'),
(3, 'Skripsi', 'Implementasi Deteksi Anomali Transaksi Menggunakan Isolation Forest', 'Pembimbing Pendamping', '2026-11-05'),
(4, 'Tesis', 'Model Prediksi Kelayakan Kenaikan Pangkat Dosen Berbasis Rule Engine', 'Pembimbing Utama', '2026-10-28'),
(5, 'Akademik', 'Perwalian Akademik Mahasiswa Angkatan 2025 Kelas 3-A', 'Pembimbing Utama', '2026-09-02');

INSERT INTO `melakukan_pembimbingan` (`nidn`, `id_pembimbingan`, `peran`) VALUES
('0021088302', 1, 'Pembimbing Utama'),
('0012058903', 2, 'Pembimbing Lomba'),
('0019099105', 3, 'Pembimbing Pendamping'),
('0015047801', 4, 'Pembimbing Utama'),
('0005117004', 4, 'Pembimbing Pendamping'),
('0021088302', 5, 'Dosen Wali');

INSERT INTO `jenis_dokumen_bukti` (`id_jenis_dokumen`, `nama_jenis`, `kategori`, `wajib_verif`) VALUES
(1, 'SK Mengajar & Jadwal Kuliah', 'Pengajaran', 1),
(2, 'Dokumen RPS & Berita Acara Perkuliahan', 'Pengajaran', 1),
(3, 'Laporan Akhir Penelitian', 'Penelitian', 1),
(4, 'Bukti Publikasi Artikel Jurnal (PDF/LoA)', 'Publikasi', 1),
(5, 'SK Pembimbingan Skripsi / Lomba', 'Pembimbingan', 1),
(6, 'Sertifikat Seminar / Narasumber', 'Penunjang', 0);

INSERT INTO `dokumen_bukti` (`id_dokumen`, `id_jenis_dokumen`, `nidn`, `judul_dokumen`, `nama_file`, `path_file`, `versi`, `tgl_unggah`) VALUES
(1, 1, '0021088302', 'SK Mengajar Semester Ganjil 2026/2027 (#1)', 'bukti_01_0021088302.pdf', 'assets/uploads/dokumen/bukti_01_0021088302.pdf', 1, '2026-09-02'),
(2, 2, '0012058903', 'RPS & Berita Acara Sistem Basis Data (#2)', 'bukti_02_0012058903.pdf', 'assets/uploads/dokumen/bukti_02_0012058903.pdf', 1, '2026-09-06'),
(3, 3, '0015047801', 'Laporan Penelitian Optimasi Query 2026 (#3)', 'bukti_03_0015047801.pdf', 'assets/uploads/dokumen/bukti_03_0015047801.pdf', 1, '2026-09-10'),
(4, 4, '0005117004', 'Artikel Jurnal Terbit JIKI Vol 19 (#4)', 'bukti_04_0005117004.pdf', 'assets/uploads/dokumen/bukti_04_0005117004.pdf', 1, '2026-09-14'),
(5, 5, '0019099105', 'SK Pembimbing Skripsi Mahasiswa 2026 (#5)', 'bukti_05_0019099105.pdf', 'assets/uploads/dokumen/bukti_05_0019099105.pdf', 1, '2026-09-18'),
(6, 6, '0021088302', 'Sertifikat Narasumber Kuliah Umum (#6)', 'bukti_06_0021088302.pdf', 'assets/uploads/dokumen/bukti_06_0021088302.pdf', 1, '2026-09-22'),
(7, 2, '0012058903', 'Rekap Nilai Akhir Kelas IK301 (#7)', 'bukti_07_0012058903.pdf', 'assets/uploads/dokumen/bukti_07_0012058903.pdf', 1, '2026-09-26'),
(8, 4, '0015047801', 'Letter of Acceptance IEEE Access 2026 (#8)', 'bukti_08_0015047801.pdf', 'assets/uploads/dokumen/bukti_08_0015047801.pdf', 1, '2026-10-02'),
(9, 3, '0005117004', 'Kontrak Penelitian LPPM UPI 2026 (#9)', 'bukti_09_0005117004.pdf', 'assets/uploads/dokumen/bukti_09_0005117004.pdf', 1, '2026-10-06'),
(10, 5, '0019099105', 'Surat Tugas Pembimbing GEMASTIK (#10)', 'bukti_10_0019099105.pdf', 'assets/uploads/dokumen/bukti_10_0019099105.pdf', 1, '2026-10-10'),
(11, 1, '0021088302', 'SK Mengajar Semester Ganjil 2026/2027 (#11)', 'bukti_11_0021088302.pdf', 'assets/uploads/dokumen/bukti_11_0021088302.pdf', 1, '2026-10-14'),
(12, 2, '0012058903', 'RPS & Berita Acara Sistem Basis Data (#12)', 'bukti_12_0012058903.pdf', 'assets/uploads/dokumen/bukti_12_0012058903.pdf', 1, '2026-10-18'),
(13, 3, '0015047801', 'Laporan Penelitian Optimasi Query 2026 (#13)', 'bukti_13_0015047801.pdf', 'assets/uploads/dokumen/bukti_13_0015047801.pdf', 1, '2026-10-22'),
(14, 4, '0005117004', 'Artikel Jurnal Terbit JIKI Vol 19 (#14)', 'bukti_14_0005117004.pdf', 'assets/uploads/dokumen/bukti_14_0005117004.pdf', 1, '2026-10-26'),
(15, 5, '0019099105', 'SK Pembimbing Skripsi Mahasiswa 2026 (#15)', 'bukti_15_0019099105.pdf', 'assets/uploads/dokumen/bukti_15_0019099105.pdf', 1, '2026-11-02'),
(16, 6, '0021088302', 'Sertifikat Narasumber Kuliah Umum (#16)', 'bukti_16_0021088302.pdf', 'assets/uploads/dokumen/bukti_16_0021088302.pdf', 1, '2026-11-06'),
(17, 2, '0012058903', 'Rekap Nilai Akhir Kelas IK301 (#17)', 'bukti_17_0012058903.pdf', 'assets/uploads/dokumen/bukti_17_0012058903.pdf', 1, '2026-11-10'),
(18, 4, '0015047801', 'Letter of Acceptance IEEE Access 2026 (#18)', 'bukti_18_0015047801.pdf', 'assets/uploads/dokumen/bukti_18_0015047801.pdf', 1, '2026-11-14'),
(19, 3, '0005117004', 'Kontrak Penelitian LPPM UPI 2026 (#19)', 'bukti_19_0005117004.pdf', 'assets/uploads/dokumen/bukti_19_0005117004.pdf', 1, '2026-11-18'),
(20, 5, '0019099105', 'Surat Tugas Pembimbing GEMASTIK (#20)', 'bukti_20_0019099105.pdf', 'assets/uploads/dokumen/bukti_20_0019099105.pdf', 1, '2026-11-22');

INSERT INTO `verifikasi_bukti` (`id_verifikasi`, `id_dokumen`, `id_pengguna`, `status_verif`, `catatan_verifikator`, `tgl_verif`) VALUES
(1, 1, 2, 'Disetujui', 'Dokumen lengkap, sah, dan sesuai dengan butir pelaporan.', '2026-11-06'),
(2, 2, 2, 'Disetujui', 'Dokumen lengkap, sah, dan sesuai dengan butir pelaporan.', '2026-11-07'),
(3, 3, 2, 'Disetujui', 'Dokumen lengkap, sah, dan sesuai dengan butir pelaporan.', '2026-11-08'),
(4, 4, 2, 'Menunggu', 'Dalam antrean pemeriksaan Kaprodi.', NULL),
(5, 5, 2, 'Revisi', 'Mohon lengkapi tanda tangan pengesahan pada halaman terakhir.', '2026-11-10'),
(6, 6, 2, 'Disetujui', 'Dokumen lengkap, sah, dan sesuai dengan butir pelaporan.', '2026-11-11'),
(7, 7, 2, 'Disetujui', 'Dokumen lengkap, sah, dan sesuai dengan butir pelaporan.', '2026-11-12'),
(8, 8, 2, 'Disetujui', 'Dokumen lengkap, sah, dan sesuai dengan butir pelaporan.', '2026-11-13'),
(9, 9, 2, 'Menunggu', 'Dalam antrean pemeriksaan Kaprodi.', NULL),
(10, 10, 2, 'Revisi', 'Mohon lengkapi tanda tangan pengesahan pada halaman terakhir.', '2026-11-15'),
(11, 11, 2, 'Disetujui', 'Dokumen lengkap, sah, dan sesuai dengan butir pelaporan.', '2026-11-16'),
(12, 12, 2, 'Disetujui', 'Dokumen lengkap, sah, dan sesuai dengan butir pelaporan.', '2026-11-17'),
(13, 13, 2, 'Disetujui', 'Dokumen lengkap, sah, dan sesuai dengan butir pelaporan.', '2026-11-18'),
(14, 14, 2, 'Menunggu', 'Dalam antrean pemeriksaan Kaprodi.', NULL),
(15, 15, 2, 'Revisi', 'Mohon lengkapi tanda tangan pengesahan pada halaman terakhir.', '2026-11-20'),
(16, 16, 2, 'Disetujui', 'Dokumen lengkap, sah, dan sesuai dengan butir pelaporan.', '2026-11-21'),
(17, 17, 2, 'Disetujui', 'Dokumen lengkap, sah, dan sesuai dengan butir pelaporan.', '2026-11-22'),
(18, 18, 2, 'Disetujui', 'Dokumen lengkap, sah, dan sesuai dengan butir pelaporan.', '2026-11-23'),
(19, 19, 2, 'Menunggu', 'Dalam antrean pemeriksaan Kaprodi.', NULL),
(20, 20, 2, 'Revisi', 'Mohon lengkapi tanda tangan pengesahan pada halaman terakhir.', '2026-11-25');

INSERT INTO `butir_pelaporan` (`id_butir`, `kode_butir`, `nama_butir`, `sumber_laporan`, `bobot_sks`) VALUES
(1, 'BKD-P01', 'Melaksanakan Perkuliahan / Tutorial & Membimbing Praktikum', 'BKD', 3.00),
(2, 'BKD-P02', 'Menyusun RPS dan Bahan Ajar Mata Kuliah', 'BKD', 1.50),
(3, 'BKD-R01', 'Melaksanakan Penelitian Mandiri / Hibah Terstruktur', 'SISTER', 4.00),
(4, 'BKD-R02', 'Publikasi Artikel Ilmiah pada Jurnal Terakreditasi / Internasional', 'PAK', 5.00),
(5, 'BKD-B01', 'Membimbing Tugas Akhir / Skripsi / Lomba Mahasiswa', 'SKP', 2.00),
(6, 'BKD-J01', 'Menjadi Narasumber / Pemateri Kegiatan Ilmiah', 'BKD', 1.00);

INSERT INTO `rekap_pelaporan` (`id_rekap`, `nidn`, `id_semester`, `periode_lapor`, `total_sks_kegiatan`, `status_laporan`, `tgl_rekap`) VALUES
(1, '0021088302', 5, 'Ganjil 2026/2027', 12.50, 'Terverifikasi', '2026-12-01'),
(2, '0012058903', 5, 'Ganjil 2026/2027', 10.50, 'Diajukan', '2026-12-02'),
(3, '0015047801', 5, 'Ganjil 2026/2027', 14.00, 'Terverifikasi', '2026-12-01'),
(4, '0005117004', 5, 'Ganjil 2026/2027', 15.00, 'Terverifikasi', '2026-12-01'),
(5, '0019099105', 5, 'Ganjil 2026/2027', 8.50, 'Draft', '2026-12-03');

INSERT INTO `dipetakan_ke` (`id_dokumen`, `id_butir`, `id_rekap`, `tgl_pemetaan`) VALUES
(1, 1, 1, '2026-11-03'),
(2, 2, 2, '2026-11-04'),
(3, 3, 3, '2026-11-05'),
(4, 4, 4, '2026-11-06'),
(5, 5, 5, '2026-11-07'),
(6, 6, 1, '2026-11-08'),
(7, 1, 2, '2026-11-09'),
(8, 2, 3, '2026-11-10'),
(9, 3, 4, '2026-11-11'),
(10, 4, 5, '2026-11-12'),
(11, 5, 1, '2026-11-13'),
(12, 6, 2, '2026-11-14'),
(13, 1, 3, '2026-11-15'),
(14, 2, 4, '2026-11-16'),
(15, 3, 5, '2026-11-17'),
(16, 4, 1, '2026-11-18'),
(17, 5, 2, '2026-11-19'),
(18, 6, 3, '2026-11-20'),
(19, 1, 4, '2026-11-21'),
(20, 2, 5, '2026-11-22');

INSERT INTO `aspek_jabatan` (`id_aspek`, `kode_aspek`, `nama_aspek`, `target_golongan_jabatan`, `syarat_minimal`) VALUES
(1, 'ASP-01', 'Bidang Pendidikan & Pengajaran (RPS, Perkuliahan, Bimbingan)', 'Lektor (III/c - III/d) / Lektor Kepala', 'Minimal 10 SKS Pendidikan per semester & RPS lengkap'),
(2, 'ASP-02', 'Bidang Penelitian & Karya Ilmiah', 'Lektor (III/c - III/d) / Lektor Kepala', 'Minimal 1 penelitian terstruktur & 1 artikel jurnal SINTA/Scopus'),
(3, 'ASP-03', 'Bidang Pengabdian kepada Masyarakat', 'Lektor / Lektor Kepala', 'Minimal 1 kegiatan pengabdian per tahun akademik'),
(4, 'ASP-04', 'Bidang Penunjang Tridharma Perguruan Tinggi', 'Lektor / Lektor Kepala', 'Minimal 2 sertifikat kepanitiaan/seminar ilmiah'),
(5, 'ASP-05', 'Masa Kerja Jabatan & Kelengkapan BKD', 'Lektor Kepala (IV/a) / Guru Besar', 'Minimal 2 tahun pada jabatan terakhir & BKD Memenuhi (M)');

INSERT INTO `evaluasi_kenaikan_jabatan` (`id_evaluasi`, `nidn`, `id_kaprodi`, `target_golongan_jabatan`, `status_kelayakan`, `pengingat_kaprodi`, `status_usulan`, `tgl_cek`) VALUES
(1, '0021088302', 1, 'Lektor Kepala (IV/a)', 'Layak', 'Seluruh aspek telah terpenuhi. Segera ajukan berkas usulan PAK ke fakultas bulan ini.', 'Dalam Proses', '2026-12-05'),
(2, '0012058903', 1, 'Lektor (III/c)', 'Perlu Tindak Lanjut', 'Tinggal melengkapi bukti publikasi jurnal terakreditasi SINTA 2 agar syarat aspek penelitian terpenuhi.', 'Belum Diajukan', '2026-12-06'),
(3, '0019099105', 1, 'Lektor (III/c)', 'Belum Layak', 'Mohon lengkapi unggahan RPS Mingguan, SK Pembimbingan, dan 1 laporan penelitian.', 'Belum Diajukan', '2026-12-07'),
(4, '0015047801', 1, 'Guru Besar (IV/d)', 'Perlu Tindak Lanjut', 'Menunggu terbitnya artikel IEEE Access (status Accepted) untuk klaim angka kredit kumulatif.', 'Ditunda', '2026-12-08'),
(5, '0005117004', 1, 'Guru Besar Utama (IV/e)', 'Layak', 'Memenuhi syarat penuh untuk pengusulan kenaikan golongan IV/e.', 'Disetujui', '2026-12-01');

INSERT INTO `pemenuhan_aspek_dosen` (`id_pemenuhan`, `nidn`, `id_aspek`, `id_evaluasi`, `status_terpenuhi`, `keterangan_kekurangan`, `tgl_evaluasi`) VALUES
(1, '0021088302', 1, 1, 'Terpenuhi', 'Semua dokumen bukti terverifikasi dan memenuhi syarat minimal.', '2026-12-06'),
(2, '0021088302', 2, 1, 'Terpenuhi', 'Semua dokumen bukti terverifikasi dan memenuhi syarat minimal.', '2026-12-06'),
(3, '0021088302', 3, 1, 'Terpenuhi', 'Semua dokumen bukti terverifikasi dan memenuhi syarat minimal.', '2026-12-06'),
(4, '0021088302', 4, 1, 'Terpenuhi', 'Semua dokumen bukti terverifikasi dan memenuhi syarat minimal.', '2026-12-06'),
(5, '0021088302', 5, 1, 'Terpenuhi', 'Semua dokumen bukti terverifikasi dan memenuhi syarat minimal.', '2026-12-06'),
(6, '0012058903', 1, 2, 'Terpenuhi', 'Memenuhi syarat.', '2026-12-06'),
(7, '0012058903', 2, 2, 'Sebagian', 'Menunggu status Published pada artikel jurnal.', '2026-12-06'),
(8, '0012058903', 3, 2, 'Terpenuhi', 'Memenuhi syarat.', '2026-12-06'),
(9, '0012058903', 4, 2, 'Terpenuhi', 'Memenuhi syarat.', '2026-12-06'),
(10, '0012058903', 5, 2, 'Terpenuhi', 'Memenuhi syarat.', '2026-12-06'),
(11, '0019099105', 1, 3, 'Terpenuhi', 'Perlu tambahan bukti pendukung.', '2026-12-06'),
(12, '0019099105', 2, 3, 'Belum Terpenuhi', 'Belum ada dokumen bukti yang terverifikasi untuk aspek ini.', '2026-12-06'),
(13, '0019099105', 3, 3, 'Belum Terpenuhi', 'Belum ada dokumen bukti yang terverifikasi untuk aspek ini.', '2026-12-06'),
(14, '0019099105', 4, 3, 'Sebagian', 'Perlu tambahan bukti pendukung.', '2026-12-06'),
(15, '0019099105', 5, 3, 'Belum Terpenuhi', 'Belum ada dokumen bukti yang terverifikasi untuk aspek ini.', '2026-12-06'),
(16, '0015047801', 1, 4, 'Terpenuhi', 'Memenuhi syarat.', '2026-12-06'),
(17, '0015047801', 2, 4, 'Sebagian', 'Artikel IEEE Access masih berstatus Accepted.', '2026-12-06'),
(18, '0015047801', 3, 4, 'Terpenuhi', 'Memenuhi syarat.', '2026-12-06'),
(19, '0015047801', 4, 4, 'Terpenuhi', 'Memenuhi syarat.', '2026-12-06'),
(20, '0015047801', 5, 4, 'Terpenuhi', 'Memenuhi syarat.', '2026-12-06'),
(21, '0005117004', 1, 5, 'Terpenuhi', 'Semua dokumen bukti terverifikasi dan memenuhi syarat minimal.', '2026-12-06'),
(22, '0005117004', 2, 5, 'Terpenuhi', 'Semua dokumen bukti terverifikasi dan memenuhi syarat minimal.', '2026-12-06'),
(23, '0005117004', 3, 5, 'Terpenuhi', 'Semua dokumen bukti terverifikasi dan memenuhi syarat minimal.', '2026-12-06'),
(24, '0005117004', 4, 5, 'Terpenuhi', 'Semua dokumen bukti terverifikasi dan memenuhi syarat minimal.', '2026-12-06'),
(25, '0005117004', 5, 5, 'Terpenuhi', 'Semua dokumen bukti terverifikasi dan memenuhi syarat minimal.', '2026-12-06');

INSERT INTO `aktivitas` (`id`, `id_pengguna`, `nama_user`, `peran_aktif`, `aksi`, `deskripsi`, `tipe`, `ip_address`) VALUES
(1, 1, 'Rina Marlina, S.Kom.', 'Admin Prodi', 'Inisialisasi Sistem', 'Basis data SIPADJA dengan 39 tabel berhasil diinstalasi.', 'success', '127.0.0.1'),
(2, 3, 'Dr. Andi Pratama, M.T.', 'Dosen', 'Unggah Dokumen Bukti', 'Mengunggah SK Mengajar & RPS Sistem Basis Data.', 'info', '127.0.0.1'),
(3, 7, 'Neng Siti Nurparidah', 'Asisten Dosen', 'Catat Jurnal Asistensi', 'Mencatat jurnal praktikum Modul 1 untuk kelas 3-A.', 'success', '127.0.0.1'),
(4, 2, 'Dr. Budi Hartono, M.Kom.', 'Kaprodi', 'Verifikasi Dokumen', 'Menyetujui dokumen bukti SK Mengajar milik Dr. Andi Pratama.', 'success', '127.0.0.1'),
(5, 2, 'Dr. Budi Hartono, M.Kom.', 'Kaprodi', 'Evaluasi Jabatan', 'Memberikan pengingat tindak lanjut kepada Siti Aminah, M.Kom.', 'warning', '127.0.0.1');
