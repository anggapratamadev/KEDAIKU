<?php
session_start();
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../koneksi.php';
if (($_SESSION['role'] ?? '') !== 'admin' || empty($_SESSION['user_id'])) { header('Location: ../user/login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Metode tidak diizinkan.'); }
require_valid_csrf();
$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id){http_response_code(400);exit('ID pesanan tidak valid.');}
$stmt=$koneksi->prepare("UPDATE pesanan_header SET pengambilan='diambil' WHERE id=? AND status='lunas' AND (pengambilan IS NULL OR pengambilan <> 'diambil')");$stmt->bind_param('i',$id);$stmt->execute();
if($stmt->affected_rows!==1){http_response_code(422);exit('Pesanan belum lunas atau sudah diserahkan.');}
header('Location: admin.php?pesan=diserahkan');exit;
