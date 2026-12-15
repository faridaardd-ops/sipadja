<?php
require_once __DIR__ . '/../../config/app.php';
auth_require_role(['Admin Prodi', 'Kaprodi']);

$pageTitle    = 'Riwayat Aktivitas Sistem';
$pageCategory = 'Manajemen & Pengaturan';
$currentMenu  = 'aktivitas';
$db = getDB();

$logs = $db->query("SELECT * FROM aktivitas ORDER BY id DESC LIMIT 100")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title"><i data-lucide="history"></i><span>Audit Trail Aktivitas SIPADJA</span></div>
            <div class="card-subtitle">Catatan seluruh operasional pengguna beserta konteks peran aktif dan alamat IP</div>
        </div>
        <div class="navbar-search" style="width: 240px;">
            <i data-lucide="search" class="navbar-search-icon"></i>
            <input type="text" placeholder="Cari aktivitas..." data-table-search="aktivitasTable">
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-modern" id="aktivitasTable">
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Peran Aktif</th><th>Aksi</th><th>Deskripsi</th><th>IP</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $l): ?>
                    <tr>
                        <td><small><?= format_tanggal($l['created_at'], true) ?></small></td>
                        <td><strong><?= htmlspecialchars($l['nama_user']) ?></strong></td>
                        <td><span class="badge badge-secondary"><?= htmlspecialchars($l['peran_aktif'] ?: '-') ?></span></td>
                        <td><span class="badge badge-<?= htmlspecialchars($l['tipe']) ?>"><?= htmlspecialchars($l['aksi']) ?></span></td>
                        <td><small><?= htmlspecialchars($l['deskripsi']) ?></small></td>
                        <td><code><?= htmlspecialchars($l['ip_address'] ?: '-') ?></code></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
