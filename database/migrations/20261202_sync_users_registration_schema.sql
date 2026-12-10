-- Run once on existing databases whose users table predates the current schema.
-- Existing account data is preserved; email is nullable for existing users.
ALTER TABLE `users`
  ADD COLUMN `email` varchar(100) DEFAULT NULL AFTER `username`,
  ADD COLUMN `nama_lengkap` varchar(100) DEFAULT NULL AFTER `role`,
  ADD COLUMN `telp` varchar(30) DEFAULT NULL AFTER `nama_lengkap`,
  ADD COLUMN `alamat` text DEFAULT NULL AFTER `telp`,
  ADD COLUMN `jenis_kelamin` varchar(20) DEFAULT NULL AFTER `alamat`,
  ADD COLUMN `otp_code` varchar(10) DEFAULT NULL AFTER `foto`,
  ADD COLUMN `otp_expiry` datetime DEFAULT NULL AFTER `otp_code`,
  ADD UNIQUE KEY `users_email_unique` (`email`);
