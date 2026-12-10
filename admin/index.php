<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin') {
    header('Location: admin.php');
    exit;
}
header('Location: login.php');
exit;
