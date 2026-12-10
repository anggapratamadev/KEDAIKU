<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'owner') {
    header('Location: dashboard.php');
    exit;
}
header('Location: login.php');
exit;
