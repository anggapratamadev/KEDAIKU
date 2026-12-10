<?php
declare(strict_types=1);

/**
 * Selesaikan pesanan yang sudah dikirim/diserahkan lebih dari 3 hari
 * apabila pengguna tidak mengonfirmasi penerimaan.
 */
function auto_selesaikan_pesanan(mysqli $koneksi): int
{
    $sql = "UPDATE pesanan_header
            SET status = 'selesai',
                pengambilan = 'selesai',
                tanggal_selesai = COALESCE(tanggal_selesai, NOW())
            WHERE status = 'diproses'
              AND (
                  pengambilan = 'diambil'
                  OR (
                      pengambilan = 'dikirim'
                      AND tanggal_penyerahan IS NOT NULL
                      AND tanggal_penyerahan <= NOW() - INTERVAL 3 DAY
                  )
              )";

    try {
        $koneksi->query($sql);
        return $koneksi->affected_rows;
    } catch (mysqli_sql_exception $e) {
        // Migrasi lifecycle belum dijalankan pada database lama.
        error_log('Penyelesaian pesanan otomatis belum tersedia: ' . $e->getMessage());
        return 0;
    }
}
