<?php
/**
 * Uji statis aturan penulisan bank soal (Fase 5B).
 *
 * ATURAN:
 * - SELURUH penulisan ke tabel `soal`, `soal_opsi`, `soal_kunci`, dan
 *   `kuis_soal` HARUS melalui `App\Services\SoalService`.
 * - Uji ini gagal bila terdapat penulisan langsung (query builder, model,
 *   atau query mentah) ke tabel-tabel tersebut di luar service tersebut.
 *
 * PENGECUALIAN (dinyatakan terbuka agar mudah ditelaah):
 * - `app/Database/Migrations` — migrasi memang mengubah struktur dan isi
 *   tabel secara langsung.
 * - `app/Database/Seeds` — seeder memuat data contoh satu kali, bukan alur
 *   aplikasi.
 *
 * Pemakaian:
 *     php tests/uji-aturan-tulis.php
 */

$akar = dirname(__DIR__);

/**
 * Tabel yang seluruh penulisannya harus melalui SoalService.
 */
$tabelTerpantau = ['soal', 'soal_opsi', 'soal_kunci', 'kuis_soal'];

/**
 * Berkas yang diperbolehkan menulis tabel tersebut.
 */
$berkasDiizinkan = [realpath($akar . '/app/Services/SoalService.php')];

/**
 * Folder yang diperiksa.
 */
$folderDiperiksa = ['app/Controllers', 'app/Models', 'app/Services', 'app/Commands', 'app/Helpers', 'app/Views'];

/**
 * Nama method yang melakukan penulisan.
 */
$methodTulis = ['insert', 'insertBatch', 'update', 'delete', 'upsert', 'replace', 'save', 'truncate'];

// Peta model -> nama tabel (dibaca dari berkas model).
$petaModel = [];

foreach (glob($akar . '/app/Models/*.php') as $berkasModel) {
    $isi = (string) file_get_contents($berkasModel);

    if (preg_match('/class\s+(\w+)\s+extends\s+Model/', $isi, $cocok)
        && preg_match('/protected\s+\$table\s*=\s*[\'"]([^\'"]+)[\'"]/', $isi, $cocokTabel)
    ) {
        $petaModel[$cocok[1]] = $cocokTabel[1];
    }
}

$masalah    = [];
$jumlahCek = 0;

/**
 * Berkas PHP yang diperiksa beserta isi-nya.
 *
 * @return array<string, string>
 */
function kumpulkanBerkas(string $akar, array $folder): array
{
    $daftar = [];

    foreach ($folder as $folderRelatif) {
        $folderPenuh = $akar . '/' . $folderRelatif;

        if (! is_dir($folderPenuh)) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folderPenuh));

        foreach ($iterator as $berkas) {
            if (! $berkas->isFile() || $berkas->getExtension() !== 'php') {
                continue;
            }

            $lokasi = (string) $berkas;

            $daftar[$lokasi] = (string) file_get_contents($lokasi);
        }
    }

    return $daftar;
}

$berkas = kumpulkanBerkas($akar, $folderDiperiksa);

foreach ($berkas as $lokasi => $isi) {
    $relatif = str_replace($akar . DIRECTORY_SEPARATOR, '', $lokasi);

    if (in_array(realpath($lokasi), $berkasDiizinkan, true)) {
        continue;
    }

    // Peta variabel/properti -> kelas model.
    $petaVariabel = [];

    if (preg_match_all('/\$this->(\w+)\s*=\s*new\s+(\w+)\(/', $isi, $cocok, PREG_SET_ORDER)) {
        foreach ($cocok as $temu) {
            $petaVariabel['this->' . $temu[1]] = $temu[2];
        }
    }

    if (preg_match_all('/\$(\w+)\s*=\s*new\s+(\w+)\(/', $isi, $cocok, PREG_SET_ORDER)) {
        foreach ($cocok as $temu) {
            $petaVariabel[$temu[1]] = $temu[2];
        }
    }

    // 1. Penulisan melalui model.
    foreach ($methodTulis as $method) {
        if (! preg_match_all('/(\$[\w]+(?:->\w+)*)\s*->\s*' . $method . '\s*\(/', $isi, $cocok, PREG_SET_ORDER)) {
            continue;
        }

        foreach ($cocok as $temu) {
            // Nama variabel pada polapenulisan selalu diawali tanda dolar.
            $penerima = ltrim($temu[1], '$');
            $kelas    = $petaVariabel[$penerima] ?? null;

            if ($kelas === null) {
                continue;
            }

            $tabel = $petaModel[$kelas] ?? null;

            if ($tabel !== null && in_array($tabel, ['soal', 'soal_opsi', 'soal_kunci', 'kuis_soal'], true)) {
                $jumlahCek++;

                $masalah[] = sprintf(
                    '%s menulis tabel `%s` melalui %s->%s(). Penulisan harus lewat App\Services\SoalService.',
                    $relatif,
                    $tabel,
                    $kelas,
                    $method
                );
            }
        }
    }

    // 2. Penulisan melalui query builder pada tabel yang dipantau.
    $pernyataan = preg_split('/;\s*\R/', $isi);

    foreach ($pernyataan as $pernyataanSatu) {
        if (! preg_match('/->\s*table\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $pernyataanSatu, $cocokTabel)) {
            continue;
        }

        $tabel = $cocokTabel[1];

        if (! in_array($tabel, ['soal', 'soal_opsi', 'soal_kunci', 'kuis_soal'], true)) {
            continue;
        }

        foreach ($methodTulis as $method) {
            if (preg_match('/->\s*' . $method . '\s*\(/', $pernyataanSatu)) {
                $jumlahCek++;

                $masalah[] = sprintf(
                    '%s menulis tabel `%s` melalui query builder (->%s()). Penulisan harus lewat App\Services\SoalService.',
                    $relatif,
                    $tabel,
                    $method
                );

                break;
            }
        }
    }

    // 3. Penulisan melalui query mentah.
    if (preg_match_all('/->\s*query\(\s*([\'"`])(.{0,400}?)\1/s', $isi, $cocok, PREG_SET_ORDER)) {
        foreach ($cocok as $temu) {
            $sql = $temu[2];

            if (! preg_match('/\b(INSERT|UPDATE|DELETE|REPLACE|TRUNCATE)\b/i', $sql)) {
                continue;
            }

            foreach (['soal', 'soal_opsi', 'soal_kunci', 'kuis_soal'] as $tabel) {
                if (preg_match('/\b' . $tabel . '\b/i', $sql)) {
                    $jumlahCek++;

                    $masalah[] = sprintf(
                        '%s menulis tabel `%s` melalui query mentah. Penulisan harus lewat App\Services\SoalService.',
                        $relatif,
                        $tabel
                    );

                    break;
                }
            }
        }
    }
}

// 4. Service pengatur harus tersedia.
$jumlahCek++;

if (! is_file($akar . '/app/Services/SoalService.php')) {
    $masalah[] = 'App\Services\SoalService.php tidak ditemukan.';
}

// ---------------------------------------------------------------------------
// Hasil.
// ---------------------------------------------------------------------------
if ($masalah === []) {
    echo 'Seluruh penulisan bank soal melewati App\Services\SoalService (' . $jumlahCek . ' pemeriksaan).' . PHP_EOL;

    exit(0);
}

echo 'MASALAH ATURAN TULIS (' . $jumlahCek . ' pemeriksaan, ' . count($masalah) . ' gagal):' . PHP_EOL;

foreach ($masalah as $m) {
    echo '  - ' . $m . PHP_EOL;
}

exit(1);
