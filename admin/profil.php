<?php
// admin/profil.php - Tampilan Profil Admin (Sesuai Gambar 4.56 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$db = get_db();
$admin_id = (int)$_SESSION['admin_id'];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ===== Ubah data profil admin =====
    if (isset($_POST['update_profile'])) {
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $email        = strtolower(trim($_POST['email'] ?? ''));
        $telp         = trim($_POST['telp_admin'] ?? '');

        if ($nama_lengkap === '') {
            $error = 'Nama lengkap tidak boleh kosong!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid!';
        } else {
            $cek = $db->prepare("SELECT COUNT(*) FROM admin WHERE LOWER(email) = ? AND id_admin <> ?");
            $cek->execute([$email, $admin_id]);

            if ((int)$cek->fetchColumn() > 0) {
                $error = 'Email ini sudah dipakai akun lain!';
            } else {
                try {
                    $stmt_up = $db->prepare("UPDATE admin SET nama_lengkap = ?, email = ?, telp_admin = ? WHERE id_admin = ?");
                    $stmt_up->execute([$nama_lengkap, $email, $telp, $admin_id]);
                    $_SESSION['admin_name'] = $nama_lengkap;

                    set_flash('success', 'Data profil admin berhasil diperbarui!');
                    header('Location: ' . url('admin/profil.php'));
                    exit;
                } catch (PDOException $e) {
                    error_log('Gagal memperbarui profil admin: ' . $e->getMessage());
                    $error = 'Data profil gagal disimpan, silakan coba lagi.';
                }
            }
        }

    // ===== Ubah password admin =====
    } elseif (isset($_POST['change_password'])) {
        $pass_lama = $_POST['password_lama'] ?? '';
        $pass_baru = $_POST['password_baru'] ?? '';
        $pass_conf = $_POST['konfirmasi_password'] ?? '';

        $stmt = $db->prepare("SELECT password FROM admin WHERE id_admin = ?");
        $stmt->execute([$admin_id]);
        $hash_lama = $stmt->fetchColumn();

        if (!$hash_lama || !password_verify($pass_lama, $hash_lama)) {
            $error = 'Kata sandi saat ini tidak cocok!';
        } elseif (strlen($pass_baru) < 8) {
            $error = 'Kata sandi baru minimal 8 karakter!';
        } elseif ($pass_baru !== $pass_conf) {
            $error = 'Konfirmasi kata sandi baru tidak sesuai!';
        } else {
            try {
                $stmt_pw = $db->prepare("UPDATE admin SET password = ? WHERE id_admin = ?");
                $stmt_pw->execute([password_hash($pass_baru, PASSWORD_DEFAULT), $admin_id]);

                set_flash('success', 'Kata sandi admin berhasil diperbarui!');
                header('Location: ' . url('admin/profil.php'));
                exit;
            } catch (PDOException $e) {
                error_log('Gagal mengubah password admin: ' . $e->getMessage());
                $error = 'Kata sandi gagal disimpan, silakan coba lagi.';
            }
        }
    }
}

// Ambil data terbaru untuk ditampilkan
$stmt = $db->prepare("SELECT * FROM admin WHERE id_admin = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

$page_title = 'Profil Administrator - Percetakan Melati';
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
  <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
</head>
<body>

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <main class="main-content">
    <?php include __DIR__ . '/../includes/admin_topbar.php'; ?>

    <div class="p-3 p-md-4">
      <div class="mb-4">
        <h4 class="fw-bold mb-1">Pengaturan Akun & Profil Admin</h4>
        <p class="text-muted small mb-0">Kelola identitas pengelola sistem dan keamanan kata sandi</p>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger py-2 small mb-4"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <!-- Layout 2 Kolom Profil Sesuai Gambar 4.56 di PDF -->
      <div class="row g-4 justify-content-center">
        <!-- Kolom Kiri: Avatar & Info -->
        <div class="col-lg-4">
          <div class="card-custom p-4 text-center">
            <div class="sidebar-brand-icon mx-auto mb-3" style="width: 80px; height: 80px; border-radius: 50%; font-size: 2.2rem;">
              <i class="bi bi-person-badge-fill"></i>
            </div>
            <h5 class="fw-bold mb-1"><?= htmlspecialchars($admin['nama_lengkap']) ?></h5>
            <span class="badge badge-soft-primary px-3 py-1 mb-3">Super Administrator</span>

            <ul class="list-group list-group-flush text-start small mt-3">
              <li class="list-group-item d-flex justify-content-between px-0">
                <span class="text-muted">Username:</span>
                <span class="fw-bold">@<?= htmlspecialchars($admin['username']) ?></span>
              </li>
              <li class="list-group-item d-flex justify-content-between px-0">
                <span class="text-muted">Email Resmi:</span>
                <span><?= htmlspecialchars($admin['email']) ?></span>
              </li>
              <li class="list-group-item d-flex justify-content-between px-0">
                <span class="text-muted">WhatsApp:</span>
                <span><?= htmlspecialchars($admin['telp_admin'] ?: '-') ?></span>
              </li>
            </ul>
          </div>
        </div>

        <!-- Kolom Kanan: Form Edit Profil & Form Ubah Password -->
        <div class="col-lg-7">
          <!-- Form Informasi Admin -->
          <div class="card-custom p-4 mb-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">Informasi Admin</h5>
            <form method="POST" action="">
              <div class="mb-3">
                <label class="form-label small fw-bold">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($admin['nama_lengkap']) ?>" required>
              </div>
              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label class="form-label small fw-bold">Alamat Email</label>
                  <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email']) ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-bold">Nomor Telepon / WhatsApp</label>
                  <input type="text" name="telp_admin" class="form-control" value="<?= htmlspecialchars($admin['telp_admin'] ?? '') ?>">
                </div>
              </div>
              <button type="submit" name="update_profile" class="btn btn-brand btn-sm px-3">
                <i class="bi bi-save me-1"></i> Simpan Informasi
              </button>
            </form>
          </div>

          <!-- Form Ubah Password -->
          <div class="card-custom p-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">Ubah Password</h5>
            <form method="POST" action="">
              <div class="mb-3">
                <label class="form-label small fw-bold">Password Saat Ini</label>
                <input type="password" name="password_lama" class="form-control" placeholder="••••••••" required autocomplete="current-password">
              </div>
              <div class="row g-3 mb-4">
                <div class="col-md-6">
                  <label class="form-label small fw-bold">Password Baru</label>
                  <input type="password" name="password_baru" class="form-control" placeholder="Minimal 8 karakter" minlength="8" required autocomplete="new-password">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-bold">Konfirmasi Password Baru</label>
                  <input type="password" name="konfirmasi_password" class="form-control" placeholder="Ulangi password baru" minlength="8" required autocomplete="new-password">
                </div>
              </div>
              <button type="submit" name="change_password" class="btn btn-brand btn-sm px-4">
                <i class="bi bi-shield-check me-1"></i> Simpan Password Baru
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<div class="toast-container-custom toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>