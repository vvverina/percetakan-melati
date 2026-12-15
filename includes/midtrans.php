<?php
// includes/midtrans.php - Konfigurasi & helper Midtrans Snap
require_once dirname(__FILE__) . '/midtrans-php-master/Midtrans.php';

define('MIDTRANS_IS_PRODUCTION', false);
define('MIDTRANS_SERVER_KEY', 'SB-Mid-server-iVbkYPbtePz8cMwYxAvGDwFZ');
define('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-ZTenXUVlPs2TcMVfgAHenQ7n');
define('MIDTRANS_SNAP_URL', MIDTRANS_IS_PRODUCTION
    ? 'https://app.midtrans.com/snap/snap.js'
    : 'https://app.sandbox.midtrans.com/snap/snap.js');
define('APP_DEBUG', false); // ubah ke true hanya saat debugging lokal

\Midtrans\Config::$serverKey    = trim(MIDTRANS_SERVER_KEY);
\Midtrans\Config::$clientKey    = trim(MIDTRANS_CLIENT_KEY);
\Midtrans\Config::$isProduction = MIDTRANS_IS_PRODUCTION;
\Midtrans\Config::$isSanitized  = true;
\Midtrans\Config::$is3ds        = true;
\Midtrans\Config::$curlOptions  = [
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_HTTPHEADER     => [], // wajib ada agar library Midtrans tidak memunculkan warning
];

/**
 * Petakan transaction_status + fraud_status dari Midtrans ke status_bayar lokal.
 */
function midtrans_map_status(string $ts, string $fraud = ''): ?string
{
    if ($ts === 'settlement' || ($ts === 'capture' && $fraud === 'accept')) {
        return 'lunas';
    }
    if ($ts === 'pending') {
        return 'pending';
    }
    if (in_array($ts, ['deny', 'cancel', 'expire', 'failure'], true)) {
        return 'gagal';
    }
    return null;
}

/**
 * Sinkronkan status transaksi dari respons Midtrans (webhook atau Transaction::status) ke database.
 * Mengembalikan status baru ('lunas'|'pending'|'gagal') atau null jika tidak ada perubahan.
 */
function midtrans_apply_notification(PDO $db, int $id_pesanan, string $current_status, string $midtrans_order_id, array $data): ?string
{
    $stmtTotal = $db->prepare("
        SELECT p.total_bayar, pb.jenis_pembayaran, pb.jumlah_dp
        FROM pesanan p LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
        WHERE p.id_pesanan = ?
    ");
    $stmtTotal->execute([$id_pesanan]);
    $info  = $stmtTotal->fetch() ?: [];
    $total = (int)round((float)($info['total_bayar'] ?? 0));
    $dp    = (int)round((float)($info['jumlah_dp'] ?? 0));
    $is_dp = (($info['jenis_pembayaran'] ?? '') === 'dp') && $dp > 0 && $dp < $total;
    $expected = $is_dp ? $dp : $total; // nominal yang harus dibayar lewat Midtrans

    if (isset($data['gross_amount']) && (int)round((float)$data['gross_amount']) !== $expected) {
        error_log('Midtrans: nominal tidak cocok untuk order ' . $midtrans_order_id);
        return null;
    }

    $baru = midtrans_map_status(
        (string)($data['transaction_status'] ?? ''),
        (string)($data['fraud_status'] ?? '')
    );

    // Jangan menurunkan status yang sudah lunas / DP (notifikasi / polling bisa dipanggil ganda)
    if (!$baru || in_array($current_status, ['lunas', 'dp'], true)) {
        return in_array($current_status, ['lunas', 'dp'], true) ? $current_status : $baru;
    }

    $tx_id = $data['transaction_id'] ?? null;
    $payment_type = !empty($data['payment_type']) ? strtoupper((string)$data['payment_type']) : null;

    if ($baru === 'lunas' && $is_dp) {
        // Baru bayar DP: status 'dp', sisanya dilunasi tunai di toko (dikonfirmasi admin)
        $db->prepare("
            UPDATE pembayaran
            SET status_bayar = 'dp',
                total_bayar = ?,
                sisa_bayar = ?,
                tanggal_pembayaran = CURRENT_TIMESTAMP,
                midtrans_transaction_id = COALESCE(?, midtrans_transaction_id),
                bank_tujuan = COALESCE(?, bank_tujuan)
            WHERE id_pesanan = ? AND midtrans_order_id = ?
        ")->execute([$dp, $total - $dp, $tx_id, $payment_type, $id_pesanan, $midtrans_order_id]);

        $db->prepare("UPDATE pesanan SET status_pesanan = 'diproses' WHERE id_pesanan = ? AND status_pesanan = 'diterima'")
           ->execute([$id_pesanan]);
        return 'dp';
    }

    if ($baru === 'lunas') {
        $db->prepare("
            UPDATE pembayaran
            SET status_bayar = 'lunas',
                total_bayar = ?,
                sisa_bayar = 0,
                tanggal_pembayaran = CURRENT_TIMESTAMP,
                midtrans_transaction_id = COALESCE(?, midtrans_transaction_id),
                bank_tujuan = COALESCE(?, bank_tujuan)
            WHERE id_pesanan = ? AND midtrans_order_id = ?
        ")->execute([$total, $tx_id, $payment_type, $id_pesanan, $midtrans_order_id]);

        $db->prepare("UPDATE pesanan SET status_pesanan = 'diproses' WHERE id_pesanan = ? AND status_pesanan = 'diterima'")
           ->execute([$id_pesanan]);
    } else {
        $db->prepare("
            UPDATE pembayaran
            SET status_bayar = ?,
                midtrans_transaction_id = COALESCE(?, midtrans_transaction_id)
            WHERE id_pesanan = ? AND midtrans_order_id = ?
        ")->execute([$baru, $tx_id, $id_pesanan, $midtrans_order_id]);
    }

    return $baru;
}
/**
 * Ambil atau buat Snap token Midtrans untuk satu pesanan milik pelanggan.
 * Dipanggil langsung dari checkout ("Bayar Sekarang"), tanpa halaman pembayaran perantara.
 * Mengembalikan ['token' => ...] | ['already_paid' => true] | ['error' => ...].
 */
function midtrans_snap_token_for_order(PDO $db, int $id_pesanan, int $id_pelanggan, bool $regen = false): array
{
    $stmt = $db->prepare("
        SELECT p.*, pr.nama_produk,
               pel.nama_lengkap AS nama_pelanggan, pel.email AS email_pelanggan, pel.telp_pelanggan,
               pb.id_pembayaran, pb.metode_pembayaran, pb.status_bayar, pb.jenis_pembayaran, pb.jumlah_dp,
               pb.total_harga AS pb_total_harga, pb.snap_token, pb.midtrans_order_id
        FROM pesanan p
        JOIN produk pr ON p.id_produk = pr.id_produk
        JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
        WHERE p.id_pesanan = ? AND p.id_pelanggan = ?
    ");
    $stmt->execute([$id_pesanan, $id_pelanggan]);
    $order = $stmt->fetch();
    if (!$order) {
        return ['error' => 'Pesanan tidak ditemukan.'];
    }
    if (in_array($order['status_bayar'] ?? '', ['lunas', 'dp'], true)) {
        return ['already_paid' => true];
    }

    // Jika sudah pernah dibuat transaksi Midtrans, cek dulu (mungkin sudah dibayar)
    if (!empty($order['midtrans_order_id'])) {
        try {
            $resp = \Midtrans\Transaction::status($order['midtrans_order_id']);
            $data = json_decode(json_encode($resp), true) ?: [];
            $baru = midtrans_apply_notification(
                $db, $id_pesanan, (string)($order['status_bayar'] ?? 'pending'),
                (string)$order['midtrans_order_id'], $data
            );
            if (in_array($baru, ['lunas', 'dp'], true)) {
                return ['already_paid' => true];
            }
        } catch (\Throwable $e) {
            // Abaikan (mis. 404: belum ada transaksi di Midtrans)
        }
    }

    $gross_amount = (int)round((float)$order['total_bayar']);
    $ongkir       = (int)round((float)$order['ongkir']);
    $subtotal     = (int)round((float)$order['subtotal']);
    if ($gross_amount <= 0) {
        $gross_amount = $subtotal + $ongkir;
    }
    if ($gross_amount < 1) {
        return ['error' => 'Total tagihan tidak valid untuk pembayaran online.'];
    }

    // Total penuh pesanan (disimpan di pembayaran.total_harga), dan nominal yang ditagih Midtrans sekarang
    $total_penuh = $gross_amount;
    $dp_nominal  = (int)round((float)($order['jumlah_dp'] ?? 0));
    $is_dp = (($order['jenis_pembayaran'] ?? '') === 'dp') && $dp_nominal > 0 && $dp_nominal < $total_penuh;
    if ($is_dp) {
        $gross_amount = $dp_nominal;
    }

    // Pakai ulang token lama jika masih pending, nominal sama, dan tidak diminta baru
    $nominal_sama = (int)round((float)($order['pb_total_harga'] ?? $total_penuh)) === $total_penuh;
    if (!$regen
        && $nominal_sama
        && !empty($order['snap_token'])
        && ($order['status_bayar'] ?? '') === 'pending'
        && ($order['metode_pembayaran'] ?? '') === 'midtrans') {
        return ['token' => $order['snap_token']];
    }

    $midtrans_order_id = $order['kode_pesanan'] . '-' . time(); // harus unik
    $item_subtotal     = max(0, $gross_amount - $ongkir);

    $items = [[
        'id'       => 'PRD' . $order['id_produk'],
        'price'    => $item_subtotal,
        'quantity' => 1,
        'name'     => mb_substr($order['nama_produk'] . ' x' . $order['jumlah_pesanan'], 0, 50),
    ]];
    if ($is_dp) {
        // DP: satu baris tagihan agar jumlah item = gross_amount
        $items = [[
            'id'       => 'DP' . $order['id_pesanan'],
            'price'    => $gross_amount,
            'quantity' => 1,
            'name'     => mb_substr('DP ' . $order['nama_produk'], 0, 50),
        ]];
    } elseif ($ongkir > 0) {
        $items[] = ['id' => 'ONGKIR', 'price' => $ongkir, 'quantity' => 1, 'name' => 'Ongkos kirim'];
    }

    $customer_details = [
        'first_name' => mb_substr(trim((string)($order['nama_pelanggan'] ?? 'Pelanggan')), 0, 50),
    ];
    if (!empty($order['email_pelanggan']) && filter_var($order['email_pelanggan'], FILTER_VALIDATE_EMAIL)) {
        $customer_details['email'] = $order['email_pelanggan'];
    }
    if (!empty($order['telp_pelanggan'])) {
        $customer_details['phone'] = preg_replace('/[^0-9+]/', '', (string)$order['telp_pelanggan']);
    }

    $params = [
        'transaction_details' => [
            'order_id'     => $midtrans_order_id,
            'gross_amount' => $gross_amount,
        ],
        'item_details'     => $items,
        'customer_details' => $customer_details,
    ];

    try {
        $snapToken = \Midtrans\Snap::getSnapToken($params);
    } catch (\Throwable $e) {
        error_log('Midtrans Snap error: ' . $e->getMessage());
        if (stripos($e->getMessage(), '401') !== false || stripos($e->getMessage(), 'Unauthorized') !== false) {
            return ['error' => 'Konfigurasi Server Key / Client Key Midtrans tidak valid (401). Perbarui key di includes/midtrans.php.'];
        }
        return ['error' => (defined('APP_DEBUG') && APP_DEBUG)
            ? 'DEBUG: ' . $e->getMessage()
            : 'Gagal membuat pembayaran Midtrans. Silakan coba lagi.'];
    }

    try {
        if (empty($order['id_pembayaran'])) {
            $db->prepare("
                INSERT INTO pembayaran (id_pesanan, metode_pembayaran, total_harga, total_bayar, kembalian, status_bayar, jenis_pembayaran, jumlah_dp, sisa_bayar, snap_token, midtrans_order_id)
                VALUES (?, 'midtrans', ?, 0, 0, 'pending', 'lunas', 0, ?, ?, ?)
            ")->execute([$id_pesanan, $total_penuh, $total_penuh, $snapToken, $midtrans_order_id]);
        } else {
            $db->prepare("
                UPDATE pembayaran
                SET snap_token = ?, midtrans_order_id = ?, metode_pembayaran = 'midtrans', status_bayar = 'pending',
                    bank_tujuan = NULL, total_harga = ?, sisa_bayar = ?
                WHERE id_pesanan = ?
            ")->execute([$snapToken, $midtrans_order_id, $total_penuh, $total_penuh, $id_pesanan]);
        }
    } catch (\Throwable $e) {
        error_log('Midtrans DB error: ' . $e->getMessage());
        return ['error' => (defined('APP_DEBUG') && APP_DEBUG)
            ? 'DB DEBUG: ' . $e->getMessage()
            : 'Gagal menyimpan data transaksi pembayaran. Coba lagi.'];
    }

    return ['token' => $snapToken];
}

?>