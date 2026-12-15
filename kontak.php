<?php
// kontak.php - Halaman Kontak & Lokasi Gerai Percetakan Melati

require_once __DIR__ . '/config/app.php';

$page_title = 'Kontak & Lokasi Gerai - Percetakan Melati';
$active_nav = 'kontak';

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4 py-md-5">
  <div class="text-center mx-auto mb-5" style="max-width: 680px;">
    <!-- <span class="badge badge-soft-primary px-3 py-1 mb-2">Informasi Toko Fisik & Layanan</span> -->
    <h2 class="fw-bold mb-2">Kontak & Lokasi  Percetakan Melati</h2>
    <!-- <p class="text-muted small">Kunjungi gerai fisik kami untuk melihat sampel bahan cetak atau hubungi tim customer support kami secara online.</p> -->
  </div>

  <div class="row g-4 mb-5">
    <!-- Kolom Kiri: Info Toko -->
    <div class="col-lg-5">
      <div class="card-custom p-4 p-md-5 h-100">
        <h4 class="fw-bold mb-4">Informasi Operasional</h4>

        <div class="d-flex align-items-start gap-3 mb-4">
          <div class="sidebar-brand-icon flex-shrink-0" style="width: 44px; height: 44px; border-radius: 12px;">
            <i class="bi bi-geo-alt-fill"></i>
          </div>
          <div>
            <h6 class="fw-bold mb-1">Alamat Gerai Pusat</h6>
            <p class="text-muted small mb-0"><?= APP_ADDRESS ?></p>
          </div>
        </div>

        <div class="d-flex align-items-start gap-3 mb-4">
          <div class="sidebar-brand-icon flex-shrink-0" style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #10B981, #059669);">
            <i class="bi bi-whatsapp"></i>
          </div>
          <div>
            <h6 class="fw-bold mb-1">Layanan WhatsApp & Telepon</h6>
            <p class="text-muted small mb-1"><?= APP_PHONE ?></p>
            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', APP_PHONE) ?>" target="_blank" class="btn btn-outline-success btn-sm">
              <i class="bi bi-chat-text me-1"></i> Buka Chat WhatsApp
            </a>
          </div>
        </div>

        <div class="d-flex align-items-start gap-3 mb-4">
          <div class="sidebar-brand-icon flex-shrink-0" style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #0284C7, #0369A1);">
            <i class="bi bi-clock-fill"></i>
          </div>
          <div>
            <h6 class="fw-bold mb-1">Jam Buka Percetakan</h6>
            <p class="text-muted small mb-0">Senin - Sabtu: 08.00 - 16.00 WIB<br>Minggu / Tanggal Merah: Libur</p>
          </div>
        </div>

        <div class="p-3 rounded border bg-light mt-auto small text-muted">
          <i class="bi bi-info-circle-fill text-brand me-1"></i>
          Pesanan online via sistem website tetap dapat diinput 24 jam setiap hari.
        </div>
      </div>
    </div>

    <!-- Kolom Kanan: Panduan File & Kirim Pesan -->
    <div class="col-lg-7">
      <div class="card-custom p-4 p-md-5 h-100">
        <h4 class="fw-bold mb-3">Panduan Persiapan File Siap Cetak</h4>
        <p class="text-muted small mb-4">Agar hasil cetak Anda maksimal dan tidak pecah, pastikan berkas desain Anda memenuhi kriteria teknis berikut:</p>

        <div class="row g-3 mb-4">
          <div class="col-sm-6">
            <div class="p-3 rounded border bg-light">
              <div class="fw-bold text-dark small mb-1"><i class="bi bi-palette text-primary me-1"></i> Mode Warna CMYK</div>
              <p class="text-muted small mb-0" style="font-size: 0.78rem;">Gunakan format profil warna CMYK (bukan RGB) agar warna hasil cetakan mesin sama dengan layar.</p>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="p-3 rounded border bg-light">
              <div class="fw-bold text-dark small mb-1"><i class="bi bi-aspect-ratio text-success me-1"></i> Resolusi Minimal 300 DPI</div>
              <p class="text-muted small mb-0" style="font-size: 0.78rem;">Untuk kartu nama, brosur, & undangan wajib 300 DPI. Untuk banner outdoor minimal 100-150 DPI.</p>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="p-3 rounded border bg-light">
              <div class="fw-bold text-dark small mb-1"><i class="bi bi-scissors text-danger me-1"></i> Jarak Bleed & Margin 2-3mm</div>
              <p class="text-muted small mb-0" style="font-size: 0.78rem;">Sisakan ruang potong keliling minimal 2mm agar teks atau logo tidak terpotong pisau potong.</p>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="p-3 rounded border bg-light">
              <div class="fw-bold text-dark small mb-1"><i class="bi bi-fonts text-warning me-1"></i> Convert All Text / Curves</div>
              <p class="text-muted small mb-0" style="font-size: 0.78rem;">Ubah font menjadi vector / curves di CorelDraw atau Illustrator agar font tidak missing.</p>
            </div>
          </div>
        </div>

        <div class="p-3 rounded border text-center" style="background: var(--bg-surface);">
          <div class="fw-bold text-dark mb-1">Butuh Bantuan Desain atau Pengecekan File?</div>
          <p class="text-muted small mb-3">Operator desainer kami siap membantu meninjau file desain Anda secara cuma-cuma.</p>
          <a href="<?= url('customer/chat.php') ?>" class="btn btn-brand btn-sm px-4">
            <i class="bi bi-chat-dots-fill me-1"></i> Mulai Live Chat Sekarang
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
