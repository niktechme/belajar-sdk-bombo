<?php
/**
 * Uji tampilan dan perilaku JavaScript berbasis peramban (headless).
 *
 * Peramban yang dipakai: Microsoft Edge atau Google Chrome dalam mode
 * `--headless=new`. Peramban dijalankan dengan `--dump-dom` dan
 * `--virtual-time-budget`, sehingga DOM akhir (setelah JavaScript berjalan)
 * dapat diperiksa tanpa antarmuka grafis.
 *
 * Pemeriksaan:
 * 1. Halaman `uji-halaman`: tidak ada galat JavaScript, DataTables tidak
 *    menggantung, font editor termuat, dan token CSRF tersinkron.
 * 2. Halaman `uji-toggle-sandi`: halaman masuk dimuat di iframe, tombol
 *    tampil/sembunyi kata sandi diklik secara nyata, lalu diperiksa:
 *    type password/text, aria-pressed, aria-label, ikon, serta reset saat
 *    submit dan pageshow.
 *
 * Halaman uji hanya tersedia pada lingkungan pengembangan (rute
 * `uji-halaman` dan `uji-toggle-sandi`).
 *
 * Pemakaian:
 *     php tests/uji-browser.php
 */

$akar = dirname(__DIR__);

$baseUrl = getenv('E_BASE_URL') ?: 'http://127.0.0.1:8081';

$jumlahCek   = 0;
$jumlahGagal = 0;

/**
 * Mencatat satu pemeriksaan.
 */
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
 * Menjalankan peramban headless dan mengembalikan DOM hasilnya.
 */
function ambilDom(string $browser, string $url, string $profil): ?string
{
    $perintah = escapeshellarg($browser)
        . ' --headless=new --disable-gpu --no-sandbox --disable-dev-shm-usage'
        . ' --disable-extensions --user-data-dir=' . escapeshellarg($profil)
        . ' --virtual-time-budget=15000 --dump-dom '
        . escapeshellarg($url);

    $sungai = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
    $dom    = shell_exec($perintah . ' 2>' . $sungai);

    return is_string($dom) && trim($dom) !== '' ? $dom : null;
}

/**
 * Mengambil nilai hasil dari teks #hasilToggle (format nama=true/false).
 */
function nilaiHasil(string $dom, string $kunci): ?string
{
    // Ambil hanya isi #hasilToggle agar karakter ">" atau "<" di sekitarnya
    // tidak mengganggu batas awal/akhir teks.
    if (preg_match('/<div id="hasilToggle">([^<]*)<\/div>/', $dom, $kotak) !== 1) {
        return null;
    }

    $teks = html_entity_decode($kotak[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $pola = '/(?:^|;)' . preg_quote($kunci, '/') . '=(true|false)(?:;|$)/';

    if (preg_match($pola, $teks, $cocok) === 1) {
        return $cocok[1];
    }

    return null;
}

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
    echo PHP_EOL . 'Total pemeriksaan: 0, gagal: 0' . PHP_EOL;

    exit(0);
}

$profil = sys_get_temp_dir() . '/uji-browser-profil-' . uniqid();

// 2. Halaman pemeriksaan tampilan umum.
$dom = ambilDom($browser, $baseUrl . '/uji-halaman', $profil . '-umum');

if ($dom === null) {
    fwrite(STDERR, "Gagal menjalankan peramban headless untuk halaman uji tampilan.\n");
    echo PHP_EOL . 'Total pemeriksaan: 0, gagal: 1' . PHP_EOL;

    exit(2);
}

$galatJs = preg_match('/<div id="debugError">([^<]*)<\/div>/', $dom, $cocok) === 1
    ? trim($cocok[1])
    : '';
cek('Tidak ada galat JavaScript pada halaman uji', $galatJs === '', $galatJs);

cek('Tabel uji ditemukan pada DOM', strpos($dom, 'tableUji') !== false);
cek('Elemen overlay proses ditemukan pada layout', strpos($dom, 'overlay-proses') !== false);

if (preg_match('/<div id="fontStatus">([^<]*)<\/div>/', $dom, $cocok) === 1) {
    cek('Font ikon editor termuat', strpos($cocok[1], 'true') !== false, trim($cocok[1]));
} else {
    cek('Status pemuatan font ikon editor ditemukan', false);
}

if (preg_match('/<div id="csrfStatus">([^<]*)<\/div>/', $dom, $cocok) === 1) {
    cek('Token CSRF tersinkron ke input form', strpos($cocok[1], 'true') !== false, trim($cocok[1]));
} else {
    cek('Status sinkronisasi token CSRF ditemukan', false);
}

if (preg_match('/<div[^>]*dt-processing[^>]*style="([^"]*)"/', $dom, $cocok) === 1) {
    cek('Indikator pemrosesan DataTables tersembunyi', strpos($cocok[1], 'display: none') !== false, trim($cocok[1]));
} elseif (strpos($dom, 'dt-processing') !== false) {
    cek('Indikator pemrosesan DataTables tidak menggantung', false, 'elemen dt-processing ada tanpa style tersembunyi');
} else {
    // DataTables tidak membuat elemen indikator karena processing=false.
    // Tidak adanya elemen berarti tidak ada indikator yang menggantung.
    cek('Indikator pemrosesan DataTables tidak menggantung', true, 'elemen tidak dibuat');
}

// 3. Halaman pemeriksaan perilaku toggle kata sandi.
$domToggle = ambilDom($browser, $baseUrl . '/uji-toggle-sandi', $profil . '-toggle');

if ($domToggle === null) {
    cek('Peramban headless dapat membuka halaman uji toggle', false);
} else {
    $daftarCek = [
        'siap'                => 'Halaman masuk di iframe siap diperiksa',
        'jquery'              => 'jQuery termuat sebelum handler dipakai',
        'appjs'               => 'public/assets/js/app.js termuat (eBelajar tersedia)',
        'awal_tipe'           => 'Kata sandi awalnya bertipe password',
        'awal_pressed'         => 'aria-pressed awalnya false',
        'awal_label'           => 'aria-label awalnya "Tampilkan kata sandi"',
        'klik1_tipe'           => 'Klik pertama mengubah type menjadi text',
        'klik1_pressed'        => 'Klik pertama mengubah aria-pressed menjadi true',
        'klik1_label'          => 'Klik pertama mengubah aria-label menjadi "Sembunyikan kata sandi"',
        'klik1_ikon'           => 'Klik pertama mengganti ikon menjadi fa-eye-slash',
        'klik2_tipe'           => 'Klik kedua mengembalikan type menjadi password',
        'klik2_pressed'        => 'Klik kedua mengembalikan aria-pressed menjadi false',
        'klik2_label'          => 'Klik kedua mengembalikan aria-label "Tampilkan kata sandi"',
        'sebelumSubmit_tipe'   => 'Sebelum submit kata sandi terlihat',
        'sebelumSubmit_pressed' => 'Sebelum submit aria-pressed true',
        'sebelumSubmit_label'  => 'Sebelum submit aria-label "Sembunyikan kata sandi"',
        'setelahSubmit_tipe'   => 'Setelah submit type kembali password',
        'setelahSubmit_pressed' => 'Setelah submit aria-pressed kembali false',
        'setelahSubmit_label'  => 'Setelah submit aria-label kembali "Tampilkan kata sandi"',
        'sebelumPageshow_tipe' => 'Sebelum pageshow kata sandi terlihat',
        'sebelumPageshow_pressed' => 'Sebelum pageshow aria-pressed true',
        'sebelumPageshow_label' => 'Sebelum pageshow aria-label "Sembunyikan kata sandi"',
        'setelahPageshow_tipe' => 'Setelah pageshow type kembali password',
        'setelahPageshow_pressed' => 'Setelah pageshow aria-pressed kembali false',
        'setelahPageshow_label' => 'Setelah pageshow aria-label kembali "Tampilkan kata sandi"',
    ];

    foreach ($daftarCek as $kunci => $nama) {
        $nilai = nilaiHasil($domToggle, $kunci);
        $nilaiGagal = nilaiHasil($domToggle, $kunci . '_nilai') ?? 'tidak ada';

        cek($nama, $nilai === 'true', 'nilai=' . ($nilai ?? 'tidak ada') . ', ' . $nilaiGagal);
    }
}

@rmdir($profil . '-umum');
@rmdir($profil . '-toggle');

if ($jumlahGagal > 0) {
    echo PHP_EOL . 'UJI TAMPILAN GAGAL: ' . $jumlahGagal . ' pemeriksaan gagal.' . PHP_EOL;
    echo 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

    exit(1);
}

echo PHP_EOL . 'Uji tampilan lulus: tanpa galat JavaScript, toggle kata sandi berperilaku benar, '
    . 'dan indikator pemrosesan tersembunyi.' . PHP_EOL;
echo 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit(0);
