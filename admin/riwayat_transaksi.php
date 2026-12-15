<?php
// admin/riwayat_transaksi.php - Tampilan Riwayat Transaksi (Sesuai Gambar 4.53 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$db = get_db();

// Ambil riwayat pembayaran & pesanan
$stmt = $db->query("
    SELECT p.*, pel.nama_lengkap AS nama_pelanggan, pel.email AS email_pelanggan,
           pr.nama_produk,
           pb.id_pembayaran, pb.tanggal_pembayaran, pb.metode_pembayaran, pb.status_bayar
    FROM pesanan p
    JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
    JOIN produk pr ON p.id_produk = pr.id_produk
    LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
    ORDER BY p.id_pesanan DESC
");
$transactions = $stmt->fetchAll();

$total_tx = count($transactions);
$total_nominal = array_sum(array_map(fn($t) => $t['total_bayar'], $transactions));

$page_title = 'Riwayat Transaksi - Percetakan Melati';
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
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
          <h4 class="fw-bold mb-1">Riwayat Transaksi Pelanggan</h4>
          <p class="text-muted small mb-0">Rekapitulasi riwayat pembayaran, status nota, dan arsip keuangan</p>
        </div>
        <div class="d-flex align-items-center gap-2">
          <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i> Cetak Rekap Transaksi
          </button>
        </div>
      </div>

      <!-- Ringkasan Transaksi Sesuai Gambar 4.53 di PDF -->
      <div class="card-custom p-4 mb-4">
        <div class="row align-items-center justify-content-between g-3">
          <div class="col-md-5">
            <div class="input-group">
              <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
              <input type="text" class="form-control border-start-0 table-search-input" data-table="transaksiTable" placeholder="Cari nama pelanggan, kode nota, atau produk...">
            </div>
          </div>
          <div class="col-md-7 d-flex justify-content-md-end gap-4">
            <div class="text-md-end">
              <div class="text-muted small">Total Transaksi</div>
              <div class="fw-bold fs-3 font-monospace"><?= $total_tx ?></div>
            </div>
            <div class="border-start ps-4 text-md-end">
              <div class="text-muted small">Total Nilai Transaksi</div>
              <div class="fw-bold fs-3 text-brand"><?= format_rupiah($total_nominal) ?></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabel Transaksi Sesuai Gambar 4.53 di PDF -->
      <div class="card-custom p-4">
        <div class="table-responsive">
          <table class="table-modern" id="transaksiTable">
            <thead>
              <tr>
                <th>No. Pesanan</th>
                <th>Pelanggan</th>
                <th>Produk</th>
                <th>Tgl Pesan</th>
                <th>Tgl Bayar</th>
                <th>Total Bayar</th>
                <th>Jenis Layanan</th>
                <th>Status Bayar</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($transactions)): ?>
                <tr>
                  <td colspan="9" class="text-center py-4 text-muted">Belum ada data transaksi.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($transactions as $t): ?>
                  <tr>
                    <td>
                      <span class="fw-bold font-monospace text-brand"><?= clean($t['kode_pesanan']) ?></span>
                    </td>
                    <td>
                      <div class="fw-semibold"><?= clean($t['nama_pelanggan']) ?></div>
                      <div class="text-muted small" style="font-size: 0.72rem;"><?= clean($t['email_pelanggan']) ?></div>
                    </td>
                    <td>
                      <div class="text-truncate" style="max-width: 170px;"><?= clean($t['nama_produk']) ?></div>
                      <span class="text-muted small">Qty: <?= $t['jumlah_pesanan'] ?></span>
                    </td>
                    <td class="small text-muted"><?= tanggal_indo($t['tanggal_pesan']) ?></td>
                    <td class="small text-muted"><?= $t['tanggal_pembayaran'] ? tanggal_indo($t['tanggal_pembayaran']) : '-' ?></td>
                    <td class="fw-bold text-dark"><?= format_rupiah($t['total_bayar']) ?></td>
                    <td>
                      <?php if ($t['jenis_pesanan'] === 'by_request'): ?>
                        <span class="badge badge-soft-primary">By Request</span>
                      <?php else: ?>
                        <span class="badge badge-soft-success">Terima Jadi</span>
                      <?php endif; ?>
                    </td>
                    <td><?= status_pembayaran_badge($t['status_bayar'] ?? 'pending') ?></td>
                    <td class="text-end">
                      <a href="<?= url('customer/nota.php?id=' . $t['id_pesanan']) ?>" target="_blank" class="btn btn-sm btn-outline-dark" title="Lihat Nota">
                        <i class="bi bi-receipt"></i> Nota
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

<div class="toast-container-custom toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
