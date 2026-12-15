<?php
// admin/chat.php - Bertukar Pesan dengan Pelanggan (Admin)

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/chat_helpers.php';
require_admin();

$db = get_db();

// Handle kirim balasan (POST lalu redirect)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_chat'])) {
    $id_tujuan = (int)($_POST['id_pelanggan'] ?? 0);
    $redirect  = url('admin/chat.php?customer=' . $id_tujuan);

    // Pastikan pelanggan tujuan ada
    $cek = $db->prepare("SELECT COUNT(*) FROM pelanggan WHERE id_pelanggan = ?");
    $cek->execute([$id_tujuan]);

    if ($id_tujuan > 0 && $cek->fetchColumn() > 0) {
        try {
            if (!chat_kirim($db, $id_tujuan, 'admin', $_POST['isi_chat'] ?? '')) {
                $redirect .= '&gagal=kosong';
            }
        } catch (PDOException $e) {
            error_log('Gagal mengirim chat admin: ' . $e->getMessage());
            $redirect .= '&gagal=server';
        }
    } else {
        $redirect = url('admin/chat.php') . '?gagal=server';
    }

    header('Location: ' . $redirect);
    exit;
}

// Buat pesan sambutan untuk pelanggan yang belum punya chat
ensure_welcome_for_all($db);

$selected_customer_id = (int)($_GET['customer'] ?? 0);
$gagal = $_GET['gagal'] ?? '';

// Daftar pelanggan dengan pesan terakhir
$base_select = "
    SELECT p.id_pelanggan, p.nama_lengkap, p.email,
           (SELECT isi_chat FROM chat WHERE id_pelanggan = p.id_pelanggan ORDER BY id_chat DESC LIMIT 1) AS last_message,
           (SELECT tanggal_chat FROM chat WHERE id_pelanggan = p.id_pelanggan ORDER BY id_chat DESC LIMIT 1) AS last_time,
           (SELECT COUNT(*) FROM chat WHERE id_pelanggan = p.id_pelanggan AND pengirim = 'pelanggan' AND is_read = 0) AS unread_count
    FROM pelanggan p
";

if (DB_DRIVER === 'mysql') {
    $order_by = "ORDER BY (last_time IS NULL) ASC, last_time DESC, p.id_pelanggan ASC";
} else {
    $order_by = "ORDER BY last_time DESC, p.id_pelanggan ASC";
}

$customers = $db->query($base_select . $order_by)->fetchAll();

// Pelanggan terpilih (default: pelanggan pertama di daftar)
$current_cust = null;
if ($selected_customer_id > 0) {
    $stmt_curr = $db->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
    $stmt_curr->execute([$selected_customer_id]);
    $current_cust = $stmt_curr->fetch() ?: null;
}
if (!$current_cust && !empty($customers)) {
    $stmt_curr = $db->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
    $stmt_curr->execute([$customers[0]['id_pelanggan']]);
    $current_cust = $stmt_curr->fetch() ?: null;
}

$messages = [];
if ($current_cust) {
    $selected_customer_id = (int)$current_cust['id_pelanggan'];

    // Tandai pesan pelanggan sudah dibaca
    $db->prepare("UPDATE chat SET is_read = 1 WHERE id_pelanggan = ? AND pengirim = 'pelanggan'")->execute([$selected_customer_id]);

    $stmt_msg = $db->prepare("SELECT * FROM chat WHERE id_pelanggan = ? ORDER BY id_chat ASC");
    $stmt_msg->execute([$selected_customer_id]);
    $messages = $stmt_msg->fetchAll();
}

$page_title = 'Pesan Pelanggan - Percetakan Melati';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page_title ?></title>
  <link rel="icon" type="image/png" href="<?= asset('img/logo_putra_melati.png') ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
</head>
<body>

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <main class="main-content">
    <?php include __DIR__ . '/../includes/admin_topbar.php'; ?>

    <div class="p-3 p-md-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h4 class="fw-bold mb-1">Pesan & Konsultasi Pelanggan</h4>
          <p class="text-muted small mb-0">Respon pertanyaan cetak, kustomisasi By Request, dan konfirmasi desain</p>
        </div>
      </div>

      <?php if ($gagal === 'kosong'): ?>
        <div class="alert alert-warning py-2 small">Balasan tidak boleh kosong.</div>
      <?php elseif ($gagal === 'server'): ?>
        <div class="alert alert-danger py-2 small">Pesan gagal dikirim, silakan coba lagi.</div>
      <?php endif; ?>

      <div class="chat-container">
        <!-- Daftar Kontak Pelanggan -->
        <div class="chat-sidebar">
          <div class="p-3 border-bottom">
            <input type="text" id="chatSearch" class="form-control form-control-sm" placeholder="Cari percakapan...">
          </div>
          <div class="chat-user-list" id="chatUserList">
            <?php foreach ($customers as $c): ?>
              <a href="<?= url('admin/chat.php?customer=' . $c['id_pelanggan']) ?>" class="chat-user-item text-decoration-none <?= (int)$c['id_pelanggan'] === $selected_customer_id ? 'active' : '' ?>">
                <div class="sidebar-brand-icon flex-shrink-0" style="width: 40px; height: 40px; border-radius: 50%; font-size: 1.1rem; background: linear-gradient(135deg, #475569, #334155);">
                  <i class="bi bi-person"></i>
                </div>
                <div class="flex-grow-1 overflow-hidden">
                  <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark text-truncate small"><?= clean($c['nama_lengkap']) ?></span>
                    <?php if (!empty($c['unread_count']) && $c['unread_count'] > 0): ?>
                      <span class="badge bg-danger rounded-pill" style="font-size: 0.65rem;"><?= $c['unread_count'] ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="text-muted small text-truncate" style="font-size: 0.78rem;">
                    <?= clean($c['last_message'] ?: 'Mulai obrolan baru...') ?>
                  </div>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Area Percakapan -->
        <div class="chat-main">
          <?php if ($current_cust): ?>
            <div class="p-3 border-bottom d-flex align-items-center justify-content-between" style="background: var(--bg-surface);">
              <div class="d-flex align-items-center gap-2">
                <div class="sidebar-brand-icon" style="width: 38px; height: 38px; border-radius: 50%; font-size: 1rem; background: linear-gradient(135deg, #10B981, #059669);">
                  <i class="bi bi-person-fill"></i>
                </div>
                <div>
                  <h6 class="fw-bold mb-0"><?= clean($current_cust['nama_lengkap']) ?></h6>
                  <span class="text-success small" style="font-size: 0.75rem;"><i class="bi bi-circle-fill" style="font-size: 8px;"></i> Online &bull; <?= clean($current_cust['email']) ?></span>
                </div>
              </div>
              <a href="<?= url('admin/pesanan.php') ?>" class="btn btn-outline-secondary btn-sm" title="Periksa Order Pelanggan Ini">
                <i class="bi bi-inbox me-1"></i> Lihat Pesanan
              </a>
            </div>

            <!-- Bubble Pesan -->
            <div class="chat-messages" id="chatMessagesBox">
              <?php foreach ($messages as $m): ?>
                <?php $is_admin = ($m['pengirim'] === 'admin'); ?>
                <div class="chat-bubble <?= $is_admin ? 'outgoing' : 'incoming' ?>">
                  <div><?= nl2br(clean($m['isi_chat'])) ?></div>
                  <div class="chat-time">
                    <?= date('H:i', strtotime($m['tanggal_chat'])) ?>
                    <?php if ($is_admin): ?><i class="bi bi-check2-all ms-1"></i><?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Form Kirim Balasan -->
            <form class="chat-input-area" method="POST" action="<?= url('admin/chat.php') ?>" id="chatForm">
              <input type="hidden" name="kirim_chat" value="1">
              <input type="hidden" name="id_pelanggan" value="<?= $selected_customer_id ?>">
              <input type="text" name="isi_chat" id="chatInput" class="form-control" maxlength="1000" placeholder="Tulis balasan untuk pelanggan di sini..." required autocomplete="off">
              <button type="submit" class="btn btn-brand px-4" id="chatSubmit">
                <i class="bi bi-send-fill me-1"></i> Kirim
              </button>
            </form>
          <?php else: ?>
            <div class="m-auto text-center text-muted">
              <i class="bi bi-chat-dots display-3 mb-3"></i>
              <h5>Belum ada pelanggan terdaftar</h5>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</div>

<div class="toast-container-custom toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
(function () {
  // Pencarian percakapan
  var input = document.getElementById('chatSearch');
  var list = document.getElementById('chatUserList');
  if (input && list) {
    input.addEventListener('input', function () {
      var q = input.value.toLowerCase().trim();
      list.querySelectorAll('.chat-user-item').forEach(function (el) {
        el.style.display = el.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  }

  // Scroll ke pesan terbaru
  var box = document.getElementById('chatMessagesBox');
  if (box) box.scrollTop = box.scrollHeight;

  // Cegah klik ganda
  var form = document.getElementById('chatForm');
  if (form) {
    form.addEventListener('submit', function (e) {
      var val = document.getElementById('chatInput').value.trim();
      if (val === '') { e.preventDefault(); return; }
      document.getElementById('chatSubmit').disabled = true;
    });
  }
})();
</script>
</body>
</html>