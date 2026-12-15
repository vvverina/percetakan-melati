<?php
// Alias lama: form tambah produk kini satu (tanpa pilih layanan)
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();
header('Location: ' . url('admin/produk_tambah.php'));
exit;
