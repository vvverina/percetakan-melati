<?php
// config/mail.php
// Pengirim email via SMTP Gmail memakai PHPMailer.
// Cara 1 (composer): composer require phpmailer/phpmailer  (jalankan di folder root proyek)
// Cara 2 (manual, tanpa composer): taruh folder PHPMailer di libs/PHPMailer/ (lihat panduan)

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
}

// Kalau belum ter-load lewat composer, pakai file manual
if (!class_exists(PHPMailer::class)) {
    $dir = __DIR__ . '/../libs/PHPMailer/src/PHPMailer-7.2.0/src/';
    require_once $dir . 'Exception.php';
    require_once $dir . 'PHPMailer.php';
    require_once $dir . 'SMTP.php';
}

// ISI DENGAN AKUN GMAIL PERCETAKAN + "App Password" (bukan password Gmail biasa)
const MAIL_USER = 'vemmaersafa@gmail.com';
const MAIL_PASS = 'zbtc ulpw jhcr mlgs';
const MAIL_FROM_NAME = 'Percetakan Melati';
// Kosongkan agar link reset otomatis mengikuti URL yang sedang dipakai (localhost / domain / ngrok)
const APP_PUBLIC_URL = '';

$MAIL_LAST_ERROR = '';

function kirim_email(string $to, string $nama, string $subject, string $html): bool
{
    global $MAIL_LAST_ERROR;
    $MAIL_LAST_ERROR = '';

    $m = new PHPMailer(true);
    try {
        $m->isSMTP();
        $m->Host       = 'smtp.gmail.com';
        $m->SMTPAuth   = true;
        $m->Username   = MAIL_USER;
        $m->Password   = MAIL_PASS;
        $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $m->Port       = 587;
        $m->Timeout    = 15;
        $m->CharSet    = 'UTF-8';

        $m->setFrom(MAIL_USER, MAIL_FROM_NAME);
        $m->addAddress($to, $nama);
        $m->isHTML(true);
        $m->Subject = $subject;
        $m->Body    = $html;
        $m->AltBody = strip_tags(str_replace(['<br>', '</p>'], "\n", $html));

        $m->send();
        return true;
    } catch (Exception $e) {
        $MAIL_LAST_ERROR = $m->ErrorInfo ?: $e->getMessage();
        error_log('Mail error: ' . $MAIL_LAST_ERROR);
        return false;
    }
}