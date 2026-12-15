<?php
// Alias lama, dialihkan ke Katalog Produk (semua produk tampil di satu katalog)
require_once __DIR__ . '/../config/app.php';

$qs = [];
if (!empty($_GET['error'])) $qs['error'] = $_GET['error'];

header('Location: ' . url('customer/katalog.php' . ($qs ? '?' . http_build_query($qs) : '')));
exit;
