<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'owner') {
    header('Location: ../owner/login.php');
    exit;
}
header('Location: ../owner/akun_admin.php');
exit;
