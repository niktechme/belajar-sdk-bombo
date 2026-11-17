<?php
/**
 * Mengubah status aktif akun untuk keperluan pengujian sesi.
 *
 * Pemakaian:
 *     php tests/lib/status-akun.php <username> <0|1>
 *
 * Contoh:
 *     php tests/lib/status-akun.php siswa1 0   # nonaktifkan
 *     php tests/lib/status-akun.php siswa1 1   # aktifkan kembali
 */

$akar = dirname(__DIR__, 2);

require __DIR__ . '/koneksi.php';

$username = (string) ($argv[1] ?? '');
$aktif    = (int) ($argv[2] ?? 1) === 1 ? 1 : 0;

if ($username === '') {
    fwrite(STDERR, "Nama pengguna wajib diisi.\n");
    exit(1);
}

$koneksi = koneksiBasisData();
$stmt    = $koneksi->prepare('UPDATE users SET is_active = ? WHERE username = ?');
$stmt->bind_param('is', $aktif, $username);
$stmt->execute();

$terpengaruh = $stmt->affected_rows;
$stmt->close();

if ($terpengaruh < 0) {
    fwrite(STDERR, "Gagal mengubah status akun.\n");
    exit(1);
}

echo "Status akun {$username} diatur menjadi is_active = {$aktif}.\n";

exit(0);
