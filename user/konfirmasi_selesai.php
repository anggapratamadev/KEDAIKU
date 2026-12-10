<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'user') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

require_valid_csrf();
$orderId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$userId = (int)($_SESSION['user_id'] ?? 0);

if (!$orderId) {
    http_response_code(400);
    exit('ID pesanan tidak valid.');
}

try {
    $koneksi->begin_transaction();
    $check = $koneksi->prepare(
        "SELECT status, pengambilan
         FROM pesanan_header
         WHERE id = ? AND user_id = ?
         FOR UPDATE"
    );
    $check->bind_param('ii', $orderId, $userId);
    $check->execute();
    $order = $check->get_result()->fetch_assoc();
    $check->close();

    if (
        !$order
        || strtolower((string)$order['status']) !== 'diproses'
        || !in_array(strtolower((string)$order['pengambilan']), ['dikirim', 'diambil'], true)
    ) {
        throw new RuntimeException('Pesanan belum dapat dikonfirmasi selesai.');
    }

    $update = $koneksi->prepare(
        "UPDATE pesanan_header
         SET status = 'selesai',
             pengambilan = 'selesai',
             tanggal_selesai = NOW()
         WHERE id = ? AND user_id = ?"
    );
    $update->bind_param('ii', $orderId, $userId);
    $update->execute();
    $update->close();

    $koneksi->commit();
    header('Location: pesanan.php?pesan=selesai');
    exit;
} catch (Throwable $e) {
    $koneksi->rollback();
    http_response_code(422);
    exit('Pesanan belum dapat dikonfirmasi selesai.');
}
