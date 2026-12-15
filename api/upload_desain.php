<?php
// api/upload_desain.php - Upload file desain pelanggan (layanan By Request) saat "Simpan ke Keranjang".
// Mengembalikan nama file tersimpan, yang kemudian dibawa di keranjang -> checkout -> pesanan.file_desain.

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/desain_helpers.php';

header('Content-Type: application/json');

if (!is_customer_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi login berakhir. Silakan login ulang sebagai pelanggan.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}

$hasil = simpan_file_desain($_FILES['file'] ?? []);
if (!$hasil['success']) {
    http_response_code(422);
}
echo json_encode($hasil);
