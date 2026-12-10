-- Pickup selesai saat diserahkan; delivery tetap menunggu konfirmasi hingga 3 hari.
ALTER EVENT `ev_auto_selesaikan_pesanan`
ON SCHEDULE EVERY 1 HOUR
STARTS CURRENT_TIMESTAMP
DO
  UPDATE `pesanan_header`
  SET `status` = 'selesai',
      `pengambilan` = 'selesai',
      `tanggal_selesai` = COALESCE(`tanggal_selesai`, NOW())
  WHERE `status` = 'diproses'
    AND (
      `pengambilan` = 'diambil'
      OR (
        `pengambilan` = 'dikirim'
        AND `tanggal_penyerahan` IS NOT NULL
        AND `tanggal_penyerahan` <= NOW() - INTERVAL 3 DAY
      )
    );
