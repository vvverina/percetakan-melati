<?php
// customer/katalog.php - Katalog Produk: seluruh produk yang dijual.
// Setiap produk dipesan lewat pilih_layanan.php (By Request / Terima Jadi).

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/produk_helpers.php';

$db = get_db();
$kategori = trim($_GET['kategori'] ?? '');
$errorKey = $_GET['error'] ?? '';

$produk_semua = $db->query("SELECT * FROM produk WHERE is_active = 1 ORDER BY id_produk ASC")->fetchAll();

$categories = array_values(array_unique(array_column($produk_semua, 'kategori_produk')));
sort($categories);

$produk_tampil = array_values(array_filter($produk_semua, function ($p) use ($kategori) {
    return $kategori === '' || $p['kategori_produk'] === $kategori;
}));

$page_title = 'Katalog Produk - Percetakan Melati';
$active_nav = 'katalog';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= clean($page_title) ?></title>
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

    <div class="container py-4 py-md-3">

      <?php if ($errorKey === 'bukan_banner'): ?>
        <div class="alert alert-warning small">
          Produk yang Anda pilih tidak tersedia pada form banner. Silakan pilih ulang produk.
        </div>
      <?php elseif ($errorKey === 'tidak_ditemukan'): ?>
        <div class="alert alert-warning small">
          Produk tidak ditemukan atau sudah tidak aktif.
        </div>
      <?php endif; ?>

      <!-- Judul Katalog -->
      <div class="card-custom p-4 p-md-5 mb-4 border-0 text-center" style="background: linear-gradient(135deg, var(--bg-surface), var(--brand-light));">
        <h2 class="fw-bold mb-2">Katalog Produk Percetakan</h2>
        <p class="text-muted mx-auto mb-0" style="max-width: 650px;">
          Pilih produk yang Anda butuhkan. Setiap produk bisa dipesan dengan desain sendiri (By Request) atau memakai template siap pakai (Terima Jadi).
        </p>
      </div>

      <!-- Filter Kategori & Pencarian -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div class="d-flex flex-wrap gap-2">
          <a href="<?= url('customer/katalog.php') ?>"
             class="btn btn-sm <?= $kategori === '' ? 'btn-brand' : 'btn-outline-secondary' ?>">Semua Kategori</a>
          <?php foreach ($categories as $cat): ?>
            <a href="<?= url('customer/katalog.php?' . http_build_query(['kategori' => $cat])) ?>"
               class="btn btn-sm <?= $kategori === $cat ? 'btn-brand' : 'btn-outline-secondary' ?>">
              <?= clean($cat) ?>
            </a>
          <?php endforeach; ?>
        </div>
        <div style="width: 260px;">
          <input type="text" id="searchInput" class="form-control form-control-sm"
                 placeholder="Cari nama produk...">
        </div>
      </div>

      <!-- Grid Produk -->
      <div class="row g-4" id="productGridCards">
        <?php if (empty($produk_tampil)): ?>
          <div class="col-12 text-center py-5 text-muted">
            <i class="bi bi-search display-4 text-secondary mb-2"></i>
            <h6>Produk Tidak Ditemukan</h6>
            <p class="small">Belum ada produk pada kategori ini.</p>
          </div>
        <?php else: ?>
          <?php foreach ($produk_tampil as $p): ?>
            <div class="col-lg-4 col-md-6 product-card-item">
              <div class="card-custom h-100 d-flex flex-column overflow-hidden">
                <div class="overflow-hidden bg-light" style="height: 220px;">
                  <img src="<?= asset('img/products/' . ($p['gambar'] ?: 'banner-outdoor.svg')) ?>"
                       alt="<?= clean($p['nama_produk']) ?>" class="w-100 h-100 object-fit-cover">
                </div>

                <div class="p-4 d-flex flex-column flex-grow-1">
                  <span class="text-muted small fw-semibold mb-1"><?= clean($p['kategori_produk']) ?></span>
                  <h5 class="fw-bold mb-2 text-dark"><?= clean($p['nama_produk']) ?></h5>
                  <p class="text-muted small mb-3 flex-grow-1 text-truncate-3" style="min-height: 40px;">
                    <?= clean($p['deskripsi']) ?>
                  </p>

                  <div class="d-flex justify-content-between align-items-center mt-auto pt-2 border-top">
                    <div>
                      <span class="text-muted small d-block" style="font-size: 0.72rem;">Mulai dari:</span>
                      <span class="fw-bold fs-5 text-brand"><?= format_rupiah($p['harga']) ?></span>
                    </div>
                    <a href="<?= pilihLayananUrl($p) ?>" class="btn btn-brand btn-sm px-3">
                      <i class="bi bi-cart-plus me-1"></i> Pesan Sekarang
                    </a>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>

          <!-- Pesan jika hasil pencarian kosong -->
          <div class="col-12 text-center py-5 text-muted d-none" id="searchEmpty">
            <i class="bi bi-search display-4 text-secondary mb-2"></i>
            <h6>Produk Tidak Ditemukan</h6>
            <p class="small">Coba gunakan kata kunci lain.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
document.getElementById('searchInput').addEventListener('input', function () {
  var q = this.value.toLowerCase().trim();
  var visible = 0;

  document.querySelectorAll('#productGridCards .product-card-item').forEach(function (el) {
    var match = el.textContent.toLowerCase().includes(q);
    el.style.display = match ? '' : 'none';
    if (match) visible++;
  });

  var empty = document.getElementById('searchEmpty');
  if (empty) empty.classList.toggle('d-none', visible > 0);
});
</script>
</body>
</html>
