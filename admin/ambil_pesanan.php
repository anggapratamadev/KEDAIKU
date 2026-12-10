<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../koneksi.php';
if (($_SESSION['role'] ?? '') !== 'admin' || empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
require_valid_csrf();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(400);
    exit('ID pesanan tidak valid.');
}

try {
    $koneksi->begin_transaction();
    $check = $koneksi->prepare(
        "SELECT metode_pengambilan
         FROM pesanan_header
         WHERE id = ? AND status = 'diproses'
           AND (pengambilan IS NULL OR pengambilan NOT IN ('diambil', 'dikirim', 'selesai'))
         FOR UPDATE"
    );
    $check->bind_param('i', $id);
    $check->execute();
    $order = $check->get_result()->fetch_assoc();
    $check->close();

    if (!$order) {
        throw new RuntimeException('Pesanan belum diproses atau sudah diserahkan.');
    }

    if (($order['metode_pengambilan'] ?? 'pickup') === 'delivery') {
        $stmt = $koneksi->prepare(
            "UPDATE pesanan_header
             SET pengambilan = 'dikirim', tanggal_penyerahan = NOW()
             WHERE id = ? AND status = 'diproses'"
        );
    } else {
        $stmt = $koneksi->prepare(
            "UPDATE pesanan_header
             SET status = 'selesai',
                 pengambilan = 'selesai',
                 tanggal_penyerahan = NOW(),
                 tanggal_selesai = NOW()
             WHERE id = ? AND status = 'diproses'"
        );
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    if ($stmt->affected_rows !== 1) {
        throw new RuntimeException('Status pesanan berubah sebelum penyerahan.');
    }
    $stmt->close();
    $koneksi->commit();
    header('Location: admin.php?pesan=diserahkan');
    exit;
} catch (Throwable $e) {
    $koneksi->rollback();
    error_log('Penyerahan pesanan gagal: ' . $e->getMessage());
    http_response_code(422);
    exit('Pesanan belum diproses atau sudah dikirim/diserahkan.');
}
