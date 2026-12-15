<?php
// includes/admin_sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar Backdrop for Mobile -->
<div class="sidebar-backdrop"></div>

<!-- Admin Sidebar -->
<aside class="app-sidebar">
  <div class="sidebar-header">
    <a href="<?= url('admin/index.php') ?>" class="sidebar-brand">
      <!-- <div class="sidebar-brand-icon">
        <i class="bi bi-printer-fill"></i>
      </div> -->
      <div class="sidebar-brand-icon" style="width: 36px; height: 36px; border-radius: 10px; overflow: hidden; background: transparent;">
        <img src="../assets/img/logo_putra_melati.png" alt="Logo Percetakan Melati"
             style="width: 100%; height: 100%; object-fit: contain;">
      </div>
      <div>
        <div style="font-size: 0.90rem; font-weight: 800; line-height: 1.1;">PERCETAKAN MELATI</div>
        <div style="font-size: 0.80rem; font-weight: 700; color: var(--brand-primary);">ADMIN</div>
      </div>
    </a>
  </div>

  <ul class="sidebar-menu">
    <li class="sidebar-heading">Menu Utama</li>
    <li class="sidebar-item <?= $current_page === 'index.php' ? 'active' : '' ?>">
      <a href="<?= url('admin/index.php') ?>" class="sidebar-link">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard</span>
      </a>
    </li>

    <li class="sidebar-heading">Katalog Produk</li>
    <li class="sidebar-item <?= in_array($current_page, ['produk.php', 'produk_edit.php']) ? 'active' : '' ?>">
      <a href="<?= url('admin/produk.php') ?>" class="sidebar-link">
        <i class="bi bi-collection-fill"></i>
        <span>Data Produk</span>
      </a>
    </li>
    <!-- <li class="sidebar-item <?= $current_page === 'produk_tambah.php' ? 'active' : '' ?>">
      <a href="<?= url('admin/produk_tambah.php') ?>" class="sidebar-link">
        <i class="bi bi-plus-square"></i>
        <span>Tambah Produk</span>
      </a>
    </li> -->

    <li class="sidebar-heading">Pesanan & Transaksi</li>
    <li class="sidebar-item <?= in_array($current_page, ['pesanan.php', 'pesanan_detail.php']) ? 'active' : '' ?>">
      <a href="<?= url('admin/pesanan.php') ?>" class="sidebar-link">
        <i class="bi bi-bag-check-fill"></i>
        <span>Kelola Pesanan</span>
      </a>
    </li>
    <li class="sidebar-item <?= $current_page === 'riwayat_transaksi.php' ? 'active' : '' ?>">
      <a href="<?= url('admin/riwayat_transaksi.php') ?>" class="sidebar-link">
        <i class="bi bi-receipt"></i>
        <span>Riwayat Transaksi</span>
      </a>
    </li>
    <li class="sidebar-item <?= $current_page === 'laporan_keuangan.php' ? 'active' : '' ?>">
      <a href="<?= url('admin/laporan_keuangan.php') ?>" class="sidebar-link">
        <i class="bi bi-cash-stack"></i>
        <span>Laporan Keuangan</span>
      </a>
    </li>
    <!-- <li class="sidebar-item <?= $current_page === 'ongkir.php' ? 'active' : '' ?>">
      <a href="<?= url('admin/ongkir.php') ?>" class="sidebar-link">
        <i class="bi bi-truck"></i>
        <span>Tarif Ongkir</span>
      </a>
    </li> -->

    <li class="sidebar-heading">Pelanggan & Interaksi</li>
    <li class="sidebar-item <?= $current_page === 'pelanggan.php' ? 'active' : '' ?>">
      <a href="<?= url('admin/pelanggan.php') ?>" class="sidebar-link">
        <i class="bi bi-people-fill"></i>
        <span>Data Pelanggan</span>
      </a>
    </li>
    <li class="sidebar-item <?= $current_page === 'chat.php' ? 'active' : '' ?>">
      <a href="<?= url('admin/chat.php') ?>" class="sidebar-link">
        <i class="bi bi-chat-dots-fill"></i>
        <span>Pesan Pelanggan</span>
      </a>
    </li>
    <li class="sidebar-item <?= $current_page === 'ulasan.php' ? 'active' : '' ?>">
      <a href="<?= url('admin/ulasan.php') ?>" class="sidebar-link">
        <i class="bi bi-star-fill"></i>
        <span>Kelola Ulasan</span>
      </a>
    </li>

    <li class="sidebar-heading">Pengaturan</li>
    <li class="sidebar-item <?= $current_page === 'profil.php' ? 'active' : '' ?>">
      <a href="<?= url('admin/profil.php') ?>" class="sidebar-link">
        <i class="bi bi-person-fill-gear"></i>
        <span>Profil Admin</span>
      </a>
    </li>
    <!-- <li class="sidebar-item">
      <a href="<?= url() ?>" target="_blank" class="sidebar-link">
        <i class="bi bi-box-arrow-up-right"></i>
        <span>Lihat Web Publik</span>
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
