<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../koneksi.php';
if (($_SESSION['role'] ?? '') !== 'admin' || empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Metode tidak diizinkan.'); }
require_valid_csrf();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) { http_response_code(400); exit('ID pesanan tidak valid.'); }
try {
    $koneksi->begin_transaction();
    $check = $koneksi->prepare('SELECT status FROM pesanan_header WHERE id = ? FOR UPDATE');
    $check->bind_param('i', $id); $check->execute(); $order = $check->get_result()->fetch_assoc(); $check->close();
    if (!$order || strtolower($order['status']) !== 'pending') {
        throw new RuntimeException('Status pesanan tidak dapat diverifikasi.');
    }
    $update = $koneksi->prepare("UPDATE pesanan_header SET status = 'diproses', tanggal_verifikasi = NOW() WHERE id = ?");
    $update->bind_param('i', $id);
    $update->execute();
    $update->close();
    $koneksi->commit();
    header('Location: admin.php?pesan=verifikasi'); exit;
} catch (Throwable $e) { $koneksi->rollback(); error_log('Verifikasi pesanan gagal: '.$e->getMessage()); http_response_code(422); exit('Pesanan tidak dapat diverifikasi. Periksa status dan ketersediaan stok.'); }
