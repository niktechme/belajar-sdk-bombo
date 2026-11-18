<?php
/**
 * Uji regresi teks terlarang.
 *
 * Memastikan tidak ada kredensial demo yang tertinggal di kode aplikasi
 * (`app/`) maupun berkas publik (`public/`). Kredensial demo hanya boleh
 * berada pada seeder demo dan direktori `tests/`.
 *
 * Pengecualian yang disengaja dan dibatasi per berkas:
 * - `app/Database/Seeds/DemoSeeder.php`, `DemoAdminSeeder.php`,
 *   `GuruSiswaSeeder.php`: seeder data demo (hanya berjalan di luar
 *   lingkungan produksi).
 * - `app/Services/KebijakanSandiService.php`: daftar kata sandi yang
 *   DITOLAK. Keberadaan teks di sini justru mencegah pemakaian kata sandi
 *   tersebut, bukan membocorkan kredensial.
 *
 * Pengecualian dicocokkan dengan path relatif persis (bukan pola atau
 * awalan folder), sehingga berkas lain di `app/` dan `public/` tetap
 * diperiksa. Jangan memperluas pengecualian tanpa alasan tertulis.
 *
 * Pemakaian:
 *     php tests/uji-teks-terlarang.php
 */

$akar = dirname(__DIR__);

$kataTerlarang = [
    'admin123',
    'guru123',
    'siswa123',
    'penilai123',
    'akun percobaan',
];

// Hanya berkas berikut yang dikecualikan. `KebijakanSandiService.php`
// berisi daftar kata sandi yang DITOLAK, sehingga teksnya harus ada.
$pengecualian = [
    'app/Database/Seeds/DemoSeeder.php',
    'app/Database/Seeds/DemoAdminSeeder.php',
    'app/Database/Seeds/GuruSiswaSeeder.php',
    'app/Services/KebijakanSandiService.php',
];

$folder = [
    $akar . '/app',
    $akar . '/public',
];

$ekstensiTeks = [
    'php', 'js', 'css', 'html', 'htm', 'json', 'txt', 'md', 'xml',
    'htaccess', 'env', 'example', 'sql', 'ini', 'yml', 'yaml',
];

/**
 * Mengumpulkan seluruh berkas teks di dalam folder secara rekursif.
 *
 * @return list<string> Path absolut.
 */
function kumpulkanBerkas(string $folder, array $ekstensi): array
{
    $hasil = [];

    if (! is_dir($folder)) {
        return $hasil;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $berkas) {
        if (! $berkas->isFile()) {
            continue;
        }

        $nama = $berkas->getFilename();

        // Berkas tersembunyi seperti .htaccess tetap diperiksa.
        $bagian = $nama === '' ? [] : explode('.', $nama);
        $ext    = strtolower((string) end($bagian));

        if ($nama !== '' && $nama[0] === '.') {
            $ext = strtolower(ltrim($nama, '.'));
        }

        if (! in_array($ext, $ekstensi, true)) {
            continue;
        }

        $hasil[] = $berkas->getPathname();
    }

    sort($hasil);

    return $hasil;
}

$jumlahCek   = 0;
$jumlahGagal = 0;
$pelanggaran = [];

foreach ($folder as $akarFolder) {
    foreach (kumpulkanBerkas($akarFolder, $ekstensiTeks) as $berkas) {
        $relatif = str_replace('\\', '/', substr($berkas, strlen($akar) + 1));

        if (in_array($relatif, $pengecualian, true)) {
            continue;
        }

        $isi = @file_get_contents($berkas);

        if (! is_string($isi) || $isi === '') {
            continue;
        }

        $jumlahCek++;

        foreach ($kataTerlarang as $kata) {
            $posisi = stripos($isi, $kata);

            if ($posisi === false) {
                continue;
            }

            $sebelum = substr($isi, 0, $posisi);
            $baris   = substr_count($sebelum, "\n") + 1;

            $pelanggaran[] = "{$relatif}:{$baris} memuat \"{$kata}\"";
        }
    }
}

if ($pelanggaran !== []) {
    $jumlahGagal = count($pelanggaran);

    echo "UJI TEKS TERLARANG GAGAL:\n";

    foreach ($pelanggaran as $item) {
        echo "  - {$item}\n";
    }
} else {
    echo "Uji teks terlarang lulus: {$jumlahCek} berkas diperiksa, tidak ada kredensial demo.\n";
    echo 'Pengecualian: ' . implode(', ', $pengecualian) . "\n";
}

echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal === 0 ? 0 : 1);
