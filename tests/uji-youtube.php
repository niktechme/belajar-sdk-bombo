<?php
/**
 * Uji helper video YouTube dan markup pemutar di halaman siswa.
 *
 * Cakupan:
 * 1. Ekstraksi ID dari watch?v=, youtu.be, shorts, embed, live, v, m.,
 *    music., parameter &t=/&list=/?si=, dan ID langsung.
 * 2. Penolakan host/ID yang tidak valid.
 * 3. URL embed youtube-nocookie.com dengan rel=0 dan modestbranding=1.
 * 4. Markup iframe: referrerpolicy, allow, allowfullscreen, loading, judul.
 * 5. Kotak "Video belum tersedia", tautan "Buka di YouTube", dan pemuatan
 *    hanya saat online.
 * 6. Header Referrer-Policy serta CSP frame-src untuk YouTube.
 *
 * Pemakaian:
 *     php tests/uji-youtube.php
 */

require __DIR__ . '/lib/bootstrap-ci.php';

$akar        = dirname(__DIR__);
$jumlahCek   = 0;
$jumlahGagal = 0;

/**
 * Mencatat hasil satu pemeriksaan.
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

$idAsli = 'dQw4w9WgXcQ';

$formatValid = [
    'watch?v='                 => 'https://www.youtube.com/watch?v=' . $idAsli,
    'watch http'               => 'http://youtube.com/watch?v=' . $idAsli,
    'watch dengan t'           => 'https://www.youtube.com/watch?v=' . $idAsli . '&t=30s',
    'watch dengan list'        => 'https://www.youtube.com/watch?app=desktop&v=' . $idAsli . '&list=PL123',
    'youtu.be'                 => 'https://youtu.be/' . $idAsli,
    'youtu.be dengan t'        => 'https://youtu.be/' . $idAsli . '?t=30',
    'youtu.be dengan si'       => 'https://youtu.be/' . $idAsli . '?si=abc123',
    'shorts'                   => 'https://www.youtube.com/shorts/' . $idAsli,
    'embed'                    => 'https://www.youtube.com/embed/' . $idAsli . '?start=5',
    'embed nocookie'           => 'https://www.youtube-nocookie.com/embed/' . $idAsli,
    'live'                     => 'https://www.youtube.com/live/' . $idAsli,
    'v'                        => 'https://www.youtube.com/v/' . $idAsli,
    'mobile'                   => 'https://m.youtube.com/watch?v=' . $idAsli,
    'music'                    => 'https://music.youtube.com/watch?v=' . $idAsli,
    'tanpa skema'              => 'www.youtube.com/watch?v=' . $idAsli,
    'ID langsung'              => $idAsli,
];

foreach ($formatValid as $label => $tautan) {
    cek('ID dikenali: ' . $label, youtube_id($tautan) === $idAsli, (string) youtube_id($tautan));
}

$formatTidakValid = [
    'kosong'             => '',
    'null'               => null,
    'host lain'          => 'https://example.com/watch?v=' . $idAsli,
    'host menyerupai'    => 'https://www.youtube.com.evil.example/watch?v=' . $idAsli,
    'ID 10 karakter'     => 'https://www.youtube.com/watch?v=abcdefghij',
    'ID 12 karakter'     => 'https://www.youtube.com/watch?v=abcdefghijkl',
    'ID dengan spasi'    => 'https://www.youtube.com/watch?v=dQw4w9WgXc ',
    'skema javascript'   => 'javascript:alert(1)',
    'tanpa ID'           => 'https://www.youtube.com/watch?list=PL123',
    'path asing'         => 'https://www.youtube.com/playlist?list=PL123',
];

foreach ($formatTidakValid as $label => $tautan) {
    cek('Tidak valid: ' . $label, youtube_id($tautan) === null, (string) youtube_id($tautan));
}

$embed = 'https://www.youtube-nocookie.com/embed/' . $idAsli . '?rel=0&modestbranding=1';

cek(
    'URL embed memakai youtube-nocookie dan parameter aman',
    youtube_embed_url('https://www.youtube.com/watch?v=' . $idAsli . '&t=30') === $embed,
    (string) youtube_embed_url('https://www.youtube.com/watch?v=' . $idAsli)
);
cek(
    'URL embed tidak memakai watch?v=',
    ! str_contains((string) youtube_embed_url($idAsli), 'watch?v=')
);
cek(
    'URL tonton dibuat dari ID',
    youtube_watch_url('https://youtu.be/' . $idAsli) === 'https://www.youtube.com/watch?v=' . $idAsli
);
cek('URL embed kosong menghasilkan null', youtube_embed_url('') === null);
cek('URL tonton tidak valid menghasilkan null', youtube_watch_url('https://example.com') === null);

$layanan = new App\Services\YoutubeService();

cek('YoutubeService memakai helper untuk ID', $layanan->ambilId('https://youtu.be/' . $idAsli) === $idAsli);
cek('YoutubeService memakai helper untuk embed', $layanan->urlEmbed($idAsli) === $embed);
cek('YoutubeService menolak ID pendek', ! $layanan->valid('https://youtu.be/abcdefghij'));

$view = (string) file_get_contents($akar . '/app/Views/siswa/materi/belajar.php');
$css  = (string) file_get_contents($akar . '/public/assets/css/student.css');

cek('Iframe memakai data-src (bukan URL watch langsung)', str_contains($view, 'data-src="<?= esc($embed'));
cek('Iframe memakai referrerpolicy strict-origin', str_contains($view, 'referrerpolicy="strict-origin-when-cross-origin"'));
cek('Iframe tidak memakai no-referrer', ! str_contains($view, 'referrerpolicy="no-referrer"'));
cek('Iframe mengizinkan web-share', str_contains($view, 'web-share'));
cek('Iframe memiliki allowfullscreen', str_contains($view, 'allowfullscreen'));
cek('Iframe memakai loading lazy', str_contains($view, 'loading="lazy"'));
cek('Iframe memiliki judul deskriptif', str_contains($view, 'title="Video pembelajaran: <?= esc($materi[\'judul\']'));
cek('Iframe tidak memakai sandbox ketat', ! str_contains($view, 'sandbox='));
cek('Tersedia tautan Buka di YouTube', str_contains($view, 'Buka di YouTube'));
cek('Tautan YouTube memakai noopener noreferrer', str_contains($view, 'rel="noopener noreferrer"'));
cek('Tersedia kotak Video belum tersedia', str_contains($view, 'Video belum tersedia'));
cek('Tersedia pesan video memerlukan internet', str_contains($view, 'Video memerlukan koneksi internet'));
cek('Iframe dimuat hanya saat online', str_contains($view, 'navigator.onLine'));
cek('Event online dan offline ditangani', str_contains($view, "addEventListener('online'") && str_contains($view, "addEventListener('offline'"));
cek('Pemutar memakai rasio 16:9', str_contains($css, 'aspect-ratio: 16 / 9'));
cek('Iframe tidak melebar dari wadah', str_contains($css, 'max-width: 100%') && str_contains($css, 'width: 100%'));

$filter = config('Filters');
cek(
    'Alias secureheaders memakai filter aplikasi',
    ($filter->aliases['secureheaders'] ?? '') === App\Filters\SecureHeaders::class,
    (string) ($filter->aliases['secureheaders'] ?? '')
);

$htaccess = (string) file_get_contents($akar . '/public/.htaccess');
cek('Header Referrer-Policy .htaccess mengizinkan origin', str_contains($htaccess, 'Referrer-Policy "strict-origin-when-cross-origin"'));
cek('Header Referrer-Policy lama tidak dipakai', ! str_contains($htaccess, 'Referrer-Policy "same-origin"'));

$csp        = config('ContentSecurityPolicy');
$daftarCsp  = is_array($csp->frameSrc) ? $csp->frameSrc : [$csp->frameSrc];
cek('CSP frame-src mengizinkan youtube.com', in_array('https://www.youtube.com', $daftarCsp, true));
cek('CSP frame-src mengizinkan youtube-nocookie.com', in_array('https://www.youtube-nocookie.com', $daftarCsp, true));

echo PHP_EOL;
echo 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal === 0 ? 0 : 1);
