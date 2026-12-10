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
    $check = $koneksi->prepare('SELECT status FROM pesanan_header WHERE id = ? FOR UPDATE'); $check->bind_param('i',$id); $check->execute(); $order=$check->get_result()->fetch_assoc(); $check->close();
    if (!$order || !in_array(strtolower($order['status']), ['pending','diproses'], true)) {
        throw new RuntimeException('Status pesanan tidak dapat dibatalkan.');
    }
    $detail=$koneksi->prepare('SELECT produk_id,jumlah FROM pesanan_detail WHERE id_pesanan=?'); $detail->bind_param('i',$id); $detail->execute(); $rows=$detail->get_result();
    $restore=$koneksi->prepare('UPDATE produk SET stok=stok+? WHERE id=?');
    while($row=$rows->fetch_assoc()){$qty=(int)$row['jumlah'];$pid=(int)$row['produk_id'];$restore->bind_param('ii',$qty,$pid);$restore->execute();}
    $restore->close();$detail->close();
    $update=$koneksi->prepare("UPDATE pesanan_header SET status='dibatalkan', pengambilan=NULL WHERE id=?");$update->bind_param('i',$id);$update->execute();$update->close();
    $koneksi->commit();header('Location: admin.php?pesan=dibatalkan');exit;
} catch(Throwable $e){$koneksi->rollback();error_log('Pembatalan pesanan gagal: '.$e->getMessage());http_response_code(422);exit('Pesanan tidak dapat dibatalkan.');}
