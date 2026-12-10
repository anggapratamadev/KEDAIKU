<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_ACTIVE) {
    return;
}

$scriptPath = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
$segments = array_values(array_filter(explode('/', trim($scriptPath, '/')), 'strlen'));
$portalIndex = null;
$portal = null;

foreach ($segments as $index => $segment) {
    if (in_array($segment, ['user', 'admin', 'owner'], true)) {
        $portalIndex = $index;
        $portal = $segment;
        break;
    }
}

if ($portal === null || $portalIndex === null) {
    $portal = 'user';
    $projectSegments = $segments;
} else {
    $projectSegments = array_slice($segments, 0, $portalIndex);
}

$projectPath = $projectSegments ? '/' . implode('/', $projectSegments) : '';
$cookiePath = $projectPath . '/' . $portal . '/';
$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && strtolower((string)$_SERVER['HTTPS']) !== 'off';

session_name('KEDAIKU_' . strtoupper($portal));
session_set_cookie_params([
    'lifetime' => 0,
    'path' => $cookiePath,
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
