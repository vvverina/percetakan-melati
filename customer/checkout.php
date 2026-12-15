<?php
// customer/checkout.php - Konfirmasi Pengiriman & Pembuatan Pesanan

// ---- Pengaman untuk request AJAX (POST): selalu balas JSON, tidak pernah HTML/warning ----
$__ajax_post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && (!empty($_POST['ajax']) || (($_POST['aksi'] ?? '') === 'snap'));
if ($__ajax_post) {
    ini_set('display_errors', '0');
    ob_start();
    $__json_fail = function (string $msg) {
        while (ob_get_level()) { ob_end_clean(); }
        if (!headers_sent()) {
            header('Content-Type: application/json');
            http_response_code(500);
        }
        echo json_encode(['error' => $msg]);
    };
    set_exception_handler(function ($e) use ($__json_fail) {
        error_log('checkout.php: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        $__json_fail('Server error: ' . $e->getMessage());
        exit;
    });
    register_shutdown_function(function () use ($__json_fail) {
        $err = error_get_last();
        if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            error_log('checkout.php fatal: ' . $err['message'] . ' @ ' . $err['file'] . ':' . $err['line']);
            $__json_fail('Fatal error: ' . $err['message'] . ' (' . basename($err['file']) . ':' . $err['line'] . ')');
        }
    });
}

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/cart_helpers.php';
require_once __DIR__ . '/../includes/desain_helpers.php';
require_once __DIR__ . '/../includes/midtrans.php';
require_customer();

$db = get_db();
$pelanggan_id = $_SESSION['pelanggan_id'];

// Ambil profil pelanggan
$stmt_pel = $db->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
$stmt_pel->execute([$pelanggan_id]);
$pelanggan = $stmt_pel->fetch();

// Ambil daftar tarif ongkir aktif
$tarif_ongkir_list = $db->query("SELECT * FROM tarif_ongkir WHERE is_active = 1 ORDER BY jarak_min_km ASC, id_ongkir ASC")->fetchAll();
$tarif_map = [];
foreach ($tarif_ongkir_list as $to) {
    $tarif_map[(int)$to['id_ongkir']] = $to;
}

/**
 * Hitung ongkir berdasarkan zona terpilih atau jarak custom (km).
 */
function resolve_checkout_shipping(array $post, array $tarif_ongkir_list, array $tarif_map): array
{
    $ongkir_mode = $post['ongkir_mode'] ?? 'zona';
    if ($ongkir_mode === 'custom') {
        $kota = clean($post['kota_tujuan_custom'] ?? '');
        $jarak = max(1, (float)($post['jarak_km_custom'] ?? 10));
        // Cari zona yang sesuai rentang jarak, atau hitung tarif dasar + per km
        $matched = null;
        foreach ($tarif_ongkir_list as $z) {
            if ($jarak >= (float)$z['jarak_min_km'] && $jarak <= (float)$z['jarak_max_km']) {
                $matched = $z;
                break;
            }
        }
        $per_km = $matched ? (float)$matched['tarif_per_km'] : 1500;
        if ($per_km <= 0) $per_km = 1500;
        $ongkir = $matched
            ? (float)$matched['tarif_ongkir']
            : (round((10000 + ($jarak * $per_km)) / 1000) * 1000);
        // Jika jarak custom di luar rentang zona, pastikan minimal sesuai jarak
        if (!$matched && $jarak > 0) {
            $ongkir = max(10000, round((10000 + ($jarak * $per_km)) / 1000) * 1000);
        }
        $kota_label = $kota !== '' ? $kota . ' (~' . round($jarak) . ' km)' : 'Luar Kota (~' . round($jarak) . ' km)';
        return ['ongkir' => $ongkir, 'kota' => $kota_label, 'jarak' => $jarak];
    }

    $id_ongkir = (int)($post['id_ongkir'] ?? 0);
    if (isset($tarif_map[$id_ongkir])) {
        $z = $tarif_map[$id_ongkir];
        $kota_detail = clean($post['kota_tujuan_detail'] ?? '');
        $kota_label = $kota_detail !== ''
            ? $kota_detail . ' (' . $z['nama_wilayah'] . ')'
            : $z['nama_wilayah'];
        return [
            'ongkir' => (float)$z['tarif_ongkir'],
            'kota'   => $kota_label,
            'jarak'  => (float)$z['jarak_max_km'],
        ];
    }

    $fallback = $tarif_ongkir_list[0] ?? ['tarif_ongkir' => 15000, 'nama_wilayah' => 'Dalam Kota', 'jarak_max_km' => 10];
    return [
        'ongkir' => (float)$fallback['tarif_ongkir'],
        'kota'   => $fallback['nama_wilayah'],
        'jarak'  => (float)$fallback['jarak_max_km'],
    ];
}

// Endpoint JSON: ambil Snap token Midtrans untuk satu pesanan (dipanggil dari tombol Bayar Sekarang)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'snap') {
    while (ob_get_level()) { ob_end_clean(); } header('Content-Type: application/json');
    $id_snap = (int)($_POST['id'] ?? 0);
    if ($id_snap <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Permintaan tidak valid.']);
        exit;
    }
    echo json_encode(midtrans_snap_token_for_order($db, $id_snap, (int)$pelanggan_id, isset($_POST['regen'])));
    exit;
}

// Proses Submit Pesanan
// Keranjang TIDAK dikosongkan di sini. Item tetap di keranjang sampai pesanannya lunas.
// Jika isi keranjang sama dengan checkout sebelumnya, pesanan lama yang belum dibayar dipakai ulang
// (tidak dibuat ganda).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_data'])) {
    $cart_raw = $_POST['cart_data'];
    $cart_items = json_decode($cart_raw, true);
    $metode_pengiriman = ($_POST['metode_pengiriman'] ?? 'ambil_sendiri') === 'diantar' ? 'diantar' : 'ambil_sendiri';
    // 'lunas' = bayar penuh via Midtrans | 'dp' = bayar DP via Midtrans, sisanya tunai di toko
    $jenis_bayar = (($_POST['jenis'] ?? 'lunas') === 'dp') ? 'dp' : 'lunas';
    $alamat_kirim = clean($_POST['alamat_kirim'] ?? $pelanggan['alamat']);

    $ongkir = 0;
    $kota_tujuan = null;
    $jarak_km = 0;
    if ($metode_pengiriman === 'diantar') {
        $ship = resolve_checkout_shipping($_POST, $tarif_ongkir_list, $tarif_map);
        $ongkir = $ship['ongkir'];
        $kota_tujuan = $ship['kota'];
        $jarak_km = $ship['jarak'];
    }

    if (!empty($cart_items) && is_array($cart_items)) {
        // Item By Request wajib punya file desain yang benar-benar sudah ada di server
        foreach ($cart_items as $cek) {
            if (($cek['tipe'] ?? '') === 'by_request' && !desain_path($cek['file_desain'] ?? null)) {
                set_flash('danger', 'File desain untuk "' . clean($cek['nama'] ?? 'produk') . '" belum terunggah ke server. Hapus item itu dari keranjang, lalu pesan ulang dan unggah file desainnya.');
                if (!empty($_POST['ajax'])) {
                    while (ob_get_level()) { ob_end_clean(); } header('Content-Type: application/json');
                    echo json_encode(['redirect' => url('customer/keranjang.php')]);
                    exit;
                }
                header('Location: ' . url('customer/keranjang.php'));
                exit;
            }
        }

        // Pastikan semua produk di keranjang masih ada & aktif (keranjang di browser bisa berisi ID produk usang)
        $ids_produk = array_values(array_unique(array_map(fn($c) => (int)($c['id'] ?? 0), $cart_items)));
        $ph = implode(',', array_fill(0, count($ids_produk), '?'));
        $stmt_cek_prod = $db->prepare("SELECT id_produk FROM produk WHERE id_produk IN ($ph)");
        $stmt_cek_prod->execute($ids_produk);
        $ada = array_map('intval', $stmt_cek_prod->fetchAll(PDO::FETCH_COLUMN));
        foreach ($cart_items as $cek) {
            if (!in_array((int)($cek['id'] ?? 0), $ada, true)) {
                set_flash('danger', 'Produk "' . clean($cek['nama'] ?? 'produk') . '" sudah tidak tersedia atau berubah. Hapus item itu dari keranjang, lalu pesan ulang dari halaman Produk.');
                if (!empty($_POST['ajax'])) {
                    while (ob_get_level()) { ob_end_clean(); } header('Content-Type: application/json');
                    echo json_encode(['redirect' => url('customer/keranjang.php')]);
                    exit;
                }
                header('Location: ' . url('customer/keranjang.php'));
                exit;
            }
        }

        $batch    = $_SESSION['checkout_batch'] ?? [];
        $old_ids  = $batch['ids'] ?? [];
        $same_cart = !empty($batch['cart']) && $batch['cart'] === $cart_raw;

        // Pesanan lama dari isi keranjang yang sama: cek statusnya
        $status_lama = $same_cart ? cart_pesanan_status($db, (int)$pelanggan_id, $old_ids) : [];

        // Ada yang sudah lunas: keranjang perlu disinkronkan dulu, jangan buat pesanan baru
        if (in_array('lunas', $status_lama, true) || in_array('dp', $status_lama, true)) {
            set_flash('info', 'Sebagian pesanan di keranjang sudah dibayar. Keranjang diperbarui.');
            if (!empty($_POST['ajax'])) {
                while (ob_get_level()) { ob_end_clean(); } header('Content-Type: application/json');
                echo json_encode(['redirect' => url('customer/keranjang.php')]);
                exit;
            }
            header('Location: ' . url('customer/keranjang.php'));
            exit;
        }

        $tgl_ambil = (DB_DRIVER === 'mysql')
            ? "DATE_ADD(CURDATE(), INTERVAL 2 DAY)"
            : "date('now', '+2 day')";

        $new_ids = [];
        $first = true; // ongkir hanya dibebankan sekali (ke item pertama)

        foreach ($cart_items as $i => $item) {
            $id_produk     = (int)($item['id'] ?? 1);
            $jenis_pesanan = clean($item['tipe'] ?? 'by_request');
            $jumlah        = (int)($item['jumlah'] ?? 1);
            $ukuran        = clean($item['ukuran'] ?? 'Standar');
            $bahan         = clean($item['bahan'] ?? 'Standar');
            $catatan       = clean($item['catatan'] ?? '');
            $file_desain   = ($jenis_pesanan === 'by_request' && desain_path($item['file_desain'] ?? null)) ? $item['file_desain'] : null;
            $tpl_nama      = clean($item['template_nama'] ?? null);
            $data_teks     = clean($item['data_teks'] ?? null);
            $subtotal      = (float)($item['subtotal'] ?? 0);

            $ongkir_item = $first ? $ongkir : 0;
            $kota_item   = $first ? $kota_tujuan : null;
            $jarak_item  = $first ? $jarak_km : 0;
            $first = false;
            $total_bayar = $subtotal + $ongkir_item;
            $jumlah_dp   = ($jenis_bayar === 'dp') ? (float)ceil($total_bayar * DP_PERSEN / 100) : 0;

            // Pesanan lama untuk item ini (urutan item sama dengan urutan pesanan)
            $id_lama = ($same_cart && isset($old_ids[$i])) ? (int)$old_ids[$i] : 0;

            if ($id_lama > 0 && isset($status_lama[$id_lama]) && !in_array($status_lama[$id_lama], ['lunas', 'dp'], true)) {
                // Pakai ulang pesanan yang belum dibayar, perbarui data & reset token pembayaran
                $db->prepare("
                    UPDATE pesanan SET
                        jumlah_pesanan = ?, ukuran = ?, bahan = ?, catatan_khusus = ?,
                        file_desain = ?, template_terpilih = ?, data_kustom_teks = ?,
                        metode_pengiriman = ?, alamat_kirim = ?, kota_tujuan = ?, jarak_km = ?,
                        subtotal = ?, ongkir = ?, total_bayar = ?
                    WHERE id_pesanan = ? AND id_pelanggan = ?
                ")->execute([
                    $jumlah, $ukuran, $bahan, $catatan,
                    $file_desain, $tpl_nama, $data_teks,
                    $metode_pengiriman, $alamat_kirim, $kota_item, $jarak_item,
                    $subtotal, $ongkir_item, $total_bayar,
                    $id_lama, $pelanggan_id
                ]);

                $db->prepare("
                    UPDATE pembayaran SET
                        metode_pembayaran = 'qris', bank_tujuan = NULL, total_harga = ?, total_bayar = 0,
                        kembalian = 0, status_bayar = 'pending', sisa_bayar = ?,
                        jenis_pembayaran = ?, jumlah_dp = ?,
                        snap_token = NULL, midtrans_order_id = NULL
                    WHERE id_pesanan = ?
                ")->execute([$total_bayar, $total_bayar, $jenis_bayar, $jumlah_dp, $id_lama]);

                $new_ids[$i] = $id_lama;
                continue;
            }

            // Generate Kode Pesanan Unik: PM-YYYYMM-XXX (dicek agar tidak kembar)
            do {
                $kode_pesanan = 'PM-' . date('Ym') . '-' . str_pad(rand(10, 999), 3, '0', STR_PAD_LEFT);
                $cek = $db->prepare("SELECT 1 FROM pesanan WHERE kode_pesanan = ?");
                $cek->execute([$kode_pesanan]);
            } while ($cek->fetchColumn());

            $stmt_ins = $db->prepare("
                INSERT INTO pesanan (
                    kode_pesanan, id_pelanggan, id_produk, id_admin, jenis_pesanan,
                    jumlah_pesanan, ukuran, bahan, finishing, catatan_khusus,
                    file_desain, template_terpilih, data_kustom_teks, metode_pengiriman,
                    alamat_kirim, kota_tujuan, jarak_km, tanggal_pengambilan, subtotal, ongkir, total_bayar, status_pesanan
                ) VALUES (
                    ?, ?, ?, 1, ?,
                    ?, ?, ?, 'Finishing Standar', ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, $tgl_ambil, ?, ?, ?, 'diterima'
                )
            ");
            $stmt_ins->execute([
                $kode_pesanan, $pelanggan_id, $id_produk, $jenis_pesanan,
                $jumlah, $ukuran, $bahan, $catatan,
                $file_desain, $tpl_nama, $data_teks, $metode_pengiriman,
                $alamat_kirim, $kota_item, $jarak_item, $subtotal, $ongkir_item, $total_bayar
            ]);
            $id_baru = (int)$db->lastInsertId();
            $new_ids[$i] = $id_baru;

            $stmt_pay = $db->prepare("
                INSERT INTO pembayaran (id_pesanan, metode_pembayaran, total_harga, total_bayar, kembalian, status_bayar, jenis_pembayaran, jumlah_dp, sisa_bayar)
                VALUES (?, 'qris', ?, 0, 0, 'pending', ?, ?, ?)
            ");
            $stmt_pay->execute([$id_baru, $total_bayar, $jenis_bayar, $jumlah_dp, $total_bayar]);
        }

        ksort($new_ids);
        $new_ids = array_values($new_ids);

        // Pesanan lama yang belum dibayar dan tidak dipakai lagi (isi keranjang berubah) dihapus
        $status_semua_lama = cart_pesanan_status($db, (int)$pelanggan_id, $old_ids);
        foreach ($status_semua_lama as $old => $st) {
            if (in_array($old, $new_ids, true) || in_array($st, ['lunas', 'dp'], true)) continue;
            try {
                $db->prepare("DELETE FROM pembayaran WHERE id_pesanan = ?")->execute([$old]);
                $db->prepare("DELETE FROM pesanan WHERE id_pesanan = ? AND id_pelanggan = ?")->execute([$old, $pelanggan_id]);
            } catch (PDOException $e) {
                error_log('Hapus pesanan lama gagal: ' . $e->getMessage());
            }
        }

        // Simpan pemetaan item keranjang -> pesanan (dipakai keranjang untuk sinkronisasi)
        $_SESSION['checkout_batch'] = ['cart' => $cart_raw, 'ids' => $new_ids];

        if (!empty($_POST['ajax'])) {
            while (ob_get_level()) { ob_end_clean(); } header('Content-Type: application/json');
            echo json_encode(['ids' => $new_ids]);
            exit;
        }
        header('Location: ' . url('customer/pesanan_detail.php?id=' . end($new_ids)));
        exit;
    }
}

$page_title = 'Pengiriman & Checkout - Percetakan Melati';
// include __DIR__ . '/../includes/header.php';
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
  <div class="mx-auto" style="max-width: 860px;">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= url() ?>">Beranda</a></li>
        <li class="breadcrumb-item"><a href="<?= url('customer/keranjang.php') ?>">Keranjang</a></li>
        <li class="breadcrumb-item active">Checkout & Pengiriman</li>
      </ol>
    </nav>

    <div class="mb-4">
      <h3 class="fw-bold mb-1">Pengiriman & Konfirmasi Pesanan</h3>
      <p class="text-muted small">Pilih opsi pengambilan pesanan dan pastikan alamat pengiriman sudah benar</p>
    </div>

    <form method="POST" action="" id="checkoutForm">
      <input type="hidden" name="cart_data" id="cartDataInput">

      <div class="row g-4">
        <!-- Opsi Pengiriman -->
        <div class="col-lg-7">
          <div class="card-custom p-4 mb-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">1. Pilihan Metode Pengiriman</h5>

            <div class="d-flex flex-column gap-3 mb-3">
              <!-- Opsi 1: Ambil di Toko -->
              <label class="p-3 rounded border d-flex align-items-center gap-3 cursor-pointer" style="background: var(--bg-surface); border-color: var(--border-color) !important; cursor: pointer;">
                <input type="radio" name="metode_pengiriman" value="ambil_sendiri" class="form-check-input mt-0" checked onchange="onShippingMethodChange()">
                <div class="flex-grow-1">
                  <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark"><i class="bi bi-shop me-1 text-success"></i> Ambil Sendiri di Toko Percetakan</span>
                    <span class="badge bg-success">Gratis (Rp 0)</span>
                  </div>
                  <div class="small text-muted mt-1">Gerai Percetakan Melati: <?= APP_ADDRESS ?></div>
                </div>
              </label>

              <!-- Opsi 2: Antar Kurir / Luar Kota -->
              <label class="p-3 rounded border d-flex align-items-center gap-3 cursor-pointer" style="background: var(--bg-surface); border-color: var(--border-color) !important; cursor: pointer;">
                <input type="radio" name="metode_pengiriman" value="diantar" class="form-check-input mt-0" onchange="onShippingMethodChange()">
                <div class="flex-grow-1">
                  <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark"><i class="bi bi-truck me-1 text-primary"></i> Diantar Kurir / Kirim Luar Kota</span>
                    <span class="fw-bold text-brand" id="diantarBadgePrice">Sesuai Jarak / Kota</span>
                  </div>
                  <div class="small text-muted mt-1">Tarif menyesuaikan jarak kota tujuan (dalam kota maupun luar kota)</div>
                </div>
              </label>
            </div>

            <!-- Panel Pemilihan Kota & Jarak Ongkir (muncul saat Diantar dipilih) -->
            <div id="shippingZoneSection" class="p-3 rounded border bg-light mb-3 d-none">
              <div class="fw-bold small mb-2 text-dark"><i class="bi bi-geo-alt-fill text-brand me-1"></i> Tentukan Kota Tujuan & Jarak Pengiriman</div>

              <div class="btn-group btn-group-sm w-100 mb-3" role="group">
                <input type="radio" class="btn-check" name="ongkir_mode" id="modeZona" value="zona" checked onchange="toggleOngkirMode()">
                <label class="btn btn-outline-secondary" for="modeZona">Pilih Zona / Kota Tersedia</label>
                <input type="radio" class="btn-check" name="ongkir_mode" id="modeCustom" value="custom" onchange="toggleOngkirMode()">
                <label class="btn btn-outline-secondary" for="modeCustom">Input Kota & Jarak Custom (km)</label>
              </div>

              <!-- Mode A: Pilih Zona Kota -->
              <div id="wrapModeZona">
                <label class="form-label small fw-semibold">Zona Kota Tujuan</label>
                <select name="id_ongkir" id="selectZonaOngkir" class="form-select form-select-sm mb-2" onchange="recalcCheckoutShipping()">
                  <?php foreach ($tarif_ongkir_list as $tz): ?>
                    <option value="<?= (int)$tz['id_ongkir'] ?>"
                            data-tarif="<?= (float)$tz['tarif_ongkir'] ?>"
                            data-estimasi="<?= clean($tz['estimasi']) ?>">
                      <?= clean($tz['nama_wilayah']) ?> (<?= (int)$tz['jarak_min_km'] ?>-<?= (int)$tz['jarak_max_km'] ?> km) — <?= format_rupiah($tz['tarif_ongkir']) ?> [Est. <?= clean($tz['estimasi']) ?>]
                    </option>
                  <?php endforeach; ?>
                </select>
                <input type="text" name="kota_tujuan_detail" class="form-control form-control-sm" placeholder="Tuliskan nama kota/kecamatan tujuan (opsional, misal: Banjarnegara)">
              </div>

              <!-- Mode B: Custom Kota & Jarak -->
              <div id="wrapModeCustom" class="d-none">
                <div class="row g-2">
                  <div class="col-md-7">
                    <label class="form-label small fw-semibold">Nama Kota / Kabupaten Tujuan</label>
                    <input type="text" name="kota_tujuan_custom" id="kotaCustomInput" class="form-control form-control-sm" placeholder="Contoh: Yogyakarta / Semarang / Jakarta">
                  </div>
                  <div class="col-md-5">
                    <label class="form-label small fw-semibold">Perkiraan Jarak (km)</label>
                    <div class="input-group input-group-sm">
                      <input type="number" name="jarak_km_custom" id="jarakCustomInput" class="form-control" min="1" max="2000" value="30" oninput="recalcCheckoutShipping()">
                      <span class="input-group-text">km</span>
                    </div>
                  </div>
                </div>
                <div class="form-text small mt-1" id="customOngkirHint">Tarif otomatis dihitung berdasarkan jauh-dekatnya jarak kota tujuan dari Wonosobo.</div>
              </div>
            </div>

            <div id="addressSection" class="mt-3">
              <label class="form-label small fw-bold">Alamat Pengiriman Lengkap</label>
              <textarea name="alamat_kirim" class="form-control" rows="3" placeholder="Nama Jalan, No. Rumah, Kelurahan, Kecamatan, Kota"><?= htmlspecialchars($pelanggan['alamat'] ?? '') ?></textarea>
              <span class="form-text small">Nomor WhatsApp penerima: <strong><?= clean($pelanggan['telp_pelanggan']) ?></strong></span>
            </div>
          </div>
        </div>

        <!-- Ringkasan Checkout Box -->
        <div class="col-lg-5">
          <div class="card-custom p-4 sticky-top" style="top: 90px;">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">2. Ringkasan Tagihan</h5>

            <div id="checkoutSummaryItems" class="mb-3">
              <!-- Rendered via JS -->
            </div>

            <hr>

            <div class="d-flex justify-content-between small text-muted mb-2">
              <span>Subtotal Cetak:</span>
              <span class="fw-semibold text-dark" id="coSubtotal">Rp 0</span>
            </div>
            <div class="d-flex justify-content-between small text-muted mb-2">
              <span>Biaya Pengiriman:</span>
              <span class="fw-semibold text-dark" id="coOngkir">Rp 0 (Ambil di Toko)</span>
            </div>

            <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-4">
              <span class="fw-bold fs-6">Total Pembayaran:</span>
              <span class="fw-bold fs-4 text-brand" id="coTotal">Rp 0</span>
            </div>

            <button type="submit" name="jenis" value="lunas" class="btn btn-brand w-100 py-3 fw-bold fs-6 mb-2">
              Bayar Lunas (QRIS / VA) <i class="bi bi-credit-card ms-1"></i>
            </button>
            <button type="submit" name="jenis" value="dp" class="btn btn-outline-dark w-100 py-3 fw-bold fs-6">
              Bayar DP <?= (int)DP_PERSEN ?>% Online, Sisanya Tunai di Toko <i class="bi bi-cash-coin ms-1"></i>
            </button>
            <div class="form-text text-center mt-2">Pilih "Bayar DP" jika ingin melunasi sisanya secara tunai saat ambil pesanan.</div>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>

<script src="<?= MIDTRANS_SNAP_URL ?>" data-client-key="<?= MIDTRANS_CLIENT_KEY ?>"></script>
<script>
  let baseSubtotal = 0;
  let currentOngkir = 0;
  const tarifZonas = <?= json_encode(array_map(function($z) {
      return [
          'id' => (int)$z['id_ongkir'],
          'min' => (float)$z['jarak_min_km'],
          'max' => (float)$z['jarak_max_km'],
          'tarif' => (float)$z['tarif_ongkir'],
          'per_km' => (float)$z['tarif_per_km'],
      ];
  }, $tarif_ongkir_list)) ?>;

  function loadCheckoutData() {
    const items = JSON.parse(localStorage.getItem('melati_cart') || '[]');
    if (items.length === 0) {
      window.location.href = '<?= url('customer/keranjang.php') ?>';
      return;
    }

    document.getElementById('cartDataInput').value = JSON.stringify(items);
    
    let html = '';
    baseSubtotal = 0;
    items.forEach(it => {
      baseSubtotal += it.subtotal;
      html += `
        <div class="d-flex justify-content-between align-items-center mb-2 small">
          <div class="text-truncate pe-2">
            <strong>${it.nama}</strong> (${it.jumlah}x)
          </div>
          <div class="fw-semibold text-nowrap">Rp ${Math.round(it.subtotal).toLocaleString('id-ID')}</div>
        </div>
      `;
    });

    document.getElementById('checkoutSummaryItems').innerHTML = html;
    onShippingMethodChange();
  }

  function onShippingMethodChange() {
    const methodEl = document.querySelector('input[name="metode_pengiriman"]:checked');
    const isDiantar = methodEl && methodEl.value === 'diantar';
    const zoneSection = document.getElementById('shippingZoneSection');
    if (zoneSection) {
      zoneSection.classList.toggle('d-none', !isDiantar);
    }
    if (!isDiantar) {
      updateShipping(0);
    } else {
      recalcCheckoutShipping();
    }
  }

  function toggleOngkirMode() {
    const isCustom = document.getElementById('modeCustom').checked;
    document.getElementById('wrapModeZona').classList.toggle('d-none', isCustom);
    document.getElementById('wrapModeCustom').classList.toggle('d-none', !isCustom);
    recalcCheckoutShipping();
  }

  function recalcCheckoutShipping() {
    const methodEl = document.querySelector('input[name="metode_pengiriman"]:checked');
    if (!methodEl || methodEl.value !== 'diantar') {
      updateShipping(0);
      return;
    }

    const isCustom = document.getElementById('modeCustom').checked;
    let ongkir = 15000;

    if (!isCustom) {
      const sel = document.getElementById('selectZonaOngkir');
      if (sel && sel.selectedOptions[0]) {
        ongkir = parseFloat(sel.selectedOptions[0].dataset.tarif) || 0;
      }
    } else {
      const jarak = Math.max(1, parseFloat(document.getElementById('jarakCustomInput').value) || 1);
      const matched = tarifZonas.find(z => jarak >= z.min && jarak <= z.max);
      if (matched) {
        ongkir = matched.tarif;
      } else {
        const perKm = 1500;
        ongkir = Math.max(10000, Math.round((10000 + jarak * perKm) / 1000) * 1000);
      }
      const hint = document.getElementById('customOngkirHint');
      if (hint) {
        hint.textContent = `Estimasi ongkir untuk jarak ~${Math.round(jarak)} km: Rp ${Math.round(ongkir).toLocaleString('id-ID')}`;
      }
    }

    const badge = document.getElementById('diantarBadgePrice');
    if (badge) badge.textContent = '+ Rp ' + Math.round(ongkir).toLocaleString('id-ID');
    updateShipping(ongkir);
  }

  function updateShipping(ongkir) {
    currentOngkir = ongkir;
    document.getElementById('coSubtotal').textContent = 'Rp ' + Math.round(baseSubtotal).toLocaleString('id-ID');
    document.getElementById('coOngkir').textContent = ongkir === 0 ? 'Rp 0 (Ambil di Toko)' : 'Rp ' + Math.round(ongkir).toLocaleString('id-ID');
    const grandTotal = baseSubtotal + currentOngkir;
    document.getElementById('coTotal').textContent = 'Rp ' + Math.round(grandTotal).toLocaleString('id-ID');
  }

  // ---------- Bayar Sekarang: langsung ke Midtrans Snap (tanpa halaman pembayaran) ----------
  const detailBase = '<?= url('customer/pesanan_detail.php?id=') ?>';
  const checkoutForm = document.getElementById('checkoutForm');
  const submitBtns = checkoutForm.querySelectorAll('button[type="submit"]');
  const setBtnsDisabled = (v) => submitBtns.forEach(b => b.disabled = v);

  async function postForm(body) {
    const res = await fetch(window.location.href, {
      method: 'POST',
      body,
      headers: { 'ngrok-skip-browser-warning': '1' }
    });
    const text = await res.text();
    try {
      return JSON.parse(text);
    } catch (_) {
      console.error('Respons mentah dari server:', text);
      const snippet = text.replace(/<style[\s\S]*?<\/style>|<script[\s\S]*?<\/script>/gi, '')
                          .replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 300);
      throw new Error('Respons server tidak valid (HTTP ' + res.status + '). Isi: ' + snippet);
    }
  }

  function snapPay(token) {
    return new Promise((resolve) => {
      window.snap.pay(token, {
        onSuccess: () => resolve('paid'),
        onPending: () => resolve('paid'),
        onError:   () => resolve('error'),
        onClose:   () => resolve('closed'),
      });
    });
  }

  async function bayarSemua(ids) {
    for (const id of ids) {
      const body = new URLSearchParams({ aksi: 'snap', id: String(id) });
      const data = await postForm(body);
      if (data.already_paid) continue;
      if (data.error || !data.token) throw new Error(data.error || 'Gagal memulai pembayaran.');
      if (typeof window.snap === 'undefined') throw new Error('Skrip pembayaran Midtrans gagal dimuat. Periksa koneksi internet.');

      const hasil = await snapPay(data.token);
      if (hasil !== 'paid') {
        throw new Error(hasil === 'error' ? 'Pembayaran gagal. Silakan coba lagi.' : 'Pembayaran dibatalkan.');
      }
    }
    window.location.href = detailBase + ids[ids.length - 1];
  }

  checkoutForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const jenis = (e.submitter && e.submitter.value === 'dp') ? 'dp' : 'lunas';
    setBtnsDisabled(true);
    try {
      const body = new FormData(checkoutForm);
      body.set('jenis', jenis);
      body.append('ajax', '1');
      const data = await postForm(body);

      if (data.redirect) {
        window.location.href = data.redirect;
        return;
      }
      if (!data.ids || data.ids.length === 0) {
        throw new Error(data.error || 'Gagal membuat pesanan.');
      }
      await bayarSemua(data.ids);
    } catch (err) {
      alert(err.message || 'Terjadi kesalahan. Silakan coba lagi.');
      setBtnsDisabled(false);
    }
  });

  document.addEventListener('DOMContentLoaded', loadCheckoutData);
</script>

</body>
</html>