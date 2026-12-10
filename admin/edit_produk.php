<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
include '../koneksi.php';

// Proteksi Admin
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
} 

// Ambil data produk yang mau diedit
$id = (int)$_GET['id'];
$stmtQ = $koneksi->prepare("SELECT * FROM produk WHERE id = ?");
$stmtQ->bind_param("i", $id);
$stmtQ->execute();
$data = $stmtQ->get_result()->fetch_assoc();
$stmtQ->close();

if (!$data) {
    header("Location: kelola_produk.php");
    exit;
}

// Logika Update Produk
if (isset($_POST['update'])) {
    require_valid_csrf();
    $nama = trim($_POST['nama']);
    $harga = (int)$_POST['harga'];
    $stok = (int)$_POST['stok'];

    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['gambar']['tmp_name']);
        finfo_close($finfo);

        if (in_array($ext, $allowed) && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'])) {
            $gambar = time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
            
            // Hapus gambar lama jika ada dan bukan default
            if (!empty($data['gambar']) && $data['gambar'] !== 'default_produk.svg' && file_exists("../assets/gambar/" . $data['gambar'])) {
                @unlink("../assets/gambar/" . $data['gambar']);
            }
            
            move_uploaded_file($_FILES['gambar']['tmp_name'], "../assets/gambar/" . $gambar);
            $stmtUp = $koneksi->prepare("UPDATE produk SET nama = ?, harga = ?, stok = ?, gambar = ? WHERE id = ?");
            $stmtUp->bind_param("siisi", $nama, $harga, $stok, $gambar, $id);
            $res = $stmtUp->execute();
            $stmtUp->close();
        } else {
            $res = false;
        }
    } else {
        $stmtUp = $koneksi->prepare("UPDATE produk SET nama = ?, harga = ?, stok = ? WHERE id = ?");
        $stmtUp->bind_param("siii", $nama, $harga, $stok, $id);
        $res = $stmtUp->execute();
        $stmtUp->close();
    }

    if ($res) {
        echo "<script>alert('Produk berhasil diupdate!'); window.location='kelola_produk.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal update produk: " . htmlspecialchars($koneksi->error) . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - Admin Kedaiku</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f0ec;
        }

        /* Navbar */
        .navbar-custom { background: #561c24; padding-top: 10px; padding-bottom: 10px; }
        .navbar-brand { display: flex; align-items: center; gap: 12px; }
        .navbar-brand img { height: 40px; width: auto; border-radius: 4px; }
        .admin-title { color: #561c24; font-weight: 700; }

        /* Card Container */
        .card-custom {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.05);
            border: none;
        }

        /* Form Controls */
        .form-control {
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 0.9rem;
            border: 1px solid #dee2e6;
        }
        .form-control:focus {
            border-color: #561c24;
            box-shadow: 0 0 0 0.25rem rgba(86, 28, 36, 0.15);
        }
        .input-group-text {
            border-radius: 10px 0 0 10px;
            background-color: #fdfaf6;
            border-color: #dee2e6;
            color: #8c7676;
        }

        /* Preview Gambar */
        .img-preview {
            width: 110px;
            height: 110px;
            object-fit: cover;
            border-radius: 12px;
            border: 2px solid #e8d8c4;
        }

        /* Tombol Update & Batal */
        .btn-update {
            background: #561c24;
            color: #ffffff;
            border-radius: 50rem;
            font-weight: 600;
            padding: 11px;
            transition: all 0.3s ease;
            border: none;
        }
        .btn-update:hover {
            background: #6d2932;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(86, 28, 36, 0.25);
        }
        .btn-cancel {
            border-radius: 50rem;
            font-weight: 500;
            padding: 10px;
            border: 1px solid #d1c7bd;
            color: #6c757d;
        }
        .btn-cancel:hover {
            background: #e9ecef;
            color: #333333;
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
    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                
                <div class="text-center mb-4">
                    <h3 class="admin-title mb-1"><i class="fa-solid fa-pen-to-square me-2"></i> Edit Produk</h3>
                    <p class="text-muted small">Perbarui detail, harga, stok, atau foto produk kopi Anda.</p>
                </div>

                <div class="card card-custom p-4">
                    <form method="post" enctype="multipart/form-data"><?php echo csrf_field(); ?>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark small">Nama Produk</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-mug-hot"></i></span>
                                <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($data['nama']); ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold text-dark small">Harga /kg (Rp)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-tag"></i></span>
                                    <input type="number" name="harga" class="form-control" value="<?php echo $data['harga']; ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold text-dark small">Stok Barang</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-boxes-stacked"></i></span>
                                    <input type="number" name="stok" class="form-control" value="<?php echo isset($data['stok']) ? $data['stok'] : 0; ?>" required min="0">
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold text-dark small d-block">Gambar Produk saat Ini</label>
                            <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 mb-3 border">
                                <img src="../assets/gambar/<?php echo htmlspecialchars($data['gambar']); ?>" class="img-preview shadow-sm" alt="Produk Image">
                                <div>
                                    <p class="mb-1 text-dark fw-medium small"><?php echo htmlspecialchars($data['gambar']); ?></p>
                                    <p class="text-muted small mb-0 fs-7">Pilih foto baru di bawah jika ingin mengganti foto saat ini.</p>
                                </div>
                            </div>
                            <input type="file" name="gambar" class="form-control">
                        </div>

                        <button type="submit" name="update" class="btn btn-update w-100 shadow-sm mb-2">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Update Produk
                        </button>
                        <a href="kelola_produk.php" class="btn btn-cancel w-100 text-center d-block">Batal</a>
                    </form>
                </div>

            </div>
        </div>
    </div>

    <div class="pb-5"></div>

    <?php if(file_exists('../layout/footer.php')) { include '../layout/footer.php'; } ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
