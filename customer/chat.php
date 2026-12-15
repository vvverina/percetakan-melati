<?php
// customer/chat.php - Bertukar Pesan dengan Percetakan Melati (Pelanggan)

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/chat_helpers.php';
require_customer();

$db = get_db();
$pelanggan_id = (int)$_SESSION['pelanggan_id'];

// Handle kirim pesan (POST lalu redirect agar tidak terkirim dua kali saat refresh)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_chat'])) {
    $redirect = url('customer/chat.php');
    try {
        if (!chat_kirim($db, $pelanggan_id, 'pelanggan', $_POST['isi_chat'] ?? '')) {
            $redirect .= '?gagal=kosong';
        }
    } catch (PDOException $e) {
        error_log('Gagal mengirim chat pelanggan: ' . $e->getMessage());
        $redirect .= '?gagal=server';
    }
    header('Location: ' . $redirect);
    exit;
}

// Pastikan ada pesan sambutan otomatis sebelum riwayat dibaca
ensure_welcome_chat($db, $pelanggan_id);

// Ambil riwayat chat pelanggan ini
$stmt = $db->prepare("SELECT * FROM chat WHERE id_pelanggan = ? ORDER BY id_chat ASC");
$stmt->execute([$pelanggan_id]);
$messages = $stmt->fetchAll();

// Tandai pesan dari admin sudah dibaca
$db->prepare("UPDATE chat SET is_read = 1 WHERE id_pelanggan = ? AND pengirim = 'admin'")->execute([$pelanggan_id]);

$gagal = $_GET['gagal'] ?? '';

$page_title = 'Live Chat Percetakan - Percetakan Melati';
$active_nav = 'chat';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page_title ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('img/logo.svg') ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
</head>
<body>

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/customer_sidebar.php'; ?>

  <main class="main-content">
    <?php include __DIR__ . '/../includes/customer_topbar.php'; ?>

<div class="container py-4 py-md-5">
  <div class="mx-auto" style="max-width: 860px;">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= url('customer/index.php') ?>">Dashboard</a></li>
        <li class="breadcrumb-item active">Chat Percetakan</li>
      </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h4 class="fw-bold mb-1"><i class="bi bi-chat-dots-fill text-brand me-1"></i> Live Chat</h4>
        <p class="text-muted small mb-0">Untuk konsultasi revisi desain, waktu pengerjaan, atau lainnya</p>
      </div>
      <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', APP_PHONE) ?>" target="_blank" class="btn btn-outline-success btn-sm">
        <i class="bi bi-whatsapp me-1"></i> WhatsApp Resmi
      </a>
    </div>

    <?php if ($gagal === 'kosong'): ?>
      <div class="alert alert-warning py-2 small">Pesan tidak boleh kosong.</div>
    <?php elseif ($gagal === 'server'): ?>
      <div class="alert alert-danger py-2 small">Pesan gagal dikirim, silakan coba lagi.</div>
    <?php endif; ?>

    <!-- Panel Chat -->
    <div class="card-custom overflow-hidden d-flex flex-column" style="height: calc(100vh - 250px); min-height: 520px;">
      <!-- Topbar Chat -->
      <div class="p-3 border-bottom d-flex align-items-center justify-content-between" style="background: var(--bg-surface);">
        <div class="d-flex align-items-center gap-3">
          <div class="sidebar-brand-icon" style="width: 44px; height: 44px; border-radius: 12px; font-size: 1.25rem;">
            <i class="bi bi-flower1"></i>
          </div>
          <div>
            <h6 class="fw-bold mb-0">Customer Service Percetakan Melati</h6>
            <div class="text-success small" style="font-size: 0.75rem;"><i class="bi bi-circle-fill" style="font-size: 8px;"></i> Online Melayani Pesanan</div>
          </div>
        </div>
        <span class="badge badge-soft-primary px-3 py-1 small">Waktu Respon Cepat (&lt; 5 Menit)</span>
      </div>

      <!-- Bubble Pesan -->
      <div class="chat-messages flex-grow-1 p-3 overflow-auto d-flex flex-column gap-2" id="chatMessagesBox" style="background: var(--bg-primary);">
        <?php foreach ($messages as $m): ?>
          <?php $is_me = ($m['pengirim'] === 'pelanggan'); ?>
          <div class="chat-bubble <?= $is_me ? 'outgoing' : 'incoming' ?>">
            <div><?= nl2br(clean($m['isi_chat'])) ?></div>
            <div class="chat-time">
              <?= date('H:i', strtotime($m['tanggal_chat'])) ?>
              <?php if ($is_me): ?><i class="bi bi-check2-all ms-1"></i><?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Form Kirim (submit biasa ke PHP, tanpa JS tambahan) -->
      <form class="chat-input-area p-3 border-top" method="POST" action="<?= url('customer/chat.php') ?>" id="chatForm" style="background: var(--bg-surface);">
        <input type="hidden" name="kirim_chat" value="1">
        <input type="text" name="isi_chat" id="chatInput" class="form-control" maxlength="1000" placeholder="Ketik pertanyaan atau catatan revisi desain di sini..." required autocomplete="off">
        <button type="submit" class="btn btn-brand px-4" id="chatSubmit">
          <i class="bi bi-send-fill me-1"></i> Kirim
        </button>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
  // Scroll ke pesan terbaru
  (function () {
    var box = document.getElementById('chatMessagesBox');
    if (box) box.scrollTop = box.scrollHeight;
  })();

  // Cegah klik ganda yang bisa mengirim pesan dua kali
  document.getElementById('chatForm').addEventListener('submit', function (e) {
    var input = document.getElementById('chatInput');
    if (input.value.trim() === '') { e.preventDefault(); return; }
    document.getElementById('chatSubmit').disabled = true;
  });
</script>

  </main>
</div>

</body>
</html>