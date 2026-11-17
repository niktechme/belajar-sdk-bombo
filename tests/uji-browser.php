<?php
/**
 * Uji tampilan berbasis peramban (headless).
 *
 * Memastikan tidak ada galat JavaScript dan indikator pemrosesan
 * DataTables tidak menggantung pada halaman.
 *
 * Halaman uji hanya tersedia pada lingkungan pengembangan
 * (rute `uji-halaman`).
 *
 * Pemakaian:
 *     php tests/uji-browser.php
 */

$akar = dirname(__DIR__);

$baseUrl = getenv('E_BASE_URL') ?: 'http://localhost:8080';

// 1. Cari peramban yang mendukung mode headless.
$browser = null;

foreach ([
    'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',
    'C:\Program Files\Microsoft\Edge\Application\msedge.exe',
    'C:\Program Files\Google\Chrome\Application\chrome.exe',
    'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',
] as $kandidat) {
    if (is_file($kandidat)) {
        $browser = $kandidat;

        break;
    }
}

if ($browser === null) {
    echo "Peramban headless tidak tersedia. Uji tampilan dilewati.\n";

    exit(0);
}

// 2. Jalankan peramban tanpa antarmuka dan ambil DOM hasilnya.
$berkasDom = sys_get_temp_dir() . '/uji-browser-' . uniqid() . '.html';
$profil    = sys_get_temp_dir() . '/uji-browser-profil-' . uniqid();

$perintah = escapeshellarg($browser)
    . ' --headless=new --disable-gpu --no-sandbox --disable-dev-shm-usage'
    . ' --user-data-dir=' . escapeshellarg($profil)
    . ' --virtual-time-budget=12000 --dump-dom '
    . escapeshellarg($baseUrl . '/uji-halaman');

$sungai = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';

$dom = shell_exec($perintah . ' 2>' . $sungai);

@unlink($berkasDom);
@rmdir($profil);

if (! is_string($dom) || trim($dom) === '') {
    fwrite(STDERR, "Gagal menjalankan peramban headless.\n");

    exit(2);
}

file_put_contents($berkasDom, $dom);

// 3. Periksa hasilnya.
$galat = [];

if (preg_match('/<div id="debugError">([^<]*)<\/div>/', $dom, $cocok)) {
    $galat[] = 'Terdapat galat JavaScript: ' . trim($cocok[1]);
}

if (preg_match('/<div[^>]*dt-processing[^>]*style="([^"]*)"/', $dom, $cocok)) {
    if (strpos($cocok[1], 'display: none') === false) {
        $galat[] = 'Indikator pemrosesan DataTables masih terlihat: ' . trim($cocok[1]);
    }
}

if (strpos($dom, 'tableUji') === false) {
    $galat[] = 'Tabel uji tidak ditemukan pada DOM.';
}

if (strpos($dom, 'overlay-proses') === false) {
    $galat[] = 'Elemen overlay proses tidak ditemukan pada layout.';
}

if (preg_match('/<div id="fontStatus">([^<]*)<\/div>/', $dom, $cocok)) {
    if (strpos($cocok[1], 'true') === false) {
        $galat[] = 'Font ikon editor tidak termuat: ' . trim($cocok[1]);
    }
} else {
    $galat[] = 'Status pemuatan font ikon editor tidak ditemukan pada DOM.';
}

if (preg_match('/<div id="csrfStatus">([^<]*)<\/div>/', $dom, $cocok)) {
    if (strpos($cocok[1], 'true') === false) {
        $galat[] = 'Token CSRF tidak tersinkron ke input form: ' . trim($cocok[1]);
    }
} else {
    $galat[] = 'Status sinkronisasi token CSRF tidak ditemukan pada DOM.';
}

@unlink($berkasDom);

if ($galat !== []) {
    echo "UJI TAMPILAN GAGAL:\n";

    foreach ($galat as $item) {
        echo "  - {$item}\n";
    }

    exit(1);
}

echo "Uji tampilan lulus: tanpa galat JavaScript dan indikator pemrosesan tersembunyi.\n";

exit(0);
