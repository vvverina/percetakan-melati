<?php
// admin/produk.php - Mengelola Data Produk (satu daftar; tiap produk tersedia untuk By Request & Terima Jadi)

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$db = get_db();
$filter_kategori = trim($_GET['kategori'] ?? '');

// Handle Hapus Produk (via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id_del = (int)($_POST['id'] ?? 0);

    if ($id_del > 0) {
        try {
            $stmt_del = $db->prepare("DELETE FROM produk WHERE id_produk = ?");
            $stmt_del->execute([$id_del]);
            set_flash('success', 'Produk berhasil dihapus dari sistem!');
        } catch (PDOException $e) {
            error_log('Hapus produk gagal: ' . $e->getMessage());

            // 23000 = pelanggaran foreign key (produk sudah dipakai di pesanan/ulasan, dll)
            if ($e->getCode() === '23000') {
                set_flash('danger', 'Produk tidak bisa dihapus karena sudah dipakai di data pesanan atau data lain.');
            } else {
                set_flash('danger', 'Terjadi kesalahan database saat menghapus produk. Coba lagi beberapa saat.');
            }
        }
    } else {
        set_flash('danger', 'ID produk tidak valid.');
    }

    header('Location: ' . url('admin/produk.php'));
    exit;
}

// Daftar kategori produk beserta jumlahnya
$kategori_list = $db->query("SELECT kategori_produk, COUNT(*) AS jml FROM produk GROUP BY kategori_produk ORDER BY kategori_produk ASC")->fetchAll();

// Query produk dengan filter kategori
$sql = "SELECT * FROM produk WHERE 1=1";
$params = [];
if ($filter_kategori !== '') {
    $sql .= " AND kategori_produk = ?";
    $params[] = $filter_kategori;
}
$sql .= " ORDER BY kategori_produk ASC, id_produk DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Rekapan (total keseluruhan tanpa terpotong filter)
$total_produk = (int)$db->query("SELECT COUNT(*) FROM produk")->fetchColumn();
$total_kategori = count($kategori_list);
$total_template = 0;
foreach ($db->query("SELECT template_json FROM produk")->fetchAll(PDO::FETCH_COLUMN) as $tj) {
    $arr = json_decode($tj ?: '[]', true);
    $total_template += is_array($arr) ? count($arr) : 0;
}

// Semua produk dikelompokkan per kategori (untuk modal)
$semua_produk = $db->query("SELECT id_produk, nama_produk, kategori_produk, harga
                            FROM produk ORDER BY kategori_produk ASC, nama_produk ASC")->fetchAll();

$produk_per_kategori = [];
foreach ($semua_produk as $sp) {
    $produk_per_kategori[$sp['kategori_produk']][] = $sp;
}

$page_title = 'Manajemen Produk - Percetakan Melati';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page_title ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('img/logo.svg') ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
</head>
<body>

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <main class="main-content">
    <?php include __DIR__ . '/../includes/admin_topbar.php'; ?>

    <div class="p-3 p-md-4">
      <!-- Header & Aksi -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
          <h4 class="fw-bold mb-1">Manajemen Produk Percetakan</h4>
          <p class="text-muted small mb-0">Setiap produk otomatis tersedia untuk layanan By Request dan Terima Jadi</p>
        </div>
        <div>
          <a href="<?= url('admin/produk_tambah.php') ?>" class="btn btn-brand btn-sm">
            <i class="bi bi-plus-square me-1"></i> Tambah Produk
          </a>
        </div>
      </div>

      <!-- Rekapan Mini Cards -->
<div class="row g-3 mb-4 justify-content-center">
  <div class="col-sm-6 col-lg-4">
    <div class="card-custom p-3 d-flex align-items-center gap-3">
      <div class="stat-icon brown" style="width: 44px; height: 44px; font-size: 1.25rem;"><i class="bi bi-box-seam"></i></div>
      <div>
        <div class="text-muted small">Total Produk</div>
        <div class="fw-bold fs-5"><?= $total_produk ?> Item</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-4">
    <button type="button" class="card-custom p-3 d-flex align-items-center gap-3 w-100 text-start border-0"
            data-bs-toggle="modal" data-bs-target="#kategoriModal" title="Lihat produk per kategori">
      <div class="stat-icon orange" style="width: 44px; height: 44px; font-size: 1.25rem;"><i class="bi bi-tags"></i></div>
      <div class="flex-grow-1">
        <div class="text-muted small">Kategori Produk</div>
        <div class="fw-bold fs-5"><?= $total_kategori ?> Kategori</div>
      </div>
      <i class="bi bi-chevron-right text-muted"></i>
    </button>
  </div>
</div>

      <!-- Card Tabel Produk -->
      <div class="card-custom p-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
          <div class="small text-muted fw-semibold">
            Menampilkan <?= count($products) ?> produk<?= $filter_kategori !== '' ? ' pada kategori ' . clean($filter_kategori) : '' ?>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="" class="d-flex align-items-center gap-2">
              <!-- <select name="kategori" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 190px;">
                <option value="">Semua Kategori (<?= $total_produk ?>)</option>
                <?php foreach ($kategori_list as $kat): ?>
                  <option value="<?= clean($kat['kategori_produk']) ?>" <?= $filter_kategori === $kat['kategori_produk'] ? 'selected' : '' ?>>
                    <?= clean($kat['kategori_produk']) ?> (<?= (int)$kat['jml'] ?>)
                  </option>
                <?php endforeach; ?>
              </select> -->
            </form>
            <input type="text" class="form-control form-control-sm table-search-input" data-table="productsTable" placeholder="Cari nama atau kategori produk..." style="width: 230px;">
          </div>
        </div>

        <!-- Filter Cepat Kategori -->
        <div class="d-flex flex-wrap align-items-center gap-2 mb-4 pb-3 border-bottom">
          <span class="small text-muted fw-semibold me-1"><i class="bi bi-tags me-1"></i>Kelompok Kategori:</span>
          <a href="<?= url('admin/produk.php') ?>" class="btn btn-sm rounded-pill <?= $filter_kategori === '' ? 'btn-brand' : 'btn-outline-secondary' ?>">
            Semua
          </a>
          <?php foreach ($kategori_list as $kat): ?>
            <a href="<?= url('admin/produk.php?kategori=' . urlencode($kat['kategori_produk'])) ?>"
               class="btn btn-sm rounded-pill <?= $filter_kategori === $kat['kategori_produk'] ? 'btn-brand' : 'btn-outline-secondary' ?>">
              <?= clean($kat['kategori_produk']) ?> <span class="badge bg-light text-dark ms-1"><?= (int)$kat['jml'] ?></span>
            </a>
          <?php endforeach; ?>
        </div>

        <div class="table-responsive">
          <table class="table-modern" id="productsTable">
            <thead>
              <tr>
                <th style="width: 70px;">Gambar</th>
                <th>Nama Produk</th>
                <th>Kategori</th>
                <th>Harga Mulai</th>
                <th>Pilihan Bahan</th>
                <th>Template</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($products)): ?>
                <tr>
                  <td colspan="7" class="text-center py-4 text-muted">Belum ada produk yang ditemukan.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($products as $p):
                    $jml_tpl = count(json_decode($p['template_json'] ?: '[]', true) ?: []);
                ?>
                  <tr>
                    <td>
                      <div class="rounded border overflow-hidden bg-light" style="width: 55px; height: 45px;">
                        <img src="<?= asset('img/products/' . ($p['gambar'] ?: 'banner-outdoor.svg')) ?>" alt="<?= clean($p['nama_produk']) ?>" class="w-100 h-100 object-fit-cover">
                      </div>
                    </td>
                    <td>
                      <div class="fw-bold text-dark"><?= clean($p['nama_produk']) ?></div>
                      <div class="text-muted small text-truncate" style="max-width: 260px;"><?= clean($p['deskripsi']) ?></div>
                    </td>
                    <td>
                      <span class="badge badge-soft-secondary"><?= clean($p['kategori_produk']) ?></span>
                    </td>
                    <td class="fw-bold text-brand">
                      <?= format_rupiah($p['harga']) ?>
                    </td>
                    <td class="small text-muted" style="max-width: 180px;">
                      <div class="text-truncate"><?= clean($p['bahan_pilihan'] ?: 'Standar Percetakan') ?></div>
                    </td>
                    <td class="small">
                      <span class="badge badge-soft-success"><?= $jml_tpl ?> template</span>
                    </td>
                    <td class="text-end">
                      <div class="btn-group btn-group-sm">
                        <a href="<?= url('admin/produk_edit.php?id=' . $p['id_produk']) ?>" class="btn btn-outline-secondary" title="Edit Produk">
                          <i class="bi bi-pencil-square"></i>
                        </a>
                        <button type="button" class="btn btn-outline-danger" title="Hapus Produk"
                                data-id="<?= (int)$p['id_produk'] ?>"
                                data-name="<?= clean($p['nama_produk']) ?>"
                                onclick="confirmDelete(this)">
                          <i class="bi bi-trash"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Modal Daftar Produk per Kategori -->
<div class="modal fade" id="kategoriModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content" style="border-radius: 16px;">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Daftar Produk per Kategori</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <?php if (empty($produk_per_kategori)): ?>
          <p class="text-muted text-center py-4 mb-0">Belum ada produk.</p>
        <?php else: ?>
          <div class="accordion" id="accKategori">
            <?php $k_idx = 0; foreach ($produk_per_kategori as $nama_kat => $items): $k_idx++; ?>
              <div class="accordion-item">
                <h2 class="accordion-header">
                  <button class="accordion-button <?= $k_idx > 1 ? 'collapsed' : '' ?>" type="button"
                          data-bs-toggle="collapse" data-bs-target="#kat-<?= $k_idx ?>"
                          aria-expanded="<?= $k_idx === 1 ? 'true' : 'false' ?>">
                    <span class="fw-bold me-2"><?= clean($nama_kat) ?></span>
                    <span class="badge bg-secondary"><?= count($items) ?> produk</span>
                  </button>
                </h2>
                <div id="kat-<?= $k_idx ?>" class="accordion-collapse collapse <?= $k_idx === 1 ? 'show' : '' ?>"
                     data-bs-parent="#accKategori">
                  <div class="accordion-body p-0">
                    <ul class="list-group list-group-flush">
                      <?php foreach ($items as $it): ?>
                        <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                          <div class="fw-semibold"><?= clean($it['nama_produk']) ?></div>
                          <div class="d-flex align-items-center gap-3">
                            <span class="fw-bold text-brand small"><?= format_rupiah($it['harga']) ?></span>
                            <a href="<?= url('admin/produk_edit.php?id=' . (int)$it['id_produk']) ?>"
                               class="btn btn-outline-secondary btn-sm" title="Edit Produk">
                              <i class="bi bi-pencil-square"></i>
                            </a>
                          </div>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                    <div class="p-2 text-end border-top">
                      <a href="<?= url('admin/produk.php?kategori=' . urlencode($nama_kat)) ?>"
                         class="btn btn-sm btn-brand">Tampilkan di Tabel</a>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 16px;">
      <form method="post" action="<?= url('admin/produk.php') ?>">
        <div class="modal-body p-4 text-center">
          <div class="display-5 text-danger mb-3"><i class="bi bi-exclamation-circle"></i></div>
          <h5 class="fw-bold mb-2">Hapus Produk Ini?</h5>
          <p class="text-muted small" id="deleteText">Apakah Anda yakin ingin menghapus produk ini dari database?</p>

          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" id="deleteId" value="">

          <div class="d-flex justify-content-center gap-2 mt-4">
            <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger btn-sm px-4">Ya, Hapus Sekarang</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="toast-container-custom toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
  function confirmDelete(btn) {
    const id = btn.dataset.id;
    const name = btn.dataset.name;
    document.getElementById('deleteText').textContent = `Apakah Anda yakin ingin menghapus "${name}"?`;
    document.getElementById('deleteId').value = id;
    const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
    modal.show();
  }
</script>
</body>
</html>
