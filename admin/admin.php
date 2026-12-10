<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/wilayah.php';
require_once __DIR__ . '/../includes/order_lifecycle.php';
include '../koneksi.php';

// Proteksi: hanya admin boleh masuk
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

auto_selesaikan_pesanan($koneksi);

// ==========================================
// 📊 BAGIAN QUERY UNTUK STATISTIK DASHBOARD
// ==========================================

// 1. Total Pendapatan (Hanya yang Lunas)
$q_pendapatan = $koneksi->query("SELECT SUM(total) as total_pendapatan FROM pesanan_header WHERE status IN ('diproses','dikirim','diambil','selesai')");
$d_pendapatan = $q_pendapatan->fetch_assoc();
$total_pendapatan = $d_pendapatan['total_pendapatan'] ? $d_pendapatan['total_pendapatan'] : 0;

// 2. Jumlah Pesanan Masuk (Semua Status)
$q_pesanan = $koneksi->query("SELECT COUNT(id) as total_pesanan FROM pesanan_header");
$total_pesanan = $q_pesanan->fetch_assoc()['total_pesanan'];

// 3. Pesanan Belum Diverifikasi (Pending)
$q_pending = $koneksi->query("SELECT COUNT(id) as total_pending FROM pesanan_header WHERE status='pending'");
$total_pending = $q_pending->fetch_assoc()['total_pending'];

// 4. Produk Paling Banyak Dibeli (Best Seller)
$q_terlaris = $koneksi->query("
    SELECT p.nama, SUM(pd.jumlah) as total_terjual 
    FROM pesanan_detail pd 
    JOIN pesanan_header ph ON pd.id_pesanan = ph.id 
    JOIN produk p ON pd.produk_id = p.id 
    WHERE ph.status IN ('diproses','dikirim','diambil','selesai')
    GROUP BY pd.produk_id 
    ORDER BY total_terjual DESC 
    LIMIT 1
");
$terlaris = $q_terlaris->fetch_assoc();
$nama_terlaris = $terlaris ? $terlaris['nama'] : "Belum ada data";

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Kedaiku</title>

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
        
        .stat-card {
            border-radius: 16px;
            color: white;
            padding: 24px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 15px 25px rgba(0,0,0,0.12); }
        .bg-revenue { background: linear-gradient(135deg, #2b580c, #639a67); }
        .bg-orders { background: linear-gradient(135deg, #183a1d, #e1eedd); color: #183a1d !important; }
        .bg-orders h6, .bg-orders h4, .bg-orders i { color: #183a1d !important; }
        .bg-pending { background: linear-gradient(135deg, #d3756b, #f0997d); }
        .bg-bestseller { background: linear-gradient(135deg, #561c24, #6d2932); }
        .stat-icon { font-size: 2.8rem; opacity: 0.9; }

        .card-table-container {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.05);
            border: none;
            overflow: hidden;
        }
        .table { margin-bottom: 0; }
        .table thead { background: #fdfaf6; }
        .table thead th {
            color: #8c7676;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 1px;
            padding: 1rem;
            border-bottom: 2px solid #eaeaea;
        }
        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
            color: #4a4a4a;
            border-bottom: 1px solid #f1f1f1;
            font-size: 0.9rem;
        }
        .table tbody tr:hover { background-color: #fcf9f5; }
        
        .order-items-box {
            background: #f9f9f9;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 0.8rem;
            border: 1px solid #eeeeee;
        }
        
        .badge-custom {
            padding: 0.4em 0.8em;
            font-weight: 500;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }
        .btn-action {
            padding: 0.4rem 0.8rem;
            font-size: 0.75rem;
            font-weight: 500;
            transition: all 0.2s;
        }
        .btn-action:hover { transform: translateY(-2px); }
    </style>
    <link rel="stylesheet" href="../assets/css/admin-owner-ui.css?v=8">
</head>

<body>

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
                    <li class="nav-item"><a class="nav-link active" href="admin.php">Pesanan</a></li>
                    <li class="nav-item"><a class="nav-link" href="kelola_produk.php">Daftar Produk</a></li>
                    <li class="nav-item"><a class="nav-link" href="gudang.php">Gudang</a></li>
                    <li class="nav-item"><a class="nav-link" href="jadwal_absensi.php">Jadwal &amp; Absensi</a></li>
                    <li class="nav-item"><a class="nav-link text-warning fw-bold" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid my-4 px-lg-5">
        
        <!-- DASHBOARD STATISTIK -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="admin-title mb-0"><i class="fa-solid fa-chart-pie me-2"></i> Laporan Kedai</h3>
            <span class="text-muted small"><i class="fa-regular fa-calendar-days me-1"></i> Hari ini: <?php echo date('d M Y'); ?></span>
        </div>

        <div class="row mb-5">
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card bg-revenue">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1 opacity-75" style="font-size:0.8rem;">Total Penjualan</h6>
                            <h4 class="fw-bold mb-0">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></h4>
                        </div>
                        <i class="fa-solid fa-wallet stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card bg-orders">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1 opacity-75" style="font-size:0.8rem;">Jumlah Pesanan</h6>
                            <h4 class="fw-bold mb-0"><?php echo $total_pesanan; ?> Transaksi</h4>
                        </div>
                        <i class="fa-solid fa-cart-shopping stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card bg-pending">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1 opacity-75" style="font-size:0.8rem;">Perlu Verifikasi</h6>
                            <h4 class="fw-bold mb-0"><?php echo $total_pending; ?> Pesanan</h4>
                        </div>
                        <i class="fa-solid fa-hourglass-half stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card bg-bestseller">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1 opacity-75" style="font-size:0.8rem;">Produk Terlaris</h6>
                            <h5 class="fw-bold mb-0 text-truncate" style="max-width: 130px;" title="<?php echo htmlspecialchars($nama_terlaris); ?>">
                                <?php echo htmlspecialchars($nama_terlaris); ?>
                            </h5>
                        </div>
                        <i class="fa-solid fa-award stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>

        </div>

        <!-- TABEL PESANAN -->
        <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
            <h4 class="admin-title mb-0"><i class="fa-solid fa-list-check me-2"></i> Daftar Pesanan Masuk</h4>
            <button class="btn btn-sm btn-outline-secondary rounded-pill" onclick="window.location.reload();"><i class="fa-solid fa-rotate-right me-1"></i> Segarkan</button>
        </div>

        <div class="card card-table-container">
            <div class="table-responsive">
                <table class="table table-hover align-middle text-nowrap">
                    <thead>
                        <tr>
                            <th class="text-center">Order ID</th>
                            <th>Info Pelanggan</th>
                            <th>Detail Pesanan</th>
                            <th>Total Tagihan</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi Status</th>                           
                            <th class="text-center">Pengambilan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = $koneksi->query("SELECT * FROM pesanan_header ORDER BY id DESC");
                        
                        if ($query->num_rows > 0) {
                            while ($row = $query->fetch_assoc()) {
                                $status = strtolower(trim($row['status']));
                                
                                $pengambilan = strtolower(trim((string)($row['pengambilan'] ?? '')));
                                if ($status == 'pending') {
                                    $badge = '<span class="badge badge-custom bg-warning text-dark rounded-pill"><i class="fa-solid fa-clock me-1"></i> Menunggu Verifikasi</span>';
                                } elseif ($status == 'diproses') {
                                    if ($pengambilan === 'dikirim') {
                                        $badge = '<span class="badge badge-custom bg-info text-dark rounded-pill"><i class="fa-solid fa-truck-fast me-1"></i> Sedang Dikirim</span>';
                                    } elseif ($pengambilan === 'diambil') {
                                        $badge = '<span class="badge badge-custom bg-primary rounded-pill"><i class="fa-solid fa-hand-holding-hand me-1"></i> Sudah Diserahkan</span>';
                                    } else {
                                        $badge = '<span class="badge badge-custom bg-success rounded-pill"><i class="fa-solid fa-gears me-1"></i> Diproses</span>';
                                    }
                                } elseif ($status == 'selesai') {
                                    $badge = '<span class="badge badge-custom bg-success rounded-pill"><i class="fa-solid fa-circle-check me-1"></i> Selesai</span>';
                                } elseif ($status == 'dibatalkan') {
                                    $badge = '<span class="badge badge-custom bg-danger rounded-pill"><i class="fa-solid fa-times-circle me-1"></i> Batal</span>';
                                } else {
                                    $badge = '<span class="badge badge-custom bg-secondary rounded-pill">' . htmlspecialchars(ucwords(str_replace('_', ' ', $status))) . '</span>';
                                }
                        ?>
                                <tr>
                                    <td class="text-center fw-bold" style="color: #561c24;">#<?php echo str_pad($row['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><i class="fa-regular fa-user text-secondary me-1"></i> <?php echo htmlspecialchars($row['nama']); ?></div>
                                        <div class="text-muted small"><i class="fa-regular fa-calendar me-1"></i> <?php echo date('d M Y, H:i', strtotime($row['tanggal'])); ?></div>
                                        <div class="text-muted small mt-1">
                                            <span class="badge bg-light text-dark border"><i class="fa-solid fa-money-bill-wave text-success me-1"></i> <?php echo strtoupper(htmlspecialchars($row['pembayaran'])); ?></span>
                                            <?php $metodeAmbil = $row['metode_pengambilan'] ?? 'pickup'; ?>
                                            <?php if ($metodeAmbil === 'delivery'): ?>
                                                <span class="badge bg-info text-dark ms-1"><i class="fa-solid fa-truck-fast me-1"></i> Delivery</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark ms-1"><i class="fa-solid fa-store me-1"></i> Pickup</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($metodeAmbil === 'delivery'): ?>
                                            <div class="text-muted small mt-1 text-wrap" style="max-width: 240px;">
                                                <i class="fa-solid fa-location-dot text-danger me-1"></i><?php echo h(format_alamat_lengkap($row['alamat_tujuan'] ?? '', $row['kota_tujuan'] ?? '', $row['provinsi_tujuan'] ?? '')); ?>
                                            </div>
                                        <?php elseif (!empty($row['waktu_pickup'])): ?>
                                            <div class="text-muted small mt-1">
                                                <i class="fa-regular fa-clock me-1"></i><?php echo h($row['waktu_pickup']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="order-items-box d-inline-block">
                                            <?php
                                            $detail = $koneksi->query("
                                                SELECT p.nama, pd.jumlah 
                                                FROM pesanan_detail pd 
                                                JOIN produk p ON pd.produk_id = p.id 
                                                WHERE pd.id_pesanan = '".$row['id']."'
                                            ");
                                            while ($d = $detail->fetch_assoc()) {
                                                echo "<div class='mb-1 text-dark'>• ".$d['nama']." <span class='badge bg-secondary ms-1'>x".$d['jumlah']."</span></div>";
                                            }
                                            ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-danger fs-6">Rp <?php echo number_format($row['total'], 0, ',', '.'); ?></div>
                                        <a href="lihat_bukti.php?file=<?php echo $row['bukti']; ?>" target="_blank" class="text-decoration-none small text-primary fw-medium mt-1 d-inline-block">
                                            <i class="fa-solid fa-paperclip"></i> Cek Bukti Pembayaran
                                        </a>
                                    </td>
                                    <td class="text-center"><?php echo $badge; ?></td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center">
                                        <?php if ($status == 'diproses' && $pengambilan === '') { ?>
                                            <form method="post" action="batal_pesanan.php" onsubmit="return confirm('Batalkan pesanan ini?');
                                        "><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>"><button class="btn btn-outline-danger btn-action rounded-pill"><i class="fa-solid fa-xmark"></i> Batal</button></form>
                                        <?php } elseif ($status == 'pending') { ?>
                                            <form method="post" action="verifikasi_pesanan.php" onsubmit="return confirm('Verifikasi pesanan ini?');"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>"><button class="btn btn-success btn-action rounded-pill shadow-sm"><i class="fa-solid fa-check"></i> Verifikasi</button></form>
                                            <form method="post" action="batal_pesanan.php" onsubmit="return confirm('Batalkan pesanan ini?');"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>"><button class="btn btn-outline-danger btn-action rounded-pill"><i class="fa-solid fa-xmark"></i></button></form>
                                        <?php } ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($status == 'diproses') { ?>
                                            <?php 
                                            if ($pengambilan == 'diambil' || $pengambilan == 'dikirim') { ?>
                                                <span class="text-success fw-bold small"><i class="fa-solid fa-check-double"></i> <?php echo $metodeAmbil === 'delivery' ? 'Dikirim' : 'Diambil'; ?></span>
                                            <?php } else { ?>
                                                <form method="post" action="ambil_pesanan.php" onsubmit="return confirm('<?php echo $metodeAmbil === 'delivery' ? 'Tandai pesanan ini sudah dikirim?' : 'Tandai pesanan ini sudah diambil?'; ?>');"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>"><button class="btn btn-primary btn-action rounded-pill shadow-sm"><i class="fa-solid <?php echo $metodeAmbil === 'delivery' ? 'fa-truck-fast' : 'fa-hand-holding-hand'; ?> me-1"></i> <?php echo $metodeAmbil === 'delivery' ? 'Kirim' : 'Serahkan'; ?></button></form>
                                            <?php } ?>
                                        <?php } elseif ($status == 'selesai') { ?>
                                            <span class="text-success fw-bold small">
                                                <i class="fa-solid fa-check-double"></i>
                                                <?php echo $metodeAmbil === 'delivery' ? 'Diterima' : 'Diambil · Selesai'; ?>
                                            </span>
                                        <?php } else { ?>
                                            <span class="text-muted small">-</span>
                                        <?php } ?>
                                    </td>
                                </tr>
                        <?php
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center py-5 text-muted'><i class='fa-solid fa-folder-open fs-1 d-block mb-3 opacity-50'></i>Belum ada pesanan masuk.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="pb-5"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
</body>
</html>