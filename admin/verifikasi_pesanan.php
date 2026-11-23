<?php
session_start();
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../koneksi.php';
if (($_SESSION['role'] ?? '') !== 'admin' || empty($_SESSION['user_id'])) { header('Location: ../user/login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Metode tidak diizinkan.'); }
require_valid_csrf();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) { http_response_code(400); exit('ID pesanan tidak valid.'); }
try {
    $koneksi->begin_transaction();
    $check = $koneksi->prepare('SELECT status FROM pesanan_header WHERE id = ? FOR UPDATE');
    $check->bind_param('i', $id); $check->execute(); $order = $check->get_result()->fetch_assoc(); $check->close();
    if (!$order || !in_array(strtolower($order['status']), ['pending', 'dibatalkan'], true)) throw new RuntimeException('Status pesanan tidak dapat diverifikasi.');
    if (strtolower($order['status']) === 'dibatalkan') {
        $detail = $koneksi->prepare('SELECT produk_id, jumlah FROM pesanan_detail WHERE id_pesanan = ?');
        $detail->bind_param('i', $id); $detail->execute(); $rows = $detail->get_result();
        $restore = $koneksi->prepare('UPDATE produk SET stok = stok - ? WHERE id = ? AND stok >= ?');
        while ($row = $rows->fetch_assoc()) { $qty=(int)$row['jumlah']; $pid=(int)$row['produk_id']; $restore->bind_param('iii',$qty,$pid,$qty); $restore->execute(); if ($restore->affected_rows !== 1) throw new RuntimeException('Stok tidak cukup untuk mengaktifkan pesanan.'); }
        $restore->close(); $detail->close();
    }
    $update = $koneksi->prepare("UPDATE pesanan_header SET status = 'lunas' WHERE id = ?"); $update->bind_param('i',$id); $update->execute(); $update->close();
    $koneksi->commit();
    header('Location: admin.php?pesan=verifikasi'); exit;
} catch (Throwable $e) { $koneksi->rollback(); error_log('Verifikasi pesanan gagal: '.$e->getMessage()); http_response_code(422); exit('Pesanan tidak dapat diverifikasi. Periksa status dan ketersediaan stok.'); }
