<?php
// customer/template_pilih.php - Pilihan Template Produk Terima Jadi (Sesuai Gambar 4.63 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_customer();

$db = get_db();
$id = (int)($_GET['id'] ?? 4);

$stmt = $db->prepare("SELECT * FROM produk WHERE id_produk = ?");
$stmt->execute([$id]);
$produk = $stmt->fetch();

if (!$produk) {
    $produk = $db->query("SELECT * FROM produk LIMIT 1")->fetch();
}

$raw_templates = json_decode($produk['template_json'] ?? '[]', true);
if (empty($raw_templates)) {
    $raw_templates = [
        ['id' => 'kn-1', 'nama' => 'Simple Minimalist', 'preview' => 'kn-minimal.svg'],
        ['id' => 'kn-2', 'nama' => 'Luxury Gold Executive', 'preview' => 'kn-luxury.svg'],
        ['id' => 'kn-3', 'nama' => 'Creative Modern Studio', 'preview' => 'kn-creative.svg'],
        ['id' => 'kn-4', 'nama' => 'Startup Tech Horizon', 'preview' => 'kn-startup.svg'],
    ];
}

$page_title = 'Pilih Desain Template: ' . clean($produk['nama_produk']);
$active_nav = 'terima_jadi';

// include __DIR__ . '/../includes/header.php';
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
  <?php include __DIR__ . '/../includes/customer_sidebar.php'; ?>

  <main class="main-content">
    <?php include __DIR__ . '/../includes/customer_topbar.php'; ?>

<div class="container py-4 py-md-5">
  <div class="mx-auto" style="max-width: 900px;">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= url() ?>">Beranda</a></li>
        <li class="breadcrumb-item"><a href="<?= url('customer/produk_terima_jadi.php') ?>">Produk Terima Jadi</a></li>
        <li class="breadcrumb-item active"><?= clean($produk['nama_produk']) ?></li>
      </ol>
    </nav>

    <!-- Modal Card Wrapper Sesuai Gambar 4.63 di PDF -->
    <div class="card-custom p-4 p-md-5">
      <div class="text-center mb-4 pb-2 border-bottom">
        <span class="badge badge-soft-success px-3 py-1 mb-2">Langkah 1 dari 2: Pilih Gaya Desain</span>
        <h3 class="fw-bold mb-1">Pilih Template Desain</h3>
        <p class="text-muted small">Pilih salah satu template siap pakai di bawah untuk produk <strong><?= clean($produk['nama_produk']) ?></strong></p>
      </div>

      <form action="<?= url('customer/order_terima_jadi.php') ?>" method="GET">
        <input type="hidden" name="id" value="<?= $produk['id_produk'] ?>">
        <input type="hidden" name="template" id="selectedTemplateInput" value="<?= $raw_templates[0]['id'] ?? 'kn-1' ?>">

        <!-- Grid Template Cards Sesuai Gambar 4.63 -->
        <div class="row g-3 mb-4">
          <?php foreach ($raw_templates as $idx => $tpl): ?>
            <?php $is_first = ($idx === 0); ?>
            <div class="col-md-6 col-lg-3">
              <div class="template-card h-100 p-2 <?= $is_first ? 'selected' : '' ?>" onclick="selectTemplate('<?= $tpl['id'] ?>', this)">
                <div class="rounded border overflow-hidden bg-light mb-2" style="height: 140px;">
                  <img src="<?= asset('img/templates/' . ($tpl['preview'] ?: 'kn-minimal.svg')) ?>" alt="<?= clean($tpl['nama']) ?>" class="w-100 h-100 object-fit-cover">
                </div>
                <div class="p-2 text-center">
                  <div class="fw-bold small text-dark text-truncate"><?= clean($tpl['nama']) ?></div>
                  <span class="text-muted" style="font-size: 0.72rem;">Siap Cetak</span>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Tombol Aksi Sesuai Gambar 4.63 di PDF -->
        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
          <a href="<?= url('customer/produk_terima_jadi.php') ?>" class="btn btn-outline-secondary px-4">
            Batal
          </a>
          <button type="submit" class="btn btn-brand px-4">
            Lanjut ke Form Pemesanan <i class="bi bi-arrow-right ms-1"></i>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
          </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
  function selectTemplate(tplId, elem) {
    document.querySelectorAll('.template-card').forEach(c => c.classList.remove('selected'));
    elem.classList.add('selected');
    document.getElementById('selectedTemplateInput').value = tplId;
  }
</script>
          </body>
          </html>
