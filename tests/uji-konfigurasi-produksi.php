<?php
/**
 * Uji regresi konfigurasi produksi (Kelompok B).
 *
 * Memeriksa berkas konfigurasi dan dokumentasi tanpa mengubah data:
 * 1. Templat `.env.example` dan `env` memakai nilai produksi yang aman.
 * 2. CSP berada dalam mode report-only.
 * 3. `.htaccess` akar, cadangan, dan unggahan memuat aturan penolak.
 * 4. robots.txt memblokir area internal dan mengizinkan landing.
 * 5. Halaman error berbahasa Indonesia.
 * 6. Perintah rotasi log dan skrip paket deploy tersedia.
 *
 * Pemakaian:
 *     php tests/uji-konfigurasi-produksi.php
 */

require __DIR__ . '/lib/bootstrap-ci.php';

$akar = dirname(__DIR__);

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

function baca(string $jalur): string
{
    return is_file($jalur) ? (string) file_get_contents($jalur) : '';
}

// 1. Templat environment.
$envContoh = baca($akar . '/.env.example');
$envBawaan = baca($akar . '/env');

cek('Berkas .env.example tersedia', $envContoh !== '');
cek('.env.example memakai CI_ENVIRONMENT = production', str_contains($envContoh, 'CI_ENVIRONMENT = production'));
cek('.env.example menonaktifkan CI_DEBUG', str_contains($envContoh, 'CI_DEBUG = false'));
cek('.env.example memakai HTTPS opsional (forceGlobalSecureRequests = false)', str_contains($envContoh, 'app.forceGlobalSecureRequests = false'));
cek('.env.example mengaktifkan CSP', str_contains($envContoh, 'app.CSPEnabled = true'));
cek('.env.example memakai cookie.secure = false', str_contains($envContoh, 'cookie.secure = false'));
cek('.env.example memperingatkan cookie.secure tanpa HTTPS', str_contains($envContoh, 'JANGAN set cookie.secure = true'));
cek('.env.example tidak memuat kredensial demo', ! preg_match('/admin123|guru123|siswa123|penilai123/', $envContoh));
cek('Templat env bawaan sama amannya', $envBawaan === $envContoh);

// 2. CSP report-only.
$csp = config('ContentSecurityPolicy');

cek('CSP berada dalam mode report-only', $csp->reportOnly === true);

// 3. Aturan penolakan berkas.
$htaccessAkar = baca($akar . '/.htaccess');

cek('.htaccess akar tersedia', $htaccessAkar !== '');
cek('.htaccess akar menolak .env', str_contains($htaccessAkar, '^\\.env'));
cek('.htaccess akar menolak folder internal', preg_match('/RewriteRule \\^\\(app\\|vendor\\|writable\\|tests\\|tools\\|docs\\|backups\\|builds\\)/', $htaccessAkar) === 1);
cek('.htaccess cadangan menolak akses', str_contains(baca($akar . '/backups/.htaccess'), 'Require all denied'));

$htaccessUnggahan = baca($akar . '/public/uploads/.htaccess');

cek('.htaccess unggahan mengirim nosniff', str_contains($htaccessUnggahan, 'X-Content-Type-Options'));
cek('.htaccess unggahan mematikan eksekusi PHP', str_contains($htaccessUnggahan, 'RemoveHandler') && str_contains($htaccessUnggahan, 'php_flag engine off'));
cek('.htaccess unggahan membungkus php_flag dengan IfModule', str_contains($htaccessUnggahan, '<IfModule mod_php.c>') && str_contains($htaccessUnggahan, '<IfModule mod_php7.c>') && str_contains($htaccessUnggahan, '<IfModule mod_php8.c>'));
cek('.htaccess unggahan membungkus RemoveHandler dengan mod_mime', str_contains($htaccessUnggahan, '<IfModule mod_mime.c>') && str_contains($htaccessUnggahan, 'RemoveHandler'));
cek('.htaccess unggahan menolak .phtml dan .phar', str_contains($htaccessUnggahan, 'phtml') && str_contains($htaccessUnggahan, 'phar'));

$headerUnggahan = preg_replace('/<IfModule mod_headers\.c>.*?<\/IfModule>/s', '', $htaccessUnggahan);
cek('Semua Header unggahan berada dalam IfModule mod_headers', preg_match('/^\s*Header\s/m', (string) $headerUnggahan) !== 1);

$htaccessPublik = baca($akar . '/public/.htaccess');
$headerPublik   = preg_replace('/<IfModule mod_headers\.c>.*?<\/IfModule>/s', '', $htaccessPublik);
cek('Semua Header public berada dalam IfModule mod_headers', preg_match('/^\s*Header\s/m', (string) $headerPublik) !== 1);

// 4. robots dan kebijakan indeks.
$robots = baca($akar . '/public/robots.txt');

cek('robots.txt memblokir /admin/', str_contains($robots, 'Disallow: /admin/'));
cek('robots.txt memblokir /login', str_contains($robots, 'Disallow: /login'));
cek('robots.txt memblokir /uploads/', str_contains($robots, 'Disallow: /uploads/'));
cek('robots.txt mengizinkan landing', str_contains($robots, 'Allow: /$'));
cek('Landing tidak memakai noindex', ! str_contains(baca($akar . '/app/Views/layouts/public.php'), 'name="robots"'));
cek('Layout internal tetap noindex', str_contains(baca($akar . '/app/Views/layouts/main.php'), 'name="robots"') && str_contains(baca($akar . '/app/Views/layouts/auth.php'), 'name="robots"'));

// 5. Halaman error Indonesia.
foreach ([
    '400' => $akar . '/app/Views/errors/html/error_400.php',
    '404' => $akar . '/app/Views/errors/html/error_404.php',
    '500' => $akar . '/app/Views/errors/html/production.php',
] as $kode => $jalur) {
    $isi = baca($jalur);

    cek("Halaman error {$kode} berbahasa Indonesia", $isi !== '' && str_contains($isi, 'Kembali ke Beranda') && str_contains($isi, 'lang="id"'));
}

// 6. Perintah dan paket deploy.
cek('Perintah log:bersihkan tersedia', is_file($akar . '/app/Commands/LogBersihkan.php'));
cek('Skrip paket deploy tersedia', is_file($akar . '/tools/buat-paket-deploy.ps1'));
cek('Daftar pengecualian deploy tersedia', is_file($akar . '/.deployignore'));
cek('.deployignore mengecualikan tests/', str_contains(baca($akar . '/.deployignore'), '/tests/'));
cek('.deployignore mengecualikan .env', str_contains(baca($akar . '/.deployignore'), '.env'));
cek('.deployignore mengecualikan log', str_contains(baca($akar . '/.deployignore'), '/writable/logs/'));
cek('Panduan produksi tersedia', is_file($akar . '/docs/panduan-produksi.md'));

// 7. Perbaikan pasca-Kelompok B.
cek('Skrip uji pasca-deploy PowerShell tersedia', is_file($akar . '/tools/uji-deploy.ps1'));
cek('Skrip uji pasca-deploy shell tersedia', is_file($akar . '/tools/uji-deploy.sh'));
cek('Checklist deploy tersedia', is_file($akar . '/CHECKLIST_DEPLOY.md'));
cek('Skrip backup produksi tersedia', is_file($akar . '/tools/backup-produksi.sh'));
cek('Checklist deploy mendokumentasikan unggahan .php', str_contains(baca($akar . '/CHECKLIST_DEPLOY.md'), 'uploads/uji-deploy-probe.php'));
cek('Panduan produksi menjelaskan dua user MySQL', str_contains(baca($akar . '/docs/panduan-produksi.md'), 'ebelajar_migrate') && str_contains(baca($akar . '/docs/panduan-produksi.md'), 'ebelajar_app'));

$gitignore = baca($akar . '/.gitignore');
cek('.gitignore tidak lagi mengecualikan .env.testing', preg_match('/^!\.env\.testing\s*$/m', $gitignore) !== 1);
cek('.gitignore mengecualikan .env.testing melalui pola .env.*', str_contains($gitignore, '.env.*'));
cek('Contoh .env.testing tersedia', is_file($akar . '/.env.testing.example'));
cek('Contoh .env.testing tanpa kunci nyata', ! preg_match('/^encryption\.key\s*=\s*[A-Za-z0-9+\/]{20,}=/m', baca($akar . '/.env.testing.example')));
cek('README menjelaskan cara menyalin .env.testing.example', str_contains(baca($akar . '/README.md'), 'Copy-Item .env.testing.example .env.testing'));

$authLayout = baca($akar . '/app/Views/layouts/auth.php');
$posisiJquery = strpos($authLayout, 'plugins/jquery/jquery.min.js');
$posisiAppJs  = strpos($authLayout, 'assets/js/app.js');
$posisiScript = strpos($authLayout, "renderSection('scripts')");
cek(
    'Layout auth memuat jQuery sebelum app.js sebelum scripts',
    $posisiJquery !== false && $posisiAppJs !== false && $posisiScript !== false
    && $posisiJquery < $posisiAppJs && $posisiAppJs < $posisiScript
);

cek('Layanan kredensial memiliki pembersih berkas kedaluwarsa', str_contains(baca($akar . '/app/Services/KredensialService.php'), 'bersihkanBerkasKedaluwarsa'));
cek('log:bersihkan memanggil pembersih kredensial', str_contains(baca($akar . '/app/Commands/LogBersihkan.php'), 'bersihkanBerkasKedaluwarsa'));
cek('user:reset-sandi memanggil pembersih kredensial', str_contains(baca($akar . '/app/Commands/UserResetSandi.php'), 'bersihkanBerkasKedaluwarsa'));
cek('user:buat-admin memanggil pembersih kredensial', str_contains(baca($akar . '/app/Commands/UserBuatAdmin.php'), 'bersihkanBerkasKedaluwarsa'));

$teksTerlarang = baca($akar . '/tests/uji-teks-terlarang.php');
cek('Pengecualian KebijakanSandiService dibatasi per berkas', str_contains($teksTerlarang, "'app/Services/KebijakanSandiService.php'"));
cek('Pengecualian KebijakanSandiService memiliki alasan tertulis', str_contains($teksTerlarang, 'daftar kata sandi yang') && str_contains($teksTerlarang, 'DITOLAK'));

echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal === 0 ? 0 : 1);
