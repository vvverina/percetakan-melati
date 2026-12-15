<?php
// includes/footer.php
?>
<!-- Footer Publik -->
<footer class="border-top mt-5" style="background-color: var(--bg-surface); border-color: var(--border-color) !important;">
  <div class="container py-5">
    <div class="row g-4">
      <div class="col-lg-4 col-md-6">
        <div class="d-flex align-items-center gap-2 mb-3">
          <div class="sidebar-brand-icon" style="width: 38px; height: 38px; border-radius: 10px;">
            <i class="bi bi-flower1"></i>
          </div>
          <span class="fw-bold fs-5" style="color: var(--text-main);">PERCETAKAN <span style="color: var(--brand-primary);">MELATI</span></span>
        </div>
        <p class="text-muted small pe-lg-3">
          Solusi terdepan cetak digital printing, offset, dan merchandise kustom. Melayani pemesanan <strong>By Request</strong> dengan file desain sendiri maupun <strong>Terima Jadi</strong> dengan template elegan siap pakai.
        </p>
        <div class="d-flex gap-2 mt-3">
          <a href="https://wa.me/082328689881" class="btn btn-sm btn-outline-secondary rounded-circle" style="width: 36px; height: 36px;"><i class="bi bi-whatsapp"></i></a>
          <!-- <a href="#" class="btn btn-sm btn-outline-secondary rounded-circle" style="width: 36px; height: 36px;"><i class="bi bi-instagram"></i></a>
          <a href="#" class="btn btn-sm btn-outline-secondary rounded-circle" style="width: 36px; height: 36px;"><i class="bi bi-facebook"></i></a> -->
          <a href="https://maps.app.goo.gl/rjdvySVWC9KrMBU48" class="btn btn-sm btn-outline-secondary rounded-circle" style="width: 36px; height: 36px;"><i class="bi bi-geo-alt"></i></a>
        </div>
      </div>

      <div class="col-lg-2 col-md-6 col-6">
        <h6 class="fw-bold mb-3">Layanan Kami</h6>
        <ul class="list-unstyled small text-muted d-flex flex-column gap-2 mb-0">
          <li><a href="<?= url('customer/produk_request.php') ?>" class="text-muted">Cetak By Request</a></li>
          <li><a href="<?= url('customer/produk_terima_jadi.php') ?>" class="text-muted">Katalog Terima Jadi</a></li>
          <!-- <li><a href="<?= url('customer/produk_request.php') ?>" class="text-muted">Banner & Spanduk</a></li>
          <li><a href="<?= url('customer/produk_request.php') ?>" class="text-muted">Stiker Cutting Vinyl</a></li>
          <li><a href="<?= url('customer/produk_terima_jadi.php') ?>" class="text-muted">Kartu Nama Bisnis</a></li>
          <li><a href="<?= url('customer/produk_terima_jadi.php') ?>" class="text-muted">Undangan Pernikahan</a></li> -->
        </ul>
      </div>

      <div class="col-lg-3 col-md-6 col-6">
        <h6 class="fw-bold mb-3">Pusat Bantuan</h6>
        <ul class="list-unstyled small text-muted d-flex flex-column gap-2 mb-0">
          <li><a href="<?= url('customer/tracking.php') ?>" class="text-muted"><i class="bi bi-qr-code-scan me-1"></i> Lacak Status Pesanan</a></li>
          <li><a href="<?= url('customer/chat.php') ?>" class="text-muted"><i class="bi bi-chat-left-dots me-1"></i> Live Chat Konsultasi</a></li>
          <li><a href="<?= url('customer/ulasan.php') ?>" class="text-muted"><i class="bi bi-star me-1"></i> Ulasan Pelanggan</a></li>
          <li><a href="<?= url('kontak.php') ?>" class="text-muted"><i class="bi bi-info-circle me-1"></i> Panduan Ukuran & Resolusi</a></li>
          <!-- <li><a href="<?= url('database/seed.php') ?>" class="text-muted"><i class="bi bi-database me-1"></i> Status & Seed Database</a></li> -->
        </ul>
      </div>

      <div class="col-lg-3 col-md-6">
        <h6 class="fw-bold mb-3">Lokasi Percetakan Melati</h6>
        <p class="small text-muted mb-2">
          <i class="bi bi-geo-alt-fill text-brand me-1"></i> <?= APP_ADDRESS ?>
        </p>
        <p class="small text-muted mb-2">
          <i class="bi bi-telephone-fill text-brand me-1"></i> <?= APP_PHONE ?> (WhatsApp)
        </p>
        <p class="small text-muted mb-2">
          <i class="bi bi-clock-fill text-brand me-1"></i> Buka Setiap Hari: 08.00 - 16.00 WIB
        </p>
        <div class="p-2 rounded mt-2 border small" style="background: var(--bg-card); border-color: var(--border-color) !important;">
          <span class="badge bg-success me-1">Siap Ambil di Toko</span>
          <span class="badge bg-primary">Kirim Antar Kurir</span>
        </div>
      </div>
    </div>

    <div class="border-top mt-4 pt-4 d-flex flex-column flex-md-row justify-content-between align-items-center small text-muted">
      <div>&copy; <?= date('Y') ?> <strong>CV. Percetakan Melati</strong>. All rights reserved.</div>
      <!-- <div class="d-flex gap-3 mt-2 mt-md-0">
        <span>Metode Pembayaran: <strong>QRIS</strong> &bull; <strong>BCA</strong> &bull; <strong>BNI</strong> &bull; <strong>Mandiri</strong> &bull; <strong>BRI</strong></span>
      </div> -->
    </div>
  </div>
</footer>

<!-- Toast Notifications Container -->
<div class="toast-container-custom toast-container"></div>

<!-- Bootstrap 5.3.2 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- App Global JS -->
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
