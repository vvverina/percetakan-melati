/**
 * assets/js/main.js - Interaksi UI/UX Percetakan Melati
 * Termasuk: Dark Mode, Sidebar Toggle, Cart Drawer & Logic, Toasts, Live Filter, Live Price Calculator
 */

// Konfirmasi logout didaftarkan paling awal agar tidak terpengaruh error init lain
// (berlaku untuk admin maupun pelanggan)
initLogoutConfirmation();

document.addEventListener('DOMContentLoaded', function () {
  // Tiap init dibungkus try/catch: error di satu fitur tidak mematikan fitur lain
  [
    initTheme,            // 1. Dark Mode
    initSidebar,          // 2. Sidebar Toggle (Desktop & Mobile)
    initCart,             // 3. Keranjang Belanja
    initTableFilter,      // 4. Live Table Filter
    initStarRating,       // 5. Interactive Star Rating
    initPriceCalculator   // 6. Live Price Calculator (form By Request)
  ].forEach(function (fn) {
    try { fn(); } catch (err) { console.error('Init gagal: ' + fn.name, err); }
  });
});

/* ========================================================
   LOGOUT CONFIRMATION MODAL
   ======================================================== */
function initLogoutConfirmation() {
  document.addEventListener('click', function (e) {
    // Tombol "Ya, Keluar" di dalam modal harus lolos agar benar-benar logout
    // (sebelumnya ikut tertangkap listener ini sehingga modal hanya muncul lagi)
    if (e.target.closest('#confirmLogoutBtn')) return;

    const logoutLink = e.target.closest('a[href*="auth/logout.php"]');
    if (!logoutLink) return;
    e.preventDefault();
    // Tambahkan confirm=1 agar halaman logout.php langsung memproses keluar
    const rawHref = logoutLink.getAttribute('href');
    const targetHref = rawHref + (rawHref.includes('?') ? '&' : '?') + 'confirm=1';
    if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
      if (window.confirm('Apakah Anda yakin akan keluar dari sistem?')) {
        window.location.href = targetHref;
      }
      return;
    }

    let modalEl = document.getElementById('logoutConfirmModal');
    if (!modalEl) {
      const wrapper = document.createElement('div');
      wrapper.innerHTML = `
        <div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content" style="border-radius: 16px;">
              <div class="modal-body p-4 text-center">
                <div class="text-danger mb-2" style="font-size: 2.5rem;">
                  <i class="bi bi-box-arrow-right"></i>
                </div>
                <h5 class="fw-bold mb-2">Konfirmasi Keluar</h5>
                <p class="text-muted small mb-4">Apakah Anda yakin akan keluar dari sistem?</p>
                <div class="d-flex justify-content-center gap-2">
                  <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                  <a href="#" id="confirmLogoutBtn" class="btn btn-danger btn-sm px-3">Ya, Keluar</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      `;
      document.body.appendChild(wrapper.firstElementChild);
      modalEl = document.getElementById('logoutConfirmModal');
    }

    document.getElementById('confirmLogoutBtn').setAttribute('href', targetHref);
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });
}

/* ========================================================
   THEME (DARK / LIGHT MODE)
   ======================================================== */
function initTheme() {
  const savedTheme = localStorage.getItem('melati_theme') || 'light';
  applyTheme(savedTheme);

  const toggleBtns = document.querySelectorAll('.theme-toggle-btn');
  toggleBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      const currentTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
      const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
      applyTheme(newTheme);
      showToast(`Mode ${newTheme === 'dark' ? 'Gelap' : 'Terang'} diaktifkan`, 'info');
    });
  });
}

function applyTheme(theme) {
  document.documentElement.setAttribute('data-bs-theme', theme);
  localStorage.setItem('melati_theme', theme);

  const toggleIcons = document.querySelectorAll('.theme-toggle-icon');
  toggleIcons.forEach(icon => {
    if (theme === 'dark') {
      icon.className = 'bi bi-sun-fill theme-toggle-icon text-warning';
    } else {
      icon.className = 'bi bi-moon-stars-fill theme-toggle-icon text-dark';
    }
  });
}

/* ========================================================
   SIDEBAR TOGGLE (COLLAPSE & MOBILE DRAWER)
   ======================================================== */
function initSidebar() {
  const toggleBtn = document.getElementById('sidebarToggleBtn');
  const sidebar = document.querySelector('.app-sidebar');
  const backdrop = document.querySelector('.sidebar-backdrop');

  if (toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      if (window.innerWidth >= 992) {
        document.body.classList.toggle('sidebar-collapsed');
        localStorage.setItem('sidebar_collapsed', document.body.classList.contains('sidebar-collapsed'));
      } else {
        if (sidebar) sidebar.classList.toggle('show');
        if (backdrop) backdrop.classList.toggle('show');
      }
    });
  }

  if (backdrop) {
    backdrop.addEventListener('click', function () {
      if (sidebar) sidebar.classList.remove('show');
      backdrop.classList.remove('show');
    });
  }

  // Restore state desktop
  if (window.innerWidth >= 992 && localStorage.getItem('sidebar_collapsed') === 'true') {
    document.body.classList.add('sidebar-collapsed');
  }
}

/* ========================================================
   TOAST NOTIFICATION HELPER
   ======================================================== */
function showToast(message, type = 'success') {
  let container = document.querySelector('.toast-container-custom');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container-custom toast-container';
    document.body.appendChild(container);
  }

  const toastId = 'toast-' + Date.now();
  const iconMap = {
    success: 'bi-check-circle-fill text-success',
    danger: 'bi-exclamation-circle-fill text-danger',
    warning: 'bi-exclamation-triangle-fill text-warning',
    info: 'bi-info-circle-fill text-info'
  };

  const toastHtml = `
    <div id="${toastId}" class="toast align-items-center shadow-lg border-0 mb-2" role="alert" aria-live="assertive" aria-atomic="true" style="border-radius: 12px; background: var(--bg-surface); color: var(--text-main);">
      <div class="d-flex">
        <div class="toast-body d-flex align-items-center gap-2">
          <i class="bi ${iconMap[type] || iconMap.info} fs-5"></i>
          <div>${message}</div>
        </div>
        <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>
  `;

  container.insertAdjacentHTML('beforeend', toastHtml);
  const toastElem = document.getElementById(toastId);
  const bsToast = new bootstrap.Toast(toastElem, { delay: 4000 });
  bsToast.show();

  toastElem.addEventListener('hidden.bs.toast', () => {
    toastElem.remove();
  });
}

/* ========================================================
   CART (KERANJANG BELANJA) MANAGEMENT
   ======================================================== */
let cartItems = JSON.parse(localStorage.getItem('melati_cart') || '[]');

function initCart() {
  updateCartBadge();
  renderCartDrawer();
}

function saveCart() {
  localStorage.setItem('melati_cart', JSON.stringify(cartItems));
  updateCartBadge();
  renderCartDrawer();
}

function addToCart(item, opts) {
  opts = opts || {};
  // item: { id, nama, tipe, bahan, ukuran, jumlah, harga_satuan, subtotal, template_id, file_desain, data_teks }
  const existingIndex = cartItems.findIndex(ci =>
    ci.id === item.id &&
    ci.tipe === item.tipe &&
    ci.bahan === item.bahan &&
    ci.ukuran === item.ukuran &&
    (ci.template_id || '') === (item.template_id || '') &&
    (ci.file_desain || '') === (item.file_desain || '') &&
    (ci.data_teks || '') === (item.data_teks || '')
  );
  if (existingIndex > -1) {
    cartItems[existingIndex].jumlah += parseInt(item.jumlah);
    cartItems[existingIndex].subtotal = cartItems[existingIndex].jumlah * cartItems[existingIndex].harga_satuan;
  } else {
    cartItems.push(item);
  }
  saveCart();

  // silent: dipakai saat langsung pindah halaman (toast/drawer tidak perlu)
  if (opts.silent) return;
  showToast(`"${item.nama}" ditambahkan ke keranjang (${cartItems.length} pesanan).`, 'success');

  // Buka drawer keranjang jika ada
  const cartDrawerElem = document.getElementById('cartDrawer');
  if (cartDrawerElem && typeof bootstrap !== 'undefined') {
    const bsOffcanvas = bootstrap.Offcanvas.getOrCreateInstance(cartDrawerElem);
    bsOffcanvas.show();
  }
}

// Tombol "Simpan ke Keranjang Belanja": simpan item lalu langsung buka halaman keranjang.
// Satu fungsi dipakai semua halaman order_*.php (sebelumnya disalin di tiap halaman).
function simpanKeKeranjang(item) {
  try {
    addToCart(item, { silent: true });
  } catch (err) {
    console.error(err);
    alert('Gagal menyimpan ke keranjang. Silakan coba lagi.');
    return;
  }
  const target = (typeof URL_KERANJANG !== 'undefined') ? URL_KERANJANG : 'keranjang.php';
  window.location.href = target;
}

// Upload file desain (By Request) ke server. File sungguhan tidak bisa disimpan di localStorage,
// jadi diunggah dulu; yang masuk keranjang hanya nama file hasil upload.
async function uploadFileDesain(file, endpoint) {
  const fd = new FormData();
  fd.append('file', file);
  let res, data = null;
  // Batas waktu 2 menit supaya tombol tidak menggantung selamanya
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), 120000);
  try {
    res = await fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin', signal: ctrl.signal });
  } catch (e) {
    throw new Error(e && e.name === 'AbortError'
      ? 'Upload terlalu lama dan dibatalkan. Coba lagi atau gunakan file yang lebih kecil.'
      : 'Tidak bisa terhubung ke server. Periksa koneksi lalu coba lagi.');
  } finally {
    clearTimeout(timer);
  }
  try { data = await res.json(); } catch (e) { /* respons bukan JSON */ }
  if (!res.ok || !data || !data.success) {
    throw new Error((data && data.message) || 'Gagal mengunggah file desain (HTTP ' + res.status + ').');
  }
  return data; // { success, nama_file, nama_tampil }
}

function updateCartQty(index, delta) {
  if (cartItems[index]) {
    cartItems[index].jumlah += delta;
    if (cartItems[index].jumlah <= 0) {
      cartItems.splice(index, 1);
      showToast('Item dihapus dari keranjang', 'info');
    } else {
      cartItems[index].subtotal = cartItems[index].jumlah * cartItems[index].harga_satuan;
    }
    saveCart();
  }
}

function removeCartItem(index) {
  if (cartItems[index]) {
    cartItems.splice(index, 1);
    saveCart();
    showToast('Item berhasil dihapus', 'info');
  }
}

function clearCart() {
  cartItems = [];
  saveCart();
}

function updateCartBadge() {
  const badges = document.querySelectorAll('.cart-badge');
  // Tampilkan jumlah pesanan (bukan total kuantitas pcs/lembar)
  const totalOrders = cartItems.length;
  badges.forEach(b => {
    b.textContent = totalOrders;
    b.style.display = totalOrders > 0 ? 'inline-block' : 'none';
  });
}

function renderCartDrawer() {
  const container = document.getElementById('cartDrawerItems');
  const footerElem = document.getElementById('cartDrawerFooter');
  const totalElem = document.getElementById('cartDrawerTotal');

  if (!container) return;

  if (cartItems.length === 0) {
    container.innerHTML = `
      <div class="text-center py-5">
        <i class="bi bi-cart-x text-muted display-4 mb-3"></i>
        <h6 class="fw-bold">Keranjang Anda Kosong</h6>
        <p class="text-muted small">Mulai pilih produk By Request atau Terima Jadi sekarang!</p>
      </div>
    `;
    if (footerElem) footerElem.style.display = 'none';
    return;
  }

  let html = '';
  let totalBelanja = 0;

  cartItems.forEach((item, index) => {
    totalBelanja += item.subtotal;
    html += `
      <div class="cart-item-card p-3 mb-2 rounded border" style="background: var(--bg-surface); border-color: var(--border-color) !important;">
        <div class="d-flex justify-content-between align-items-start">
          <div class="fw-bold">${item.nama}</div>
          <button class="btn btn-sm text-danger p-0" onclick="removeCartItem(${index})" title="Hapus"><i class="bi bi-trash"></i></button>
        </div>
        <div class="small text-muted mt-1">
          <span class="badge ${item.tipe === 'by_request' ? 'badge-soft-primary' : 'badge-soft-success'} me-1">${item.tipe === 'by_request' ? 'By Request' : 'Terima Jadi'}</span>
          ${item.bahan ? `Bahan: ${item.bahan}` : ''} | ${item.ukuran ? `Ukuran: ${item.ukuran}` : ''}
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3">
          <div class="fw-bold text-brand">Rp ${item.subtotal.toLocaleString('id-ID')}</div>
          <div class="input-group input-group-sm" style="width: 100px;">
            <button class="btn btn-outline-secondary" onclick="updateCartQty(${index}, -1)">-</button>
            <span class="input-group-text bg-white px-2 fw-semibold">${item.jumlah}</span>
            <button class="btn btn-outline-secondary" onclick="updateCartQty(${index}, 1)">+</button>
          </div>
        </div>
      </div>
    `;
  });

  container.innerHTML = html;
  if (footerElem) footerElem.style.display = 'block';
  if (totalElem) totalElem.textContent = 'Rp ' + totalBelanja.toLocaleString('id-ID');
}

/* ========================================================
   LIVE TABLE SEARCH & FILTER
   ======================================================== */
function initTableFilter() {
  const searchInputs = document.querySelectorAll('.table-search-input');
  searchInputs.forEach(input => {
    const targetTableId = input.getAttribute('data-table');
    const table = document.getElementById(targetTableId);
    if (!table) return;

    input.addEventListener('keyup', function () {
      const query = this.value.toLowerCase().trim();
      const rows = table.querySelectorAll('tbody tr');

      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(query) ? '' : 'none';
      });
    });
  });
}

/* ========================================================
   INTERACTIVE STAR RATING
   ======================================================== */
function initStarRating() {
  const ratingContainers = document.querySelectorAll('.rating-input');
  ratingContainers.forEach(container => {
    const stars = container.querySelectorAll('i');
    const hiddenInput = container.querySelector('input[type="hidden"]');

    stars.forEach(star => {
      star.addEventListener('click', function () {
        const value = parseInt(this.getAttribute('data-value'));
        if (hiddenInput) hiddenInput.value = value;

        stars.forEach(s => {
          const sVal = parseInt(s.getAttribute('data-value'));
          if (sVal <= value) {
            s.className = 'bi bi-star-fill text-warning';
          } else {
            s.className = 'bi bi-star text-muted';
          }
        });
      });
    });
  });
}

/* ========================================================
   LIVE PRICE CALCULATOR (BY REQUEST FORM)
   ======================================================== */
function initPriceCalculator() {
  const basePriceInput = document.getElementById('calc_base_price');
  const qtyInput = document.getElementById('calc_qty');
  const bahanSelect = document.getElementById('calc_bahan');
  const totalDisplay = document.getElementById('calc_total_display');

  if (!qtyInput || !totalDisplay) return;

  function recalculate() {
    let base = parseFloat(basePriceInput ? basePriceInput.value : 0) || 10000;
    let qty = parseInt(qtyInput.value) || 1;
    let multiplier = 1;

    if (bahanSelect && bahanSelect.selectedOptions[0]) {
      const extraCost = parseFloat(bahanSelect.selectedOptions[0].getAttribute('data-extra') || 0);
      base += extraCost;
    }

    const total = base * qty;
    totalDisplay.textContent = 'Rp ' + total.toLocaleString('id-ID');
    const hiddenTotal = document.getElementById('calc_total_input');
    if (hiddenTotal) hiddenTotal.value = total;
  }

  qtyInput.addEventListener('input', recalculate);
  if (bahanSelect) bahanSelect.addEventListener('change', recalculate);
}

// Global window helpers
window.showToast = showToast;
window.addToCart = addToCart;
window.simpanKeKeranjang = simpanKeKeranjang;
window.uploadFileDesain = uploadFileDesain;
window.updateCartQty = updateCartQty;
window.removeCartItem = removeCartItem;
window.clearCart = clearCart;
