<?php 
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/wilayah.php';
include '../koneksi.php'; 

// Jika belum login sebagai user/pelanggan, arahkan ke login
if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'user') {
    header("Location: login.php");
    exit();
} 

$userId = (int)($_SESSION['user_id'] ?? 0);
$stmtUser = $koneksi->prepare('SELECT username, nama_lengkap, email, provinsi, kota, alamat FROM users WHERE id = ? LIMIT 1');
$stmtUser->bind_param('i', $userId);
$stmtUser->execute();
$userData = $stmtUser->get_result()->fetch_assoc() ?: [];
$stmtUser->close();

$autoNama = trim((string)($userData['nama_lengkap'] ?? '')) !== '' ? $userData['nama_lengkap'] : ($_SESSION['username'] ?? '');
$autoEmail = (string)($userData['email'] ?? '');
$autoProvinsi = trim((string)($userData['provinsi'] ?? '')) !== '' ? (string)$userData['provinsi'] : 'Jawa Timur';
$autoKota = trim((string)($userData['kota'] ?? '')) !== '' ? (string)$userData['kota'] : 'Kab. Tuban';
$autoAlamat = (string)($userData['alamat'] ?? '');

$produkDipilih = isset($_POST['produk_id']) ? $_POST['produk_id'] : [];
$jumlahDipilih = isset($_POST['jumlah']) ? $_POST['jumlah'] : [];

// ==========================================================
// LOGIKA GATEKEEPER: VALIDASI STOK SEBELUM MASUK CHECKOUT
// ==========================================================
foreach ($produkDipilih as $id) {
    $productId = (int)$id;
    $stmtStok = $koneksi->prepare('SELECT nama, stok FROM produk WHERE id = ?');
    $stmtStok->bind_param('i', $productId);
    $stmtStok->execute();
    $cekStok = $stmtStok->get_result()->fetch_assoc();
    $stmtStok->close();
    if ($cekStok) {
        $qtyInput = isset($jumlahDipilih[$id]) ? (int)$jumlahDipilih[$id] : 1;
        
        // Jika jumlah yang diinput di produk.php melebihi stok di database
        if ($qtyInput > $cekStok['stok']) {
            echo "<script>
                alert('Maaf, stok " . $cekStok['nama'] . " tidak mencukupi! (Tersedia: " . $cekStok['stok'] . ")');
                window.location='produk.php';
            </script>";
            exit(); // Hentikan script, user tidak bisa melihat halaman checkout
        }
    }
}
// ==========================================================

$daftarProduk = [];
$total = 0;

foreach ($produkDipilih as $id) {
    $productId = (int)$id;
    $stmtProduct = $koneksi->prepare('SELECT * FROM produk WHERE id = ?');
    $stmtProduct->bind_param('i', $productId);
    $stmtProduct->execute();
    $produk = $stmtProduct->get_result()->fetch_assoc();
    $stmtProduct->close();
    if ($produk) {
        $qty = isset($jumlahDipilih[$id]) ? (int)$jumlahDipilih[$id] : 1;
        $subtotal = $produk['harga'] * $qty;

        $daftarProduk[] = [
            'id' => $produk['id'],
            'nama' => $produk['nama'],
            'harga' => $produk['harga'],
            'jumlah' => $qty,
            'subtotal' => $subtotal
        ];

        $total += $subtotal;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Checkout - Kedaiku Biji Kopi</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #c7b7a3;
            min-height: 100vh;
        }

        h1, h4, h5 {
            font-family: 'Playfair Display', serif;
            color: #561c24;
            font-weight: 700;
        }

        .checkout-card {
            background: #fff;
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .form-label { font-weight: 600; color: #561c24; }

        .btn-main {
            background: #6d2932;
            color: white;
            border: none;
            font-weight: 600;
            border-radius: 8px;
            padding: 12px;
            transition: 0.3s;
        }

        .btn-main:hover {
            background: #561c24;
            color: white;
            transform: translateY(-2px);
        }

        .btn-back {
            border: 2px solid #6d2932;
            color: #6d2932;
            background: transparent;
            font-weight: 600;
            border-radius: 8px;
            padding: 12px;
            transition: 0.3s;
            display: block;
            text-align: center;
            text-decoration: none;
        }

        .btn-back:hover {
            background: #f8f1e9;
            color: #561c24;
            border-color: #561c24;
        }

        .bank-option {
            border-radius: 10px;
            border: 2px solid #e8d8c4;
            cursor: pointer;
            transition: 0.3s;
            font-weight: 600;
        }

        .bank-option.active {
            background: #561c24;
            color: white;
            border-color: #561c24;
        }

        .pickup-option {
            border-radius: 12px;
            border: 2px solid #e8d8c4;
            cursor: pointer;
            transition: 0.25s;
            background: #fff;
        }

        .pickup-option:hover {
            border-color: #6d2932;
        }

        .pickup-option.active {
            background: #fdf5e6;
            border-color: #561c24;
            box-shadow: 0 4px 14px rgba(86, 28, 36, 0.14);
        }

        .box-pembayaran {
            border-radius: 10px;
            padding: 20px;
            background-color: #f8f9fa;
        }

        #ewallet_section .qris-image {
            width: 280px;
            max-width: 100%;
            height: 395px;
            max-height: 395px;
            object-fit: contain;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 8px;
        }
    </style>
</head>

<body class="d-flex flex-column min-vh-100">

    <?php include '../layout/header.php'; ?>

    <div class="container my-5 flex-grow-1">
        <h1 class="text-center mb-4">Proses Checkout</h1>

        <?php if (empty($daftarProduk)) { ?>
            <div class="alert alert-danger text-center shadow-sm border-0 py-5 rounded-4">
                <i class="fa-solid fa-cart-arrow-down fs-1 mb-3 text-danger"></i><br>
                <h5 class="fw-bold text-danger">Keranjang Kosong</h5>
                <p>Silakan pilih kopi terlebih dahulu.</p>
                <a href="produk.php" class="btn btn-main px-5 rounded-pill mt-3 text-decoration-none">Kembali ke Katalog</a>
            </div>
        <?php } else { ?>

            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card checkout-card p-4 p-md-5">

                        <h4 class="mb-4 border-bottom pb-2 text-uppercase"><i class="fa-solid fa-receipt me-2"></i> Ringkasan Pesanan</h4>
                        <ul class="list-group mb-4">
                            <?php foreach ($daftarProduk as $p) { ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center border-0 border-bottom py-3">
                                    <div>
                                        <h6 class="fw-bold mb-0 text-dark"><?php echo $p['nama']; ?></h6>
                                        <small class="text-muted">Kuantitas: <?php echo $p['jumlah']; ?>x</small>
                                    </div>
                                    <span class="fw-bold" style="color: #561c24;">Rp <?php echo number_format($p['subtotal'], 0, ',', '.'); ?></span>
                                </li>
                            <?php } ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center border-0 pt-3">
                                <h5 class="mb-0 text-dark">Total Pembayaran</h5>
                                <h4 class="mb-0 fw-bold" style="color: #561c24;">Rp <?php echo number_format($total, 0, ',', '.'); ?></h4>
                            </li>
                        </ul>

                        <form method="post" action="proses_pesanan.php" enctype="multipart/form-data" id="formCheckout">
                            <?php echo csrf_field(); ?>
                            <?php foreach ($daftarProduk as $p) { ?>
                                <input type="hidden" name="produk_id[]" value="<?php echo $p['id']; ?>">
                                <input type="hidden" name="jumlah[<?php echo $p['id']; ?>]" value="<?php echo $p['jumlah']; ?>">
                            <?php } ?>
                            <input type="hidden" name="total_harga" value="<?php echo $total; ?>">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nama Pemesan / Penerima</label>
                                    <input type="text" name="nama" class="form-control" value="<?php echo h($autoNama); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email Konfirmasi</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo h($autoEmail); ?>" placeholder="email@gmail.com" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label d-block mb-2">Menu Pengambilan Pesanan</label>
                                <input type="hidden" name="metode_pengambilan" id="metode_pengambilan_input" value="pickup">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div id="opt_pickup" class="card p-3 pickup-option active h-100" onclick="pilihPengambilan('pickup')">
                                            <div class="d-flex align-items-center gap-3">
                                                <i class="fa-solid fa-store fs-3" style="color: #561c24;"></i>
                                                <div>
                                                    <div class="fw-bold text-dark">Pickup (Ambil di Toko)</div>
                                                    <small class="text-muted">Ambil langsung di Jl. Bulurejo No. 12 Tuban</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div id="opt_delivery" class="card p-3 pickup-option h-100" onclick="pilihPengambilan('delivery')">
                                            <div class="d-flex align-items-center gap-3">
                                                <i class="fa-solid fa-truck-fast fs-3" style="color: #561c24;"></i>
                                                <div>
                                                    <div class="fw-bold text-dark">Delivery (Kirim ke Alamat)</div>
                                                    <small class="text-muted">Diantar ke alamat akun atau alamat pilihan</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="pickup_section" class="box-pembayaran border mb-4" style="background-color: #fdf5e6; border-color: #e8d8c4 !important;">
                                <div class="d-flex align-items-start gap-3 mb-3">
                                    <i class="fa-solid fa-location-dot fs-4 text-danger mt-1"></i>
                                    <div>
                                        <h6 class="fw-bold mb-1" style="color: #561c24;">Lokasi Pickup Kedaiku Tuban</h6>
                                        <p class="mb-0 small text-dark">Jl. Bulurejo Jalan 12 Tuban, Jawa Timur (Buka setiap hari 08.00 - 22.00 WIB)</p>
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label small" for="waktu_pickup">Perkiraan Waktu Pickup</label>
                                    <select name="waktu_pickup" id="waktu_pickup" class="form-select">
                                        <option value="Ambil Langsung / Segera">Ambil Langsung / Segera (±30 menit)</option>
                                        <option value="Pagi (08:00 - 12:00 WIB)">Pagi (08:00 - 12:00 WIB)</option>
                                        <option value="Siang (12:00 - 16:00 WIB)">Siang (12:00 - 16:00 WIB)</option>
                                        <option value="Sore / Malam (16:00 - 21:00 WIB)">Sore / Malam (16:00 - 21:00 WIB)</option>
                                    </select>
                                </div>
                            </div>

                            <div id="delivery_section" style="display:none;" class="box-pembayaran border mb-4" data-wilayah-pair>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="fw-bold mb-0" style="color: #561c24;"><i class="fa-solid fa-map-location-dot me-2"></i> Alamat Pengiriman</h6>
                                    <span class="badge bg-light text-dark border">Terisi otomatis dari akun</span>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label small" for="checkout_provinsi">Provinsi</label>
                                        <select name="provinsi_tujuan" id="checkout_provinsi" class="form-select" data-wilayah-provinsi data-selected="<?php echo h($autoProvinsi); ?>">
                                            <option value="">-- Pilih Provinsi --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label small" for="checkout_kota">Kota / Kabupaten</label>
                                        <select name="kota_tujuan" id="checkout_kota" class="form-select" data-wilayah-kota data-selected="<?php echo h($autoKota); ?>">
                                            <option value="">-- Pilih Provinsi Terlebih Dahulu --</option>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label small" for="checkout_alamat">Detail Alamat Pengiriman</label>
                                    <textarea name="alamat_tujuan" id="checkout_alamat" class="form-control" rows="2" placeholder="Nama jalan, nomor rumah, RT/RW, kecamatan"><?php echo h($autoAlamat); ?></textarea>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Pilih Metode Pembayaran</label>
                                <select name="pembayaran" id="metode_pembayaran" class="form-select fw-bold" onchange="tampilMetode()" required>
                                    <option value="">-- Silakan Pilih Metode --</option>
                                    <option value="Transfer Bank">🏦 Transfer Bank</option>
                                    <option value="QRIS">📱 E-Wallet (QRIS)</option> 
                                </select>
                            </div>

                            <div id="bank_section" style="display:none;" class="mb-4 text-center">
                                <label class="form-label d-block text-start">Pilih Bank</label>
                                <div class="row g-2">
                                    <div class="col-4"><div id="bank_bca" class="card p-3 bank-option" onclick="pilihBank('BCA')">BCA</div></div>
                                    <div class="col-4"><div id="bank_bri" class="card p-3 bank-option" onclick="pilihBank('BRI')">BRI</div></div>
                                    <div class="col-4"><div id="bank_mandiri" class="card p-3 bank-option" onclick="pilihBank('Mandiri')">Mandiri</div></div>
                                </div>
                                <input type="hidden" name="bank_nama" id="bank_nama_input">
                            </div>

                            <div id="detail_rekening" style="display:none;" class="box-pembayaran border border-info mb-4 shadow-sm text-start">
                                <h5 id="nama_bank" class="text-info mb-1"></h5>
                                <h4  class="fw-bold mb-3">
                                    <span id="no_rek"></span> - <span id="atas_nama"></span>
                                </h4>
                                <label class="form-label small">Upload Bukti Transfer (Wajib)</label>
                                <input type="file" name="bukti_transfer" id="bukti_transfer" class="form-control" accept="image/*">
                            </div>

                            <div id="ewallet_section" style="display:none;" class="box-pembayaran border border-success mb-4 shadow-sm text-center">
                                <h5 class="text-success fw-bold mb-3">Scan QRIS Kedaiku</h5>
                                <img src="../assets/gambar/qris.png?v=20261210-2302" alt="QRIS Kedaiku" class="qris-image img-fluid mb-3">
                                <label class="form-label d-block text-start small">Upload Bukti QRIS (Wajib)</label>
                                <input type="file" name="bukti_qris" id="bukti_qris" class="form-control" accept="image/*">
                            </div>

                            <button type="submit" class="btn btn-main w-100 btn-lg shadow mt-3 text-uppercase">
                                <i class="fa-solid fa-circle-check me-2"></i> Selesaikan Pesanan
                            </button>

                            <a href="produk.php" class="btn btn-back w-100 btn-lg mt-3 text-uppercase">
                                <i class="fa-solid fa-arrow-left me-2"></i> Kembali Pilih Kopi
                            </a>

                        </form>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>

    <?php include '../layout/footer.php'; ?>

    <script>
        window.WILAYAH_INDONESIA = <?php echo json_encode(wilayah_indonesia_map(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
    </script>
    <script src="../assets/js/wilayah-indonesia.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function pilihPengambilan(metode) {
            document.getElementById("metode_pengambilan_input").value = metode;
            document.getElementById("opt_pickup").classList.toggle("active", metode === "pickup");
            document.getElementById("opt_delivery").classList.toggle("active", metode === "delivery");

            var pickupSection = document.getElementById("pickup_section");
            var deliverySection = document.getElementById("delivery_section");
            var provEl = document.getElementById("checkout_provinsi");
            var kotaEl = document.getElementById("checkout_kota");
            var alamatEl = document.getElementById("checkout_alamat");
            var waktuEl = document.getElementById("waktu_pickup");

            if (metode === "delivery") {
                pickupSection.style.display = "none";
                deliverySection.style.display = "block";
                provEl.required = true;
                kotaEl.required = true;
                alamatEl.required = true;
                waktuEl.required = false;
            } else {
                pickupSection.style.display = "block";
                deliverySection.style.display = "none";
                provEl.required = false;
                kotaEl.required = false;
                alamatEl.required = false;
                waktuEl.required = true;
            }
        }

        document.addEventListener("DOMContentLoaded", function () {
            pilihPengambilan("pickup");
        });

        function tampilMetode() {
            var metode = document.getElementById("metode_pembayaran").value;
            var bankSection = document.getElementById("bank_section");
            var ewalletSection = document.getElementById("ewallet_section");
            var inputQris = document.getElementById("bukti_qris");
            var inputBank = document.getElementById("bukti_transfer");

            bankSection.style.display = (metode == "Transfer Bank") ? "block" : "none";
            ewalletSection.style.display = (metode == "QRIS") ? "block" : "none";
            document.getElementById("detail_rekening").style.display = "none";
            
            inputQris.required = false;
            inputBank.required = false;

            if (metode == "QRIS") {
                inputQris.required = true;
            }
        }

        function pilihBank(bank) {
            document.getElementById("detail_rekening").style.display = "block";
            document.getElementById("bukti_transfer").required = true; 
            document.getElementById("bank_nama_input").value = bank;

            var options = document.getElementsByClassName("bank-option");
            for (var i = 0; i < options.length; i++) options[i].classList.remove("active");

            if (bank == "BCA") {
                document.getElementById("nama_bank").innerText = "Bank BCA";
                document.getElementById("no_rek").innerText = "1234 5678 90";
                document.getElementById("atas_nama").innerText = "A.N KEDAIKU";
                document.getElementById("bank_bca").classList.add("active");
            } else if (bank == "BRI") {
                document.getElementById("nama_bank").innerText = "Bank BRI";
                document.getElementById("no_rek").innerText = "9876 5432 10";
                document.getElementById("atas_nama").innerText = "A.N KEDAIKU";
                document.getElementById("bank_bri").classList.add("active");
            } else if (bank == "Mandiri") {
                document.getElementById("nama_bank").innerText = "Bank Mandiri";
                document.getElementById("no_rek").innerText = "1122 3344 55";
                document.getElementById("atas_nama").innerText = "A.N KEDAIKU";
                document.getElementById("bank_mandiri").classList.add("active");
            }
        }

        document.getElementById("formCheckout").onsubmit = function() {
            var metode = document.getElementById("metode_pembayaran").value;
            var bankNama = document.getElementById("bank_nama_input").value;

            if (metode == "Transfer Bank" && !bankNama) {
                alert("Silakan pilih salah satu Bank (BCA/BRI/Mandiri) terlebih dahulu!");
                return false;
            }
            return true;
        };
    </script>
</body>
</html>
