<?php
// customer/profil.php - Mengelola Profil Pelanggan

require_once __DIR__ . '/../includes/auth_check.php';
require_customer();

$db = get_db();
$pelanggan_id = (int)$_SESSION['pelanggan_id'];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ===== Ubah data profil =====
    if (isset($_POST['update_profile'])) {
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $email        = strtolower(trim($_POST['email'] ?? ''));
        $telp         = preg_replace('/[\s\-\.\(\)]/', '', $_POST['telp_pelanggan'] ?? '');
        $telp         = preg_replace('/^(\+62|62)/', '0', $telp);
        $alamat       = trim($_POST['alamat'] ?? '');

        if ($nama_lengkap === '') {
            $error = 'Nama lengkap tidak boleh kosong!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid!';
        } elseif (!preg_match('/^08[0-9]{9,11}$/', $telp)) {
            $error = 'Nomor HP tidak valid! Gunakan 11-13 digit angka dan diawali 08.';
        } else {
            // Pastikan email tidak dipakai pelanggan lain
            $cek = $db->prepare("SELECT COUNT(*) FROM pelanggan WHERE LOWER(email) = ? AND id_pelanggan <> ?");
            $cek->execute([$email, $pelanggan_id]);

            if ((int)$cek->fetchColumn() > 0) {
                $error = 'Email ini sudah dipakai akun lain!';
            } else {
                try {
                    $stmt_up = $db->prepare("UPDATE pelanggan SET nama_lengkap = ?, email = ?, telp_pelanggan = ?, alamat = ? WHERE id_pelanggan = ?");
                    $stmt_up->execute([$nama_lengkap, $email, $telp, $alamat, $pelanggan_id]);
                    $_SESSION['pelanggan_name'] = $nama_lengkap;

                    set_flash('success', 'Data profil Anda berhasil diperbarui!');
                    header('Location: ' . url('customer/profil.php'));
                    exit;
                } catch (PDOException $e) {
                    error_log('Gagal memperbarui profil pelanggan: ' . $e->getMessage());
                    $error = 'Data profil gagal disimpan, silakan coba lagi.';
                }
            }
        }

    // ===== Ubah kata sandi =====
    } elseif (isset($_POST['change_password'])) {
        $pass_lama = $_POST['password_lama'] ?? '';
        $pass_baru = $_POST['password_baru'] ?? '';
        $pass_conf = $_POST['konfirmasi_password'] ?? '';

        $stmt = $db->prepare("SELECT password FROM pelanggan WHERE id_pelanggan = ?");
        $stmt->execute([$pelanggan_id]);
        $hash_lama = $stmt->fetchColumn();

        if (!$hash_lama || !password_verify($pass_lama, $hash_lama)) {
            $error = 'Kata sandi saat ini tidak cocok!';
        } elseif (strlen($pass_baru) < 8) {
            $error = 'Kata sandi baru minimal 8 karakter!';
        } elseif ($pass_baru !== $pass_conf) {
            $error = 'Konfirmasi kata sandi baru tidak sama!';
        } else {
            try {
                $stmt_pw = $db->prepare("UPDATE pelanggan SET password = ? WHERE id_pelanggan = ?");
                $stmt_pw->execute([password_hash($pass_baru, PASSWORD_DEFAULT), $pelanggan_id]);

                set_flash('success', 'Kata sandi Anda berhasil diperbarui!');
                header('Location: ' . url('customer/profil.php'));
                exit;
            } catch (PDOException $e) {
                error_log('Gagal mengubah password pelanggan: ' . $e->getMessage());
                $error = 'Kata sandi gagal disimpan, silakan coba lagi.';
            }
        }
    }
}

// Ambil data terbaru untuk ditampilkan
$stmt = $db->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
$stmt->execute([$pelanggan_id]);
$pelanggan = $stmt->fetch();

$page_title = 'Profil Saya - Percetakan Melati';
$active_nav = 'profil';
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
  <?php include __DIR__ . '/../includes/customer_sidebar.php'; ?>

  <main class="main-content">
    <?php include __DIR__ . '/../includes/customer_topbar.php'; ?>

<div class="container py-4 py-md-5">
  <div class="mx-auto" style="max-width: 820px;">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= url('customer/index.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item active">Profil Pelanggan</li>
      </ol>
    </nav>

    <div class="mb-4">
      <h3 class="fw-bold mb-1"><i class="bi bi-person-circle text-brand me-1"></i> Pengaturan Profil Pelanggan</h3>
      <p class="text-muted small">Perbarui data diri, nomor WhatsApp untuk notifikasi resi, alamat pengiriman, dan kata sandi akun</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger py-2 small mb-4"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="row g-4">
      <!-- Kolom Kiri: Profil Overview Card -->
      <div class="col-md-4">
        <div class="card-custom p-4 text-center">
          <div class="sidebar-brand-icon mx-auto mb-3" style="width: 80px; height: 80px; border-radius: 50%; font-size: 2.2rem; background: linear-gradient(135deg, #10B981, #059669);">
            <i class="bi bi-person-fill"></i>
          </div>
          <h5 class="fw-bold mb-1"><?= htmlspecialchars($pelanggan['nama_lengkap']) ?></h5>
          <span class="badge badge-soft-success px-3 py-1 mb-3">Pelanggan Terverifikasi</span>

          <ul class="list-group list-group-flush text-start small mt-2">
            <li class="list-group-item d-flex justify-content-between px-0">
              <span class="text-muted">Username:</span>
              <span class="fw-bold">@<?= htmlspecialchars($pelanggan['username']) ?></span>
            </li>
            <li class="list-group-item d-flex justify-content-between px-0">
              <span class="text-muted">Email:</span>
              <span><?= htmlspecialchars($pelanggan['email']) ?></span>
            </li>
            <li class="list-group-item d-flex justify-content-between px-0">
              <span class="text-muted">WhatsApp:</span>
              <span class="text-success fw-bold"><?= htmlspecialchars($pelanggan['telp_pelanggan'] ?: '-') ?></span>
            </li>
          </ul>
        </div>
      </div>

      <!-- Kolom Kanan: Form Edit & Ubah Sandi -->
      <div class="col-md-8">
        <!-- Form Data Diri -->
        <div class="card-custom p-4 mb-4">
          <h5 class="fw-bold mb-3 pb-2 border-bottom">Informasi Kontak & Pengiriman</h5>
          <form method="POST" action="">
            <div class="mb-3">
              <label class="form-label small fw-bold">Nama Lengkap</label>
              <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($pelanggan['nama_lengkap']) ?>" required>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-sm-6">
                <label class="form-label small fw-bold">Alamat Email</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($pelanggan['email']) ?>" required>
              </div>
              <div class="col-sm-6">
                <label class="form-label small fw-bold">Nomor WhatsApp / HP</label>
                <input type="tel" name="telp_pelanggan" class="form-control" value="<?= htmlspecialchars($pelanggan['telp_pelanggan'] ?? '') ?>"
                       inputmode="numeric" maxlength="16" placeholder="0812xxxxxxxx" required>
                <div class="form-text">11-13 digit, diawali 08.</div>
              </div>
            </div>

            <div class="mb-4">
              <label class="form-label small fw-bold">Alamat Lengkap Pengiriman Default</label>
              <textarea name="alamat" class="form-control" rows="3" placeholder="Alamat rumah atau kantor untuk pengiriman pesanan"><?= htmlspecialchars($pelanggan['alamat'] ?? '') ?></textarea>
            </div>

            <button type="submit" name="update_profile" class="btn btn-brand btn-sm px-4">
              <i class="bi bi-save me-1"></i> Simpan Informasi
            </button>
          </form>
        </div>

        <!-- Form Ubah Password -->
        <div class="card-custom p-4">
          <h5 class="fw-bold mb-3 pb-2 border-bottom">Ubah Kata Sandi</h5>
          <form method="POST" action="">
            <div class="mb-3">
              <label class="form-label small fw-bold">Kata Sandi Saat Ini</label>
              <input type="password" name="password_lama" class="form-control" placeholder="••••••••" required autocomplete="current-password">
            </div>

            <div class="row g-3 mb-4">
              <div class="col-sm-6">
                <label class="form-label small fw-bold">Kata Sandi Baru</label>
                <input type="password" name="password_baru" class="form-control" placeholder="Minimal 8 karakter" minlength="8" required autocomplete="new-password">
              </div>
              <div class="col-sm-6">
                <label class="form-label small fw-bold">Konfirmasi Sandi Baru</label>
                <input type="password" name="konfirmasi_password" class="form-control" placeholder="Ulangi sandi baru" minlength="8" required autocomplete="new-password">
              </div>
            </div>

            <button type="submit" name="change_password" class="btn btn-brand btn-sm px-4">
              <i class="bi bi-shield-check me-1"></i> Simpan Kata Sandi
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>