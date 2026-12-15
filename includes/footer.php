<?php
/**
 * Footer Template
 * SIPADJA
 */
?>
    </div> <!-- /app-content -->

    <footer class="app-footer">
        <div>
            &copy; <?= date('Y') ?> <strong>SIPADJA</strong> &mdash; Sistem Informasi Pengelolaan Administrasi Pengajaran &amp; Jabatan Akademik Dosen.
        </div>
        <div style="display: flex; align-items: center; gap: 8px;">
            <span class="badge badge-primary">v<?= APP_VERSION ?></span>
            <span>Waktu Server: <strong><?= date('H:i') ?> WIB</strong></span>
        </div>
    </footer>
</div> <!-- /app-main -->
</div> <!-- /app-wrapper -->

<script src="<?= BASE_URL ?>assets/js/app.js"></script>
</body>
</html>
