<?php
// admin/unduh_desain.php?id=<id_pesanan> - Unduh file desain pelanggan (khusus admin).

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/desain_helpers.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$stmt = get_db()->prepare("SELECT file_desain FROM pesanan WHERE id_pesanan = ?");
$stmt->execute([$id]);
$nama = $stmt->fetchColumn();

$path = $nama ? desain_path($nama) : null;
if (!$path) {
    set_flash('danger', 'File desain tidak ditemukan di server. Kemungkinan pesanan dibuat sebelum fitur upload aktif, atau file sudah terhapus. Minta pelanggan mengirim ulang file desainnya.');
    header('Location: ' . url('admin/pesanan_detail.php?id=' . $id));
    exit;
}

$mime_map = [
    'pdf'  => 'application/pdf',
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'zip'  => 'application/zip',
];
$ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mime = $mime_map[$ext] ?? 'application/octet-stream';

while (ob_get_level()) {
    ob_end_clean();
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . desain_nama_tampil($nama) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
