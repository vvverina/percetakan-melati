<?php
// customer/produk_terima_jadi.php - Tampilan Produk Terima Jadi (Sesuai Gambar 4.62 di PDF)

require_once __DIR__ . '/config/app.php';

$db = get_db();
$kategori = $_GET['kategori'] ?? '';

$sql = "SELECT * FROM produk WHERE jenis_layanan = 'terima_jadi' AND is_active = 1";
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
$categories = $db->query("SELECT DISTINCT kategori_produk FROM produk WHERE jenis_layanan = 'terima_jadi' AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);

$page_title = 'Produk Terima Jadi - Percetakan Melati';
$active_nav = 'terima_jadi';

include __DIR__ . '/includes/header_landing_page.php'
?>

    <div class="container py-4 py-md-3">
      <!-- Banner Header -->
      <div class="card-custom p-4 p-md-5 mb-4 border-0 text-center" style="background: linear-gradient(135deg, var(--bg-surface), #ECFDF5);">
        <h2 class="fw-bold mb-2">Katalog Produk Terima Jadi</h2>
        <p class="text-muted mx-auto mb-0" style="max-width: 650px;">
          Tidak punya file desain? Tidak masalah! Pilih template elegan profesional dari koleksi kami, isi data tulisan & logo, kami cetak dan finishing rapi langsung siap pakai.
        </p>
      </div>

      <!-- Filter & Search -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div class="d-flex flex-wrap gap-2">
          <a href="<?= url('produk_terima_jadi_awal.php') ?>" class="btn btn-sm <?= empty($kategori) ? 'btn-brand' : 'btn-outline-secondary' ?>">Semua Kategori</a>
          <?php foreach ($categories as $cat): ?>
            <a href="<?= url('produk_terima_jadi_awal.php?kategori=' . urlencode($cat)) ?>" class="btn btn-sm <?= $kategori === $cat ? 'btn-brand' : 'btn-outline-secondary' ?>">
              <?= clean($cat) ?>
            </a>
          <?php endforeach; ?>
        </div>
        <div style="width: 260px;">
          <input type="text" class="form-control form-control-sm table-search-input" data-table="readyProductGrid" placeholder="Cari kartu nama, undangan...">
        </div>
      </div>

      <!-- Grid Produk Terima Jadi Sesuai Gambar 4.62 di PDF -->
      <div class="row g-4" id="readyProductGrid">
        <?php if (empty($products)): ?>
          <div class="col-12 text-center py-5 text-muted">
            <i class="bi bi-search display-4 text-secondary mb-2"></i>
            <h6>Produk Tidak Ditemukan</h6>
            <p class="small">Belum ada produk Terima Jadi pada kategori ini.</p>
          </div>
        <?php else: ?>
          <?php foreach ($products as $p): ?>
            <div class="col-lg-4 col-md-6 product-card-item">
              <div class="card-custom h-100 d-flex flex-column overflow-hidden">
                <div class="position-relative overflow-hidden bg-light" style="height: 220px;">
                  <img src="<?= asset('img/products/' . ($p['gambar'] ?: 'kartu-nama.svg')) ?>" alt="<?= clean($p['nama_produk']) ?>" class="w-100 h-100 object-fit-cover">
                  <span class="badge badge-soft-success position-absolute top-0 start-0 m-3">
                    <i class="bi bi-check-circle me-1"></i> Terima Jadi
                  </span>
                </div>

                <div class="p-4 d-flex flex-column flex-grow-1">
                  <span class="text-muted small fw-semibold mb-1"><?= clean($p['kategori_produk']) ?></span>
                  <h5 class="fw-bold mb-2 text-dark"><?= clean($p['nama_produk']) ?></h5>
                  <p class="text-muted small mb-3 flex-grow-1 text-truncate-3" style="min-height: 40px;">
                    <?= clean($p['deskripsi']) ?>
                  </p>

                  <div class="p-2 rounded bg-light border mb-3 small d-flex align-items-center justify-content-between">
                    <div>
                      <i class="bi bi-magic text-brand me-1"></i>
                      <span class="text-muted">Template Desain:</span>
                    </div>
                    <span class="badge bg-secondary">Banyak Pilihan</span>
                  </div>

                  <div class="d-flex justify-content-between align-items-center mt-auto pt-2 border-top">
                    <div>
                      <span class="text-muted small d-block" style="font-size: 0.72rem;">Harga Mulai:</span>
                      <span class="fw-bold fs-5 text-brand"><?= format_rupiah($p['harga']) ?></span>
                    </div>
                    <a href="<?= url('customer/template_pilih.php?id=' . $p['id_produk']) ?>" class="btn btn-brand btn-sm px-3">
                      <i class="bi bi-grid-3x3-gap me-1"></i> Pilih Template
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
