<?php
// includes/chat_helpers.php - Helper untuk chat pelanggan & admin

const CHAT_WELCOME_TEXT = "Halo! Selamat datang di Percetakan Melati. 👋\n\nAda yang bisa kami bantu? Silakan tulis pertanyaan Anda seputar bahan, ukuran, waktu pengerjaan, atau revisi desain di sini. Tim kami akan segera merespon.";

/**
 * Buat pesan sambutan otomatis dari admin jika pelanggan belum punya riwayat chat.
 */
function ensure_welcome_chat(PDO $db, int $id_pelanggan): void
{
    $cek = $db->prepare("SELECT COUNT(*) FROM chat WHERE id_pelanggan = ?");
    $cek->execute([$id_pelanggan]);

    if ((int)$cek->fetchColumn() === 0) {
        $ins = $db->prepare("
            INSERT INTO chat (id_pelanggan, pengirim, isi_chat, tanggal_chat, is_read)
            VALUES (?, 'admin', ?, CURRENT_TIMESTAMP, 0)
        ");
        $ins->execute([$id_pelanggan, CHAT_WELCOME_TEXT]);
    }
}

/**
 * Buat pesan sambutan untuk semua pelanggan yang belum punya riwayat chat.
 */
function ensure_welcome_for_all(PDO $db): void
{
    $ids = $db->query("
        SELECT p.id_pelanggan FROM pelanggan p
        WHERE NOT EXISTS (SELECT 1 FROM chat c WHERE c.id_pelanggan = p.id_pelanggan)
    ")->fetchAll(PDO::FETCH_COLUMN);

    if (!$ids) {
        return;
    }

    $ins = $db->prepare("
        INSERT INTO chat (id_pelanggan, pengirim, isi_chat, tanggal_chat, is_read)
        VALUES (?, 'admin', ?, CURRENT_TIMESTAMP, 0)
    ");
    foreach ($ids as $id) {
        $ins->execute([(int)$id, CHAT_WELCOME_TEXT]);
    }
}

/**
 * Simpan satu pesan. Return false jika isi kosong.
 * Pengirim: 'pelanggan' atau 'admin'.
 */
function chat_kirim(PDO $db, int $id_pelanggan, string $pengirim, string $isi): bool
{
    $isi = trim($isi);
    if ($isi === '') {
        return false;
    }

    $stmt = $db->prepare("
        INSERT INTO chat (id_pelanggan, pengirim, isi_chat, tanggal_chat, is_read)
        VALUES (?, ?, ?, CURRENT_TIMESTAMP, 0)
    ");
    $stmt->execute([$id_pelanggan, $pengirim, mb_substr($isi, 0, 1000)]);
    return true;
}