<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!-- Custom Style khusus Navbar Header -->
<style>
    .navbar-custom {
        background-color: #561c24;
        padding-top: 10px;
        padding-bottom: 10px;
        transition: all 0.3s ease;
    }
    .navbar-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        transition: transform 0.2s ease, color 0.2s ease;
    }
    .navbar-brand:hover {
        color: #e8d8c4 !important;
        transform: scale(1.02);
    }
    .navbar-brand img {
        height: 42px;
        width: auto;
        border-radius: 6px;
    }
    
    /* Style Link Navigasi */
    .navbar-custom .nav-link {
        color: rgba(255, 255, 255, 0.88) !important;
        font-weight: 500;
        padding: 8px 16px !important;
        border-radius: 8px;
        transition: all 0.25s ease;
    }
    .navbar-custom .nav-link:hover,
    .navbar-custom .nav-link.active {
        color: #561c24 !important;
        background-color: #e8d8c4 !important;
    }

    /* Style Dropdown Menu */
    .dropdown-menu-custom {
        background-color: #ffffff;
        border: 1px solid rgba(86, 28, 36, 0.1);
        border-radius: 12px;
        padding: 8px 0;
    }
    .dropdown-menu-custom .dropdown-item {
        color: #333333;
        padding: 9px 18px;
        font-size: 0.9rem;
        font-weight: 500;
        transition: background 0.2s ease, color 0.2s ease;
    }
    .dropdown-menu-custom .dropdown-item:hover {
        background-color: #fdfaf6;
        color: #561c24;
    }
    .dropdown-menu-custom .dropdown-item.text-danger:hover {
        background-color: #fef2f2;
        color: #dc2626 !important;
    }

    /* Style Avatar & Badge Admin */
    .avatar-img {
        width: 34px;
        height: 34px;
        object-fit: cover;
        border: 2px solid #e8d8c4;
    }
    .btn-admin-dash {
        background-color: rgba(255, 193, 7, 0.15);
        color: #ffc107 !important;
        border: 1px solid rgba(ffc107, 0.3);
        border-radius: 50rem;
        font-size: 0.85rem;
    }
    .btn-admin-dash:hover {
        background-color: #ffc107 !important;
        color: #000000 !important;
    }
</style>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom shadow-sm sticky-top">
    <div class="container">
        <!-- BRAND LOGO -->
        <a class="navbar-brand fw-bold text-uppercase text-white" href="../user/index.php">
            <img src="../assets/gambar/Logo_Project.jpeg" alt="Logo Kedaiku" onerror="this.src='../assets/gambar/logo.jpeg'">
            <span>Kedaiku</span>
        </a>

        <!-- TOGGLER MOBILE -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- MENU ITEMS -->
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>" href="../user/index.php">
                        <i class="fa-solid fa-house me-1"></i> Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'produk.php') ? 'active' : ''; ?>" href="../user/produk.php">
                        <i class="fa-solid fa-mug-hot me-1"></i> Produk
                    </a>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto align-items-lg-center gap-2 mt-2 mt-lg-0">
                <?php if (isset($_SESSION['username'])) : ?>
                    
                    <!-- Tombol Cepat Dashboard Admin (jika role admin) -->
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == "admin") : ?>
                        <li class="nav-item">
                            <a class="nav-link btn-admin-dash fw-semibold px-3" href="../admin/admin.php">
                                <i class="fa-solid fa-sliders me-1"></i> Dashboard Admin
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- User Profile Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-white d-flex align-items-center gap-2 fw-semibold" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <?php
                            $foto = !empty($_SESSION['foto']) ? $_SESSION['foto'] : 'default.png';
                            $fotoPath = "../assets/foto/" . $foto;
                            if (!file_exists($fotoPath)) {
                                $fotoPath = "../assets/foto/default.png";
                            }
                            ?>
                            <img src="<?php echo htmlspecialchars($fotoPath); ?>" class="rounded-circle avatar-img" alt="Foto Profil">
                            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        </a>
                        
                        <ul class="dropdown-menu dropdown-menu-custom dropdown-menu-end shadow border-0 mt-2" aria-labelledby="userDropdown">
                            <li>
                                <a class="dropdown-item d-flex align-items-center" href="../user/profil.php">
                                    <i class="fa-solid fa-user me-2 text-secondary" style="width: 20px;"></i> Profil Akun
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center" href="../user/pesanan.php">
                                    <i class="fa-solid fa-bag-shopping me-2 text-secondary" style="width: 20px;"></i> Riwayat Pesanan
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <a class="dropdown-item text-danger fw-semibold d-flex align-items-center" href="../user/logout.php">
                                    <i class="fa-solid fa-right-from-bracket me-2" style="width: 20px;"></i> Logout
                                </a>
                            </li>
                        </ul>
                    </li>

                <?php else : ?>
                    <!-- Opsi Login / Register jika belum login -->
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm px-4 rounded-pill fw-medium" href="../user/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light btn-sm px-4 rounded-pill text-dark fw-bold" href="../user/register.php" style="background-color: #e8d8c4; border: none;">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>