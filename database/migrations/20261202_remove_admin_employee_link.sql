ALTER TABLE `karyawan`
  DROP FOREIGN KEY `karyawan_user_fk`,
  DROP INDEX `karyawan_user_id_unique`,
  DROP COLUMN `user_id`;
