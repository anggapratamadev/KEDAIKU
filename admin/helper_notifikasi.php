<?php
// helper_notifikasi.php

function kirimNotifikasiStatus($koneksi, $id_user, $id_pesanan, $status) {
    $pesan = "";

    switch ($status) {
        case 'diterima':
        case 'pending':
            $pesan = "Pesanan #$id_pesanan telah **diterima**. Silakan lakukan pembayaran agar pesanan dapat segera diproses.";
            break;

        case 'diverifikasi':
        case 'dibayar':
            $pesan = "Pembayaran untuk Pesanan #$id_pesanan telah **diverifikasi**. Pesanan Anda sedang disiapkan.";
            break;

        case 'diproses':
            $pesan = "Pesanan #$id_pesanan **sedang diproses** dan diracik oleh tim Kedaiku.";
            break;

        case 'selesai':
            $pesan = "Pesanan #$id_pesanan telah **selesai**! Terima kasih telah berbelanja di Kedaiku.";
            break;
            
        case 'dibatalkan':
            $pesan = "Mohon maaf, Pesanan #$id_pesanan telah **dibatalkan**.";
            break;
    }

    if (!empty($pesan)) {
        $pesan_escaped = mysqli_real_escape_string($koneksi, $pesan);
        $sql = "INSERT INTO notifikasi (id_user, id_pesanan, pesan) VALUES ('$id_user', '$id_pesanan', '$pesan_escaped')";
        mysqli_query($koneksi, $sql);
    }
}
?>