<?php
// admin/produk_tambah.php - Form Tambah Produk (tanpa pilih layanan).
// Setiap produk otomatis bisa dipesan By Request maupun Terima Jadi,
// sehingga admin cukup mengisi data produk dan template desain.

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$db = get_db();
$error = '';

// Pilihan bahan (dipakai untuk by request & terima jadi)
$bahan_opsi = ['Art Paper', 'Ivory', 'Linen Jepang Tekstur', 'Chromo', 'PVC', 'Vinyl',
               'Flexi', 'HVS', 'Mug', 'Concorde (CC)', 'Sampul ASE', 'Stampel Flash', 'Manila', 'Injek'];

// Saran kategori dari data yang sudah ada
$kategori_saran = $db->query("SELECT DISTINCT kategori_produk FROM produk ORDER BY kategori_produk ASC")
                     ->fetchAll(PDO::FETCH_COLUMN);
foreach (['Digital Printing', 'Offset & Sablon', 'Merchandise', 'Perlengkapan Acara'] as $default_kat) {
    if (!in_array($default_kat, $kategori_saran, true)) {
        $kategori_saran[] = $default_kat;
    }
}

/**
 * Upload satu gambar dengan validasi ekstensi & ukuran.
 * Return nama file baru jika berhasil, atau null jika tidak ada file / gagal.
 */
function upload_gambar_produk(array $file, string $prefix, int $maxBytes = 2097152): ?string
{
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true) || $file['size'] > $maxBytes) {
        return null;
    }

    $dir = __DIR__ . '/../assets/img/products/';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $nama = $prefix . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    return move_uploaded_file($file['tmp_name'], $dir . $nama) ? $nama : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_produk     = clean($_POST['nama_produk'] ?? '');
    $deskripsi       = clean($_POST['deskripsi'] ?? '');
    $kategori_produk = clean(trim($_POST['kategori_produk'] ?? ''));
    $harga           = (float)($_POST['harga'] ?? 0);
    $bahan_pilihan   = implode(', ', array_intersect($_POST['bahan'] ?? [], $bahan_opsi));

    // Kumpulkan template desain (nama + gambar per template)
    $template_names = $_POST['template_nama'] ?? [];
    $tpl_files      = $_FILES['template_gambar'] ?? null;
    $templates = [];
    $urut = 1;

    foreach ($template_names as $idx => $tName) {
        $tName = trim($tName);
        if ($tName === '') {
            continue;
        }

        $preview = 'kn-minimal.svg';
        if ($tpl_files && isset($tpl_files['name'][$idx])) {
            $fileItem = [
                'name'     => $tpl_files['name'][$idx],
                'type'     => $tpl_files['type'][$idx],
                'tmp_name' => $tpl_files['tmp_name'][$idx],
                'error'    => $tpl_files['error'][$idx],
                'size'     => $tpl_files['size'][$idx],
            ];
            $hasil = upload_gambar_produk($fileItem, 'tpl' . $urut);
            if ($hasil) {
                $preview = $hasil;
            }
        }

        $templates[] = [
            'id'      => 'tpl-' . $urut,
            'nama'    => clean($tName),
            'preview' => $preview,
        ];
        $urut++;
    }
    $template_json = json_encode($templates);

    $gambar = 'banner-outdoor.svg';
    if (!empty($_FILES['gambar']['name'])) {
        $hasil = upload_gambar_produk($_FILES['gambar'], 'produk');
        if ($hasil) {
            $gambar = $hasil;
        }
    }

    if (empty($nama_produk) || $harga <= 0 || $kategori_produk === '') {
        $error = 'Nama produk, kategori, dan harga wajib diisi!';
    } elseif (empty($templates)) {
        $error = 'Minimal isi satu template desain untuk layanan Terima Jadi!';
    } else {
        // Kolom jenis_layanan tidak lagi dipakai untuk pembatasan; 'both' = tersedia untuk kedua layanan
        $stmt = $db->prepare("INSERT INTO produk (kategori_produk, jenis_layanan, nama_produk, harga, deskripsi, bahan_pilihan, template_json, gambar, is_active)
                              VALUES (?, 'both', ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([$kategori_produk, $nama_produk, $harga, $deskripsi, $bahan_pilihan, $template_json, $gambar]);

        set_flash('success', "Produk '{$nama_produk}' berhasil ditambahkan ke katalog!");
        header('Location: ' . url('admin/produk.php'));
        exit;
    }
}

$page_title = 'Tambah Produk - Percetakan Melati';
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
  <style>
    .template-item { background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 12px; }
    .template-thumb {
      width: 64px; height: 64px; flex-shrink: 0; border-radius: 10px; overflow: hidden;
      border: 1px dashed var(--border-color); display: flex; align-items: center; justify-content: center;
      background: rgba(0,0,0,.03); color: #9aa0a6; font-size: 1.4rem;
    }
    .template-thumb img { width: 100%; height: 100%; object-fit: cover; }
  </style>
</head>
<body>
<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>
  <main class="main-content">
    <?php include __DIR__ . '/../includes/admin_topbar.php'; ?>
    <div class="p-3 p-md-4">
      <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
          <a href="<?= url('admin/produk.php') ?>" class="text-muted small d-inline-flex align-items-center gap-1 mb-1">
            <i class="bi bi-arrow-left"></i> Kembali ke Data Produk
          </a>
          <h4 class="fw-bold mb-0">Tambah Produk</h4>
        </div>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger py-2 small mb-3"><?= $error ?></div>
      <?php endif; ?>

      <div class="card-custom p-4 mx-auto" style="max-width: 780px;">
        <div class="text-center pb-3 border-bottom mb-4">
          <h5 class="fw-bold mb-1">Form Tambah Produk</h5>
          <p class="text-muted small mb-0">Produk ini otomatis tersedia untuk layanan <strong>By Request</strong> (pelanggan upload desain sendiri) dan <strong>Terima Jadi</strong> (pelanggan memilih template).</p>
        </div>

        <form method="POST" action="" enctype="multipart/form-data">
          <!-- Nama Produk -->
          <div class="mb-3">
            <label class="form-label small fw-bold">Nama Produk <span class="text-danger">*</span></label>
            <input type="text" name="nama_produk" class="form-control" placeholder="Contoh: Kartu Nama Bisnis Elegan" required>
          </div>

          <!-- Deskripsi -->
          <div class="mb-3">
            <label class="form-label small fw-bold">Deskripsi Produk</label>
            <textarea name="deskripsi" class="form-control" rows="3" placeholder="Jelaskan spesifikasi, keunggulan cetak, dan paket produk..."></textarea>
          </div>

          <!-- Bahan -->
          <div class="mb-3">
            <label class="form-label small fw-bold d-block">Pilihan Bahan / Material</label>
            <div class="row g-2 p-3 rounded border" style="background: var(--bg-surface); border-color: var(--border-color) !important;">
              <?php foreach ($bahan_opsi as $i => $bhn): ?>
                <div class="col-sm-4 col-6">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="bahan[]" value="<?= clean($bhn) ?>" id="b<?= $i ?>">
                    <label class="form-check-label small" for="b<?= $i ?>"><?= clean($bhn) ?></label>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <!-- Kategori -->
            <div class="col-md-6">
              <label class="form-label small fw-bold">Kategori Produk <span class="text-danger">*</span></label>
              <input type="text" name="kategori_produk" class="form-control" list="kategoriList"
                     placeholder="Pilih atau ketik kategori baru" required>
              <datalist id="kategoriList">
                <?php foreach ($kategori_saran as $kat): ?>
                  <option value="<?= clean($kat) ?>">
                <?php endforeach; ?>
              </datalist>
            </div>
            <!-- Harga -->
            <div class="col-md-6">
              <label class="form-label small fw-bold">Harga Mulai (Rp) <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text bg-transparent">Rp</span>
                <input type="number" name="harga" class="form-control" placeholder="25000" required min="100">
              </div>
            </div>
          </div>

          <!-- Gambar Utama -->
          <div class="mb-3">
            <label class="form-label small fw-bold">Gambar Utama Produk</label>
            <input type="file" name="gambar" class="form-control" accept="image/*">
            <div class="form-text small">Jika dikosongkan akan menggunakan gambar ilustrasi default.</div>
          </div>

          <!-- Template Desain (untuk layanan Terima Jadi) -->
          <div class="mb-4">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <label class="form-label small fw-bold mb-0">Template Desain Siap Pakai <span class="text-danger">*</span></label>
              <button type="button" id="btnTambahTemplate" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-plus-lg me-1"></i> Tambah Template
              </button>
            </div>
            <div id="templateList" class="d-flex flex-column gap-2"></div>
            <div class="form-text small">Upload gambar preview tiap template (JPG/PNG/WEBP/SVG, maks. 2 MB). Jika tidak diupload, dipakai gambar default.</div>
          </div>

          <div class="d-grid gap-2">
            <button type="submit" class="btn btn-brand py-2 fs-6">
              <i class="bi bi-cloud-arrow-up-fill me-1"></i> Simpan Produk
            </button>
            <a href="<?= url('admin/produk.php') ?>" class="btn btn-outline-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </main>
</div>
<div class="toast-container-custom toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
(function () {
  const list = document.getElementById('templateList');
  const defaults = [
    'Template 1: Modern Minimalis',
    'Template 2: Luxury Executive Gold',
    'Template 3: Creative Studio Dynamic',
    'Template 4: Tech Startup Horizon'
  ];
  function addTemplate(nama) {
    const row = document.createElement('div');
    row.className = 'template-item p-2 d-flex align-items-center gap-3';
    row.innerHTML = `
      <div class="template-thumb"><i class="bi bi-image"></i></div>
      <div class="flex-grow-1">
        <input type="text" name="template_nama[]" class="form-control form-control-sm mb-2" placeholder="Nama template, misal: Template 5: Classic Elegant">
        <input type="file" name="template_gambar[]" class="form-control form-control-sm" accept="image/*">
      </div>
      <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-template" title="Hapus template">
        <i class="bi bi-trash"></i>
      </button>`;
    row.querySelector('input[type=text]').value = nama || '';
    list.appendChild(row);
  }
  document.getElementById('btnTambahTemplate').addEventListener('click', function () {
    addTemplate('');
    const last = list.lastElementChild.querySelector('input[type=text]');
    if (last) last.focus();
  });
  list.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-hapus-template');
    if (!btn) return;
    if (list.children.length <= 1) {
      alert('Minimal harus ada satu template.');
      return;
    }
    btn.closest('.template-item').remove();
  });
  list.addEventListener('change', function (e) {
    if (e.target.type !== 'file') return;
    const thumb = e.target.closest('.template-item').querySelector('.template-thumb');
    const file = e.target.files[0];
    if (!file) {
      thumb.innerHTML = '<i class="bi bi-image"></i>';
      return;
    }
    if (file.size > 2 * 1024 * 1024) {
      alert('Ukuran gambar maksimal 2 MB.');
      e.target.value = '';
      thumb.innerHTML = '<i class="bi bi-image"></i>';
      return;
    }
    const img = document.createElement('img');
    img.src = URL.createObjectURL(file);
    img.onload = () => URL.revokeObjectURL(img.src);
    thumb.innerHTML = '';
    thumb.appendChild(img);
  });
  defaults.forEach(addTemplate);
})();
</script>
</body>
</html>
