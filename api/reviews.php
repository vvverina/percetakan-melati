<?php
// api/reviews.php
// Endpoint pengiriman ulasan pelanggan dan balasan admin

require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$db = get_db();

if ($action === 'submit_review') {
    require_once __DIR__ . '/../includes/ulasan_helpers.php';

    $id_pelanggan = (int)($_SESSION['pelanggan_id'] ?? 0);
    if ($id_pelanggan <= 0) {
        echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
        exit;
    }

    $id_pesanan = (int)($_POST['id_pesanan'] ?? 0);
    $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $isi_ulasan = clean($_POST['isi_ulasan'] ?? '');

    if (empty($isi_ulasan)) {
        echo json_encode(['success' => false, 'message' => 'Ulasan tidak boleh kosong']);
        exit;
    }

    // Hanya pesanan selesai milik pelanggan ini yang belum diulas
    $pesanan = null;
    foreach (get_pesanan_bisa_diulas($db, $id_pelanggan) as $pb) {
        if ((int)$pb['id_pesanan'] === $id_pesanan) { $pesanan = $pb; break; }
    }
    if (!$pesanan) {
        echo json_encode(['success' => false, 'message' => 'Anda hanya bisa mengulas produk yang pernah Anda beli']);
        exit;
    }

    $gambar = upload_gambar_ulasan($_FILES['gambar_ulasan'] ?? []);
    if ($gambar === false) {
        echo json_encode(['success' => false, 'message' => 'Foto tidak valid (JPG/PNG/WEBP, maks 2 MB)']);
        exit;
    }

    $stmt = $db->prepare("INSERT INTO ulasan (id_produk, id_pesanan, id_pelanggan, id_admin, rating, isi_ulasan, gambar_ulasan, tanggal_kirim) VALUES (?, ?, ?, 1, ?, ?, ?, CURRENT_TIMESTAMP)");
    $stmt->execute([$pesanan['id_produk'], $pesanan['id_pesanan'], $id_pelanggan, $rating, $isi_ulasan, $gambar]);

    echo json_encode(['success' => true, 'message' => 'Ulasan Anda berhasil dikirim! Terima kasih']);
    exit;
}

if ($action === 'reply_review') {
    if (!is_admin_logged_in()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $id_ulasan = (int)($_POST['id_ulasan'] ?? 0);
    $balasan = clean($_POST['balasan_admin'] ?? '');

    $stmt = $db->prepare("UPDATE ulasan SET balasan_admin = ? WHERE id_ulasan = ?");
    $stmt->execute([$balasan, $id_ulasan]);

    echo json_encode(['success' => true, 'message' => 'Balasan ulasan berhasil disimpan']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
