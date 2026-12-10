<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/staff_login_view.php';
require_once __DIR__ . '/../koneksi.php';

handle_staff_login($koneksi, [
    'role' => 'admin',
    'home_url' => 'admin.php',
    'page_title' => 'Login Admin',
    'badge' => 'Portal Admin',
    'heading' => 'Admin Kedaiku',
    'subtitle' => 'Masuk untuk mengelola pesanan, produk, dan operasional kedai',
    'button_label' => 'Masuk ke Dashboard Admin',
]);
