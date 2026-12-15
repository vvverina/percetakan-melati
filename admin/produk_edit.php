<?php
// admin/produk_edit.php - Tampilan Edit Produk (Sesuai Gambar 4.49 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM produk WHERE id_produk = ?");
$stmt->execute([$id]);
$produk = $stmt->fetch();

if (!$produk) {
    set_flash('danger', 'Produk tidak ditemukan!');
    header('Location: ' . url('admin/produk.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_produk     = clean($_POST['nama_produk'] ?? '');
    $deskripsi       = clean($_POST['deskripsi'] ?? '');
    $kategori_produk = clean($_POST['kategori_produk'] ?? '');
    $harga           = (float)($_POST['harga'] ?? 0);
    $bahan_pilihan   = clean($_POST['bahan_pilihan'] ?? '');
    $is_active       = isset($_POST['is_active']) ? 1 : 0;

    $gambar = $produk['gambar'];
    if (!empty($_FILES['gambar']['name'])) {
        $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $gambar_nama = 'p_' . time() . '.' . $ext;
        $target = __DIR__ . '/../assets/img/products/' . $gambar_nama;
        if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target)) {
            $gambar = $gambar_nama;
        }
    }

    if (empty($nama_produk) || $harga <= 0) {
        $error = 'Nama produk dan harga wajib diisi!';
    } else {
        $stmt_up = $db->prepare("UPDATE produk SET nama_produk = ?, deskripsi = ?, kategori_produk = ?, harga = ?, bahan_pilihan = ?, gambar = ?, is_active = ? WHERE id_produk = ?");
        $stmt_up->execute([$nama_produk, $deskripsi, $kategori_produk, $harga, $bahan_pilihan, $gambar, $is_active, $id]);

        set_flash('success', "Perubahan data produk '{$nama_produk}' berhasil disimpan!");
        header('Location: ' . url('admin/produk.php'));
        exit;
    }
}

$page_title = 'Edit Produk: ' . clean($produk['nama_produk']);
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
      <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
          <a href="<?= url('admin/produk.php') ?>" class="text-muted small d-inline-flex align-items-center gap-1 mb-1">
            <i class="bi bi-arrow-left"></i> Kembali ke Data Produk
          </a>
          <h4 class="fw-bold mb-0">Detail & Edit Produk</h4>
        </div>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger py-2 small mb-3"><?= $error ?></div>
      <?php endif; ?>

      <!-- Layout Detail & Form Edit (Gambar 4.49 di PDF) -->
      <div class="row g-4 justify-content-center">
        <!-- Preview Visual Produk -->
        <div class="col-lg-4">
          <div class="card-custom p-4 text-center">
            <h6 class="fw-bold mb-3">Tampilan Preview Saat Ini</h6>
            <div class="rounded border overflow-hidden bg-light mx-auto mb-3" style="max-width: 280px; height: 210px;">
              <img src="<?= asset('img/products/' . ($produk['gambar'] ?: 'banner-outdoor.svg')) ?>" alt="<?= clean($produk['nama_produk']) ?>" class="w-100 h-100 object-fit-cover">
            </div>
            <div class="fs-4 fw-bold text-brand mb-3">
              <?= format_rupiah($produk['harga']) ?>
            </div>
            <hr>
            <div class="text-start small text-muted">
              <div><strong>Kategori:</strong> <?= clean($produk['kategori_produk']) ?></div>
              <div class="mt-1"><strong>Status:</strong> <?= $produk['is_active'] ? '<span class="text-success">Aktif (Ditampilkan)</span>' : '<span class="text-danger">Nonaktif</span>' ?></div>
            </div>
          </div>
        </div>

        <!-- Form Edit Input -->
        <div class="col-lg-8">
          <div class="card-custom p-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">Perbarui Informasi Produk</h5>

            <form method="POST" action="" enctype="multipart/form-data">
              <div class="mb-3">
                <label class="form-label small fw-bold">Nama Produk <span class="text-danger">*</span></label>
                <input type="text" name="nama_produk" class="form-control" value="<?= htmlspecialchars($produk['nama_produk']) ?>" required>
              </div>

              <div class="mb-3">
                <label class="form-label small fw-bold">Deskripsi Produk</label>
                <textarea name="deskripsi" class="form-control" rows="4"><?= htmlspecialchars($produk['deskripsi']) ?></textarea>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label class="form-label small fw-bold">Kategori Produk</label>
                  <input type="text" name="kategori_produk" class="form-control" value="<?= htmlspecialchars($produk['kategori_produk']) ?>" required>
                </div>

                <div class="col-md-6">
                  <label class="form-label small fw-bold">Harga Satuan / Mulai (Rp) <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <span class="input-group-text bg-transparent">Rp</span>
                    <input type="number" name="harga" class="form-control" value="<?= (int)$produk['harga'] ?>" required min="100">
                  </div>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label small fw-bold">Pilihan Bahan (Pisahkan dengan koma)</label>
                <input type="text" name="bahan_pilihan" class="form-control" value="<?= htmlspecialchars($produk['bahan_pilihan']) ?>" placeholder="Contoh: Art Carton 260gr, Ivory 300gr, Linen">
              </div>

              <div class="mb-3">
                <label class="form-label small fw-bold">Ganti Gambar Produk (Opsional)</label>
                <input type="file" name="gambar" class="form-control" accept="image/*">
                <div class="form-text small">Biarkan kosong jika tidak ingin mengubah gambar yang sudah ada.</div>
              </div>

              <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" name="is_active" id="isActiveSwitch" <?= $produk['is_active'] ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="isActiveSwitch">Produk Aktif & Muncul di Katalog Pemesanan</label>
              </div>

              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-brand px-4">
                  <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
                <a href="<?= url('admin/produk.php') ?>" class="btn btn-outline-secondary px-4">Batal</a>
              </div>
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
