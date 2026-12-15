<?php
// admin/pesanan_detail.php - Detail Pesanan & Pembayaran Admin (Sesuai Gambar 4.52 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();
require_once __DIR__ . '/../config/whatsapp.php';
require_once __DIR__ . '/../includes/desain_helpers.php';

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

// Fetch order
$stmt = $db->prepare("
    SELECT p.*, pel.nama_lengkap AS nama_pelanggan, pel.email AS email_pelanggan, pel.telp_pelanggan, pel.alamat AS alamat_pelanggan,
           pr.nama_produk, pr.kategori_produk, pr.harga AS harga_satuan_produk, pr.gambar AS gambar_produk,
           pb.id_pembayaran, pb.metode_pembayaran, pb.bank_tujuan, pb.total_harga, pb.bukti_bayar, pb.status_bayar, pb.jumlah_dp, pb.sisa_bayar
    FROM pesanan p
    JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
    JOIN produk pr ON p.id_produk = pr.id_produk
    LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
    WHERE p.id_pesanan = ?
");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('danger', 'Pesanan tidak ditemukan!');
    header('Location: ' . url('admin/pesanan.php'));
    exit;
}

// Handle Update Status & Terima Pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $status_baru = clean($_POST['status_pesanan'] ?? '');
        $status_lama = $order['status_pesanan'];
        $stmt_up = $db->prepare("UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?");
        $stmt_up->execute([$status_baru, $id]);
        
        if ($status_baru === 'selesai') {
            // Pembayaran DP tidak otomatis lunas: harus dikonfirmasi lewat "Terima Pelunasan Tunai"
            $db->prepare("UPDATE pembayaran SET status_bayar = 'lunas' WHERE id_pesanan = ? AND status_bayar <> 'dp'")->execute([$id]);
        }

        // Notifikasi WA dikirim SETELAH semua update DB, agar isi pesan memakai status pembayaran terbaru
        if ($status_lama !== $status_baru) {
            notify_order_status_wa($db, $id, $status_baru);
        }
        set_flash('success', "Status pesanan berhasil diubah menjadi: " . strtoupper($status_baru));
        header('Location: ' . url('admin/pesanan_detail.php?id=' . $id));
        exit;
    } elseif (isset($_POST['terima_pembayaran'])) {
        // Hanya untuk pelunasan tunai setelah DP. Pembayaran Midtrans berubah otomatis (tanpa ACC admin).
        if (($order['status_bayar'] ?? '') === 'dp') {
            $db->prepare("
                UPDATE pembayaran
                SET status_bayar = 'lunas', total_bayar = total_harga, sisa_bayar = 0,
                    metode_pelunasan = 'tunai', tanggal_pelunasan = CURRENT_TIMESTAMP
                WHERE id_pesanan = ?
            ")->execute([$id]);
            set_flash('success', "Pelunasan tunai pesanan {$order['kode_pesanan']} berhasil dikonfirmasi LUNAS!");
        }
        header('Location: ' . url('admin/pesanan_detail.php?id=' . $id));
        exit;
    }
}

// Stepper index
$status_steps = ['diterima', 'diproses', 'dicetak', 'selesai'];
$current_status_idx = array_search($order['status_pesanan'], $status_steps);
if ($current_status_idx === false) $current_status_idx = 0;

$page_title = 'Detail Pesanan ' . clean($order['kode_pesanan']);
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
          <a href="<?= url('admin/pesanan.php') ?>" class="text-muted small d-inline-flex align-items-center gap-1 mb-1">
            <i class="bi bi-arrow-left"></i> Kembali ke Daftar Pesanan
          </a>
          <h4 class="fw-bold mb-0">Detail Pesanan & Pembayaran</h4>
        </div>
        <div class="d-flex gap-2">
          <a href="<?= url('customer/nota.php?id=' . $order['id_pesanan']) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-printer me-1"></i> Cetak Nota / Kwitansi
          </a>
          <a href="<?= url('admin/chat.php?customer=' . $order['id_pelanggan']) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-chat-dots me-1"></i> Chat Pelanggan
          </a>
        </div>
      </div>

      <!-- Stepper Tracking (Sesuai Gambar 4.52 di PDF) -->
      <div class="card-custom p-4 mb-4">
        <h6 class="fw-bold text-center mb-3 text-muted">PROGRESS STATUS PENGERJAAN PESANAN</h6>
        <div class="order-stepper">
          <div class="stepper-progress" style="width: <?= ($current_status_idx / 3) * 100 ?>%;"></div>
          
          <div class="stepper-step <?= $current_status_idx >= 0 ? ($current_status_idx > 0 ? 'completed' : 'active') : '' ?>">
            <div class="stepper-icon"><i class="bi bi-inbox-fill"></i></div>
            <div class="stepper-label">1. Pesanan Diterima</div>
          </div>
          <div class="stepper-step <?= $current_status_idx >= 1 ? ($current_status_idx > 1 ? 'completed' : 'active') : '' ?>">
            <div class="stepper-icon"><i class="bi bi-gear-fill"></i></div>
            <div class="stepper-label">2. Diproses</div>
          </div>
          <div class="stepper-step <?= $current_status_idx >= 2 ? ($current_status_idx > 2 ? 'completed' : 'active') : '' ?>">
            <div class="stepper-icon"><i class="bi bi-printer-fill"></i></div>
            <div class="stepper-label">3. Dicetak</div>
          </div>
          <div class="stepper-step <?= $current_status_idx >= 3 ? 'completed active' : '' ?>">
            <div class="stepper-icon"><i class="bi bi-check2-all"></i></div>
            <div class="stepper-label">4. Selesai</div>
          </div>
        </div>
      </div>

      <!-- Detail Informasi 2 Kolom (Sesuai Gambar 4.52) -->
      <div class="row g-4">
        <!-- Kolom Kiri: Spesifikasi Produk & File Desain -->
        <div class="col-lg-6">
          <div class="card-custom p-4 mb-4">
            <h5 class="fw-bold mb-3 d-flex align-items-center justify-content-between pb-2 border-bottom">
              <span>Spesifikasi Produk</span>
              <span class="badge <?= $order['jenis_pesanan'] === 'by_request' ? 'badge-soft-primary' : 'badge-soft-success' ?>">
                <?= $order['jenis_pesanan'] === 'by_request' ? 'By Request' : 'Terima Jadi' ?>
              </span>
            </h5>

            <div class="d-flex align-items-center gap-3 mb-3">
              <div class="rounded border overflow-hidden bg-light" style="width: 80px; height: 70px;">
                <img src="<?= asset('img/products/' . ($order['gambar_produk'] ?: 'banner-outdoor.svg')) ?>" alt="<?= clean($order['nama_produk']) ?>" class="w-100 h-100 object-fit-cover">
              </div>
              <div>
                <h5 class="fw-bold mb-1"><?= clean($order['nama_produk']) ?></h5>
                <span class="text-muted small">Kategori: <?= clean($order['kategori_produk']) ?></span>
              </div>
            </div>

            <table class="table table-sm table-borderless small mb-0">
              <tr>
                <td class="text-muted" style="width: 150px;">Jumlah Pesanan:</td>
                <td class="fw-bold"><?= $order['jumlah_pesanan'] ?> pcs / lembar</td>
              </tr>
              <tr>
                <td class="text-muted">Ukuran Cetak:</td>
                <td class="fw-bold"><?= clean($order['ukuran'] ?: 'Standar') ?></td>
              </tr>
              <tr>
                <td class="text-muted">Bahan / Kertas:</td>
                <td class="fw-bold"><?= clean($order['bahan'] ?: 'Sesuai Standar') ?></td>
              </tr>
              <tr>
                <td class="text-muted">Finishing:</td>
                <td class="fw-bold"><?= clean($order['finishing'] ?: 'Standar') ?></td>
              </tr>
              <?php if ($order['template_terpilih']): ?>
                <tr>
                  <td class="text-muted">Template Terpilih:</td>
                  <td class="fw-bold text-success"><?= clean($order['template_terpilih']) ?></td>
                </tr>
              <?php endif; ?>
              <?php if ($order['data_kustom_teks']): ?>
                <tr>
                  <td class="text-muted align-top">Data Teks Kustom:</td>
                  <td>
                    <div class="p-2 rounded bg-light border font-monospace small">
                      <?= nl2br(clean($order['data_kustom_teks'])) ?>
                    </div>
                  </td>
                </tr>
              <?php endif; ?>
              <?php if ($order['catatan_khusus']): ?>
                <tr>
                  <td class="text-muted align-top">Catatan Khusus:</td>
                  <td class="fst-italic"><?= clean($order['catatan_khusus']) ?></td>
                </tr>
              <?php endif; ?>
            </table>

            <!-- File Desain yang Diunggah -->
            <div class="mt-4 pt-3 border-top">
              <h6 class="fw-bold mb-2">Berkas Desain Pelanggan</h6>
              <?php if ($order['file_desain']): ?>
                <div class="d-flex align-items-center justify-content-between p-3 rounded border bg-light">
                  <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-arrow-down-fill fs-3 text-primary"></i>
                    <div>
                      <div class="fw-bold small"><?= clean(desain_nama_tampil($order['file_desain'])) ?></div>
                      <?php if (desain_path($order['file_desain'])): ?>
                        <div class="text-muted" style="font-size: 0.75rem;">File siap cetak resolusi tinggi</div>
                      <?php else: ?>
                        <div class="text-danger" style="font-size: 0.75rem;">File tidak ada di server (pesanan lama / terhapus)</div>
                      <?php endif; ?>
                    </div>
                  </div>
                  <?php if (desain_path($order['file_desain'])): ?>
                    <a href="<?= url('admin/unduh_desain.php?id=' . (int)$order['id_pesanan']) ?>" class="btn btn-sm btn-outline-primary">
                      <i class="bi bi-download me-1"></i> Unduh File
                    </a>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <div class="p-3 rounded border text-muted small bg-light">
                  <i class="bi bi-info-circle me-1"></i> Tidak ada file kustom (Menggunakan template siap pakai dari sistem Percetakan Melati).
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Data Pemesan -->
          <div class="card-custom p-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">Data Pemesan & Pengiriman</h5>
            <table class="table table-sm table-borderless small mb-0">
              <tr>
                <td class="text-muted" style="width: 150px;">Nama Lengkap:</td>
                <td class="fw-bold"><?= clean($order['nama_pelanggan']) ?></td>
              </tr>
              <tr>
                <td class="text-muted">Email:</td>
                <td><?= clean($order['email_pelanggan']) ?></td>
              </tr>
              <tr>
                <td class="text-muted">No. WhatsApp:</td>
                <td>
                  <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $order['telp_pelanggan'] ?: '') ?>" target="_blank" class="text-success fw-bold">
                    <?= clean($order['telp_pelanggan'] ?: '-') ?>
                  </a>
                </td>
              </tr>
              <tr>
                <td class="text-muted">Metode Pengiriman:</td>
                <td>
                  <?php if ($order['metode_pengiriman'] === 'diantar'): ?>
                    <span class="badge bg-primary">Diantar Kurir ke Alamat</span>
                  <?php else: ?>
                    <span class="badge bg-success">Diambil Langsung di Toko Percetakan</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php if ($order['alamat_kirim']): ?>
                <tr>
                  <td class="text-muted align-top">Alamat Kirim:</td>
                  <td><?= clean($order['alamat_kirim']) ?></td>
                </tr>
              <?php endif; ?>
            </table>
          </div>
        </div>

        <!-- Kolom Kanan: Detail Pembayaran & Ubah Status -->
        <div class="col-lg-6">
          <!-- Detail Pembayaran -->
          <div class="card-custom p-4 mb-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">Detail Pembayaran</h5>
            
            <table class="table table-sm table-borderless small mb-3">
              <tr>
                <td class="text-muted">Subtotal Cetak:</td>
                <td class="text-end fw-semibold"><?= format_rupiah($order['subtotal']) ?></td>
              </tr>
              <tr>
                <td class="text-muted">Biaya Ongkir:</td>
                <td class="text-end fw-semibold"><?= format_rupiah($order['ongkir']) ?></td>
              </tr>
              <tr class="border-top">
                <td class="fw-bold fs-6">Total Pembayaran:</td>
                <td class="text-end fw-bold fs-5 text-brand"><?= format_rupiah($order['total_bayar']) ?></td>
              </tr>
              <tr>
                <td class="text-muted">Metode Bayar:</td>
                <td class="text-end fw-bold"><?= strtoupper($order['metode_pembayaran'] ?? 'QRIS') ?></td>
              </tr>
              <tr>
                <td class="text-muted">Status Pembayaran:</td>
                <td class="text-end"><?= status_pembayaran_badge($order['status_bayar'] ?? 'pending') ?></td>
              </tr>
            </table>

            <!-- Action Terima Pembayaran Button (Sesuai Gambar 4.52) -->
            <?php if (($order['status_bayar'] ?? 'pending') === 'dp'): ?>
              <div class="alert alert-info small py-2">
                DP <strong><?= format_rupiah($order['jumlah_dp']) ?></strong> sudah masuk via Midtrans.
                Sisa <strong><?= format_rupiah($order['sisa_bayar']) ?></strong> dibayar tunai di toko.
              </div>
              <form method="POST" action="">
                <button type="submit" name="terima_pembayaran" class="btn btn-success w-100 py-2 fw-bold">
                  <i class="bi bi-cash-coin me-1"></i> Terima Pelunasan Tunai
                </button>
              </form>
            <?php elseif (($order['status_bayar'] ?? 'pending') !== 'lunas'): ?>
              <div class="alert alert-warning d-flex align-items-center gap-2 small py-2 mb-0">
                <i class="bi bi-clock-history fs-5"></i>
                <div>Menunggu pembayaran Midtrans. Status berubah otomatis setelah pelanggan membayar.</div>
              </div>
            <?php else: ?>
              <div class="alert alert-success d-flex align-items-center gap-2 small py-2 mb-0">
                <i class="bi bi-patch-check-fill fs-5"></i>
                <div>Pembayaran sudah LUNAS.</div>
              </div>
            <?php endif; ?>
          </div>

          <!-- Kelola Status Pesanan -->
          <div class="card-custom p-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">Perbarui Status Produksi</h5>
            
            <form method="POST" action="">
              <div class="mb-3">
                <label class="form-label small fw-bold">Status Saat Ini: <?= status_badge($order['status_pesanan']) ?></label>
                <select name="status_pesanan" class="form-select">
                  <option value="diterima" <?= $order['status_pesanan'] === 'diterima' ? 'selected' : '' ?>>1. Pesanan Diterima (Menunggu Antrian)</option>
                  <option value="diproses" <?= $order['status_pesanan'] === 'diproses' ? 'selected' : '' ?>>2. Sedang Diproses (Setting File & Mesin)</option>
                  <option value="dicetak" <?= $order['status_pesanan'] === 'dicetak' ? 'selected' : '' ?>>3. Sedang Dicetak (Printing & Finishing)</option>
                  <option value="selesai" <?= $order['status_pesanan'] === 'selesai' ? 'selected' : '' ?>>4. Selesai (Siap Diambil / Terkirim)</option>
                  <option value="ditolak" <?= $order['status_pesanan'] === 'ditolak' ? 'selected' : '' ?>>Dibatalkan / Ditolak</option>
                </select>
              </div>

              <button type="submit" name="update_status" class="btn btn-brand w-100 py-2">
                <i class="bi bi-arrow-repeat me-1"></i> Simpan Perubahan Status
              </button>
            </form>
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
