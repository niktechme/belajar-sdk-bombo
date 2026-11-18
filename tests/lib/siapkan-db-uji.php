<?php
/**
 * Menyiapkan basis data uji (membuat bila belum ada).
 *
 * Skrip ini HANYA membuat basis data uji dari `.env.testing`. Nama basis
 * data wajib berakhiran `_test` dan berbeda dari basis data aplikasi.
 *
 * Pemakaian:
 *     php tests/lib/siapkan-db-uji.php
 */

require_once __DIR__ . '/lingkungan-uji.php';

$nilai = muatLingkunganUji();

$hostname = $nilai['database.tests.hostname'] ?? '127.0.0.1';
$username = $nilai['database.tests.username'] ?? '';
$password = $nilai['database.tests.password'] ?? '';
$database = $nilai['database.tests.database'] ?? '';
$port     = (int) ($nilai['database.tests.port'] ?? 3306);

pastikanNamaBasisDataUji($database);

mysqli_report(MYSQLI_REPORT_OFF);

$koneksi = @new mysqli($hostname, $username, $password, '', $port);

if ($koneksi->connect_errno) {
    fwrite(STDERR, "Tidak dapat terhubung ke server basis data: {$koneksi->connect_error}\n");
    exit(2);
}

$koneksi->set_charset('utf8mb4');
$namaAman = $koneksi->real_escape_string($database);

$koneksi->query(
    "CREATE DATABASE IF NOT EXISTS `{$namaAman}` "
    . 'CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci'
);

if ($koneksi->errno !== 0) {
    fwrite(STDERR, "Gagal menyiapkan basis data uji: {$koneksi->error}\n");
    exit(2);
}

$koneksi->close();

echo "Basis data uji '{$database}' siap.\n";

exit(0);
