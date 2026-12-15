<?php
// auth/login.php
// Halaman Login Terpadu: Admin & Pelanggan dengan Tab Switcher

require_once __DIR__ . '/../config/app.php';

$active_role = in_array($_GET['role'] ?? '', ['admin', 'pelanggan'], true) ? $_GET['role'] : 'pelanggan';
$error = '';
$info  = '';
if (($_GET['reset'] ?? '') === 'ok') {
    $info = 'Password berhasil diubah. Silakan masuk dengan password baru.';
} elseif (($_GET['registered'] ?? '') === 'ok') {
    $info = 'Pendaftaran berhasil! Silakan masuk dengan akun yang baru dibuat.';
}
$old_email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role     = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'pelanggan';
    // Email dinormalisasi sama seperti saat register (tanpa htmlspecialchars)
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $old_email = $email;

    $db = get_db();

    if ($email === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
        $active_role = $role;
    } elseif ($role === 'admin') {
        $stmt = $db->prepare("SELECT * FROM admin WHERE LOWER(email) = ? LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['role'] = 'admin';
            $_SESSION['admin_id'] = $admin['id_admin'];
            $_SESSION['admin_name'] = $admin['nama_lengkap'];
            set_flash('success', 'Selamat datang kembali di Panel Admin, ' . $admin['nama_lengkap']);
            header('Location: ' . url('admin/index.php'));
            exit;
        } else {
            $error = 'Email atau password Admin tidak cocok!';
            $active_role = 'admin';
        }
    } else {
        $stmt = $db->prepare("SELECT * FROM pelanggan WHERE LOWER(email) = ? LIMIT 1");
        $stmt->execute([$email]);
        $pelanggan = $stmt->fetch();

        if ($pelanggan && password_verify($password, $pelanggan['password'])) {
            session_regenerate_id(true);
            $_SESSION['role'] = 'pelanggan';
            $_SESSION['pelanggan_id'] = $pelanggan['id_pelanggan'];
            $_SESSION['pelanggan_name'] = $pelanggan['nama_lengkap'];
            set_flash('success', 'Selamat datang, ' . $pelanggan['nama_lengkap']);
            header('Location: ' . url('customer/index.php'));
            exit;
        } else {
            $error = 'Email atau password Pelanggan tidak cocok!';
            $active_role = 'pelanggan';
        }
    }
}

$page_title = 'Masuk ke Sistem - Percetakan Melati';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page_title ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('img/logo.svg') ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <style>
    body {
      background-color: var(--bg-primary);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .login-container {
      max-width: 460px;
      margin: auto;
      padding: 2rem 1rem;
      width: 100%;
    }
    .role-toggle-btn {
      flex: 1;
      padding: 10px;
      font-weight: 600;
      border-radius: 10px;
      border: 1px solid var(--border-color);
      background: var(--bg-surface);
      color: var(--text-muted);
      transition: var(--transition-smooth);
    }
    .role-toggle-btn.active {
      background-color: var(--brand-primary);
      color: #FFFFFF;
      border-color: var(--brand-primary);
      box-shadow: 0 4px 12px rgba(140, 74, 47, 0.25);
    }
  </style>
</head>
<body>

<nav class="navbar border-bottom py-3" style="background: var(--bg-surface);">
  <div class="container justify-content-between">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url() ?>">
      <div class="sidebar-brand-icon" style="width: 36px; height: 36px; border-radius: 10px; overflow: hidden; background: transparent;">
        <img src="<?= asset('img/logo_putra_melati.png') ?>" alt="Logo Percetakan Melati"
             style="width: 100%; height: 100%; object-fit: contain;">
      </div>
      <span class="fw-bold" style="color: var(--text-main);">PERCETAKAN <span style="color: var(--brand-primary);">MELATI</span></span>
    </a>
    <div class="d-flex align-items-center gap-2">
      <button type="button" class="btn btn-outline-secondary btn-sm theme-toggle-btn rounded-circle p-2" title="Ganti Mode Gelap/Terang" style="width: 36px; height: 36px;">
        <i class="bi bi-moon-stars-fill theme-toggle-icon"></i>
      </button>
      <a href="<?= url() ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
      </a>
    </div>
  </div>
</nav>

<div class="login-container">
  <div class="card-elevated p-4 p-sm-5">
    <div class="text-center mb-4">
      <div class="sidebar-brand-icon mx-auto mb-3" style="width: 60px; height: 60px; border-radius: 18px; font-size: 1.8rem;">
        <i class="bi bi-shield-lock-fill"></i>
      </div>
      <h3 class="fw-bold mb-1">Selamat Datang Kembali</h3>
      <p class="text-muted small">Silakan pilih jenis akun untuk masuk ke sistem</p>
    </div>

    <?php if ($info): ?>
      <div class="alert alert-success d-flex align-items-center gap-2 small py-2 mb-4" role="alert">
        <i class="bi bi-check-circle-fill"></i>
        <div><?= htmlspecialchars($info) ?></div>
      </div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2 small py-2 mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div><?= htmlspecialchars($error) ?></div>
      </div>
    <?php endif; ?>

    <!-- Role Switcher Buttons (Admin / Pelanggan) -->
    <div class="d-flex gap-2 p-1 rounded-3 mb-4" style="background: var(--bg-secondary);">
      <button type="button" class="role-toggle-btn <?= $active_role === 'admin' ? 'active' : '' ?>" id="btnTabAdmin">
        <i class="bi bi-shield-shaded me-1"></i> Admin
      </button>
      <button type="button" class="role-toggle-btn <?= $active_role === 'pelanggan' ? 'active' : '' ?>" id="btnTabPelanggan">
        <i class="bi bi-person-fill me-1"></i> Pelanggan
      </button>
    </div>

    <!-- Form Login -->
    <form method="POST" action="">
      <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($active_role) ?>">

      <div class="mb-3">
        <label class="form-label small fw-semibold" id="emailLabel">
          <?= $active_role === 'admin' ? 'Email Administrator' : 'Email Pelanggan' ?>
        </label>
        <div class="input-group">
          <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
          <input type="email" name="email" id="emailInput" class="form-control border-start-0" placeholder="nama@email.com" required autocomplete="username" value="<?= htmlspecialchars($old_email) ?>">
        </div>
      </div>

      <div class="mb-4">
        <div class="d-flex justify-content-between">
          <label class="form-label small fw-semibold">Kata Sandi (Password)</label>
          <a href="<?= url('auth/forgot_password.php?role=' . $active_role) ?>" id="forgotLink" class="small text-muted">Lupa sandi?</a>
        </div>
        <div class="input-group">
          <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-key"></i></span>
          <input type="password" name="password" id="passwordInput" class="form-control border-start-0" placeholder="••••••••" required autocomplete="current-password">
        </div>
      </div>

      <button type="submit" class="btn btn-brand w-100 py-2 fs-6 mb-3">
        <i class="bi bi-box-arrow-in-right me-2"></i> Masuk Sekarang
      </button>
    </form>

    <div class="text-center small text-muted">
      Belum memiliki akun pelanggan? <a href="<?= url('auth/register.php') ?>" class="fw-bold text-brand">Daftar Akun Baru</a>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
  const btnAdmin = document.getElementById('btnTabAdmin');
  const btnPelanggan = document.getElementById('btnTabPelanggan');
  const roleInput = document.getElementById('roleInput');
  const emailLabel = document.getElementById('emailLabel');
  const forgotLink = document.getElementById('forgotLink');

  function setRole(role) {
    roleInput.value = role;
    const base = forgotLink.href.split('?')[0];
    forgotLink.href = base + '?role=' + role;
    if (role === 'admin') {
      btnAdmin.classList.add('active');
      btnPelanggan.classList.remove('active');
      emailLabel.textContent = 'Email Administrator';
    } else {
      btnPelanggan.classList.add('active');
      btnAdmin.classList.remove('active');
      emailLabel.textContent = 'Email Pelanggan';
    }
  }

  btnAdmin.addEventListener('click', () => setRole('admin'));
  btnPelanggan.addEventListener('click', () => setRole('pelanggan'));
</script>
</body>
</html>