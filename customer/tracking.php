<?php
// customer/tracking.php - Pelacak Status Pesanan Live Stepper & Barcode Pengambilan

require_once __DIR__ . '/../includes/auth_check.php';
require_customer();

$db = get_db();
$pelanggan_id = $_SESSION['pelanggan_id'];
$id_pesanan = (int)($_GET['id'] ?? 0);

// Ambil semua pesanan pelanggan untuk dropdown
$stmt_all = $db->prepare("SELECT id_pesanan, kode_pesanan, status_pesanan FROM pesanan WHERE id_pelanggan = ? ORDER BY id_pesanan DESC");
$stmt_all->execute([$pelanggan_id]);
$all_orders = $stmt_all->fetchAll();

if ($id_pesanan === 0 && !empty($all_orders)) {
    $id_pesanan = $all_orders[0]['id_pesanan'];
}

// Ambil pesanan terpilih
$order = null;
if ($id_pesanan > 0) {
    $stmt = $db->prepare("
        SELECT p.*, pr.nama_produk, pr.kategori_produk, pr.gambar AS gambar_produk,
               pb.metode_pembayaran, pb.status_bayar
        FROM pesanan p
        JOIN produk pr ON p.id_produk = pr.id_produk
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
        WHERE p.id_pesanan = ? AND p.id_pelanggan = ?
    ");
    $stmt->execute([$id_pesanan, $pelanggan_id]);
    $order = $stmt->fetch();
}

$status_steps = ['diterima', 'diproses', 'dicetak', 'selesai'];
$current_status_idx = $order ? array_search($order['status_pesanan'], $status_steps) : 0;
if ($current_status_idx === false) $current_status_idx = 0;

$page_title = 'Pelacakan Status Pesanan - Percetakan Melati';
$active_nav = 'tracking';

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
  <div class="mx-auto" style="max-width: 860px;">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= url('customer/index.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item active">Cek Status Pesanan</li>
      </ol>
    </nav>

    <!-- Header & Dropdown Pilihan Pesanan -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
      <div>
        <h3 class="fw-bold mb-1"><i class="bi bi-geo-alt-fill text-brand me-1"></i> Cek Status Pesanan Real-time</h3>
        <p class="text-muted small mb-0">Pantau proses cetak dan tunjukkan barcode nota saat pengambilan di toko</p>
      </div>

      <?php if (!empty($all_orders)): ?>
        <form method="GET" class="d-flex align-items-center gap-2">
          <label class="small text-muted text-nowrap">Pilih Pesanan:</label>
          <select name="id" class="form-select form-select-sm" onchange="this.form.submit()">
            <?php foreach ($all_orders as $ao): ?>
              <option value="<?= $ao['id_pesanan'] ?>" <?= $ao['id_pesanan'] == $id_pesanan ? 'selected' : '' ?>>
                <?= clean($ao['kode_pesanan']) ?> (<?= ucfirst($ao['status_pesanan']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </form>
      <?php endif; ?>
    </div>

    <?php if (!$order): ?>
      <div class="card-custom p-5 text-center text-muted">
        <i class="bi bi-inbox display-3 text-secondary mb-3"></i>
        <h5>Belum Ada Pesanan yang Dicek Statusnya</h5>
        <p class="small">Lakukan pemesanan pertama Anda sekarang untuk memantau status secara live.</p>
        <a href="<?= url('customer/produk_request.php') ?>" class="btn btn-brand btn-sm mt-2">Mulai Pesan</a>
      </div>
    <?php else: ?>
      <!-- Card Stepper Pelacakan Live -->
      <div class="card-custom p-4 p-md-5 mb-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4 pb-3 border-bottom">
          <div>
            <span class="text-muted small">Nomor Resi / Pesanan:</span>
            <h4 class="fw-bold font-monospace text-brand mb-0"><?= clean($order['kode_pesanan']) ?></h4>
          </div>
          <div class="text-sm-end">
            <span class="text-muted small d-block">Status Saat Ini:</span>
            <?= status_badge($order['status_pesanan']) ?>
          </div>
        </div>

        <!-- Visual Stepper Progress Bar -->
        <div class="order-stepper">
          <div class="stepper-progress" style="width: <?= ($current_status_idx / 3) * 100 ?>%;"></div>

          <div class="stepper-step <?= $current_status_idx >= 0 ? ($current_status_idx > 0 ? 'completed' : 'active') : '' ?>">
            <div class="stepper-icon"><i class="bi bi-inbox-fill"></i></div>
            <div class="stepper-label">1. Pesanan Diterima</div>
            <div class="text-muted" style="font-size: 0.72rem;">Menunggu antrian</div>
          </div>

          <div class="stepper-step <?= $current_status_idx >= 1 ? ($current_status_idx > 1 ? 'completed' : 'active') : '' ?>">
            <div class="stepper-icon"><i class="bi bi-gear-fill"></i></div>
            <div class="stepper-label">2. Diproses</div>
            <div class="text-muted" style="font-size: 0.72rem;">Cek file & layout</div>
          </div>

          <div class="stepper-step <?= $current_status_idx >= 2 ? ($current_status_idx > 2 ? 'completed' : 'active') : '' ?>">
            <div class="stepper-icon"><i class="bi bi-printer-fill"></i></div>
            <div class="stepper-label">3. Dicetak</div>
            <div class="text-muted" style="font-size: 0.72rem;">Mesin & cutting</div>
          </div>

          <div class="stepper-step <?= $current_status_idx >= 3 ? 'completed active' : '' ?>">
            <div class="stepper-icon"><i class="bi bi-check2-circle"></i></div>
            <div class="stepper-label">4. Selesai</div>
            <div class="text-muted" style="font-size: 0.72rem;">Siap diambil/antar</div>
          </div>
        </div>

        <!-- Penjelasan Status Dinamis -->
        <div class="p-3 rounded border bg-light mt-4 d-flex align-items-center gap-3">
          <div class="sidebar-brand-icon flex-shrink-0" style="width: 45px; height: 45px; border-radius: 12px; font-size: 1.3rem;">
            <i class="bi bi-info-circle"></i>
          </div>
          <div>
            <?php if ($order['status_pesanan'] === 'diterima'): ?>
              <div class="fw-bold text-dark">Pesanan Anda telah masuk ke sistem Percetakan Melati.</div>
              <div class="text-muted small">Operator kami sedang mereview spesifikasi file cetak Anda.</div>
            <?php elseif ($order['status_pesanan'] === 'diproses'): ?>
              <div class="fw-bold text-dark">File sedang disiapkan & masuk antrian cetak mesin.</div>
              <div class="text-muted small">Tahap pra-cetak, pembuatan plat/proofing file resolusi tinggi.</div>
            <?php elseif ($order['status_pesanan'] === 'dicetak'): ?>
              <div class="fw-bold text-dark">Pesanan sedang dalam proses percetakan & finishing.</div>
              <div class="text-muted small">Sedang melalui proses cetak mesin, laminasi, dan pemotongan rapi.</div>
            <?php elseif ($order['status_pesanan'] === 'selesai'): ?>
              <div class="fw-bold text-success">Pesanan telah selesai dicetak & siap diambil!</div>
              <div class="text-muted small">Silakan bawa barcode di bawah ke kasir Percetakan Melati.</div>
            <?php else: ?>
              <div class="fw-bold text-danger">Pesanan dibatalkan atau ditolak.</div>
              <div class="text-muted small">Silakan hubungi customer service via live chat untuk bantuan.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Card Barcode Pengambilan & Quick Actions -->
      <div class="row g-4">
        <!-- Barcode Pengambilan di Toko -->
        <div class="col-md-6">
          <div class="card-custom p-4 text-center h-100 d-flex flex-column justify-content-center">
            <h6 class="fw-bold mb-2">Barcode Pengambilan di Kasir</h6>
            <p class="text-muted small mb-3">Tunjukkan kode QR / Barcode ini ke staf Percetakan Melati untuk serah terima pesanan.</p>

            <div class="barcode-box mx-auto mb-2">
              <!-- Barcode SVG Simulation -->
              <svg width="220" height="60" viewBox="0 0 220 60">
                <rect x="10" y="5" width="4" height="45" fill="#1E293B"/>
                <rect x="18" y="5" width="2" height="45" fill="#1E293B"/>
                <rect x="24" y="5" width="6" height="45" fill="#1E293B"/>
                <rect x="34" y="5" width="2" height="45" fill="#1E293B"/>
                <rect x="40" y="5" width="4" height="45" fill="#1E293B"/>
                <rect x="48" y="5" width="6" height="45" fill="#1E293B"/>
                <rect x="58" y="5" width="2" height="45" fill="#1E293B"/>
                <rect x="64" y="5" width="4" height="45" fill="#1E293B"/>
                <rect x="74" y="5" width="8" height="45" fill="#1E293B"/>
                <rect x="86" y="5" width="2" height="45" fill="#1E293B"/>
                <rect x="92" y="5" width="4" height="45" fill="#1E293B"/>
                <rect x="102" y="5" width="6" height="45" fill="#1E293B"/>
                <rect x="112" y="5" width="2" height="45" fill="#1E293B"/>
                <rect x="118" y="5" width="4" height="45" fill="#1E293B"/>
                <rect x="126" y="5" width="8" height="45" fill="#1E293B"/>
                <rect x="138" y="5" width="2" height="45" fill="#1E293B"/>
                <rect x="144" y="5" width="6" height="45" fill="#1E293B"/>
                <rect x="154" y="5" width="4" height="45" fill="#1E293B"/>
                <rect x="164" y="5" width="2" height="45" fill="#1E293B"/>
                <rect x="170" y="5" width="6" height="45" fill="#1E293B"/>
                <rect x="180" y="5" width="4" height="45" fill="#1E293B"/>
                <rect x="190" y="5" width="4" height="45" fill="#1E293B"/>
                <rect x="200" y="5" width="6" height="45" fill="#1E293B"/>
              </svg>
              <div class="font-monospace fw-bold small text-muted"><?= clean($order['kode_pesanan']) ?></div>
            </div>
          </div>
        </div>

        <!-- Tombol Aksi Lengkap -->
        <div class="col-md-6">
          <div class="card-custom p-4 h-100 d-flex flex-column justify-content-between">
            <div>
              <h6 class="fw-bold mb-3 pb-2 border-bottom">Bantuan & Dokumen Pesanan</h6>
              <ul class="list-unstyled small text-muted d-flex flex-column gap-2 mb-3">
                <li><i class="bi bi-tag-fill text-brand me-2"></i> Produk: <strong><?= clean($order['nama_produk']) ?></strong></li>
                <li><i class="bi bi-stack text-brand me-2"></i> Kuantitas: <strong><?= $order['jumlah_pesanan'] ?> pcs</strong></li>
                <li><i class="bi bi-cash-coin text-brand me-2"></i> Total: <strong><?= format_rupiah($order['total_bayar']) ?></strong></li>
                <li><i class="bi bi-calendar2-check text-brand me-2"></i> Est. Jadi: <strong><?= tanggal_indo($order['tanggal_pengambilan']) ?></strong></li>
              </ul>
            </div>

            <div class="d-grid gap-2">
              <a href="<?= url('customer/nota.php?id=' . $order['id_pesanan']) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-printer me-1"></i> Cetak / Unduh Nota Resmi
              </a>
              <a href="<?= url('customer/pesanan_detail.php?id=' . $order['id_pesanan']) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-eye me-1"></i> Lihat Spesifikasi Lengkap
              </a>
              <a href="<?= url('customer/chat.php') ?>" class="btn btn-brand btn-sm">
                <i class="bi bi-chat-dots me-1"></i> Chat Customer Service
              </a>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

            </body>
            </html>