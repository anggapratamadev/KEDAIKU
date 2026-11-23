<?php
/**
 * Template Konfigurasi SMTP PHPMailer Kedaiku
 * Salin file ini menjadi config_mail.php dan isi dengan kredensial SMTP Gmail / server Anda.
 */
return [
    'smtp_host'   => 'smtp.gmail.com',
    'smtp_user'   => 'your_email@gmail.com',
    'smtp_pass'   => 'your_gmail_app_password',
    'smtp_port'   => 587,
    'smtp_secure' => 'tls',
    'from_email'  => 'no-reply@kedaiku.com',
    'from_name'   => 'Kedaiku Coffee Shop',
];
