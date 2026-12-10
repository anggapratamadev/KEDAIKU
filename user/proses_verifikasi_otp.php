<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
include '../koneksi.php';

if (isset($_POST['otp']) && isset($_SESSION['email_reset'])) {
    require_valid_csrf();
    $otp = trim($_POST['otp']);
    $email = $_SESSION['email_reset'];

    $stmt = $koneksi->prepare("SELECT otp_expiry FROM users WHERE email = ? AND otp_code = ?");
    $stmt->bind_param("ss", $email, $otp);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;

    if ($user && strtotime($user['otp_expiry']) > time()) {
        // OTP Benar dan Belum Expired
        header("Location: reset_password.php");
        exit;
    } else {
        echo "<script>alert('Kode OTP salah atau sudah kadaluarsa!'); window.location='verifikasi_otp.php';</script>";
        exit;
    }
} else {
    header("Location: lupa_password.php");
    exit;
}
?>
