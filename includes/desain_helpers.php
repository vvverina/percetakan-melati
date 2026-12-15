<?php
// includes/desain_helpers.php - Penyimpanan & pengambilan file desain pelanggan (layanan By Request).
//
// File disimpan di uploads/desain/ dengan nama acak: d<16 hex>__<nama-asli-aman>.<ext>
// Nama itulah yang disimpan di kolom pesanan.file_desain. Bagian setelah "__" dipakai sebagai nama tampil.

const DESAIN_EXT       = ['pdf', 'png', 'jpg', 'jpeg', 'zip', 'cdr', 'psd', 'ai'];
const DESAIN_MAX_BYTES = 25 * 1024 * 1024; // 25 MB

function desain_dir(): string
{
    return dirname(__DIR__) . '/uploads/desain';
}

/** Nama file hasil upload resmi? (mencegah path palsu seperti ../config/app.php dari data keranjang) */
function desain_nama_valid($nama): bool
{
    return is_string($nama) && preg_match('/^d[a-f0-9]{16}__[A-Za-z0-9._-]{1,100}$/', $nama) === 1;
}

/** Path file di server, atau null jika nama tidak valid / file tidak ada. */
function desain_path($nama): ?string
{
    if (!desain_nama_valid($nama)) {
        return null;
    }
    $path = desain_dir() . '/' . $nama;
    return is_file($path) ? $path : null;
}

/** Nama yang enak dibaca (tanpa awalan acak). */
function desain_nama_tampil($nama): string
{
    if (!is_string($nama) || $nama === '') {
        return '';
    }
    $pos = strpos($nama, '__');
    return ($pos !== false && desain_nama_valid($nama)) ? substr($nama, $pos + 2) : $nama;
}

/**
 * Validasi + simpan satu file desain dari $_FILES['...'].
 * @return array{success:bool, message?:string, nama_file?:string, nama_tampil?:string}
 */
function simpan_file_desain(array $file): array
{
    if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        // Biasanya karena ukuran POST melebihi post_max_size di php.ini
        $kosong_karena_ukuran = (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
        return ['success' => false, 'message' => $kosong_karena_ukuran
            ? 'Ukuran file melebihi batas server. Perbesar upload_max_filesize dan post_max_size di php.ini, atau kecilkan file.'
            : 'Tidak ada file yang dikirim.'];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['success' => false, 'message' => 'Ukuran file melebihi batas server (upload_max_filesize di php.ini).'];
        default:
            return ['success' => false, 'message' => 'Upload gagal (kode error ' . (int)$file['error'] . '). Coba lagi.'];
    }

    if ($file['size'] > DESAIN_MAX_BYTES) {
        return ['success' => false, 'message' => 'Ukuran file desain maksimal 25MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, DESAIN_EXT, true)) {
        return ['success' => false, 'message' => 'Format file tidak didukung. Gunakan: ' . implode(', ', DESAIN_EXT) . '.'];
    }

    // Cek isi file untuk format umum, supaya ekstensi tidak sekadar dipalsukan
    if (function_exists('finfo_open') && in_array($ext, ['pdf', 'png', 'jpg', 'jpeg'], true)) {
        $fi   = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $fi ? finfo_file($fi, $file['tmp_name']) : '';
        $ok   = [
            'pdf'  => ['application/pdf'],
            'png'  => ['image/png'],
            'jpg'  => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
        ][$ext];
        if ($mime && !in_array($mime, $ok, true)) {
            return ['success' => false, 'message' => 'Isi file tidak sesuai dengan ekstensinya (.' . $ext . ').'];
        }
    }

    $dir = desain_dir();
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        return ['success' => false, 'message' => 'Folder penyimpanan tidak bisa dibuat di server.'];
    }

    $base = pathinfo($file['name'], PATHINFO_FILENAME);
    $base = trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $base), '-');
    $base = substr($base !== '' ? $base : 'desain', 0, 60);

    $nama = 'd' . bin2hex(random_bytes(8)) . '__' . $base . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $nama)) {
        return ['success' => false, 'message' => 'File gagal disimpan di server. Periksa izin tulis folder uploads/desain.'];
    }

    return ['success' => true, 'nama_file' => $nama, 'nama_tampil' => desain_nama_tampil($nama)];
}
