<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'owner') {
    header('Location: login.php');
    exit;
}

$products = $koneksi->query('SELECT id, nama, stok FROM produk ORDER BY nama');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gudang - Kedaiku</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin-owner-ui.css?v=8">
    <style>
        body { font-family: Poppins, sans-serif; background: #f4f0ec; color: #352729; }
        .navbar { background: #561c24; }
        .navbar-brand, .nav-link { color: #fff !important; }
        .page { max-width: 1200px; margin: 32px auto; padding: 0 16px; }
        .panel { background: #fff; border: 0; border-radius: 16px; padding: 22px; box-shadow: 0 6px 24px #0000000a; margin-bottom: 20px; }
        h2, h3 { color: #561c24; font-weight: 700; }
        .table-responsive { overflow-x: auto; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top shadow-sm" aria-label="Navigasi Owner">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php"><img src="../assets/gambar/Logo_Project.jpeg" alt="Logo Kedaiku"> Owner Kedaiku</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#ownerNavbar" aria-controls="ownerNavbar" aria-expanded="false" aria-label="Buka navigasi"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="ownerNavbar">
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="keuangan.php">Laporan Keuangan</a>
                <a class="nav-link active" href="gudang.php" aria-current="page">Gudang</a>
                <a class="nav-link" href="jadwal.php">Jadwal Karyawan</a>
                <a class="nav-link" href="gaji.php">Data Gaji</a>
                <a class="nav-link" href="akun_admin.php">Akun Admin</a>
                <a class="nav-link nav-logout" href="logout.php">Keluar</a>
            </div>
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
