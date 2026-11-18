<?php
/**
 * Uji layanan kredensial sekali tampil.
 *
 * Menguji:
 * 1. Token dibuat dan hanya dapat diambil satu kali.
 * 2. Kredensial kedaluwarsa setelah 15 menit (900 detik).
 * 3. Batas waktu masih berlaku pada detik ke-899.
 * 4. Token yang tidak dikenal ditolak.
 * 5. Data yang tidak lengkap dibuang saat normalisasi.
 *
 * Pemakaian:
 *     php tests/uji-kredensial.php
 */

require __DIR__ . '/lib/bootstrap-ci.php';

use App\Services\KredensialService;

$jumlahCek   = 0;
$jumlahGagal = 0;

function cek(string $nama, bool $kondisi, string $keterangan = ''): void
{
    global $jumlahCek, $jumlahGagal;

    $jumlahCek++;

    if ($kondisi) {
        echo '[OK  ] ' . $nama . PHP_EOL;

        return;
    }

    $jumlahGagal++;

    echo '[GAGAL] ' . $nama . ($keterangan === '' ? '' : ' - ' . $keterangan) . PHP_EOL;
}

$layanan = new KredensialService();
$daftar  = [[
    'nama'     => 'Pengguna Uji',
    'username' => 'uji-kredensial',
    'password' => 'Rahasia2026',
    'peran'    => 'guru',
    'kelas'    => '1',
]];

// 1. Token dan sekali tampil.
$token = $layanan->simpan('Kredensial Uji', $daftar);

cek('Token kredensial berbentuk 32 karakter heksadesimal', preg_match('/^[0-9a-f]{32}$/', $token) === 1);

$pertama = $layanan->ambil($token);

cek('Kredensial dapat diambil pertama kali', is_array($pertama));
cek('Kredensial memuat kata sandi yang benar', is_array($pertama) && $pertama['daftar'][0]['password'] === 'Rahasia2026');
cek('Kredensial tidak dapat diambil dua kali (refresh)', $layanan->ambil($token) === null);

// 2. Kedaluwarsa 900 detik.
$tokenKedaluwarsa = $layanan->simpan('Kredensial Kedaluwarsa', $daftar);
$semua            = session()->get('kredensial_sekali');
$semua[$tokenKedaluwarsa]['waktu'] = time() - 901;
session()->set('kredensial_sekali', $semua);

cek('Kredensial kedaluwarsa setelah 900 detik', $layanan->ambil($tokenKedaluwarsa) === null);

// 3. Batas waktu.
$tokenBatas = $layanan->simpan('Kredensial Batas Waktu', $daftar);
$semua      = session()->get('kredensial_sekali');
$semua[$tokenBatas]['waktu'] = time() - 899;
session()->set('kredensial_sekali', $semua);

cek('Kredensial masih berlaku pada detik ke-899', is_array($layanan->ambil($tokenBatas)));

// 4. Token tidak dikenal.
cek('Token tidak dikenal ditolak', $layanan->ambil('token-tidak-ada') === null);

// 5. Normalisasi.
$hasil = $layanan->normalisasi([
    ['nama' => 'Lengkap', 'username' => 'lengkap', 'password' => 'Sandi2026'],
    ['nama' => 'Tanpa Sandi', 'username' => 'tanpa-sandi', 'password' => ''],
    ['nama' => 'Tanpa Pengguna', 'username' => '', 'password' => 'Sandi2026'],
    'bukan-array',
]);

cek('Normalisasi hanya menyisakan data lengkap', count($hasil) === 1 && $hasil[0]['username'] === 'lengkap');
cek('Normalisasi mengisi kolom yang tidak ada dengan string kosong', $hasil[0]['peran'] === '' && $hasil[0]['kelas'] === '');

// 6. Penghapusan berkas kredensial sementara (tidak boleh menetap).
$folderKredensial = KredensialService::folderBerkas();

if (! is_dir($folderKredensial)) {
    @mkdir($folderKredensial, 0700, true);
}

$berkasLama = $folderKredensial . DIRECTORY_SEPARATOR . 'uji-kedaluwarsa-' . uniqid() . '.txt';
$berkasBaru = $folderKredensial . DIRECTORY_SEPARATOR . 'uji-berlaku-' . uniqid() . '.txt';

file_put_contents($berkasLama, "kredensial uji\n");
file_put_contents($berkasBaru, "kredensial uji\n");
touch($berkasLama, time() - 901);
touch($berkasBaru, time() - 899);

$pratinjau = KredensialService::bersihkanBerkasKedaluwarsa(null, true);

cek(
    'Pratinjau mendeteksi berkas kedaluwarsa tanpa menghapus',
    in_array($berkasLama, $pratinjau, true) && is_file($berkasLama)
);

$dihapus = KredensialService::bersihkanBerkasKedaluwarsa();

cek(
    'Berkas kredensial lebih dari 15 menit dihapus',
    ! is_file($berkasLama) && in_array($berkasLama, $dihapus, true)
);
cek(
    'Berkas kredensial yang masih berlaku tidak dihapus',
    is_file($berkasBaru) && ! in_array($berkasBaru, $dihapus, true)
);

@unlink($berkasBaru);

cek(
    'Berkas .htaccess di folder kredensial tidak ikut dihapus',
    is_file($folderKredensial . DIRECTORY_SEPARATOR . '.htaccess')
);

echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal === 0 ? 0 : 1);
