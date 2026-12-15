<?php
// auth/logout.php
// Konfirmasi keluar + pembersihan session dan redirect keluar

require_once __DIR__ . '/../config/app.php';

// Jaring pengaman di sisi server: jika dibuka tanpa konfirmasi
// (mis. JavaScript tidak termuat), tampilkan halaman konfirmasi dulu.
if (($_GET['confirm'] ?? '') !== '1') {
    $role = $_SESSION['role'] ?? '';
    if ($role === 'admin') {
        $kembali = url('admin/index.php');
    } elseif ($role === 'pelanggan') {
        $kembali = url('customer/index.php');
    } else {
        // Tidak sedang login: tidak perlu konfirmasi
        header('Location: ' . url('auth/login.php'));
        exit;
    }
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Konfirmasi Keluar - <?= APP_NAME ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height: 100vh;">
  <div class="card shadow-sm border-0 text-center" style="max-width: 340px; border-radius: 16px;">
    <div class="card-body p-4">
      <div class="text-danger mb-2" style="font-size: 2.5rem;"><i class="bi bi-box-arrow-right"></i></div>
      <h5 class="fw-bold mb-2">Konfirmasi Keluar</h5>
      <p class="text-muted small mb-4">Apakah Anda yakin akan keluar dari sistem?</p>
      <div class="d-flex justify-content-center gap-2">
        <a href="<?= $kembali ?>" class="btn btn-outline-secondary btn-sm px-3">Batal</a>
        <a href="<?= url('auth/logout.php?confirm=1') ?>" class="btn btn-danger btn-sm px-3">Ya, Keluar</a>
      </div>
    </div>
  </div>
</body>
</html>
    <?php
    exit;
}

session_unset();
session_destroy();

session_start();
set_flash('info', 'Anda telah berhasil keluar dari akun.');
header('Location: ' . url('auth/login.php'));
exit;
