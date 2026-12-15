<?php
// admin/index.php - Dashboard Admin Percetakan Melati (Sesuai Gambar 4.45 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$page_title = 'Dashboard Admin - Percetakan Melati';
$db = get_db();

// 1. Ambil Ringkasan Statistik
$total_masuk = $db->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
$total_diproses = $db->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN ('diterima', 'diproses', 'dicetak')")->fetchColumn();
$total_selesai = $db->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'selesai'")->fetchColumn();
$total_omset = $db->query("SELECT COALESCE(SUM(total_harga), 0) FROM pembayaran WHERE status_bayar = 'lunas'")->fetchColumn();

// 2. Ambil 7 Pesanan Terbaru
$stmt_orders = $db->query("
    SELECT p.*, pel.nama_lengkap AS nama_pelanggan, pel.email AS email_pelanggan, pr.nama_produk 
    FROM pesanan p
    JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
    JOIN produk pr ON p.id_produk = pr.id_produk
    ORDER BY p.id_pesanan DESC 
    LIMIT 7
");
$recent_orders = $stmt_orders->fetchAll();

// 3. Hitung per jenis pesanan
$stmt_by_type = $db->query("
    SELECT jenis_pesanan, COUNT(*) as jml, SUM(total_bayar) as total 
    FROM pesanan 
    GROUP BY jenis_pesanan
");
$orders_by_type = $stmt_by_type->fetchAll();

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
  <!-- Sidebar Admin -->
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <!-- Main Content Area -->
  <main class="main-content">
    <!-- Topbar Admin -->
    <?php include __DIR__ . '/../includes/admin_topbar.php'; ?>

    <div class="p-3 p-md-4">
      <!-- Welcome Banner -->
      <div class="card-custom p-4 mb-4 border-0" style="background: linear-gradient(135deg, var(--bg-surface), var(--brand-light));">
        <div class="row align-items-center">
          <div class="col-lg-8">
            <!-- <span class="badge badge-soft-primary px-3 py-1 mb-2">Panel Operasional Aktif</span> -->
            <h3 class="fw-bold mb-1">Halo, Selamat Datang di Percetakan Melati!</h3>
            <p class="text-muted mb-0 small">
              Kelola pesanan pelanggan dengan cepat, pantau alur produksi <strong>By Request</strong> & <strong>Terima Jadi</strong>, serta rekapan keuangan dalam satu dasbor terpadu.
            </p>
          </div>
          <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
            <div class="d-flex justify-content-lg-end gap-2">
              <a href="<?= url('admin/pesanan.php') ?>" class="btn btn-brand btn-sm">
                <i class="bi bi-inbox me-1"></i> Periksa Pesanan Masuk
              </a>
              <a href="<?= url('admin/laporan_keuangan.php') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- 4 Analytics Metric Cards (Sesuai Gambar 4.45 di PDF) -->
      <div class="row g-3 mb-4">
        <!-- Card 1: Pesanan Masuk -->
        <div class="col-xl-3 col-sm-6">
          <div class="stat-card">
            <div>
              <div class="stat-label">Total Pesanan Masuk</div>
              <div class="stat-value text-primary"><?= number_format($total_masuk) ?></div>
              <div class="text-muted small mt-1"><i class="bi bi-arrow-up-right text-success"></i> Seluruh riwayat order</div>
            </div>
            <div class="stat-icon blue">
              <i class="bi bi-inboxes-fill"></i>
            </div>
          </div>
        </div>

        <!-- Card 2: Pesanan Sedang Diproses -->
        <div class="col-xl-3 col-sm-6">
          <div class="stat-card">
            <div>
              <div class="stat-label">Pesanan Diproses</div>
              <div class="stat-value text-warning"><?= number_format($total_diproses) ?></div>
              <div class="text-muted small mt-1"><i class="bi bi-hourglass-split text-warning"></i> Diterima / Dicetak</div>
            </div>
            <div class="stat-icon orange">
              <i class="bi bi-gear-wide-connected"></i>
            </div>
          </div>
        </div>

        <!-- Card 3: Pesanan Selesai -->
        <div class="col-xl-3 col-sm-6">
          <div class="stat-card">
            <div>
              <div class="stat-label">Pesanan Selesai</div>
              <div class="stat-value text-success"><?= number_format($total_selesai) ?></div>
              <div class="text-muted small mt-1"><i class="bi bi-check-all text-success"></i> Telah diambil / dikirim</div>
            </div>
            <div class="stat-icon green">
              <i class="bi bi-check-circle-fill"></i>
            </div>
          </div>
        </div>

        <!-- Card 4: Total Pendapatan / Omset -->
        <div class="col-xl-3 col-sm-6">
          <div class="stat-card">
            <div>
              <div class="stat-label">Total Pendapatan</div>
              <div class="stat-value text-brand" style="font-size: 1.45rem;"><?= format_rupiah($total_omset) ?></div>
              <div class="text-muted small mt-1"><i class="bi bi-patch-check-fill text-success"></i> Transaksi terverifikasi</div>
            </div>
            <div class="stat-icon brown">
              <i class="bi bi-wallet2"></i>
            </div>
          </div>
        </div>
      </div>

      <!-- Row: Ringkasan Jenis Layanan & Shortcut Aksi -->
      <div class="row g-4 mb-4">
        <!-- Breakdown By Request vs Terima Jadi -->
        <div class="col-lg-6">
          <div class="card-custom p-4 h-100">
            <h5 class="fw-bold mb-3 d-flex align-items-center justify-content-between">
              <span>Distribusi Layanan Pemesanan</span>
              <span class="badge badge-soft-secondary">Aktif</span>
            </h5>
            <div class="row g-3">
              <div class="col-6">
                <div class="p-3 rounded border" style="background: var(--bg-surface); border-color: var(--border-color) !important;">
                  <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge badge-soft-primary"><i class="bi bi-palette"></i> By Request</span>
                  </div>
                  <h4 class="fw-bold mb-0">
                    <?php 
                      $req_count = 0;
                      foreach ($orders_by_type as $obt) {
                        if ($obt['jenis_pesanan'] === 'by_request') $req_count = $obt['jml'];
                      }
                      echo $req_count . ' Pesanan';
                    ?>
                  </h4>
                  <p class="text-muted small mb-0 mt-1">Upload desain sendiri & kustom bahan</p>
                </div>
              </div>
              <div class="col-6">
                <div class="p-3 rounded border" style="background: var(--bg-surface); border-color: var(--border-color) !important;">
                  <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge badge-soft-success"><i class="bi bi-layout-text-window"></i> Terima Jadi</span>
                  </div>
                  <h4 class="fw-bold mb-0">
                    <?php 
                      $tj_count = 0;
                      foreach ($orders_by_type as $obt) {
                        if ($obt['jenis_pesanan'] === 'terima_jadi') $tj_count = $obt['jml'];
                      }
                      echo $tj_count . ' Pesanan';
                    ?>
                  </h4>
                  <p class="text-muted small mb-0 mt-1">Pilihan template instan siap cetak</p>
                </div>
              </div>
            </div>
            <div class="mt-3 text-end">
              <a href="<?= url('admin/pesanan.php') ?>" class="small fw-semibold text-brand">
                Lihat Rincian Seluruh Pesanan <i class="bi bi-arrow-right"></i>
              </a>
            </div>
          </div>
        </div>

        <!-- Quick Production Management Shortcut -->
        <div class="col-lg-6">
          <div class="card-custom p-4 h-100">
            <h5 class="fw-bold mb-3">Aksi Cepat Manajemen Percetakan</h5>
            <div class="row g-2">
              <div class="col-sm-6">
                <a href="<?= url('admin/produk_tambah.php') ?>" class="btn btn-outline-secondary w-100 p-3 text-start d-flex align-items-center gap-3">
                  <div class="stat-icon brown" style="width: 42px; height: 42px; font-size: 1.2rem;">
                    <i class="bi bi-plus-square-fill"></i>
                  </div>
                  <div>
                    <div class="fw-bold small text-dark">Tambah Produk</div>
                    <div class="text-muted" style="font-size: 0.75rem;">Tersedia By Request & Terima Jadi</div>
                  </div>
                </a>
              </div>
              <div class="col-sm-6">
                <a href="<?= url('admin/chat.php') ?>" class="btn btn-outline-secondary w-100 p-3 text-start d-flex align-items-center gap-3">
                  <div class="stat-icon orange" style="width: 42px; height: 42px; font-size: 1.2rem;">
                    <i class="bi bi-chat-left-dots-fill"></i>
                  </div>
                  <div>
                    <div class="fw-bold small text-dark">Pesan Pelanggan</div>
                    <div class="text-muted" style="font-size: 0.75rem;">Konsultasi & revisi desain</div>
                  </div>
                </a>
              </div>
              <div class="col-sm-6">
                <a href="<?= url('admin/ulasan.php') ?>" class="btn btn-outline-secondary w-100 p-3 text-start d-flex align-items-center gap-3">
                  <div class="stat-icon brown" style="width: 42px; height: 42px; font-size: 1.2rem;">
                    <i class="bi bi-star-half"></i>
                  </div>
                  <div>
                    <div class="fw-bold small text-dark">Balas Ulasan</div>
                    <div class="text-muted" style="font-size: 0.75rem;">Review & kepuasan pembeli</div>
                  </div>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabel Pesanan Terbaru (Sesuai Gambar 4.45 di PDF) -->
      <div class="card-custom p-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
          <div>
            <h5 class="fw-bold mb-0">Pesanan Terbaru</h5>
            <span class="text-muted small">Daftar transaksi yang baru saja masuk ke sistem</span>
          </div>
          <div class="d-flex align-items-center gap-2">
            <input type="text" class="form-control form-control-sm table-search-input" data-table="recentOrdersTable" placeholder="Cari pesanan..." style="width: 200px;">
            <a href="<?= url('admin/pesanan.php') ?>" class="btn btn-brand btn-sm">Lihat Semua</a>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table-modern" id="recentOrdersTable">
            <thead>
              <tr>
                <th>No. Pesanan</th>
                <th>Pelanggan</th>
                <th>Produk</th>
                <th>Jenis</th>
                <th>Tanggal</th>
                <th>Total Biaya</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recent_orders)): ?>
                <tr>
                  <td colspan="8" class="text-center py-4 text-muted">Belum ada pesanan masuk.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($recent_orders as $o): ?>
                  <tr>
                    <td>
                      <span class="fw-bold font-monospace text-brand"><?= clean($o['kode_pesanan']) ?></span>
                    </td>
                    <td>
                      <div class="fw-semibold"><?= clean($o['nama_pelanggan']) ?></div>
                      <div class="text-muted small" style="font-size: 0.75rem;"><?= clean($o['email_pelanggan']) ?></div>
                    </td>
                    <td>
                      <div class="fw-semibold text-truncate" style="max-width: 180px;"><?= clean($o['nama_produk']) ?></div>
                      <span class="text-muted small">Qty: <?= $o['jumlah_pesanan'] ?></span>
                    </td>
                    <td>
                      <?php if ($o['jenis_pesanan'] === 'by_request'): ?>
                        <span class="badge badge-soft-primary"><i class="bi bi-palette me-1"></i>By Request</span>
                      <?php else: ?>
                        <span class="badge badge-soft-success"><i class="bi bi-layout-text-window me-1"></i>Terima Jadi</span>
                      <?php endif; ?>
                    </td>
                    <td class="small text-muted"><?= tanggal_indo($o['tanggal_pesan']) ?></td>
                    <td class="fw-bold text-dark"><?= format_rupiah($o['total_bayar']) ?></td>
                    <td><?= status_badge($o['status_pesanan']) ?></td>
                    <td class="text-end">
                      <a href="<?= url('admin/pesanan_detail.php?id=' . $o['id_pesanan']) ?>" class="btn btn-sm btn-outline-secondary" title="Detail & Status">
                        <i class="bi bi-eye"></i> Detail
                      </a>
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

<!-- Toast Container & Scripts -->
<div class="toast-container-custom toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
