<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/attendance.php';
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$clock = $koneksi->query('SELECT CURRENT_DATE() AS tanggal, CURRENT_TIME() AS waktu')->fetch_assoc();
$today = $clock['tanggal'];
$currentTime = substr($clock['waktu'], 0, 8);
$jadwalMingguMulaiDefault = (new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d');
$jadwalMingguAkhirDefault = (new DateTimeImmutable($today))->modify('+7 days')->format('Y-m-d');
$jadwalMingguMulai = $_GET['jadwal_mulai'] ?? $jadwalMingguMulaiDefault;
$jadwalMingguAkhir = $_GET['jadwal_akhir'] ?? $jadwalMingguAkhirDefault;
$namaRaw = $_GET['nama'] ?? '';
$filterNama = is_string($namaRaw) ? trim($namaRaw) : '';
$jadwalMingguError = '';
$parseJadwalMulai = is_string($jadwalMingguMulai) ? DateTime::createFromFormat('!Y-m-d', $jadwalMingguMulai) : false;
$parseJadwalAkhir = is_string($jadwalMingguAkhir) ? DateTime::createFromFormat('!Y-m-d', $jadwalMingguAkhir) : false;
if (
    $parseJadwalMulai === false
    || $parseJadwalMulai->format('Y-m-d') !== $jadwalMingguMulai
    || $parseJadwalAkhir === false
    || $parseJadwalAkhir->format('Y-m-d') !== $jadwalMingguAkhir
    || $jadwalMingguMulai > $jadwalMingguAkhir
) {
    $jadwalMingguMulai = $jadwalMingguMulaiDefault;
    $jadwalMingguAkhir = $jadwalMingguAkhirDefault;
    $jadwalMingguError = 'Rentang tanggal tidak valid. Jadwal 7 hari ke depan ditampilkan.';
}
$timeParts = array_map('intval', explode(':', $currentTime));
$secondsSinceMidnight = ($timeParts[0] * 3600) + ($timeParts[1] * 60) + $timeParts[2];
$pesan = '';
$jenisPesan = 'info';
$statusAbsensi = ['izin', 'sakit', 'alpa'];
$shiftStmt = $koneksi->prepare(
    "SELECT j.karyawan_id, j.jam_mulai, j.jam_selesai
     FROM jadwal_karyawan j
     JOIN karyawan k ON k.id = j.karyawan_id
     WHERE j.tanggal = ? AND k.status = 'aktif'
     ORDER BY j.jam_mulai"
);
$shiftStmt->bind_param('s', $today);
$shiftStmt->execute();
$shiftRows = $shiftStmt->get_result();
$shiftInfo = [];

while ($shift = $shiftRows->fetch_assoc()) {
    $karyawanId = (int)$shift['karyawan_id'];
    if (!isset($shiftInfo[$karyawanId])) {
        $shiftInfo[$karyawanId] = [
            'times' => [],
            'shifts' => [],
            'allowed' => false,
            'next_start' => null,
        ];
    }

    $shiftInfo[$karyawanId]['times'][] = substr($shift['jam_mulai'], 0, 5) . '–' . substr($shift['jam_selesai'], 0, 5);
    $shiftInfo[$karyawanId]['shifts'][] = [
        'start' => $shift['jam_mulai'],
        'end' => $shift['jam_selesai'],
    ];
    if ($shift['jam_mulai'] <= $currentTime && $currentTime < $shift['jam_selesai']) {
        $shiftInfo[$karyawanId]['allowed'] = true;
    } elseif ($shift['jam_mulai'] > $currentTime && $shiftInfo[$karyawanId]['next_start'] === null) {
        $shiftInfo[$karyawanId]['next_start'] = substr($shift['jam_mulai'], 0, 5);
    }
}

foreach ($shiftInfo as &$employeeShift) {
    $employeeShift['display'] = implode(', ', $employeeShift['times']);
    if ($employeeShift['allowed']) {
        $employeeShift['reason'] = '';
    } elseif ($employeeShift['next_start'] !== null) {
        $employeeShift['reason'] = 'Shift belum dimulai. Absensi masuk tersedia mulai pukul ' . $employeeShift['next_start'] . '.';
    } else {
        $employeeShift['reason'] = 'Semua shift hari ini sudah berakhir.';
    }
    unset($employeeShift['times'], $employeeShift['next_start']);
}
unset($employeeShift);
$nextShiftEndSeconds = null;
foreach ($shiftInfo as $employeeShift) {
    foreach ($employeeShift['shifts'] as $scheduledShift) {
        if ($scheduledShift['end'] > $currentTime) {
            $parts = array_map('intval', explode(':', $scheduledShift['end']));
            $endSeconds = ($parts[0] * 3600) + ($parts[1] * 60) + $parts[2];
            if ($nextShiftEndSeconds === null || $endSeconds < $nextShiftEndSeconds) {
                $nextShiftEndSeconds = $endSeconds;
            }
        }
    }
}
$refreshDelaySeconds = $nextShiftEndSeconds === null
    ? 86400 - $secondsSinceMidnight
    : min($nextShiftEndSeconds - $secondsSinceMidnight, 86400 - $secondsSinceMidnight);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $karyawanRaw = $_POST['karyawan_id'] ?? '';
    $karyawanId = is_string($karyawanRaw) && ctype_digit($karyawanRaw) ? (int)$karyawanRaw : 0;
    $aksi = $_POST['aksi'] ?? '';

    if ($karyawanId < 1 || !is_string($aksi)) {
        $pesan = 'Pilih karyawan dan aksi absensi yang valid.';
        $jenisPesan = 'danger';
    } else {
        try {
            $employeeCheck = $koneksi->prepare("SELECT id FROM karyawan WHERE id = ? AND status = 'aktif'");
            $employeeCheck->bind_param('i', $karyawanId);
            $employeeCheck->execute();

            if ($employeeCheck->get_result()->fetch_assoc() === null) {
                $pesan = 'Karyawan tidak ditemukan atau sudah tidak aktif.';
                $jenisPesan = 'danger';
            } elseif ($aksi === 'masuk') {
                $employeeShift = $shiftInfo[$karyawanId] ?? null;
                if ($employeeShift === null) {
                    $pesan = 'Belum ada jadwal shift untuk karyawan ini hari ini.';
                    $jenisPesan = 'warning';
                } elseif (!$employeeShift['allowed']) {
                    $pesan = $employeeShift['reason'];
                    $jenisPesan = 'warning';
                } else {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO absensi_karyawan (karyawan_id, tanggal, status, jam_masuk)
                         VALUES (?, ?, 'hadir', ?)
                         ON DUPLICATE KEY UPDATE
                             status = IF(jam_masuk IS NULL, VALUES(status), status),
                             jam_masuk = IF(jam_masuk IS NULL, VALUES(jam_masuk), jam_masuk)"
                    );
                    $stmt->bind_param('iss', $karyawanId, $today, $currentTime);
                    $stmt->execute();
                    if ($stmt->affected_rows > 0) {
                        $pesan = 'Absen masuk tercatat pukul ' . substr($currentTime, 0, 5) . '.';
                    } else {
                        $pesan = 'Absen masuk sudah tercatat dan tidak dapat diulang.';
                        $jenisPesan = 'warning';
                    }
                }
            } elseif ($aksi === 'pulang') {
                $attendanceCheck = $koneksi->prepare(
                    'SELECT jam_masuk, jam_pulang FROM absensi_karyawan WHERE karyawan_id = ? AND tanggal = ?'
                );
                $attendanceCheck->bind_param('is', $karyawanId, $today);
                $attendanceCheck->execute();
                $attendance = $attendanceCheck->get_result()->fetch_assoc();

                if ($attendance === null || $attendance['jam_masuk'] === null) {
                    $pesan = 'Absen pulang belum bisa dicatat. Pastikan karyawan sudah absen masuk dan belum absen pulang.';
                    $jenisPesan = 'warning';
                } elseif ($attendance['jam_pulang'] !== null) {
                    $pesan = 'Absen pulang sudah tercatat dan tidak dapat diulang.';
                    $jenisPesan = 'warning';
                } else {
                    $shiftEndStmt = $koneksi->prepare(
                        'SELECT jam_selesai FROM jadwal_karyawan
                         WHERE karyawan_id = ? AND tanggal = ? AND jam_mulai <= ? AND jam_selesai > ?
                         ORDER BY jam_selesai LIMIT 1'
                    );
                    $shiftEndStmt->bind_param('isss', $karyawanId, $today, $attendance['jam_masuk'], $attendance['jam_masuk']);
                    $shiftEndStmt->execute();
                    $scheduledEnd = $shiftEndStmt->get_result()->fetch_assoc();

                    if ($scheduledEnd === null) {
                        $pesan = 'Jadwal shift untuk waktu masuk ini tidak ditemukan.';
                        $jenisPesan = 'danger';
                    } elseif ($currentTime < $scheduledEnd['jam_selesai']) {
                        $pesan = 'Absen pulang baru dapat dicatat setelah shift berakhir pukul ' . substr($scheduledEnd['jam_selesai'], 0, 5) . '.';
                        $jenisPesan = 'warning';
                    } else {
                        $stmt = $koneksi->prepare(
                            'UPDATE absensi_karyawan
                             SET jam_pulang = ?
                             WHERE karyawan_id = ? AND tanggal = ? AND jam_masuk IS NOT NULL AND jam_pulang IS NULL'
                        );
                        $stmt->bind_param('sis', $currentTime, $karyawanId, $today);
                        $stmt->execute();
                        if ($stmt->affected_rows === 1) {
                            $pesan = 'Absen pulang tercatat pukul ' . substr($currentTime, 0, 5) . '.';
                        } else {
                            $pesan = 'Absen pulang sudah tercatat dan tidak dapat diulang.';
                            $jenisPesan = 'warning';
                        }
                    }
                }
            } elseif ($aksi === 'status') {
                $status = $_POST['status'] ?? '';
                if (!is_string($status) || !in_array($status, $statusAbsensi, true)) {
                    $pesan = 'Status absensi tidak valid.';
                    $jenisPesan = 'danger';
                } else {
                    $existing = $koneksi->prepare(
                        'SELECT jam_masuk FROM absensi_karyawan WHERE karyawan_id = ? AND tanggal = ?'
                    );
                    $existing->bind_param('is', $karyawanId, $today);
                    $existing->execute();
                    $attendance = $existing->get_result()->fetch_assoc();

                    if ($attendance !== null && $attendance['jam_masuk'] !== null) {
                        $pesan = 'Status izin/sakit/alpa tidak dapat menggantikan absensi yang sudah memiliki jam masuk.';
                        $jenisPesan = 'warning';
                    } else {
                        $stmt = $koneksi->prepare(
                            'INSERT INTO absensi_karyawan (karyawan_id, tanggal, status)
                             VALUES (?, ?, ?)
                             ON DUPLICATE KEY UPDATE status = IF(jam_masuk IS NULL, VALUES(status), status)'
                        );
                        $stmt->bind_param('iss', $karyawanId, $today, $status);
                        $stmt->execute();
                        $pesan = 'Status ' . ucfirst($status) . ' berhasil dicatat.';
                    }
                }
            } else {
                $pesan = 'Aksi absensi tidak dikenali.';
                $jenisPesan = 'danger';
            }
        } catch (mysqli_sql_exception $e) {
            error_log('Gagal mencatat absensi karyawan: ' . $e->getMessage());
            $pesan = 'Absensi gagal disimpan. Periksa log aplikasi.';
            $jenisPesan = 'danger';
        }
    }
}

try {
    finalize_missed_shift_attendance($koneksi, $today, $today, $today, $currentTime);
} catch (mysqli_sql_exception $e) {
    error_log('Gagal memperbarui status alpa otomatis: ' . $e->getMessage());
    $pesan = 'Status alpa otomatis gagal diperbarui. Periksa log aplikasi.';
    $jenisPesan = 'danger';
}

$jadwalStmt = $koneksi->prepare(
    'SELECT j.jam_mulai, j.jam_selesai, j.catatan, k.nama, k.jabatan
     FROM jadwal_karyawan j JOIN karyawan k ON k.id = j.karyawan_id
     WHERE j.tanggal = ? AND INSTR(LOWER(k.nama), LOWER(?)) > 0
     ORDER BY j.jam_mulai, k.nama'
);
$jadwalStmt->bind_param('ss', $today, $filterNama);
$jadwalStmt->execute();
$jadwal = $jadwalStmt->get_result();

$jadwalMingguStmt = $koneksi->prepare(
    'SELECT j.tanggal, j.jam_mulai, j.jam_selesai, j.catatan, k.nama, k.jabatan
     FROM jadwal_karyawan j
     JOIN karyawan k ON k.id = j.karyawan_id
     WHERE j.tanggal BETWEEN ? AND ?
       AND INSTR(LOWER(k.nama), LOWER(?)) > 0
     ORDER BY j.tanggal, j.jam_mulai, k.nama'
);
$jadwalMingguStmt->bind_param('sss', $jadwalMingguMulai, $jadwalMingguAkhir, $filterNama);
$jadwalMingguStmt->execute();
$jadwalMinggu = $jadwalMingguStmt->get_result();

$absensiStmt = $koneksi->prepare(
    'SELECT k.id, k.nama, k.jabatan, a.status, a.jam_masuk, a.jam_pulang, a.catatan
     FROM karyawan k
     LEFT JOIN absensi_karyawan a ON a.karyawan_id = k.id AND a.tanggal = ?
     WHERE k.status = ? AND INSTR(LOWER(k.nama), LOWER(?)) > 0
     ORDER BY k.nama'
);
$statusAktif = 'aktif';
$absensiStmt->bind_param('sss', $today, $statusAktif, $filterNama);
$absensiStmt->execute();
$absensi = $absensiStmt->get_result();
$labelStatus = [
    'hadir' => 'Hadir',
    'izin' => 'Izin',
    'sakit' => 'Sakit',
    'alpa' => 'Alpa',
];
$badgeStatus = [
    'hadir' => 'success',
    'izin' => 'warning text-dark',
    'sakit' => 'info text-dark',
    'alpa' => 'danger',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jadwal dan Absensi - Admin Kedaiku</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin-owner-ui.css?v=8">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="admin.php">
            <img src="../assets/gambar/Logo_Project.jpeg" alt="Logo Kedaiku"> Admin Kedaiku
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="admin.php">Pesanan</a></li>
                <li class="nav-item"><a class="nav-link" href="kelola_produk.php">Daftar Produk</a></li>
                <li class="nav-item"><a class="nav-link" href="gudang.php">Gudang</a></li>
                <li class="nav-item"><a class="nav-link active" aria-current="page" href="jadwal_absensi.php">Jadwal &amp; Absensi</a></li>
                <li class="nav-item"><a class="nav-link text-warning fw-bold" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<main class="container my-4" data-seconds-since-midnight="<?= $secondsSinceMidnight ?>" data-refresh-delay="<?= $refreshDelaySeconds ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="mb-1">Jadwal &amp; Absensi Karyawan</h2>
            <p class="text-muted mb-0">Tanggal <?= h($today) ?> · Jam server <span id="server-clock"><?= h(substr($currentTime, 0, 5)) ?></span></p>
        </div>
        <p class="text-muted mb-0">Masuk hanya saat shift aktif; pulang tersedia setelah shift berakhir. Jika tidak ada absensi hingga shift berakhir, status otomatis Alpa.</p>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= h($jenisPesan) ?>"><?= h($pesan) ?></div>
    <?php endif; ?>

    <section class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <h3 class="h5">Jadwal Kerja Hari Ini</h3>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Karyawan</th><th>Jabatan</th><th>Jam Kerja</th><th>Catatan</th></tr></thead>
                    <tbody>
                    <?php if ($jadwal->num_rows === 0): ?>
                        <tr><td colspan="4" class="text-center text-muted">Tidak ada jadwal kerja hari ini yang cocok dengan filter.</td></tr>
                    <?php else: ?>
                        <?php while ($row = $jadwal->fetch_assoc()): ?>
                            <tr>
                                <td><?= h($row['nama']) ?></td>
                                <td><?= h($row['jabatan']) ?></td>
                                <td><?= h(substr($row['jam_mulai'], 0, 5)) ?>–<?= h(substr($row['jam_selesai'], 0, 5)) ?></td>
                                <td><?= h($row['catatan'] ?? '') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
                <h3 class="h5 mb-0">Filter Jadwal Kerja</h3>
                <form method="get" class="row g-2 align-items-end">
                    <div class="col-auto">
                        <label class="form-label mb-1" for="jadwal-mulai">Dari tanggal</label>
                        <input type="date" id="jadwal-mulai" name="jadwal_mulai" class="form-control" value="<?= h($jadwalMingguMulai) ?>" required>
                    </div>
                    <div class="col-auto">
                        <label class="form-label mb-1" for="jadwal-akhir">Sampai tanggal</label>
                        <input type="date" id="jadwal-akhir" name="jadwal_akhir" class="form-control" value="<?= h($jadwalMingguAkhir) ?>" required>
                    </div>
                    <div class="col-auto">
                        <label class="form-label mb-1" for="filter-nama">Nama karyawan</label>
                        <input type="search" id="filter-nama" name="nama" class="form-control" value="<?= h($filterNama) ?>" placeholder="Nama atau sebagian nama">
                    </div>
                    <div class="col-auto"><button class="btn btn-primary">Tampilkan</button></div>
                    <div class="col-auto"><a class="btn btn-outline-secondary" href="jadwal_absensi.php">Reset</a></div>
                </form>
            </div>
            <p class="text-muted">Filter nama berlaku untuk jadwal dan daftar absensi di halaman ini.</p>
            <?php if ($jadwalMingguError !== ''): ?>
                <div class="alert alert-warning"><?= h($jadwalMingguError) ?></div>
            <?php endif; ?>
            <p class="text-muted">Periode <?= h($jadwalMingguMulai) ?> sampai <?= h($jadwalMingguAkhir) ?></p>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Tanggal</th><th>Karyawan</th><th>Jabatan</th><th>Jam Kerja</th><th>Catatan</th></tr></thead>
                    <tbody>
                    <?php if ($jadwalMinggu->num_rows === 0): ?>
                        <tr><td colspan="5" class="text-center text-muted">Tidak ada jadwal kerja pada rentang tanggal dan nama ini.</td></tr>
                    <?php else: ?>
                        <?php while ($row = $jadwalMinggu->fetch_assoc()): ?>
                            <tr>
                                <td><?= h($row['tanggal']) ?></td>
                                <td><?= h($row['nama']) ?></td>
                                <td><?= h($row['jabatan']) ?></td>
                                <td><?= h(substr($row['jam_mulai'], 0, 5)) ?>–<?= h(substr($row['jam_selesai'], 0, 5)) ?></td>
                                <td><?= h($row['catatan'] ?? '') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="card shadow-sm border-0 mb-5">
        <div class="card-body">
            <h3 class="h5">Catat Absensi Hari Ini</h3>
            <p class="text-muted">Penambahan karyawan dan pembuatan jadwal hanya dapat dilakukan owner.</p>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Karyawan</th><th>Jabatan</th><th>Shift hari ini</th><th>Status</th><th>Masuk</th><th>Pulang</th><th>Catatan</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if ($absensi->num_rows === 0): ?>
                        <tr><td colspan="8" class="text-center text-muted">Tidak ada karyawan yang cocok dengan filter atau belum ada karyawan aktif.</td></tr>
                    <?php else: ?>
                        <?php while ($row = $absensi->fetch_assoc()): ?>
                            <?php
                                $status = $row['status'] ?? '';
                                $sudahMasuk = $row['jam_masuk'] !== null;
                                $sudahPulang = $row['jam_pulang'] !== null;
                                $shiftKaryawan = $shiftInfo[(int)$row['id']] ?? null;
                                $bolehMasuk = $shiftKaryawan !== null && $shiftKaryawan['allowed'] && !$sudahMasuk;
                                $shiftDisplay = $shiftKaryawan['display'] ?? 'Belum dijadwalkan';
                                $alasanMasuk = $sudahMasuk
                                    ? 'Absen masuk sudah tercatat dan tidak dapat diulang.'
                                    : ($shiftKaryawan['reason'] ?? 'Belum ada jadwal shift hari ini.');
                                $jamSelesaiPulang = null;
                                if ($sudahMasuk && $shiftKaryawan !== null) {
                                    foreach ($shiftKaryawan['shifts'] as $scheduledShift) {
                                        if ($scheduledShift['start'] <= $row['jam_masuk'] && $row['jam_masuk'] < $scheduledShift['end']) {
                                            $jamSelesaiPulang = $scheduledShift['end'];
                                            break;
                                        }
                                    }
                                }
                                $bolehPulang = $jamSelesaiPulang !== null && $currentTime >= $jamSelesaiPulang && !$sudahPulang;
                                $alasanPulang = $sudahPulang
                                    ? 'Absen pulang sudah tercatat dan tidak dapat diulang.'
                                    : ($jamSelesaiPulang === null
                                        ? 'Jadwal shift untuk waktu masuk ini tidak ditemukan.'
                                        : 'Absen pulang tersedia setelah pukul ' . substr($jamSelesaiPulang, 0, 5) . '.');
                            ?>
                            <tr>
                                <td><?= h($row['nama']) ?></td>
                                <td><?= h($row['jabatan']) ?></td>
                                <td><?= h($shiftDisplay) ?></td>
                                <td>
                                    <?php if ($status !== ''): ?>
                                        <span class="badge bg-<?= h($badgeStatus[$status]) ?>"><?= h($labelStatus[$status]) ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Belum absen</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= h($sudahMasuk ? substr($row['jam_masuk'], 0, 5) : '-') ?></td>
                                <td><?= h($sudahPulang ? substr($row['jam_pulang'], 0, 5) : '-') ?></td>
                                <td><?= h($row['catatan'] ?? '') ?></td>
                                <td>
                                    <form method="post" class="d-flex flex-wrap gap-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="karyawan_id" value="<?= (int)$row['id'] ?>">
                                        <button class="btn btn-sm btn-success" name="aksi" value="masuk" data-attendance-action="masuk"
                                            data-already-recorded="<?= $sudahMasuk ? '1' : '0' ?>"
                                            data-shifts="<?= h(json_encode($shiftKaryawan['shifts'] ?? [])) ?>"
                                            <?= !$bolehMasuk ? 'disabled title="' . h($alasanMasuk) . '"' : '' ?>>
                                            <?= $sudahMasuk ? 'Masuk Tercatat' : 'Masuk' ?>
                                        </button>
                                        <button class="btn btn-sm btn-primary" name="aksi" value="pulang" data-attendance-action="pulang"
                                            data-already-recorded="<?= $sudahPulang ? '1' : '0' ?>"
                                            data-checkout-end="<?= h($jamSelesaiPulang ?? '') ?>"
                                            <?= !$sudahMasuk || !$bolehPulang ? 'disabled title="' . h($alasanPulang) . '"' : '' ?>>
                                            <?= $sudahPulang ? 'Pulang Tercatat' : 'Pulang' ?>
                                        </button>
                                        <select name="status" class="form-select form-select-sm w-auto" aria-label="Status ketidakhadiran" <?= $sudahMasuk ? 'disabled' : '' ?>>
                                            <option value="izin">Izin</option>
                                            <option value="sakit">Sakit</option>
                                            <option value="alpa">Alpa</option>
                                        </select>
                                        <button class="btn btn-sm btn-outline-secondary" name="aksi" value="status" <?= $sudahMasuk ? 'disabled' : '' ?>>Catat</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>
<script>
(() => {
    const page = document.querySelector('[data-seconds-since-midnight]');
    const clock = document.getElementById('server-clock');
    const baseSeconds = Number(page.dataset.secondsSinceMidnight);
    const startedAt = performance.now();
    let reloadingForNewDate = false;
    const secondsFor = (value) => {
        const parts = value.split(':').map(Number);
        return (parts[0] * 3600) + (parts[1] * 60) + parts[2];
    };

    const updateAttendanceButtons = () => {
        const currentSeconds = baseSeconds + Math.floor((performance.now() - startedAt) / 1000);
        if (currentSeconds >= 86400) {
            if (!reloadingForNewDate) {
                reloadingForNewDate = true;
                window.location.replace(window.location.pathname + window.location.search);
            }
            return;
        }

        clock.textContent = `${String(Math.floor(currentSeconds / 3600)).padStart(2, '0')}:${String(Math.floor((currentSeconds % 3600) / 60)).padStart(2, '0')}`;
        document.querySelectorAll('[data-attendance-action="masuk"]').forEach((button) => {
            const shifts = JSON.parse(button.dataset.shifts || '[]');
            const alreadyRecorded = button.dataset.alreadyRecorded === '1';
            const isActive = !alreadyRecorded && shifts.some((shift) => secondsFor(shift.start) <= currentSeconds && currentSeconds < secondsFor(shift.end));
            button.disabled = !isActive;
            button.title = isActive ? '' : (alreadyRecorded ? 'Absen masuk sudah tercatat dan tidak dapat diulang.' : 'Absen masuk hanya tersedia selama jam shift.');
        });
        document.querySelectorAll('[data-attendance-action="pulang"]').forEach((button) => {
            const end = button.dataset.checkoutEnd;
            const alreadyRecorded = button.dataset.alreadyRecorded === '1';
            const canCheckout = !alreadyRecorded && end !== '' && currentSeconds >= secondsFor(end);
            button.disabled = !canCheckout;
            button.title = canCheckout ? '' : (alreadyRecorded
                ? 'Absen pulang sudah tercatat dan tidak dapat diulang.'
                : (end === '' ? 'Jadwal shift untuk waktu masuk ini tidak ditemukan.' : `Absen pulang tersedia setelah pukul ${end.slice(0, 5)}.`));
        });
    };

    updateAttendanceButtons();
    window.setInterval(updateAttendanceButtons, 1000);
    window.setTimeout(
        () => window.location.replace(window.location.pathname + window.location.search),
        (Number(page.dataset.refreshDelay) * 1000) + 250
    );
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
