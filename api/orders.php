<?php
// api/orders.php
// Endpoint pengolahan pesanan: checkout, update status pesanan, dan verifikasi pembayaran

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/whatsapp.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db = get_db();

if ($action === 'update_status') {
    // Khusus Admin
    if (!is_admin_logged_in()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $id_pesanan = (int)($_POST['id_pesanan'] ?? 0);
    $status_baru = clean($_POST['status_pesanan'] ?? '');

    $allowed = ['diterima', 'diproses', 'dicetak', 'selesai', 'ditolak'];
    if (!in_array($status_baru, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Status tidak valid']);
        exit;
    }

    $stmt_old = $db->prepare("SELECT status_pesanan FROM pesanan WHERE id_pesanan = ?");
    $stmt_old->execute([$id_pesanan]);
    $status_lama = $stmt_old->fetchColumn();

    $stmt = $db->prepare("UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?");
    $stmt->execute([$status_baru, $id_pesanan]);

    $wa = null;
    if ($status_lama !== false && $status_lama !== $status_baru) {
        $wa = notify_order_status_wa($db, $id_pesanan, $status_baru);
    }

    echo json_encode(['success' => true, 'message' => 'Status pesanan berhasil diperbarui', 'wa' => $wa]);
    exit;
}

if ($action === 'confirm_payment') {
    // Admin verifikasi pembayaran
    if (!is_admin_logged_in()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $id_pesanan = (int)($_POST['id_pesanan'] ?? 0);
    $stmt = $db->prepare("UPDATE pembayaran SET status_bayar = 'lunas' WHERE id_pesanan = ?");
    $stmt->execute([$id_pesanan]);

    // Update pesanan ke 'diproses' jika masih 'diterima'
    $stmt2 = $db->prepare("UPDATE pesanan SET status_pesanan = 'diproses' WHERE id_pesanan = ? AND status_pesanan = 'diterima'");
    $stmt2->execute([$id_pesanan]);

    echo json_encode(['success' => true, 'message' => 'Pembayaran berhasil dikonfirmasi lunas']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal']);
