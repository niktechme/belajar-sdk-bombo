<?php
/**
 * Menyiapkan kembali data uji ke kondisi awal.
 *
 * Dipanggil oleh tests/run-tests.ps1 sebelum setiap skrip uji dijalankan
 * agar hasil uji tidak bergantung pada skrip sebelumnya:
 * - Kata sandi akun administrator dan akun demo dikembalikan.
 * - Status "wajib ganti kata sandi" dikembalikan sesuai perannya.
 * - Data tahun ajaran dikembalikan menjadi dua semester yang berbeda.
 *
 * Pemakaian:
 *     php tests/lib/reset-data-uji.php
 */

$akar = dirname(__DIR__, 2);

require $akar . '/vendor/autoload.php';
require __DIR__ . '/koneksi.php';
require __DIR__ . '/bersihkan-impor-uji.php';

$koneksi = koneksiBasisData();

/**
 * Mengembalikan kata sandi sekumpulan akun.
 *
 * @param list<array{username: string, sandi: string, wajib: int}> $akun
 */
function resetAkun(mysqli $koneksi, array $akun): void
{
    foreach ($akun as $data) {
        $hash  = password_hash($data['sandi'], PASSWORD_DEFAULT);
        $wajib = $data['wajib'];

        $stmt = $koneksi->prepare(
            'UPDATE users SET password_hash = ?, must_change_password = ?, is_active = 1 WHERE username = ?'
        );
        $stmt->bind_param('sis', $hash, $wajib, $data['username']);
        $stmt->execute();
        $stmt->close();
    }
}

resetAkun($koneksi, [
    ['username' => 'admin', 'sandi' => 'admin123', 'wajib' => 1],
    ['username' => 'guru1', 'sandi' => 'guru123', 'wajib' => 1],
    ['username' => 'guru2', 'sandi' => 'guru123', 'wajib' => 1],
    ['username' => 'siswa1', 'sandi' => 'siswa123', 'wajib' => 0],
    ['username' => 'siswa2', 'sandi' => 'siswa123', 'wajib' => 0],
    ['username' => 'siswa3', 'sandi' => 'siswa123', 'wajib' => 0],
    ['username' => 'siswa4', 'sandi' => 'siswa123', 'wajib' => 0],
    ['username' => 'penilai1', 'sandi' => 'penilai123', 'wajib' => 1],
    ['username' => 'penilai2', 'sandi' => 'penilai123', 'wajib' => 1],
]);

// Tahun ajaran: semester 1 aktif, semester 2 tidak aktif.
$hasil = $koneksi->query('SELECT id FROM tahun_ajaran ORDER BY id ASC');
$ids   = [];

while ($baris = $hasil->fetch_assoc()) {
    $ids[] = (int) $baris['id'];
}

if (isset($ids[0])) {
    $koneksi->query("UPDATE tahun_ajaran SET tahun = '2025/2026', semester = 1, is_active = 1 WHERE id = {$ids[0]}");
}

if (isset($ids[1])) {
    $koneksi->query("UPDATE tahun_ajaran SET tahun = '2025/2026', semester = 2, is_active = 0 WHERE id = {$ids[1]}");
}

// Hapus sisa kelas uji.
$koneksi->query("DELETE FROM kelas WHERE nama = '99'");

// Hapus sisa siswa uji Fase 3 beserta akunnya agar pengujian dapat diulang.
$koneksi->query("DELETE FROM siswa WHERE nisn = '0099999111'");
$koneksi->query("DELETE FROM users WHERE username = '0099999111'");

// Hapus sisa data uji Fase 8: kategori kelayakan dan cadangan basis data.
$koneksi->query("DELETE FROM kategori_kelayakan WHERE nama LIKE 'UJI8%'");

$hasil = $koneksi->query("SELECT path FROM db_backup WHERE nama_file LIKE 'uji8-%'");

if ($hasil instanceof mysqli_result) {
    while ($baris = $hasil->fetch_assoc()) {
        $berkas = $akar . '/writable/backups/' . basename((string) $baris['path']);

        if (is_file($berkas)) {
            @unlink($berkas);
        }
    }
}

$koneksi->query("DELETE FROM db_backup WHERE nama_file LIKE 'uji8-%'");

// Hapus sisa impor data sekolah dan kembalikan kelas 3A–6A menjadi 3–6.
bersihkanImporUji($koneksi, $akar);

echo "Data uji dikembalikan ke kondisi awal.\n";

exit(0);
