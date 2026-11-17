<?php
/**
 * Koneksi basis data untuk skrip pembantu pengujian.
 *
 * Nilai koneksi diambil dari variabel lingkungan sistem, kemudian dari
 * berkas `.env` pada akar proyek.
 */

/**
 * Mengambil nilai konfigurasi: variabel lingkungan lebih dahulu,
 * kemudian berkas .env pada akar proyek.
 */
function nilaiLingkungan(string $nama, string $cadangan = ''): string
{
    foreach ([$_ENV[$nama] ?? null, $_SERVER[$nama] ?? null, getenv($nama)] as $kandidat) {
        if (is_string($kandidat) && $kandidat !== '') {
            return $kandidat;
        }
    }

    $berkas = dirname(__DIR__, 2) . '/.env';

    if (is_file($berkas)) {
        foreach (file($berkas) as $baris) {
            $baris = trim($baris);

            if ($baris === '' || str_starts_with($baris, '#') || ! str_contains($baris, '=')) {
                continue;
            }

            [$kunci, $isi] = explode('=', $baris, 2);
            $kunci = trim($kunci);
            $isi   = trim(trim($isi), "\"'");

            if ($kunci === $nama) {
                return $isi;
            }
        }
    }

    return $cadangan;
}

/**
 * Membuka koneksi ke basis data aplikasi.
 */
function koneksiBasisData(): mysqli
{
    $hostname = nilaiLingkungan('database.default.hostname', '127.0.0.1');
    $username = nilaiLingkungan('database.default.username', 'root');
    $password = nilaiLingkungan('database.default.password', '');
    $database = nilaiLingkungan('database.default.database', 'ebelajar_sdk_bombo');

    mysqli_report(MYSQLI_REPORT_OFF);
    $koneksi = @new mysqli($hostname, $username, $password, $database);

    if ($koneksi->connect_errno) {
        fwrite(STDERR, "Tidak dapat terhubung ke basis data: {$koneksi->connect_error}\n");

        exit(2);
    }

    $koneksi->set_charset('utf8mb4');

    return $koneksi;
}
