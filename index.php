<?php
// index.php - Landing Page Utama Percetakan Melati

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/produk_helpers.php';

$db = get_db();

// Ambil produk unggulan (semua produk bisa dipesan By Request & Terima Jadi)
$produk_unggulan = $db->query("SELECT * FROM produk WHERE is_active = 1 ORDER BY id_produk ASC LIMIT 6")->fetchAll();

// Ambil 3 ulasan terbaik
$top_reviews = $db->query("
    SELECT u.*, pel.nama_lengkap AS nama_pelanggan, pr.nama_produk 
    FROM ulasan u
    JOIN pelanggan pel ON u.id_pelanggan = pel.id_pelanggan
    JOIN produk pr ON u.id_produk = pr.id_produk
    WHERE u.rating >= 4
    ORDER BY u.id_ulasan DESC
    LIMIT 3
")->fetchAll();

$page_title = 'Percetakan Melati - Sistem Pemesanan By Request & Terima Jadi';
$active_nav = 'beranda';

include __DIR__ . '/includes/header_landing_page.php';
?>

<!-- Hero Section -->
<section class="py-5" style="background: linear-gradient(180deg, var(--bg-surface) 0%, var(--bg-primary) 100%);">
  <div class="container py-lg-4">
    <div class="row align-items-center g-5">
      <div class="col-lg-12">
        <!-- <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill border small mb-3" style="background: var(--bg-surface); border-color: var(--border-color) !important;">
          <span class="badge bg-danger rounded-pill">Baru</span>
          <span class="text-muted">Sistem Pemesanan Online Percetakan Melati</span>
        </div> -->

        <h1 class="display-4 fw-bold mb-3" style="line-height: 1.15; letter-spacing: -0.03em;">
          Solusi Cetak Berkualitas: <br>
          <span style="color: var(--brand-primary);">By Request</span> &amp; <span class="text-success">Terima Jadi</span> Cepat Siap.
        </h1>

        <p class="lead text-muted mb-4" style="font-size: 1.1rem; line-height: 1.6;">
          Punya file desain sendiri? Pilih jalur <strong>By Request</strong>. Butuh cepat tanpa ribet desainer? Pilih jalur <strong>Terima Jadi</strong> dengan puluhan template siap cetak.
        </p>

        <!-- <div class="d-flex flex-wrap gap-3 mb-4">
          <a href="<?= url('customer/produk_request.php') ?>" class="btn btn-brand btn-lg px-4 py-3 shadow-sm d-flex align-items-center gap-2">
            <i class="bi bi-palette-fill"></i> Pesan By Request
          </a>
          <a href="<?= url('customer/produk_terima_jadi.php') ?>" class="btn btn-brand-outline btn-lg px-4 py-3 d-flex align-items-center gap-2">
            <i class="bi bi-layout-text-window"></i> Katalog Terima Jadi
          </a>
        </div> -->

        <!-- Trust Badges -->
        <div class="row g-3 pt-3 border-top">
          <div class="col-sm-4 col-6">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-patch-check-fill text-success fs-5"></i>
              <span class="small text-muted fw-semibold">Kualitas Terjamin</span>
            </div>
          </div>
          <div class="col-sm-4 col-6">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-lightning-charge-fill text-warning fs-5"></i>
              <span class="small text-muted fw-semibold">Bisa Jadi Dalam 1 Hari</span>
            </div>
          </div>
          <div class="col-sm-4 col-6">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-geo-alt-fill text-brand fs-5"></i>
              <span class="small text-muted fw-semibold">Ambil di Toko / Antar</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Hero Visual Card -->
      <!-- <div class="col-lg-5"> -->
        <!-- <div class="card-elevated p-4 position-relative overflow-hidden" style="background: var(--bg-surface);">
          <div class="position-absolute top-0 end-0 p-3 opacity-10">
          </div> -->

          <!-- <div class="d-flex align-items-center gap-3 mb-4">
            <div class="sidebar-brand-icon" style="width: 50px; height: 50px; border-radius: 14px; font-size: 1.5rem;">
              <i class="bi bi-flower1"></i>
            </div> -->
            <!-- <div>
              <h5 class="fw-bold mb-0">CV. Percetakan Melati</h5>
              <span class="text-muted small">Cetak Digital &amp; Offset Profesional</span>
            </div>
          </div> -->

          <!-- Stepper Mini Demo -->
          <!-- <div class="p-3 rounded border bg-light mb-3">
            <div class="d-flex justify-content-between align-items-center small mb-2">
              <span class="fw-bold text-dark">Live Order Tracking</span>
              <span class="badge bg-success">Step 3 of 4</span>
            </div> -->
            <!-- <div class="progress mb-2" style="height: 6px;">
              <div class="progress-bar bg-success" style="width: 75%;"></div>
            </div> -->
            <!-- <div class="d-flex justify-content-between small text-muted" style="font-size: 0.72rem;">
              <span>Diterima</span>
              <span>Diproses</span>
              <span class="fw-bold text-dark">Sedang Dicetak</span>
              <span>Selesai</span>
            </div>
          </div> -->

          <!-- <div class="p-3 rounded border mb-4" style="background: var(--bg-surface);">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="small text-muted">Contoh Transaksi:</span>
              <span class="fw-bold font-monospace text-brand">PM-202610-001</span>
            </div> -->
            <!-- <div class="fw-bold text-dark">Kartu Nama Eksekutif 1 Box</div>
            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
              <span class="badge badge-soft-success">Pembayaran: QRIS Lunas</span>
              <span class="fw-bold text-brand">Rp 35.000</span>
            </div>
          </div> -->

          <!-- <div class="d-grid">
            <a href="<?= url('customer/tracking.php') ?>" class="btn btn-outline-secondary btn-sm">
              <i class="bi bi-qr-code-scan me-1"></i> Coba Lacak Status Pesanan
            </a>
          </div>
        </div>
      </div>
    </div> -->
  <!-- </div> -->
</section>

<!-- Section 2 Jalur Pemesanan -->
<section class="py-5">
  <div class="container py-lg-3">
    <div class="text-center mx-auto mb-5" style="max-width: 650px;">
      <!-- <span class="badge badge-soft-primary px-3 py-1 mb-2">Fitur Utama Sistem</span> -->
      <h2 class="fw-bold">Pilih Cara Pemesanan Favorit Anda</h2>
      <p class="text-muted small">Dua alur dirancang khusus untuk kenyamanan pelanggan personal, UMKM, organisasi maupun bisnis/perusahaan.</p>
    </div>

    <div class="row g-4">
      <!-- Jalur 1: By Request -->
      <div class="col-md-6">
        <div class="card-custom p-4 p-md-5 h-100 border-2" style="border-color: #BFDBFE !important;">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="stat-icon blue"><i class="bi bi-palette-fill"></i></div>
            <div>
              <!-- <span class="badge badge-soft-primary mb-1">Jalur 1</span> -->
              <h4 class="fw-bold mb-0">Pemesanan By Request</h4>
            </div>
          </div>
          <p class="text-muted small mb-4">
            Sangat cocok bagi Anda yang sudah memiliki file siap cetak. Anda bebas menentukan desain, ukuran, bahkan bahan.
          </p>

          <ul class="list-unstyled small text-muted d-flex flex-column gap-2 mb-4">
            <li><i class="bi bi-check2 text-primary me-2"></i> Upload file format PDF, CorelDraw (CDR), PSD, JPG, PNG</li>
            <li><i class="bi bi-check2 text-primary me-2"></i> Pilihan dimensi custom ukuran meter atau sentimeter</li>
            <li><i class="bi bi-check2 text-primary me-2"></i> Pilihan bahan: Flexi, Art Paper, Ivory, Albatros, Vinyl, dst</li>
            <li><i class="bi bi-check2 text-primary me-2"></i> Kalkulator harga otomatis terhitung</li>
          </ul>

          <!-- <a href="<?= url('produk_request_awal.php') ?>" class="btn btn-primary w-100 py-2 fw-semibold">
            Buka Katalog By Request <i class="bi bi-arrow-right ms-1"></i>
          </a> -->
        </div>
      </div>

      <!-- Jalur 2: Terima Jadi -->
      <div class="col-md-6">
        <div class="card-custom p-4 p-md-5 h-100 border-2" style="border-color: #BBF7D0 !important;">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="stat-icon green"><i class="bi bi-layout-text-window"></i></div>
            <div>
              <!-- <span class="badge badge-soft-success mb-1">Jalur 2</span> -->
              <h4 class="fw-bold mb-0">Pemesanan Terima Jadi</h4>
            </div>
          </div>
          <p class="text-muted small mb-4">
            Tidak punya keahlian desain? Tidak masalah! Pilih template dari katalog kami, ketik data yang Anda perlukan, langsung kami cetak rapi.
          </p>

          <ul class="list-unstyled small text-muted d-flex flex-column gap-2 mb-4">
            <li><i class="bi bi-check2 text-success me-2"></i> Banyak pilihan template dari yang minimalis hingga elegan</li>
            <li><i class="bi bi-check2 text-success me-2"></i> Cukup isi formulir teks kustom & upload logo</li>
            <li><i class="bi bi-check2 text-success me-2"></i> Tanpa biaya jasa setting desain tambahan</li>
            
          </ul>

          <!-- <a href="<?= url('customer/produk_terima_jadi.php') ?>" class="btn btn-success w-100 py-2 fw-semibold">
            Buka Katalog Terima Jadi <i class="bi bi-arrow-right ms-1"></i>
          </a> -->
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Section Produk Showcase Populer -->
<section class="py-5" style="background-color: var(--bg-surface);">
  <div class="container py-lg-3">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
      <div>
        <h3 class="fw-bold mb-1">Produk Cetak Paling Populer</h3>
        <p class="text-muted small mb-0">Daftar item cetakan favorit pelanggan setia Percetakan Melati</p>
      </div>
      <!-- <div class="d-flex gap-2">
        <a href="<?= url('customer/produk_request.php') ?>" class="btn btn-outline-secondary btn-sm">Lihat Semua By Request</a>
        <a href="<?= url('customer/produk_terima_jadi.php') ?>" class="btn btn-outline-secondary btn-sm">Lihat Semua Terima Jadi</a>
      </div> -->
    </div>

    <div class="row g-4">
      <?php foreach ($produk_unggulan as $pu): ?>
        <div class="col-lg-4 col-md-6">
          <div class="card-custom h-100 overflow-hidden d-flex flex-column">
            <div style="height: 200px;" class="overflow-hidden bg-light">
              <img src="<?= asset('img/products/' . ($pu['gambar'] ?: 'banner-outdoor.svg')) ?>"
                   alt="<?= clean($pu['nama_produk']) ?>" class="w-100 h-100 object-fit-cover">
            </div>
            <div class="p-4 d-flex flex-column flex-grow-1">
              <span class="text-muted small fw-semibold"><?= clean($pu['kategori_produk']) ?></span>
              <h5 class="fw-bold mb-2 text-dark"><?= clean($pu['nama_produk']) ?></h5>
              <p class="text-muted small mb-3 flex-grow-1"><?= clean($pu['deskripsi']) ?></p>
              <div class="d-flex justify-content-between align-items-center mt-auto pt-2 border-top">
                <span class="fw-bold text-brand fs-5"><?= format_rupiah($pu['harga']) ?></span>
                <a href="<?= pilihLayananUrl($pu) ?>" class="btn btn-brand btn-sm">Pesan Sekarang</a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Section Cara Pemesanan -->
<section class="py-5">
  <div class="container py-lg-3">
    <div class="text-center mx-auto mb-5" style="max-width: 600px;">
      <!-- <span class="badge badge-soft-secondary px-3 py-1 mb-2">Panduan Cepat</span> -->
      <h2 class="fw-bold">Alur Pemesanan 4 Langkah Mudah</h2>
      <p class="text-muted small">Pesan dari rumah, pantau secara live, dan ambil langsung di toko atau kami antar.</p>
    </div>

    <div class="row g-4 text-center">
      <div class="col-md-3 col-6">
        <div class="p-4 card-custom h-100">
          <div class="sidebar-brand-icon mx-auto mb-3" style="width: 50px; height: 50px; font-size: 1.4rem;">
            1
          </div>
          <h6 class="fw-bold mb-1">Pilih Produk</h6>
          <p class="text-muted small mb-0">Tentukan By Request (desain sendiri) atau Terima Jadi (template).</p>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="p-4 card-custom h-100">
          <div class="sidebar-brand-icon mx-auto mb-3" style="width: 50px; height: 50px; font-size: 1.4rem; background: linear-gradient(135deg, #0284C7, #0369A1);">
            2
          </div>
          <h6 class="fw-bold mb-1">Input Data / File</h6>
          <p class="text-muted small mb-0">Upload berkas desain atau ketik data teks identitas template.</p>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="p-4 card-custom h-100">
          <div class="sidebar-brand-icon mx-auto mb-3" style="width: 50px; height: 50px; font-size: 1.4rem; background: linear-gradient(135deg, #10B981, #059669);">
            3
          </div>
          <h6 class="fw-bold mb-1">Bayar Cash, QRIS / Transfer</h6>
          <p class="text-muted small mb-0">Bayar tunai, pindai QRIS instan atau transfer ke rekening kami.</p>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="p-4 card-custom h-100">
          <div class="sidebar-brand-icon mx-auto mb-3" style="width: 50px; height: 50px; font-size: 1.4rem; background: linear-gradient(135deg, #8B5CF6, #6D28D9);">
            4
          </div>
          <h6 class="fw-bold mb-1">Lacak & Ambil</h6>
          <p class="text-muted small mb-0">Pantau proses stepper dan tunjukkan barcode saat serah terima.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Section Testimoni Ulasan -->
<section class="py-5" style="background-color: var(--bg-surface);">
  <div class="container py-lg-3">
    <div class="text-center mx-auto mb-5" style="max-width: 600px;">
      <!-- <span class="badge badge-soft-warning px-3 py-1 mb-2">Testimoni Nyata</span> -->
      <h2 class="fw-bold">Kepuasan Pelanggan Percetakan Melati</h2>
      <p class="text-muted small">Apa kata mereka yang telah memesan produk percetakan di sini?</p>
    </div>

    <div class="row g-4">
      <?php foreach ($top_reviews as $tr): ?>
        <div class="col-md-4">
          <div class="card-custom p-4 h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="star-rating mb-3">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                  <i class="bi bi-star-fill <?= $s <= $tr['rating'] ? 'text-warning' : 'empty' ?>" style="font-size: 0.95rem;"></i>
                <?php endfor; ?>
              </div>
              <p class="small text-muted mb-3" style="line-height: 1.6;">
                "<?= clean($tr['isi_ulasan']) ?>"
              </p>
            </div>
            <div class="d-flex align-items-center gap-2 pt-3 border-top">
              <div class="sidebar-brand-icon" style="width: 34px; height: 34px; border-radius: 50%; font-size: 0.9rem;">
                <i class="bi bi-person"></i>
              </div>
              <div>
                <div class="fw-bold small text-dark"><?= clean($tr['nama_pelanggan']) ?></div>
                <div class="text-muted" style="font-size: 0.72rem;">Produk: <?= clean($tr['nama_produk']) ?></div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA Banner -->
<section class="py-5 text-center" style="background: linear-gradient(135deg, var(--brand-dark), var(--brand-primary)); color: white;">
  <div class="container py-4">
    <h2 class="fw-bold mb-2">Siap Mencetak Kebutuhan Bisnis & Acara Anda?</h2>
    <p class="mx-auto mb-4" style="max-width: 600px; opacity: 0.9;">
      Daftar akun sekarang, nikmati kemudahan kalkulasi harga transparan, opsi template instan, dan pelacakan status pesanan real-time.
    </p>
    <div class="d-flex justify-content-center gap-3">
      <a href="<?= url('auth/register.php') ?>" class="btn btn-light btn-lg px-4 py-2 fw-bold text-dark">
        Daftar Akun Gratis
      </a>
      <a href="<?= url('auth/login.php') ?>" class="btn btn-outline-light btn-lg px-4 py-2 fw-bold">
        Masuk Akun
      </a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
