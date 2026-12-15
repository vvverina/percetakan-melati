<?php
// auth/register.php
// Halaman Registrasi Pelanggan Baru (Sesuai Desain Gambar 4.57 di PDF)

require_once __DIR__ . '/../config/app.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Input disimpan apa adanya (sudah di-trim). Escape hanya dilakukan saat output.
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username     = trim($_POST['username'] ?? '');
    $email        = strtolower(trim($_POST['email'] ?? ''));
    $telp_input   = $_POST['telp_pelanggan'] ?? '';
    $alamat       = trim($_POST['alamat'] ?? '');
    $password     = $_POST['password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    // Normalisasi nomor HP: buang spasi/strip/titik/kurung, ubah +62 / 62 menjadi 0
    $telp = preg_replace('/[\s\-\.\(\)]/', '', $telp_input);
    $telp = preg_replace('/^(\+62|62)/', '0', $telp);

    if ($nama_lengkap === '' || $email === '' || $password === '' || $telp === '') {
        $error = 'Mohon lengkapi semua kolom bertanda wajib (*)!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } elseif (!preg_match('/^08[0-9]{9,11}$/', $telp)) {
        $error = 'Nomor HP tidak valid! Gunakan 11-13 digit angka dan diawali 08 (contoh: 081234567890).';
    } elseif (strlen($password) < 8) {
        $error = 'Kata sandi minimal 8 karakter!';
    } elseif ($password !== $confirm_pass) {
        $error = 'Konfirmasi kata sandi tidak cocok dengan kata sandi!';
    } else {
        $db = get_db();

        // Cek email duplikat (tidak sensitif huruf besar/kecil)
        $stmt = $db->prepare("SELECT id_pelanggan FROM pelanggan WHERE LOWER(email) = ? LIMIT 1");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = 'Email ini sudah terdaftar. Silakan login atau gunakan email lain!';
        } else {
            if ($username === '') {
                $username = strtolower(explode('@', $email)[0]);
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $stmt_ins = $db->prepare("INSERT INTO pelanggan (username, nama_lengkap, email, password, telp_pelanggan, alamat, foto_profil) VALUES (?, ?, ?, ?, ?, ?, 'default-avatar.png')");
                $stmt_ins->execute([$username, $nama_lengkap, $email, $hash, $telp, $alamat]);

                // Tidak auto-login: arahkan ke halaman login dulu
                header('Location: ' . url('auth/login.php?role=pelanggan&registered=ok'));
                exit;
            } catch (PDOException $e) {
                error_log('Gagal mendaftar pelanggan: ' . $e->getMessage());
                // Kode 23000 = pelanggaran unique (email sudah dipakai, mis. dibuat bersamaan)
                $error = ($e->getCode() === '23000')
                    ? 'Email ini sudah terdaftar. Silakan login atau gunakan email lain!'
                    : 'Pendaftaran gagal, silakan coba lagi.';
            }
        }
    }
}

$page_title = 'Daftar Akun Pelanggan - Percetakan Melati';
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
    .register-container {
      max-width: 580px;
      margin: auto;
      padding: 2.5rem 1rem;
      width: 100%;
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
      <button type="button" class="btn btn-outline-secondary btn-sm theme-toggle-btn rounded-circle p-2" title="Ganti Mode Gelap/Terang" style="width: 38px; height: 38px;">
        <i class="bi bi-moon-stars-fill theme-toggle-icon"></i>
      </button>
      <a href="<?= url('auth/login.php') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-box-arrow-in-right me-1"></i> Sudah punya akun? Masuk
      </a>
    </div>
  </div>
</nav>

<div class="register-container">
  <div class="card-elevated p-4 p-sm-5">
    <div class="text-center mb-4">
      <div class="sidebar-brand-icon mx-auto mb-3" style="width: 53px; height: 50px; border-radius: 18px; font-size: 2rem; background: linear-gradient(135deg, #10B981, #059669);">
        <i class="bi bi-person-plus-fill"></i>
      </div>
      <h3 class="fw-bold mb-1">Daftar Akun Pelanggan</h3>
      <p class="text-muted small">Buat akun untuk memesan cetakan By Request atau Terima Jadi</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2 small py-2 mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div><?= htmlspecialchars($error) ?></div>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="row g-3">
        <div class="col-md-12">
          <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" name="nama_lengkap" class="form-control" placeholder="Contoh: Rian Pratama" required value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label small fw-semibold">Alamat Email <span class="text-danger">*</span></label>
          <input type="email" name="email" class="form-control" placeholder="nama@gmail.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label small fw-semibold">Nomor WhatsApp / HP <span class="text-danger">*</span></label>
          <input type="tel" name="telp_pelanggan" id="telpInput" class="form-control" placeholder="0812xxxxxxxx" required
                 inputmode="numeric" maxlength="16"
                 title="Nomor HP 11-13 digit, diawali 08"
                 value="<?= htmlspecialchars($_POST['telp_pelanggan'] ?? '') ?>">
          <div class="form-text">11-13 digit, diawali 08.</div>
        </div>

        <div class="col-12">
          <label class="form-label small fw-semibold">Alamat Lengkap</label>
          <textarea name="alamat" class="form-control" rows="2" placeholder="Nama Jalan, No. Rumah, RT/RW, Kelurahan, Kecamatan, Kota/Kabupaten"><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
        </div>

        <div class="col-md-6">
          <label class="form-label small fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
          <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" minlength="8" required autocomplete="new-password">
        </div>

        <div class="col-md-6">
          <label class="form-label small fw-semibold">Konfirmasi Sandi <span class="text-danger">*</span></label>
          <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi kata sandi" minlength="8" required autocomplete="new-password">
        </div>
      </div>
      <br>

      <button type="submit" class="btn btn-brand w-100 py-2 fs-6 mb-3">
        <i class="bi bi-check2-circle me-1"></i> Selesaikan Pendaftaran
      </button>

      <div class="text-center small text-muted">
        Sudah memiliki akun? <a href="<?= url('auth/login.php') ?>" class="fw-bold text-brand">Masuk ke Akun</a>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
  // Hanya izinkan angka (dan + di awal), serta cek panjang 11-13 digit sebelum submit
  const telp = document.getElementById('telpInput');
  telp.addEventListener('input', () => {
    telp.value = telp.value.replace(/[^0-9+]/g, '');
  });
  telp.form.addEventListener('submit', (e) => {
    let n = telp.value.replace(/^(\+62|62)/, '0');
    if (!/^08[0-9]{9,11}$/.test(n)) {
      e.preventDefault();
      telp.setCustomValidity('Nomor HP harus 11-13 digit dan diawali 08');
      telp.reportValidity();
      telp.addEventListener('input', () => telp.setCustomValidity(''), { once: true });
    }
  });
</script>
</body>
</html>