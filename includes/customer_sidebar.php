<?php
// includes/customer_sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);

// Halaman yang termasuk dalam grup Katalog Produk
$katalog_pages = [
    'katalog.php', 'pilih_layanan.php',
    'produk_request.php', 'order_request.php', 'order_banner_req.php',
    'produk_terima_jadi.php', 'template_pilih.php', 'order_terima_jadi.php', 'order_banner_jadi.php',
];
?>
<!-- Sidebar Backdrop for Mobile -->
<div class="sidebar-backdrop"></div>

<!-- Pelanggan Sidebar -->
<aside class="app-sidebar">
  <div class="sidebar-header">
    <a href="<?= url('customer/index.php') ?>" class="sidebar-brand">
      <div class="sidebar-brand-icon" style="width: 36px; height: 36px; border-radius: 10px; overflow: hidden; background: transparent;">
        <img src="../assets/img/logo_putra_melati.png" alt="Logo Percetakan Melati"
             style="width: 100%; height: 100%; object-fit: contain;">
      </div>
      <div>
        <div style="font-size: 0.95rem; font-weight: 800; line-height: 1.1;">PERCETAKAN</div>
        <div style="font-size: 0.85rem; font-weight: 700; color: var(--brand-primary);">MELATI</div>
      </div>
    </a>
  </div>

  <ul class="sidebar-menu">
    <li class="sidebar-heading">Menu Pelanggan</li>
    <li class="sidebar-item <?= $current_page === 'index.php' ? 'active' : '' ?>">
      <a href="<?= url('customer/index.php') ?>" class="sidebar-link">
        <i class="bi bi-grid-fill"></i>
        <span>Dashboard Saya</span>
      </a>
    </li>

    <li class="sidebar-heading">Layanan Cetak</li>
    <li class="sidebar-item <?= in_array($current_page, $katalog_pages) ? 'active' : '' ?>">
      <a href="<?= url('customer/katalog.php') ?>" class="sidebar-link">
        <i class="bi bi-collection-fill"></i>
        <span>Produk</span>
      </a>
    </li>

    <li class="sidebar-heading">Status Pesanan</li>
    <!-- <li class="sidebar-item <?= in_array($current_page, ['keranjang.php', 'checkout.php', 'pembayaran.php']) ? 'active' : '' ?>">
      <a href="<?= url('customer/keranjang.php') ?>" class="sidebar-link">
        <i class="bi bi-cart3"></i>
        <span>Transaksi Pembayaran</span>
        <span class="badge rounded-pill bg-danger ms-auto cart-badge" style="display: none;">0</span>
      </a>
    </li> -->
    <li class="sidebar-item <?= in_array($current_page, ['tracking.php', 'pesanan_detail.php', 'nota.php']) ? 'active' : '' ?>">
      <a href="<?= url('customer/tracking.php') ?>" class="sidebar-link">
        <i class="bi bi-geo-alt-fill"></i>
        <span>Cek Status Pesanan</span>
      </a>
    </li>

    <li class="sidebar-heading">Interaksi & Bantuan</li>
    <li class="sidebar-item <?= $current_page === 'chat.php' ? 'active' : '' ?>">
      <a href="<?= url('customer/chat.php') ?>" class="sidebar-link">
        <i class="bi bi-chat-dots-fill"></i>
        <span>Chat Percetakan</span>
      </a>
    </li>
    <li class="sidebar-item <?= $current_page === 'ulasan.php' ? 'active' : '' ?>">
      <a href="<?= url('customer/ulasan.php') ?>" class="sidebar-link">
        <i class="bi bi-star-fill"></i>
        <span>Ulasan</span>
      </a>
    </li>

    <li class="sidebar-heading">Akun</li>
    <li class="sidebar-item <?= $current_page === 'profil.php' ? 'active' : '' ?>">
      <a href="<?= url('customer/profil.php') ?>" class="sidebar-link">
        <i class="bi bi-person-circle"></i>
        <span>Profil Saya</span>
      </a>
    </li>
    <!-- <li class="sidebar-item">
      <a href="<?= url() ?>" target="_blank" class="sidebar-link">
        <i class="bi bi-house-door"></i>
        <span>Halaman Utama</span>
      </a>
    </li> -->
  </ul>

  <div class="sidebar-footer">
    <a href="<?= url('auth/logout.php') ?>" class="btn btn-outline-danger w-100 btn-sm d-flex align-items-center justify-content-center gap-2">
      <i class="bi bi-box-arrow-left"></i>
      <span>Keluar (Logout)</span>
    </a>
  </div>
</aside>