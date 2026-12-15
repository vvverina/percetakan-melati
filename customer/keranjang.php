<?php
// customer/keranjang.php - Halaman Keranjang Belanja Pelanggan

require_once __DIR__ . '/../includes/auth_check.php';
require_customer();

$page_title = 'Keranjang Pesanan - Percetakan Melati';
// include __DIR__ . '/../includes/header.php';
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
      <div class="mb-4">
        <h3 class="fw-bold mb-1"><i class="bi bi-cart3 text-brand me-2"></i> Keranjang Belanja Anda</h3>
        <p class="text-muted small mb-0">Tinjau item cetakan Anda sebelum melanjutkan ke proses pengiriman dan pembayaran</p>
      </div>

      <div class="row g-4">
        <!-- Tabel Item Keranjang -->
        <div class="col-lg-8">
          <div class="card-custom p-4">
            <div id="cartFullContainer">
              <!-- Rendered via JS -->
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
              <a href="<?= url('customer/produk_request.php') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Tambah Produk Lain
              </a>
              <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearCartFull()">
                <i class="bi bi-trash me-1"></i> Kosongkan Keranjang
              </button>
            </div>
          </div>
        </div>

        <!-- Ringkasan Pesanan & Checkout Button -->
        <div class="col-lg-4">
          <div class="card-custom p-4 sticky-top" style="top: 90px;">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">Ringkasan Pesanan</h5>

            <div class="d-flex justify-content-between mb-2 small text-muted">
              <span>Jumlah Pesanan:</span>
              <span class="fw-semibold text-dark" id="cartItemCountDisplay">0 Pesanan</span>
            </div>

            <div class="d-flex justify-content-between mb-3 small text-muted">
              <span>Subtotal Cetak:</span>
              <span class="fw-bold text-dark fs-5" id="cartSubtotalDisplay">Rp 0</span>
            </div>

            <div class="p-3 rounded bg-light border mb-4 small text-muted">
              <i class="bi bi-shield-check text-success me-1"></i>
              Pilihan pengiriman (Ambil di Toko / Antar Kurir) & metode pembayaran akan ditentukan pada langkah berikutnya.
            </div>

            <button type="button" class="btn btn-brand w-100 py-3 fw-bold fs-6" id="btnGoToCheckout" onclick="proceedToCheckout()">
              Lanjut ke Pengiriman & Checkout <i class="bi bi-arrow-right ms-1"></i>
            </button>
          </div>
        </div>
      </div>
    </div><!-- /container -->
  </main>
</div><!-- /app-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
  // ===== Fallback helper keranjang (hanya aktif kalau belum ada di file JS global) =====
  const CART_KEY = 'melati_cart';

  if (typeof updateCartQty !== 'function') {
    const getCart  = () => JSON.parse(localStorage.getItem(CART_KEY) || '[]');
    const saveCart = c => localStorage.setItem(CART_KEY, JSON.stringify(c));

    window.updateCartQty = function (index, delta) {
      const cart = getCart();
      const it = cart[index];
      if (!it) return;
      it.jumlah = Math.max(1, it.jumlah + delta);
      it.subtotal = it.harga_satuan * it.jumlah;
      saveCart(cart);
    };
    window.removeCartItem = function (index) {
      const cart = getCart();
      cart.splice(index, 1);
      saveCart(cart);
    };
    window.clearCart = function () {
      localStorage.removeItem(CART_KEY);
    };
  }
  if (typeof showToast !== 'function') {
    window.showToast = (msg) => alert(msg);
  }

  // ===== Render keranjang =====
  function renderFullCart() {
    const container = document.getElementById('cartFullContainer');
    const items = JSON.parse(localStorage.getItem(CART_KEY) || '[]');
    const subtotalDisplay = document.getElementById('cartSubtotalDisplay');
    const countDisplay = document.getElementById('cartItemCountDisplay');
    const btnCheckout = document.getElementById('btnGoToCheckout');

    if (items.length === 0) {
      container.innerHTML = `
        <div class="text-center py-5">
          <i class="bi bi-basket display-3 text-muted mb-3"></i>
          <h5 class="fw-bold">Keranjang Belanja Masih Kosong</h5>
          <p class="text-muted small">Pilih produk By Request atau Terima Jadi untuk mulai memesan.</p>
          <div class="d-flex justify-content-center gap-2 mt-3">
            <a href="<?= url('customer/produk_request.php') ?>" class="btn btn-brand btn-sm">Produk By Request</a>
            <a href="<?= url('customer/produk_terima_jadi.php') ?>" class="btn btn-outline-secondary btn-sm">Produk Terima Jadi</a>
          </div>
        </div>
      `;
      subtotalDisplay.textContent = 'Rp 0';
      countDisplay.textContent = '0 Pesanan';
      btnCheckout.disabled = true;
      return;
    }

    btnCheckout.disabled = false;
    let total = 0;
    let html = `
      <div class="table-responsive">
        <table class="table-modern">
          <thead>
            <tr>
              <th>Produk</th>
              <th>Spesifikasi</th>
              <th>Harga Satuan</th>
              <th>Jumlah</th>
              <th>Subtotal</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
    `;

    items.forEach((item, index) => {
      total += item.subtotal;
      html += `
        <tr>
          <td>
            <div class="fw-bold text-dark">${item.nama}</div>
            <span class="badge ${item.tipe === 'by_request' ? 'badge-soft-primary' : 'badge-soft-success'} mt-1">
              ${item.tipe === 'by_request' ? 'By Request' : 'Terima Jadi'}
            </span>
          </td>
          <td class="small text-muted">
            <div>Bahan: <strong>${item.bahan || '-'}</strong></div>
            <div>Ukuran: <strong>${item.ukuran || '-'}</strong></div>
            ${item.file_desain_nama ? `<div>File: <strong>${item.file_desain_nama}</strong></div>` : ''}
          </td>
          <td class="fw-semibold">Rp ${Math.round(item.harga_satuan).toLocaleString('id-ID')}</td>
          <td>
            <div class="input-group input-group-sm" style="width: 100px;">
              <button class="btn btn-outline-secondary" onclick="updateCartQtyFull(${index}, -1)">-</button>
              <span class="input-group-text bg-white fw-bold px-2">${item.jumlah}</span>
              <button class="btn btn-outline-secondary" onclick="updateCartQtyFull(${index}, 1)">+</button>
            </div>
          </td>
          <td class="fw-bold text-brand">Rp ${Math.round(item.subtotal).toLocaleString('id-ID')}</td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-danger" onclick="removeCartItemFull(${index})">
              <i class="bi bi-trash"></i>
            </button>
          </td>
        </tr>
      `;
    });

    html += `
          </tbody>
        </table>
      </div>
    `;

    container.innerHTML = html;
    subtotalDisplay.textContent = 'Rp ' + Math.round(total).toLocaleString('id-ID');
    countDisplay.textContent = items.length + ' Pesanan';
  }

  function updateCartQtyFull(index, delta) {
    updateCartQty(index, delta);
    renderFullCart();
  }

  function removeCartItemFull(index) {
    removeCartItem(index);
    renderFullCart();
  }

  function clearCartFull() {
    if (confirm('Kosongkan semua item dari keranjang belanja?')) {
      clearCart();
      renderFullCart();
    }
  }

  function proceedToCheckout() {
    const items = JSON.parse(localStorage.getItem(CART_KEY) || '[]');
    if (items.length === 0) {
      showToast('Keranjang Anda kosong!', 'warning');
      return;
    }
    window.location.href = '<?= url('customer/checkout.php') ?>';
  }

  document.addEventListener('DOMContentLoaded', renderFullCart);
</script>

</body>
</html>