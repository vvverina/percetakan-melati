<?php
// customer/pesanan_detail.php - Tampilan Detail Pesanan Pelanggan (Sesuai Gambar 4.65 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/desain_helpers.php';
require_customer();
require_once __DIR__ . '/../includes/midtrans.php';

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT p.*, pr.nama_produk, pr.kategori_produk, pr.gambar AS gambar_produk,
           pb.metode_pembayaran, pb.status_bayar, pb.midtrans_order_id, pb.jumlah_dp, pb.sisa_bayar
    FROM pesanan p
    JOIN produk pr ON p.id_produk = pr.id_produk
    LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
    WHERE p.id_pesanan = ? AND p.id_pelanggan = ?
");
$stmt->execute([$id, $_SESSION['pelanggan_id']]);
$order = $stmt->fetch();

if (!$order) {
    // Cari pesanan terakhir pelanggan jika id tidak cocok
    $stmt_last = $db->prepare("
        SELECT p.*, pr.nama_produk, pr.kategori_produk, pr.gambar AS gambar_produk,
               pb.metode_pembayaran, pb.status_bayar, pb.midtrans_order_id, pb.jumlah_dp, pb.sisa_bayar
        FROM pesanan p
        JOIN produk pr ON p.id_produk = pr.id_produk
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
        WHERE p.id_pelanggan = ?
        ORDER BY p.id_pesanan DESC LIMIT 1
    ");
    $stmt_last->execute([$_SESSION['pelanggan_id']]);
    $order = $stmt_last->fetch();
}

if (!$order) {
    set_flash('info', 'Pesanan tidak ditemukan.');
    header('Location: ' . url('customer/index.php'));
    exit;
}

// Sinkronkan status jika pembayaran Midtrans masih pending (berguna di localhost tanpa webhook)
if (($order['metode_pembayaran'] ?? '') === 'midtrans'
    && ($order['status_bayar'] ?? '') === 'pending'
    && !empty($order['midtrans_order_id'])) {
    try {
        $resp = \Midtrans\Transaction::status($order['midtrans_order_id']);
        $data = json_decode(json_encode($resp), true) ?: [];
        $baru = midtrans_apply_notification(
            $db,
            (int)$order['id_pesanan'],
            'pending',
            (string)$order['midtrans_order_id'],
            $data
        );
        if ($baru) {
            $order['status_bayar'] = $baru;
            if (in_array($baru, ['lunas', 'dp'], true) && $order['status_pesanan'] === 'diterima') {
                $order['status_pesanan'] = 'diproses';
            }
        }
    } catch (\Throwable $e) {
        // Abaikan jika transaksi belum dipilih di Snap (404) atau jaringan gagal
    }
}

$page_title = 'Detail Pesanan: ' . clean($order['kode_pesanan']);
// include __DIR__ . '/../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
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
  <div class="mx-auto" style="max-width: 780px;">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= url('customer/index.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="<?= url('customer/tracking.php') ?>">Lacak Pesanan</a></li>
        <li class="breadcrumb-item active"><?= clean($order['kode_pesanan']) ?></li>
      </ol>
    </nav>

    <!-- Card Detail Pesanan Sesuai Gambar 4.65 di PDF -->
    <div class="card-custom p-4 p-md-5">
      <div class="text-center mb-4 pb-3 border-bottom">
        <h4 class="fw-bold mb-1">Detail Pesanan</h4>
        <span class="text-muted font-monospace small">Nomor Transaksi: <?= clean($order['kode_pesanan']) ?></span>
      </div>

      <!-- Estimasi Selesai Box Sesuai Gambar 4.65 -->
      <div class="p-3 rounded border mb-4 d-flex align-items-center gap-3" style="background: #F0FDF4; border-color: #BBF7D0 !important;">
        <div class="sidebar-brand-icon flex-shrink-0" style="width: 44px; height: 44px; border-radius: 12px; background: #16A34A; color: white;">
          <i class="bi bi-clock-history"></i>
        </div>
        <div>
          <div class="text-muted small">Estimasi Waktu Selesai:</div>
          <div class="fw-bold text-success fs-6">
            <?= tanggal_indo($order['tanggal_pengambilan'] ?: date('Y-m-d', strtotime('+2 days'))) ?> &bull; Pukul 14.00 WIB
          </div>
        </div>
      </div>

      <!-- Rincian Spesifikasi Pesanan Sesuai Gambar 4.65 -->
      <h6 class="fw-bold mb-3 text-muted text-uppercase" style="font-size: 0.8rem; letter-spacing: 0.05em;">Detail Spesifikasi Pesanan</h6>
      <table class="table table-sm table-borderless small mb-4">
        <tr>
          <td class="text-muted" style="width: 180px;"><i class="bi bi-tag me-1"></i> Jenis Produk</td>
          <td class="fw-bold text-dark"><?= clean($order['nama_produk']) ?></td>
        </tr>
        <tr>
          <td class="text-muted"><i class="bi bi-layers me-1"></i> Jumlah Cetak</td>
          <td class="fw-bold text-dark"><?= $order['jumlah_pesanan'] ?> lembar / pcs</td>
        </tr>
        <tr>
          <td class="text-muted"><i class="bi bi-file-earmark me-1"></i> Kertas / Bahan</td>
          <td class="fw-bold text-dark"><?= clean($order['bahan'] ?: 'Art Paper 150gr') ?></td>
        </tr>
        <tr>
          <td class="text-muted"><i class="bi bi-aspect-ratio me-1"></i> Ukuran Cetak</td>
          <td class="fw-bold text-dark"><?= clean($order['ukuran'] ?: 'Standar') ?></td>
        </tr>
        <tr>
          <td class="text-muted"><i class="bi bi-stars me-1"></i> Finishing</td>
          <td class="fw-bold text-dark"><?= clean($order['finishing'] ?: 'Laminasi Doff 2 Sisi') ?></td>
        </tr>
        <tr>
          <td class="text-muted"><i class="bi bi-file-earmark-check me-1"></i> Berkas Desain</td>
          <td>
            <?php if ($order['file_desain']): ?>
              <span class="badge bg-light text-dark border"><i class="bi bi-file-earmark-pdf text-danger me-1"></i> <?= clean(desain_nama_tampil($order['file_desain'])) ?></span>
            <?php else: ?>
              <span class="badge bg-light text-success border"><i class="bi bi-check-circle me-1"></i> Template: <?= clean($order['template_terpilih'] ?: 'Desain Siap Jadi') ?></span>
            <?php endif; ?>
          </td>
        </tr>
        <tr>
          <td class="text-muted"><i class="bi bi-truck me-1"></i> Metode Pengambilan</td>
          <td class="fw-bold text-dark">
            <?= $order['metode_pengiriman'] === 'diantar' ? 'Diantar Kurir ke Alamat' : 'Ambil di Toko Percetakan' ?>
          </td>
        </tr>
      </table>

      <!-- Rincian Biaya Sesuai Gambar 4.65 -->
      <h6 class="fw-bold mb-3 text-muted text-uppercase" style="font-size: 0.8rem; letter-spacing: 0.05em;">Rincian Biaya</h6>
      <div class="p-3 rounded bg-light border mb-4">
        <div class="d-flex justify-content-between small text-muted mb-2">
          <span>Biaya Cetak Dasar:</span>
          <span class="fw-semibold text-dark"><?= format_rupiah($order['subtotal']) ?></span>
        </div>
        <div class="d-flex justify-content-between small text-muted mb-2">
          <span>Ongkos Pengiriman:</span>
          <span class="fw-semibold text-dark"><?= format_rupiah($order['ongkir']) ?></span>
        </div>
        <div class="d-flex justify-content-between small text-muted mb-2">
          <span>Biaya Desain / Template:</span>
          <span class="fw-semibold text-success">Gratis (Rp 0)</span>
        </div>
        <hr class="my-2">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="fw-bold">Total Pembayaran:</span>
          <span class="fw-bold fs-4 text-brand"><?= format_rupiah($order['total_bayar']) ?></span>
        </div>
        <div class="d-flex justify-content-between align-items-center small">
          <span class="text-muted">Status Pembayaran:</span>
          <span><?= status_pembayaran_badge($order['status_bayar'] ?? 'pending') ?></span>
        </div>
      </div>

      <!-- Action Buttons Prominent WhatsApp Sesuai Gambar 4.65 di PDF -->
      <div class="d-grid gap-2">
        <?php if (($order['status_bayar'] ?? '') === 'dp'): ?>
          <?php $sisa_dp = max(0, (float)$order['total_bayar'] - (float)($order['jumlah_dp'] ?? 0)); ?>
          <div class="alert alert-info small mb-0">
            <i class="bi bi-cash-coin me-1"></i> DP sebesar <strong><?= format_rupiah($order['jumlah_dp']) ?></strong> sudah diterima.
            Sisa <strong><?= format_rupiah($sisa_dp) ?></strong> dibayar tunai di toko saat pengambilan.
          </div>
        <?php elseif (($order['status_bayar'] ?? 'pending') !== 'lunas'): ?>
          <button type="button" id="btnLanjutBayar" data-id="<?= (int)$order['id_pesanan'] ?>" class="btn btn-brand py-2 fw-bold">
            <i class="bi bi-credit-card me-1"></i> Lanjutkan Pembayaran
          </button>
        <?php endif; ?>
        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', APP_PHONE) ?>?text=Halo%20Percetakan%20Melati,%20saya%20ingin%20konsultasi%20mengenai%20pesanan%20dengan%20kode%20<?= urlencode($order['kode_pesanan']) ?>" target="_blank" class="btn btn-success py-3 fw-bold fs-6 d-flex align-items-center justify-content-center gap-2" style="background-color: #128C7E; border-color: #128C7E;">
          <i class="bi bi-whatsapp fs-5"></i>
          <div>
            <div>Konsultasi via WhatsApp</div>
            <div style="font-size: 0.72rem; opacity: 0.9;">Chat langsung mengenai revisi desain & waktu pengambilan</div>
          </div>
        </a>

        <div class="d-flex gap-2 mt-2">
          <a href="<?= url('customer/tracking.php?id=' . $order['id_pesanan']) ?>" class="btn btn-brand w-50 py-2">
            <i class="bi bi-geo-alt me-1"></i> Lacak Status Pesanan
          </a>
          <a href="<?= url('customer/nota.php?id=' . $order['id_pesanan']) ?>" target="_blank" class="btn btn-outline-dark w-50 py-2">
            <i class="bi bi-printer me-1"></i> Cetak Nota / Struk
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if (!in_array($order['status_bayar'] ?? 'pending', ['lunas', 'dp'], true)): ?>
<script src="<?= MIDTRANS_SNAP_URL ?>" data-client-key="<?= MIDTRANS_CLIENT_KEY ?>"></script>
<script>
  // Buka lagi Midtrans Snap untuk pesanan yang belum dibayar (pengganti link pembayaran.php yang sudah tidak ada)
  (function () {
    const btn = document.getElementById('btnLanjutBayar');
    if (!btn) return;
    btn.addEventListener('click', async () => {
      btn.disabled = true;
      try {
        const body = new URLSearchParams({ aksi: 'snap', id: btn.dataset.id });
        const res = await fetch('<?= url('customer/checkout.php') ?>', { method: 'POST', body });
        const data = await res.json();
        if (data.already_paid) { window.location.reload(); return; }
        if (data.error || !data.token) throw new Error(data.error || 'Gagal memulai pembayaran.');
        if (typeof window.snap === 'undefined') throw new Error('Skrip pembayaran Midtrans gagal dimuat. Periksa koneksi internet.');
        window.snap.pay(data.token, {
          onSuccess: () => window.location.reload(),
          onPending: () => window.location.reload(),
          onError:   () => { alert('Pembayaran gagal. Silakan coba lagi.'); btn.disabled = false; },
          onClose:   () => { btn.disabled = false; },
        });
      } catch (err) {
        alert(err.message || 'Terjadi kesalahan. Silakan coba lagi.');
        btn.disabled = false;
      }
    });
  })();
</script>
<?php endif; ?>
        </body>
        </html>