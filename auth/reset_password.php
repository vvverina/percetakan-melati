<?php
// auth/reset_password.php
// Form password baru, dibuka dari link di email

require_once __DIR__ . '/../config/app.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$role  = $_GET['role']  ?? $_POST['role']  ?? 'pelanggan';
$role  = in_array($role, ['admin', 'pelanggan'], true) ? $role : 'pelanggan';

$db      = get_db();
$hash    = hash('sha256', $token);
$valid   = false;
$error   = '';
$reset   = null;

if ($token !== '') {
    $now = date('Y-m-d H:i:s');
    $stmt = $db->prepare("SELECT * FROM password_resets
                          WHERE token_hash = ? AND role = ? AND expires_at > ? LIMIT 1");
    $stmt->execute([$hash, $role, $now]);
    $reset = $stmt->fetch();
    $valid = (bool)$reset;
}

if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass    = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if (strlen($pass) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($pass !== $confirm) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        $table = $role === 'admin' ? 'admin' : 'pelanggan';
        $db->prepare("UPDATE $table SET password = ? WHERE email = ?")
           ->execute([password_hash($pass, PASSWORD_DEFAULT), $reset['email']]);

        // Token sekali pakai
        $db->prepare("DELETE FROM password_resets WHERE email = ? AND role = ?")
           ->execute([$reset['email'], $role]);

        header('Location: ' . url('auth/login.php?role=' . $role . '&reset=ok'));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Atur Ulang Password - Percetakan Melati</title>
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
        <i class="bi bi-key-fill"></i>
      </div>
      <h3 class="fw-bold mb-1">Atur Ulang Password</h3>
    </div>

    <?php if (!$valid): ?>
      <div class="alert alert-danger small" role="alert">
        Link tidak valid atau sudah kedaluwarsa. Silakan minta link baru.
      </div>
      <a href="<?= url('auth/forgot_password.php?role=' . $role) ?>" class="btn btn-brand w-100">Minta Link Baru</a>
    <?php else: ?>
      <?php if ($error): ?>
        <div class="alert alert-danger small py-2" role="alert"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">

        <div class="mb-3">
          <label class="form-label small fw-semibold">Password Baru</label>
          <input type="password" name="password" class="form-control" minlength="8" required autocomplete="new-password">
        </div>
        <div class="mb-4">
          <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
          <input type="password" name="password_confirm" class="form-control" minlength="8" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-brand w-100 py-2">
          <i class="bi bi-check2-circle me-2"></i> Simpan Password
        </button>
      </form>
    <?php endif; ?>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>