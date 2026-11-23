<?php
session_start();
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../koneksi.php';
if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../user/login.php');
    exit;
}
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function rupiah($value) { return 'Rp ' . number_format((float)$value, 0, ',', '.'); }
?>
<?php
$pesan='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_valid_csrf();
 $id=(int)($_POST['produk_id']??0);$jumlah=(int)($_POST['jumlah']??0);$jenis=$_POST['jenis']??'';$ket=trim($_POST['keterangan']??'');
 $stmt=$koneksi->prepare('SELECT stok FROM produk WHERE id=?');$stmt->bind_param('i',$id);$stmt->execute();$produk=$stmt->get_result()->fetch_assoc();
 if(!$produk||$jumlah<1||!in_array($jenis,['masuk','keluar'],true)){$pesan='Data stok tidak valid.';}
 elseif($jenis==='keluar'&&(int)$produk['stok']<$jumlah){$pesan='Stok tidak cukup untuk pengeluaran tersebut.';}
 else{$delta=$jenis==='masuk'?$jumlah:-$jumlah;$up=$koneksi->prepare('UPDATE produk SET stok=stok+? WHERE id=?');$up->bind_param('ii',$delta,$id);$koneksi->begin_transaction();if($up->execute()){$ins=$koneksi->prepare('INSERT INTO mutasi_gudang (produk_id,jenis,jumlah,keterangan) VALUES (?,?,?,?)');$ins->bind_param('isis',$id,$jenis,$jumlah,$ket);if($ins->execute()){$koneksi->commit();$pesan='Mutasi stok berhasil disimpan.';}else{$koneksi->rollback();$pesan='Gagal mencatat mutasi stok.';}}else{$koneksi->rollback();$pesan='Gagal memperbarui stok.';}}
}
$products=$koneksi->query('SELECT id,nama,stok FROM produk ORDER BY nama');$history=$koneksi->query('SELECT m.*,p.nama FROM mutasi_gudang m JOIN produk p ON p.id=m.produk_id ORDER BY m.created_at DESC LIMIT 100');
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
    <link rel="stylesheet" href="../assets/css/admin-owner-ui.css?v=5">
    <style>
        body { background: #f4f0ec !important; color: #352729; }
        .navbar-custom { background: #561c24 !important; }
        .page { max-width: 1600px; width: 100%; margin: 28px auto; padding: 0 24px; }
        .panel { background: #fff; border: 0; border-radius: 18px; padding: 24px; box-shadow: 0 6px 24px rgba(0,0,0,.045); margin-bottom: 24px; }
        .panel h3 { color: #561c24; font-weight: 600; }
        .btn-primary { background: #561c24 !important; border-color: #561c24 !important; }
        .btn-primary:hover { background: #6d2932 !important; border-color: #6d2932 !important; }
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
                <li class="nav-item"><a class="nav-link text-warning fw-bold" href="../user/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
<main class="page"><h2>Manajemen Gudang</h2><p class="text-muted">Catat stok masuk dan keluar. Stok pada daftar produk diperbarui otomatis.</p><?php if($pesan): ?><div class="alert alert-info"><?= h($pesan) ?></div><?php endif; ?><div class="panel"><h3 class="h5">Catat Pergerakan Stok</h3><form method="post" class="row g-3"><?php echo csrf_field(); ?><div class="col-md-4"><label class="form-label">Produk</label><select class="form-select" name="produk_id" required><?php $products->data_seek(0);while($p=$products->fetch_assoc()): ?><option value="<?= (int)$p['id'] ?>"><?= h($p['nama']) ?> (stok: <?= (int)$p['stok'] ?>)</option><?php endwhile; ?></select></div><div class="col-md-2"><label class="form-label">Jenis</label><select class="form-select" name="jenis"><option value="masuk">Stok masuk</option><option value="keluar">Stok keluar</option></select></div><div class="col-md-2"><label class="form-label">Jumlah</label><input type="number" min="1" name="jumlah" class="form-control" required></div><div class="col-md-4"><label class="form-label">Keterangan</label><input name="keterangan" class="form-control" maxlength="255" placeholder="Contoh: pembelian bahan baku"></div><div class="col-12"><button class="btn btn-primary">Simpan Mutasi</button></div></form></div><div class="panel"><h3 class="h5">Stok Produk Saat Ini</h3><div class="table-responsive"><table class="table"><thead><tr><th>Produk</th><th>Stok</th><th>Kondisi</th></tr></thead><tbody><?php $products->data_seek(0);while($p=$products->fetch_assoc()): ?><tr><td><?= h($p['nama']) ?></td><td><?= (int)$p['stok'] ?></td><td><?= (int)$p['stok']<=5?'<span class="badge bg-danger">Stok menipis</span>':'<span class="badge bg-success">Tersedia</span>' ?></td></tr><?php endwhile; ?></tbody></table></div></div><div class="panel"><h3 class="h5">Riwayat Mutasi Terbaru</h3><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Waktu</th><th>Produk</th><th>Jenis</th><th>Jumlah</th><th>Keterangan</th></tr></thead><tbody><?php while($r=$history->fetch_assoc()): ?><tr><td><?= h($r['created_at']) ?></td><td><?= h($r['nama']) ?></td><td><?= h($r['jenis']) ?></td><td><?= (int)$r['jumlah'] ?></td><td><?= h($r['keterangan']) ?></td></tr><?php endwhile; ?></tbody></table></div></div></main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
