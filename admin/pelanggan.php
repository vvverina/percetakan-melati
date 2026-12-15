<?php
// admin/pelanggan.php - Manajemen Data Pelanggan (Sesuai Gambar 4.50 di PDF)

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$db = get_db();

// Ambil daftar pelanggan beserta total pesanan yang pernah dibuat
$stmt = $db->query("
    SELECT p.*, COUNT(pes.id_pesanan) AS total_pesanan, COALESCE(SUM(pes.total_bayar), 0) AS total_transaksi
    FROM pelanggan p
    LEFT JOIN pesanan pes ON p.id_pelanggan = pes.id_pelanggan
    GROUP BY p.id_pelanggan
    ORDER BY p.id_pelanggan ASC
");
$pelanggan_list = $stmt->fetchAll();

$total_pelanggan = count($pelanggan_list);
$page_title = 'Data Pelanggan - Percetakan Melati';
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
          <h4 class="fw-bold mb-1">Data Pelanggan Percetakan</h4>
          <p class="text-muted small mb-0">Daftar pengguna terdaftar, riwayat jumlah pesanan, dan kontak pelanggan</p>
        </div>
        <div class="d-flex align-items-center gap-2">
          <input type="text" class="form-control form-control-sm table-search-input" data-table="customerTable" placeholder="Cari nama, email, no HP..." style="width: 250px;">
        </div>
      </div>

      <!-- Ringkasan Pelanggan -->
      <div class="row g-3 mb-4">
        <div class="col-sm-4">
          <div class="card-custom p-3 d-flex align-items-center gap-3">
            <div class="stat-icon blue"><i class="bi bi-people-fill"></i></div>
            <div>
              <div class="text-muted small">Total Pelanggan Terdaftar</div>
              <div class="fw-bold fs-4"><?= $total_pelanggan ?> Orang</div>
            </div>
          </div>
        </div>
        <div class="col-sm-4">
          <div class="card-custom p-3 d-flex align-items-center gap-3">
            <div class="stat-icon green"><i class="bi bi-cart-check-fill"></i></div>
            <div>
              <div class="text-muted small">Pelanggan Aktif Memesan</div>
              <div class="fw-bold fs-4">
                <?= count(array_filter($pelanggan_list, fn($p) => $p['total_pesanan'] > 0)) ?> Akun
              </div>
            </div>
          </div>
        </div>
        <div class="col-sm-4">
          <div class="card-custom p-3 d-flex align-items-center gap-3">
            <div class="stat-icon brown"><i class="bi bi-geo-alt-fill"></i></div>
            <div>
              <div class="text-muted small">Cakupan Wilayah</div>
              <div class="fw-bold fs-5">Wonosobo & Sekitarnya</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabel Data Pelanggan Sesuai Gambar 4.50 di PDF -->
      <div class="card-custom p-4">
        <div class="table-responsive">
          <table class="table-modern" id="customerTable">
            <thead>
              <tr>
                <th style="width: 60px;">No</th>
                <th>Nama Pelanggan</th>
                <th>Email</th>
                <th>No HP / WhatsApp</th>
                <th>Total Pesanan</th>
                <th>Alamat Pengiriman</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($pelanggan_list)): ?>
                <tr>
                  <td colspan="7" class="text-center py-4 text-muted">Belum ada pelanggan terdaftar.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($pelanggan_list as $idx => $p): ?>
                  <tr>
                    <td>
                      <span class="fw-bold font-monospace text-muted"><?= sprintf("%03d", $p['id_pelanggan']) ?></span>
                    </td>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <div class="sidebar-brand-icon" style="width: 32px; height: 32px; border-radius: 50%; font-size: 0.9rem; background: linear-gradient(135deg, #64748B, #475569);">
                          <i class="bi bi-person"></i>
                        </div>
                        <div>
                          <div class="fw-bold text-dark"><?= clean($p['nama_lengkap']) ?></div>
                          <div class="text-muted small" style="font-size: 0.72rem;">@<?= clean($p['username']) ?></div>
                        </div>
                      </div>
                    </td>
                    <td><?= clean($p['email']) ?></td>
                    <td>
                      <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $p['telp_pelanggan'] ?: '081234567890') ?>" target="_blank" class="text-success text-decoration-none fw-semibold">
                        <i class="bi bi-whatsapp me-1"></i> <?= clean($p['telp_pelanggan'] ?: '-') ?>
                      </a>
                    </td>
                    <td>
                      <span class="badge badge-soft-primary px-3 py-1 font-monospace fs-6">
                        <?= $p['total_pesanan'] ?> Pesanan
                      </span>
                    </td>
                    <td class="small text-muted" style="max-width: 250px;">
                      <div class="text-truncate" title="<?= clean($p['alamat']) ?>">
                        <?= clean($p['alamat'] ?: 'Belum diisi') ?>
                      </div>
                    </td>
                    <td class="text-end">
                      <div class="btn-group btn-group-sm">
                        <a href="<?= url('admin/chat.php?customer=' . $p['id_pelanggan']) ?>" class="btn btn-outline-primary" title="Kirim Pesan">
                          <i class="bi bi-chat-dots"></i>
                        </a>
                        <button type="button" class="btn btn-outline-secondary" onclick="showCustomerDetail(<?= htmlspecialchars(json_encode($p)) ?>)" title="Detail Lengkap">
                          <i class="bi bi-eye"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Modal Detail Pelanggan -->
<div class="modal fade" id="customerDetailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 16px;">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold"><i class="bi bi-person-lines-fill me-2 text-brand"></i> Detail Data Pelanggan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4" id="customerDetailContent">
        <!-- Rendered via JS -->
      </div>
    </div>
  </div>
</div>

<div class="toast-container-custom toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
  function showCustomerDetail(cust) {
    const content = `
      <div class="text-center mb-3">
        <div class="sidebar-brand-icon mx-auto mb-2" style="width: 50px; height: 50px; border-radius: 50%; font-size: 1.4rem;">
          <i class="bi bi-person-fill"></i>
        </div>
        <h5 class="fw-bold mb-0">${cust.nama_lengkap}</h5>
        <div class="text-muted small">${cust.email}</div>
      </div>
      <ul class="list-group list-group-flush small">
        <li class="list-group-item d-flex justify-content-between px-0">
          <span class="text-muted">Username:</span>
          <span class="fw-semibold">@${cust.username}</span>
        </li>
        <li class="list-group-item d-flex justify-content-between px-0">
          <span class="text-muted">No. WhatsApp / HP:</span>
          <span class="fw-semibold">${cust.telp_pelanggan || '-'}</span>
        </li>
        <li class="list-group-item d-flex justify-content-between px-0">
          <span class="text-muted">Total Riwayat Pesanan:</span>
          <span class="badge badge-soft-primary">${cust.total_pesanan} Kali Pesan</span>
        </li>
        <li class="list-group-item d-flex justify-content-between px-0">
          <span class="text-muted">Akumulasi Belanja:</span>
          <span class="fw-bold text-brand">Rp ${parseInt(cust.total_transaksi).toLocaleString('id-ID')}</span>
        </li>
        <li class="list-group-item px-0">
          <span class="text-muted d-block mb-1">Alamat Lengkap:</span>
          <div class="p-2 rounded bg-light border">${cust.alamat || 'Belum mencantumkan alamat.'}</div>
        </li>
      </ul>
      <div class="mt-4 d-grid">
        <a href="<?= url('admin/chat.php?customer=') ?>${cust.id_pelanggan}" class="btn btn-brand btn-sm">
          <i class="bi bi-chat-dots-fill me-1"></i> Buka Ruang Chat Pelanggan Ini
        </a>
      </div>
    `;
    document.getElementById('customerDetailContent').innerHTML = content;
    const modal = new bootstrap.Modal(document.getElementById('customerDetailModal'));
    modal.show();
  }
</script>
</body>
</html>
