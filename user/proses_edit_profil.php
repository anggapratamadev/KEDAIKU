<?php
session_start();
require_once __DIR__ . '/../includes/security.php';
include '../koneksi.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username_lama = $_SESSION['username'];
    $username_baru = trim($_POST['username'] ?? '');
    $telp = trim($_POST['telp'] ?? '');
    
    // Ambil data lama untuk foto
    $stmt = $koneksi->prepare("SELECT foto FROM users WHERE username = ?");
    $stmt->bind_param("s", $username_lama);
    $stmt->execute();
    $data_lama = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $nama_foto = $data_lama['foto'] ?? 'default.png';

    // Cek jika ada upload foto baru
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['foto']['tmp_name']);
        finfo_close($finfo);

        if (in_array($ext, $allowed) && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'])) {
            $nama_foto = time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
            $uploadDir = "../assets/foto/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $nama_foto);
        }
    }

    $stmtUp = $koneksi->prepare("UPDATE users SET username = ?, telp = ?, foto = ? WHERE username = ?");
    $stmtUp->bind_param("ssss", $username_baru, $telp, $nama_foto, $username_lama);
    
    if ($stmtUp->execute()) {
        $_SESSION['username'] = $username_baru;
        header("Location: profil.php?status=success");
        exit();
    } else {
        header("Location: profil.php?status=error");
        exit();
    }
} else {
    header("Location: profil.php");
    exit();
}
