<?php
/**
 * Bootstrap CodeIgniter untuk skrip uji yang memakai Model dan Service.
 *
 * Skrip uji berbasis peramban memakai mysqli biasa, sedangkan skrip uji
 * model memerlukan kerangka kerja CodeIgniter agar Model, Service, validasi,
 * dan konfigurasi basis data dapat dipakai.
 *
 * Lingkungan SELALU `testing` dan basis data SELALU basis data uji dari
 * `.env.testing`. Bila bukan, skrip berhenti sebelum menyentuh data.
 *
 * Cara pemakaian:
 *     require __DIR__ . '/lib/bootstrap-ci.php';
 */

require_once __DIR__ . '/lingkungan-uji.php';

$akar = akarProyekUji();

// Muat .env.testing dan tetapkan environment variable proses lebih dahulu
// agar DotEnv (.env) tidak menimpa nilai pengujian.
$nilaiUji = muatLingkunganUji();

$_SERVER['CI_ENVIRONMENT'] = 'testing';
$_ENV['CI_ENVIRONMENT']    = 'testing';
putenv('CI_ENVIRONMENT=testing');

defined('ENVIRONMENT') || define('ENVIRONMENT', 'testing');
defined('CI_DEBUG') || define('CI_DEBUG', true);

if (! defined('FCPATH')) {
    define('FCPATH', $akar . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);
}

chdir(FCPATH);

require $akar . '/vendor/autoload.php';

require $akar . '/app/Config/Paths.php';

$paths = new Config\Paths();

defined('HOMEPATH') || define('HOMEPATH', realpath($akar) . DIRECTORY_SEPARATOR);
defined('APPPATH') || define('APPPATH', realpath(rtrim($paths->appDirectory, '\\/ ')) . DIRECTORY_SEPARATOR);
defined('ROOTPATH') || define('ROOTPATH', realpath(APPPATH . '../') . DIRECTORY_SEPARATOR);
defined('SYSTEMPATH') || define('SYSTEMPATH', realpath(rtrim($paths->systemDirectory, '\\/')) . DIRECTORY_SEPARATOR);
defined('WRITEPATH') || define('WRITEPATH', realpath(rtrim($paths->writableDirectory, '\\/ ')) . DIRECTORY_SEPARATOR);
defined('TESTPATH') || define('TESTPATH', realpath($akar . '/tests/') . DIRECTORY_SEPARATOR);
defined('CIPATH') || define('CIPATH', realpath(SYSTEMPATH . '../') . DIRECTORY_SEPARATOR);
defined('VENDORPATH') || define('VENDORPATH', realpath($akar . '/vendor') . DIRECTORY_SEPARATOR);
defined('CONFIGPATH') || define('CONFIGPATH', realpath($akar . '/app/Config') . DIRECTORY_SEPARATOR);
defined('PUBLICPATH') || define('PUBLICPATH', realpath($akar . '/public') . DIRECTORY_SEPARATOR);

require_once $paths->systemDirectory . '/Boot.php';

CodeIgniter\Boot::bootTest($paths);

// Pemeriksaan terakhir: koneksi yang dipakai kerangka kerja harus menuju
// basis data uji, bukan basis data aplikasi.
$koneksiUji = db_connect();
$hasilNama  = $koneksiUji->query('SELECT DATABASE() AS nama');
$namaAktif  = $hasilNama === false ? '' : (string) ($hasilNama->getRow()->nama ?? '');

if ($namaAktif !== nilaiUji('database.tests.database')) {
    fwrite(
        STDERR,
        "PENGUJIAN DIHENTIKAN: koneksi aktif '{$namaAktif}', seharusnya '"
        . nilaiUji('database.tests.database') . "'.\n"
    );

    exit(3);
}

// Zona waktu aplikasi sama dengan zona waktu yang dipakai server.
$konfigurasi = config('App');
$zonaWaktu   = $konfigurasi === null ? 'Asia/Makassar' : (string) ($konfigurasi->appTimezone ?? 'Asia/Makassar');

date_default_timezone_set($zonaWaktu === '' ? 'Asia/Makassar' : $zonaWaktu);
