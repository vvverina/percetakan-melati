<?php
// includes/cart_helpers.php - Sinkronisasi keranjang dengan status pembayaran pesanan.
//
// Aturan: item keranjang baru dihapus setelah pesanannya LUNAS.
// Selama belum lunas (belum bayar, gagal, batal di Snap, atau menunggu konfirmasi tunai),
// item tetap ada di keranjang.

/**
 * Status pembayaran pesanan milik pelanggan untuk daftar id tertentu.
 * @return array<int,string> id_pesanan => status_bayar (pending|dp|lunas|gagal)
 */
function cart_pesanan_status(PDO $db, int $pelanggan_id, array $ids): array
{
    $ids = array_values(array_filter(array_unique(array_map('intval', $ids)), fn($x) => $x > 0));
    if (empty($ids)) {
        return [];
    }

    $placeholder = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT p.id_pesanan, pb.status_bayar
                          FROM pesanan p
                          LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
                          WHERE p.id_pelanggan = ? AND p.id_pesanan IN ($placeholder)");
    $stmt->execute(array_merge([$pelanggan_id], $ids));

    $hasil = [];
    foreach ($stmt->fetchAll() as $r) {
        $hasil[(int)$r['id_pesanan']] = $r['status_bayar'] ?? 'pending';
    }
    return $hasil;
}

/**
 * Data untuk keranjang: isi keranjang saat checkout terakhir (cart) dan
 * indeks item yang pesanannya sudah lunas (paid).
 * @return array{cart: ?string, paid: int[]}
 */
function cart_sync_info(PDO $db, int $pelanggan_id): array
{
    $batch = $_SESSION['checkout_batch'] ?? null;
    if (empty($batch['cart']) || empty($batch['ids'])) {
        return ['cart' => null, 'paid' => []];
    }

    $status = cart_pesanan_status($db, $pelanggan_id, $batch['ids']);
    $paid = [];
    foreach ($batch['ids'] as $i => $pid) {
        if (in_array($status[(int)$pid] ?? null, ['lunas', 'dp'], true)) { // DP sudah dibayar = pesanan sudah masuk
            $paid[] = (int)$i;
        }
    }
    return ['cart' => $batch['cart'], 'paid' => $paid];
}