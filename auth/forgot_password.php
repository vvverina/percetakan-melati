<?php
// auth/forgot_password.php
// Minta link reset password via email (Admin & Pelanggan)

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/mail.php';

$role  = in_array($_GET['role'] ?? '', ['admin', 'pelanggan'], true) ? $_GET['role'] : 'pelanggan';
$error = '';
$sent  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role  = in_array($_POST['role'] ?? '', ['admin', 'pelanggan'], true) ? $_POST['role'] : 'pelanggan';
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);

    if (!$email) {
        $error = 'Format email tidak valid.';
    } else {
        $db    = get_db();
        $table = $role === 'admin' ? 'admin' : 'pelanggan';

        $stmt = $db->prepare("SELECT nama_lengkap FROM $table WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Batasi: 1 permintaan per 60 detik per email
            $min_created = date('Y-m-d H:i:s', time() - 60);
            $expires_at  = date('Y-m-d H:i:s', time() + 1800);

            $cek = $db->prepare("SELECT COUNT(*) FROM password_resets
                                 WHERE email = ? AND role = ? AND created_at > ?");
            $cek->execute([$email, $role, $min_created]);

            if ((int)$cek->fetchColumn() === 0) {
                $token = bin2hex(random_bytes(32));          // dikirim ke email
                $hash  = hash('sha256', $token);             // disimpan di DB

                $db->prepare("DELETE FROM password_resets WHERE email = ? AND role = ?")
                   ->execute([$email, $role]);
                $db->prepare("INSERT INTO password_resets (email, role, token_hash, expires_at)
                              VALUES (?, ?, ?, ?)")
                   ->execute([$email, $role, $hash, $expires_at]);

                // Link mengikuti alamat yang sedang dipakai (BASE_URL dari config/app.php: localhost atau ngrok)
                if (defined('APP_PUBLIC_URL') && APP_PUBLIC_URL !== '') {
                    $base = rtrim(APP_PUBLIC_URL, '/') . '/auth';
                } else {
                    $base = BASE_URL . '/auth';
                }
                $link = $base . '/reset_password.php?token=' . $token . '&role=' . $role;

                $nama = htmlspecialchars($user['nama_lengkap']);
                $isi  = "<p>Halo <b>{$nama}</b>,</p>
                         <p>Kami menerima permintaan reset password untuk akun <b>" . strtoupper($role) . "</b> Anda di Percetakan Melati.</p>
                         <p><a href=\"{$link}\" style=\"background:#8C4A2F;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;display:inline-block;\">Atur Ulang Password</a></p>
                         <p style=\"font-size:12px;color:#666;\">Atau salin link berikut ke browser:<br>{$link}</p>
                         <p>Link berlaku <b>30 menit</b>. Jika bukan Anda yang meminta, abaikan email ini.</p>";
                $ok = kirim_email($email, $user['nama_lengkap'], 'Reset Password - Percetakan Melati', $isi);
                if (!$ok) {
                    $error = 'Gagal mengirim email SMTP. Periksa koneksi internet atau konfigurasi SMTP di config/mail.php.';
                }
            }
        }
        if ($error === '') {
            // Selalu tampilkan pesan sukses jika tidak ada error SMTP
            $sent = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lupa Password - Percetakan Melati</title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('img/logo.svg') ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <style>
    body { background-color: var(--bg-primary); min-height: 100vh; display: flex; }
    .login-container { max-width: 460px; margin: auto; padding: 2rem 1rem; width: 100%; }
  </style>
</head>
<body>
<div class="login-container">
  <div class="card-elevated p-4 p-sm-5">
    <div class="text-center mb-4">
      <div class="sidebar-brand-icon mx-auto mb-3" style="width: 60px; height: 60px; border-radius: 18px; font-size: 1.8rem;">
        <i class="bi bi-envelope-paper-fill"></i>
      </div>
      <h3 class="fw-bold mb-1">Lupa Kata Sandi</h3>
      <p class="text-muted small">Masukkan email akun Anda, kami kirim link untuk mengatur ulang password.</p>
    </div>

    <?php if ($sent): ?>
      <div class="alert alert-success small" role="alert">
        <i class="bi bi-check-circle-fill me-1"></i>
        Jika email terdaftar, link reset password sudah dikirim. Cek kotak masuk (atau folder spam). Link berlaku 30 menit.
      </div>
    <?php else: ?>
      <?php if ($error): ?>
        <div class="alert alert-danger small py-2" role="alert"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Jenis Akun</label>
          <select name="role" class="form-select">
            <option value="pelanggan" <?= $role === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
          </select>
        </div>
        <div class="mb-4">
          <label class="form-label small fw-semibold">Email</label>
          <div class="input-group">
            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" class="form-control border-start-0" placeholder="nama@email.com" required>
          </div>
        </div>
        <button type="submit" class="btn btn-brand w-100 py-2 mb-3">
          <i class="bi bi-send me-2"></i> Kirim Link Reset
        </button>
      </form>
    <?php endif; ?>

    <div class="text-center small">
      <a href="<?= url('auth/login.php?role=' . $role) ?>" class="text-muted"><i class="bi bi-arrow-left me-1"></i> Kembali ke Login</a>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>