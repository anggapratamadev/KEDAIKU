<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../assets/vendor/PHPMailer/src/Exception.php';
require '../assets/vendor/PHPMailer/src/PHPMailer.php';
require '../assets/vendor/PHPMailer/src/SMTP.php';
include '../koneksi.php';
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';

$mailConfig = file_exists(__DIR__ . '/../config_mail.php')
    ? require __DIR__ . '/../config_mail.php'
    : [
        'smtp_host'   => 'smtp.gmail.com',
        'smtp_user'   => '',
        'smtp_pass'   => '',
        'smtp_port'   => 587,
        'smtp_secure' => 'tls',
        'from_email'  => 'no-reply@kedaiku.com',
        'from_name'   => 'Kedaiku Coffee Shop',
    ];

if (isset($_POST['email'])) {
    require_valid_csrf();
    $email = trim($_POST['email']);

    $stmt = $koneksi->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $cek = $stmt->get_result();

    if ($cek && $cek->num_rows > 0) {
        $otp = (string) rand(100000, 999999);
        $expiry = date("Y-m-d H:i:s", strtotime("+5 minutes"));
        
        // Simpan OTP ke Database dengan prepared statement
        $updateStmt = $koneksi->prepare("UPDATE users SET otp_code = ?, otp_expiry = ? WHERE email = ?");
        $updateStmt->bind_param("sss", $otp, $expiry, $email);
        $updateStmt->execute();
        $_SESSION['email_reset'] = $email;

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $mailConfig['smtp_host'] ?? 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $mailConfig['smtp_user'] ?? '';
            $mail->Password = $mailConfig['smtp_pass'] ?? '';
            $mail->SMTPSecure = $mailConfig['smtp_secure'] ?? 'tls';
            $mail->Port = (int) ($mailConfig['smtp_port'] ?? 587);

            $mail->setFrom($mailConfig['from_email'] ?? 'no-reply@kedaiku.com', $mailConfig['from_name'] ?? 'Kedaiku Coffee Shop');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'Kode OTP Lupa Password - Kedaiku';
            $mail->Body    = "<h3>Halo!</h3><p>Kode OTP Anda adalah: <b style='font-size:24px;'>$otp</b></p><p>Kode ini berlaku selama 5 menit. Jangan berikan kode ini kepada siapapun.</p>";

            $mail->send();
            header("Location: verifikasi_otp.php");
            exit;
        } catch (Exception $e) {
            echo "Gagal kirim email. Error: " . htmlspecialchars($mail->ErrorInfo);
        }
    } else {
        echo "<script>alert('Email tidak ditemukan!'); window.location='lupa_password.php';</script>";
        exit;
    }
}
?>
