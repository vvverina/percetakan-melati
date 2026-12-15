<?php
// admin/ongkir.php - Kelola Tarif Ongkir Berdasarkan Kota / Jarak Pengiriman
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();
$db = get_db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'tambah') {
        $nama_wilayah = clean($_POST['nama_wilayah'] ?? '');
        $jarak_min    = max(0, (int)($_POST['jarak_min_km'] ?? 0));
        $jarak_max    = max($jarak_min, (int)($_POST['jarak_max_km'] ?? 0));
        $tarif        = max(0, (float)($_POST['tarif_ongkir'] ?? 0));
        $tarif_per_km = max(0, (float)($_POST['tarif_per_km'] ?? 1500));
        $estimasi     = clean($_POST['estimasi'] ?? '1-2 Hari');
        if ($nama_wilayah === '') {
            set_flash('danger', 'Nama wilayah / kota tujuan wajib diisi!');
        } else {
            $stmt = $db->prepare("INSERT INTO tarif_ongkir (nama_wilayah, jarak_min_km, jarak_max_km, tarif_ongkir, tarif_per_km, estimasi, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$nama_wilayah, $jarak_min, $jarak_max, $tarif, $tarif_per_km, $estimasi]);
            set_flash('success', "Tarif ongkir wilayah '{$nama_wilayah}' berhasil ditambahkan!");
        }
        header('Location: ' . url('admin/ongkir.php'));
        exit;
    }
    if ($aksi === 'edit') {
        $id_ongkir    = (int)($_POST['id_ongkir'] ?? 0);
        $nama_wilayah = clean($_POST['nama_wilayah'] ?? '');
        $jarak_min    = max(0, (int)($_POST['jarak_min_km'] ?? 0));
        $jarak_max    = max($jarak_min, (int)($_POST['jarak_max_km'] ?? 0));
        $tarif        = max(0, (float)($_POST['tarif_ongkir'] ?? 0));
        $tarif_per_km = max(0, (float)($_POST['tarif_per_km'] ?? 1500));
        $estimasi     = clean($_POST['estimasi'] ?? '1-2 Hari');
        $is_active    = isset($_POST['is_active']) ? 1 : 0;
        if ($id_ongkir > 0 && $nama_wilayah !== '') {
            $stmt = $db->prepare("UPDATE tarif_ongkir SET nama_wilayah = ?, jarak_min_km = ?, jarak_max_km = ?, tarif_ongkir = ?, tarif_per_km = ?, estimasi = ?, is_active = ? WHERE id_ongkir = ?");
            $stmt->execute([$nama_wilayah, $jarak_min, $jarak_max, $tarif, $tarif_per_km, $estimasi, $is_active, $id_ongkir]);
            set_flash('success', "Tarif ongkir '{$nama_wilayah}' berhasil diperbarui!");
        } else {
            set_flash('danger', 'Data tarif ongkir tidak valid.');
        }
        header('Location: ' . url('admin/ongkir.php'));
        exit;
    }
    
    if ($aksi === 'hapus') {
        $id_ongkir = (int)($_POST['id_ongkir'] ?? 0);
        if ($id_ongkir > 0) {
            $db->prepare("DELETE FROM tarif_ongkir WHERE id_ongkir = ?")->execute([$id_ongkir]);
            set_flash('success', 'Tarif ongkir berhasil dihapus.');
        }
        header('Location: ' . url('admin/ongkir.php'));
        exit;
    }
}
$tarif_list = $db->query("SELECT * FROM tarif_ongkir ORDER BY jarak_min_km ASC, id_ongkir ASC")->fetchAll();
$page_title = 'Kelola Tarif Ongkir - Percetakan Melati';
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
          <h4 class="fw-bold mb-1">Pengaturan Tarif Ongkir & Zona Kota</h4>
          <p class="text-muted small mb-0">Atur biaya pengiriman dalam kota & luar kota berdasarkan jarak atau zona tujuan dari Wonosobo</p>
        </div>
        <button type="button" class="btn btn-brand btn-sm" data-bs-toggle="modal" data-bs-target="#addOngkirModal">
          <i class="bi bi-plus-circle me-1"></i> Tambah Wilayah / Tarif Ongkir
        </button>
      </div>
      <div class="alert alert-info small d-flex align-items-center gap-2 mb-4">
        <i class="bi bi-info-circle-fill fs-5"></i>
        <div>
          Pelanggan dapat memilih zona kota di bawah saat checkout, atau memasukkan jarak custom (km) yang dihitung otomatis. Anda juga tetap dapat menyesuaikan ongkir secara custom pada halaman detail pesanan.
        </div>
      </div>
      <div class="card-custom p-4">
        <div class="table-responsive">
          <table class="table-modern">
            <thead>
              <tr>
                <th>Wilayah / Kota Tujuan</th>
                <th>Rentang Jarak</th>
                <th>Tarif Zona</th>
                <th>Tarif Custom / Km</th>
                <th>Estimasi</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($tarif_list)): ?>
                <tr>
                  <td colspan="7" class="text-center py-4 text-muted">Belum ada data tarif ongkir.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($tarif_list as $t): ?>
                  <tr>
                    <td>
                        <div class="fw-bold text-dark"><?= clean($t['nama_wilayah']) ?></div>
                    </td>
                    <td>
                      <span class="badge badge-soft-secondary font-monospace"><?= (int)$t['jarak_min_km'] ?> - <?= (int)$t['jarak_max_km'] ?> km</span>
                    </td>
                    <td class="fw-bold text-brand"><?= format_rupiah($t['tarif_ongkir']) ?></td>
                    <td class="small text-muted"><?= format_rupiah($t['tarif_per_km']) ?>/km</td>
                    <td class="small"><?= clean($t['estimasi']) ?></td>
                    <td>
                      <?php if ($t['is_active']): ?>
                        <span class="badge badge-soft-success">Aktif</span>
                      <?php else: ?>
                        <span class="badge badge-soft-secondary">Nonaktif</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-end">
                      <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary"
                                onclick='openEditModal(<?= json_encode($t) ?>)' title="Edit Tarif">
                          <i class="bi bi-pencil-square"></i>
                        </button>
                        <form method="POST" action="" class="d-inline" onsubmit="return confirm('Hapus tarif wilayah ini?')">
                          <input type="hidden" name="aksi" value="hapus">
                          <input type="hidden" name="id_ongkir" value="<?= (int)$t['id_ongkir'] ?>">
                          <button type="submit" class="btn btn-outline-danger" title="Hapus">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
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

<!-- Modal Tambah -->
<div class="modal fade" id="addOngkirModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 16px;">
      <form method="POST" action="">
        <input type="hidden" name="aksi" value="tambah">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold">Tambah Tarif Ongkir Wilayah</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label small fw-bold">Nama Wilayah / Kota Tujuan <span class="text-danger">*</span></label>
            <input type="text" name="nama_wilayah" class="form-control" placeholder="Contoh: Luar Kota: Semarang / Yogyakarta" required>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-6">
              <label class="form-label small fw-bold">Jarak Min (km)</label>
              <input type="number" name="jarak_min_km" class="form-control" min="0" value="0" required>
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold">Jarak Maks (km)</label>
              <input type="number" name="jarak_max_km" class="form-control" min="1" value="50" required>
            </div>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-6">
              <label class="form-label small fw-bold">Tarif Ongkir (Rp) <span class="text-danger">*</span></label>
              <input type="number" name="tarif_ongkir" class="form-control" min="0" step="500" placeholder="25000" required>
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold">Tarif Tambahan / Km (Rp)</label>
              <input type="number" name="tarif_per_km" class="form-control" min="0" step="100" value="1500">
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-bold">Estimasi Pengiriman</label>
            <input type="text" name="estimasi" class="form-control" value="2-3 Hari" placeholder="Contoh: 1-2 Hari">
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-brand btn-sm px-4">Simpan Tarif</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="editOngkirModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 16px;">
      <form method="POST" action="">
        <input type="hidden" name="aksi" value="edit">
        <input type="hidden" name="id_ongkir" id="editIdOngkir">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold">Edit Tarif Ongkir</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label small fw-bold">Nama Wilayah / Kota Tujuan <span class="text-danger">*</span></label>
            <input type="text" name="nama_wilayah" id="editNamaWilayah" class="form-control" required>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-6">
              <label class="form-label small fw-bold">Jarak Min (km)</label>
              <input type="number" name="jarak_min_km" id="editJarakMin" class="form-control" min="0" required>
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold">Jarak Maks (km)</label>
              <input type="number" name="jarak_max_km" id="editJarakMax" class="form-control" min="1" required>
            </div>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-6">
              <label class="form-label small fw-bold">Tarif Ongkir (Rp) <span class="text-danger">*</span></label>
              <input type="number" name="tarif_ongkir" id="editTarif" class="form-control" min="0" step="500" required>
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold">Tarif Tambahan / Km (Rp)</label>
              <input type="number" name="tarif_per_km" id="editTarifPerKm" class="form-control" min="0" step="100">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Estimasi Pengiriman</label>
            <input type="text" name="estimasi" id="editEstimasi" class="form-control">
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" id="editIsActive">
            <label class="form-check-label small fw-semibold" for="editIsActive">Aktifkan wilayah ini di Checkout</label>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-brand btn-sm px-4">Simpan Perubahan</button>
        </div>
        </form>
    </div>
  </div>
</div>
<div class="toast-container-custom toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
  function openEditModal(t) {
    document.getElementById('editIdOngkir').value = t.id_ongkir;
    document.getElementById('editNamaWilayah').value = t.nama_wilayah;
    document.getElementById('editJarakMin').value = t.jarak_min_km;
    document.getElementById('editJarakMax').value = t.jarak_max_km;
    document.getElementById('editTarif').value = t.tarif_ongkir;
    document.getElementById('editTarifPerKm').value = t.tarif_per_km;
    document.getElementById('editEstimasi').value = t.estimasi || '1-2 Hari';
    document.getElementById('editIsActive').checked = parseInt(t.is_active) === 1;
    new bootstrap.Modal(document.getElementById('editOngkirModal')).show();
  }
  </script>
</body>
</html>