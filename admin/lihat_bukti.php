<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$file = isset($_GET['file']) ? basename(trim($_GET['file'])) : '';
$baseDir = realpath(__DIR__ . '/../assets/gambar');
$targetPath = $baseDir . DIRECTORY_SEPARATOR . $file;
$realTargetPath = realpath($targetPath);

$isValid = false;
if (!empty($file) && $realTargetPath && $baseDir && str_starts_with($realTargetPath, $baseDir) && file_exists($realTargetPath)) {
    $isValid = true;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lihat Bukti Pembayaran - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin-owner-ui.css?v=8">
</head>
<body class="bg-light">

<div class="d-flex justify-content-center align-items-center" style="min-height: 100vh;">

    <div class="text-center p-4">

        <?php if ($isValid): ?>
            <img src="../assets/gambar/<?php echo htmlspecialchars($file); ?>" 
                 alt="Bukti Transfer"
                 class="img-fluid rounded shadow"
                 style="max-width: 700px; width: 100%;">
        <?php else: ?>
            <div class="alert alert-warning shadow-sm">
                <h5 class="fw-bold mb-1">Bukti Pembayaran Tidak Ditemukan</h5>
                <p class="mb-0 text-muted small">File bukti pembayaran tidak tersedia, belum diunggah, atau pesanan menggunakan pembayaran Tunai/Kasir.</p>
            </div>
        <?php endif; ?>

        <div class="mt-4">
            <a href="admin.php" class="btn btn-dark px-4">
                ← Kembali ke Dashboard
            </a>
        </div>

    </div>

</div>

</body>
</html>
