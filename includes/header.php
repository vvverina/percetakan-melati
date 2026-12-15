<?php
// includes/header.php
require_once __DIR__ . '/../config/app.php';

$page_title = $page_title ?? 'Percetakan Melati - Cetak By Request & Terima Jadi';
$active_nav = $active_nav ?? '';
$user = get_current_user_data();
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= clean($page_title) ?></title>
  <meta name="description" content="Sistem Pemesanan By Request dan Terima Jadi di Percetakan Melati. Solusi percetakan modern cepat, berkualitas, dan terpercaya.">

  <!-- Favicon -->
  <link rel="icon" type="image/svg+xml" href="<?= asset('img/logo.svg') ?>">

  <!-- Bootstrap 5.3.2 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

  <!-- Custom Styles -->
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">

  <script>
    window.APP_BASE_URL = "<?= BASE_URL ?>";
  </script>
</head>
<body>

<!-- Navbar Publik -->
<nav class="navbar navbar-expand-lg sticky-top border-bottom" style="background-color: var(--bg-surface); border-color: var(--border-color) !important;">
  <div class="container-fluid px-lg-5 py-1">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url() ?>">
      <!-- <div class="sidebar-brand-icon" style="width: 36px; height: 36px; border-radius: 10px; font-size: 1.1rem;">
        <i class="bi bi-flower1"></i>
      </div> -->
      <div class="sidebar-brand-icon" style="width: 36px; height: 36px; border-radius: 10px; overflow: hidden; background: transparent;">
        <!-- <img src="assets/img/logo_putra_melati.png" alt="Logo Percetakan Melati" -->
             <!-- style="width: 100%; height: 100%; object-fit: contain;"> -->
            <img src="<?= asset('img/logo_putra_melati.png') ?>"
            alt="Logo Percetakan Melati" style="width: 100%; height: 100%; object-fit: contain;">
      </div>
      <div>
        <span class="fw-bold tracking-tight" style="color: var(--text-main);">PERCETAKAN <span style="color: var(--brand-primary);">MELATI</span></span>
      </div>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarMain">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
        <li class="nav-item">
          <a class="nav-link <?= $active_nav === 'beranda' ? 'fw-bold text-brand active' : '' ?>" href="<?= url() ?>"><i class="bi bi-house"></i> Beranda</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $active_nav === 'by_request' ? 'fw-bold text-brand active' : '' ?>" href="<?= url('customer/produk_request.php') ?>">
            <i class="bi bi-palette me-1"></i> Produk By Request
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $active_nav === 'terima_jadi' ? 'fw-bold text-brand active' : '' ?>" href="<?= url('customer/produk_terima_jadi.php') ?>">
            <i class="bi bi-layout-text-window me-1"></i> Produk Terima Jadi
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $active_nav === 'ulasan' ? 'fw-bold text-brand active' : '' ?>" href="<?= url('customer/ulasan.php') ?>">
            <i class="bi bi-star me-1"></i> Ulasan
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $active_nav === 'kontak' ? 'fw-bold text-brand active' : '' ?>" href="<?= url('kontak.php') ?>">Kontak & Lokasi</a>
        </li>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <!-- Dark Mode Switcher -->
        <button type="button" class="btn btn-outline-secondary btn-sm theme-toggle-btn rounded-circle p-2" title="Ganti Mode Gelap/Terang" style="width: 38px; height: 38px;">
          <i class="bi bi-moon-stars-fill theme-toggle-icon"></i>
        </button>

        <!-- Cart Drawer Button -->
        <button type="button" class="btn btn-outline-secondary btn-sm position-relative rounded-pill px-3 py-2" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer" aria-controls="cartDrawer">
          <i class="bi bi-cart3 me-1"></i> Keranjang
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-badge" style="display: none;">0</span>
        </button>

        <?php if (is_admin_logged_in()): ?>
          <a href="<?= url('admin/index.php') ?>" class="btn btn-brand btn-sm">
            <i class="bi bi-speedometer2 me-1"></i> Panel Admin
          </a>
        <?php elseif (is_customer_logged_in()): ?>
          <div class="dropdown">
            <button class="btn btn-brand btn-sm dropdown-toggle rounded-pill px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle me-1"></i> <?= clean($user['nama_lengkap'] ?? 'Akun Saya') ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius: 12px;">
              <li><a class="dropdown-item" href="<?= url('customer/index.php') ?>"><i class="bi bi-grid me-2"></i> Dashboard Pelanggan</a></li>
              <li><a class="dropdown-item" href="<?= url('customer/tracking.php') ?>"><i class="bi bi-geo-alt me-2"></i> Lacak Pesanan</a></li>
              <li><a class="dropdown-item" href="<?= url('customer/chat.php') ?>"><i class="bi bi-chat-dots me-2"></i> Chat Percetakan</a></li>
              <li><a class="dropdown-item" href="<?= url('customer/profil.php') ?>"><i class="bi bi-gear me-2"></i> Pengaturan Profil</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="<?= url('auth/logout.php') ?>"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
            </ul>
          </div>
        <?php else: ?>
          <a href="<?= url('auth/login.php') ?>" class="btn btn-brand-outline btn-sm">Masuk</a>
          <a href="<?= url('auth/register.php') ?>" class="btn btn-brand btn-sm">Daftar</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<!-- Offcanvas Cart Drawer -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="cartDrawer" aria-labelledby="cartDrawerLabel" style="background-color: var(--bg-surface); color: var(--text-main); width: 380px;">
  <div class="offcanvas-header border-bottom">
    <h5 class="offcanvas-title fw-bold" id="cartDrawerLabel"><i class="bi bi-bag-check me-2 text-brand"></i> Keranjang Pesanan</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body d-flex flex-direction-column p-3">
    <div id="cartDrawerItems" class="flex-grow-1 overflow-auto">
      <!-- Generated via JS -->
    </div>
  </div>
  <div class="offcanvas-footer border-top p-3" id="cartDrawerFooter" style="background: var(--bg-card);">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <span class="text-muted small">Total Estimasi:</span>
      <span class="fw-bold fs-5 text-brand" id="cartDrawerTotal">Rp 0</span>
    </div>
    <div class="d-grid gap-2">
      <a href="<?= url('customer/keranjang.php') ?>" class="btn btn-brand">Lanjut ke Checkout <i class="bi bi-arrow-right ms-1"></i></a>
      <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearCart()">Kosongkan Keranjang</button>
    </div>
  </div>
</div>

<!-- Flash Message Toasts (jika ada) -->
<?php $flash = get_flash(); if ($flash): ?>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    showToast("<?= addslashes($flash['message']) ?>", "<?= $flash['type'] ?>");
  });
</script>
<?php endif; ?>

<?php
// Sinkronisasi keranjang: item yang pesanannya sudah LUNAS dihapus dari keranjang
if (is_customer_logged_in() && !empty($_SESSION['pelanggan_id'])) {
    require_once __DIR__ . '/cart_helpers.php';
    $cart_sync = cart_sync_info(get_db(), (int)$_SESSION['pelanggan_id']);
    if (!empty($cart_sync['cart']) && !empty($cart_sync['paid'])):
?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var info = <?= json_encode($cart_sync) ?>;
    var items = JSON.parse(localStorage.getItem('melati_cart') || '[]');
    if (JSON.stringify(items) !== info.cart) return;
    var paid = new Set(info.paid);
    var remaining = items.filter(function (_, i) { return !paid.has(i); });
    if (typeof saveCart === 'function') {
      cartItems = remaining;
      saveCart();
    } else {
      localStorage.setItem('melati_cart', JSON.stringify(remaining));
    }
  });
</script>
<?php endif; } ?>
