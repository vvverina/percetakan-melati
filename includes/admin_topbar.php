<?php
// includes/admin_topbar.php
$admin_user = get_current_user_data() ?? ['nama_lengkap' => 'Administrator Melati', 'email' => 'admin@melati.com'];
?>
<!-- Admin Topbar Header -->
<header class="app-topbar">
  <div class="topbar-left">
    <button type="button" class="topbar-toggle-btn" id="sidebarToggleBtn" title="Buka/Tutup Menu">
      <i class="bi bi-list"></i>
    </button>
    <div class="d-none d-md-block">
      <h5 class="mb-0 fw-bold"><?= $page_title ?? 'Panel Administrasi' ?></h5>
      <span class="text-muted small">Kelola operasional dan pesanan Percetakan Melati</span>
    </div>
  </div>

  <div class="topbar-right">
    <!-- Status DB Badge -->
    <!-- <span class="badge <?= DB_DRIVER === 'mysql' ? 'bg-success' : 'bg-info' ?>-subtle text-<?= DB_DRIVER === 'mysql' ? 'success' : 'info' ?> border border-<?= DB_DRIVER === 'mysql' ? 'success' : 'info' ?>-subtle rounded-pill px-3 py-1 small d-none d-sm-inline-flex align-items-center gap-1">
      <i class="bi bi-database"></i> DB: <?= strtoupper(DB_DRIVER) ?>
    </span> -->

    <!-- Dark Mode Toggle Button -->
    <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle theme-toggle-btn" title="Ganti Mode Gelap/Terang" style="width: 38px; height: 38px;">
      <i class="bi bi-moon-stars-fill theme-toggle-icon"></i>
    </button>

    <!-- Admin User Dropdown -->
    <div class="dropdown">
      <button class="user-avatar-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <div class="sidebar-brand-icon" style="width: 36px; height: 36px; border-radius: 50%; font-size: 1rem;">
          <i class="bi bi-person-fill"></i>
        </div>
        <div class="text-start d-none d-md-block user-info">
          <div class="fw-bold small mb-0"><?= clean($admin_user['nama_lengkap']) ?></div>
          <div class="text-muted" style="font-size: 0.72rem;">Admin</div>
        </div>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius: 12px; min-width: 200px;">
        <li class="px-3 py-2 border-bottom">
          <div class="fw-bold small"><?= clean($admin_user['nama_lengkap']) ?></div>
          <div class="text-muted" style="font-size: 0.75rem;"><?= clean($admin_user['email']) ?></div>
        </li>
        <li><a class="dropdown-item py-2" href="<?= url('admin/profil.php') ?>"><i class="bi bi-person-gear me-2"></i> Edit Profil</a></li>
        <li><a class="dropdown-item py-2" href="<?= url('admin/chat.php') ?>"><i class="bi bi-chat-dots me-2"></i> Chat Pelanggan</a></li>
        <!-- <li><a class="dropdown-item py-2" href="<?= url() ?>" target="_blank"><i class="bi bi-globe me-2"></i> Lihat Halaman Toko</a></li> -->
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
<?php include __DIR__ . '/wa_notif_banner.php'; ?>
