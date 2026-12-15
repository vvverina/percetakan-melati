<?php
// notification.php (taruh di root proyek) - Webhook Midtrans
// File ini dipanggil server Midtrans, JANGAN panggil require_customer() / require_admin() di sini.

require_once __DIR__ . '/includes/midtrans.php';
require_once __DIR__ . '/includes/auth_check.php';

$data = json_decode(file_get_contents('php://input'), true);
if (!$data || empty($data['order_id']) || !isset($data['status_code'], $data['gross_amount'], $data['signature_key'])) {
    http_response_code(400); exit;
}

// Verifikasi signature (memastikan request benar-benar dari Midtrans)
$expected = hash('sha512',
    $data['order_id'] . $data['status_code'] . $data['gross_amount'] . \Midtrans\Config::$serverKey
);
if (!hash_equals($expected, $data['signature_key'])) {
    http_response_code(403); exit;
}

$db = get_db();
$stmt = $db->prepare("SELECT id_pesanan, status_bayar FROM pembayaran WHERE midtrans_order_id = ?");
$stmt->execute([$data['order_id']]);
$row = $stmt->fetch();

// Order tidak dikenal (mis. notifikasi lama/tes): balas 200 supaya Midtrans tidak mengirim ulang terus
if (!$row) {
    http_response_code(200); exit;
}

midtrans_apply_notification(
    $db,
    (int)$row['id_pesanan'],
    (string)($row['status_bayar'] ?? 'pending'),
    (string)$data['order_id'],
    $data
);

http_response_code(200);