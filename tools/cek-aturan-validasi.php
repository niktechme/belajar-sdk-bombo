<?php
/**
 * Memeriksa aturan validasi yang dipakai pada method rules() di seluruh
 * model terhadap daftar aturan yang tersedia pada CodeIgniter 4.
 */
require dirname(__DIR__) . '/vendor/autoload.php';

$ruleSets = [
    CodeIgniter\Validation\StrictRules\Rules::class,
    CodeIgniter\Validation\StrictRules\FormatRules::class,
    CodeIgniter\Validation\StrictRules\FileRules::class,
    CodeIgniter\Validation\StrictRules\CreditCardRules::class,
    App\Validation\Rules\ExistsRule::class,
];

$tersedia = [];

foreach ($ruleSets as $set) {
    foreach ((new ReflectionClass($set))->getMethods(ReflectionMethod::IS_PUBLIC) as $metode) {
        if ($metode->getName() !== '__construct') {
            $tersedia[strtolower($metode->getName())] = true;
    }

    // Aturan khusus yang ditangani langsung oleh layanan validasi.
    $tersedia['permit_empty'] = true;
    $tersedia['required_if'] = true;
    $tersedia['required_if_not'] = true;
    if (false) {
        }
    }
}

$folder = dirname(__DIR__) . '/app';
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder));
$dipakai  = [];

foreach ($iterator as $berkas) {
    if ($berkas->getExtension() !== 'php') {
        continue;
    }

    $isi = file_get_contents($berkas->getPathname());
    $rel = str_replace('\\', '/', str_replace(dirname(__DIR__) . '/', '', $berkas->getPathname()));

    // Ambil isi method rules() saja.
    if (preg_match_all('/function rules\(.*?\n    \}/s', $isi, $blok) === 0) {
        continue;
    }

    foreach ($blok[0] as $method) {
        preg_match_all("/'([a-zA-Z_]+)'\s*=>\s*'([^']+)'/", $method, $cocok);

        foreach ($cocok[2] as $aturan) {
            foreach (explode('|', $aturan) as $bagian) {
                $nama = strtolower(trim(preg_replace('/\[.*$/', '', $bagian)));

                if ($nama === '' || ! preg_match('/^[a-z_]+$/', $nama)) {
                    continue;
                }

                $dipakai[$nama][$rel] = true;
            }
        }
    }
}

$perluDiperiksa = array_diff(array_keys($dipakai), array_keys($tersedia));

if ($perluDiperiksa === []) {
    echo 'SEMUA aturan validasi tersedia pada CodeIgniter 4.' . PHP_EOL;
    echo 'Jumlah aturan berbeda yang dipakai: ' . count($dipakai) . PHP_EOL;
    echo 'Daftar: ' . implode(', ', array_keys($dipakai)) . PHP_EOL;

    exit(0);
}

echo 'ATURAN YANG TIDAK DIKENAL:' . PHP_EOL;

foreach ($perluDiperiksa as $aturan) {
    echo '  - ' . $aturan . ' (pada: ' . implode(', ', array_keys($dipakai[$aturan])) . ')' . PHP_EOL;
}

exit(1);
