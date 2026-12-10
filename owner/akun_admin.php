<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../koneksi.php';
if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'owner') {
    header('Location: login.php');
    exit;
}
$pesan = '';
$adminCount = (int)$koneksi->query("SELECT COUNT(*) AS total FROM users WHERE role = 'admin'")->fetch_assoc()['total'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_admin'])) {
    require_valid_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($adminCount > 0) {
        $pesan = '<div class="alert alert-info">Akun admin utama sudah tersedia dan digunakan bersama oleh karyawan.</div>';
    } elseif ($username === '' || strlen($password) < 6) {
        $pesan = '<div class="alert alert-danger">Username wajib diisi dan kata sandi minimal 6 karakter.</div>';
    } else {
        $cek = $koneksi->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $cek->bind_param('s', $username);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            $pesan = '<div class="alert alert-danger">Username sudah digunakan.</div>';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'admin';
            $foto = 'default.png';
            try {
                $stmt = $koneksi->prepare('INSERT INTO users (username, password, role, foto) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('ssss', $username, $hash, $role, $foto);
                $stmt->execute();
                $adminCount = 1;
                $pesan = '<div class="alert alert-success">Akun admin berhasil dibuat. Akun ini dapat digunakan bersama oleh karyawan.</div>';
            } catch (mysqli_sql_exception $e) {
                error_log('Gagal membuat akun admin: ' . $e->getMessage());
                $pesan = '<div class="alert alert-danger">Akun admin gagal dibuat. Periksa log aplikasi.</div>';
            }
        }
    }
}
$admins = $koneksi->query("SELECT id, username FROM users WHERE role = 'admin' ORDER BY username");
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Kelola Akun Admin - Kedaiku</title><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"><style>body{font-family:Poppins,sans-serif;background:#f4f0ec;color:#352729}.navbar{background:#561c24}.navbar-brand,.nav-link{color:#fff!important}.page{max-width:1000px;margin:32px auto;padding:0 16px}.panel{background:#fff;border-radius:16px;padding:22px;box-shadow:0 6px 24px #0000000a;margin-bottom:20px}h2,h3{color:#561c24;font-weight:700}.btn-primary{background:#561c24;border-color:#561c24}</style>    <link rel="stylesheet" href="../assets/css/admin-owner-ui.css?v=8">
</head><body><nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top shadow-sm" aria-label="Navigasi Owner">
  <div class="container">
    <a class="navbar-brand fw-bold" href="dashboard.php"><img src="../assets/gambar/Logo_Project.jpeg" alt="Logo Kedaiku"> Owner Kedaiku</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#ownerNavbar" aria-controls="ownerNavbar" aria-expanded="false" aria-label="Buka navigasi"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="ownerNavbar"><div class="navbar-nav ms-auto"><a class="nav-link" href="dashboard.php">Dashboard</a><a class="nav-link" href="keuangan.php">Laporan Keuangan</a><a class="nav-link" href="gudang.php">Gudang</a><a class="nav-link" href="jadwal.php">Jadwal Karyawan</a><a class="nav-link" href="gaji.php">Data Gaji</a><a class="nav-link active" href="akun_admin.php" aria-current="page">Akun Admin</a><a class="nav-link nav-logout" href="logout.php">Keluar</a></div></div>
  </div>
</nav><main class="page"><h2>Kelola Akun Admin</h2><p class="text-muted">Satu akun admin dapat digunakan bersama oleh karyawan. Data karyawan dikelola terpisah melalui menu Data Gaji.</p><?= $pesan ?><?php if($adminCount===0): ?><section class="panel"><h3 class="h5">Buat Akun Admin</h3><form method="post" class="row g-3"><?php echo csrf_field(); ?><div class="col-md-5"><label class="form-label">Username</label><input class="form-control" name="username" maxlength="50" required></div><div class="col-md-5"><label class="form-label">Kata sandi (minimal 6 karakter)</label><input class="form-control" type="password" name="password" minlength="6" required></div><div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100" name="tambah_admin" value="1">Tambah</button></div></form></section><?php else: ?><section class="panel"><p class="mb-0">Akun admin utama sudah tersedia. Tidak perlu membuat akun admin untuk setiap karyawan.</p></section><?php endif; ?><section class="panel"><h3 class="h5">Akun Admin Bersama</h3><div class="table-responsive"><table class="table table-striped"><thead><tr><th>No.</th><th>Username</th><th>Role</th></tr></thead><tbody><?php $no=1; while($a=$admins->fetch_assoc()): ?><tr><td><?= $no++ ?></td><td><?= h($a['username']) ?></td><td>Admin bersama</td></tr><?php endwhile; ?></tbody></table></div></section></main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script></body></html>
