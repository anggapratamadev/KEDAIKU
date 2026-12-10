<?php
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/wilayah.php';
include '../koneksi.php';

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'user') {
    header("Location: login.php");
    exit;
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$stmtU = $koneksi->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmtU->bind_param("i", $userId);
$stmtU->execute();
$user = $stmtU->get_result()->fetch_assoc();
$stmtU->close();

if (isset($_POST['update_profil'])) {
    require_valid_csrf();
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telp = trim($_POST['telp'] ?? '');
    $provinsi = trim($_POST['provinsi'] ?? '');
    $kota = trim($_POST['kota'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $jk = trim($_POST['jenis_kelamin'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (($provinsi !== '' || $kota !== '') && !is_valid_wilayah($provinsi, $kota)) {
        $error = "Pilih provinsi dan kota/kabupaten yang valid.";
    } else {
        $stmtUp = $koneksi->prepare("UPDATE users SET nama_lengkap = ?, email = ?, telp = ?, provinsi = ?, kota = ?, alamat = ?, jenis_kelamin = ? WHERE id = ?");
        $stmtUp->bind_param("sssssssi", $nama, $email, $telp, $provinsi, $kota, $alamat, $jk, $userId);
        if ($stmtUp->execute()) {
            $success = "Profil berhasil diperbarui!";
            $stmtU = $koneksi->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
            $stmtU->bind_param("i", $userId);
            $stmtU->execute();
            $user = $stmtU->get_result()->fetch_assoc();
            $stmtU->close();
        } else {
            $error = "Gagal memperbarui profil.";
        }
        $stmtUp->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Profil - Kedaiku</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background: #c7b7a3; font-family: 'Poppins', sans-serif; }
        .profile-card { background: #fdf5e6; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); padding: 30px; }
        .btn-main { background: #561c24; color: white; border-radius: 10px; transition: 0.3s; }
        .btn-main:hover { background: #6d2932; color: white; transform: translateY(-2px); }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    <?php include '../layout/header.php'; ?>

    <div class="container my-5 flex-grow-1">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card profile-card">
                    <h3 class="fw-bold mb-4" style="color: #561c24;"><i class="fa-solid fa-user-gear me-2"></i> Pengaturan Profil</h3>

                    <?php if (isset($success)) echo "<div class='alert alert-success'>" . h($success) . "</div>"; ?>
                    <?php if (isset($error)) echo "<div class='alert alert-danger'>" . h($error) . "</div>"; ?>

                    <form method="post"><?php echo csrf_field(); ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold small">Username (Tetap)</label>
                                <input type="text" class="form-control bg-light" value="<?php echo $user['username']; ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold small">Nama Lengkap</label>
                                <input type="text" name="nama_lengkap" class="form-control" value="<?php echo $user['nama_lengkap']; ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">Email</label>
                            <input type="email" name="email" class="form-control" value="<?php echo $user['email']; ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold small">Nomor Telepon</label>
                                <input type="text" name="telp" class="form-control" value="<?php echo $user['telp']; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold small">Jenis Kelamin</label>
                                <select name="jenis_kelamin" class="form-select">
                                    <option value="Laki-laki" <?php if($user['jenis_kelamin'] == 'Laki-laki') echo 'selected'; ?>>Laki-laki</option>
                                    <option value="Perempuan" <?php if($user['jenis_kelamin'] == 'Perempuan') echo 'selected'; ?>>Perempuan</option>
                                </select>
                            </div>
                        </div>

                        <div class="row" data-wilayah-pair>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold small" for="edit_provinsi">Provinsi</label>
                                <select name="provinsi" id="edit_provinsi" class="form-select" data-wilayah-provinsi data-selected="<?php echo h($user['provinsi'] ?? ''); ?>">
                                    <option value="">-- Pilih Provinsi --</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold small" for="edit_kota">Kota / Kabupaten</label>
                                <select name="kota" id="edit_kota" class="form-select" data-wilayah-kota data-selected="<?php echo h($user['kota'] ?? ''); ?>" disabled>
                                    <option value="">-- Pilih Provinsi Terlebih Dahulu --</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold small">Alamat Lengkap</label>
                            <textarea name="alamat" class="form-control" rows="3"><?php echo h($user['alamat'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit" name="update_profil" class="btn btn-main w-100 py-2 fw-bold">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include '../layout/footer.php'; ?>
    <script>
        window.WILAYAH_INDONESIA = <?php echo json_encode(wilayah_indonesia_map(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
    </script>
    <script src="../assets/js/wilayah-indonesia.js"></script>
</body>
</html>
