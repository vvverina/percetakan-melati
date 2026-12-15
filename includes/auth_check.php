<?php
// includes/auth_check.php
// Middleware pengecekan hak akses session

require_once __DIR__ . '/../config/app.php';

function require_admin() {
    if (!is_admin_logged_in()) {
        set_flash('danger', 'Silakan login sebagai Admin terlebih dahulu untuk mengakses halaman ini.');
        header('Location: ' . url('auth/login.php?role=admin'));
        exit;
    }
}

function require_customer() {
    if (!is_customer_logged_in()) {
        set_flash('warning', 'Silakan login sebagai Pelanggan terlebih dahulu untuk melakukan pemesanan.');
        header('Location: ' . url('auth/login.php?role=pelanggan'));
        exit;
    }
}
