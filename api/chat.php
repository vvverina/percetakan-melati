<?php
// api/chat.php
// Endpoint pengiriman dan penerimaan pesan percakapan (Chat)

require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db = get_db();

if ($action === 'send') {
    $isi_chat = clean($_POST['isi_chat'] ?? '');
    if (empty($isi_chat)) {
        echo json_encode(['success' => false, 'message' => 'Pesan tidak boleh kosong']);
        exit;
    }

    $role = $_POST['role'] ?? (is_admin_logged_in() ? 'admin' : 'pelanggan');

    if ($role === 'admin') {
        $id_admin = $_SESSION['admin_id'] ?? 1;
        $id_pelanggan = (int)($_POST['recipient_id'] ?? 1);
        $pengirim = 'admin';
    } else {
        $id_pelanggan = $_SESSION['pelanggan_id'] ?? (int)($_POST['recipient_id'] ?? 1);
        $id_admin = 1;
        $pengirim = 'pelanggan';
    }

    $stmt = $db->prepare("INSERT INTO chat (id_pelanggan, id_admin, pengirim, isi_chat, tanggal_chat, is_read) VALUES (?, ?, ?, ?, datetime('now'), 0)");
    if (DB_DRIVER === 'mysql') {
        $stmt = $db->prepare("INSERT INTO chat (id_pelanggan, id_admin, pengirim, isi_chat, tanggal_chat, is_read) VALUES (?, ?, ?, ?, NOW(), 0)");
    }
    $stmt->execute([$id_pelanggan, $id_admin, $pengirim, $isi_chat]);

    echo json_encode(['success' => true, 'message' => 'Pesan terkirim']);
    exit;
}

if ($action === 'get') {
    $id_pelanggan = (int)($_GET['id_pelanggan'] ?? 1);
    $stmt = $db->prepare("SELECT * FROM chat WHERE id_pelanggan = ? ORDER BY id_chat ASC");
    $stmt->execute([$id_pelanggan]);
    $messages = $stmt->fetchAll();

    echo json_encode(['success' => true, 'messages' => $messages]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
