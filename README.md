# SIPADJA — Sistem Informasi Pengelolaan Administrasi Pengajaran dan Jabatan Akademik Dosen

Aplikasi web manajemen administrasi pengajaran dosen, kegiatan asisten dosen, tridharma, verifikasi dokumen bukti, pelaporan BKD/SISTER, serta evaluasi kenaikan jabatan akademik dosen. Dibangun menggunakan **PHP Native, MySQL (PDO), HTML5, CSS3, dan Vanilla JavaScript** mengikuti kerangka antarmuka *tubesbasdat*.

---

## Ringkasan Basis Data (`database/schema.sql`)

- **Total Tabel**: **39 Tabel Rancangan Utama** (31 Entitas + 8 Relasi Many-to-Many) + 1 Tabel Audit (`aktivitas`), ternormalisasi 3NF dengan Primary Key, Foreign Key, `NOT NULL`, `UNIQUE`, dan `ENUM`.
- **User MySQL Khusus (Non-Root)**: Aplikasi terhubung ke `db_sipadja` menggunakan akun `'sipadja_user'@'localhost'` (password: `Sipadja2026!`) sesuai ketentuan keamanan basis data.
- **Data Contoh**: Setiap tabel master terisi minimal 5 baris dan tabel transaksi (`rps_mingguan`, `pertemuan_kuliah`, `jurnal_asistensi`, `komponen_nilai`, `dokumen_bukti`, `verifikasi_bukti`, `dipetakan_ke`, `pemenuhan_aspek_dosen`) terisi >= 20 baris.
- **View, Trigger & Stored Procedure**:
  - 3 Views: `v_rekap_beban_mengajar`, `v_status_verifikasi_dokumen`, `v_kesiapan_jabatan_dosen`
  - 3 Triggers: `trg_after_insert_dipetakan_ke`, `trg_after_delete_dipetakan_ke`, `trg_before_update_verifikasi`
  - 2 Stored Procedures: `sp_hitung_rekap_pelaporan`, `sp_evaluasi_kelayakan_dosen`

---

## Akun Demo & Hak Akses (4 Peran + Konteks Peran Ganda)

Pada halaman login tersedia tombol akses cepat 1-klik:

| Peran | Username | Password | Hak Akses |
|---|---|---|---|
| **Admin Prodi** | `admin` | `admin123` | Data Master Akademik (Tahun, Semester, Kurikulum, MK, CPMK, Ruangan, Kelas, Jadwal), Penugasan Dosen/Asdos, Manajemen Pengguna & Peran |
| **Kaprodi (Peran Ganda)** | `kaprodi` | `kaprodi123` | Verifikasi Dokumen Bukti, Pantau Rekap Pelaporan, Evaluasi Kenaikan Jabatan & Pengingat, serta **Pengalih Konteks Peran** ke mode **Dosen** di Navbar |
| **Dosen** | `dosen1` | `dosen123` | RPS & RPS Mingguan, Pertemuan Kuliah, Komponen & Rekap Nilai, Tridharma (Penelitian, Artikel Jurnal, Pembimbingan), Unggah Dokumen Bukti & Pemetaan Butir |
| **Asisten Dosen** | `asdos1` | `asdos123` | Melihat Jadwal Asistensi & mencatat Jurnal Kegiatan Asistensi / Praktikum |

---

## Panduan Instalasi Lokal (Laragon / XAMPP)

1. Ekstrak folder `sipadja` ke `C:\laragon\www\sipadja\` (atau `htdocs\sipadja\`).
2. Jalankan **Apache** dan **MySQL** di Laragon/XAMPP.
3. Buka **phpMyAdmin** atau MySQL CLI (sebagai `root` hanya untuk proses impor awal), lalu impor berkas `database/schema.sql`.
   - Skrip `schema.sql` otomatis membuat database `db_sipadja`, membuat user khusus `sipadja_user@localhost`, membuat seluruh 40 tabel, View, Trigger, Stored Procedure, dan mengisi seluruh data awal.
4. Buka browser dan akses `http://localhost/sipadja/`.
5. Aplikasi siap digunakan!
