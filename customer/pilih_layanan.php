<?php
// customer/pilih_layanan.php - Pilih layanan (By Request / Terima Jadi) untuk sebuah produk

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/produk_helpers.php';

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM produk WHERE id_produk = ? AND is_active = 1 LIMIT 1");
$stmt->execute([$id]);
$produk = $stmt->fetch();

if (!$produk) {
    header('Location: ' . url('customer/katalog.php?error=tidak_ditemukan'));
    exit;
}

$gambar = $produk['gambar'] ?: 'banner-outdoor.svg';
$page_title = 'Pilih Layanan: ' . $produk['nama_produk'];
$active_nav = 'katalog';

// Dua layanan yang selalu tersedia untuk setiap produk
$kartu = [
    'by_request' => [
        'judul'       => 'By Request',
        'icon'        => 'bi-palette',
        'badge'       => 'badge-soft-primary',
        'deskripsi'   => 'Punya desain sendiri? Unggah file desain (PDF, PNG, JPG, CDR, AI), tentukan ukuran dan pilih bahan cetak.',
        'tombol'      => 'Pesan By Request',
        'ikon_tombol' => 'bi-pencil-square',
    ],
    'terima_jadi' => [
        'judul'       => 'Terima Jadi',
        'icon'        => 'bi-layout-text-window',
        'badge'       => 'badge-soft-success',
        'deskripsi'   => 'Tidak punya file desain? Pilih template siap pakai, isi teks dan logo, lalu kami cetak dan finishing langsung siap pakai.',
        'tombol'      => 'Pesan Terima Jadi',
        'ikon_tombol' => 'bi-cart-plus',
    ],
];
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

    <div class="container py-4 py-md-5">
      <div class="mx-auto" style="max-width: 900px;">

        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-3">
          <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= url() ?>">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= url('customer/katalog.php') ?>">Katalog Produk</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= clean($produk['nama_produk']) ?></li>
          </ol>
        </nav>

        <!-- Ringkasan Produk -->
        <div class="card-custom p-4 mb-4">
          <div class="d-flex flex-column flex-md-row align-items-md-center gap-3">
            <div class="rounded border overflow-hidden bg-light flex-shrink-0" style="width: 100px; height: 85px;">
              <img src="<?= asset('img/products/' . $gambar) ?>" alt="<?= clean($produk['nama_produk']) ?>" class="w-100 h-100 object-fit-cover">
            </div>
            <div class="flex-grow-1">
              <span class="text-muted small fw-semibold"><?= clean($produk['kategori_produk']) ?></span>
              <h4 class="fw-bold mb-1"><?= clean($produk['nama_produk']) ?></h4>
              <p class="text-muted small mb-0"><?= clean($produk['deskripsi']) ?></p>
            </div>
          </div>
        </div>

        <!-- Pilihan Layanan -->
        <div class="text-center mb-4">
          <h5 class="fw-bold mb-1">Pilih Jenis Layanan</h5>
          <p class="text-muted small mb-0">Tentukan cara pemesanan yang sesuai dengan kebutuhan Anda</p>
        </div>

        <div class="row g-4">
          <?php foreach ($kartu as $jenis => $k): ?>
            <div class="col-md-6">
              <div class="card-custom p-4 h-100 d-flex flex-column">
                <div class="d-flex align-items-center gap-2 mb-2">
                  <span class="badge <?= $k['badge'] ?> px-3 py-2">
                    <i class="bi <?= $k['icon'] ?> me-1"></i> <?= $k['judul'] ?>
                  </span>
                </div>
                <p class="text-muted small flex-grow-1 mb-3"><?= clean($k['deskripsi']) ?></p>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                  <div>
                    <span class="text-muted small d-block" style="font-size: 0.72rem;">Mulai dari:</span>
                    <span class="fw-bold fs-5 text-brand"><?= format_rupiah($produk['harga']) ?></span>
                  </div>
                  <a href="<?= orderUrlFor($produk, $jenis) ?>" class="btn btn-brand btn-sm px-3">
                    <i class="bi <?= $k['ikon_tombol'] ?> me-1"></i> <?= $k['tombol'] ?>
                  </a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="text-center mt-4">
          <a href="<?= url('customer/katalog.php') ?>" class="btn btn-outline-secondary btn-sm px-4">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Katalog
          </a>
        </div>

      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
