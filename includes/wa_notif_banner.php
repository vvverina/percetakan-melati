<?php
// includes/wa_notif_banner.php
// Menampilkan hasil notifikasi WA setelah admin mengubah status pesanan.
// - Jika token gateway diisi & berhasil  -> tampil "terkirim otomatis"
// - Jika belum ada token / gagal          -> tampil tombol "Kirim WA" (wa.me, 1 klik, tanpa API)
// Ditampilkan sekali saja lalu dihapus dari session.

if (empty($_SESSION['wa_notif_last'])) {
    return;
}

$wa = $_SESSION['wa_notif_last'];
unset($_SESSION['wa_notif_last']);

$nama   = htmlspecialchars((string)($wa['nama_pelanggan'] ?? 'Pelanggan'), ENT_QUOTES, 'UTF-8');
$kode   = htmlspecialchars((string)($wa['kode_pesanan'] ?? '-'), ENT_QUOTES, 'UTF-8');
$status = htmlspecialchars(strtoupper((string)($wa['status_baru'] ?? '')), ENT_QUOTES, 'UTF-8');
$url    = (string)($wa['wa_url'] ?? '');
$error  = htmlspecialchars((string)($wa['error'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<div id="waNotifCard" class="card shadow border-0" style="position:fixed; right:16px; bottom:16px; width:340px; max-width:calc(100vw - 32px); z-index:1080;">
  <div class="card-body p-3">
    <div class="d-flex justify-content-between align-items-start mb-2">
      <strong class="small"><i class="bi bi-whatsapp text-success me-1"></i> Notifikasi WhatsApp</strong>
      <button type="button" class="btn-close btn-sm" aria-label="Tutup" onclick="document.getElementById('waNotifCard').remove()"></button>
    </div>

    <?php if (!empty($wa['sent'])): ?>
      <p class="small mb-0">
        Status <strong><?= $kode ?></strong> (<?= $status ?>) sudah dikirim otomatis ke WhatsApp <strong><?= $nama ?></strong>.
      </p>
    <?php elseif ($url !== ''): ?>
      <p class="small mb-2">
        Status <strong><?= $kode ?></strong> berubah menjadi <strong><?= $status ?></strong>.
        Klik tombol di bawah untuk membuka WhatsApp dengan pesan sudah terisi, lalu tekan kirim.
      </p>
      <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
         class="btn btn-success btn-sm w-100"
         onclick="setTimeout(function(){ var c=document.getElementById('waNotifCard'); if(c) c.remove(); }, 500);">
        <i class="bi bi-whatsapp me-1"></i> Kirim WA ke <?= $nama ?>
      </a>
      <?php if ($error !== ''): ?>
        <div class="form-text small mt-2"><?= $error ?></div>
      <?php endif; ?>
    <?php else: ?>
      <p class="small text-danger mb-0">
        Notifikasi ke <strong><?= $nama ?></strong> tidak dapat dibuat.
        <?= $error !== '' ? $error : 'Periksa nomor WhatsApp pelanggan.' ?>
      </p>
    <?php endif; ?>
  </div>
</div>
