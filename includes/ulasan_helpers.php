<?php
// includes/ulasan_helpers.php - Aturan ulasan: hanya pesanan yang sudah selesai & belum diulas

/**
 * Pesanan milik pelanggan yang boleh diulas:
 * status pesanan 'selesai' dan belum pernah diulas.
 */
function get_pesanan_bisa_diulas(PDO $db, int $id_pelanggan): array
{
    $stmt = $db->prepare("
        SELECT p.id_pesanan, p.kode_pesanan, p.id_produk, p.tanggal_pesan, pr.nama_produk
        FROM pesanan p
        JOIN produk pr ON p.id_produk = pr.id_produk
        WHERE p.id_pelanggan = ?
          AND p.status_pesanan = 'selesai'
          AND NOT EXISTS (
              SELECT 1 FROM ulasan u
              WHERE u.id_pesanan = p.id_pesanan AND u.id_pelanggan = p.id_pelanggan
          )
        ORDER BY p.id_pesanan DESC
    ");
    $stmt->execute([$id_pelanggan]);
    return $stmt->fetchAll();
}

/**
 * Upload foto ulasan (jpg/png/webp, maks 2 MB).
 * Return nama file jika berhasil, null jika tidak ada file, false jika file tidak valid.
 */
function upload_gambar_ulasan(array $file, int $maxBytes = 2097152)
{
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? 0) !== UPLOAD_ERR_OK || $file['size'] > $maxBytes) {
        return false;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return false;
    }
    // Pastikan isinya benar-benar gambar
    if (@getimagesize($file['tmp_name']) === false) {
        return false;
    }

    $dir = __DIR__ . '/../assets/img/ulasan/';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $nama = 'ulasan_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    return move_uploaded_file($file['tmp_name'], $dir . $nama) ? $nama : false;
}
