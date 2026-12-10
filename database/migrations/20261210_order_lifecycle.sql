-- Jalankan sekali pada database lama sebelum menggunakan alur transaksi baru.

ALTER TABLE `pesanan_header`
  ADD COLUMN `tanggal_verifikasi` datetime DEFAULT NULL AFTER `tanggal`,
  ADD COLUMN `tanggal_penyerahan` datetime DEFAULT NULL AFTER `tanggal_verifikasi`,
  ADD COLUMN `tanggal_selesai` datetime DEFAULT NULL AFTER `tanggal_penyerahan`;

UPDATE `pesanan_header`
SET `status` = 'diproses',
    `tanggal_verifikasi` = COALESCE(`tanggal_verifikasi`, `tanggal`)
WHERE LOWER(TRIM(`status`)) = 'lunas';

SET @old_scheduler = @@GLOBAL.event_scheduler;
SET GLOBAL event_scheduler = ON;

CREATE EVENT IF NOT EXISTS `ev_auto_selesaikan_pesanan`
ON SCHEDULE EVERY 1 HOUR
STARTS CURRENT_TIMESTAMP
DO
  UPDATE `pesanan_header`
  SET `status` = 'selesai',
      `pengambilan` = 'selesai',
      `tanggal_selesai` = COALESCE(`tanggal_selesai`, NOW())
  WHERE `status` = 'diproses'
    AND `pengambilan` IN ('dikirim', 'diambil')
    AND `tanggal_penyerahan` IS NOT NULL
    AND `tanggal_penyerahan` <= NOW() - INTERVAL 3 DAY;
