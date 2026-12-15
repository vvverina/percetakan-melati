<?php
// customer/ulasan.php - Tampilan Ulasan Pelanggan (Sesuai Gambar 4.67 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_customer();
require_once __DIR__ . '/../includes/ulasan_helpers.php';

$db = get_db();
$pelanggan_id = $_SESSION['pelanggan_id'];
$filter_star = (int)($_GET['star'] ?? 0);

// Hanya pesanan yang sudah selesai & belum diulas yang bisa dipilih
$pesanan_bisa_diulas = get_pesanan_bisa_diulas($db, (int)$pelanggan_id);

// Handle Submit Ulasan Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $id_pesanan = (int)($_POST['id_pesanan'] ?? 0);
    $rating     = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $isi_ulasan = trim($_POST['isi_ulasan'] ?? '');

    // Validasi di server: pesanan harus milik pelanggan ini, selesai, dan belum diulas
    $pesanan_dipilih = null;
    foreach ($pesanan_bisa_diulas as $pb) {
        if ((int)$pb['id_pesanan'] === $id_pesanan) { $pesanan_dipilih = $pb; break; }
    }

    if (!$pesanan_dipilih) {
        set_flash('error', 'Anda hanya bisa mengulas produk yang pernah Anda beli (pesanan selesai) dan belum diulas.');
    } elseif ($isi_ulasan === '') {
        set_flash('error', 'Isi ulasan masih kosong.');
    } else {
        $gambar = upload_gambar_ulasan($_FILES['gambar_ulasan'] ?? []);
        if ($gambar === false) {
            set_flash('error', 'Foto tidak valid. Gunakan JPG/PNG/WEBP maksimal 2 MB.');
        } else {
            $id_admin = $db->query("SELECT id_admin FROM admin ORDER BY id_admin ASC LIMIT 1")->fetchColumn();
            if ($id_admin === false) {
                error_log('Gagal menyimpan ulasan: tabel admin kosong.');
                set_flash('error', 'Ulasan gagal dikirim karena sistem belum siap, silakan hubungi admin.');
            } else {
                try {
                    $stmt_ins = $db->prepare("
                        INSERT INTO ulasan (id_produk, id_pesanan, id_pelanggan, id_admin, rating, isi_ulasan, gambar_ulasan, tanggal_kirim)
                        VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                    ");
                    $stmt_ins->execute([
                        $pesanan_dipilih['id_produk'], $pesanan_dipilih['id_pesanan'],
                        $pelanggan_id, $id_admin, $rating, $isi_ulasan, $gambar
                    ]);

                    set_flash('success', 'Ulasan dan bintang rating Anda berhasil dikirim! Terima kasih atas feedback Anda.');
                    header('Location: ' . url('customer/ulasan.php'));
                    exit;
                } catch (PDOException $e) {
                    error_log('Gagal menyimpan ulasan: ' . $e->getMessage());
                    set_flash('error', 'Ulasan gagal dikirim, silakan coba lagi.');
                }
            }
        }
    }
}

// Ambil riwayat ulasan
$sql_rev = "
    SELECT u.*, pr.nama_produk, pr.gambar AS gambar_produk, pel.nama_lengkap AS nama_pelanggan
    FROM ulasan u
    JOIN produk pr ON u.id_produk = pr.id_produk
    JOIN pelanggan pel ON u.id_pelanggan = pel.id_pelanggan
    WHERE 1=1
";
$params = [];
if ($filter_star > 0) {
    $sql_rev .= " AND u.rating = ?";
    $params[] = $filter_star;
}
$sql_rev .= " ORDER BY u.id_ulasan DESC";
$stmt_r = $db->prepare($sql_rev);
$stmt_r->execute($params);
$reviews = $stmt_r->fetchAll();

$page_title = 'Ulasan & Testimoni Pelanggan - Percetakan Melati';
$active_nav = 'ulasan';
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
  <?php include __DIR__ . '/../includes/customer_sidebar.php'; ?>

  <main class="main-content">
    <?php include __DIR__ . '/../includes/customer_topbar.php'; ?>

<div class="container py-4 py-md-5">
  <div class="mx-auto" style="max-width: 820px;">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= url('customer/index.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item active">Ulasan & Rating</li>
      </ol>
    </nav>

    <!-- Header Section -->
    <div class="mb-4">
      <h3 class="fw-bold mb-1"><i class="bi bi-star-fill text-warning me-1"></i> Ulasan Produk & Kepuasan Pelanggan</h3>
      <p class="text-muted small">Beri penilaian hasil cetak kami dan lihat testimoni pelanggan lainnya</p>
    </div>

    <!-- Form Tulis Ulasan Baru Sesuai Gambar 4.67 di PDF -->
    <div class="card-custom p-4 p-md-5 mb-5">
      <div class="text-center mb-4 pb-2 border-bottom">
        <h5 class="fw-bold mb-1">Tulis Ulasan Baru</h5>
        <p class="text-muted small">Bagikan pengalaman Anda mengenai kualitas cetak dan ketepatan waktu Percetakan Melati</p>
      </div>

      <?php if (empty($pesanan_bisa_diulas)): ?>
        <div class="alert alert-info small mb-0">
          <i class="bi bi-info-circle me-1"></i>
          Anda belum bisa menulis ulasan. Ulasan hanya dapat diberikan untuk produk yang pernah Anda beli
          dan pesanannya sudah <strong>selesai</strong>.
        </div>
      <?php else: ?>
      <form method="POST" action="" enctype="multipart/form-data">
        <!-- Pilihan Produk (hanya yang pernah dibeli) -->
        <div class="mb-3">
          <label class="form-label small fw-bold">Pilih Produk yang Diulas</label>
          <select name="id_pesanan" class="form-select" required>
            <?php foreach ($pesanan_bisa_diulas as $pb): ?>
              <option value="<?= $pb['id_pesanan'] ?>">
                <?= clean($pb['nama_produk']) ?> &mdash; <?= clean($pb['kode_pesanan']) ?> (<?= tanggal_indo($pb['tanggal_pesan']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Hanya produk dari pesanan Anda yang sudah selesai yang tampil di sini.</div>
        </div>

        <!-- Rating Bintang Interaktif Sesuai Gambar 4.67 -->
        <div class="mb-3 text-center p-3 rounded border bg-light">
          <label class="form-label small fw-bold d-block mb-1">Berikan Rating Kepuasan Anda:</label>
          <div class="rating-input d-inline-flex gap-2 fs-3 text-warning">
            <input type="hidden" name="rating" id="reviewRatingInput" value="5">
            <i class="bi bi-star-fill" data-value="1"></i>
            <i class="bi bi-star-fill" data-value="2"></i>
            <i class="bi bi-star-fill" data-value="3"></i>
            <i class="bi bi-star-fill" data-value="4"></i>
            <i class="bi bi-star-fill" data-value="5"></i>
          </div>
          <div class="text-muted small mt-1" id="ratingDesc">Sangat Puas (5 Bintang)</div>
        </div>

        <!-- Textarea Pengalaman Sesuai Gambar 4.67 -->
        <div class="mb-3">
          <label class="form-label small fw-bold">Ulasan & Testimoni Anda</label>
          <textarea name="isi_ulasan" class="form-control" rows="4" placeholder="Bagikan pengalaman Anda dengan produk ini (contoh: Hasil cetak sangat tajam, kertas tebal, warna sesuai desain, dan pengerjaan tepat waktu)..." required></textarea>
        </div>

        <!-- Foto Hasil Cetak (opsional) -->
        <div class="mb-4">
          <label class="form-label small fw-bold">Foto Produk <span class="text-muted fw-normal">(opsional)</span></label>
          <input type="file" name="gambar_ulasan" id="gambarUlasan" class="form-control" accept="image/jpeg,image/png,image/webp">
          <div class="form-text">Format JPG/PNG/WEBP, maksimal 2 MB.</div>
          <img id="previewUlasan" class="img-thumbnail mt-2 d-none" style="max-height: 160px;" alt="Pratinjau foto">
        </div>

        <button type="submit" name="submit_review" class="btn btn-brand w-100 py-3 fw-bold">
          <i class="bi bi-send-fill me-1"></i> Kirim Ulasan
        </button>
      </form>
      <?php endif; ?>
    </div>

    <!-- Riwayat Ulasan Sesuai Gambar 4.67 di PDF -->
    <div class="card-custom p-4 p-md-5">
      <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4 pb-2 border-bottom">
        <h5 class="fw-bold mb-0">Riwayat Ulasan Pelanggan</h5>
        <!-- Filter Tabs Bintang Sesuai Gambar 4.67 -->
        <div class="d-flex gap-1">
          <a href="<?= url('customer/ulasan.php') ?>" class="btn btn-sm <?= $filter_star === 0 ? 'btn-brand' : 'btn-outline-secondary' ?>">Semua</a>
          <a href="<?= url('customer/ulasan.php?star=5') ?>" class="btn btn-sm <?= $filter_star === 5 ? 'btn-brand' : 'btn-outline-secondary' ?>">&#9733; 5</a>
          <a href="<?= url('customer/ulasan.php?star=4') ?>" class="btn btn-sm <?= $filter_star === 4 ? 'btn-brand' : 'btn-outline-secondary' ?>">&#9733; 4</a>
          <a href="<?= url('customer/ulasan.php?star=3') ?>" class="btn btn-sm <?= $filter_star === 3 ? 'btn-brand' : 'btn-outline-secondary' ?>">&#9733; 3</a>
        </div>
      </div>

      <!-- List Ulasan Cards Sesuai Gambar 4.67 di PDF -->
      <div class="d-flex flex-column gap-4">
        <?php if (empty($reviews)): ?>
          <div class="text-center py-4 text-muted small">
            Belum ada ulasan untuk filter bintang ini.
          </div>
        <?php else: ?>
          <?php foreach ($reviews as $rv): ?>
            <div class="p-3 rounded border bg-light">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                  <div class="fw-bold text-dark"><?= clean($rv['nama_produk']) ?></div>
                  <div class="text-muted small">Oleh: <strong><?= clean($rv['nama_pelanggan']) ?></strong> &bull; <?= tanggal_indo($rv['tanggal_kirim']) ?></div>
                </div>
                <div class="star-rating">
                  <?php for ($s = 1; $s <= 5; $s++): ?>
                    <i class="bi bi-star-fill <?= $s <= $rv['rating'] ? 'text-warning' : 'empty' ?>" style="font-size: 0.95rem;"></i>
                  <?php endfor; ?>
                </div>
              </div>

              <!-- Komentar Pelanggan -->
              <p class="mb-2 text-dark small" style="line-height: 1.5;">
                <?= nl2br(clean($rv['isi_ulasan'])) ?>
              </p>

              <?php if (!empty($rv['gambar_ulasan'])): ?>
                <a href="<?= asset('img/ulasan/' . clean($rv['gambar_ulasan'])) ?>" target="_blank">
                  <img src="<?= asset('img/ulasan/' . clean($rv['gambar_ulasan'])) ?>" class="img-thumbnail mb-2" style="max-height: 140px;" alt="Foto ulasan">
                </a>
              <?php endif; ?>

              <!-- Respon Penjual Sesuai Kotak Kuning di Gambar 4.67 di PDF -->
              <?php if (!empty($rv['balasan_admin'])): ?>
                <div class="p-3 rounded border mt-3" style="background: #FFFBEB; border-color: #FDE68A !important;">
                  <div class="d-flex align-items-center gap-1 mb-1">
                    <strong class="small text-dark" style="font-size: 0.8rem;">Respon penjual:</strong>
                  </div>
                  <div class="small text-muted" style="font-size: 0.85rem;">
                    <?= clean($rv['balasan_admin']) ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const stars = document.querySelectorAll('.rating-input i');
    const input = document.getElementById('reviewRatingInput');
    const desc = document.getElementById('ratingDesc');
    const labels = {
      1: 'Sangat Kurang (1 Bintang)',
      2: 'Kurang Puas (2 Bintang)',
      3: 'Cukup Bagus (3 Bintang)',
      4: 'Puas & Berkualitas (4 Bintang)',
      5: 'Sangat Puas & Rekomendasi (5 Bintang)'
    };

    const fileInput = document.getElementById('gambarUlasan');
    const preview = document.getElementById('previewUlasan');
    if (fileInput) {
      fileInput.addEventListener('change', function () {
        const f = this.files[0];
        if (f && f.size > 2 * 1024 * 1024) {
          alert('Ukuran foto maksimal 2 MB.');
          this.value = '';
          preview.classList.add('d-none');
          return;
        }
        if (f) {
          preview.src = URL.createObjectURL(f);
          preview.classList.remove('d-none');
        } else {
          preview.classList.add('d-none');
        }
      });
    }

    stars.forEach(s => {
      s.addEventListener('click', function () {
        const val = parseInt(this.getAttribute('data-value'));
        input.value = val;
        desc.textContent = labels[val];
      });
    });
  });
</script>

  </main>
</div>

</body>
</html>