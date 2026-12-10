<?php
declare(strict_types=1);

/**
 * Render and process a dedicated staff portal login page (admin or owner).
 */
function handle_staff_login(mysqli $koneksi, array $config): void
{
    $role = $config['role'];
    $homeUrl = $config['home_url'];

    if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === $role) {
        header('Location: ' . $homeUrl);
        exit;
    }

    $error = null;
    if (isset($_POST['login'])) {
        require_valid_csrf();
        $result = portal_login(
            $koneksi,
            $role,
            (string)($_POST['username'] ?? ''),
            (string)($_POST['password'] ?? '')
        );
        if ($result['ok']) {
            header('Location: ' . $homeUrl);
            exit;
        }
        $error = $result['error'];
    }
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($config['page_title']) ?> - Kedaiku</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            background: #f4f0ec;
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .staff-card {
            background: #ffffff;
            border: none;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(86, 28, 36, 0.14);
            padding: 40px 35px;
            width: 100%;
            max-width: 440px;
        }
        .staff-logo {
            width: 76px;
            height: 76px;
            object-fit: cover;
            border-radius: 14px;
            margin-bottom: 14px;
            box-shadow: 0 6px 16px rgba(86, 28, 36, 0.16);
        }
        .portal-badge {
            display: inline-block;
            background: #fdf5e6;
            color: #561c24;
            border: 1px solid #e8d8c4;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            padding: 4px 12px;
            border-radius: 999px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .staff-title {
            font-family: 'Playfair Display', serif;
            color: #561c24;
            font-weight: 700;
            font-size: 1.75rem;
        }
        .form-label {
            color: #561c24;
            font-size: 0.9rem;
        }
        .input-group {
            border: 1px solid #ced4da;
            border-radius: 10px;
            background-color: #fff;
        }
        .input-group:focus-within {
            box-shadow: 0 0 0 0.25rem rgba(86, 28, 36, 0.2);
            border-color: #561c24;
        }
        .input-group-text {
            background-color: transparent;
            border: none;
            color: #561c24;
        }
        .form-control {
            border: none;
            padding: 12px 15px 12px 0;
            background-color: transparent;
        }
        .form-control:focus {
            box-shadow: none;
        }
        .btn-staff-login {
            background: #561c24;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.25s ease;
        }
        .btn-staff-login:hover {
            background: #6d2932;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(86, 28, 36, 0.28);
        }
    </style>
</head>
<body>
    <div class="card staff-card">
        <div class="text-center mb-4">
            <img src="../assets/gambar/Logo_Project.jpeg" alt="Logo Kedaiku" class="staff-logo" onerror="this.src='../assets/gambar/logo.jpeg'">
            <div><span class="portal-badge"><?= h($config['badge']) ?></span></div>
            <h1 class="staff-title mb-1"><?= h($config['heading']) ?></h1>
            <p class="text-muted small mb-0"><?= h($config['subtitle']) ?></p>
        </div>

        <?php if ($error !== null): ?>
            <div class="alert alert-danger text-center small rounded-3 fw-bold">
                <i class="fa-solid fa-triangle-exclamation me-2"></i><?= h($error) ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label fw-bold">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                </div>
            </div>

            <button type="submit" name="login" value="1" class="btn btn-staff-login w-100 shadow-sm">
                <i class="fa-solid fa-right-to-bracket me-2"></i><?= h($config['button_label']) ?>
            </button>
        </form>
    </div>
</body>
</html>
    <?php
}
