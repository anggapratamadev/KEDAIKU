<?php

function finalize_missed_shift_attendance(
    mysqli $connection,
    string $rangeStart,
    string $rangeEnd,
    string $today,
    string $currentTime
): void {
    $scheduledShifts = $connection->prepare(
        'SELECT karyawan_id, tanggal, MAX(jam_selesai) AS jam_selesai
         FROM jadwal_karyawan
         WHERE tanggal BETWEEN ? AND ?
         GROUP BY karyawan_id, tanggal'
    );
    $scheduledShifts->bind_param('ss', $rangeStart, $rangeEnd);
    $scheduledShifts->execute();
    $result = $scheduledShifts->get_result();

    $saveAlpa = $connection->prepare(
        "INSERT INTO absensi_karyawan (karyawan_id, tanggal, status, catatan)
         VALUES (?, ?, 'alpa', ?)
         ON DUPLICATE KEY UPDATE
             catatan = IF(jam_masuk IS NULL AND status NOT IN ('izin', 'sakit', 'alpa'), VALUES(catatan), catatan),
             status = IF(jam_masuk IS NULL AND status NOT IN ('izin', 'sakit', 'alpa'), 'alpa', status)"
    );

    while ($shift = $result->fetch_assoc()) {
        $shiftDate = $shift['tanggal'];
        $shiftEnded = $shiftDate < $today
            || ($shiftDate === $today && $shift['jam_selesai'] <= $currentTime);

        if (!$shiftEnded) {
            continue;
        }

        $employeeId = (int)$shift['karyawan_id'];
        $note = 'Otomatis: tidak ada absensi sampai shift terakhir berakhir.';
        $saveAlpa->bind_param('iss', $employeeId, $shiftDate, $note);
        $saveAlpa->execute();
    }
}
