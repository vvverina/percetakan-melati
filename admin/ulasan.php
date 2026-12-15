<?php
// admin/ulasan.php - Tampilan Admin Mengelola Ulasan (Sesuai Gambar 4.54 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$db = get_db();

// Handle Balas Ulasan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['balas_ulasan'])) {
    $id_ul = (int)($_POST['id_ulasan'] ?? 0);
    $balasan = clean($_POST['balasan_admin'] ?? '');

    $stmt_up = $db->prepare("UPDATE ulasan SET balasan_admin = ? WHERE id_ulasan = ?");
    $stmt_up->execute([$balasan, $id_ul]);

    set_flash('success', 'Balasan ulasan berhasil disimpan dan tampil untuk pelanggan!');
    header('Location: ' . url('admin/ulasan.php'));
    exit;
}

// Fetch reviews
$stmt = $db->query("
    SELECT u.*, pel.nama_lengkap AS nama_pelanggan, pel.email AS email_pelanggan,
           pr.nama_produk, pr.gambar AS gambar_produk
    FROM ulasan u
    JOIN pelanggan pel ON u.id_pelanggan = pel.id_pelanggan
    JOIN produk pr ON u.id_produk = pr.id_produk
    ORDER BY u.id_ulasan DESC
");
$reviews = $stmt->fetchAll();

$total_ulasan = count($reviews);
$total_rating_sum = array_sum(array_map(fn($r) => $r['rating'], $reviews));
$avg_rating = $total_ulasan > 0 ? round($total_rating_sum / $total_ulasan, 1) : 5.0;
$belum_dibalas = count(array_filter($reviews, fn($r) => empty($r['balasan_admin'])));

// Star breakdown count
$star_counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
foreach ($reviews as $r) {
    $rt = (int)$r['rating'];
    if (isset($star_counts[$rt])) $star_counts[$rt]++;
}

$page_title = 'Kelola Ulasan Pelanggan - Percetakan Melati';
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
          <h4 class="fw-bold mb-1">Manajemen Ulasan & Kepuasan Pelanggan</h4>
          <p class="text-muted small mb-0">Pantau rating kualitas cetak dan respon masukan dari pembeli</p>
        </div>
      </div>

      <!-- 3 Metrics Top Cards Sesuai Gambar 4.54 di PDF -->
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="stat-card">
            <div>
              <div class="stat-label">Total Ulasan Masuk</div>
              <div class="stat-value text-dark"><?= $total_ulasan ?></div>
            </div>
            <div class="stat-icon blue"><i class="bi bi-chat-heart-fill"></i></div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="stat-card">
            <div>
              <div class="stat-label">Rata-rata Rating</div>
              <div class="stat-value text-warning d-flex align-items-center gap-2">
                <span><?= $avg_rating ?></span>
                <span class="fs-6 text-muted">/ 5.0</span>
              </div>
            </div>
            <div class="stat-icon orange"><i class="bi bi-star-fill"></i></div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="stat-card">
            <div>
              <div class="stat-label">Ulasan Belum Dibalas</div>
              <div class="stat-value text-danger"><?= $belum_dibalas ?></div>
            </div>
            <div class="stat-icon brown"><i class="bi bi-reply-fill"></i></div>
          </div>
        </div>
      </div>

      <!-- Star Breakdown Card Sesuai Gambar 4.54 di PDF -->
      <div class="card-custom p-4 mb-4">
        <div class="row align-items-center">
          <div class="col-md-4 text-center border-end-md">
            <h1 class="display-3 fw-bold text-brand mb-1"><?= $avg_rating ?></h1>
            <div class="star-rating mb-2">
              <?php for ($s = 1; $s <= 5; $s++): ?>
                <i class="bi bi-star-fill <?= $s <= round($avg_rating) ? 'text-warning' : 'empty' ?>"></i>
              <?php endfor; ?>
            </div>
            <div class="text-muted small">Berdasarkan <?= $total_ulasan ?> ulasan pelanggan</div>
          </div>
          <div class="col-md-8 ps-md-4 mt-3 mt-md-0">
            <?php for ($star = 5; $star >= 1; $star--): ?>
              <?php 
                $cnt = $star_counts[$star];
                $pct = $total_ulasan > 0 ? ($cnt / $total_ulasan) * 100 : 0;
              ?>
              <div class="d-flex align-items-center gap-3 mb-2 small">
                <span class="text-muted fw-bold" style="width: 25px;"><?= $star ?> <i class="bi bi-star-fill text-warning"></i></span>
                <div class="progress flex-grow-1" style="height: 8px;">
                  <div class="progress-bar bg-warning" role="progressbar" style="width: <?= $pct ?>%;"></div>
                </div>
                <span class="text-muted text-end font-monospace" style="width: 35px;"><?= $cnt ?></span>
              </div>
            <?php endfor; ?>
          </div>
        </div>
      </div>

      <!-- Daftar Ulasan Pelanggan -->
      <div class="card-custom p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h5 class="fw-bold mb-0">Semua Ulasan Masuk</h5>
          <input type="text" class="form-control form-control-sm table-search-input" data-table="reviewsContainer" placeholder="Cari ulasan..." style="width: 200px;">
        </div>

        <div class="d-flex flex-column gap-3" id="reviewsContainer">
          <?php foreach ($reviews as $rev): ?>
            <div class="p-3 p-md-4 rounded border bg-light">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                  <div class="fw-bold fs-6"><?= clean($rev['nama_pelanggan']) ?></div>
                  <div class="text-muted small">Produk: <strong><?= clean($rev['nama_produk']) ?></strong> &bull; <?= tanggal_indo($rev['tanggal_kirim']) ?></div>
                </div>
                <div class="star-rating">
                  <?php for ($s = 1; $s <= 5; $s++): ?>
                    <i class="bi bi-star-fill <?= $s <= $rev['rating'] ? 'text-warning' : 'empty' ?>"></i>
                  <?php endfor; ?>
                </div>
              </div>

              <div class="my-3 p-3 rounded bg-white border small">
                "<?= nl2br(clean($rev['isi_ulasan'])) ?>"
              </div>

              <?php if (!empty($rev['gambar_ulasan'])): ?>
                <a href="<?= asset('img/ulasan/' . clean($rev['gambar_ulasan'])) ?>" target="_blank">
                  <img src="<?= asset('img/ulasan/' . clean($rev['gambar_ulasan'])) ?>" class="img-thumbnail mb-3" style="max-height: 140px;" alt="Foto ulasan">
                </a>
              <?php endif; ?>

              <!-- Balasan Admin jika ada -->
              <?php if (!empty($rev['balasan_admin'])): ?>
                <div class="p-3 rounded border ms-md-4 mb-2" style="background: #FFFBEB; border-color: #FDE68A !important;">
                  <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="bi bi-reply-fill text-warning"></i>
                    <strong class="small text-dark">Balasan dari Percetakan Melati:</strong>
                  </div>
                  <div class="small text-dark"><?= clean($rev['balasan_admin']) ?></div>
                </div>
              <?php endif; ?>

              <div class="text-end mt-2">
                <button type="button" class="btn btn-sm <?= empty($rev['balasan_admin']) ? 'btn-brand' : 'btn-outline-secondary' ?>" onclick="openReplyModal(<?= $rev['id_ulasan'] ?>, '<?= addslashes(clean($rev['nama_pelanggan'])) ?>', '<?= addslashes(clean($rev['balasan_admin'] ?? '')) ?>')">
                  <i class="bi bi-chat-left-text me-1"></i> <?= empty($rev['balasan_admin']) ? 'Balas Ulasan Ini' : 'Edit Balasan' ?>
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Modal Balas Ulasan -->
<div class="modal fade" id="replyModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 16px;">
      <form method="POST" action="">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold" id="replyModalTitle">Balas Ulasan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <input type="hidden" name="id_ulasan" id="replyReviewId">
          <div class="mb-3">
            <label class="form-label small fw-bold">Tulis Balasan Resmi Percetakan:</label>
            <textarea name="balasan_admin" id="replyText" class="form-control" rows="4" placeholder="Terima kasih atas ulasannya! Kami senang Anda puas dengan hasil cetakan kami..." required></textarea>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="balas_ulasan" class="btn btn-brand btn-sm">Kirim Balasan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="toast-container-custom toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
  function openReplyModal(id, custName, currentReply) {
    document.getElementById('replyReviewId').value = id;
    document.getElementById('replyModalTitle').textContent = `Balas Ulasan: ${custName}`;
    document.getElementById('replyText').value = currentReply || '';
    const modal = new bootstrap.Modal(document.getElementById('replyModal'));
    modal.show();
  }
</script>
</body>
</html>
