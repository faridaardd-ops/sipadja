<?php
/**
 * Navbar Template
 * SIPADJA - Dilengkapi Pengalih Konteks Peran Ganda (Dual-Role Switcher)
 */
$pageCategory = $pageCategory ?? 'Menu Utama';
$pageTitle    = $pageTitle ?? 'Dashboard';
$userRoles    = auth_roles();
$activeRole   = active_role();
?>
<div class="app-main">
    <header class="app-navbar">
        <div class="navbar-left">
            <button type="button" class="mobile-nav-toggle" id="mobileNavToggle" aria-label="Toggle Mobile Menu">
                <i data-lucide="menu"></i>
            </button>
            <div class="page-headline">
                <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
                <div class="breadcrumb-nav">
                    <span><?= htmlspecialchars($pageCategory) ?></span>
                    <span class="breadcrumb-separator">/</span>
                    <span style="color: var(--primary-blue); font-weight: 600;"><?= htmlspecialchars($pageTitle) ?></span>
                </div>
            </div>
        </div>

        <div class="navbar-right">
            <?php if (count($userRoles) > 1): ?>
            <!-- Dual-Role Context Switcher (Kaprodi <-> Dosen) -->
            <div style="display: flex; align-items: center; gap: 6px; background: var(--light-blue); border: 1px solid #BFDBFE; padding: 4px 10px; border-radius: 24px;">
                <i data-lucide="repeat" style="width: 14px; height: 14px; color: var(--primary-blue);"></i>
                <span style="font-size: 0.75rem; color: var(--text-secondary);">Peran:</span>
                <?php foreach ($userRoles as $r): ?>
                    <a href="<?= BASE_URL ?>auth/switch_role.php?role=<?= urlencode($r) ?>"
                       class="badge <?= ($r === $activeRole) ? 'badge-primary' : 'badge-secondary' ?>"
                       style="cursor: pointer; text-decoration: none; <?= ($r === $activeRole) ? 'background: var(--primary-blue); color: #fff;' : 'background: #fff; color: var(--text-dark); border: 1px solid #CBD5E1;' ?>">
                        <?= htmlspecialchars($r) ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <span class="badge badge-primary" style="padding: 6px 12px; font-size: 0.78rem;">
                    <i data-lucide="shield" style="width: 12px; height: 12px; display: inline; margin-right: 4px;"></i>
                    <?= htmlspecialchars($activeRole) ?>
                </span>
            <?php endif; ?>

            <?php if ($activeRole === 'Dosen'): ?>
                <a href="<?= BASE_URL ?>modules/dokumen/index.php" class="btn btn-pink btn-sm" title="Unggah Dokumen Bukti">
                    <i data-lucide="upload"></i>
                    <span>Unggah Bukti</span>
                </a>
            <?php elseif ($activeRole === 'Kaprodi'): ?>
                <a href="<?= BASE_URL ?>modules/verifikasi/index.php" class="btn btn-pink btn-sm" title="Verifikasi Dokumen Dosen">
                    <i data-lucide="check-circle"></i>
                    <span>Verifikasi Bukti</span>
                </a>
            <?php elseif ($activeRole === 'Asisten Dosen'): ?>
                <a href="<?= BASE_URL ?>modules/asistensi/index.php" class="btn btn-pink btn-sm" title="Catat Jurnal Asistensi">
                    <i data-lucide="plus-circle"></i>
                    <span>Catat Jurnal</span>
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>modules/kelas/index.php" class="btn btn-pink btn-sm" title="Kelola Kelas & Jadwal">
                    <i data-lucide="plus-circle"></i>
                    <span>Kelola Kelas</span>
                </a>
            <?php endif; ?>

            <div class="user-profile-menu">
                <div class="user-profile-trigger" id="userProfileTrigger">
                    <img src="<?= BASE_URL ?>assets/uploads/users/<?= htmlspecialchars($currentUser['foto'] ?? 'default_avatar.png') ?>" alt="Avatar" class="user-profile-avatar" onerror="this.src='<?= BASE_URL ?>assets/uploads/users/default_avatar.png'">
                    <span class="user-profile-name"><?= htmlspecialchars(explode(' ', $currentUser['nama_lengkap'])[0] ?? 'User') ?></span>
                    <i data-lucide="chevron-down" style="width: 14px; height: 14px; color: var(--text-muted);"></i>
                </div>
                <div class="dropdown-menu" id="userProfileDropdown">
                    <div style="padding: 10px 18px 8px; border-bottom: 1px solid var(--border-light);">
                        <div style="font-weight: 700; color: var(--text-dark);"><?= htmlspecialchars($currentUser['nama_lengkap']) ?></div>
                        <div style="font-size: 0.75rem; color: var(--text-secondary);"><?= htmlspecialchars($currentUser['email']) ?></div>
                    </div>
                    <a href="<?= BASE_URL ?>modules/profil/index.php" class="dropdown-item">
                        <i data-lucide="user"></i>
                        <span>Profil Saya</span>
                    </a>
                    <a href="<?= BASE_URL ?>modules/profil/index.php#security" class="dropdown-item">
                        <i data-lucide="key"></i>
                        <span>Ganti Password</span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="<?= BASE_URL ?>auth/logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar?')" class="dropdown-item" style="color: var(--danger-red);">
                        <i data-lucide="log-out" style="color: var(--danger-red);"></i>
                        <span>Keluar Sistem</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="app-content">
        <?php
        $flash = get_flash();
        if ($flash):
        ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
                <?php if ($flash['type'] === 'success'): ?>
                    <i data-lucide="check-circle" style="color: var(--success-green); width: 20px; height: 20px;"></i>
                <?php elseif ($flash['type'] === 'danger'): ?>
                    <i data-lucide="alert-circle" style="color: var(--danger-red); width: 20px; height: 20px;"></i>
                <?php elseif ($flash['type'] === 'warning'): ?>
                    <i data-lucide="alert-triangle" style="color: var(--warning-orange); width: 20px; height: 20px;"></i>
                <?php else: ?>
                    <i data-lucide="info" style="color: var(--primary-blue); width: 20px; height: 20px;"></i>
                <?php endif; ?>
                <span><?= htmlspecialchars($flash['message']) ?></span>
                <button type="button" class="alert-dismiss" aria-label="Tutup">&times;</button>
            </div>
        <?php endif; ?>
