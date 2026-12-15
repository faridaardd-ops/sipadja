<?php
require_once __DIR__ . '/../config/app.php';

if (auth_check()) {
    header('Location: ' . BASE_URL . 'modules/dashboard/index.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Username/email dan password wajib diisi!';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM pengguna WHERE (username = :u1 OR email = :u2) LIMIT 1");
        $stmt->execute(['u1' => $username, 'u2' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status_aktif'] !== 'aktif') {
                $error = 'Akun Anda dinonaktifkan oleh Admin Prodi. Silakan hubungi administrator.';
            } else {
                // Ambil seluruh peran pengguna dari relasi M:N memiliki_peran
                $stmtRoles = $db->prepare("
                    SELECT p.nama_peran
                    FROM memiliki_peran mp
                    JOIN peran p ON mp.id_peran = p.id_peran
                    WHERE mp.id_pengguna = :uid
                    ORDER BY FIELD(p.nama_peran, 'Admin Prodi', 'Kaprodi', 'Dosen', 'Asisten Dosen')
                ");
                $stmtRoles->execute(['uid' => $user['id_pengguna']]);
                $roles = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);
                if (empty($roles)) {
                    $roles = ['Dosen'];
                }

                // Ambil profil dosen / kaprodi / asdos jika ada
                $stmtDosen = $db->prepare("SELECT nidn FROM dosen WHERE id_pengguna = :uid LIMIT 1");
                $stmtDosen->execute(['uid' => $user['id_pengguna']]);
                $nidn = $stmtDosen->fetchColumn() ?: null;

                $idKaprodi = null;
                if ($nidn) {
                    $stmtKap = $db->prepare("SELECT id_kaprodi FROM kaprodi WHERE nidn = :nidn AND status_aktif = 'aktif' LIMIT 1");
                    $stmtKap->execute(['nidn' => $nidn]);
                    $idKaprodi = $stmtKap->fetchColumn() ?: null;
                }

                $stmtAsdos = $db->prepare("SELECT id_asdos FROM asisten_dosen WHERE id_pengguna = :uid LIMIT 1");
                $stmtAsdos->execute(['uid' => $user['id_pengguna']]);
                $idAsdos = $stmtAsdos->fetchColumn() ?: null;

                $_SESSION['user_id']         = $user['id_pengguna'];
                $_SESSION['user_nama']       = $user['nama_lengkap'];
                $_SESSION['user_username']   = $user['username'];
                $_SESSION['user_email']      = $user['email'];
                $_SESSION['user_foto']       = $user['foto'];
                $_SESSION['user_roles']      = $roles;
                $_SESSION['active_role']     = $roles[0];
                $_SESSION['user_nidn']       = $nidn;
                $_SESSION['user_id_kaprodi'] = $idKaprodi;
                $_SESSION['user_id_asdos']   = $idAsdos;

                log_activity('Login Sistem', 'Pengguna ' . $user['nama_lengkap'] . ' masuk dengan konteks peran ' . $roles[0] . '.', 'success');
                set_flash('success', 'Selamat datang di SIPADJA, ' . $user['nama_lengkap'] . ' (' . $roles[0] . ')!');
                header('Location: ' . BASE_URL . 'modules/dashboard/index.php');
                exit;
            }
        } else {
            $error = 'Username atau password yang Anda masukkan salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=2">
    <style>
        body {
            background: linear-gradient(135deg, #0F172A 0%, var(--dark-navy) 40%, #1E3A8A 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            position: relative;
            overflow-x: hidden;
        }
        .bg-glow-1 {
            position: absolute; width: 450px; height: 450px; border-radius: 50%;
            background: radial-gradient(circle, rgba(37, 99, 235, 0.35) 0%, transparent 70%);
            top: -100px; left: -100px; filter: blur(40px); pointer-events: none;
        }
        .bg-glow-2 {
            position: absolute; width: 400px; height: 400px; border-radius: 50%;
            background: radial-gradient(circle, rgba(236, 72, 153, 0.28) 0%, transparent 70%);
            bottom: -80px; right: -80px; filter: blur(40px); pointer-events: none;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            max-width: 470px; width: 100%; padding: 36px 34px;
            position: relative; z-index: 10;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .login-brand { display: flex; align-items: center; gap: 14px; margin-bottom: 22px; }
        .login-icon-box {
            width: 50px; height: 50px; border-radius: 14px; flex-shrink: 0;
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-pink) 100%);
            display: flex; align-items: center; justify-content: center; color: var(--white);
            box-shadow: 0 8px 16px rgba(37, 99, 235, 0.35);
        }
        .login-title { font-family: var(--font-heading); font-size: 1.5rem; font-weight: 800; color: var(--text-dark); line-height: 1.15; }
        .login-subtitle { font-size: 0.78rem; color: var(--text-secondary); margin-top: 2px; }
        .demo-box {
            background-color: var(--light-blue); border: 1px dashed #93C5FD;
            border-radius: 12px; padding: 12px 14px; margin-bottom: 20px; font-size: 0.8rem;
        }
        .demo-title { font-weight: 700; color: var(--primary-blue-dark); margin-bottom: 6px; display: flex; align-items: center; gap: 6px; }
        .demo-pill-btn {
            background: var(--white); border: 1px solid #BFDBFE; padding: 5px 10px;
            border-radius: 20px; font-size: 0.74rem; font-weight: 600; color: var(--primary-blue);
            cursor: pointer; transition: var(--transition); display: inline-flex; align-items: center; gap: 4px;
            margin-right: 5px; margin-top: 5px;
        }
        .demo-pill-btn:hover { background: var(--primary-blue); color: var(--white); }
        .password-toggle-btn {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: var(--text-muted); cursor: pointer; display: flex; align-items: center;
        }
        .password-toggle-btn:hover { color: var(--text-dark); }
    </style>
</head>
<body>
<div class="bg-glow-1"></div>
<div class="bg-glow-2"></div>

<div class="login-card">
    <div class="login-brand">
        <div class="login-icon-box">
            <i data-lucide="graduation-cap" style="width: 28px; height: 28px;"></i>
        </div>
        <div>
            <div class="login-title">SIPADJA</div>
            <div class="login-subtitle">Sistem Informasi Pengelolaan Administrasi Pengajaran &amp; Jabatan Akademik Dosen</div>
        </div>
    </div>

    <!-- Demo Fast Login Helper -->
    <div class="demo-box">
        <div class="demo-title">
            <i data-lucide="sparkles" style="width: 14px; height: 14px; color: var(--secondary-pink);"></i>
            <span>Akun Demo 4 Peran (Klik untuk mengisi):</span>
        </div>
        <div>
            <button type="button" class="demo-pill-btn" onclick="fillCreds('admin', 'admin123')">
                <i data-lucide="shield" style="width: 12px; height: 12px;"></i> Admin Prodi
            </button>
            <button type="button" class="demo-pill-btn" onclick="fillCreds('kaprodi', 'kaprodi123')">
                <i data-lucide="award" style="width: 12px; height: 12px;"></i> Kaprodi (Peran Ganda)
            </button>
            <button type="button" class="demo-pill-btn" onclick="fillCreds('dosen1', 'dosen123')">
                <i data-lucide="user-check" style="width: 12px; height: 12px;"></i> Dosen
            </button>
            <button type="button" class="demo-pill-btn" onclick="fillCreds('asdos1', 'asdos123')">
                <i data-lucide="users" style="width: 12px; height: 12px;"></i> Asisten Dosen
            </button>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" style="margin-bottom: 18px;">
            <i data-lucide="alert-circle" style="color: var(--danger-red); width: 18px; height: 18px; flex-shrink: 0;"></i>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="" id="loginForm">
        <div class="form-group">
            <label class="form-label" for="username">Username atau Email</label>
            <div class="input-icon-group">
                <i data-lucide="user" class="input-icon"></i>
                <input type="text" name="username" id="username" class="form-control" placeholder="Masukkan username atau email" value="<?= htmlspecialchars($username) ?>" required autofocus>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <div class="input-icon-group" style="position: relative;">
                <i data-lucide="lock" class="input-icon"></i>
                <input type="password" name="password" id="password" class="form-control" style="padding-right: 42px;" placeholder="Masukkan password" required>
                <button type="button" class="password-toggle-btn" id="togglePasswordBtn" title="Tampilkan/Sembunyikan Password">
                    <i data-lucide="eye" id="eyeIcon" style="width: 18px; height: 18px;"></i>
                </button>
            </div>
        </div>

        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; font-size: 0.82rem;">
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" name="remember" style="accent-color: var(--primary-blue);">
                <span style="color: var(--text-secondary);">Ingat sesi saya</span>
            </label>
            <span style="color: var(--text-muted);">SIPADJA v<?= APP_VERSION ?></span>
        </div>

        <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
            <span>Masuk ke SIPADJA</span>
            <i data-lucide="arrow-right"></i>
        </button>
    </form>

    <div style="margin-top: 24px; text-align: center; font-size: 0.78rem; color: var(--text-secondary);">
        &copy; <?= date('Y') ?> <strong>SIPADJA</strong> &bull; FPMIPA UPI &bull; Tugas Besar Basis Data
    </div>
</div>

<script>
    lucide.createIcons();
    function fillCreds(u, p) {
        document.getElementById('username').value = u;
        document.getElementById('password').value = p;
    }
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');
    const passwordInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');
    togglePasswordBtn.addEventListener('click', () => {
        const isPassword = passwordInput.getAttribute('type') === 'password';
        passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
        eyeIcon.setAttribute('data-lucide', isPassword ? 'eye-off' : 'eye');
        lucide.createIcons();
    });
</script>
</body>
</html>
