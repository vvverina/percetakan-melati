<?php
// includes/customer_topbar.php
$customer_user = get_current_user_data() ?? ['nama_lengkap' => 'Pelanggan Melati', 'email' => 'pelanggan@gmail.com'];
?>
<!-- Customer Topbar Header -->
<header class="app-topbar">
  <div class="topbar-left">
    <button type="button" class="topbar-toggle-btn" id="sidebarToggleBtn" title="Buka/Tutup Menu">
      <i class="bi bi-list"></i>
    </button>
    <div class="d-none d-md-block">
      <h5 class="mb-0 fw-bold"><?= $page_title ?? 'Dashboard Pelanggan' ?></h5>
      <span class="text-muted small">Percetakan Melati &bull; Layanan Cetak By Request & Terima Jadi</span>
    </div>
  </div>

  <div class="topbar-right">
    <!-- Shortcut Keranjang -->
    <a href="<?= url('customer/keranjang.php') ?>" class="btn btn-outline-secondary btn-sm position-relative rounded-pill px-3 py-1 d-flex align-items-center gap-1">
      <i class="bi bi-cart3"></i>
      <span class="d-none d-sm-inline">Keranjang</span>
      <span class="badge rounded-pill bg-danger cart-badge" style="display: none;">0</span>
    </a>

    <!-- Dark Mode Toggle Button -->
    <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle theme-toggle-btn" title="Ganti Mode Gelap/Terang" style="width: 38px; height: 38px;">
      <i class="bi bi-moon-stars-fill theme-toggle-icon"></i>
    </button>

    <!-- Customer User Dropdown -->
    <div class="dropdown">
      <button class="user-avatar-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <div class="sidebar-brand-icon" style="width: 36px; height: 36px; border-radius: 50%; font-size: 1rem; background: linear-gradient(135deg, #10B981, #059669);">
          <i class="bi bi-person-fill"></i>
        </div>
        <div class="text-start d-none d-md-block user-info">
          <div class="fw-bold small mb-0"><?= clean($customer_user['nama_lengkap']) ?></div>
          <div class="text-muted" style="font-size: 0.72rem;">Pelanggan</div>
        </div>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius: 12px; min-width: 200px;">
        <li class="px-3 py-2 border-bottom">
          <div class="fw-bold small"><?= clean($customer_user['nama_lengkap']) ?></div>
          <div class="text-muted" style="font-size: 0.75rem;"><?= clean($customer_user['email']) ?></div>
        </li>
        <li><a class="dropdown-item py-2" href="<?= url('customer/profil.php') ?>"><i class="bi bi-person-circle me-2"></i> Profil & Alamat</a></li>
        <li><a class="dropdown-item py-2" href="<?= url('customer/tracking.php') ?>"><i class="bi bi-geo-alt me-2"></i> Lacak Pesanan</a></li>
        <li><a class="dropdown-item py-2" href="<?= url('customer/chat.php') ?>"><i class="bi bi-chat-dots me-2"></i> Chat Percetakan</a></li>
        <li><hr class="dropdown-divider my-1"></li>
        <li><a class="dropdown-item py-2 text-danger" href="<?= url('auth/logout.php') ?>"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
      </ul>
    </div>
  </div>
</header>
<?php $flash = get_flash(); if ($flash): ?>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    if (typeof showToast === 'function') {
      showToast("<?= addslashes($flash['message']) ?>", "<?= $flash['type'] ?>");
    }
  });
</script>
<?php endif; ?>

<?php
// Sinkronisasi keranjang: item yang pesanannya sudah LUNAS dihapus dari keranjang
if (!empty($_SESSION['pelanggan_id'])) {
    require_once __DIR__ . '/cart_helpers.php';
    $cart_sync = cart_sync_info(get_db(), (int)$_SESSION['pelanggan_id']);
    if (!empty($cart_sync['cart']) && !empty($cart_sync['paid'])):
?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var info = <?= json_encode($cart_sync) ?>;
    var items = JSON.parse(localStorage.getItem('melati_cart') || '[]');
    // Hanya jika isi keranjang masih sama dengan saat checkout
    if (JSON.stringify(items) !== info.cart) return;
    var paid = new Set(info.paid);
    cartItems = items.filter(function (_, i) { return !paid.has(i); });
    saveCart();
  });
</script>
<?php endif; } ?>