<?php
// config/whatsapp.php
// Pengirim Notifikasi WhatsApp ke Pelanggan saat Admin memperbarui status pesanan.
// Mendukung otomatis via WhatsApp Gateway API (Fonnte / custom endpoint)
// dan fallback link langsung WhatsApp Web / App (wa.me) 1-klik.

// Isi token API Fonnte (https://fonnte.com) agar notifikasi terkirim otomatis tanpa klik manual.
// Jika masih kosong (''), sistem akan menyediakan tombol 1-klik Kirim WA (wa.me) setelah update status.
const WA_API_URL   = 'https://api.fonnte.com/send';
const WA_API_TOKEN = '';

/**
 * Normalisasi nomor HP ke format internasional Indonesia (628xxxx).
 */
function format_wa_number(?string $phone): string
{
    $digits = preg_replace('/[^0-9]/', '', (string)$phone);
    if ($digits === '' || $digits === '2147483647') {
        return '';
    }
    if (strpos($digits, '0') === 0) {
        $digits = '62' . substr($digits, 1);
    } elseif (strpos($digits, '8') === 0) {
        $digits = '62' . $digits;
    }
    return $digits;
}

/**
 * Susun pesan notifikasi WhatsApp sesuai status pesanan & status pembayaran.
 */
function build_wa_status_message(array $order, string $new_status): string
{
    $nama   = $order['nama_pelanggan'] ?? 'Pelanggan';
    $kode   = $order['kode_pesanan'] ?? '-';
    $produk = $order['nama_produk'] ?? 'Pesanan Anda';
    $qty    = (int)($order['jumlah_pesanan'] ?? 1);
    $status_bayar = strtolower($order['status_bayar'] ?? 'pending');
    $sisa_bayar   = (float)($order['sisa_bayar'] ?? 0);

    $status_label_map = [
        'diterima' => 'PESANAN DITERIMA (Menunggu Antrian)',
        'diproses' => 'SEDANG DIPROSES (Setting File & Persiapan)',
        'dicetak'  => 'SEDANG DICETAK & FINISHING',
        'selesai'  => 'SELESAI & SIAP',
        'ditolak'  => 'DIBATALKAN / DITOLAK',
    ];
    $status_label = $status_label_map[$new_status] ?? strtoupper($new_status);

    $lines = [
        "Halo Kak *{$nama}* 👋",
        "",
        "Update status pesanan Anda di *Percetakan Melati*:",
        "• No. Pesanan : *{$kode}*",
        "• Produk      : {$produk} ({$qty} pcs)",
        "• Status Baru : *{$status_label}*",
    ];

    if ($new_status === 'selesai') {
        if ($order['metode_pengiriman'] === 'diantar') {
            $lines[] = "• Pengiriman  : Pesanan Anda siap dikirim ke alamat tujuan.";
        } else {
            $lines[] = "• Pengambilan : Pesanan sudah dapat diambil di Percetakan Melati.";
        }

        if ($status_bayar === 'dp' && $sisa_bayar > 0) {
            $lines[] = "• Pembayaran  : *Menunggu Pelunasan DP* sebesar *Rp " . number_format($sisa_bayar, 0, ',', '.') . "* (silakan lunasi secara tunai di toko).";
        } elseif ($status_bayar !== 'lunas') {
            $total = (float)($order['total_bayar'] ?? 0);
            $lines[] = "• Pembayaran  : *Menunggu Pembayaran* sebesar *Rp " . number_format($total, 0, ',', '.') . "*.";
        } else {
            $lines[] = "• Pembayaran  : *LUNAS*.";
        }
    } elseif ($new_status === 'ditolak') {
        $lines[] = "Mohon hubungi admin kami melalui chat atau WhatsApp untuk informasi lebih lanjut.";
    } else {
        $lines[] = "Kami akan terus menginformasikan perkembangan pesanan Anda.";
    }

    $lines[] = "";
    $lines[] = "Terima kasih telah mempercayakan kebutuhan cetak Anda kepada *Percetakan Melati* 🙏";

    return implode("\n", $lines);
}

/**
 * Kirim notifikasi WA via Gateway API (jika token diisi) dan siapkan URL wa.me.
 * Return: ['sent' => bool, 'wa_number' => string, 'wa_url' => string, 'message' => string, 'error' => string]
 */
function kirim_notif_wa(string $phone, string $message): array
{
    $waNumber = format_wa_number($phone);
    if ($waNumber === '') {
        return [
            'sent'      => false,
            'wa_number' => '',
            'wa_url'    => '',
            'message'   => $message,
            'error'     => 'Nomor WhatsApp pelanggan tidak valid atau belum diisi.',
        ];
    }

    $waUrl = 'https://wa.me/' . $waNumber . '?text=' . rawurlencode($message);
    $sent  = false;
    $error = '';

    if (WA_API_TOKEN !== '' && function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => WA_API_URL,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_POSTFIELDS     => [
                'target'      => $waNumber,
                'message'     => $message,
                'countryCode' => '62',
            ],
            CURLOPT_HTTPHEADER     => [
                'Authorization: ' . WA_API_TOKEN,
            ],
        ]);
        $resp = curl_exec($ch);
        $err  = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp !== false && $code >= 200 && $code < 300) {
            $json = json_decode($resp, true);
            if (!isset($json['status']) || $json['status'] === true) {
                $sent = true;
            } else {
                $error = $json['reason'] ?? 'WhatsApp menolak permintaan.';
            }
        } else {
            $error = $err ?: 'Gagal terhubung ke WhatsApp.';
        }
    } else {
        $error = ' ';
    }

    return [
        'sent'      => $sent,
        'wa_number' => $waNumber,
        'wa_url'    => $waUrl,
        'message'   => $message,
        'error'     => $error,
    ];
}

/**
 * Helper lengkap: ambil data order + pelanggan dari DB, kirim notif WA, simpan ringkasan di session.
 */
function notify_order_status_wa(PDO $db, int $id_pesanan, string $new_status): ?array
{
    $stmt = $db->prepare("
        SELECT p.*, pel.nama_lengkap AS nama_pelanggan, pel.telp_pelanggan,
               pr.nama_produk,
               pb.status_bayar, pb.sisa_bayar, pb.jenis_pembayaran
        FROM pesanan p
        JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
        JOIN produk pr ON p.id_produk = pr.id_produk
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
        WHERE p.id_pesanan = ?
        LIMIT 1
    ");
    $stmt->execute([$id_pesanan]);
    $order = $stmt->fetch();
    if (!$order) return null;

    $msg = build_wa_status_message($order, $new_status);
    $res = kirim_notif_wa((string)($order['telp_pelanggan'] ?? ''), $msg);
    $res['kode_pesanan'] = $order['kode_pesanan'];
    $res['nama_pelanggan'] = $order['nama_lengkap'] ?? $order['nama_pelanggan'];
    $res['status_baru'] = $new_status;

    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['wa_notif_last'] = $res;
    }

    return $res;
}
