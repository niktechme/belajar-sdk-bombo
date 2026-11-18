<?php
/**
 * Uji halaman publik dan autentikasi (Kelompok C).
 *
 * Memeriksa hasil HTTP nyata dari server uji:
 * 1. Landing memakai identitas sekolah dari tabel pengaturan (bukan teks
 *    yang ditulis di view).
 * 2. Landing bebas istilah akademik dan teks pengisi.
 * 3. Bagian kontak dirender saat kontak terisi dan tidak dirender saat
 *    seluruh kontak dikosongkan.
 * 4. Meta judul, deskripsi, Open Graph, favicon, lang, dan theme-color.
 * 5. Layout publik/auth memakai CSS dan JS ringan dengan defer.
 * 6. Sitemap hanya tersedia setelah app.baseURL final.
 *
 * Data kontak pada basis data uji dikembalikan seperti semula di akhir uji.
 *
 * Pemakaian:
 *     php tests/uji-publik.php
 */

require __DIR__ . '/lib/bootstrap-ci.php';

use App\Libraries\AlamatPublik;

$akar = dirname(__DIR__);
$base = rtrim(getenv('E_BASE_URL') ?: 'http://127.0.0.1:8081', '/');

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
 * Mengambil halaman melalui HTTP.
 *
 * @return array{status: int, isi: string}
 */
function ambil(string $url): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => ['Cache-Control: no-cache'],
    ]);

    $isi    = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    curl_close($ch);

    return ['status' => $status, 'isi' => $isi];
}

$koneksi = db_connect();
$baris   = $koneksi->query('SELECT * FROM pengaturan WHERE id = 1')->getRowArray();

if ($baris === null) {
    fwrite(STDERR, "Profil sekolah belum tersedia. Jalankan seeder ProduksiSeeder.\n");
    exit(2);
}

$kontakAsli = [
    'telepon' => (string) $baris['telepon'],
    'email'   => (string) $baris['email'],
    'website' => (string) $baris['website'],
];

$landing = ambil($base . '/');
$login   = ambil($base . '/login');

try {
    // 1. Identitas dari pengaturan.
    cek('Landing dapat dibuka', $landing['status'] === 200, 'status ' . $landing['status']);
    cek('Landing memuat nama sekolah dari pengaturan', str_contains($landing['isi'], esc($baris['nama_sekolah'])), $baris['nama_sekolah']);
    cek('Landing memuat NPSN dari pengaturan', str_contains($landing['isi'], esc($baris['npsn'])), $baris['npsn']);
    cek('Landing memuat alamat dari pengaturan', str_contains($landing['isi'], esc($baris['alamat'])), $baris['alamat']);
    cek('Landing memakai judul halaman berpola', str_contains($landing['isi'], '<title>Beranda | E-Belajar SDK Bombo</title>'));
    cek('Landing memakai lang="id"', str_contains($landing['isi'], '<html lang="id">'));
    cek('Landing memuat theme-color', str_contains($landing['isi'], 'name="theme-color"'));
    cek('Landing memuat meta description', preg_match('/<meta name="description" content="[^"]{20,}"/', $landing['isi']) === 1);
    cek('Landing memuat Open Graph dasar', str_contains($landing['isi'], 'property="og:title"') && str_contains($landing['isi'], 'property="og:description"') && str_contains($landing['isi'], 'property="og:image"'));
    cek('Landing memuat tautan favicon', str_contains($landing['isi'], 'rel="icon"'));

    // 2. Bebas istilah akademik dan teks pengisi.
    $polaTerlarang = '/(?i)\bskripsi\b|\bADDIE\b|\bpenelitian\b|\bTugas Akhir\b|\bBab\b|\bpercobaan\b|lorem ipsum/';

    cek('Landing bebas istilah akademik dan teks pengisi', preg_match($polaTerlarang, $landing['isi']) !== 1);
    cek('Landing memuat penjelasan kegiatan belajar', str_contains($landing['isi'], 'Mendukung Kegiatan Belajar Mengajar'));
    cek('Landing memuat tombol Masuk', preg_match('/<a[^>]+href="[^"]*\/login"[^>]*>.*?Masuk/s', $landing['isi']) === 1);
    cek('Landing memuat tahun footer dinamis', str_contains($landing['isi'], '&copy; ' . date('Y')));
    cek('Landing memuat bagian kontak saat kontak terisi', str_contains($landing['isi'], 'id="kontak"'));
    cek('Landing tidak memuat AdminLTE', ! str_contains($landing['isi'], 'adminlte'));
    cek('Landing tidak memuat FontAwesome', ! str_contains($landing['isi'], 'fontawesome'));
    cek('Landing memakai CSS publik', str_contains($landing['isi'], 'assets/css/publik.css'));
    cek('Landing memuat publik.js dengan defer', str_contains($landing['isi'], 'assets/js/publik.js') && preg_match('/<script[^>]+src="[^"]*publik\.js"[^>]*defer/', $landing['isi']) === 1);

    // 3. Halaman masuk.
    cek('Halaman masuk dapat dibuka', $login['status'] === 200, 'status ' . $login['status']);
    cek('Halaman masuk berjudul sesuai pola', str_contains($login['isi'], '<title>Masuk ke Aplikasi | E-Belajar SDK Bombo</title>'));
    cek('Halaman masuk memakai CSS publik', str_contains($login['isi'], 'assets/css/publik.css'));
    cek('Halaman masuk memuat publik.js dengan defer', str_contains($login['isi'], 'assets/js/publik.js') && preg_match('/<script[^>]+src="[^"]*publik\.js"[^>]*defer/', $login['isi']) === 1);
    cek('Halaman masuk tidak memuat AdminLTE', ! str_contains($login['isi'], 'adminlte'));
    cek('Halaman masuk tidak memuat FontAwesome', ! str_contains($login['isi'], 'fontawesome'));
    cek('Halaman masuk tidak memuat jQuery', ! str_contains($login['isi'], 'jquery'));
    cek('Halaman masuk memuat tombol "Memproses..." pada JS', str_contains(file_get_contents($akar . '/public/assets/js/publik.js'), 'Memproses...'));
    cek('Halaman masuk menandai kolom galat', str_contains($login['isi'], 'data-fokus-error'));
    cek('Halaman masuk memiliki tombol Masuk', str_contains($login['isi'], 'data-tombol-masuk'));

    // 4. Kontak kondisional: kosongkan seluruh kontak lalu buka landing.
    $koneksi->table('pengaturan')->where('id', 1)->update([
        'telepon' => '',
        'email'   => '',
        'website' => '',
    ]);

    $tanpaKontak = ambil($base . '/');

    cek(
        'Bagian kontak tidak dirender saat seluruh kontak kosong',
        ! str_contains($tanpaKontak['isi'], 'id="kontak"')
        && ! str_contains($tanpaKontak['isi'], 'Kontak Sekolah')
    );
    cek('Identitas sekolah tetap tampil saat kontak kosong', str_contains($tanpaKontak['isi'], esc($baris['nama_sekolah'])));

    // 5. Sitemap bergantung pada app.baseURL.
    if (AlamatPublik::baseUrlFinal()) {
        $sitemap = ambil($base . '/sitemap.xml');
        cek('Sitemap tersedia karena baseURL final', $sitemap['status'] === 200 && str_contains($sitemap['isi'], '<urlset'));
    } else {
        $sitemap = ambil($base . '/sitemap.xml');
        $robots  = ambil($base . '/robots.txt');

        cek('Sitemap tidak tersedia selama baseURL placeholder', $sitemap['status'] === 404, 'status ' . $sitemap['status']);
        cek('robots.txt tidak memuat baris Sitemap aktif selama placeholder', preg_match('/^Sitemap:\s*/m', $robots['isi']) !== 1);
    }
} finally {
    $koneksi->table('pengaturan')->where('id', 1)->update($kontakAsli);
}

echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal === 0 ? 0 : 1);
