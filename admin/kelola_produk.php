<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
include '../koneksi.php';

// Proteksi Admin
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Hapus produk hanya melalui POST dengan token CSRF.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    require_valid_csrf();
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) { http_response_code(400); exit('ID produk tidak valid.'); }
    $check = $koneksi->prepare('SELECT gambar FROM produk WHERE id = ?');
    $check->bind_param('i', $id); $check->execute(); $product = $check->get_result()->fetch_assoc(); $check->close();
    if (!$product) { header('Location: kelola_produk.php?hasil=tidak_ditemukan'); exit; }
    $history = $koneksi->prepare('SELECT 1 FROM pesanan_detail WHERE produk_id = ? LIMIT 1');
    $history->bind_param('i', $id); $history->execute(); $hasHistory = $history->get_result()->num_rows > 0; $history->close();
    if ($hasHistory) { header('Location: kelola_produk.php?hasil=memiliki_riwayat'); exit; }
    $delete = $koneksi->prepare('DELETE FROM produk WHERE id = ?'); $delete->bind_param('i', $id); $delete->execute(); $delete->close();
    $image = basename((string)$product['gambar']);
    if ($image !== '') { $path = realpath(__DIR__ . '/../assets/gambar/' . $image); $base = realpath(__DIR__ . '/../assets/gambar'); if ($path && $base && str_starts_with($path, $base . DIRECTORY_SEPARATOR) && is_file($path)) @unlink($path); }
    header('Location: kelola_produk.php?hasil=terhapus'); exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Admin Kedaiku</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f0ec;
        }
        .navbar-custom { background: #561c24; padding-top: 10px; padding-bottom: 10px; }
        .navbar-brand { display: flex; align-items: center; gap: 12px; }
        .navbar-brand img { height: 40px; width: auto; border-radius: 4px; }
        .admin-title { color: #561c24; font-weight: 700; }
        
        .card-custom {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.05);
            border: none;
        }

        /* CARD PRODUK MODERN */
        .produk-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #eaeaea;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        .produk-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.08);
            border-color: #d1c7bd;
        }
        .produk-img-wrapper {
            position: relative;
            width: 100%;
            height: 180px;
            overflow: hidden;
            background: #f9f9f9;
        }
        .produk-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        .produk-card:hover .produk-img {
            transform: scale(1.05);
        }

        /* TOMBOL TAMBAH PRODUK */
        .btn-add {
            background: #561c24;
            color: #ffffff;
            border-radius: 50rem;
            font-weight: 600;
            padding: 10px 22px;
            transition: all 0.3s ease;
            border: none;
        }
        .btn-add:hover {
            background: #6d2932;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(86, 28, 36, 0.25);
        }

        /* TOMBOL AKSI EDIT & HAPUS */
        .action-btn {
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s ease;
            text-decoration: none;
            border: none;
        }
        .action-btn-edit {
            background: #fff8e6;
            color: #d97706;
        }
        .action-btn-edit:hover {
            background: #d97706;
            color: #ffffff;
            transform: scale(1.1);
        }
        .action-btn-delete {
            background: #fef2f2;
            color: #dc2626;
        }
        .action-btn-delete:hover {
            background: #dc2626;
            color: #ffffff;
            transform: scale(1.1);
        }
    </style>
    <link rel="stylesheet" href="../assets/css/admin-owner-ui.css?v=8">
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="admin.php">
                <img src="../assets/gambar/Logo_Project.jpeg" alt="Logo Kedaiku"> Admin Kedaiku
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="admin.php">Pesanan</a></li>
                    <li class="nav-item"><a class="nav-link active" href="kelola_produk.php">Daftar Produk</a></li>
                    <li class="nav-item"><a class="nav-link" href="gudang.php">Gudang</a></li>
                    <li class="nav-item"><a class="nav-link" href="jadwal_absensi.php">Jadwal &amp; Absensi</a></li>
                    <li class="nav-item"><a class="nav-link text-warning fw-bold" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- KONTEN UTAMA -->
    <div class="container-fluid my-4 px-lg-5">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="admin-title mb-1"><i class="fa-solid fa-boxes-stacked me-2"></i> Kelola Produk & Stok</h3>
                <p class="text-muted small mb-0">Atur ketersediaan barang dan daftar katalog toko online kamu.</p>
            </div>
            <a href="tambah_produk.php" class="btn btn-add shadow-sm">
                <i class="fa-solid fa-plus me-2"></i> Tambah Produk Baru
            </a>
        </div>

        <div class="card card-custom p-4">
            <div class="row g-4">
                <?php
                $query = $koneksi->query("SELECT * FROM produk ORDER BY id DESC");
                if ($query->num_rows > 0) {
                    while ($row = $query->fetch_assoc()) {
                ?>
                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                    <div class="produk-card h-100 d-flex flex-column">
                        <!-- Gambar Produk -->
                        <div class="produk-img-wrapper">
                            <img src="../assets/gambar/<?php echo htmlspecialchars($row['gambar']); ?>" class="produk-img" alt="<?php echo htmlspecialchars($row['nama']); ?>">
                        </div>
                        
                        <!-- Detail Produk -->
                        <div class="p-3 text-center d-flex flex-column flex-grow-1 justify-content-between">
                            <div>
                                <h6 class="fw-bold mb-1 text-dark" style="color: #561c24 !important;"><?php echo htmlspecialchars($row['nama']); ?></h6>
                                <p class="text-danger fw-bold fs-6 mb-2">Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?><span class="text-muted fw-normal fs-7">/kg</span></p>
                            </div>

                            <div>
                                <div class="mb-3">
                                    <?php if ($row['stok'] > 0) { ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold">
                                            <i class="fa-solid fa-box me-1"></i> Stok: <?php echo $row['stok']; ?> Item
                                        </span>
                                    <?php } else { ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1 fw-semibold">
                                            <i class="fa-solid fa-triangle-exclamation me-1"></i> Stok Habis
                                        </span>
                                    <?php } ?>
                                </div>

                                <!-- Tombol Edit & Hapus -->
                                <div class="d-flex justify-content-center gap-2">
                                    <a href="edit_produk.php?id=<?php echo $row['id']; ?>" class="action-btn action-btn-edit" title="Edit Produk">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <form method="post" onsubmit="return confirm('Yakin ingin menghapus produk ini?');"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>"><button type="submit" name="hapus" value="1" class="action-btn action-btn-delete" title="Hapus Produk"><i class="fa-solid fa-trash-can"></i></button></form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
                    }
                } else {
                    echo "
                    <div class='col-12 text-center py-5'>
                        <i class='fa-solid fa-box-open display-1 text-muted opacity-50 mb-3 d-block'></i>
                        <h5 class='text-muted fw-normal'>Belum ada produk yang ditambahkan.</h5>
                        <p class='text-muted small'>Silakan klik tombol 'Tambah Produk Baru' di atas untuk memulai.</p>
                    </div>";
                }
                ?>
            </div>
        </div>
    </div>

    <div class="pb-5"></div>

    <?php if(file_exists('../layout/footer.php')) { include '../layout/footer.php'; } ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>