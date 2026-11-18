<?php
/**
 * Uji override kredensial migrasi pada basis data uji.
 *
 * Latar belakang:
 * Perintah `env 'database.default.username=...' php spark migrate` TIDAK
 * mengubah koneksi pada lingkungan ini. CodeIgniter memuat ulang `.env`
 * melalui DotEnv, sedangkan PHP tidak memasukkan nama environment variable
 * bertitik (`database.default.username`) ke `$_ENV`. Akibatnya nilai dari
 * `.env` tetap menang.
 *
 * Uji ini membuktikan dua hal:
 * 1. Cara `env VAR=... php spark ...` diabaikan (migrasi tetap memakai
 *    kredensial `.env`).
 * 2. Cara yang terbukti: ubah `.env` sementara, jalankan migrasi, lalu
 *    kembalikan `.env` persis seperti semula.
 *
 * Keamanan:
 * - Basis data aplikasi TIDAK PERNAH disentuh.
 * - Sebelum migrasi nyata, uji memakai kredensial uji yang salah dan hanya
 *   menjalankan `migrate:status`. Bila ternyata berhasil (berarti koneksi
 *   jatuh ke basis data aplikasi), uji dihentikan sebelum `migrate`.
 * - `.env` dicadangkan sebagai byte dan hash SHA-256 diperiksa setelah
 *   pemulihan.
 *
 * Pemakaian:
 *     php tests/uji-override-migrasi.php
 */

require_once __DIR__ . '/lib/lingkungan-uji.php';

$uji = muatLingkunganUji();

$akar      = dirname(__DIR__);
$berkasEnv = $akar . DIRECTORY_SEPARATOR . '.env';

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

/**
 * Menjalankan perintah dengan lingkungan tambahan.
 *
 * @param list<string>          $perintah
 * @param array<string, string> $tambahan
 *
 * @return array{kode: int, keluaran: string}
 */
function jalankan(array $perintah, string $akar, array $tambahan = []): array
{
    $lingkungan = null;

    if ($tambahan !== []) {
        $lingkungan = getenv();

        foreach ($tambahan as $kunci => $nilai) {
            $lingkungan[$kunci] = $nilai;
        }
    }

    $deskriptor = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $proses = proc_open($perintah, $deskriptor, $pipa, $akar, $lingkungan);

    if (! is_resource($proses)) {
        return ['kode' => 255, 'keluaran' => 'proc_open gagal'];
    }

    fclose($pipa[0]);

    $keluaran = (string) stream_get_contents($pipa[1]);
    $galat    = (string) stream_get_contents($pipa[2]);

    fclose($pipa[1]);
    fclose($pipa[2]);

    $kode = proc_close($proses);

    return ['kode' => $kode, 'keluaran' => $keluaran . $galat];
}

/**
 * Mengubah satu nilai pada teks .env. Menambahkan baris bila belum ada.
 */
function setNilaiEnv(string $teks, string $kunci, string $nilai): string
{
    $pola  = '/^' . preg_quote($kunci, '/') . '\s*=.*$/m';
    $baris = $kunci . ' = ' . $nilai;

    if (preg_match($pola, $teks) === 1) {
        return (string) preg_replace($pola, $baris, $teks, 1);
    }

    return rtrim($teks, "\r\n") . PHP_EOL . $baris . PHP_EOL;
}

$dbUji = (string) ($uji['database.tests.database'] ?? '');

pastikanNamaBasisDataUji($dbUji);

if (! is_file($berkasEnv)) {
    fwrite(STDERR, "Berkas .env tidak ditemukan.\n");
    exit(2);
}

$asli = (string) file_get_contents($berkasEnv);
$hash = hash('sha256', $asli);

if (preg_match('/^CI_ENVIRONMENT\s*=\s*(\S+)/m', $asli, $cocok) !== 1
    || ! in_array(trim($cocok[1], "'\""), ['development', 'testing'], true)) {
    fwrite(STDERR, "Uji ini hanya dijalankan pada .env development/testing.\n");
    exit(2);
}

$kredensialUji = [
    'database.tests.hostname' => (string) ($uji['database.tests.hostname'] ?? '127.0.0.1'),
    'database.tests.port'     => (string) ($uji['database.tests.port'] ?? '3306'),
    'database.tests.database' => $dbUji,
    'database.tests.username' => (string) ($uji['database.tests.username'] ?? ''),
    'database.tests.password' => (string) ($uji['database.tests.password'] ?? ''),
];

$dasar = setNilaiEnv($asli, 'database.defaultGroup', 'tests');

foreach ($kredensialUji as $kunci => $nilai) {
    $dasar = setNilaiEnv($dasar, $kunci, $nilai);
}

$denganSandiSalah = setNilaiEnv($dasar, 'database.tests.username', 'tidak_ada_user_uji');
$denganSandiSalah = setNilaiEnv($denganSandiSalah, 'database.tests.password', 'salah');

$migrasi = [PHP_BINARY, 'spark', 'migrate'];
$status  = [PHP_BINARY, 'spark', 'migrate:status'];

$dipulihkan = false;

try {
    // 1. Kredensial salah + migrate:status. Bila berhasil, koneksi tidak
    //    memakai grup tests sehingga uji dihentikan sebelum migrate.
    file_put_contents($berkasEnv, $denganSandiSalah);

    $salah = jalankan($status, $akar);
    $teksSalah = strtolower($salah['keluaran']);

    cek(
        'Kredensial .env sementara benar-benar dipakai (kredensial salah ditolak)',
        $salah['kode'] !== 0
        && (str_contains($teksSalah, 'access denied') || str_contains($teksSalah, 'unable to connect')),
        'kode ' . $salah['kode'] . ', keluaran: ' . trim(mb_substr($salah['keluaran'], 0, 200))
    );

    if ($salah['kode'] === 0) {
        throw new RuntimeException(
            'Kredensial .env sementara tidak dipakai; koneksi mungkin jatuh ke basis data aplikasi. '
            . 'Migrasi nyata dibatalkan.'
        );
    }

    // 2. Kredensial uji yang benar.
    file_put_contents($berkasEnv, $dasar);

    $benar = jalankan($migrasi, $akar);

    cek('Migrasi berhasil dengan kredensial .env sementara', $benar['kode'] === 0, 'kode ' . $benar['kode']);
    cek(
        'Migrasi melaporkan selesai',
        str_contains($benar['keluaran'], 'Migrations complete') || str_contains($benar['keluaran'], 'No migrations'),
        trim(mb_substr($benar['keluaran'], 0, 200))
    );

    // 3. Metode `env VAR=...` diabaikan. Kredensial di .env sudah benar,
    //    lalu environment variable dibuat salah. Bila override berlaku,
    //    migrasi akan gagal. Kenyataannya migrasi tetap berhasil.
    $envSalah = jalankan($migrasi, $akar, [
        'database.tests.username' => 'tidak_ada_user_uji',
        'database.tests.password' => 'salah',
        'database.tests.port'     => '3307',
    ]);

    cek(
        'Metode env VAR=... diabaikan (migrasi tetap berhasil)',
        $envSalah['kode'] === 0,
        'kode ' . $envSalah['kode'] . ' - bila gagal, dokumentasi harus memakai metode env'
    );
} finally {
    file_put_contents($berkasEnv, $asli);

    $dipulihkan = hash('sha256', (string) file_get_contents($berkasEnv)) === $hash;
}

cek('Berkas .env dipulihkan persis seperti semula', $dipulihkan);

if (! $dipulihkan) {
    fwrite(STDERR, "PERINGATAN: .env tidak pulih. Pulihkan dari cadangan sebelum melanjutkan.\n");
}

echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal === 0 ? 0 : 1);
