# Walkthrough: Sistem Pemesanan By Request & Terima Jadi Percetakan Melati

Proyek website full-stack **Sistem Pemesanan By Request dan Terima Jadi di Percetakan Melati** telah selesai dibangun secara menyeluruh menggunakan **PHP Native**, **Bootstrap 5.3.2**, **HTML/CSS/JS modern**, dan **MySQL (dengan fallback SQLite adaptif)**.

---

## 1. Ringkasan Implementasi

### A. Tampilan & Desain UI/UX (Sesuai Prototipe Figma di PDF)
- **Palet Warna Hangat & Estetik**: Warm Cream / Soft Sand (`#F8F5EE`), Terracotta Amber Saddle Brown (`#8C4A2F`), Clean White surface cards dengan rounded corner modern (`16px`) dan bayangan lembut.
- **Dark Mode**: Switcher instan di topbar/navbar yang persisten di `localStorage`.
- **Navigasi Responsif**: Sidebar desktop collapsible, mobile offcanvas drawer, dan badge notifikasi dinamis.
- **Interaktivitas Lengkap**:
  - Keranjang belanja (Cart) & Slide-over drawer dengan tambah/kurang kuantitas secara live.
  - Live Order Stepper Tracking: **Diterima &rarr; Diproses &rarr; Dicetak &rarr; Selesai**.
  - Barcode dan QRIS SVG dinamis.
  - Toast notification popup untuk setiap aksi.
  - Live Table Search Filter pada seluruh tabel data.
  - Live Price Calculator pada formulir pemesanan custom.

---

## 2. Struktur Modul & Halaman yang Dibangun

### Panel Publik & Autentikasi
| Halaman | Lokasi Berkas | Deskripsi & Fitur |
|---|---|---|
| **Landing Page** | `index.php` | Hero banner, showcase By Request & Terima Jadi, produk terpopuler, alur 4 langkah, testimoni, dan CTA. |
| **Login Dual Role** | `auth/login.php` | Tab switcher login Admin & Pelanggan (sesuai Gambar 4.44 & 4.58) + tombol 1-klik autofill demo. |
| **Registrasi** | `auth/register.php` | Formulir pendaftaran pelanggan baru dengan validasi password (Gambar 4.57). |
| **Kontak & Panduan** | `kontak.php` | Informasi gerai fisik, jam buka, WhatsApp, dan panduan teknis file (300 DPI, CMYK, Bleed). |

### Panel Administrator (CV. Percetakan Melati)
| Halaman | Lokasi Berkas | Fitur Utama |
|---|---|---|
| **Dashboard Admin** | `admin/index.php` | 4 kartu analitik (Masuk, Diproses, Selesai, Omset), distribusi layanan, aksi cepat, dan tabel order terbaru (Gambar 4.45). |
| **Manajemen Produk** | `admin/produk.php` | Tabel katalog, filter kategori, rekapan data produk, dan modal hapus produk (Gambar 4.46). |
| **Tambah By Request** | `admin/produk_tambah_request.php` | Form input produk kustom, pilihan bahan (checkboxes), start from price, upload gambar (Gambar 4.47). |
| **Tambah Terima Jadi** | `admin/produk_tambah_jadi.php` | Form input produk template, daftar template siap pakai, upload gambar (Gambar 4.48). |
| **Edit & Detail Produk** | `admin/produk_edit.php` | Pratinjau visual produk, form edit spesifikasi dan status aktif (Gambar 4.49). |
| **Data Pelanggan** | `admin/pelanggan.php` | Tabel pelanggan, nomor WhatsApp, riwayat akumulasi pesanan, dan modal rincian pelanggan (Gambar 4.50). |
| **Kelola Pesanan** | `admin/pesanan.php` | List cards pesanan dengan tombol aksi cepat (Accept, Decline, Proses, Cetak, Selesai) (Gambar 4.51). |
| **Detail Pesanan & Bayar** | `admin/pesanan_detail.php` | Stepper alur produksi, spesifikasi bahan/ukuran, file desain unduhan, verifikasi pembayaran lunas (Gambar 4.52). |
| **Riwayat Transaksi** | `admin/riwayat_transaksi.php` | Rekapitulasi transaksi, total pendapatan, filter pencarian, dan cetak nota (Gambar 4.53). |
| **Kelola Ulasan** | `admin/ulasan.php` | Rata-rata rating, visual grafik batang bintang 1-5, dan formulir balas ulasan pelanggan (Gambar 4.54). |
| **Laporan Keuangan** | `admin/laporan_keuangan.php` | Rekap omset per bulan (Januari - Desember), filter tahun, dan tombol download/print laporan (Gambar 4.55). |
| **Live Chat Admin** | `admin/chat.php` | Thread percakapan per pelanggan, bubble chat real-time, pengiriman balasan tanpa reload. |
| **Profil Admin** | `admin/profil.php` | Data diri admin dan formulir ganti kata sandi (Gambar 4.56). |

### Panel Pelanggan
| Halaman | Lokasi Berkas | Fitur Utama |
|---|---|---|
| **Dashboard Pelanggan** | `customer/index.php` | 4 kartu statistik pelanggan (total order, proses, selesai, total belanja) dan riwayat order terkini (Gambar 4.59). |
| **Katalog By Request** | `customer/produk_request.php` | Grid produk cetak custom dengan harga mulai dari dan filter kategori (Gambar 4.60). |
| **Form Pemesanan By Request** | `customer/order_request.php` | Form ukuran, bahan, tanggal, upload file desain, live price calculator, dan tombol masuk keranjang (Gambar 4.61). |
| **Katalog Terima Jadi** | `customer/produk_terima_jadi.php` | Grid produk siap pakai (kartu nama, undangan, kalender, buku yasin, mug, stempel) (Gambar 4.62). |
| **Pilihan Template** | `customer/template_pilih.php` | Grid pilihan template desain visual interaktif (Simple, Luxury, Creative, Startup, Elegant) (Gambar 4.63). |
| **Form Pemesanan Terima Jadi** | `customer/order_terima_jadi.php` | Form input teks kustom (nama, instansi, acara), upload logo, dan pilihan bahan (Gambar 4.64). |
| **Keranjang Belanja** | `customer/keranjang.php` | Tabel keranjang, penyesuaian kuantitas (+ / -), hapus item, dan subtotal dinamis. |
| **Checkout & Pengiriman** | `customer/checkout.php` | Pilihan metode pengiriman (Ambil di Toko Rp 0 / Antar Kurir Rp 15.000) dan konfirmasi order. |
| **Transaksi Pembayaran** | `customer/pembayaran.php` | Pilihan QRIS Dinamis & Transfer Bank (BCA, Mandiri, BNI) dengan fitur 1-klik salin nomor rekening (Gambar 4.66). |
| **Detail Pesanan Pelanggan** | `customer/pesanan_detail.php` | Estimasi waktu selesai, rincian biaya, tombol WhatsApp konsultasi resmi (Gambar 4.65). |
| **Pelacakan Live Stepper** | `customer/tracking.php` | Stepper status live, barcode scan digital untuk pengambilan barang fisik di kasir toko. |
| **Nota / Kwitansi Resmi** | `customer/nota.php` | Tampilan nota cetak thermal & A4 dengan watermark LUNAS, barcode transaksi, dan rincian lengkap. |
| **Live Chat Pelanggan** | `customer/chat.php` | Ruang konsultasi desain dengan operator Percetakan Melati. |
| **Ulasan Pelanggan** | `customer/ulasan.php` | Form rating bintang 1-5 interaktif, review teks, filter bintang, dan melihat respon penjual (Gambar 4.67). |
| **Profil Pelanggan** | `customer/profil.php` | Pengaturan data diri, nomor WhatsApp, alamat pengiriman default, dan ubah password. |

---

## 3. Akun Demo untuk Pengujian

Aplikasi telah dilengkapi data awal yang realistis:
- **Akun Administrator**:
  - Email: `admin@melati.com`
  - Password: `admin123`
- **Akun Pelanggan 1**:
  - Email: `budi@gmail.com`
  - Password: `budi123`
- **Akun Pelanggan 2**:
  - Email: `arifa@gmail.com`
  - Password: `budi123`

---

## 4. Cara Menjalankan Aplikasi

Aplikasi berada di folder:
`C:\Users\ASUS\.gemini\antigravity\scratch\percetakan-melati`

### Opsi A: Menggunakan Script 1-Klik (Rekomendasi)
Cukup jalankan file batch:
```cmd
run_server.bat
```
Server web lokal otomatis aktif pada alamat: **`http://localhost:8000`**

### Opsi B: Menggunakan XAMPP Apache
1. Buka folder `C:\xampp\htdocs`.
2. Buat symlink atau salin folder `percetakan-melati` ke `C:\xampp\htdocs\percetakan-melati`.
3. Buka browser pada alamat: **`http://localhost/percetakan-melati`**.
4. Import skrip database `database/percetakan_melati.sql` melalui phpMyAdmin jika ingin menggunakan MySQL secara penuh.
5. Anda juga dapat mengakses `http://localhost:8000/database/seed.php` kapan saja untuk mereset dan memuat ulang seluruh dummy data.

---

## 5. Hasil Verifikasi Sistem

1. **Linting Test (PHP -l)**:
   - 48 berkas PHP diperiksa secara menyeluruh.
   - Hasil: `0 Syntax Errors Detected` (100% Valid).
2. **Database Seeder**:
   - Skrip `database/seed.php` berhasil dieksekusi dengan kode keluar 0.
   - Tabel `admin`, `pelanggan`, `produk`, `pesanan`, `pembayaran`, `chat`, `ulasan`, dan `laporan` telah terisi data dummy.
3. **HTTP Endpoint Respon**:
   - `http://localhost:8000/` &rarr; `Status 200 OK`
   - `http://localhost:8000/auth/login.php` &rarr; `Status 200 OK`
   - `http://localhost:8000/customer/produk_request.php` &rarr; `Status 200 OK`
   - `http://localhost:8000/customer/produk_terima_jadi.php` &rarr; `Status 200 OK`
   - `http://localhost:8000/kontak.php` &rarr; `Status 200 OK`
   - `http://localhost:8000/customer/nota.php?id=1` &rarr; `Status 200 OK`
4. **Alur Autentikasi**:
   - Login Admin via POST dialihkan ke `/admin/index.php` (Status 302 &rarr; 200).
   - Login Pelanggan via POST dialihkan ke `/customer/index.php` (Status 302 &rarr; 200).
   - Proteksi sesi berhasil mencegah akses tanpa hak.
