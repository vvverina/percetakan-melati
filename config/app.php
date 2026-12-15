<?php
// config/app.php
// Konfigurasi aplikasi utama dan helper fungsi global Percetakan Melati

require_once __DIR__ . '/database.php';

define('APP_NAME', 'Percetakan Melati');
define('APP_TAGLINE', 'Sistem Pemesanan By Request & Terima Jadi');
define('APP_PHONE', '+62 823 2868 9881');
define('APP_EMAIL', 'info@percetakanmelati.com');
define('APP_ADDRESS', 'Jl. Veteran No. 1, Wonosobo Timur, Kec. Wonosobo, Kabupaten Wonosobo, Jawa Tengah 56311');

// Auto detect Base URL

// $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
// $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
// $script_name = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
// $base_path = preg_replace('#/(admin|customer|auth|api).*$#', '', $script_name);
// $base_url = rtrim($protocol . $host . $base_path, '/');
// define('BASE_URL', $base_url);

$forwarded_proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
$forwarded_proto = strtolower(trim(explode(',', $forwarded_proto)[0]));

$is_https = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
    || $forwarded_proto === 'https'
);

$protocol = $is_https ? 'https://' : 'http://';

$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';

$script_name = str_replace(
    '\\',
    '/',
    dirname($_SERVER['SCRIPT_NAME'] ?? '')
);

$base_path = preg_replace(
    '#/(admin|customer|auth|api).*$#',
    '',
    $script_name
);

$base_url = rtrim(
    $protocol . $host . $base_path,
    '/'
);

define('BASE_URL', $base_url);

function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset($path = '') {
    return BASE_URL . '/assets/' . ltrim($path, '/');
}

function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function tanggal_indo($tanggal) {
    if (!$tanggal) return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $timestamp = strtotime($tanggal);
    $tgl = date('d', $timestamp);
    $bln = $bulan[(int)date('m', $timestamp)];
    $thn = date('Y', $timestamp);
    $jam = date('H:i', $timestamp);
    return "{$tgl} {$bln} {$thn}" . ($jam !== '00:00' ? " {$jam}" : "");
}

function status_badge($status) {
    $status = strtolower($status);
    $map = [
        'diterima' => ['label' => 'Pesanan Diterima', 'class' => 'badge-soft-warning', 'icon' => 'bi-inbox'],
        'diproses' => ['label' => 'Sedang Diproses', 'class' => 'badge-soft-primary', 'icon' => 'bi-gear-wide-connected'],
        'dicetak'  => ['label' => 'Sedang Dicetak',  'class' => 'badge-soft-info',    'icon' => 'bi-printer'],
        'selesai'  => ['label' => 'Selesai & Siap',  'class' => 'badge-soft-success', 'icon' => 'bi-check2-circle'],
        'ditolak'  => ['label' => 'Pesanan Dibatalkan', 'class' => 'badge-soft-danger', 'icon' => 'bi-x-circle'],
    ];

    $item = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-soft-secondary', 'icon' => 'bi-question-circle'];
    return '<span class="status-pill ' . $item['class'] . '"><i class="bi ' . $item['icon'] . ' me-1"></i>' . $item['label'] . '</span>';
}

// Persentase DP untuk pembayaran "Bayar DP Online, Sisanya Tunai di Toko"
if (!defined('DP_PERSEN')) define('DP_PERSEN', 50);

function status_pembayaran_badge($status) {
    $status = strtolower($status);
    if ($status === 'dp') {
        return '<span class="badge-soft-info status-pill"><i class="bi bi-cash-coin me-1"></i>DP (Belum Lunas)</span>';
    } elseif ($status === 'lunas') {
        return '<span class="badge-soft-success status-pill"><i class="bi bi-patch-check-fill me-1"></i>Lunas</span>';
    } elseif ($status === 'gagal') {
        return '<span class="badge-soft-danger status-pill"><i class="bi bi-x-circle me-1"></i>Gagal</span>';
    }
    return '<span class="badge-soft-warning status-pill"><i class="bi bi-clock-history me-1"></i>Menunggu</span>';
}

function clean($data) {
    return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
}

function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function is_admin_logged_in() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && isset($_SESSION['admin_id']);
}

function is_customer_logged_in() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'pelanggan' && isset($_SESSION['pelanggan_id']);
}

function get_current_user_data() {
    $db = get_db();
    if (is_admin_logged_in()) {
        $stmt = $db->prepare("SELECT * FROM admin WHERE id_admin = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        return $stmt->fetch();
    } elseif (is_customer_logged_in()) {
        $stmt = $db->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
        $stmt->execute([$_SESSION['pelanggan_id']]);
        return $stmt->fetch();
    }
    return null;
}
