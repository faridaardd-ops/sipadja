<?php
/**
 * Sidebar Navigation Template
 * SIPADJA - Disesuaikan per Hak Akses Peran (Admin Prodi, Dosen, Asisten Dosen, Kaprodi)
 */
$db = getDB();
$role = active_role();
$nidn = $currentUser['nidn'] ?? null;

$badgeMenungguVerif = 0;
$badgePengingat = 0;
try {
    $badgeMenungguVerif = (int)$db->query("SELECT COUNT(*) FROM verifikasi_bukti WHERE status_verif IN ('Menunggu', 'Revisi')")->fetchColumn();
    if ($nidn) {
        $stmtP = $db->prepare("SELECT COUNT(*) FROM evaluasi_kenaikan_jabatan WHERE nidn = :n AND status_kelayakan <> 'Layak'");
        $stmtP->execute(['n' => $nidn]);
        $badgePengingat = (int)$stmtP->fetchColumn();
    }
} catch (Exception $e) {}
?>
<aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-header">
        <a href="<?= BASE_URL ?>modules/dashboard/index.php" class="brand-link">
            <div class="brand-icon-box">
                <i data-lucide="graduation-cap"></i>
            </div>
            <div class="brand-text-wrap">
                <span class="brand-title">SIPADJA</span>
                <span class="brand-badge">AKADEMIK &amp; JABATAN</span>
            </div>
        </a>
        <button type="button" class="sidebar-toggle-btn" id="sidebarToggleBtn" title="Perkecil/Perbesar Sidebar">
            <i data-lucide="chevrons-left"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <!-- MENU UTAMA -->
        <div class="nav-group">
            <div class="nav-header">MENU UTAMA</div>
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/dashboard/index.php" class="nav-link <?= ($currentMenu === 'dashboard') ? 'active' : '' ?>">
                        <i data-lucide="layout-dashboard"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
            </ul>
        </div>

        <?php if ($role === 'Admin Prodi'): ?>
        <!-- DATA MASTER AKADEMIK (Admin Prodi) -->
        <div class="nav-group">
            <div class="nav-header">DATA MASTER AKADEMIK</div>
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/akademik/index.php" class="nav-link <?= ($currentMenu === 'akademik') ? 'active' : '' ?>">
                        <i data-lucide="calendar-range"></i>
                        <span>Tahun &amp; Kurikulum</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/matakuliah/index.php" class="nav-link <?= ($currentMenu === 'matakuliah') ? 'active' : '' ?>">
                        <i data-lucide="book-open"></i>
                        <span>Mata Kuliah &amp; CPMK</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/ruangan/index.php" class="nav-link <?= ($currentMenu === 'ruangan') ? 'active' : '' ?>">
                        <i data-lucide="building-2"></i>
                        <span>Data Ruangan</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/kelas/index.php" class="nav-link <?= ($currentMenu === 'kelas') ? 'active' : '' ?>">
                        <i data-lucide="layers"></i>
                        <span>Kelas &amp; Jadwal</span>
                    </a>
                </li>
            </ul>
        </div>
        <?php endif; ?>

        <!-- PENGAJARAN & ASISTENSI -->
        <?php if (in_array($role, ['Admin Prodi', 'Dosen', 'Asisten Dosen'])): ?>
        <div class="nav-group">
            <div class="nav-header">PENGAJARAN &amp; ASISTENSI</div>
            <ul class="nav-list">
                <?php if (in_array($role, ['Admin Prodi', 'Dosen'])): ?>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/pengajaran/index.php" class="nav-link <?= ($currentMenu === 'pengajaran') ? 'active' : '' ?>">
                        <i data-lucide="file-text"></i>
                        <span>RPS &amp; Pertemuan</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/penilaian/index.php" class="nav-link <?= ($currentMenu === 'penilaian') ? 'active' : '' ?>">
                        <i data-lucide="award"></i>
                        <span>Penilaian Kelas</span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if (in_array($role, ['Admin Prodi', 'Dosen', 'Asisten Dosen'])): ?>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/asistensi/index.php" class="nav-link <?= ($currentMenu === 'asistensi') ? 'active' : '' ?>">
                        <i data-lucide="clipboard-list"></i>
                        <span>Jurnal Asistensi</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- TRIDHARMA & BUKTI -->
        <?php if (in_array($role, ['Admin Prodi', 'Dosen', 'Kaprodi'])): ?>
        <div class="nav-group">
            <div class="nav-header">TRIDHARMA &amp; JABATAN</div>
            <ul class="nav-list">
                <?php if (in_array($role, ['Admin Prodi', 'Dosen'])): ?>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/tridharma/index.php" class="nav-link <?= ($currentMenu === 'tridharma') ? 'active' : '' ?>">
                        <i data-lucide="microscope"></i>
                        <span>Tridharma Dosen</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/dokumen/index.php" class="nav-link <?= ($currentMenu === 'dokumen') ? 'active' : '' ?>">
                        <i data-lucide="folder-up"></i>
                        <span>Dokumen Bukti</span>
                    </a>
                </li>
                <?php endif; ?>

                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/verifikasi/index.php" class="nav-link <?= ($currentMenu === 'verifikasi') ? 'active' : '' ?>">
                        <i data-lucide="check-square"></i>
                        <span>Verifikasi &amp; Pelaporan</span>
                        <?php if ($role === 'Kaprodi' && $badgeMenungguVerif > 0): ?>
                            <span class="nav-badge badge-pink"><?= $badgeMenungguVerif ?></span>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/jabatan/index.php" class="nav-link <?= ($currentMenu === 'jabatan') ? 'active' : '' ?>">
                        <i data-lucide="trending-up"></i>
                        <span>Jabatan Akademik</span>
                        <?php if ($role === 'Dosen' && $badgePengingat > 0): ?>
                            <span class="nav-badge badge-primary"><?= $badgePengingat ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        </div>
        <?php endif; ?>

        <!-- LAPORAN & PENGATURAN -->
        <div class="nav-group">
            <div class="nav-header">MANAJEMEN &amp; PENGATURAN</div>
            <ul class="nav-list">
                <?php if (in_array($role, ['Admin Prodi', 'Kaprodi'])): ?>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/laporan/index.php" class="nav-link <?= ($currentMenu === 'laporan') ? 'active' : '' ?>">
                        <i data-lucide="bar-chart-3"></i>
                        <span>Laporan &amp; Rekap</span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if (in_array($role, ['Admin Prodi', 'Kaprodi'])): ?>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/aktivitas/index.php" class="nav-link <?= ($currentMenu === 'aktivitas') ? 'active' : '' ?>">
                        <i data-lucide="history"></i>
                        <span>Riwayat Aktivitas</span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if ($role === 'Admin Prodi'): ?>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/pengguna/index.php" class="nav-link <?= ($currentMenu === 'pengguna') ? 'active' : '' ?>">
                        <i data-lucide="shield-check"></i>
                        <span>Manajemen Pengguna</span>
                    </a>
                </li>
                <?php endif; ?>

                <li class="nav-item">
                    <a href="<?= BASE_URL ?>modules/profil/index.php" class="nav-link <?= ($currentMenu === 'profil') ? 'active' : '' ?>">
                        <i data-lucide="user-cog"></i>
                        <span>Profil Saya</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>auth/logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari SIPADJA?')" class="nav-link" style="color: #F87171;">
                        <i data-lucide="log-out" style="color: #F87171;"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="sidebar-footer">
        <div class="user-mini-card">
            <img src="<?= BASE_URL ?>assets/uploads/users/<?= htmlspecialchars($currentUser['foto'] ?? 'default_avatar.png') ?>" alt="Avatar" class="user-mini-avatar" onerror="this.src='<?= BASE_URL ?>assets/uploads/users/default_avatar.png'">
            <div class="user-mini-info">
                <div class="user-mini-name"><?= htmlspecialchars($currentUser['nama_lengkap'] ?? 'Pengguna') ?></div>
                <div class="user-mini-role">
                    <span class="role-badge-dot"></span>
                    <?= htmlspecialchars($activeRole) ?>
                </div>
            </div>
        </div>
    </div>
</aside>
