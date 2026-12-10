<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/attendance.php';
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'owner') {
    header('Location: login.php');
    exit;
}

function rupiah($value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

$clock = $koneksi->query('SELECT CURRENT_DATE() AS tanggal, CURRENT_TIME() AS waktu')->fetch_assoc();
$today = $clock['tanggal'];
$currentTime = substr($clock['waktu'], 0, 8);
$periodeRaw = $_GET['periode'] ?? ($_POST['periode'] ?? substr($today, 0, 7));
$periode = is_string($periodeRaw) ? $periodeRaw : '';
$periodValid = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) === 1;

if ($periodValid) {
    [$periodYear, $periodMonth] = array_map('intval', explode('-', $periode));
    $periodValid = checkdate($periodMonth, 1, $periodYear);
}

$rangeError = '';
if (!$periodValid) {
    $periode = substr($today, 0, 7);
    $rangeError = 'Bulan tidak valid. Periode bulan ini ditampilkan.';
}

$monthStart = new DateTimeImmutable($periode . '-01');
$tanggalMulai = $monthStart->format('Y-m-d');
$tanggalAkhir = $monthStart->modify('last day of this month')->format('Y-m-d');
$namaBulan = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember',
];
$judulBulan = $namaBulan[(int) $monthStart->format('n')] . ' ' . $monthStart->format('Y');
$pesan = '';
$jenisPesan = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $aksi = $_POST['aksi'] ?? '';
    $idRaw = $_POST['id'] ?? '';
    $gajiRaw = $_POST['gaji'] ?? '';
    $statusRaw = $_POST['status'] ?? '';
    $id = is_string($idRaw) && ctype_digit($idRaw) ? (int) $idRaw : 0;
    $validSalary = is_string($gajiRaw)
        && preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $gajiRaw) === 1;

    if ($aksi !== 'ubah' || $id < 1 || !$validSalary || !in_array($statusRaw, ['aktif', 'nonaktif'], true)) {
        $pesan = 'Data gaji atau status tidak valid.';
        $jenisPesan = 'danger';
    } else {
        try {
            $employeeCheck = $koneksi->prepare('SELECT id FROM karyawan WHERE id = ?');
            $employeeCheck->bind_param('i', $id);
            $employeeCheck->execute();

            if ($employeeCheck->get_result()->fetch_assoc() === null) {
                $pesan = 'Data karyawan tidak ditemukan.';
                $jenisPesan = 'danger';
            } else {
                $gaji = (float) $gajiRaw;
                $stmt = $koneksi->prepare('UPDATE karyawan SET gaji = ?, status = ? WHERE id = ?');
                $stmt->bind_param('dsi', $gaji, $statusRaw, $id);
                $stmt->execute();
                $pesan = 'Gaji bulanan dan status karyawan berhasil diperbarui.';
            }
        } catch (mysqli_sql_exception $e) {
            error_log('Gagal memperbarui gaji karyawan: ' . $e->getMessage());
            $pesan = 'Data gaji gagal disimpan. Periksa log aplikasi.';
            $jenisPesan = 'danger';
        }
    }
}

try {
    finalize_missed_shift_attendance($koneksi, $tanggalMulai, $tanggalAkhir, $today, $currentTime);
} catch (mysqli_sql_exception $e) {
    error_log('Gagal memperbarui status Alpa untuk rekap gaji: ' . $e->getMessage());
    $pesan = 'Status Alpa otomatis gagal diperbarui. Periksa log aplikasi.';
    $jenisPesan = 'danger';
}

$payrollStmt = $koneksi->prepare(
    "SELECT k.id, k.nama, k.jabatan, k.gaji, k.status,
            COALESCE(rekap.hari_terjadwal, 0) AS hari_terjadwal,
            COALESCE(rekap.hari_hadir, 0) AS hari_hadir,
            COALESCE(rekap.hari_alpa, 0) AS hari_alpa,
            COALESCE(rekap.hari_izin, 0) AS hari_izin,
            COALESCE(rekap.hari_sakit, 0) AS hari_sakit,
            COALESCE(rekap.absensi_belum_tercatat, 0) AS absensi_belum_tercatat
     FROM karyawan k
     LEFT JOIN (
         SELECT j.karyawan_id,
                COUNT(DISTINCT j.tanggal) AS hari_terjadwal,
                COUNT(DISTINCT CASE WHEN a.status = 'hadir' THEN j.tanggal END) AS hari_hadir,
                COUNT(DISTINCT CASE WHEN a.status = 'alpa' THEN j.tanggal END) AS hari_alpa,
                COUNT(DISTINCT CASE WHEN a.status = 'izin' THEN j.tanggal END) AS hari_izin,
                COUNT(DISTINCT CASE WHEN a.status = 'sakit' THEN j.tanggal END) AS hari_sakit,
                COUNT(DISTINCT CASE WHEN a.id IS NULL THEN j.tanggal END) AS absensi_belum_tercatat
         FROM jadwal_karyawan j
         LEFT JOIN absensi_karyawan a
           ON a.karyawan_id = j.karyawan_id AND a.tanggal = j.tanggal
         WHERE j.tanggal BETWEEN ? AND ?
         GROUP BY j.karyawan_id
     ) rekap ON rekap.karyawan_id = k.id
     ORDER BY k.status, k.nama"
);
$payrollStmt->bind_param('ss', $tanggalMulai, $tanggalAkhir);
$payrollStmt->execute();
$employees = $payrollStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$totalGajiPokokAktif = 0.0;
$totalEstimasiGaji = 0.0;
$totalPotonganAlpa = 0.0;
$totalAbsensiBelumTercatat = 0;

foreach ($employees as &$employee) {
    foreach (
        ['hari_terjadwal', 'hari_hadir', 'hari_alpa', 'hari_izin', 'hari_sakit', 'absensi_belum_tercatat']
        as $countField
    ) {
        $employee[$countField] = (int) $employee[$countField];
    }

    $gajiBulanan = (float) $employee['gaji'];
    $hariTerjadwal = $employee['hari_terjadwal'];
    $potonganAlpa = $hariTerjadwal > 0
        ? min($gajiBulanan, round(($gajiBulanan / $hariTerjadwal) * $employee['hari_alpa'], 2))
        : 0.0;
    $employee['potongan_alpa'] = $potonganAlpa;
    $employee['estimasi_gaji'] = $hariTerjadwal > 0 ? max(0, $gajiBulanan - $potonganAlpa) : null;

    if ($employee['status'] === 'aktif') {
        $totalGajiPokokAktif += $gajiBulanan;
    }
    if ($employee['estimasi_gaji'] !== null) {
        $totalEstimasiGaji += $employee['estimasi_gaji'];
        $totalPotonganAlpa += $potonganAlpa;
    }
    $totalAbsensiBelumTercatat += $employee['absensi_belum_tercatat'];
}
unset($employee);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Gaji - Kedaiku</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin-owner-ui.css?v=8">
    <style>
        body{font-family:Poppins,sans-serif;background:#f4f0ec;color:#352729}
        .navbar{background:#561c24}
        .navbar-brand,.nav-link{color:#fff!important}
        .page{max-width:1400px;margin:32px auto;padding:0 16px}
        .panel,.stat{background:#fff;border:0;border-radius:16px;padding:22px;box-shadow:0 6px 24px #0000000a}
        .panel{margin-bottom:20px}
        .stat{height:100%}
        .stat small{color:#76686a}
        .stat strong{font-size:1.25rem;color:#561c24}
        .btn-primary{background:#561c24;border-color:#561c24}
        .btn-primary:hover{background:#6d2932;border-color:#6d2932}
        h2,h3{color:#561c24;font-weight:700}
        .table-responsive{overflow-x:auto}
        .payroll-table{min-width:1100px}
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top shadow-sm" aria-label="Navigasi Owner">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php"><img src="../assets/gambar/Logo_Project.jpeg" alt="Logo Kedaiku"> Owner Kedaiku</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#ownerNavbar" aria-controls="ownerNavbar" aria-expanded="false" aria-label="Buka navigasi"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="ownerNavbar">
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="keuangan.php">Laporan Keuangan</a>
                <a class="nav-link" href="gudang.php">Gudang</a>
                <a class="nav-link" href="jadwal.php">Jadwal Karyawan</a>
                <a class="nav-link active" href="gaji.php" aria-current="page">Data Gaji</a>
                <a class="nav-link" href="akun_admin.php">Akun Admin</a>
                <a class="nav-link nav-logout" href="logout.php">Keluar</a>
            </div>
        </div>
    </div>
</nav>
<main class="page">
    <h2 class="mb-1">Penggajian Karyawan</h2>
    <p class="text-muted">Karyawan ditambahkan melalui menu Jadwal Karyawan. Potongan dihitung hanya untuk hari berstatus Alpa; Izin dan Sakit tidak dipotong.</p>

    <?php if ($rangeError !== ''): ?>
        <div class="alert alert-warning"><?= h($rangeError) ?></div>
    <?php endif; ?>
    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= h($jenisPesan) ?>"><?= h($pesan) ?></div>
    <?php endif; ?>

    <div class="panel">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="periode">Bulan penggajian</label>
                <input class="form-control" type="month" id="periode" name="periode" value="<?= h($periode) ?>" required>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary w-100">Tampilkan Rekap</button>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3 col-sm-6">
            <div class="stat"><small>Total gaji pokok karyawan aktif</small><br><strong><?= rupiah($totalGajiPokokAktif) ?></strong></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat"><small>Estimasi dibayar bulan ini</small><br><strong><?= rupiah($totalEstimasiGaji) ?></strong></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat"><small>Total potongan Alpa</small><br><strong><?= rupiah($totalPotonganAlpa) ?></strong></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat"><small>Absensi belum tercatat</small><br><strong><?= number_format($totalAbsensiBelumTercatat) ?> hari</strong></div>
        </div>
    </div>

    <div class="panel">
        <h3 class="h5">Rekap Gaji <?= h($judulBulan) ?></h3>
        <p class="small text-muted">Rumus: gaji bulanan − (gaji bulanan ÷ jumlah hari terjadwal dalam bulan × jumlah Alpa). Perhitungan menggunakan jadwal yang sudah tersimpan dan berubah jika jadwal atau absensi diperbarui. Lengkapi jadwal satu bulan agar nilai potongan akurat. Ini estimasi, bukan catatan pembayaran gaji.</p>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle payroll-table">
                <thead>
                <tr>
                    <th>Karyawan</th>
                    <th>Gaji Bulanan / Status</th>
                    <th>Hari Terjadwal</th>
                    <th>Hadir</th>
                    <th>Alpa</th>
                    <th>Izin</th>
                    <th>Sakit</th>
                    <th>Belum Tercatat</th>
                    <th>Potongan Alpa</th>
                    <th>Estimasi Gaji</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($employees === []): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">Belum ada data karyawan.</td></tr>
                <?php else: ?>
                    <?php foreach ($employees as $employee): ?>
                        <tr>
                            <td>
                                <strong><?= h($employee['nama']) ?></strong><br>
                                <small class="text-muted"><?= h($employee['jabatan']) ?></small>
                            </td>
                            <td>
                                <form method="post" class="d-flex flex-column gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="ubah">
                                    <input type="hidden" name="id" value="<?= (int) $employee['id'] ?>">
                                    <input type="hidden" name="periode" value="<?= h($periode) ?>">
                                    <input class="form-control form-control-sm" type="number" name="gaji" min="0" max="9999999999.99" step="0.01" value="<?= h($employee['gaji']) ?>" aria-label="Gaji bulanan <?= h($employee['nama']) ?>" required>
                                    <select name="status" class="form-select form-select-sm" aria-label="Status <?= h($employee['nama']) ?>">
                                        <option value="aktif" <?= $employee['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                        <option value="nonaktif" <?= $employee['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                    </select>
                                    <button class="btn btn-primary btn-sm">Simpan</button>
                                </form>
                            </td>
                            <td><?= $employee['hari_terjadwal'] ?></td>
                            <td><?= $employee['hari_hadir'] ?></td>
                            <td><?= $employee['hari_alpa'] ?></td>
                            <td><?= $employee['hari_izin'] ?></td>
                            <td><?= $employee['hari_sakit'] ?></td>
                            <td><?= $employee['absensi_belum_tercatat'] ?></td>
                            <td><?= rupiah($employee['potongan_alpa']) ?></td>
                            <td>
                                <?= $employee['estimasi_gaji'] === null
                                    ? '<span class="text-muted">Belum ada jadwal</span>'
                                    : rupiah($employee['estimasi_gaji']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
