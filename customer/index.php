<?php
// customer/index.php - Dashboard Pelanggan Percetakan Melati (Sesuai Gambar 4.59 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_customer();

$db = get_db();
$pelanggan_id = $_SESSION['pelanggan_id'];

// Ambil Statistik Pelanggan Sesuai Gambar 4.59 di PDF:
// 1. Total pesanan yang pernah dilakukan
// 2. Berapa pesanan yang sedang diproses
// 3. Pesanan yang sudah selesai
// 4. Total uang yang sudah dibelanjakan
$total_pesanan = $db->prepare("SELECT COUNT(*) FROM pesanan WHERE id_pelanggan = ?");
$total_pesanan->execute([$pelanggan_id]);
$jml_total = $total_pesanan->fetchColumn();

$sedang_proses = $db->prepare("SELECT COUNT(*) FROM pesanan WHERE id_pelanggan = ? AND status_pesanan IN ('diterima', 'diproses', 'dicetak')");
$sedang_proses->execute([$pelanggan_id]);
$jml_proses = $sedang_proses->fetchColumn();

$selesai_order = $db->prepare("SELECT COUNT(*) FROM pesanan WHERE id_pelanggan = ? AND status_pesanan = 'selesai'");
$selesai_order->execute([$pelanggan_id]);
$jml_selesai = $selesai_order->fetchColumn();

$total_belanja = $db->prepare("SELECT COALESCE(SUM(total_bayar), 0) FROM pesanan WHERE id_pelanggan = ?");
$total_belanja->execute([$pelanggan_id]);
$jml_belanja = $total_belanja->fetchColumn();

// Ambil 6 pesanan terbaru pelanggan
$stmt_orders = $db->prepare("
    SELECT p.*, pr.nama_produk, pr.gambar AS gambar_produk, pb.status_bayar
    FROM pesanan p
    JOIN produk pr ON p.id_produk = pr.id_produk
    LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
    WHERE p.id_pelanggan = ?
    ORDER BY p.id_pesanan DESC
    LIMIT 6
");
$stmt_orders->execute([$pelanggan_id]);
$my_orders = $stmt_orders->fetchAll();

$page_title = 'Dashboard Pelanggan - Percetakan Melati';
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

    <div class="p-3 p-md-4">
      <!-- Welcome Hero Banner -->
      <div class="card-custom p-4 mb-4 border-0" style="background: linear-gradient(135deg, var(--bg-surface), var(--brand-light));">
        <div class="row align-items-center">
          <div class="col-lg-8">
            <span class="badge badge-soft-success px-3 py-1 mb-2">Member Pelanggan Aktif</span>
            <h3 class="fw-bold mb-1">Halo, <?= clean($_SESSION['pelanggan_name'] ?? 'Pelanggan') ?>!</h3>
            <p class="text-muted mb-0 small">
              Selamat datang di akun Percetakan Melati. Butuh cetak spanduk, brosur custom, kartu nama, atau undangan? Pesan mudah dan pantau proses cetak Anda langsung dari sini.
            </p>
          </div>
          <!-- <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
            <div class="d-flex justify-content-lg-end gap-2">
              <a href="<?= url('customer/produk_request.php') ?>" class="btn btn-brand btn-sm">
                <i class="bi bi-palette me-1"></i> Pesan By Request
              </a>
              <a href="<?= url('customer/produk_terima_jadi.php') ?>" class="btn btn-brand-outline btn-sm">
                <i class="bi bi-layout-text-window me-1"></i> Produk Terima Jadi
              </a>
            </div>
          </div> -->
        </div>
      </div>

      <!-- 4 Cards Statistik Sesuai Gambar 4.59 di PDF -->
      <div class="row g-3 mb-4">
        <!-- Card 1: Total Pesanan -->
        <div class="col-xl-3 col-sm-6">
          <div class="stat-card">
            <div>
              <div class="stat-label">Total Pesanan</div>
              <div class="stat-value text-primary"><?= number_format($jml_total) ?></div>
              <div class="text-muted small mt-1">Pesanan Anda</div>
            </div>
            <div class="stat-icon blue"><i class="bi bi-basket-fill"></i></div>
          </div>
        </div>

        <!-- Card 2: Diproses -->
        <div class="col-xl-3 col-sm-6">
          <div class="stat-card">
            <div>
              <div class="stat-label">Sedang Diproses</div>
              <div class="stat-value text-warning"><?= number_format($jml_proses) ?></div>
              <div class="text-muted small mt-1">Antrian produksi</div>
            </div>
            <div class="stat-icon orange"><i class="bi bi-gear-fill"></i></div>
          </div>
        </div>

        <!-- Card 3: Pesanan Selesai -->
        <div class="col-xl-3 col-sm-6">
          <div class="stat-card">
            <div>
              <div class="stat-label">Pesanan Selesai</div>
              <div class="stat-value text-success"><?= number_format($jml_selesai) ?></div>
              <div class="text-muted small mt-1">Sudah diterima</div>
            </div>
            <div class="stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
          </div>
        </div>

        <!-- Card 4: Total Belanja -->
        <div class="col-xl-3 col-sm-6">
          <div class="stat-card">
            <div>
              <div class="stat-label">Total Pengeluaran</div>
              <div class="stat-value text-brand" style="font-size: 1.45rem;"><?= format_rupiah($jml_belanja) ?></div>
              <div class="text-muted small mt-1">Akumulasi belanja</div>
            </div>
            <div class="stat-icon brown"><i class="bi bi-wallet-fill"></i></div>
          </div>
        </div>
      </div>

      <!-- Tabel / List Pesanan Terbaru Sesuai Gambar 4.59 di PDF -->
      <div class="card-custom p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h5 class="fw-bold mb-0">Pesanan Terbaru Anda</h5>
            <span class="text-muted small">Pantau status pengerjaan cetakan dan nota digital</span>
          </div>
          <a href="<?= url('customer/tracking.php') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-geo-alt me-1"></i> Lacak Status Stepper
          </a>
        </div>

        <?php if (empty($my_orders)): ?>
          <div class="text-center py-5 text-muted">
            <i class="bi bi-cart-x display-4 mb-2 text-secondary"></i>
            <h6 class="fw-bold">Belum Ada Pesanan</h6>
            <p class="small">Anda belum memiliki riwayat pesanan di Percetakan Melati.</p>
            <a href="<?= url('customer/produk_request.php') ?>" class="btn btn-brand btn-sm mt-2">Mulai Pesan Sekarang</a>
          </div>
        <?php else: ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($my_orders as $mo): ?>
              <div class="p-3 rounded border bg-light d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-3">
                  <div class="rounded border overflow-hidden bg-white flex-shrink-0" style="width: 70px; height: 60px;">
                    <img src="<?= asset('img/products/' . ($mo['gambar_produk'] ?: 'banner-outdoor.svg')) ?>" alt="<?= clean($mo['nama_produk']) ?>" class="w-100 h-100 object-fit-cover">
                  </div>
                  <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                      <span class="fw-bold font-monospace text-brand"><?= clean($mo['kode_pesanan']) ?></span>
                      <?php if ($mo['jenis_pesanan'] === 'by_request'): ?>
                        <span class="badge badge-soft-primary" style="font-size: 0.7rem;">By Request</span>
                      <?php else: ?>
                        <span class="badge badge-soft-success" style="font-size: 0.7rem;">Terima Jadi</span>
                      <?php endif; ?>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark"><?= clean($mo['nama_produk']) ?></h6>
                    <div class="small text-muted">
                      Jumlah: <strong><?= $mo['jumlah_pesanan'] ?> pcs</strong> &bull; <?= tanggal_indo($mo['tanggal_pesan']) ?>
                    </div>
                  </div>
                </div>

                <div class="d-flex align-items-center justify-content-between justify-content-md-end gap-4">
                  <div class="text-md-end">
                    <div class="fw-bold text-brand fs-5"><?= format_rupiah($mo['total_bayar']) ?></div>
                    <div><?= status_badge($mo['status_pesanan']) ?></div>
                  </div>
                  <div class="btn-group btn-group-sm">
                    <a href="<?= url('customer/pesanan_detail.php?id=' . $mo['id_pesanan']) ?>" class="btn btn-outline-secondary" title="Detail Pesanan">
                      <i class="bi bi-eye"></i> Detail
                    </a>
                    <a href="<?= url('customer/tracking.php?id=' . $mo['id_pesanan']) ?>" class="btn btn-brand" title="Lacak Stepper">
                      <i class="bi bi-geo-alt"></i> Lacak
                    </a>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<div class="toast-container-custom toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
