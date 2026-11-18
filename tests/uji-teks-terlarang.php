<?php
/**
 * Uji regresi teks terlarang.
 *
 * Memastikan tidak ada kredensial demo yang tertinggal di kode aplikasi
 * (`app/`) maupun berkas publik (`public/`). Kredensial demo hanya boleh
 * berada pada seeder demo dan direktori `tests/`.
 *
 * Hasil dilaporkan sebagai SATU pemeriksaan per kata terlarang, bukan per
 * berkas, agar jumlah pemeriksaan tidak menggelembung mengikuti jumlah
 * berkas. Jumlah berkas yang dipindai dicetak terpisah.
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

// Kumpulkan dan baca seluruh berkas sekali saja.
$isiBerkas = [];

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

        $isiBerkas[$relatif] = $isi;
    }
}

$jumlahBerkas = count($isiBerkas);
$jumlahCek    = 0;
$jumlahGagal  = 0;
$kataGagal    = [];

foreach ($kataTerlarang as $kata) {
    $jumlahCek++;
    $pelanggaran = [];

    foreach ($isiBerkas as $relatif => $isi) {
        if (preg_match_all('/' . preg_quote($kata, '/') . '/i', $isi, $cocok, PREG_OFFSET_CAPTURE) === 0) {
            continue;
        }

        foreach ($cocok[0] as $temuan) {
            $baris = substr_count(substr($isi, 0, (int) $temuan[1]), "\n") + 1;

            $pelanggaran[] = "{$relatif}:{$baris}";
        }
    }

    if ($pelanggaran === []) {
        echo "[OK  ] Kata terlarang \"{$kata}\" tidak ditemukan\n";

        continue;
    }

    $jumlahGagal++;
    $kataGagal[$kata] = $pelanggaran;
    echo "[GAGAL] Kata terlarang \"{$kata}\" ditemukan pada "
        . count($pelanggaran) . " lokasi\n";
}

echo PHP_EOL . 'Berkas dipindai: ' . $jumlahBerkas . PHP_EOL;
echo 'Pengecualian: ' . implode(', ', $pengecualian) . PHP_EOL;

if ($kataGagal !== []) {
    echo PHP_EOL . 'RINCIAN PELANGGARAN:' . PHP_EOL;

    foreach ($kataGagal as $kata => $daftar) {
        echo "- {$kata}:" . PHP_EOL;

        foreach ($daftar as $lokasi) {
            echo "    {$lokasi}" . PHP_EOL;
        }
    }
}

echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal === 0 ? 0 : 1);
