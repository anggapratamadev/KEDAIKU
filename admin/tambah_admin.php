<?php
session_start();
if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'owner') {
    header('Location: ../user/login.php');
    exit;
}
header('Location: ../owner/akun_admin.php');
exit;
