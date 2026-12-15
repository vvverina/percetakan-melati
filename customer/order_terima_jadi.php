<?php
// customer/order_terima_jadi.php - Form Pemesanan Produk Terima Jadi (umum, selain banner)

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/produk_helpers.php';
require_customer();

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

// Tanpa ID yang valid, kembali ke katalog
if ($id <= 0) {
    header('Location: ' . url('customer/produk_terima_jadi.php'));
    exit;
}

$stmt = $db->prepare ("SELECT * FROM produk
                      WHERE id_produk = ? AND is_active = 1
                      LIMIT 1");
$stmt->execute([$id]);
$produk = $stmt->fetch();

if (!$produk) {
    header('Location: ' . url('customer/produk_terima_jadi.php?error=tidak_ditemukan'));
    exit;
}

// Produk banner harus lewat form banner
if (isBannerProduk($produk)) {
    header('Location: ' . url('customer/order_banner_jadi.php?id=' . (int)$produk['id_produk']));
    exit;
}

$raw_templates = json_decode($produk['template_json'] ?? '[]', true);
if (!is_array($raw_templates)) {
    $raw_templates = [];
}

// Template dipilih dari parameter URL (opsional), default ke template pertama
$template_id = clean($_GET['template'] ?? '');
if ($template_id === '' && !empty($raw_templates)) {
    $template_id = $raw_templates[0]['id'] ?? '';
}

$selected_template_name = 'Template Standar';
$selected_template_preview = 'kn-minimal.svg';
foreach ($raw_templates as $tpl) {
    if (($tpl['id'] ?? '') === $template_id) {
        $selected_template_name = $tpl['nama'];
        $selected_template_preview = $tpl['preview'] ?? 'kn-minimal.svg';
        break;
    }
}

$bahan_options = array_map('trim', explode(',', $produk['bahan_pilihan'] ?: 'Art Carton 260gr, Ivory 300gr, Linen, Jasmine'));

$page_title = 'Pemesanan Terima Jadi: ' . $produk['nama_produk'];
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
              <img id="preview_img" src="<?= asset('img/templates/' . $selected_template_preview) ?>" alt="<?= clean($selected_template_name) ?>" class="w-100 h-100 object-fit-cover">
            </div>
            <div class="flex-grow-1">
              <h4 class="fw-bold mb-1"><?= clean($produk['nama_produk']) ?></h4>
              <div class="small text-muted">
                Template Desain: <span class="fw-bold text-dark" id="preview_name"><?= clean($selected_template_name) ?></span>
              </div>
            </div>
            <div class="text-md-end border-start-md ps-md-3">
              <div class="text-muted small">Harga Satuan:</div>
              <div class="fw-bold fs-4 text-brand"><?= format_rupiah($produk['harga']) ?></div>
            </div>
          </div>
        </div>

        <!-- Formulir Pemesanan -->
        <div class="card-custom p-4 p-md-5">
          <div class="text-center mb-4 pb-2 border-bottom">
            <h4 class="fw-bold mb-1">Form Pemesanan By Request</h4>
            <p class="text-muted small mb-0">Lengkapi data ukuran, jenis bahan, dan unggah file siap cetak Anda</p>
          </div>

          <form id="orderJadiForm" onsubmit="handleJadiSubmit(event)">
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
                        $tid     = $tpl['id'] ?? '';
                        $tprev   = $tpl['preview'] ?? 'kn-minimal.svg';
                        $checked = ($tid === $template_id) ? 'checked' : '';
                    ?>
                      <div class="col-6 col-md-4">
                        <input type="radio" class="btn-check template-radio" name="template_pick"
                               id="tpl_<?= clean($tid) ?>"
                               value="<?= clean($tid) ?>"
                               data-nama="<?= clean($tpl['nama']) ?>"
                               data-preview="<?= clean($tprev) ?>"
                               <?= $checked ?> required>
                        <label class="btn btn-outline-secondary w-100 p-2 text-start" for="tpl_<?= clean($tid) ?>">
                          <img src="<?= asset('img/templates/' . $tprev) ?>" alt="<?= clean($tpl['nama']) ?>" class="w-100 rounded mb-1" style="height: 90px; object-fit: cover;">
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

              <!-- Jumlah Pesanan -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Jumlah Pesanan (Pcs / Box) <span class="text-danger">*</span></label>
                <input type="number" id="calc_qty" class="form-control" min="1" value="1" required>
              </div>

              <!-- Ukuran -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Ukuran Produk Standar</label>
                <input type="text" id="order_ukuran" class="form-control" value="Standar Pabrikasi (9 x 5.5 cm)" required>
              </div>

              <!-- Bahan -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Pilihan Bahan / Kertas <span class="text-danger">*</span></label>
                <select id="calc_bahan" class="form-select" required>
                  <?php foreach ($bahan_options as $idx => $bhn): ?>
                    <option value="<?= clean($bhn) ?>" data-extra="0" <?= $idx === 0 ? 'selected' : '' ?>>
                      <?= clean($bhn) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Tanggal Pengambilan -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Tanggal Pengambilan / Jadi <span class="text-danger">*</span></label>
                <input type="date" id="order_tanggal" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 days')) ?>" required>
              </div>

              <!-- Data Teks Kustom -->
              <div class="col-12">
                <label class="form-label small fw-bold">Data Teks / Tulisan Yang Dicetak pada Template <span class="text-danger">*</span></label>
                <textarea id="order_teks" class="form-control" rows="3" placeholder="Contoh:&#10;Nama: Budi Santoso, S.Kom&#10;Jabatan: Founder & CEO TechSolusi&#10;No HP: 0812-3456-7890&#10;Email: budi@techsolusi.com" required></textarea>
                <span class="form-text small">Tuliskan data identitas, nama instansi, atau tanggal acara yang akan dimasukkan ke dalam desain.</span>
              </div>

              <!-- Logo / Gambar -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Logo / Gambar Pendukung (Opsional)</label>
                <input type="file" id="order_logo" class="form-control" accept="image/png,image/jpeg">
                <span class="form-text small">Unggah logo PNG (transparan) atau JPG, maks. 10MB.</span>
              </div>

              <!-- Catatan Khusus -->
              <div class="col-md-6">
                <label class="form-label small fw-bold">Catatan Khusus</label>
                <input type="text" id="order_catatan" class="form-control" placeholder="Contoh: Finishing laminasi doff, font warna emas">
              </div>
            </div>

            <!-- Live Subtotal -->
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

            <!-- Tombol -->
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

  function handleJadiSubmit(e) {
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