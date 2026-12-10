<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/staff_login_view.php';
require_once __DIR__ . '/../koneksi.php';

handle_staff_login($koneksi, [
    'role' => 'owner',
    'home_url' => 'dashboard.php',
    'page_title' => 'Login Owner',
    'badge' => 'Portal Owner',
    'heading' => 'Owner Kedaiku',
    'subtitle' => 'Masuk untuk mengakses laporan keuangan, gudang, dan karyawan',
    'button_label' => 'Masuk ke Dashboard Owner',
]);
