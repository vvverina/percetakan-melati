<?php
// customer/produk_request.php - Tampilan Produk By Request (Sesuai Gambar 4.60 di PDF)

require_once __DIR__ . '/config/app.php';

$db = get_db();
$kategori = $_GET['kategori'] ?? '';

$sql = "SELECT * FROM produk WHERE jenis_layanan = 'by_request' AND is_active = 1";
$params = [];
if (!empty($kategori)) {
    $sql .= " AND kategori_produk = ?";
    $params[] = $kategori;
}
$sql .= " ORDER BY id_produk ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Kategori unik (hanya dari produk aktif)
$categories = $db->query("SELECT DISTINCT kategori_produk FROM produk WHERE jenis_layanan = 'by_request' AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);

$page_title = 'Produk By Request - Percetakan Melati';
$active_nav = 'by_request';

include __DIR__ . '/includes/header_landing_page.php';
?>

    <div class="container py-4 py-md-3">
      <!-- Banner Header -->
      <div class="card-custom p-4 p-md-5 mb-4 border-0 text-center" style="background: linear-gradient(135deg, var(--bg-surface), var(--brand-light));">
        <h2 class="fw-bold mb-2">Produk Percetakan By Request</h2>
        <p class="text-muted mx-auto mb-0" style="max-width: 650px;">
          Punya desain sendiri? Unggah file desain Anda (PDF, PNG, JPG, CorelDraw/AI), tentukan dimensi ukuran, pilih jenis kertas/material, dan nikmati hasil cetak presisi kualitas tinggi.
        </p>
      </div>

      <!-- Filter Kategori & Pencarian -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div class="d-flex flex-wrap gap-2">
          <a href="<?= url('produk_request_awal.php') ?>" class="btn btn-sm <?= empty($kategori) ? 'btn-brand' : 'btn-outline-secondary' ?>">Semua Kategori</a>
          <?php foreach ($categories as $cat): ?>
            <a href="<?= url('produk_request_awal.php?kategori=' . urlencode($cat)) ?>" class="btn btn-sm <?= $kategori === $cat ? 'btn-brand' : 'btn-outline-secondary' ?>">
              <?= clean($cat) ?>
            </a>
          <?php endforeach; ?>
        </div>
        <div style="width: 260px;">
          <input type="text" class="form-control form-control-sm table-search-input" data-table="productGridCards" placeholder="Cari produk custom...">
        </div>
      </div>

      <!-- Grid Produk Sesuai Gambar 4.60 di PDF -->
      <div class="row g-4" id="productGridCards">
        <?php if (empty($products)): ?>
          <div class="col-12 text-center py-5 text-muted">
            <i class="bi bi-search display-4 text-secondary mb-2"></i>
            <h6>Produk Tidak Ditemukan</h6>
            <p class="small">Belum ada produk By Request pada kategori ini.</p>
          </div>
        <?php else: ?>
          <?php foreach ($products as $p): ?>
            <div class="col-lg-4 col-md-6 product-card-item">
              <div class="card-custom h-100 d-flex flex-column overflow-hidden">
                <div class="position-relative overflow-hidden bg-light" style="height: 220px;">
                  <img src="<?= asset('img/products/' . ($p['gambar'] ?: 'banner-outdoor.svg')) ?>" alt="<?= clean($p['nama_produk']) ?>" class="w-100 h-100 object-fit-cover">
                  <span class="badge badge-soft-primary position-absolute top-0 start-0 m-3">
                    <i class="bi bi-palette me-1"></i> By Request
                  </span>
                </div>

                <div class="p-4 d-flex flex-column flex-grow-1">
                  <span class="text-muted small fw-semibold mb-1"><?= clean($p['kategori_produk']) ?></span>
                  <h5 class="fw-bold mb-2 text-dark"><?= clean($p['nama_produk']) ?></h5>
                  <p class="text-muted small mb-3 flex-grow-1 text-truncate-3" style="min-height: 40px;">
                    <?= clean($p['deskripsi']) ?>
                  </p>

                  <div class="p-2 rounded bg-light border mb-3 small">
                    <span class="text-muted d-block" style="font-size: 0.75rem;">Pilihan Bahan:</span>
                    <span class="fw-semibold text-truncate d-block"><?= clean($p['bahan_pilihan'] ?: 'Art Paper, Ivory, Flexi, Vinyl') ?></span>
                  </div>

                  <div class="d-flex justify-content-between align-items-center mt-auto pt-2 border-top">
                    <div>
                      <span class="text-muted small d-block" style="font-size: 0.72rem;">Mulai dari:</span>
                      <span class="fw-bold fs-5 text-brand"><?= format_rupiah($p['harga']) ?></span>
                    </div>
                    <a href="<?= url('customer/order_request.php?id=' . $p['id_produk']) ?>" class="btn btn-brand btn-sm px-3">
                      <i class="bi bi-pencil-square me-1"></i> Pesan Custom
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
    </div><!-- /container -->
  </main>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
document.querySelectorAll('.table-search-input').forEach(function (input) {
  input.addEventListener('input', function () {
    var target = document.getElementById(input.dataset.table);
    if (!target) return;

    var q = input.value.toLowerCase().trim();
    var visible = 0;

    target.querySelectorAll('tbody tr, .product-card-item').forEach(function (el) {
      var match = el.textContent.toLowerCase().includes(q);
      el.style.display = match ? '' : 'none';
      if (match) visible++;
    });

    var empty = document.getElementById('searchEmpty');
    if (empty) empty.classList.toggle('d-none', visible > 0);
  });
});
</script>
