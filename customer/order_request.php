<?php
// customer/order_request.php - Form Pemesanan By Request (umum, selain banner)

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/produk_helpers.php';
require_customer();

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

// Tanpa ID yang valid, kembali ke katalog
if ($id <= 0) {
    header('Location: ' . url('customer/produk_request.php'));
    exit;
}

$stmt = $db->prepare("SELECT * FROM produk
                      WHERE id_produk = ? AND is_active = 1
                      LIMIT 1");
$stmt->execute([$id]);
$produk = $stmt->fetch();

if (!$produk) {
    header('Location: ' . url('customer/produk_request.php?error=tidak_ditemukan'));
    exit;
}

// Produk banner harus lewat form banner by request
if (isBannerProduk($produk)) {
    header('Location: ' . url('customer/order_banner_req.php?id=' . (int)$produk['id_produk']));
    exit;
}

$bahan_options = array_map('trim', explode(',', $produk['bahan_pilihan'] ?: 'Art Paper 150gr, Ivory 300gr, Flexi Standar 280g, Vinyl Glossy'));

$page_title = 'Pemesanan By Request: ' . $produk['nama_produk'];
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
              <!-- <span class="badge badge-soft-primary px-3 py-1 mb-1"><i class="bi bi-palette me-1"></i> By Request</span> -->
              <h4 class="fw-bold mb-1"><?= clean($produk['nama_produk']) ?></h4>
              <p class="text-muted small mb-0"><?= clean($produk['deskripsi']) ?></p>
            </div>
            <div class="text-md-end border-start-md ps-md-3">
              <div class="text-muted small">Harga Dasar:</div>
              <div class="fw-bold fs-4 text-brand"><?= format_rupiah($produk['harga']) ?></div>
            </div>
          </div>
        </div>

        <!-- Form Pemesanan -->
        <div class="card-custom p-4 p-md-5">
          <div class="text-center mb-4 pb-2 border-bottom">
            <h4 class="fw-bold mb-1">Form Pemesanan By Request</h4>
            <p class="text-muted small mb-0">Lengkapi ukuran, jenis bahan, dan unggah file desain siap cetak Anda</p>
          </div>

          <form id="orderRequestForm" onsubmit="handleRequestSubmit(event)">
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

              <!-- Ukuran -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Ukuran (Panjang x Lebar) <span class="text-danger">*</span></label>
                <input type="text" id="order_ukuran" class="form-control" placeholder="Contoh: 3 x 1 meter atau 5 x 5 cm" required>
                <span class="form-text small">Tulis ukuran dalam meter atau sentimeter. Jika menggunakan ukuran standar, tulis saja Standar Pabrikasi</span>
              </div>

              <!-- Jumlah -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Jumlah Pesanan (Pcs / Meter) <span class="text-danger">*</span></label>
                <input type="number" id="calc_qty" class="form-control" min="1" value="1" required>
                <span class="form-text small">Masukkan total kuantitas cetak yang diinginkan.</span>
              </div>

              <!-- Bahan -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Pilihan Bahan / Material <span class="text-danger">*</span></label>
                <select id="calc_bahan" class="form-select" required>
                  <?php foreach ($bahan_options as $idx => $bhn): ?>
                    <option value="<?= clean($bhn) ?>" data-extra="<?= $idx * 5000 ?>" <?= $idx === 0 ? 'selected' : '' ?>>
                      <?= clean($bhn) ?><?= $idx > 0 ? ' (+ Rp ' . number_format($idx * 5000, 0, ',', '.') . ')' : '' ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Tanggal -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Tanggal Pengambilan / Kebutuhan <span class="text-danger">*</span></label>
                <input type="date" id="order_tanggal" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required>
              </div>

              <!-- Upload Desain -->
              <div class="col-12">
                <label class="form-label small fw-bold">Upload Desain Anda <span class="text-danger">*</span></label>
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
                <textarea id="order_catatan" class="form-control" rows="3" placeholder="Contoh: Potong rapi tanpa garis tepi putih, lipat sesuai pola"></textarea>
              </div>
            </div>

            <!-- Live Estimasi Harga -->
            <div class="card-custom p-4 my-4" style="background: var(--bg-surface); border-color: var(--border-color) !important;">
              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                  <span class="text-muted small d-block">Estimasi Subtotal Harga:</span>
                  <span class="fw-bold fs-3 text-brand" id="calc_total_display"><?= format_rupiah($produk['harga']) ?></span>
                  <span class="badge bg-success ms-2">Kalkulasi Otomatis</span>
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

  async function handleRequestSubmit(e) {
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