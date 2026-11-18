<?php
/**
 * Koneksi basis data untuk skrip pembantu pengujian.
 *
 * Koneksi HANYA boleh menuju basis data uji yang ditetapkan pada
 * `.env.testing` (grup `database.tests`). Berkas ini menolak berjalan
 * bila basis data bukan basis data uji.
 */

require_once __DIR__ . '/lingkungan-uji.php';

/**
 * Mengambil nilai konfigurasi uji.
 */
function nilaiLingkungan(string $nama, string $cadangan = ''): string
{
    return nilaiUji($nama, $cadangan);
}

/**
 * Membuka koneksi ke basis data uji.
 */
function koneksiBasisData(): mysqli
{
    muatLingkunganUji();

    $hostname = nilaiUji('database.tests.hostname', '127.0.0.1');
    $username = nilaiUji('database.tests.username', '');
    $password = nilaiUji('database.tests.password', '');
    $database = nilaiUji('database.tests.database');
    $port     = (int) nilaiUji('database.tests.port', '3306');

    pastikanNamaBasisDataUji($database);

    mysqli_report(MYSQLI_REPORT_OFF);
    $koneksi = @new mysqli($hostname, $username, $password, $database, $port);

    if ($koneksi->connect_errno) {
        fwrite(STDERR, "Tidak dapat terhubung ke basis data uji: {$koneksi->connect_error}\n");

        exit(2);
    }

    $koneksi->set_charset('utf8mb4');

    // Pemeriksaan terakhir: pastikan server benar-benar memakai basis data uji.
    $hasil = $koneksi->query('SELECT DATABASE() AS nama');
    $nama  = $hasil instanceof mysqli_result ? (string) ($hasil->fetch_assoc()['nama'] ?? '') : '';

    if ($nama !== $database) {
        fwrite(STDERR, "PENGUJIAN DIHENTIKAN: koneksi terhubung ke basis data '{$nama}', seharusnya '{$database}'.\n");

        exit(3);
    }

    return $koneksi;
}
