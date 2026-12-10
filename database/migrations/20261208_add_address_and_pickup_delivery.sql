-- Menambahkan kolom provinsi & kota pada users serta metode_pengambilan (pickup/delivery), waktu_pickup, dan alamat tujuan pada pesanan_header.
ALTER TABLE `users`
  ADD COLUMN `provinsi` varchar(100) DEFAULT NULL AFTER `alamat`,
  ADD COLUMN `kota` varchar(100) DEFAULT NULL AFTER `provinsi`;

ALTER TABLE `pesanan_header`
  ADD COLUMN `metode_pengambilan` enum('pickup','delivery') NOT NULL DEFAULT 'pickup' AFTER `pembayaran`,
  ADD COLUMN `waktu_pickup` varchar(50) DEFAULT NULL AFTER `metode_pengambilan`,
  ADD COLUMN `provinsi_tujuan` varchar(100) DEFAULT NULL AFTER `waktu_pickup`,
  ADD COLUMN `kota_tujuan` varchar(100) DEFAULT NULL AFTER `provinsi_tujuan`,
  ADD COLUMN `alamat_tujuan` text DEFAULT NULL AFTER `kota_tujuan`;
