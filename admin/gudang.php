<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$products = $koneksi->query('SELECT id, nama, stok FROM produk ORDER BY nama');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gudang - Admin Kedaiku</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-owner-ui.css?v=8">
    <style>
        body { background: #f4f0ec !important; color: #352729; }
        .navbar-custom { background: #561c24 !important; }
        .page { max-width: 1600px; width: 100%; margin: 28px auto; padding: 0 24px; }
        .panel { background: #fff; border: 0; border-radius: 18px; padding: 24px; box-shadow: 0 6px 24px rgba(0,0,0,.045); margin-bottom: 24px; }
        .panel h3 { color: #561c24; font-weight: 600; }
        .table-responsive { overflow-x: auto; }
        @media (max-width: 767px) { .page { padding: 0 12px; margin-top: 20px; } .panel { padding: 16px; } }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="admin.php">
            <img src="../assets/gambar/Logo_Project.jpeg" alt="Logo Kedaiku"> Admin Kedaiku
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="admin.php">Pesanan</a></li>
                <li class="nav-item"><a class="nav-link" href="kelola_produk.php">Daftar Produk</a></li>
                <li class="nav-item"><a class="nav-link active" aria-current="page" href="gudang.php">Gudang</a></li>
                <li class="nav-item"><a class="nav-link" href="jadwal_absensi.php">Jadwal &amp; Absensi</a></li>
                <li class="nav-item"><a class="nav-link text-warning fw-bold" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
<main class="page">
    <h2>Manajemen Gudang</h2>
    <p class="text-muted">Stok berkurang otomatis saat pesanan dibuat dan dikembalikan saat pesanan dibatalkan. Halaman ini hanya menampilkan jumlah stok terkini.</p>
    <section class="panel">
        <h3 class="h5">Stok Produk Saat Ini</h3>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                <tr><th>Produk</th><th>Stok</th><th>Kondisi</th></tr>
                </thead>
                <tbody>
                <?php while ($product = $products->fetch_assoc()): ?>
                    <?php $stock = (int) $product['stok']; ?>
                    <tr>
                        <td><?= h($product['nama']) ?></td>
                        <td><?= $stock ?></td>
                        <td>
                            <?php if ($stock <= 0): ?>
                                <span class="badge bg-danger">Habis</span>
                            <?php elseif ($stock <= 5): ?>
                                <span class="badge bg-warning text-dark">Stok menipis</span>
                            <?php else: ?>
                                <span class="badge bg-success">Tersedia</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
