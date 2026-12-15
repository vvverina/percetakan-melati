<?php
// includes/produk_helpers.php - Fungsi bantu bersama untuk produk
// Setiap produk otomatis tersedia untuk layanan By Request dan Terima Jadi.

/**
 * Menentukan apakah produk termasuk banner/spanduk.
 * Dipakai untuk memilih form pemesanan yang sesuai.
 */
function isBannerProduk(array $p): bool
{
    $nama = $p['nama_produk'] ?? '';
    return stripos($nama, 'banner') !== false
        || stripos($nama, 'spanduk') !== false;
}

/**
 * URL halaman pilih layanan untuk sebuah produk (dipanggil dari katalog).
 */
function pilihLayananUrl(array $p): string
{
    return url('customer/pilih_layanan.php?id=' . (int)$p['id_produk']);
}

/**
 * URL form pemesanan untuk produk dengan layanan tertentu.
 * Aturan tetap:
 *  - Banner/spanduk -> form banner (order_banner_req / order_banner_jadi)
 *  - Produk lainnya -> form umum  (order_request / order_terima_jadi)
 *
 * @param string $layanan 'by_request' atau 'terima_jadi'
 */
function orderUrlFor(array $p, string $layanan): string
{
    $id     = (int)$p['id_produk'];
    $banner = isBannerProduk($p);

    if ($layanan === 'by_request') {
        $page = $banner ? 'order_banner_req.php' : 'order_request.php';
    } else {
        $page = $banner ? 'order_banner_jadi.php' : 'order_terima_jadi.php';
    }
    return url('customer/' . $page . '?id=' . $id);
}
