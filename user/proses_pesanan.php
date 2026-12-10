<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/wilayah.php';
require_once __DIR__ . '/../koneksi.php';

$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId < 1 || ($_SESSION['role'] ?? '') !== 'user') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $products = $_POST['produk_id'] ?? [];
    $quantities = $_POST['jumlah'] ?? [];
    if (!is_array($products) || !is_array($quantities) || !$products) {
        header('Location: produk.php');
        exit;
    }

    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pembayaran = $_POST['pembayaran'] ?? '';
    $metodePengambilan = $_POST['metode_pengambilan'] ?? 'pickup';
    $waktuPickup = null;
    $provinsiTujuan = null;
    $kotaTujuan = null;
    $alamatTujuan = null;

    if ($nama === '' || mb_strlen($nama) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($pembayaran, ['Transfer Bank', 'QRIS'], true)) {
        http_response_code(422);
        exit('Data pemesan atau metode pembayaran tidak valid.');
    }

    if (!in_array($metodePengambilan, ['pickup', 'delivery'], true)) {
        http_response_code(422);
        exit('Metode pengambilan pesanan tidak valid.');
    }

    if ($metodePengambilan === 'pickup') {
        $waktuInput = trim((string)($_POST['waktu_pickup'] ?? ''));
        $waktuPickup = $waktuInput !== '' ? mb_substr($waktuInput, 0, 50) : 'Ambil Langsung / Segera';
    } else {
        $provinsiTujuan = trim((string)($_POST['provinsi_tujuan'] ?? ''));
        $kotaTujuan = trim((string)($_POST['kota_tujuan'] ?? ''));
        $alamatTujuan = trim((string)($_POST['alamat_tujuan'] ?? ''));
        if (!is_valid_wilayah($provinsiTujuan, $kotaTujuan) || $alamatTujuan === '' || mb_strlen($alamatTujuan) > 500) {
            http_response_code(422);
            exit('Alamat pengiriman (provinsi, kota/kabupaten, dan detail alamat) tidak valid.');
        }
    }

    $fileUpload = $pembayaran === 'QRIS' ? ($_FILES['bukti_qris'] ?? null) : ($_FILES['bukti_transfer'] ?? null);
    if (!$fileUpload || $fileUpload['error'] !== UPLOAD_ERR_OK || $fileUpload['size'] > 5 * 1024 * 1024) {
        http_response_code(422);
        exit('Bukti pembayaran wajib diunggah (maksimal 5 MB).');
    }
    $ext = strtolower(pathinfo($fileUpload['name'], PATHINFO_EXTENSION));
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($fileUpload['tmp_name']);
    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    if (!isset($allowed[$ext]) || $allowed[$ext] !== $mime) {
        http_response_code(422);
        exit('Format bukti pembayaran harus JPG, PNG, atau WEBP.');
    }
    $uploadDir = __DIR__ . '/../assets/gambar/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        http_response_code(500);
        exit('Penyimpanan bukti pembayaran tidak tersedia.');
    }
    $buktiName = 'BUKTI_' . bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($fileUpload['tmp_name'], $uploadDir . $buktiName)) {
        http_response_code(500);
        exit('Bukti pembayaran gagal disimpan.');
    }

    $items = [];
    foreach ($products as $rawId) {
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $qty = $id ? filter_var($quantities[$id] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]) : false;
        if ($id === false || $qty === false) {
            @unlink($uploadDir . $buktiName);
            http_response_code(422);
            exit('Jumlah produk tidak valid.');
        }
        $items[$id] = ($items[$id] ?? 0) + $qty;
        if ($items[$id] > 100) {
            @unlink($uploadDir . $buktiName);
            http_response_code(422);
            exit('Maksimal 100 unit per produk.');
        }
    }

    try {
        $koneksi->begin_transaction();
        $total = 0;
        $orderItems = [];
        $select = $koneksi->prepare('SELECT id, harga, stok FROM produk WHERE id = ? FOR UPDATE');
        foreach ($items as $productId => $qty) {
            $select->bind_param('i', $productId);
            $select->execute();
            $product = $select->get_result()->fetch_assoc();
            if (!$product || (int)$product['stok'] < $qty) {
                throw new RuntimeException('Stok tidak mencukupi.');
            }
            $subtotal = (int)$product['harga'] * $qty;
            $total += $subtotal;
            $orderItems[] = [(int)$product['id'], $qty, (int)$product['harga'], $subtotal];
        }
        $select->close();
        $insertHeader = $koneksi->prepare("INSERT INTO pesanan_header (user_id, nama, email, pembayaran, metode_pengambilan, waktu_pickup, provinsi_tujuan, kota_tujuan, alamat_tujuan, tanggal, total, status, bukti) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, 'pending', ?)");
        $insertHeader->bind_param('issssssssis', $userId, $nama, $email, $pembayaran, $metodePengambilan, $waktuPickup, $provinsiTujuan, $kotaTujuan, $alamatTujuan, $total, $buktiName);
        $insertHeader->execute();
        $orderId = (int)$insertHeader->insert_id;
        $insertHeader->close();

        $insertDetail = $koneksi->prepare('INSERT INTO pesanan_detail (id_pesanan, produk_id, jumlah, harga, subtotal) VALUES (?, ?, ?, ?, ?)');
        $reduceStock = $koneksi->prepare('UPDATE produk SET stok = stok - ? WHERE id = ? AND stok >= ?');
        foreach ($orderItems as [$productId, $qty, $price, $subtotal]) {
            $insertDetail->bind_param('iiiii', $orderId, $productId, $qty, $price, $subtotal);
            $insertDetail->execute();
            $reduceStock->bind_param('iii', $qty, $productId, $qty);
            $reduceStock->execute();
            if ($reduceStock->affected_rows !== 1) {
                throw new RuntimeException('Stok berubah saat checkout.');
            }
        }
        $insertDetail->close();
        $reduceStock->close();
        $koneksi->commit();
        header('Location: proses_pesanan.php?id=' . $orderId);
        exit;
    } catch (Throwable $e) {
        $koneksi->rollback();
        @unlink($uploadDir . $buktiName);
        error_log('Checkout gagal: ' . $e->getMessage());
        http_response_code(422);
        exit('Pesanan gagal disimpan. Periksa ketersediaan stok lalu coba kembali.');
    }
}

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$orderId) {
    header('Location: produk.php');
    exit;
}
$stmt = $koneksi->prepare('SELECT nama, status, metode_pengambilan, waktu_pickup, provinsi_tujuan, kota_tujuan, alamat_tujuan FROM pesanan_header WHERE id = ? AND user_id = ?');
$stmt->bind_param('ii', $orderId, $userId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan.');
}
$id_pesanan = $orderId;
$nama = $order['nama'];
$status = strtolower(trim($order['status']));
$metodePengambilan = $order['metode_pengambilan'] ?? 'pickup';
$waktuPickup = $order['waktu_pickup'] ?? '';
$alamatTujuanLengkap = format_alamat_lengkap($order['alamat_tujuan'] ?? '', $order['kota_tujuan'] ?? '', $order['provinsi_tujuan'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Pesanan Berhasil - Kedaiku</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        body {
            background: #c7b7a3; 
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
        }

        .success-card {
            background: #ffffff;
            border: none;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .success-icon {
            font-size: 80px;
            color: #198754;
            animation: bounceIn 1s;
        }

        @keyframes bounceIn {
            0% { transform: scale(0.3); opacity: 0; }
            50% { transform: scale(1.05); opacity: 1; }
            70% { transform: scale(0.9); }
            100% { transform: scale(1); }
        }

        .btn-print {
            background: #561c24;
            color: white;
            border: none;
            transition: 0.3s;
        }

        .btn-print:hover {
            background: #6d2932;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(86, 28, 36, 0.3);
        }

        .pick-up-box {
            background: #fdf5e6;
            border-left: 5px solid #561c24;
            border-radius: 10px;
        }

        h2 { font-family: 'Playfair Display', serif; color: #561c24; }
    </style>
</head>

<body class="d-flex flex-column min-vh-100">

    <?php include '../layout/header.php'; ?>

    <div class="container my-auto py-5">
        <div class="row justify-content-center">
            <div class="col-md-7">
                <div class="card success-card p-5 text-center">
                    <div class="success-icon mb-4">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    
                    <h2 class="fw-bold mb-2 text-uppercase">Pesanan Berhasil!</h2>
                    <p class="text-muted mb-4 fs-5">Terima kasih, <strong><?php echo htmlspecialchars($nama); ?></strong>. Pesanan Anda telah tercatat dalam sistem kami.</p>

                    <div class="pick-up-box p-3 mb-4 text-start">
                        <?php if ($metodePengambilan === 'delivery'): ?>
                            <h6 class="fw-bold text-dark mb-1"><i class="fa-solid fa-truck-fast me-2"></i> Pengiriman (Delivery):</h6>
                            <p class="small mb-0 text-dark">
                                Pesanan Anda akan dikirim ke alamat: <strong><?php echo h($alamatTujuanLengkap); ?></strong> setelah pembayaran diverifikasi oleh Admin.
                            </p>
                        <?php else: ?>
                            <h6 class="fw-bold text-dark mb-1"><i class="fa-solid fa-location-dot me-2"></i> Langkah Selanjutnya (Pickup):</h6>
                            <p class="small mb-0 text-dark">
                                Silakan datang ke toko kami di <strong>Jl. Bulurejo Jalan 12 Tuban</strong>
                                <?php if ($waktuPickup !== ''): ?>
                                    (jadwal pickup: <strong><?php echo h($waktuPickup); ?></strong>)
                                <?php endif; ?>
                                untuk mengambil pesanan Anda dengan menunjukkan Nota Digital yang bisa Anda unduh di bawah ini.
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="d-grid gap-3">

                    <?php if (in_array($status, ['diproses', 'dikirim', 'diambil', 'selesai', 'lunas'], true)) { ?>

                        <a href="cetak_pdf.php?id=<?php echo $id_pesanan; ?>" 
                        target="_blank" 
                        class="btn btn-print btn-lg fw-bold py-3 rounded-pill">
                            <i class="fa-solid fa-file-pdf me-2"></i> Download Nota Digital (PDF)
                        </a>

                    <?php } else { ?>

                        <div class="btn btn-secondary btn-lg rounded-pill fw-bold py-3 disabled">
                            ⏳ Menunggu Verifikasi Admin untuk Cetak Nota
                        </div>

                    <?php } ?>

                        <a href="index.php" class="btn btn-outline-secondary btn-lg rounded-pill">
                            <i class="fa-solid fa-house me-2"></i> Kembali ke Beranda
                        </a>

                    </div>
                </div>
                
                <p class="text-center mt-4 text-dark opacity-75 small">
                    Butuh bantuan? Hubungi WhatsApp kami di 0812-xxxx-xxxx
                </p>
            </div>
        </div>
    </div>

    <?php include '../layout/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
