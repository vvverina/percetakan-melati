<?php
// config/database.php
// Koneksi database fleksibel & tangguh: MySQL Native (default) dengan fallback cerdas ke SQLite jika MySQL belum dinyalakan.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$mysql_host = '127.0.0.1';
$mysql_port = '3306';
$mysql_db   = 'percetakan_melati';
$mysql_user = 'root';
$mysql_pass = '';

$pdo = null;
$db_driver = 'mysql';

try {
    // 1. Coba hubungkan ke MySQL server
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    // Coba konek tanpa db dulu untuk buat db jika belum ada
    $dsn_root = "mysql:host={$mysql_host};port={$mysql_port};charset=utf8mb4";
    $pdo_test = new PDO($dsn_root, $mysql_user, $mysql_pass, [PDO::ATTR_TIMEOUT => 2]);
    $pdo_test->exec("CREATE DATABASE IF NOT EXISTS `{$mysql_db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // Konek ke database percetakan_melati
    $dsn = "mysql:host={$mysql_host};port={$mysql_port};dbname={$mysql_db};charset=utf8mb4";
    $pdo = new PDO($dsn, $mysql_user, $mysql_pass, $options);
    $db_driver = 'mysql';

    // Cek apakah tabel 'admin' sudah ada, jika belum, import otomatis dari percetakan_melati.sql
    $stmt = $pdo->query("SHOW TABLES LIKE 'admin'");
    if ($stmt->rowCount() == 0) {
        $sql_file = __DIR__ . '/../database/percetakan_melati.sql';
        if (file_exists($sql_file)) {
            $sql = file_get_contents($sql_file);
            $pdo->exec($sql);
        }
    }
    ensure_schema_updates($pdo, 'mysql');
} catch (Exception $e) {
    // 2. Fallback cerdas: Jika MySQL belum dijalankan di XAMPP, gunakan SQLite lokal agar UI/UX langsung hidup
    $db_driver = 'sqlite';
    $sqlite_file = __DIR__ . '/../database/percetakan_melati.sqlite';
    $is_new_sqlite = !file_exists($sqlite_file);
    
    try {
        $pdo = new PDO("sqlite:" . $sqlite_file);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        if ($is_new_sqlite) {
            init_sqlite_db($pdo);
        }
        ensure_schema_updates($pdo, 'sqlite');
    } catch (Exception $e2) {
        die("Koneksi database gagal: " . $e2->getMessage());
    }
}

define('DB_DRIVER', $db_driver);

function get_db() {
    global $pdo;
    return $pdo;
}

/**
 * Migrasi ringan agar schema MySQL & SQLite selalu sinkron dengan fitur terbaru.
 */
function ensure_schema_updates(PDO $pdo, string $driver) {
    static $done = false;
    if ($done) return;
    $done = true;

    try {
        if ($driver === 'mysql') {
            // 1. Pastikan password_resets ada
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `password_resets` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `email` VARCHAR(150) NOT NULL,
                  `role` ENUM('admin','pelanggan') NOT NULL,
                  `token_hash` CHAR(64) NOT NULL,
                  `expires_at` DATETIME NOT NULL,
                  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  INDEX `idx_pr_email` (`email`),
                  INDEX `idx_pr_token` (`token_hash`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");

            // 2. Perbaiki kolom telp_pelanggan jika masih INT (rawan overflow 2147483647)
            $colTelp = $pdo->query("SHOW COLUMNS FROM `pelanggan` LIKE 'telp_pelanggan'")->fetch();
            if ($colTelp && stripos($colTelp['Type'], 'int') !== false) {
                $pdo->exec("ALTER TABLE `pelanggan` MODIFY `telp_pelanggan` VARCHAR(20) NULL");
                // Pulihkan nomor dummy bawaan yang terpotong INT
                $defaults = [
                    1 => '081334543456',
                    2 => '089876543210',
                    3 => '083899997766',
                    4 => '085617687809',
                ];
                $upd = $pdo->prepare("UPDATE `pelanggan` SET `telp_pelanggan` = ? WHERE `id_pelanggan` = ? AND (`telp_pelanggan` = '2147483647' OR `telp_pelanggan` IS NULL)");
                foreach ($defaults as $idP => $noHp) {
                    $upd->execute([$noHp, $idP]);
                }
            }

            // 3. Tabel tarif_ongkir untuk ongkir keluar kota berdasarkan jarak/zona
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `tarif_ongkir` (
                  `id_ongkir` INT AUTO_INCREMENT PRIMARY KEY,
                  `nama_wilayah` VARCHAR(150) NOT NULL,
                  `jarak_min_km` INT NOT NULL DEFAULT 0,
                  `jarak_max_km` INT NOT NULL DEFAULT 0,
                  `tarif_ongkir` DOUBLE NOT NULL DEFAULT 0,
                  `tarif_per_km` DOUBLE NOT NULL DEFAULT 0,
                  `estimasi` VARCHAR(100) DEFAULT '1-2 Hari',
                  `is_active` TINYINT(1) DEFAULT 1,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");

            // 4. Kolom kota_tujuan & jarak_km di tabel pesanan
            $hasKota = $pdo->query("SHOW COLUMNS FROM `pesanan` LIKE 'kota_tujuan'")->fetch();
            if (!$hasKota) {
                $pdo->exec("ALTER TABLE `pesanan` ADD COLUMN `kota_tujuan` VARCHAR(120) NULL AFTER `alamat_kirim`, ADD COLUMN `jarak_km` DOUBLE DEFAULT 0 AFTER `kota_tujuan`");
            }

            // 5. Kolom DP & Pelunasan di tabel pembayaran + expand enum status_bayar & metode_pembayaran
            $colMetode = $pdo->query("SHOW COLUMNS FROM `pembayaran` LIKE 'metode_pembayaran'")->fetch();
            if ($colMetode && stripos($colMetode['Type'], 'enum') !== false) {
                $pdo->exec("ALTER TABLE `pembayaran` MODIFY `metode_pembayaran` VARCHAR(50) NOT NULL DEFAULT 'qris'");
            }
            $colStatus = $pdo->query("SHOW COLUMNS FROM `pembayaran` LIKE 'status_bayar'")->fetch();
            if ($colStatus && stripos($colStatus['Type'], "'dp'") === false) {
                $pdo->exec("ALTER TABLE `pembayaran` MODIFY `status_bayar` ENUM('pending','dp','lunas','gagal') DEFAULT 'pending'");
            }
            $hasJenis = $pdo->query("SHOW COLUMNS FROM `pembayaran` LIKE 'jenis_pembayaran'")->fetch();
            if (!$hasJenis) {
                $pdo->exec("ALTER TABLE `pembayaran`
                    ADD COLUMN `jenis_pembayaran` VARCHAR(20) NOT NULL DEFAULT 'lunas' AFTER `status_bayar`,
                    ADD COLUMN `jumlah_dp` DOUBLE NOT NULL DEFAULT 0 AFTER `jenis_pembayaran`,
                    ADD COLUMN `sisa_bayar` DOUBLE NOT NULL DEFAULT 0 AFTER `jumlah_dp`,
                    ADD COLUMN `metode_pelunasan` VARCHAR(30) NULL AFTER `sisa_bayar`,
                    ADD COLUMN `tanggal_pelunasan` DATETIME NULL AFTER `metode_pelunasan`,
                    ADD COLUMN `midtrans_pelunasan_order_id` VARCHAR(100) NULL AFTER `midtrans_transaction_id`,
                    ADD COLUMN `snap_token_pelunasan` VARCHAR(255) NULL AFTER `midtrans_pelunasan_order_id`
                ");
            }

            // 6. Kolom foto ulasan
            $hasFotoUlasan = $pdo->query("SHOW COLUMNS FROM `ulasan` LIKE 'gambar_ulasan'")->fetch();
            if (!$hasFotoUlasan) {
                $pdo->exec("ALTER TABLE `ulasan` ADD COLUMN `gambar_ulasan` VARCHAR(255) NULL AFTER `isi_ulasan`");
            }
        } else {
            // SQLite
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS password_resets (
                  id INTEGER PRIMARY KEY AUTOINCREMENT,
                  email TEXT NOT NULL,
                  role TEXT NOT NULL,
                  token_hash TEXT NOT NULL,
                  expires_at DATETIME NOT NULL,
                  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )
            ");
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS tarif_ongkir (
                  id_ongkir INTEGER PRIMARY KEY AUTOINCREMENT,
                  nama_wilayah TEXT NOT NULL,
                  jarak_min_km INTEGER DEFAULT 0,
                  jarak_max_km INTEGER DEFAULT 0,
                  tarif_ongkir REAL NOT NULL DEFAULT 0,
                  tarif_per_km REAL NOT NULL DEFAULT 0,
                  estimasi TEXT DEFAULT '1-2 Hari',
                  is_active INTEGER DEFAULT 1,
                  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )
            ");

            $pesCols = array_column($pdo->query("PRAGMA table_info(pesanan)")->fetchAll(), 'name');
            if (!in_array('kota_tujuan', $pesCols, true)) {
                $pdo->exec("ALTER TABLE pesanan ADD COLUMN kota_tujuan TEXT");
            }
            if (!in_array('jarak_km', $pesCols, true)) {
                $pdo->exec("ALTER TABLE pesanan ADD COLUMN jarak_km REAL DEFAULT 0");
            }

            $payCols = array_column($pdo->query("PRAGMA table_info(pembayaran)")->fetchAll(), 'name');
            $payAdditions = [
                'jenis_pembayaran' => "TEXT DEFAULT 'lunas'",
                'jumlah_dp' => "REAL DEFAULT 0",
                'sisa_bayar' => "REAL DEFAULT 0",
                'metode_pelunasan' => "TEXT",
                'tanggal_pelunasan' => "DATETIME",
                'midtrans_pelunasan_order_id' => "TEXT",
                'snap_token_pelunasan' => "TEXT",
                'snap_token' => "TEXT",
                'midtrans_order_id' => "TEXT",
            ];
            foreach ($payAdditions as $colName => $colDef) {
                if (!in_array($colName, $payCols, true)) {
                    $pdo->exec("ALTER TABLE pembayaran ADD COLUMN {$colName} {$colDef}");
                }
            }

            // Kolom foto ulasan
            $ulCols = array_column($pdo->query("PRAGMA table_info(ulasan)")->fetchAll(), 'name');
            if (!in_array('gambar_ulasan', $ulCols, true)) {
                $pdo->exec("ALTER TABLE ulasan ADD COLUMN gambar_ulasan TEXT");
            }
        }

        // Seed default tarif_ongkir jika masih kosong
        $cntOngkir = (int)$pdo->query("SELECT COUNT(*) FROM tarif_ongkir")->fetchColumn();
        if ($cntOngkir === 0) {
            $seedOngkir = [
                ['Dalam Kota Wonosobo (Area Pusat)', 0, 10, 10000, 1500, 'Selesai Hari Ini / 1 Hari'],
                ['Sekitar Wonosobo (Banjarnegara / Temanggung / Dieng)', 11, 40, 20000, 1500, '1-2 Hari'],
                ['Luar Kota Dekat (Magelang / Purwokerto / Kebumen / Purworejo)', 41, 85, 35000, 1500, '2-3 Hari'],
                ['Luar Kota Menengah (Yogyakarta / Semarang / Solo / Pekalongan)', 86, 160, 50000, 1500, '2-4 Hari'],
                ['Luar Kota Jauh (Jabodetabek / Bandung / Surabaya / Luar Jateng)', 161, 600, 85000, 1500, '3-5 Hari'],
            ];
            $ins = $pdo->prepare("INSERT INTO tarif_ongkir (nama_wilayah, jarak_min_km, jarak_max_km, tarif_ongkir, tarif_per_km, estimasi, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
            foreach ($seedOngkir as $row) {
                $ins->execute($row);
            }
        }
    } catch (Exception $e) {
        error_log('Schema migration warning: ' . $e->getMessage());
    }
}

function init_sqlite_db($pdo) {
    // Drop tabel jika sudah ada agar bersih saat reset
    $pdo->exec("
    DROP TABLE IF EXISTS laporan;
    DROP TABLE IF EXISTS ulasan;
    DROP TABLE IF EXISTS chat;
    DROP TABLE IF EXISTS pembayaran;
    DROP TABLE IF EXISTS pesanan;
    DROP TABLE IF EXISTS produk;
    DROP TABLE IF EXISTS pelanggan;
    DROP TABLE IF EXISTS admin;

    CREATE TABLE admin (
      id_admin INTEGER PRIMARY KEY AUTOINCREMENT,
      username TEXT NOT NULL,
      nama_lengkap TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password TEXT NOT NULL,
      telp_admin TEXT,
      foto_profil TEXT DEFAULT 'default-admin.png',
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE pelanggan (
      id_pelanggan INTEGER PRIMARY KEY AUTOINCREMENT,
      username TEXT NOT NULL,
      nama_lengkap TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password TEXT NOT NULL,
      telp_pelanggan TEXT,
      alamat TEXT,
      foto_profil TEXT DEFAULT 'default-avatar.png',
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE produk (
      id_produk INTEGER PRIMARY KEY AUTOINCREMENT,
      kategori_produk TEXT NOT NULL,
      jenis_layanan TEXT NOT NULL,
      nama_produk TEXT NOT NULL,
      harga REAL NOT NULL,
      deskripsi TEXT,
      bahan_pilihan TEXT,
      template_json TEXT,
      gambar TEXT,
      is_active INTEGER DEFAULT 1,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE pesanan (
      id_pesanan INTEGER PRIMARY KEY AUTOINCREMENT,
      kode_pesanan TEXT UNIQUE NOT NULL,
      id_pelanggan INTEGER NOT NULL,
      id_produk INTEGER NOT NULL,
      id_admin INTEGER,
      jenis_pesanan TEXT NOT NULL,
      jumlah_pesanan INTEGER NOT NULL,
      ukuran TEXT,
      bahan TEXT,
      finishing TEXT,
      catatan_khusus TEXT,
      file_desain TEXT,
      template_terpilih TEXT,
      data_kustom_teks TEXT,
      metode_pengiriman TEXT DEFAULT 'ambil_sendiri',
      alamat_kirim TEXT,
      tanggal_pengambilan TEXT,
      subtotal REAL NOT NULL,
      ongkir REAL DEFAULT 0,
      total_bayar REAL NOT NULL,
      status_pesanan TEXT DEFAULT 'diterima',
      tanggal_pesan DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE pembayaran (
      id_pembayaran INTEGER PRIMARY KEY AUTOINCREMENT,
      id_pesanan INTEGER NOT NULL,
      tanggal_pembayaran DATETIME DEFAULT CURRENT_TIMESTAMP,
      metode_pembayaran TEXT NOT NULL,
      bank_tujuan TEXT,
      total_harga REAL NOT NULL,
      total_bayar REAL NOT NULL,
      kembalian REAL DEFAULT 0,
      bukti_bayar TEXT,
      status_bayar TEXT DEFAULT 'pending',
      snap_token TEXT,
      midtrans_order_id TEXT,
      midtrans_transaction_id TEXT
    );

    CREATE TABLE chat (
      id_chat INTEGER PRIMARY KEY AUTOINCREMENT,
      id_pelanggan INTEGER NOT NULL,
      id_admin INTEGER DEFAULT 1,
      pengirim TEXT NOT NULL,
      isi_chat TEXT NOT NULL,
      tanggal_chat DATETIME DEFAULT CURRENT_TIMESTAMP,
      is_read INTEGER DEFAULT 0
    );

    CREATE TABLE ulasan (
      id_ulasan INTEGER PRIMARY KEY AUTOINCREMENT,
      id_produk INTEGER NOT NULL,
      id_pesanan INTEGER,
      id_pelanggan INTEGER NOT NULL,
      id_admin INTEGER DEFAULT 1,
      rating INTEGER NOT NULL DEFAULT 5,
      isi_ulasan TEXT NOT NULL,
      gambar_ulasan TEXT,
      balasan_admin TEXT,
      tanggal_kirim DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE laporan (
      id_laporan INTEGER PRIMARY KEY AUTOINCREMENT,
      id_pesanan INTEGER NOT NULL,
      id_pembayaran INTEGER NOT NULL,
      tanggal TEXT NOT NULL,
      total_omset REAL NOT NULL
    );
    ");

    // Seed data default dengan INSERT OR REPLACE
    $pass_hash = password_hash('admin123', PASSWORD_BCRYPT);
    $user_hash = password_hash('budi123', PASSWORD_BCRYPT);

    $pdo->exec("
    INSERT OR REPLACE INTO admin (id_admin, username, nama_lengkap, email, password, telp_admin, foto_profil) VALUES
    (1, 'admin_melati', 'Ahmad Fauzi (Owner Percetakan)', 'admin@melati.com', '{$pass_hash}', '081234567890', 'admin-avatar.png');

    INSERT OR REPLACE INTO pelanggan (id_pelanggan, username, nama_lengkap, email, password, telp_pelanggan, alamat, foto_profil) VALUES
    (1, 'budisantoso', 'Budi Santoso', 'budi@gmail.com', '{$user_hash}', '081334543456', 'Jl. Melati Raya No. 12, Sukoharjo, Jawa Tengah', 'user-1.png'),
    (2, 'arifaputri', 'Arifa Putri', 'arifa@gmail.com', '{$user_hash}', '089876543210', 'Perumahan Griya Indah Blok C4, Surakarta', 'user-2.png'),
    (3, 'susisusanti', 'Susi Susanti', 'susi@gmail.com', '{$user_hash}', '083899997766', 'Jl. Slamet Riyadi No. 88, Solo', 'user-3.png'),
    (4, 'andipratama', 'Andi Pratama', 'andi@gmail.com', '{$user_hash}', '085617687809', 'Jl. Veteran No. 15, Kartasura', 'user-4.png');

    INSERT OR REPLACE INTO produk (id_produk, kategori_produk, jenis_layanan, nama_produk, harga, deskripsi, bahan_pilihan, template_json, gambar) VALUES
    (1, 'Digital Printing', 'by_request', 'Spanduk / Banner Outdoor Flexi', 25000, 'Cetak banner luar ruangan dengan ketajaman tinggi, tahan panas dan hujan. Pilihan finishing ring mata ayam keliling.', 'Flexi Standar 280g, Flexi Korea 440g, Flexi Jerman 510g', '[]', 'banner-outdoor.svg'),
    (2, 'Digital Printing', 'by_request', 'Stiker Label Vinyl Glossy/Matte', 15000, 'Stiker label kemasan tahan air, cocok untuk botol minuman, toples makanan, frozen food. Bisa kiss cut / die cut.', 'Vinyl Glossy, Vinyl Doff, Transparan, Chromo Kertas', '[]', 'stiker-vinyl.svg'),
    (3, 'Offset & Sablon', 'by_request', 'Brosur Promosi Full Color (A4/A5)', 750, 'Brosur promosi dengan warna tajam. Tersedia pilihan lipat 2 atau lipat 3, laminasi doff atau glossy.', 'Art Paper 120gr, Art Paper 150gr, HVS 80gr, Art Carton 210gr', '[]', 'brosur-promosi.svg'),
    (4, 'Digital Printing', 'terima_jadi', 'Kartu Nama Bisnis Elegan', 35000, 'Kartu nama eksklusif 1 box (isi 100 pcs). Pilihan template siap pakai dengan desain mewah profesional.', 'Art Carton 260gr, Ivory 300gr, Linen Jepang, Jasmine Glitter', '[{\"id\":\"kn-1\",\"nama\":\"Modern Minimalis\",\"preview\":\"kn-minimal.svg\"},{\"id\":\"kn-2\",\"nama\":\"Luxury Gold\",\"preview\":\"kn-luxury.svg\"},{\"id\":\"kn-3\",\"nama\":\"Creative Studio\",\"preview\":\"kn-creative.svg\"},{\"id\":\"kn-4\",\"nama\":\"Startup Tech\",\"preview\":\"kn-startup.svg\"}]', 'kartu-nama.svg'),
    (5, 'Percetakan Acara', 'terima_jadi', 'Undangan Pernikahan Soft Cover', 3500, 'Undangan pernikahan modern minimalis siap cetak dengan pilihan template elegan, sudah termasuk plastik OPP & label.', 'Ivory 260gr, Art Carton 260gr, Jasmine Wangi, Kraft Kertas Vintage', '[{\"id\":\"und-1\",\"nama\":\"Floral Romantic\",\"preview\":\"und-floral.svg\"},{\"id\":\"und-2\",\"nama\":\"Gold Geometric\",\"preview\":\"und-gold.svg\"},{\"id\":\"und-3\",\"nama\":\"Rustic Botanical\",\"preview\":\"und-rustic.svg\"},{\"id\":\"und-4\",\"nama\":\"Elegant Royal Blue\",\"preview\":\"und-royal.svg\"}]', 'undangan-nikah.svg'),
    (6, 'Buku & Dokumen', 'terima_jadi', 'Buku Yasin & Majmu Syarif', 15000, 'Buku yasin peringatan 40 hari / 100 hari dengan cover foto dan doa khusus keluarga. Isi 128 / 144 / 192 halaman.', 'Art Paper 85gr, HVS 70gr, Matte Paper, Cover Poli Emas', '[{\"id\":\"ysn-1\",\"nama\":\"Hijau Kaligrafi Emas\",\"preview\":\"ysn-hijau.svg\"},{\"id\":\"ysn-2\",\"nama\":\"Biru Navy Silver\",\"preview\":\"ysn-navy.svg\"},{\"id\":\"ysn-3\",\"nama\":\"Maroon Klasik\",\"preview\":\"ysn-maroon.svg\"}]', 'buku-yasin.svg'),
    (7, 'Perlengkapan Kantor', 'terima_jadi', 'ID Card Panitia & Karyawan PVC', 12000, 'ID card standar kartu ATM bahan PVC tebal awet anti luntur, sudah termasuk tali lanyard sablon custom.', 'PVC Glossy Tebal 0.76mm, Tali Lanyard 2cm', '[{\"id\":\"idc-1\",\"nama\":\"Corporate Clean\",\"preview\":\"idc-corp.svg\"},{\"id\":\"idc-2\",\"nama\":\"Event Committee\",\"preview\":\"idc-event.png\"},{\"id\":\"idc-3\",\"nama\":\"Creative Agency\",\"preview\":\"idc-creative.svg\"}]', 'id-card.svg'),
    (8, 'Merchandise', 'terima_jadi', 'Mug Keramik Custom Souvenir', 20000, 'Mug keramik import standar SNI putih bersih dilapisi coating sublimasi berkualitas, tahan cuci berkali-kali.', 'Keramik SNI Super White, Coating Premium', '[{\"id\":\"mug-1\",\"nama\":\"Coffee Quote\",\"preview\":\"mug-quote.svg\"},{\"id\":\"mug-2\",\"nama\":\"Foto Kolase Wedding\",\"preview\":\"mug-kolase.svg\"},{\"id\":\"mug-3\",\"nama\":\"Logo Perusahaan\",\"preview\":\"mug-corp.svg\"}]', 'mug-custom.svg'),
    (9, 'Perlengkapan Kantor', 'terima_jadi', 'Stempel Flash Otomatis Warna', 50000, 'Stempel flash otomatis tanpa bantalan tinta, praktis, tajam, bisa pilih warna tinta (Merah, Biru, Ungu, Hijau, Hitam).', 'Karet Flash Busa Import, Gagang Kristal Akrilik', '[{\"id\":\"stp-1\",\"nama\":\"Bulat 38mm\",\"preview\":\"stp-bulat.svg\"},{\"id\":\"stp-2\",\"nama\":\"Kotak 25x55mm\",\"preview\":\"stp-kotak.svg\"},{\"id\":\"stp-3\",\"nama\":\"Oval 35x50mm\",\"preview\":\"stp-oval.svg\"}]', 'stempel-flash.svg'),
    (10, 'Percetakan Acara', 'terima_jadi', 'Standing Calendar Meja Spiral', 35000, 'Kalender meja duduk dudukan hardboard kokoh, jilid ring spiral kawat ganda, 12 bulan penuh foto kenangan.', 'Art Carton 230gr, Dudukan Linen Tebal Hardboard', '[{\"id\":\"kld-1\",\"nama\":\"Aesthetic Minimalist\",\"preview\":\"kld-aesthetic.svg\"},{\"id\":\"kld-2\",\"nama\":\"Corporate Formal\",\"preview\":\"kld-corp.svg\"},{\"id\":\"kld-3\",\"nama\":\"Family Memories\",\"preview\":\"kld-family.svg\"}]', 'standing-calendar.svg');

    INSERT OR REPLACE INTO pesanan (id_pesanan, kode_pesanan, id_pelanggan, id_produk, id_admin, jenis_pesanan, jumlah_pesanan, ukuran, bahan, finishing, catatan_khusus, file_desain, template_terpilih, data_kustom_teks, metode_pengiriman, alamat_kirim, tanggal_pengambilan, subtotal, ongkir, total_bayar, status_pesanan, tanggal_pesan) VALUES
    (1, 'PM-202610-001', 1, 4, 1, 'terima_jadi', 2, '9 x 5.5 cm', 'Art Carton 260gr', 'Laminasi Doff 2 Sisi', 'Tolong nama font dicetak tebal jelas.', NULL, 'kn-2', 'Nama: Budi Santoso, S.Kom\nJabatan: Founder & CEO TechSolusi\nTelp: 0813-3454-3456\nEmail: budi@techsolusi.com', 'ambil_sendiri', NULL, '2026-10-08', 70000, 0, 70000, 'diproses', '2026-10-06 09:15:00'),
    (2, 'PM-202610-002', 1, 1, 1, 'by_request', 1, '3 x 1 meter', 'Flexi Standar 280g', 'Ring Mata Ayam 4 Sudut', 'File spanduk warung makan sudah siap print.', 'desain_spanduk_budi.pdf', NULL, NULL, 'diantar', 'Jl. Melati Raya No. 12, Sukoharjo, Jawa Tengah', '2026-10-09', 75000, 15000, 90000, 'selesai', '2026-10-05 14:20:00'),
    (3, 'PM-202610-003', 2, 2, 1, 'by_request', 250, '5 x 5 cm Bulat', 'Vinyl Glossy', 'Kiss Cut Sheet', 'Stiker label botol jus buah segar, anti air.', 'stiker_jus_arifa.png', NULL, NULL, 'diantar', 'Perumahan Griya Indah Blok C4, Surakarta', '2026-10-10', 85000, 10000, 95000, 'dicetak', '2026-10-06 11:45:00'),
    (4, 'PM-202610-004', 3, 7, 1, 'terima_jadi', 30, 'Standard ID (8.5 x 5.4 cm)', 'PVC Glossy Tebal', 'Tali Lanyard Biru Sablon', 'Panitia Lomba HUT RI ke-81.', NULL, 'idc-2', 'Event: Gebyar HUT RI ke-81\nDivisi: Panitia Pelaksana & Medis', 'ambil_sendiri', NULL, '2026-10-09', 360000, 0, 360000, 'diterima', '2026-10-07 08:30:00'),
    (5, 'PM-202610-005', 4, 5, 1, 'terima_jadi', 500, '15 x 20 cm Lipat 2', 'Jasmine Wangi', 'Foil Emas Hotprint', 'Pernikahan Andi & Rina.', NULL, 'und-1', 'Mempelai Pria: Andi Pratama, S.T.\nMempelai Wanita: Rina Anggraini, S.Pd.\nAkad: Sabtu, 24 Oktober 2026', 'diantar', 'Jl. Veteran No. 15, Kartasura', '2026-10-15', 1750000, 25000, 1775000, 'diproses', '2026-10-06 16:10:00');

    INSERT OR REPLACE INTO pembayaran (id_pembayaran, id_pesanan, tanggal_pembayaran, metode_pembayaran, bank_tujuan, total_harga, total_bayar, kembalian, bukti_bayar, status_bayar) VALUES
    (1, 1, '2026-10-06 09:20:00', 'qris', 'QRIS Percetakan Melati', 70000, 70000, 0, 'bukti-qris-001.jpg', 'lunas'),
    (2, 2, '2026-10-05 14:30:00', 'transfer', 'BCA 1234567890 an CV Percetakan Melati', 90000, 90000, 0, 'bukti-tf-002.jpg', 'lunas'),
    (3, 3, '2026-10-06 12:00:00', 'qris', 'QRIS Percetakan Melati', 95000, 95000, 0, 'bukti-qris-003.jpg', 'lunas'),
    (4, 4, '2026-10-07 08:40:00', 'transfer', 'Mandiri 138000987654 an CV Percetakan Melati', 360000, 360000, 0, 'bukti-tf-004.jpg', 'lunas'),
    (5, 5, '2026-10-06 16:30:00', 'transfer', 'BNI 0987654321 an CV Percetakan Melati', 1775000, 1775000, 0, 'bukti-tf-005.jpg', 'lunas');

    INSERT OR REPLACE INTO chat (id_chat, id_pelanggan, id_admin, pengirim, isi_chat, tanggal_chat, is_read) VALUES
    (1, 1, 1, 'pelanggan', 'Halo admin Percetakan Melati, mau tanya kalau pesanan kartu nama saya apa sudah mulai dicetak?', '2026-10-06 10:00:00', 1),
    (2, 1, 1, 'admin', 'Halo Kak Budi! Pesanan kartu nama Kakak saat ini sedang dalam proses cutting & laminasi ya. Estimasi sore nanti sudah siap diambil.', '2026-10-06 10:05:00', 1),
    (3, 1, 1, 'pelanggan', 'Baik kak, terima kasih informasinya!', '2026-10-06 10:07:00', 1),
    (4, 2, 1, 'pelanggan', 'Permisi admin, stiker label botol jus warna cetakannya dijamin tajam kan kak?', '2026-10-06 13:00:00', 1),
    (5, 2, 1, 'admin', 'Tentu Kak Arifa! Kami menggunakan mesin digital printing Konica Minolta 6 warna asli Jepang, warna dijamin tajam dan anti pudar!', '2026-10-06 13:08:00', 1);

    INSERT OR REPLACE INTO ulasan (id_ulasan, id_produk, id_pesanan, id_pelanggan, id_admin, rating, isi_ulasan, balasan_admin, tanggal_kirim) VALUES
    (1, 1, 2, 1, 1, 5, 'Pelayanannya cepat sekali, spanduk warung selesai dalam sehari. Hasilnya memuaskan dan warnanya sangat tajam!', 'Terima kasih atas ulasannya Kak Budi! Kami senang produk sesuai harapan Kakak. Ditunggu pesanan berikutnya!', '2026-10-05 18:30:00'),
    (2, 5, NULL, 3, 1, 5, 'Kualitas undangan pernikahan sangat bagus, kertas jasmine wangi dan tebal, cetakannya rapi. Terima kasih Percetakan Melati!', 'Terima kasih banyak Kak Susi! Selamat menempuh hidup baru dan bahagia selalu sekeluarga.', '2026-10-04 11:20:00'),
    (3, 4, 1, 2, 1, 4, 'Desain kartu nama keren dan finishing glossy sangat bagus. Pengiriman agak lambat sedikit tapi overall puas!', 'Terima kasih masukannya Kak Arifa! Kami akan terus meningkatkan kecepatan pengiriman kurir kami.', '2026-10-03 15:45:00'),
    (4, 2, 3, 4, 1, 5, 'Stiker vinyl anti air beneran mantul! Udah dites masuk freezer berhari-hari gak ngelupas atau luntur.', 'Alhamdulillah, terima kasih testimoninya Kak Andi! Sukses terus untuk bisnis kulinernya!', '2026-10-02 20:10:00');

    INSERT OR REPLACE INTO laporan (id_laporan, id_pesanan, id_pembayaran, tanggal, total_omset) VALUES
    (1, 1, 1, '2026-10-06', 70000),
    (2, 2, 2, '2026-10-05', 90000),
    (3, 3, 3, '2026-10-06', 95000),
    (4, 4, 4, '2026-10-07', 360000),
    (5, 5, 5, '2026-10-06', 1775000);
    ");
}