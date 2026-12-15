<?php
// database/seed.php
// Skrip untuk inisialisasi / reset database dan memuat seluruh dummy data

require_once __DIR__ . '/../config/database.php';

$pdo = get_db();
$driver = DB_DRIVER;

$message = "";

if (isset($_GET['reset']) || php_sapi_name() === 'cli') {
    if ($driver === 'mysql') {
        $sql = file_get_contents(__DIR__ . '/percetakan_melati.sql');
        $pdo->exec($sql);
        $message = "Database MySQL berhasil di-reset dan di-seed dengan sukses!";
    } else {
        init_sqlite_db($pdo);
        $message = "Database SQLite lokal berhasil di-reset dan di-seed dengan sukses!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Seeder - Percetakan Melati</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body class="bg-light py-5">
<div class="container">
    <div class="card shadow-sm mx-auto" style="max-width: 600px; border-radius: 16px;">
        <div class="card-body p-4 text-center">
            <div class="display-4 text-warning mb-3"><i class="bi bi-database-check"></i></div>
            <h3 class="fw-bold">Database Seeder & Status</h3>
            <p class="text-muted">Status Engine Aktif: <span class="badge bg-primary"><?= strtoupper($driver); ?></span></p>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <?= $message ?>
                </div>
            <?php endif; ?>

            <div class="d-grid gap-2 mt-4">
                <a href="?reset=1" class="btn btn-warning btn-lg fw-bold text-dark">
                    <i class="bi bi-arrow-clockwise me-2"></i> Reset & Muat Ulang Dummy Data
                </a>
                <a href="../index.php" class="btn btn-outline-dark">
                    <i class="bi bi-house-door me-2"></i> Menuju Beranda
                </a>
                <a href="../auth/login.php" class="btn btn-outline-primary">
                    <i class="bi bi-box-arrow-in-right me-2"></i> Login Akun
                </a>
            </div>

            <div class="mt-4 p-3 bg-light rounded text-start small">
                <strong>Akun Login Bawaan:</strong>
                <ul class="mb-0 mt-2">
                    <li><strong>Admin:</strong> admin@melati.com / <code>admin123</code></li>
                    <li><strong>Pelanggan 1:</strong> budi@gmail.com / <code>budi123</code></li>
                    <li><strong>Pelanggan 2:</strong> arifa@gmail.com / <code>budi123</code></li>
                </ul>
            </div>
        </div>
    </div>
</div>
</body>
</html>
