<?php
declare(strict_types=1);

/**
 * Muat peta provinsi -> daftar kota/kabupaten Indonesia dari berkas JSON lokal.
 *
 * @return array<string, array<int, string>>
 */
function wilayah_indonesia_map(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $path = __DIR__ . '/../assets/data/wilayah_indonesia.json';
    $raw = is_file($path) ? file_get_contents($path) : false;
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    $cache = is_array($decoded) ? $decoded : [];

    return $cache;
}

/**
 * Validasi pasangan provinsi dan kota/kabupaten terhadap dataset wilayah Indonesia.
 */
function is_valid_wilayah(string $provinsi, string $kota): bool
{
    $map = wilayah_indonesia_map();
    if (!isset($map[$provinsi]) || !is_array($map[$provinsi])) {
        return false;
    }
    return in_array($kota, $map[$provinsi], true);
}

/**
 * Format alamat lengkap gabungan dari detail jalan, kota/kabupaten, dan provinsi.
 */
function format_alamat_lengkap(?string $alamatDetail, ?string $kota, ?string $provinsi): string
{
    $parts = array_filter([
        trim((string)$alamatDetail),
        trim((string)$kota),
        trim((string)$provinsi),
    ], static fn(string $part): bool => $part !== '');

    return implode(', ', $parts);
}
