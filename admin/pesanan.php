<?php
// admin/pesanan.php - Mengelola Data Pesanan & Status Pesanan (Sesuai Gambar 4.51 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();
require_once __DIR__ . '/../config/whatsapp.php';

$db = get_db();
$filter_status = $_GET['status'] ?? '';
$filter_jenis  = $_GET['jenis'] ?? '';

// Handle Direct Quick Status Change via GET
if (isset($_GET['action']) && $_GET['action'] === 'set_status' && isset($_GET['id']) && isset($_GET['new_status'])) {
    $id_pes = (int)$_GET['id'];
    $new_st = clean($_GET['new_status']);
    $allowed = ['diterima', 'diproses', 'dicetak', 'selesai', 'ditolak'];
    if (in_array($new_st, $allowed)) {
        $stmt_old = $db->prepare("SELECT status_pesanan FROM pesanan WHERE id_pesanan = ?");
        $stmt_old->execute([$id_pes]);
        $old_st = $stmt_old->fetchColumn();

        $stmt_up = $db->prepare("UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?");
        $stmt_up->execute([$new_st, $id_pes]);

        // Jika selesai, pastikan pembayaran lunas
        if ($new_st === 'selesai') {
            $db->prepare("UPDATE pembayaran SET status_bayar = 'lunas' WHERE id_pesanan = ? AND status_bayar <> 'dp'")->execute([$id_pes]);
        }

        // Kirim / siapkan notifikasi WA ke pelanggan (hanya jika status benar-benar berubah)
        if ($old_st !== false && $old_st !== $new_st) {
            notify_order_status_wa($db, $id_pes, $new_st);
        }

        set_flash('success', "Status pesanan #PM-{$id_pes} berhasil diubah menjadi: " . strtoupper($new_st));
    }
    header('Location: ' . url('admin/pesanan.php' . ($filter_status ? '?status=' . $filter_status : '')));
    exit;
}

// Build Query
$sql = "
    SELECT p.*, pel.nama_lengkap AS nama_pelanggan, pel.email AS email_pelanggan, pel.telp_pelanggan,
           pr.nama_produk, pr.gambar AS gambar_produk,
           pb.metode_pembayaran, pb.status_bayar
    FROM pesanan p
    JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
    JOIN produk pr ON p.id_produk = pr.id_produk
    LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
    WHERE 1=1
";
$params = [];

if (!empty($filter_status)) {
    $sql .= " AND p.status_pesanan = ?";
    $params[] = $filter_status;
}

if (!empty($filter_jenis)) {
    $sql .= " AND p.jenis_pesanan = ?";
    $params[] = $filter_jenis;
}

$sql .= " ORDER BY p.id_pesanan DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$page_title = 'Kelola Pesanan - Percetakan Melati';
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
          <h4 class="fw-bold mb-1">Kelola Data Transaksi Pesanan</h4>
          <p class="text-muted small mb-0">Ubah status alur cetak: Diterima &rarr; Diproses &rarr; Dicetak &rarr; Selesai</p>
        </div>
        <div class="d-flex align-items-center gap-2">
          <input type="text" id="orderSearch" class="form-control form-control-sm" placeholder="Cari kode atau pemesan..." style="width: 250px;">
        </div>
      </div>

      <!-- Filter Tabs Status -->
      <div class="card-custom p-3 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
          <ul class="nav nav-pills gap-1">
            <li class="nav-item">
              <a class="nav-link <?= empty($filter_status) ? 'active' : '' ?>" href="<?= url('admin/pesanan.php') ?>">Semua</a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $filter_status === 'diterima' ? 'active' : '' ?>" href="<?= url('admin/pesanan.php?status=diterima') ?>">
                <i class="bi bi-inbox me-1"></i> Diterima
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $filter_status === 'diproses' ? 'active' : '' ?>" href="<?= url('admin/pesanan.php?status=diproses') ?>">
                <i class="bi bi-gear-wide-connected me-1"></i> Diproses
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $filter_status === 'dicetak' ? 'active' : '' ?>" href="<?= url('admin/pesanan.php?status=dicetak') ?>">
                <i class="bi bi-printer me-1"></i> Dicetak
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $filter_status === 'selesai' ? 'active' : '' ?>" href="<?= url('admin/pesanan.php?status=selesai') ?>">
                <i class="bi bi-check2-circle me-1"></i> Selesai
              </a>
            </li>
          </ul>

          <div class="d-flex gap-2">
            <a href="<?= url('admin/pesanan.php?jenis=by_request') ?>" class="btn btn-sm <?= $filter_jenis === 'by_request' ? 'btn-primary' : 'btn-outline-primary' ?>">
              <i class="bi bi-palette me-1"></i> By Request
            </a>
            <a href="<?= url('admin/pesanan.php?jenis=terima_jadi') ?>" class="btn btn-sm <?= $filter_jenis === 'terima_jadi' ? 'btn-success' : 'btn-outline-success' ?>">
              <i class="bi bi-layout-text-window me-1"></i> Terima Jadi
            </a>
          </div>
        </div>
      </div>

      <!-- List Cards Pesanan Sesuai Gambar 4.51 di PDF -->
      <div class="d-flex flex-column gap-3" id="ordersListContainer">
        <?php if (empty($orders)): ?>
          <div class="card-custom p-5 text-center text-muted">
            <i class="bi bi-inbox display-4 mb-3 text-secondary"></i>
            <h5>Tidak Ada Pesanan Ditemukan</h5>
            <p class="small">Belum ada pesanan dengan kriteria filter yang Anda pilih.</p>
          </div>
        <?php else: ?>
          <?php foreach ($orders as $o): ?>
            <div class="card-custom p-3 p-md-4 order-item-row">
              <div class="row align-items-center g-3">
                <!-- Thumbnail & Detail Produk -->
                <div class="col-lg-5 col-md-6 d-flex align-items-center gap-3">
                  <div class="rounded border overflow-hidden bg-light flex-shrink-0" style="width: 80px; height: 70px;">
                    <img src="<?= asset('img/products/' . ($o['gambar_produk'] ?: 'banner-outdoor.svg')) ?>" alt="<?= clean($o['nama_produk']) ?>" class="w-100 h-100 object-fit-cover">
                  </div>
                  <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                      <span class="fw-bold font-monospace text-brand"><?= clean($o['kode_pesanan']) ?></span>
                      <?php if ($o['jenis_pesanan'] === 'by_request'): ?>
                        <span class="badge badge-soft-primary" style="font-size: 0.7rem;">By Request</span>
                      <?php else: ?>
                        <span class="badge badge-soft-success" style="font-size: 0.7rem;">Terima Jadi</span>
                      <?php endif; ?>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark"><?= clean($o['nama_produk']) ?></h6>
                    <div class="small text-muted">
                      <?= clean($o['nama_pelanggan']) ?> &bull; <span class="fw-semibold text-dark"><?= $o['jumlah_pesanan'] ?> pcs</span>
                      <?php if ($o['ukuran']): ?>| <?= clean($o['ukuran']) ?><?php endif; ?>
                    </div>
                  </div>
                </div>

                <!-- Info Biaya & Metode Bayar -->
                <div class="col-lg-3 col-md-6">
                  <div class="small text-muted">Total Pembayaran:</div>
                  <div class="fw-bold fs-5 text-brand"><?= format_rupiah($o['total_bayar']) ?></div>
                  <div class="small text-muted mt-1">
                    Metode: <strong><?= strtoupper($o['metode_pembayaran'] ?? 'QRIS') ?></strong> &bull; <?= status_pembayaran_badge($o['status_bayar'] ?? 'pending') ?>
                  </div>
                </div>

                <!-- Status Saat Ini -->
                <div class="col-lg-2 col-md-6">
                  <div class="small text-muted mb-1">Status Produksi:</div>
                  <div><?= status_badge($o['status_pesanan']) ?></div>
                  <div class="text-muted" style="font-size: 0.72rem; margin-top: 4px;">
                    <?= tanggal_indo($o['tanggal_pesan']) ?>
                  </div>
                </div>

                <!-- Tombol Aksi Cepat (Sesuai Gambar 4.51) -->
                <div class="col-lg-2 col-md-6 text-lg-end">
                  <div class="d-flex flex-column gap-1">
                    <?php if ($o['status_pesanan'] === 'diterima'): ?>
                      <a href="<?= url('admin/pesanan.php?action=set_status&id=' . $o['id_pesanan'] . '&new_status=diproses') ?>" class="btn btn-sm btn-primary">
                        <i class="bi bi-check-lg me-1"></i> Accept (Proses)
                      </a>
                      <a href="<?= url('admin/pesanan.php?action=set_status&id=' . $o['id_pesanan'] . '&new_status=ditolak') ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Tolak pesanan ini?')">
                        <i class="bi bi-x-lg me-1"></i> Decline
                      </a>
                    <?php elseif ($o['status_pesanan'] === 'diproses'): ?>
                      <a href="<?= url('admin/pesanan.php?action=set_status&id=' . $o['id_pesanan'] . '&new_status=dicetak') ?>" class="btn btn-sm btn-info text-white">
                        <i class="bi bi-printer me-1"></i> Mulai Cetak
                      </a>
                    <?php elseif ($o['status_pesanan'] === 'dicetak'): ?>
                      <a href="<?= url('admin/pesanan.php?action=set_status&id=' . $o['id_pesanan'] . '&new_status=selesai') ?>" class="btn btn-sm btn-success">
                        <i class="bi bi-check-circle me-1"></i> Selesaikan Pesanan
                      </a>
                    <?php endif; ?>

                    <a href="<?= url('admin/pesanan_detail.php?id=' . $o['id_pesanan']) ?>" class="btn btn-sm btn-outline-secondary">
                      <i class="bi bi-eye me-1"></i> Detail & Nota
                    </a>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>

          <!-- Pesan jika hasil pencarian kosong -->
          <div class="card-custom p-5 text-center text-muted d-none" id="searchEmpty">
            <i class="bi bi-search display-4 mb-3 text-secondary"></i>
            <h5>Pesanan Tidak Ditemukan</h5>
            <p class="small">Coba gunakan kode pesanan atau nama pemesan lain.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<div class="toast-container-custom toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
(function () {
  var input = document.getElementById('orderSearch');
  var container = document.getElementById('ordersListContainer');
  if (!input || !container) return;

  input.addEventListener('input', function () {
    var q = input.value.toLowerCase().trim();
    var visible = 0;

    container.querySelectorAll('.order-item-row').forEach(function (el) {
      var match = el.textContent.toLowerCase().includes(q);
      el.style.display = match ? '' : 'none';
      if (match) visible++;
    });

    var empty = document.getElementById('searchEmpty');
    if (empty) empty.classList.toggle('d-none', visible > 0);
  });
})();
</script>
</body>
</html>