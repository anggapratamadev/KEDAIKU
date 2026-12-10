ALTER TABLE `jadwal_karyawan`
  ADD INDEX `jadwal_tanggal_karyawan_idx` (`tanggal`, `karyawan_id`);

-- Requires MySQL event_scheduler=ON; enabled in the current Laragon database.
SET @old_session_time_zone = @@SESSION.time_zone;
SET time_zone = 'SYSTEM';

CREATE EVENT IF NOT EXISTS `ev_auto_alpa_karyawan`
  ON SCHEDULE EVERY 1 MINUTE
  STARTS CURRENT_TIMESTAMP + INTERVAL 1 MINUTE
  ON COMPLETION PRESERVE
  ENABLE
  DO
    INSERT INTO `absensi_karyawan` (`karyawan_id`, `tanggal`, `status`, `catatan`)
    SELECT jadwal.`karyawan_id`,
           jadwal.`tanggal`,
           'alpa',
           'Otomatis: tidak ada absensi sampai shift terakhir berakhir.'
    FROM (
      SELECT `karyawan_id`, `tanggal`, MAX(`jam_selesai`) AS `jam_selesai`
      FROM `jadwal_karyawan`
      WHERE `tanggal` = CURRENT_DATE()
      GROUP BY `karyawan_id`, `tanggal`
    ) AS jadwal
    LEFT JOIN `absensi_karyawan` AS absensi
      ON absensi.`karyawan_id` = jadwal.`karyawan_id`
     AND absensi.`tanggal` = jadwal.`tanggal`
    WHERE jadwal.`jam_selesai` <= CURRENT_TIME()
      AND (
        absensi.`id` IS NULL
        OR (
          absensi.`jam_masuk` IS NULL
          AND absensi.`status` NOT IN ('izin', 'sakit', 'alpa')
        )
      )
    ON DUPLICATE KEY UPDATE
      `catatan` = IF(
        `absensi_karyawan`.`jam_masuk` IS NULL
          AND `absensi_karyawan`.`status` NOT IN ('izin', 'sakit', 'alpa'),
        VALUES(`catatan`),
        `absensi_karyawan`.`catatan`
      ),
      `status` = IF(
        `absensi_karyawan`.`jam_masuk` IS NULL
          AND `absensi_karyawan`.`status` NOT IN ('izin', 'sakit', 'alpa'),
        'alpa',
        `absensi_karyawan`.`status`
      );

SET time_zone = @old_session_time_zone;
