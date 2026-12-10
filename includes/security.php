<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    require_once __DIR__ . '/session_bootstrap.php';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function require_valid_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(403);
        exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function require_role(string ...$roles): void
{
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', $roles, true)) {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        if (str_contains($script, '/admin/')) {
            header('Location: login.php');
        } elseif (str_contains($script, '/owner/')) {
            header('Location: login.php');
        } else {
            header('Location: login.php');
        }
        exit;
    }
}

function portal_login(mysqli $koneksi, string $expectedRole, string $username, string $password): array
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return ['ok' => false, 'error' => 'Username dan kata sandi wajib diisi.'];
    }

    $stmt = $koneksi->prepare('SELECT id, username, password, role, foto FROM users WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$row || !password_verify($password, $row['password'])) {
        return ['ok' => false, 'error' => 'Username atau kata sandi salah.'];
    }

    if (($row['role'] ?? '') !== $expectedRole) {
        $portalName = match ($row['role'] ?? '') {
            'admin' => 'Admin',
            'owner' => 'Owner',
            default => 'Pelanggan',
        };
        return [
            'ok' => false,
            'error' => "Akun ini terdaftar sebagai {$portalName}. Silakan masuk melalui halaman login {$portalName}.",
        ];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$row['id'];
    $_SESSION['username'] = $row['username'];
    $_SESSION['role'] = $row['role'];
    $_SESSION['foto'] = $row['foto'];

    return ['ok' => true, 'error' => null];
}

function portal_logout(string $redirectTo): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        require_once __DIR__ . '/session_bootstrap.php';
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: ' . $redirectTo);
    exit;
}

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
