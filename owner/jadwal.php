<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/attendance.php';
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'owner') {
    header('Location: login.php');
    exit;
}

$pesan = '';
$jenisPesan = 'info';
$clock = $koneksi->query('SELECT CURRENT_DATE() AS tanggal, CURRENT_TIME() AS waktu')->fetch_assoc();
$tanggalHariIni = $clock['tanggal'];
$currentTime = substr($clock['waktu'], 0, 8);
$tanggalAwalDefault = (new DateTimeImmutable($tanggalHariIni))->modify('-6 days')->format('Y-m-d');
$tanggalMulai = $_GET['mulai'] ?? $tanggalAwalDefault;
$tanggalAkhir = $_GET['akhir'] ?? $tanggalHariIni;
$jadwalMulaiDefault = (new DateTimeImmutable($tanggalHariIni))->modify('+1 day')->format('Y-m-d');
$jadwalAkhirDefault = (new DateTimeImmutable($tanggalHariIni))->modify('+7 days')->format('Y-m-d');
$jadwalMulai = $_GET['jadwal_mulai'] ?? $jadwalMulaiDefault;
$jadwalAkhir = $_GET['jadwal_akhir'] ?? $jadwalAkhirDefault;
$rangeError = '';
$jadwalRangeError = '';
$parseTanggalMulai = is_string($tanggalMulai) ? DateTime::createFromFormat('!Y-m-d', $tanggalMulai) : false;
$parseTanggalAkhir = is_string($tanggalAkhir) ? DateTime::createFromFormat('!Y-m-d', $tanggalAkhir) : false;
if (
    $parseTanggalMulai === false
    || $parseTanggalMulai->format('Y-m-d') !== $tanggalMulai
    || $parseTanggalAkhir === false
    || $parseTanggalAkhir->format('Y-m-d') !== $tanggalAkhir
    || $tanggalMulai > $tanggalAkhir
) {
    $tanggalMulai = $tanggalAwalDefault;
    $tanggalAkhir = $tanggalHariIni;
    $rangeError = 'Rentang tanggal rekap tidak valid. Rentang 7 hari terakhir ditampilkan.';
}
$parseJadwalMulai = is_string($jadwalMulai) ? DateTime::createFromFormat('!Y-m-d', $jadwalMulai) : false;
$parseJadwalAkhir = is_string($jadwalAkhir) ? DateTime::createFromFormat('!Y-m-d', $jadwalAkhir) : false;
if (
    $parseJadwalMulai === false
    || $parseJadwalMulai->format('Y-m-d') !== $jadwalMulai
    || $parseJadwalAkhir === false
    || $parseJadwalAkhir->format('Y-m-d') !== $jadwalAkhir
    || $jadwalMulai > $jadwalAkhir
) {
    $jadwalMulai = $jadwalMulaiDefault;
    $jadwalAkhir = $jadwalAkhirDefault;
    $jadwalRangeError = 'Rentang tanggal jadwal tidak valid. Jadwal 7 hari ke depan ditampilkan.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah_karyawan') {
            $namaRaw = $_POST['nama'] ?? '';
            $jabatanRaw = $_POST['jabatan'] ?? '';
            $nama = is_string($namaRaw) ? trim($namaRaw) : '';
            $jabatan = is_string($jabatanRaw) ? trim($jabatanRaw) : '';

            if ($nama === '' || $jabatan === '') {
                $pesan = 'Nama dan jabatan karyawan wajib diisi.';
                $jenisPesan = 'danger';
            } else {
                $stmt = $koneksi->prepare('INSERT INTO karyawan (nama, jabatan) VALUES (?, ?)');
                $stmt->bind_param('ss', $nama, $jabatan);
                $stmt->execute();
                $pesan = 'Karyawan berhasil ditambahkan. Gaji dapat diatur melalui menu Data Gaji.';
            }
        } elseif ($aksi === 'tambah_jadwal') {
            $karyawanRaw = $_POST['karyawan_id'] ?? '';
            $karyawanId = is_string($karyawanRaw) && ctype_digit($karyawanRaw) ? (int)$karyawanRaw : 0;
            $tanggalRaw = $_POST['tanggal'] ?? '';
            $tanggal = is_string($tanggalRaw) ? $tanggalRaw : '';
            $mulaiRaw = $_POST['jam_mulai'] ?? '';
            $selesaiRaw = $_POST['jam_selesai'] ?? '';
            $mulai = is_string($mulaiRaw) ? $mulaiRaw : '';
            $selesai = is_string($selesaiRaw) ? $selesaiRaw : '';
            $catatanRaw = $_POST['catatan'] ?? '';
            $catatan = is_string($catatanRaw) ? trim($catatanRaw) : '';
            $parsedDate = DateTime::createFromFormat('!Y-m-d', $tanggal);
            $tanggalValid = $parsedDate !== false && $parsedDate->format('Y-m-d') === $tanggal;

            $employeeCheck = $koneksi->prepare("SELECT id FROM karyawan WHERE id = ? AND status = 'aktif'");
            $employeeCheck->bind_param('i', $karyawanId);
            $employeeCheck->execute();
            $employeeExists = $employeeCheck->get_result()->fetch_assoc() !== null;

            if (
                !$employeeExists
                || !$tanggalValid
                || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $mulai)
                || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $selesai)
                || $selesai <= $mulai
            ) {
                $pesan = 'Periksa karyawan, tanggal, dan jam. Jam selesai harus setelah jam mulai.';
                $jenisPesan = 'danger';
            } elseif ($mulai < '08:00' || $selesai > '22:00') {
                $pesan = 'Jadwal harus berada dalam jam operasional 08.00–22.00 WIB.';
                $jenisPesan = 'danger';
            } else {
                $overlapCheck = $koneksi->prepare(
                    'SELECT id FROM jadwal_karyawan
                     WHERE karyawan_id = ? AND tanggal = ?
                       AND jam_mulai < ? AND jam_selesai > ?
                     LIMIT 1'
                );
                $overlapCheck->bind_param('isss', $karyawanId, $tanggal, $selesai, $mulai);
                $overlapCheck->execute();

                if ($overlapCheck->get_result()->fetch_assoc() !== null) {
                    $pesan = 'Jadwal bertabrakan dengan jadwal lain untuk karyawan ini.';
                    $jenisPesan = 'danger';
                } else {
                    $catatanDb = $catatan !== '' ? $catatan : null;
                    $stmt = $koneksi->prepare(
                        'INSERT INTO jadwal_karyawan (karyawan_id, tanggal, jam_mulai, jam_selesai, catatan)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $stmt->bind_param('issss', $karyawanId, $tanggal, $mulai, $selesai, $catatanDb);
                    $stmt->execute();
                    $pesan = 'Jadwal berhasil ditambahkan.';
                }
            }
        } else {
            $pesan = 'Aksi tidak dikenali.';
            $jenisPesan = 'danger';
        }
    } catch (mysqli_sql_exception $e) {
        error_log('Gagal mengelola karyawan atau jadwal: ' . $e->getMessage());
        $pesan = 'Data gagal disimpan. Periksa log aplikasi.';
        $jenisPesan = 'danger';
    }
}

try {
    finalize_missed_shift_attendance($koneksi, $tanggalMulai, $tanggalAkhir, $tanggalHariIni, $currentTime);
} catch (mysqli_sql_exception $e) {
    error_log('Gagal memperbarui rekap alpa otomatis: ' . $e->getMessage());
    $pesan = 'Status alpa otomatis gagal diperbarui. Periksa log aplikasi.';
    $jenisPesan = 'danger';
}

$staff = $koneksi->query("SELECT id, nama, jabatan FROM karyawan WHERE status = 'aktif' ORDER BY nama");
$rowsStmt = $koneksi->prepare(
    'SELECT j.*, k.nama, k.jabatan
     FROM jadwal_karyawan j
     JOIN karyawan k ON k.id = j.karyawan_id
     WHERE j.tanggal BETWEEN ? AND ?
     ORDER BY j.tanggal DESC, j.jam_mulai DESC
     LIMIT 200'
);
$rowsStmt->bind_param('ss', $jadwalMulai, $jadwalAkhir);
$rowsStmt->execute();
$rows = $rowsStmt->get_result();
$summaryStmt = $koneksi->prepare(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(a.status = 'hadir'), 0) AS hadir,
            COALESCE(SUM(a.status = 'izin'), 0) AS izin,
            COALESCE(SUM(a.status = 'sakit'), 0) AS sakit,
            COALESCE(SUM(a.status = 'alpa'), 0) AS alpa,
            COALESCE(SUM(a.status IS NULL), 0) AS belum
     FROM (
         SELECT karyawan_id, tanggal
         FROM jadwal_karyawan
         WHERE tanggal BETWEEN ? AND ?
         GROUP BY karyawan_id, tanggal
     ) s
     LEFT JOIN absensi_karyawan a ON a.karyawan_id = s.karyawan_id AND a.tanggal = s.tanggal"
);
$summaryStmt->bind_param('ss', $tanggalMulai, $tanggalAkhir);
$summaryStmt->execute();
$summary = $summaryStmt->get_result()->fetch_assoc();
$recapStmt = $koneksi->prepare(
    "SELECT s.tanggal, k.nama, k.jabatan,
            (SELECT GROUP_CONCAT(
                CONCAT(TIME_FORMAT(j2.jam_mulai, '%H:%i'), '–', TIME_FORMAT(j2.jam_selesai, '%H:%i'))
                ORDER BY j2.jam_mulai SEPARATOR ', '
             )
             FROM jadwal_karyawan j2
             WHERE j2.karyawan_id = s.karyawan_id AND j2.tanggal = s.tanggal) AS shift,
            a.status, a.jam_masuk, a.jam_pulang, a.catatan
     FROM (
         SELECT karyawan_id, tanggal
         FROM jadwal_karyawan
         WHERE tanggal BETWEEN ? AND ?
         GROUP BY karyawan_id, tanggal
     ) s
     JOIN karyawan k ON k.id = s.karyawan_id
     LEFT JOIN absensi_karyawan a ON a.karyawan_id = s.karyawan_id AND a.tanggal = s.tanggal
     ORDER BY s.tanggal DESC, k.nama"
);
$recapStmt->bind_param('ss', $tanggalMulai, $tanggalAkhir);
$recapStmt->execute();
$recapRows = $recapStmt->get_result();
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
    'belum' => 'secondary',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jadwal Karyawan - Kedaiku</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin-owner-ui.css?v=8">
    <style>
        body { font-family: Poppins, sans-serif; background: #f4f0ec; color: #352729; }
        .navbar { background: #561c24; }
        .navbar-brand, .nav-link { color: #fff !important; }
        .page { max-width: 1200px; margin: 32px auto; padding: 0 16px; }
        .panel { background: #fff; border: 0; border-radius: 16px; padding: 22px; box-shadow: 0 6px 24px #0000000a; margin-bottom: 20px; }
        .btn-primary { background: #561c24; border-color: #561c24; }
        .btn-primary:hover { background: #6d2932; border-color: #6d2932; }
        h2, h3 { color: #561c24; font-weight: 700; }
        .table-responsive { overflow-x: auto; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top shadow-sm" aria-label="Navigasi Owner">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php"><img src="../assets/gambar/Logo_Project.jpeg" alt="Logo Kedaiku"> Owner Kedaiku</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#ownerNavbar" aria-controls="ownerNavbar" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="ownerNavbar">
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="keuangan.php">Laporan Keuangan</a>
                <a class="nav-link" href="gudang.php">Gudang</a>
                <a class="nav-link active" href="jadwal.php" aria-current="page">Jadwal Karyawan</a>
                <a class="nav-link" href="gaji.php">Data Gaji</a>
                <a class="nav-link" href="akun_admin.php">Akun Admin</a>
                <a class="nav-link nav-logout" href="logout.php">Keluar</a>
            </div>
        </div>
    </div>
</nav>

<main class="page">
    <h2>Jadwal dan Karyawan</h2>
    <p class="text-muted">Owner dapat menambahkan karyawan dan mengatur jadwal kerja. Karyawan menggunakan akun admin bersama.</p>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= h($jenisPesan) ?>"><?= h($pesan) ?></div>
    <?php endif; ?>

    <section class="panel">
        <h3 class="h5">Tambah Karyawan</h3>
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="tambah_karyawan">
            <div class="col-md-5">
                <label class="form-label" for="nama-karyawan">Nama karyawan</label>
                <input class="form-control" id="nama-karyawan" name="nama" maxlength="100" required>
            </div>
            <div class="col-md-5">
                <label class="form-label" for="jabatan-karyawan">Jabatan</label>
                <input class="form-control" id="jabatan-karyawan" name="jabatan" maxlength="80" value="Karyawan" required>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100">Tambah</button>
            </div>
        </form>
    </section>

    <section class="panel">
        <h3 class="h5">Buat Jadwal Kerja</h3>
        <p class="text-muted">Jam operasional 08.00–22.00 WIB. Jadwal karyawan yang sama tidak boleh bertabrakan.</p>
        <?php if ($staff->num_rows === 0): ?>
            <p class="alert alert-warning">Tambahkan karyawan aktif terlebih dahulu sebelum membuat jadwal.</p>
        <?php endif; ?>
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="tambah_jadwal">
            <div class="col-md-4">
                <label class="form-label" for="jadwal-karyawan">Karyawan</label>
                <select class="form-select" id="jadwal-karyawan" name="karyawan_id" required <?= $staff->num_rows === 0 ? 'disabled' : '' ?>>
                    <option value="">Pilih karyawan</option>
                    <?php $staff->data_seek(0); while ($karyawan = $staff->fetch_assoc()): ?>
                        <option value="<?= (int)$karyawan['id'] ?>"><?= h($karyawan['nama']) ?> — <?= h($karyawan['jabatan']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="tanggal-jadwal">Tanggal</label>
                <input type="date" id="tanggal-jadwal" name="tanggal" class="form-control" value="<?= h($tanggalHariIni) ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="jam-mulai">Mulai</label>
                <input type="time" id="jam-mulai" name="jam_mulai" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="jam-selesai">Selesai</label>
                <input type="time" id="jam-selesai" name="jam_selesai" class="form-control" required>
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button class="btn btn-primary" <?= $staff->num_rows === 0 ? 'disabled' : '' ?>>Simpan</button>
            </div>
            <div class="col-12">
                <label class="form-label" for="catatan-jadwal">Catatan</label>
                <input id="catatan-jadwal" name="catatan" class="form-control" maxlength="255" placeholder="Contoh: shift pagi">
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
            <h3 class="h5 mb-0">Jadwal Karyawan</h3>
            <form method="get" class="row g-2 align-items-end">
                <input type="hidden" name="mulai" value="<?= h($tanggalMulai) ?>">
                <input type="hidden" name="akhir" value="<?= h($tanggalAkhir) ?>">
                <div class="col-auto">
                    <label class="form-label mb-1" for="jadwal-mulai">Dari tanggal</label>
                    <input type="date" id="jadwal-mulai" name="jadwal_mulai" class="form-control" value="<?= h($jadwalMulai) ?>" required>
                </div>
                <div class="col-auto">
                    <label class="form-label mb-1" for="jadwal-akhir">Sampai tanggal</label>
                    <input type="date" id="jadwal-akhir" name="jadwal_akhir" class="form-control" value="<?= h($jadwalAkhir) ?>" required>
                </div>
                <div class="col-auto"><button class="btn btn-primary">Filter Jadwal</button></div>
            </form>
        </div>
        <?php if ($jadwalRangeError !== ''): ?>
            <div class="alert alert-warning"><?= h($jadwalRangeError) ?></div>
        <?php endif; ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead><tr><th>Tanggal</th><th>Karyawan</th><th>Jabatan</th><th>Jam</th><th>Catatan</th></tr></thead>
                <tbody>
                <?php if ($rows->num_rows === 0): ?>
                    <tr><td colspan="5" class="text-center text-muted">Tidak ada jadwal dalam rentang tanggal ini.</td></tr>
                <?php else: ?>
                    <?php while ($row = $rows->fetch_assoc()): ?>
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
    </section>

    <section class="panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h3 class="h5 mb-1">Rekap Absensi</h3>
                <p class="text-muted mb-0">Absensi yang belum tercatat otomatis menjadi alpa setelah shift berakhir.</p>
            </div>
            <form method="get" class="row g-2 align-items-end">
                <input type="hidden" name="jadwal_mulai" value="<?= h($jadwalMulai) ?>">
                <input type="hidden" name="jadwal_akhir" value="<?= h($jadwalAkhir) ?>">
                <div class="col-auto">
                    <label class="form-label mb-1" for="rekap-mulai">Dari</label>
                    <input type="date" id="rekap-mulai" name="mulai" class="form-control" value="<?= h($tanggalMulai) ?>" required>
                </div>
                <div class="col-auto">
                    <label class="form-label mb-1" for="rekap-akhir">Sampai</label>
                    <input type="date" id="rekap-akhir" name="akhir" class="form-control" value="<?= h($tanggalAkhir) ?>" required>
                </div>
                <div class="col-auto"><button class="btn btn-primary">Tampilkan</button></div>
            </form>
        </div>
        <?php if ($rangeError !== ''): ?>
            <div class="alert alert-warning"><?= h($rangeError) ?></div>
        <?php endif; ?>
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-2"><div class="p-3 rounded bg-light"><small>Total jadwal karyawan</small><br><strong><?= (int)$summary['total'] ?></strong></div></div>
            <div class="col-6 col-md-2"><div class="p-3 rounded bg-light"><small>Hadir</small><br><strong><?= (int)$summary['hadir'] ?></strong></div></div>
            <div class="col-6 col-md-2"><div class="p-3 rounded bg-light"><small>Izin</small><br><strong><?= (int)$summary['izin'] ?></strong></div></div>
            <div class="col-6 col-md-2"><div class="p-3 rounded bg-light"><small>Sakit</small><br><strong><?= (int)$summary['sakit'] ?></strong></div></div>
            <div class="col-6 col-md-2"><div class="p-3 rounded bg-light"><small>Alpa</small><br><strong><?= (int)$summary['alpa'] ?></strong></div></div>
            <div class="col-6 col-md-2"><div class="p-3 rounded bg-light"><small>Belum absen</small><br><strong><?= (int)$summary['belum'] ?></strong></div></div>
        </div>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead><tr><th>Tanggal</th><th>Karyawan</th><th>Jabatan</th><th>Shift</th><th>Status</th><th>Masuk</th><th>Pulang</th><th>Catatan</th></tr></thead>
                <tbody>
                <?php if ($recapRows->num_rows === 0): ?>
                    <tr><td colspan="8" class="text-center text-muted">Belum ada jadwal pada rentang tanggal ini.</td></tr>
                <?php else: ?>
                    <?php while ($row = $recapRows->fetch_assoc()): ?>
                        <?php $status = $row['status'] ?? 'belum'; ?>
                        <tr>
                            <td><?= h($row['tanggal']) ?></td>
                            <td><?= h($row['nama']) ?></td>
                            <td><?= h($row['jabatan']) ?></td>
                            <td><?= h($row['shift'] ?? '-') ?></td>
                            <td><span class="badge bg-<?= h($badgeStatus[$status] ?? 'secondary') ?>"><?= h($labelStatus[$status] ?? 'Belum absen') ?></span></td>
                            <td><?= h($row['jam_masuk'] !== null ? substr($row['jam_masuk'], 0, 5) : '-') ?></td>
                            <td><?= h($row['jam_pulang'] !== null ? substr($row['jam_pulang'], 0, 5) : '-') ?></td>
                            <td><?= h($row['catatan'] ?? '') ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
