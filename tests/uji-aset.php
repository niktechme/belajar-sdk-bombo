<?php
/**
 * Uji statis integritas aset.
 *
 * Memastikan:
 * 1. Setiap berkas JS/CSS yang dirujuk pada layout benar-benar ada dan
 *    tidak kosong (menangkap berkas yang gagal diunduh, misalnya halaman
 *    galat 404 yang tersimpan sebagai .js).
 * 2. CSS dasar DataTables dimuat (menyembunyikan indikator pemrosesan).
 * 3. Seluruh berkas pustaka DataTables menggunakan satu versi yang sama.
 *
 * Pemakaian:
 *     php tests/uji-aset.php
 */

$akar = dirname(__DIR__);

$layout = file_get_contents($akar . '/app/Views/layouts/main.php');

if ($layout === false) {
    fwrite(STDERR, "Layout utama tidak ditemukan.\n");

    exit(2);
}

$masalah = [];

// 1. Setiap aset yang dirujuk layout harus ada dan berukuran wajar.
preg_match_all('/(?:src|href)="<\?= base_url\(\'(assets\/[^\']+)\'\) \?>/', $layout, $cocok);

$jumlahAset = 0;

foreach ($cocok[1] as $relatif) {
    $lokasi = $akar . '/public/' . $relatif;
    $jumlahAset++;

    if (! is_file($lokasi)) {
        $masalah[] = "Aset tidak ditemukan: {$relatif}";

        continue;
    }

    $ukuran = filesize($lokasi);

    if ($ukuran === false || $ukuran < 500) {
        $masalah[] = "Aset bermasalah (ukuran {$ukuran} B, kemungkinan gagal diunduh): {$relatif}";
    }
}

// 2. CSS dasar DataTables wajib dimuat.
if (strpos($layout, 'datatables/css/dataTables.dataTables.min.css') === false) {
    $masalah[] = 'CSS dasar DataTables (dataTables.dataTables.min.css) tidak dimuat pada layout.';
}

// 2b. Setiap font yang dirujuk CSS editor harus tersedia dan dapat diunduh.
//
// Path url() pada CSS bersifat relatif terhadap lokasi berkas CSS, sehingga
// folder font wajib berada di sisi yang sama dengan berkas CSS.
$baseUrl  = getenv('E_BASE_URL') ?: 'http://127.0.0.1:8081';
$cssEditor = $akar . '/public/assets/plugins/summernote/css/summernote.min.css';

if (! is_file($cssEditor)) {
    $masalah[] = 'CSS editor Summernote tidak ditemukan.';
} else {
    $isiCss  = file_get_contents($cssEditor);
    $relatif = str_replace('\\', '/', dirname($cssEditor) . '/');
    $relatif = preg_replace('#^.*?/public/#', '', $relatif);

    $referensi = [];

    preg_match_all('/url\(\s*["\']?([^"\')]+)["\']?\s*\)/i', $isiCss, $cocok);

    foreach ($cocok[1] as $url) {
        if (str_starts_with($url, 'data:')) {
            continue;
        }

        $referensi[] = $url;
    }

    $jumlahFont = 0;

    foreach (array_unique($referensi) as $url) {
        // Path relatif pada CSS diselesaikan terhadap lokasi berkas CSS.
        // Query string dan fragment (mis. ?#iefix) dibuang saat
        // pemecahan nama berkas.
        $path = str_starts_with($url, '/') ? $url : $relatif . ltrim($url, './');
        $path = preg_replace('/[?#].*$/', '', $path);

        $jumlahFont++;

        $lokasi = $akar . '/public/' . ltrim($path, '/');

        if (! is_file($lokasi)) {
            $masalah[] = "Berkas font editor tidak ditemukan pada lokasi yang dirujuk CSS: {$path}";

            continue;
        }

        $ukuran = filesize($lokasi);

        if ($ukuran === false || $ukuran === 0) {
            $masalah[] = "Berkas font editor kosong: {$path}";

            continue;
        }

        // Pemeriksaan unduhan melalui HTTP (aset harus dapat diambil peramban).
        $konteks = stream_context_create([
            'http' => ['method' => 'GET', 'timeout' => 10, 'ignore_errors' => true],
        ]);

        $isi   = @file_get_contents($baseUrl . '/' . ltrim($path, '/'), false, $konteks);
        $kode  = 0;

        if (isset($http_response_header[0]) && preg_match('#HTTP/\S+\s+(\d{3})#', $http_response_header[0], $cocok)) {
            $kode = (int) $cocok[1];
        }

        if ($kode !== 0 && $kode !== 200) {
            $masalah[] = "Berkas font editor tidak dapat diunduh (HTTP {$kode}): {$path}";
        } elseif ($isi === false || strlen((string) $isi) === 0) {
            $masalah[] = "Berkas font editor gagal diunduh: {$path}";
        }
    }

    if ($jumlahFont === 0) {
        $masalah[] = 'CSS editor tidak merujuk berkas font apa pun (kemungkinan @font-face hilang).';
    }
}

// 3. Seluruh berkas pustaka DataTables harus satu versi.
$folderDataTables = $akar . '/public/assets/plugins/datatables';
$versi           = [];

if (is_dir($folderDataTables)) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folderDataTables));

    foreach ($iterator as $berkas) {
        if ($berkas->getExtension() !== 'js') {
            continue;
        }

        $isi = file_get_contents($berkas->getPathname());

        if ($isi === false) {
            $masalah[] = 'Tidak dapat membaca berkas: ' . $berkas->getFilename();

            continue;
        }

        // Cari nomor versi pada komentar lisensi di awal berkas.
        if (preg_match('/DataTables\s+([0-9]+\.[0-9]+\.[0-9]+)/i', $isi, $cocok)) {
            $versi[$berkas->getFilename()] = $cocok[1];
        } elseif (preg_match('/Responsive\s+([0-9]+\.[0-9]+\.[0-9]+)/i', $isi, $cocok)) {
            $versi[$berkas->getFilename()] = 'responsive ' . $cocok[1];
        } elseif (preg_match('/Buttons\s+([0-9]+\.[0-9]+\.[0-9]+)/i', $isi, $cocok)) {
            $versi[$berkas->getFilename()] = 'buttons ' . $cocok[1];
        }
    }
}

$versiInti = array_filter($versi, static fn ($v) => ! str_contains($v, ' '));

if (count($versiInti) > 1 && count(array_unique($versiInti)) > 1) {
    $masalah[] = 'Versi pustaka DataTables tidak seragam: ' . implode(', ', $versiInti);
}

echo "Aset dirujuk pada layout: {$jumlahAset}\n";

$jumlahGagal = count($masalah);

if ($masalah !== []) {
    echo "MASALAH ASET:\n";

    foreach ($masalah as $item) {
        echo "  - {$item}\n";
    }

    echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahAset . ', gagal: ' . $jumlahGagal . PHP_EOL;

    exit(1);
}

echo "Seluruh aset valid dan versi pustaka DataTables seragam.\n";
echo 'Total pemeriksaan: ' . $jumlahAset . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit(0);
