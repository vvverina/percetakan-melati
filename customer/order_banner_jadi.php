<?php
// customer/order_banner_jadi.php - Form Pemesanan Banner Terima Jadi
// Harga = (harga dasar per m² + tambahan bahan per m²) x panjang x lebar x jumlah pcs

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/produk_helpers.php';
require_customer();

// SESUAIKAN: lokasi fisik folder gambar template di server (untuk cek file_exists)
const TEMPLATE_PREVIEW_DIR = __DIR__ . '/../assets/img/templates/';

/**
 * Placeholder SVG (inline data URI) jika gambar preview tidak ada.
 * Tidak butuh file tambahan di server.
 */
function placeholder_preview_uri(): string {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="120" viewBox="0 0 200 120">'
         . '<rect width="200" height="120" fill="#f1ece4"/>'
         . '<text x="100" y="58" font-family="sans-serif" font-size="14" fill="#8a7d70" text-anchor="middle">Preview tidak tersedia</text>'
         . '</svg>';
    return 'data:image/svg+xml;charset=utf-8,' . rawurlencode($svg);
}

/**
 * Mengembalikan URL gambar preview template.
 * Jika file tidak ada di server, dikembalikan placeholder.
 */
function template_preview_url(string $file): string {
    $file = basename(trim($file));
    if ($file !== '' && is_file(TEMPLATE_PREVIEW_DIR . $file)) {
        return asset('img/templates/' . $file);
    }
    return placeholder_preview_uri();
}

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

// Tanpa ID valid, kembali ke katalog
if ($id <= 0) {
    header('Location: ' . url('customer/produk_terima_jadi.php'));
    exit;
}

// Hanya produk terima jadi berupa banner/spanduk yang boleh masuk ke halaman ini
$stmt = $db->prepare("SELECT * FROM produk
                      WHERE id_produk = ?
                        AND is_active = 1
                        AND (nama_produk LIKE '%banner%' OR nama_produk LIKE '%spanduk%')
                      LIMIT 1");
$stmt->execute([$id]);
$produk = $stmt->fetch();

if (!$produk) {
    header('Location: ' . url('customer/produk_terima_jadi.php?error=bukan_banner'));
    exit;
}

$raw_templates = json_decode($produk['template_json'] ?? '[]', true);
if (!is_array($raw_templates)) {
    $raw_templates = [];
}

// Normalisasi data template agar selalu punya id, nama, dan preview
$raw_templates = array_values(array_filter(array_map(function ($tpl) {
    if (!is_array($tpl)) {
        return null;
    }
    $tid = trim((string)($tpl['id'] ?? ''));
    if ($tid === '') {
        return null;
    }
    return [
        'id'      => $tid,
        'nama'    => trim((string)($tpl['nama'] ?? $tid)),
        'preview' => basename(trim((string)($tpl['preview'] ?? ''))),
    ];
}, $raw_templates)));

// Template yang dipilih dari URL (opsional), default ke template pertama
$template_id = clean($_GET['template'] ?? '');
if ($template_id === '' && !empty($raw_templates)) {
    $template_id = $raw_templates[0]['id'];
}

$selected_template = $raw_templates[0] ?? null;
foreach ($raw_templates as $tpl) {
    if ($tpl['id'] === $template_id) {
        $selected_template = $tpl;
        break;
    }
}

$selected_template_name = $selected_template['nama'] ?? 'Template Standar';
$selected_template_src  = template_preview_url($selected_template['preview'] ?? '');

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
// $pemasangan_options = [
//     'tanpa' => 'Tanpa tiang (langsung)',
//     'pipa'  => 'Pakai pipa / tiang',
//     'tali'  => 'Pakai tali',
// ];

$page_title = 'Pemesanan Banner Terima Jadi: ' . $produk['nama_produk'];
$active_nav = 'terima_jadi';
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
            <li class="breadcrumb-item"><a href="<?= url('customer/produk_terima_jadi.php') ?>">Produk Terima Jadi</a></li>
            <li class="breadcrumb-item active"><?= clean($produk['nama_produk']) ?></li>
          </ol>
        </nav>

        <!-- Header & Preview Produk -->
        <div class="card-custom p-4 mb-4">
          <div class="d-flex flex-column flex-md-row align-items-md-center gap-3">
            <div class="rounded border overflow-hidden bg-light flex-shrink-0" style="width: 100px; height: 80px;">
              <img id="preview_img"
                   class="template-thumb w-100 h-100 object-fit-cover"
                   src="<?= clean($selected_template_src) ?>"
                   alt="<?= clean($selected_template_name) ?>">
            </div>
            <div class="flex-grow-1">
              <h4 class="fw-bold mb-1"><?= clean($produk['nama_produk']) ?></h4>
              <div class="small text-muted">
                Template Desain: <span class="fw-bold text-dark" id="preview_name"><?= clean($selected_template_name) ?></span>
              </div>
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
            <h4 class="fw-bold mb-1">Form Pemesanan Banner Terima Jadi</h4>
            <p class="text-muted small mb-0">Pilih template, tentukan ukuran, bahan, dan finishing banner, lalu lengkapi teks yang akan dicetak</p>
          </div>

          <form id="orderBannerJadiForm" onsubmit="handleBannerJadiSubmit(event)">
            <input type="hidden" id="calc_base_price" value="<?= (int)$produk['harga'] ?>">
            <input type="hidden" id="product_id" value="<?= (int)$produk['id_produk'] ?>">
            <input type="hidden" id="product_name" value="<?= clean($produk['nama_produk']) ?>">
            <input type="hidden" id="calc_total_input" value="<?= (int)$produk['harga'] ?>">

            <div class="row g-3">
              <!-- Pilih Template -->
              <div class="col-12">
                <label class="form-label small fw-bold d-block">Pilih Template Desain <span class="text-danger">*</span></label>
                <?php if (empty($raw_templates)): ?>
                  <div class="alert alert-warning small mb-0">Belum ada template untuk produk ini.</div>
                <?php else: ?>
                  <div class="row g-2">
                    <?php foreach ($raw_templates as $tpl):
                        $tid     = $tpl['id'];
                        $tsrc    = template_preview_url($tpl['preview']);
                        $checked = ($tid === $template_id) ? 'checked' : '';
                    ?>
                      <div class="col-6 col-md-4">
                        <input type="radio" class="btn-check template-radio" name="template_pick"
                               id="tpl_<?= clean($tid) ?>"
                               value="<?= clean($tid) ?>"
                               data-nama="<?= clean($tpl['nama']) ?>"
                               data-src="<?= clean($tsrc) ?>"
                               <?= $checked ?> required>
                        <label class="btn btn-outline-secondary w-100 p-2 text-start" for="tpl_<?= clean($tid) ?>">
                          <img src="<?= clean($tsrc) ?>"
                               alt="<?= clean($tpl['nama']) ?>"
                               class="template-thumb w-100 rounded mb-1"
                               style="height: 90px; object-fit: cover;">
                          <div class="small fw-bold text-truncate"><?= clean($tpl['nama']) ?></div>
                        </label>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>

              <!-- Nama Produk -->
              <div class="col-12">
                <label class="form-label small fw-bold">Nama Produk Terima Jadi</label>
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

              <!-- Pemasangan (nonaktif) -->
              <!-- <div class="col-md-6">
                <label class="form-label small fw-bold">Cara Pemasangan <span class="text-danger">*</span></label>
                <select id="order_pemasangan" class="form-select" required>
                  <?php $first = true; foreach ($pemasangan_options as $val => $label): ?>
                    <option value="<?= clean($val) ?>" <?= $first ? 'selected' : '' ?>><?= clean($label) ?></option>
                  <?php $first = false; endforeach; ?>
                </select>
              </div> -->

              <!-- Tanggal -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Tanggal Pengambilan / Jadi <span class="text-danger">*</span></label>
                <input type="date" id="order_tanggal" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required>
              </div>

              <!-- Teks yang dicetak -->
              <div class="col-12">
                <label class="form-label small fw-bold">Teks / Tulisan yang Dicetak pada Banner <span class="text-danger">*</span></label>
                <textarea id="order_teks" class="form-control" rows="4" placeholder="Contoh:&#10;Judul: Grand Opening Warung Makan Bu Sari&#10;Tanggal: Sabtu, 20 Desember 2026&#10;Alamat: Jl. Pandanaran No. 10, Semarang&#10;Kontak: 0812-3456-7890" required></textarea>
                <span class="form-text small">Tulis judul, tanggal, alamat, atau kontak yang akan dicetak di banner. Pastikan ejaan sudah benar.</span>
              </div>

              <!-- Logo -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Logo / Gambar Pendukung (Opsional)</label>
                <input type="file" id="order_logo" class="form-control" accept="image/png,image/jpeg">
                <span class="form-text small">Unggah logo PNG (transparan) atau JPG, maks. 10MB. Resolusi tinggi lebih baik untuk banner.</span>
              </div>

              <!-- Catatan -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Catatan Khusus</label>
                <input type="text" id="order_catatan" class="form-control" placeholder="Contoh: Warna dominan merah, font tebal untuk judul">
              </div>
            </div>

            <!-- Live Subtotal -->
            <div class="card-custom p-4 my-4" style="background: var(--bg-surface); border-color: var(--border-color) !important;">
              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                  <span class="text-muted small d-block">Subtotal Belanja:</span>
                  <span class="fw-bold fs-3 text-brand" id="calc_total_display"><?= format_rupiah($produk['harga']) ?></span>
                  <div class="small text-muted mt-1" id="calc_rincian"></div>
                </div>
                <div class="text-end small text-muted">
                  Template & setting desain gratis tanpa biaya tambahan!
                </div>
              </div>
            </div>

            <div class="d-grid gap-2">
              <button type="submit" class="btn btn-brand py-3 fs-6 fw-bold">
                <i class="bi bi-cart-plus me-2"></i> Submit
              </button>
              <a href="<?= url('customer/produk_terima_jadi.php') ?>" class="btn btn-outline-secondary">Batal & Kembali</a>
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

  // Update preview produk saat template berubah
  document.querySelectorAll('.template-radio').forEach(function (radio) {
    radio.addEventListener('change', function () {
      document.getElementById('preview_name').textContent = radio.dataset.nama;
      const img = document.getElementById('preview_img');
      img.src = img.src.replace(/[^\/]+$/, radio.dataset.preview);
      img.alt = radio.dataset.nama;
    });
  });

  // Hitung subtotal otomatis
  const hargaSatuan = parseFloat(document.getElementById('calc_base_price').value) || 0;
  const elQty = document.getElementById('calc_qty');

  function hitungTotal() {
    const qty = Math.max(1, parseInt(elQty.value) || 1);
    const total = Math.round(hargaSatuan * qty);
    document.getElementById('calc_total_input').value = total;
    document.getElementById('calc_total_display').textContent = 'Rp ' + total.toLocaleString('id-ID');
  }
  elQty.addEventListener('input', hitungTotal);
  hitungTotal();

  // simpanKeKeranjang(item) ada di assets/js/main.js (simpan lalu langsung ke halaman keranjang)

  function handleBannerJadiSubmit(e) {
    e.preventDefault();

    const tplRadio = document.querySelector('input[name="template_pick"]:checked');
    if (!tplRadio) {
      alert('Silakan pilih template terlebih dahulu.');
      return;
    }

    const logo = document.getElementById('order_logo');
    if (logo.files.length && logo.files[0].size > 10 * 1024 * 1024) {
      alert('Ukuran file logo maksimal 10MB.');
      return;
    }

    const teks = document.getElementById('order_teks').value.trim();
    if (!teks) {
      alert('Data teks wajib diisi.');
      return;
    }

    const qty   = Math.max(1, parseInt(elQty.value) || 1);
    const total = parseFloat(document.getElementById('calc_total_input').value);
    const tplName = tplRadio.dataset.nama;

    simpanKeKeranjang({
      id: document.getElementById('product_id').value,
      nama: document.getElementById('product_name').value + ` (${tplName})`,
      tipe: 'terima_jadi',
      kategori: 'umum',
      bahan: document.getElementById('calc_bahan').value,
      ukuran: document.getElementById('order_ukuran').value,
      jumlah: qty,
      harga_satuan: total / qty,
      subtotal: total,
      tanggal_ambil: document.getElementById('order_tanggal').value,
      catatan: document.getElementById('order_catatan').value.trim(),
      template_id: tplRadio.value,
      template_nama: tplName,
      data_teks: teks,
      file_logo: logo.files.length ? logo.files[0].name : ''
    });
  }
</script>

</body>
</html>