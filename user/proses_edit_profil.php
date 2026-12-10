<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/wilayah.php';
include '../koneksi.php';

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'user') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $usernameBaru = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telp = trim($_POST['telp'] ?? '');
    $provinsi = trim($_POST['provinsi'] ?? '');
    $kota = trim($_POST['kota'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($usernameBaru === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: profil.php?status=error");
        exit();
    }

    if (($provinsi !== '' || $kota !== '') && !is_valid_wilayah($provinsi, $kota)) {
        header("Location: profil.php?status=invalid_wilayah");
        exit();
    }

    $stmt = $koneksi->prepare("SELECT foto FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $dataLama = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $namaFoto = $dataLama['foto'] ?? 'default.png';

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['foto']['tmp_name']);
        finfo_close($finfo);

        if (in_array($ext, $allowed) && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'])) {
            $namaFoto = time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
            $uploadDir = "../assets/foto/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $namaFoto);
        }
    }

    try {
        $stmtUp = $koneksi->prepare("UPDATE users SET username = ?, email = ?, telp = ?, provinsi = ?, kota = ?, alamat = ?, foto = ? WHERE id = ?");
        $stmtUp->bind_param("sssssssi", $usernameBaru, $email, $telp, $provinsi, $kota, $alamat, $namaFoto, $userId);
        $stmtUp->execute();
        $stmtUp->close();

        $_SESSION['username'] = $usernameBaru;
        $_SESSION['foto'] = $namaFoto;
        header("Location: profil.php?status=success");
        exit();
    } catch (mysqli_sql_exception $e) {
        error_log('Gagal update profil: ' . $e->getMessage());
        header("Location: profil.php?status=error");
        exit();
    }
} else {
    header("Location: profil.php");
    exit();
}
