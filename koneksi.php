<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$configPath = __DIR__ . '/config.database.php';
$dbConfig = require is_file($configPath) ? $configPath : __DIR__ . '/config.database.example.php';
$koneksi = new mysqli(
    $dbConfig['host'],
    $dbConfig['username'],
    $dbConfig['password'],
    $dbConfig['database'],
    (int)($dbConfig['port'] ?? 3306)
);
$koneksi->set_charset('utf8mb4');
