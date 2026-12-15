<?php
// customer/order_banner_req.php - Form Pemesanan Banner By Request
// Harga = (harga dasar per m² + tambahan bahan per m²) x panjang x lebar x jumlah pcs

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/produk_helpers.php';
require_customer();

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

// Tanpa ID valid, kembali ke katalog
if ($id <= 0) {
    header('Location: ' . url('customer/produk_request.php'));
    exit;
}

// Hanya produk by request berupa banner/spanduk yang boleh masuk ke halaman ini
$stmt = $db->prepare("SELECT * FROM produk
                      WHERE id_produk = ?
                        AND is_active = 1
                        AND (nama_produk LIKE '%banner%' OR nama_produk LIKE '%spanduk%')
                      LIMIT 1");
$stmt->execute([$id]);
$produk = $stmt->fetch();

if (!$produk) {
    header('Location: ' . url('customer/produk_request.php?error=bukan_banner'));
    exit;
}

// Pilihan bahan banner beserta tambahan harga per m²
$bahan_banner = [
    'Flexi Standar 280g' => 0,
    'Flexi Korea 440g'   => 5000,
    'Vinyl Glossy'       => 10000,
];

// Pilihan finishing banner
$finishing_options = [
    'mata_ayam_4'    => 'Mata ayam di 4 sudut',
    'mata_ayam_sisi' => 'Mata ayam di sisi atas-bawah',
    'hemming'        => 'Hemming / lipatan tepi',
    'tanpa'          => 'Tanpa finishing',
];

// Pilihan cara pemasangan
$pemasangan_options = [
    'tanpa' => 'Tanpa tiang (langsung)',
    'pipa'  => 'Pakai pipa / tiang',
    'tali'  => 'Pakai tali',
];

$page_title = 'Pemesanan Banner By Request: ' . $produk['nama_produk'];
$active_nav = 'by_request';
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
      <div class="mx-auto" style="max-width: 820px;">

        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-3">
          <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= url() ?>">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= url('customer/produk_request.php') ?>">Produk By Request</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= clean($produk['nama_produk']) ?></li>
          </ol>
        </nav>

        <!-- Header Ringkasan Produk -->
        <div class="card-custom p-4 mb-4">
          <div class="d-flex flex-column flex-md-row align-items-md-center gap-3">
            <div class="rounded border overflow-hidden bg-light flex-shrink-0" style="width: 100px; height: 85px;">
              <img src="<?= asset('img/products/' . ($produk['gambar'] ?: 'banner-outdoor.svg')) ?>" alt="<?= clean($produk['nama_produk']) ?>" class="w-100 h-100 object-fit-cover">
            </div>
            <div class="flex-grow-1">
              <!-- <span class="badge badge-soft-primary px-3 py-1 mb-1"><i class="bi bi-rulers me-1"></i> Banner By Request</span> -->
              <h4 class="fw-bold mb-1"><?= clean($produk['nama_produk']) ?></h4>
              <p class="text-muted small mb-0"><?= clean($produk['deskripsi']) ?></p>
            </div>
            <div class="text-md-end border-start-md ps-md-3">
              <div class="text-muted small">Harga Dasar:</div>
              <div class="fw-bold fs-4 text-brand"><?= format_rupiah($produk['harga']) ?><small class="fs-6 text-muted"> / m²</small></div>
            </div>
          </div>
        </div>

        <!-- Form -->
        <div class="card-custom p-4 p-md-5">
          <div class="text-center mb-4 pb-2 border-bottom">
            <h4 class="fw-bold mb-1">Form Pemesanan Banner By Request</h4>
            <p class="text-muted small mb-0">Unggah desain banner Anda, tentukan ukuran, bahan, dan finishing, lalu harga dihitung otomatis</p>
          </div>

          <form id="orderBannerReqForm" onsubmit="handleBannerReqSubmit(event)">
            <input type="hidden" id="calc_base_price" value="<?= (int)$produk['harga'] ?>">
            <input type="hidden" id="product_id" value="<?= (int)$produk['id_produk'] ?>">
            <input type="hidden" id="product_name" value="<?= clean($produk['nama_produk']) ?>">
            <input type="hidden" id="calc_total_input" value="<?= (int)$produk['harga'] ?>">

            <div class="row g-3">
              <!-- Nama Produk -->
              <div class="col-12">
                <label class="form-label small fw-bold">Nama Produk By Request</label>
                <input type="text" class="form-control" value="<?= clean($produk['nama_produk']) ?>" readonly>
              </div>

              <!-- Ukuran standar -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Ukuran Banner <span class="text-danger">*</span></label>
                <select id="calc_ukuran_pilih" class="form-select" required>
                  <option value="1x1">1 x 1 meter</option>
                  <option value="2x1" selected>2 x 1 meter</option>
                  <option value="3x1">3 x 1 meter</option>
                  <option value="3x2">3 x 2 meter</option>
                  <option value="4x1">4 x 1 meter</option>
                  <option value="custom">Ukuran lainnya...</option>
                </select>
                <span class="form-text small">Luas banner: <strong id="luas_display">2</strong> m²</span>
              </div>

              <!-- Jumlah -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Jumlah Pesanan (Pcs) <span class="text-danger">*</span></label>
                <input type="number" id="calc_qty" class="form-control" min="1" value="1" required>
              </div>

              <!-- Ukuran custom -->
              <div class="col-12 d-none" id="wrapCustom">
                <label class="form-label small fw-bold">Ukuran Kustom (Panjang x Lebar, dalam meter) <span class="text-danger">*</span></label>
                <div class="input-group">
                  <input type="number" id="calc_panjang" class="form-control" min="0.1" step="0.01" value="2" placeholder="Panjang">
                  <span class="input-group-text">x</span>
                  <input type="number" id="calc_lebar" class="form-control" min="0.1" step="0.01" value="1" placeholder="Lebar">
                  <span class="input-group-text">meter</span>
                </div>
                <span class="form-text small">Untuk ukuran kustom, ukuran akhir dapat disesuaikan oleh admin saat konfirmasi pesanan.</span>
              </div>

              <!-- Orientasi -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Orientasi Banner <span class="text-danger">*</span></label>
                <select id="order_orientasi" class="form-select" required>
                  <option value="landscape" selected>Landscape (mendatar)</option>
                  <option value="portrait">Portrait (tegak)</option>
                </select>
              </div>

              <!-- Bahan -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Pilihan Bahan Banner <span class="text-danger">*</span></label>
                <select id="calc_bahan" class="form-select" required>
                  <?php $idx = 0; foreach ($bahan_banner as $nama => $extra): ?>
                    <option value="<?= clean($nama) ?>" data-extra="<?= (int)$extra ?>" <?= $idx === 0 ? 'selected' : '' ?>>
                      <?= clean($nama) ?><?= $extra > 0 ? ' (+ Rp ' . number_format($extra, 0, ',', '.') . ' / m²)' : '' ?>
                    </option>
                  <?php $idx++; endforeach; ?>
                </select>
              </div>

              <!-- Finishing -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Finishing <span class="text-danger">*</span></label>
                <select id="order_finishing" class="form-select" required>
                  <?php $first = true; foreach ($finishing_options as $val => $label): ?>
                    <option value="<?= clean($val) ?>" <?= $first ? 'selected' : '' ?>><?= clean($label) ?></option>
                  <?php $first = false; endforeach; ?>
                </select>
              </div>

              <!-- Pemasangan -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Cara Pemasangan <span class="text-danger">*</span></label>
                <select id="order_pemasangan" class="form-select" required>
                  <?php $first = true; foreach ($pemasangan_options as $val => $label): ?>
                    <option value="<?= clean($val) ?>" <?= $first ? 'selected' : '' ?>><?= clean($label) ?></option>
                  <?php $first = false; endforeach; ?>
                </select>
              </div>

              <!-- Tanggal -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Tanggal Pengambilan / Kebutuhan <span class="text-danger">*</span></label>
                <input type="date" id="order_tanggal" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required>
              </div>

              <!-- Upload Desain -->
              <div class="col-12">
                <label class="form-label small fw-bold">Upload Desain Banner Anda <span class="text-danger">*</span></label>
                <div class="p-4 border border-dashed rounded text-center bg-light" style="cursor: pointer;" onclick="document.getElementById('fileDesainInput').click()">
                  <i class="bi bi-cloud-arrow-up display-5 text-brand mb-2"></i>
                  <div class="fw-bold mb-1" id="fileDesainLabel">Klik untuk memilih file desain dari perangkat</div>
                  <div class="text-muted small">Mendukung format: PDF, PNG, JPG, ZIP, CDR, PSD, AI (Maks. 25MB)</div>
                  <input type="file" id="fileDesainInput" class="d-none" accept=".pdf,.png,.jpg,.jpeg,.zip,.cdr,.psd,.ai" onchange="updateFileName(this)">
                </div>
              </div>

              <!-- Catatan -->
              <div class="col-12">
                <label class="form-label small fw-bold">Catatan Khusus (Opsional)</label>
                <textarea id="order_catatan" class="form-control" rows="3" placeholder="Contoh: Ring mata ayam di 4 sudut saja, potong rapi tanpa garis tepi putih"></textarea>
              </div>
            </div>

            <!-- Live Subtotal -->
            <div class="card-custom p-4 my-4" style="background: var(--bg-surface); border-color: var(--border-color) !important;">
              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                  <span class="text-muted small d-block">Estimasi Subtotal Harga:</span>
                  <span class="fw-bold fs-3 text-brand" id="calc_total_display"><?= format_rupiah($produk['harga']) ?></span>
                  <span class="badge bg-success ms-2">Kalkulasi Otomatis</span>
                  <div class="small text-muted mt-1" id="calc_rincian"></div>
                </div>
                <div class="text-end small text-muted">
                  Harga final akurat tanpa biaya tersembunyi.
                </div>
              </div>
            </div>

            <div class="d-grid gap-2">
              <button type="submit" class="btn btn-brand py-3 fs-6 fw-bold">
                <i class="bi bi-cart-plus me-2"></i> Submit
              </button>
              <a href="<?= url('customer/produk_request.php') ?>" class="btn btn-outline-secondary">Batal & Kembali</a>
            </div>
          </form>
        </div>

      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
  const URL_KERANJANG = <?= json_encode(url('customer/keranjang.php')) ?>;
  const URL_UPLOAD_DESAIN = <?= json_encode(url('api/upload_desain.php')) ?>;
  const rupiah = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

  const elQty   = document.getElementById('calc_qty');
  const elBahan = document.getElementById('calc_bahan');

  function hitungTotal() {
    const base  = parseFloat(document.getElementById('calc_base_price').value) || 0;
    const extra = parseFloat(elBahan.selectedOptions[0]?.dataset.extra) || 0;
    const qty   = Math.max(1, parseInt(elQty.value) || 1);
    const total = Math.round((base + extra) * qty);

    document.getElementById('calc_total_input').value = total;
    document.getElementById('calc_total_display').textContent = rupiah(total);
  }

  elQty.addEventListener('input', hitungTotal);
  elBahan.addEventListener('change', hitungTotal);
  hitungTotal();

  function updateFileName(input) {
    if (input.files && input.files[0]) {
      document.getElementById('fileDesainLabel').textContent = 'File Terpilih: ' + input.files[0].name;
    }
  }

  // simpanKeKeranjang(item) ada di assets/js/main.js (simpan lalu langsung ke halaman keranjang)

  async function handleBannerReqSubmit(e) {
    e.preventDefault();

    const fileInput = document.getElementById('fileDesainInput');
    if (!fileInput.files.length) {
      alert('Silakan upload file desain terlebih dahulu.');
      return;
    }
    if (fileInput.files[0].size > 25 * 1024 * 1024) {
      alert('Ukuran file desain maksimal 25MB.');
      return;
    }

    const qty   = Math.max(1, parseInt(elQty.value) || 1);
    const total = parseFloat(document.getElementById('calc_total_input').value);

    // Unggah file desain ke server dulu (di keranjang hanya disimpan nama file hasil upload)
    const btnSimpan = e.target.querySelector('button[type="submit"]');
    const labelAsal = btnSimpan.innerHTML;
    btnSimpan.disabled = true;
    btnSimpan.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Mengunggah file desain...';
    let up;
    try {
      up = await uploadFileDesain(fileInput.files[0], URL_UPLOAD_DESAIN);
    } catch (err) {
      alert(err.message);
      btnSimpan.disabled = false;
      btnSimpan.innerHTML = labelAsal;
      return;
    }

    simpanKeKeranjang({
      id: document.getElementById('product_id').value,
      nama: document.getElementById('product_name').value,
      tipe: 'by_request',
      kategori: 'umum',
      bahan: elBahan.value,
      ukuran: document.getElementById('order_ukuran').value.trim(),
      jumlah: qty,
      harga_satuan: total / qty,
      subtotal: total,
      tanggal_ambil: document.getElementById('order_tanggal').value,
      catatan: document.getElementById('order_catatan').value.trim(),
      file_desain: up.nama_file,
      file_desain_nama: up.nama_tampil
    });
  }
</script>

</body>
</html>