<?php
// customer/nota.php - Tampilan Nota Resmi & Kwitansi Cetak Thermal / A4

require_once __DIR__ . '/../config/app.php';

$id = (int)($_GET['id'] ?? 0);
$db = get_db();

$stmt = $db->prepare("
    SELECT p.*, pel.nama_lengkap AS nama_pelanggan, pel.email AS email_pelanggan, pel.telp_pelanggan, pel.alamat AS alamat_pelanggan,
           pr.nama_produk, pr.kategori_produk,
           pb.metode_pembayaran, pb.bank_tujuan, pb.status_bayar, pb.tanggal_pembayaran,
           pb.jumlah_dp, pb.sisa_bayar, pb.metode_pelunasan, pb.tanggal_pelunasan
    FROM pesanan p
    JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
    JOIN produk pr ON p.id_produk = pr.id_produk
    LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
    WHERE p.id_pesanan = ?
");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    die("Nota pesanan tidak ditemukan.");
}

$page_title = 'Nota Resmi - ' . clean($order['kode_pesanan']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page_title ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('img/logo.svg') ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
  <style>
    body {
      background-color: #F1F5F9;
      padding: 2rem 0;
    }
    .nota-card {
      background: #FFFFFF;
      max-width: 650px;
      margin: 0 auto;
      border: 1px dashed #CBD5E1;
      border-radius: 16px;
      padding: 2.5rem;
      box-shadow: 0 10px 25px rgba(0,0,0,0.05);
      position: relative;
    }
    .watermark-dp {
      position: absolute;
      top: 40%;
      left: 50%;
      transform: translate(-50%, -50%) rotate(-25deg);
      font-size: 5rem;
      font-weight: 900;
      color: rgba(245, 158, 11, 0.14);
      border: 6px solid rgba(245, 158, 11, 0.18);
      padding: 0.5rem 2rem;
      border-radius: 12px;
      pointer-events: none;
      user-select: none;
      letter-spacing: 0.1em;
    }
    .watermark-lunas {
      position: absolute;
      top: 40%;
      left: 50%;
      transform: translate(-50%, -50%) rotate(-25deg);
      font-size: 5rem;
      font-weight: 900;
      color: rgba(16, 185, 129, 0.12);
      border: 6px solid rgba(16, 185, 129, 0.15);
      padding: 0.5rem 2rem;
      border-radius: 12px;
      pointer-events: none;
      user-select: none;
      letter-spacing: 0.1em;
    }
    @media print {
  @page { size: 80mm auto; margin: 0; }

  html, body { width: 80mm; margin: 0 !important; padding: 0 !important; background: #fff !important; }
  .container { padding: 0 !important; max-width: none !important; }

  .nota-card {
    width: 72mm !important;
    max-width: 72mm !important;
    margin: 0 auto !important;
    padding: 4mm 0 !important;
    font-size: 10.5px;
  }
  .nota-card h4 { font-size: 13px; }
  .nota-card .small, .nota-card table { font-size: 10px !important; }

  /* kolom kiri-kanan ditumpuk jadi satu kolom */
  .nota-card .row > [class*="col-"] {
    flex: 0 0 100%;
    max-width: 100%;
    text-align: left !important;
  }

  .watermark-lunas, .watermark-dp {
    font-size: 2rem;
    border-width: 3px;
    padding: .2rem 1rem;
  }
  .barcode-box { padding: 4px; background: none; border: none; }
  .barcode-box svg { width: 100%; height: auto; }
}
  </style>
</head>
<body>

<div class="container">
  <!-- Bar Tombol Aksi di Atas (Disembunyikan saat print) -->
  <div class="d-flex justify-content-between align-items-center mx-auto mb-3 no-print" style="max-width: 650px;">
    <!-- <a href="javascript:history.back()" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-arrow-left me-1"></i> Kembali
    </a> -->
    <div class="d-flex gap-2">
      <button onclick="window.print()" class="btn btn-brand btn-sm">
        <i class="bi bi-printer me-1"></i> Cetak Nota / Simpan PDF
      </button>
    </div>
  </div>

  <!-- Kontainer Nota Fisik -->
  <div class="nota-card">
    <?php if (($order['status_bayar'] ?? '') === 'lunas'): ?>
      <div class="watermark-lunas">LUNAS</div>
    <?php elseif (($order['status_bayar'] ?? '') === 'dp'): ?>
      <div class="watermark-dp">DP</div>
    <?php endif; ?>

    <!-- Header Percetakan Melati -->
    <div class="text-center pb-3 border-bottom mb-3">
      <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
        <div class="sidebar-brand-icon" style="width: 32px; height: 32px; border-radius: 8px; font-size: 1rem;">
          <i class="bi bi-flower1"></i>
        </div>
        <h4 class="fw-bold mb-0" style="letter-spacing: -0.02em;">CV. PERCETAKAN MELATI</h4>
      </div>
      <div class="small text-muted"><?= APP_ADDRESS ?></div>
      <div class="small text-muted">WhatsApp / Telp: <?= APP_PHONE ?> | Email: <?= APP_EMAIL ?></div>
    </div>

    <!-- Informasi Nota & Pemesan -->
    <div class="row g-2 mb-3 small">
      <div class="col-6">
        <div><span class="text-muted">No. Nota:</span> <strong class="font-monospace text-brand"><?= clean($order['kode_pesanan']) ?></strong></div>
        <div><span class="text-muted">Tanggal:</span> <strong><?= date('d/m/Y H:i', strtotime($order['tanggal_pesan'])) ?></strong></div>
        <div><span class="text-muted">Kasir / Operator:</span> Vinda</div>
      </div>
      <div class="col-6 text-end">
        <div><span class="text-muted">Pelanggan:</span> <strong><?= clean($order['nama_pelanggan']) ?></strong></div>
        <div><span class="text-muted">No. HP:</span> <?= clean($order['telp_pelanggan']) ?></div>
        <div><span class="text-muted">Pengiriman:</span> <span class="badge <?= $order['metode_pengiriman'] === 'diantar' ? 'bg-primary' : 'bg-success' ?>"><?= $order['metode_pengiriman'] === 'diantar' ? 'Diantar Kurir' : 'Ambil di Toko' ?></span></div>
      </div>
    </div>

    <!-- Tabel Rincian Belanja -->
    <table class="table table-sm small mb-3 border-top border-bottom">
      <thead>
        <tr class="text-muted">
          <th>Item Cetakan & Spesifikasi</th>
          <th class="text-center">Qty</th>
          <th class="text-end">Harga</th>
          <th class="text-end">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>
            <div class="fw-bold"><?= clean($order['nama_produk']) ?></div>
            <div class="text-muted" style="font-size: 0.72rem;">
              Bahan: <?= clean($order['bahan'] ?: 'Standar') ?> | Ukuran: <?= clean($order['ukuran'] ?: 'Standar') ?>
            </div>
            <?php if ($order['template_terpilih']): ?>
              <div class="text-muted" style="font-size: 0.72rem;">Template: <?= clean($order['template_terpilih']) ?></div>
            <?php endif; ?>
          </td>
          <td class="text-center fw-semibold"><?= $order['jumlah_pesanan'] ?></td>
          <td class="text-end"><?= format_rupiah($order['subtotal'] / max(1, $order['jumlah_pesanan'])) ?></td>
          <td class="text-end fw-bold"><?= format_rupiah($order['subtotal']) ?></td>
        </tr>
      </tbody>
    </table>

    <!-- Ringkasan Angka & Pembayaran -->
    <div class="row g-2 small mb-4">
      <div class="col-6">
        <div class="p-2 rounded bg-light border">
          <div><span class="text-muted">Metode Pembayaran:</span></div>
          <div class="fw-bold text-uppercase"><?= clean($order['metode_pembayaran'] ?? 'QRIS Dinamis') ?></div>
          <div class="mt-1"><span class="text-muted">Status:</span> <?= status_pembayaran_badge($order['status_bayar'] ?? 'pending') ?></div>
        </div>
      </div>
      <div class="col-6">
        <table class="table table-sm table-borderless small mb-0">
          <tr>
            <td class="text-muted">Subtotal:</td>
            <td class="text-end fw-semibold"><?= format_rupiah($order['subtotal']) ?></td>
          </tr>
          <tr>
            <td class="text-muted">Ongkos Kirim:</td>
            <td class="text-end fw-semibold"><?= format_rupiah($order['ongkir']) ?></td>
          </tr>
          <tr class="border-top">
            <td class="fw-bold fs-6">TOTAL:</td>
            <td class="text-end fw-bold fs-6 text-brand"><?= format_rupiah($order['total_bayar']) ?></td>
          </tr>
          <?php $dp_nota = (float)($order['jumlah_dp'] ?? 0); ?>
          <?php if ($dp_nota > 0 && $dp_nota < (float)$order['total_bayar'] && in_array($order['status_bayar'] ?? '', ['dp', 'lunas'], true)): ?>
          <tr>
            <td class="text-muted">DP Dibayar (Online):</td>
            <td class="text-end fw-semibold"><?= format_rupiah($dp_nota) ?></td>
          </tr>
          <?php if (($order['status_bayar'] ?? '') === 'dp'): ?>
          <tr>
            <td class="fw-bold text-danger">Sisa (Tunai di Toko):</td>
            <td class="text-end fw-bold text-danger"><?= format_rupiah($order['sisa_bayar']) ?></td>
          </tr>
          <?php else: ?>
          <tr>
            <td class="text-muted">Pelunasan (Tunai):</td>
            <td class="text-end fw-semibold"><?= format_rupiah((float)$order['total_bayar'] - $dp_nota) ?></td>
          </tr>
          <?php endif; ?>
          <?php endif; ?>
        </table>
      </div>
    </div>

    <!-- Barcode Scan Kasir Pengambilan Fisik -->
    <div class="text-center pt-3 border-top">
      <div class="barcode-box mx-auto mb-2">
        <svg width="220" height="50" viewBox="0 0 220 50">
          <rect x="10" y="5" width="4" height="40" fill="#1E293B"/>
          <rect x="18" y="5" width="2" height="40" fill="#1E293B"/>
          <rect x="24" y="5" width="6" height="40" fill="#1E293B"/>
          <rect x="34" y="5" width="2" height="40" fill="#1E293B"/>
          <rect x="40" y="5" width="4" height="40" fill="#1E293B"/>
          <rect x="48" y="5" width="6" height="40" fill="#1E293B"/>
          <rect x="58" y="5" width="2" height="40" fill="#1E293B"/>
          <rect x="64" y="5" width="4" height="40" fill="#1E293B"/>
          <rect x="74" y="5" width="8" height="40" fill="#1E293B"/>
          <rect x="86" y="5" width="2" height="40" fill="#1E293B"/>
          <rect x="92" y="5" width="4" height="40" fill="#1E293B"/>
          <rect x="102" y="5" width="6" height="40" fill="#1E293B"/>
          <rect x="112" y="5" width="2" height="40" fill="#1E293B"/>
          <rect x="118" y="5" width="4" height="40" fill="#1E293B"/>
          <rect x="126" y="5" width="8" height="40" fill="#1E293B"/>
          <rect x="138" y="5" width="2" height="40" fill="#1E293B"/>
          <rect x="144" y="5" width="6" height="40" fill="#1E293B"/>
          <rect x="154" y="5" width="4" height="40" fill="#1E293B"/>
          <rect x="164" y="5" width="2" height="40" fill="#1E293B"/>
          <rect x="170" y="5" width="6" height="40" fill="#1E293B"/>
          <rect x="180" y="5" width="4" height="40" fill="#1E293B"/>
          <rect x="190" y="5" width="4" height="40" fill="#1E293B"/>
          <rect x="200" y="5" width="6" height="40" fill="#1E293B"/>
        </svg>
        <div class="font-monospace fw-bold" style="font-size: 0.75rem;"><?= clean($order['kode_pesanan']) ?></div>
      </div>
      <p class="small text-muted mb-0" style="font-size: 0.75rem;">
        Terima kasih telah mempercayakan kebutuhan cetak Anda di <strong>Percetakan Melati</strong>.<br>
        Barang yang sudah dicetak sesuai persetujuan tidak dapat dibatalkan.
      </p>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
