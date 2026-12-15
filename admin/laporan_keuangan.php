<?php
// admin/laporan_keuangan.php - Laporan Keuangan Per Tahun & Omset Bulanan (Sesuai Gambar 4.55 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$db = get_db();
$tahun = (int)($_GET['tahun'] ?? date('Y'));

// Buat array 12 bulan
$bulan_list = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Ambil semua pembayaran LUNAS pada tahun terpilih (query disesuaikan driver database)
if (DB_DRIVER === 'mysql') {
    // MySQL / MariaDB (XAMPP)
    $sql_rows = "
        SELECT MONTH(tanggal_pembayaran) AS bulan, total_harga, jumlah_dp,
               metode_pembayaran, metode_pelunasan
        FROM pembayaran
        WHERE status_bayar = 'lunas' AND YEAR(tanggal_pembayaran) = ?
    ";
    $param_tahun = $tahun;

    $sql_tahun = "
        SELECT DISTINCT YEAR(tanggal_pembayaran) AS th
        FROM pembayaran
        WHERE status_bayar = 'lunas' AND tanggal_pembayaran IS NOT NULL
    ";
} else {
    // SQLite
    $sql_rows = "
        SELECT CAST(strftime('%m', tanggal_pembayaran) AS INTEGER) AS bulan, total_harga, jumlah_dp,
               metode_pembayaran, metode_pelunasan
        FROM pembayaran
        WHERE status_bayar = 'lunas' AND strftime('%Y', tanggal_pembayaran) = ?
    ";
    $param_tahun = (string)$tahun;

    $sql_tahun = "
        SELECT DISTINCT CAST(strftime('%Y', tanggal_pembayaran) AS INTEGER) AS th
        FROM pembayaran
        WHERE status_bayar = 'lunas' AND tanggal_pembayaran IS NOT NULL
    ";
}

// Samakan penulisan metode bayar menjadi: tunai | qris | transfer
function normalisasi_metode($m) {
    $m = strtolower(trim((string)$m));
    if (in_array($m, ['tunai', 'cash'], true)) return 'tunai';
    if ($m === 'qris') return 'qris';
    if (in_array($m, ['transfer', 'tf', 'transfer_bank', 'bank_transfer'], true)) return 'transfer';
    return 'transfer'; // metode lain dari Midtrans (VA, e-wallet, dll.) dihitung ke non-tunai
}

$stmt = $db->prepare($sql_rows);
$stmt->execute([$param_tahun]);
$rows_lunas = $stmt->fetchAll();

// Daftar tahun untuk dropdown (dari data asli + tahun berjalan + tahun terpilih)
$daftar_tahun = array_map('intval', $db->query($sql_tahun)->fetchAll(PDO::FETCH_COLUMN));
$daftar_tahun[] = (int)date('Y');
$daftar_tahun[] = $tahun;
$daftar_tahun = array_values(array_unique(array_filter($daftar_tahun)));
rsort($daftar_tahun);

// Susun laporan 12 bulan (bulan tanpa transaksi = 0)
$laporan_bulanan = [];
for ($m = 1; $m <= 12; $m++) {
    $laporan_bulanan[$m] = [
        'nama_bulan' => $bulan_list[$m],
        'omset'      => 0.0,
        'transaksi'  => 0,
        'tunai'      => 0.0,
        'qris'       => 0.0,
        'transfer'   => 0.0,
    ];
}

foreach ($rows_lunas as $r) {
    $m     = (int)$r['bulan'];
    $total = (float)$r['total_harga'];
    $dp    = (float)($r['jumlah_dp'] ?? 0);
    $m_awal = normalisasi_metode($r['metode_pembayaran']);

    if ($dp > 0 && $dp < $total) {
        // Pembayaran DP + pelunasan: DP masuk metode awal, sisanya masuk metode pelunasan
        $m_lunas = !empty($r['metode_pelunasan']) ? normalisasi_metode($r['metode_pelunasan']) : $m_awal;
        $laporan_bulanan[$m][$m_awal]  += $dp;
        $laporan_bulanan[$m][$m_lunas] += ($total - $dp);
    } else {
        $laporan_bulanan[$m][$m_awal] += $total;
    }
    $laporan_bulanan[$m]['omset']     += $total;
    $laporan_bulanan[$m]['transaksi'] += 1;
}

$total_tahunan   = 0;
$total_transaksi = 0;
$total_metode    = ['tunai' => 0.0, 'qris' => 0.0, 'transfer' => 0.0];
foreach ($laporan_bulanan as $d) {
    $total_tahunan   += $d['omset'];
    $total_transaksi += $d['transaksi'];
    foreach ($total_metode as $k => $_) { $total_metode[$k] += $d[$k]; }
}

$rata_rata_bulanan = $total_tahunan / 12;

// Admin yang sedang mengakses / bertugas mencetak laporan
$admin_user  = get_current_user_data() ?? [];
$nama_admin  = $admin_user['nama_lengkap'] ?? 'Administrator Melati';
$waktu_cetak = date('d-m-Y H:i');
$page_title = 'Laporan Keuangan Tahunan ' . $tahun;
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
      <!-- Header Laporan & Tombol Download Sesuai Gambar 4.55 di PDF -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
          <h4 class="fw-bold mb-1">Laporan Keuangan & Omset Percetakan</h4>
          <!-- <p class="text-muted small mb-0">Rekap pendapatan usaha per bulan dan unduh laporan resmi tahunan</p> -->
          <!-- <p class="small mb-0 mt-1"><i class="bi bi-person-badge me-1"></i>Admin bertugas: <strong><?= clean($nama_admin) ?></strong></p> -->
        </div>
        <div class="d-flex align-items-center gap-2">
          <!-- Filter Tahun -->
          <form method="GET" class="d-flex align-items-center gap-2">
            <select name="tahun" class="form-select form-select-sm" onchange="this.form.submit()">
              <?php foreach ($daftar_tahun as $th): ?>
                <option value="<?= $th ?>" <?= $tahun == $th ? 'selected' : '' ?>>Tahun <?= $th ?></option>
              <?php endforeach; ?>
            </select>
          </form>

          <button type="button" class="btn btn-brand btn-sm" onclick="window.print()">
            <i class="bi bi-download me-1"></i> Download / Cetak Laporan
          </button>
        </div>
      </div>

      <!-- Ringkasan Keuangan Top Cards -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="stat-card">
            <div>
              <div class="stat-label">Total Omset Tahun <?= $tahun ?></div>
              <div class="stat-value text-brand"><?= format_rupiah($total_tahunan) ?></div>
              <div class="text-muted small mt-1"><i class="bi bi-graph-up-arrow text-success"></i> <?= $total_transaksi ?> transaksi lunas</div>
            </div>
            <div class="stat-icon green"><i class="bi bi-cash-stack"></i></div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="stat-card">
            <div>
              <div class="stat-label">Rata-rata Omset Per Bulan</div>
              <div class="stat-value text-dark"><?= format_rupiah($rata_rata_bulanan) ?></div>
              <div class="text-muted small mt-1"><i class="bi bi-calendar3 text-primary"></i> Total omset dibagi 12 bulan</div>
            </div>
            <div class="stat-icon blue"><i class="bi bi-calculator-fill"></i></div>
          </div>
        </div>
      </div>

      <!-- Ringkasan Omset Per Metode Pembayaran -->
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="card-custom p-3">
            <div class="text-muted small"><i class="bi bi-cash-coin me-1"></i> Omset Tunai (Cash) <?= $tahun ?></div>
            <div class="fw-bold fs-5 text-brand"><?= format_rupiah($total_metode['tunai']) ?></div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card-custom p-3">
            <div class="text-muted small"><i class="bi bi-qr-code me-1"></i> Omset QRIS <?= $tahun ?></div>
            <div class="fw-bold fs-5 text-brand"><?= format_rupiah($total_metode['qris']) ?></div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card-custom p-3">
            <div class="text-muted small"><i class="bi bi-bank me-1"></i> Omset Transfer <?= $tahun ?></div>
            <div class="fw-bold fs-5 text-brand"><?= format_rupiah($total_metode['transfer']) ?></div>
          </div>
        </div>
      </div>

      <!-- Tabel Laporan Keuangan Sesuai Gambar 4.55 di PDF -->
      <div class="card-custom p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
          <div>
            <h5 class="fw-bold mb-0">Rincian Omset Keuangan Bulanan (Tahun <?= $tahun ?>)</h5>
            <span class="text-muted small">CV. Percetakan Melati &bull; Sistem Pemesanan By Request & Terima Jadi</span>
          </div>
          <span class="badge badge-soft-success px-3 py-1">Status: Terverifikasi</span>
        </div>

        <div class="table-responsive">
          <table class="table-modern">
            <thead>
              <tr>
                <th style="width: 80px;">No</th>
                <th>Bulan</th>
                <th>Jumlah Transaksi</th>
                <th>Status Pembukuan</th>
                <th class="text-end">Tunai (Cash)</th>
                <th class="text-end">QRIS</th>
                <th class="text-end">Transfer</th>
                <th class="text-end">Total Omset</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($laporan_bulanan as $m => $data): ?>
                <tr>
                  <td>
                    <span class="fw-bold text-muted"><?= sprintf("%02d", $m) ?></span>
                  </td>
                  <td>
                    <div class="fw-bold text-dark"><?= $data['nama_bulan'] ?></div>
                    <span class="text-muted small">Periode <?= $tahun ?></span>
                  </td>
                  <td>
                    <span class="badge badge-soft-secondary px-3 py-1">
                      <?= $data['transaksi'] ?> Transaksi
                    </span>
                  </td>
                  <td>
                    <?php if ($data['omset'] > 0): ?>
                      <span class="badge-soft-success status-pill"><i class="bi bi-check-circle-fill me-1"></i>Tercatat</span>
                    <?php else: ?>
                      <span class="badge-soft-secondary status-pill">Belum Ada Transaksi</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end"><?= $data['tunai'] > 0 ? format_rupiah($data['tunai']) : '<span class="text-muted">-</span>' ?></td>
                  <td class="text-end"><?= $data['qris'] > 0 ? format_rupiah($data['qris']) : '<span class="text-muted">-</span>' ?></td>
                  <td class="text-end"><?= $data['transfer'] > 0 ? format_rupiah($data['transfer']) : '<span class="text-muted">-</span>' ?></td>
                  <td class="text-end fw-bold fs-6 text-brand">
                    <?= format_rupiah($data['omset']) ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr class="fw-bold fs-6 border-top">
                <td colspan="4" class="text-end pt-3">TOTAL KESELURUHAN OMSET TAHUN <?= $tahun ?>:</td>
                <td class="text-end pt-3"><?= format_rupiah($total_metode['tunai']) ?></td>
                <td class="text-end pt-3"><?= format_rupiah($total_metode['qris']) ?></td>
                <td class="text-end pt-3"><?= format_rupiah($total_metode['transfer']) ?></td>
                <td class="text-end pt-3 text-brand fs-5"><?= format_rupiah($total_tahunan) ?></td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- Keterangan petugas & tanda tangan (ikut tercetak) -->
        <div class="d-flex justify-content-between align-items-end mt-4 pt-3 border-top">
          <div class="text-muted small">
            Dicetak/diakses oleh: <strong class="text-dark"><?= clean($nama_admin) ?></strong><br>
            Waktu: <?= $waktu_cetak ?> WIB
          </div>
          <div class="text-center small" style="min-width: 200px;">
            <div class="mb-5">Admin Bertugas,</div>
            <div class="fw-bold text-decoration-underline"><?= clean($nama_admin) ?></div>
          </div>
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