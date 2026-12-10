<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
include '../koneksi.php';

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'user') {
    header("Location: login.php");
    exit;
}

if (isset($_POST['old_password'])) {
    require_valid_csrf();
    $username = $_SESSION['username'];
    $old_pass = $_POST['old_password'];
    $new_pass = $_POST['new_password'];
    $conf_pass = $_POST['confirm_password'];

    $stmt = $koneksi->prepare("SELECT password FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    // Verifikasi password lama menggunakan password_verify
    if ($user && password_verify($old_pass, $user['password'])) {
        if ($new_pass === $conf_pass) {
            $hash_baru = password_hash($new_pass, PASSWORD_DEFAULT);
            $update = $koneksi->prepare("UPDATE users SET password = ? WHERE username = ?");
            $update->bind_param("ss", $hash_baru, $username);
            $update->execute();
            header("Location: profil.php?status=pass_success");
            exit;
        } else {
            header("Location: profil.php?status=pass_mismatch");
            exit;
        }
    } else {
        header("Location: profil.php?status=old_wrong");
        exit;
    }
} else {
    header("Location: profil.php");
    exit;
}
?>
