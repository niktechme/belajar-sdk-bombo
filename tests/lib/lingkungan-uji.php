<?php
/**
 * Pemuatan lingkungan pengujian otomatis.
 *
 * SELURUH skrip di direktori tests/ wajib memuat berkas ini sebelum
 * menyentuh basis data. Berkas ini:
 *
 * 1. Membaca `.env.testing` pada akar proyek.
 * 2. Memastikan lingkungan bernilai `development` (server uji HTTP) atau
 *    `testing` (skrip model berbasis PHPUnit), bukan `production`.
 * 3. Memastikan basis data yang dituju adalah basis data uji
 *    (nama berakhiran `_test` dan berbeda dari basis data aplikasi).
 * 4. Memastikan aplikasi memakai grup koneksi `tests`.
 * 5. Menetapkan nilai tersebut sebagai environment variable proses
 *    sehingga CodeIgniter memakai grup koneksi `tests`.
 *
 * Bila salah satu syarat tidak terpenuhi, skrip berhenti dengan pesan
 * yang jelas dan TIDAK menyentuh basis data apa pun.
 */

const NAMA_BERKAS_UJI = '.env.testing';
const NAMA_DB_UJI_BAWAAN = 'ebelajar_sdk_bombo_test';

/**
 * Akar proyek.
 */
function akarProyekUji(): string
{
    return dirname(__DIR__, 2);
}

/**
 * Membaca berkas .env sederhana menjadi array kunci => nilai.
 *
 * @return array<string, string>
 */
function bacaBerkasEnvUji(string $berkas): array
{
    $nilai = [];

    if (! is_file($berkas)) {
        return $nilai;
    }

    foreach (file($berkas, FILE_IGNORE_NEW_LINES) ?: [] as $baris) {
        $baris = trim($baris);

        if ($baris === '' || str_starts_with($baris, '#') || ! str_contains($baris, '=')) {
            continue;
        }

        [$kunci, $isi] = explode('=', $baris, 2);
        $kunci = trim($kunci);
        $isi   = trim($isi);

        if (strlen($isi) >= 2 && (($isi[0] === "'" && str_ends_with($isi, "'")) || ($isi[0] === '"' && str_ends_with($isi, '"')))) {
            $isi = substr($isi, 1, -1);
        }

        $nilai[$kunci] = $isi;
    }

    return $nilai;
}

/**
 * Menghentikan skrip dengan pesan yang jelas.
 *
 * @return never
 */
function gagalLingkunganUji(string $pesan): void
{
    fwrite(STDERR, "PENGUJIAN DIHENTIKAN: {$pesan}\n");

    exit(3);
}

/**
 * Memuat dan memvalidasi lingkungan pengujian.
 *
 * @return array<string, string> nilai .env.testing yang sudah divalidasi
 */
function muatLingkunganUji(): array
{
    static $sudahDimuat = null;

    if (is_array($sudahDimuat)) {
        return $sudahDimuat;
    }

    $akar    = akarProyekUji();
    $berkas  = $akar . DIRECTORY_SEPARATOR . NAMA_BERKAS_UJI;

    if (! is_file($berkas)) {
        gagalLingkunganUji('berkas ' . NAMA_BERKAS_UJI . ' tidak ditemukan pada akar proyek.');
    }

    $nilai = bacaBerkasEnvUji($berkas);

    $lingkungan = $nilai['CI_ENVIRONMENT'] ?? '';
    $dbUji      = $nilai['database.tests.database'] ?? '';
    $baseUrl    = $nilai['app.baseURL'] ?? '';
    $grupUji    = $nilai['database.defaultGroup'] ?? '';

    // Server uji HTTP memakai `development` karena CodeIgniter menyimulasikan
    // sesi di memori pada lingkungan `testing` (khusus PHPUnit), sehingga
    // login tidak dapat diuji melalui HTTP. `testing` tetap diterima untuk
    // skrip model berbasis bootstrap PHPUnit.
    if (! in_array($lingkungan, ['development', 'testing'], true)) {
        gagalLingkunganUji(
            'CI_ENVIRONMENT pada ' . NAMA_BERKAS_UJI
            . " harus 'development' atau 'testing', ditemukan '" . $lingkungan . "'."
        );
    }

    if ($dbUji === '') {
        gagalLingkunganUji('database.tests.database pada ' . NAMA_BERKAS_UJI . ' belum diisi.');
    }

    pastikanNamaBasisDataUji($dbUji);

    // Aplikasi wajib memakai grup koneksi `tests` agar tidak pernah menyentuh
    // basis data aplikasi, meskipun nilai .env ikut termuat.
    if ($grupUji !== 'tests') {
        gagalLingkunganUji(
            'database.defaultGroup pada ' . NAMA_BERKAS_UJI
            . " harus 'tests', ditemukan '" . $grupUji . "'."
        );
    }

    if ($baseUrl === '') {
        gagalLingkunganUji('app.baseURL pada ' . NAMA_BERKAS_UJI . ' belum diisi.');
    }

    $envAplikasi = bacaBerkasEnvUji($akar . DIRECTORY_SEPARATOR . '.env');
    $dbAplikasi  = $envAplikasi['database.default.database'] ?? '';

    if ($dbAplikasi !== '' && $dbAplikasi === $dbUji) {
        gagalLingkunganUji('basis data uji sama dengan basis data aplikasi (' . $dbAplikasi . ').');
    }

    // Nilai .env.testing harus menang atas .env. CodeIgniter DotEnv tidak
    // menimpa environment variable yang sudah ada, sehingga nilai ini
    // ditetapkan lebih dahulu.
    foreach ($nilai as $kunci => $isi) {
        putenv($kunci . '=' . $isi);
        $_ENV[$kunci]    = $isi;
        $_SERVER[$kunci] = $isi;
    }

    $sudahDimuat = $nilai;

    return $nilai;
}

/**
 * Memastikan sebuah nama basis data adalah basis data uji.
 */
function pastikanNamaBasisDataUji(string $database): void
{
    if ($database === '' || ! str_ends_with($database, '_test')) {
        gagalLingkunganUji('nama basis data "' . $database . '" bukan basis data uji (harus berakhiran _test).');
    }

    $akar       = akarProyekUji();
    $envAplikasi = bacaBerkasEnvUji($akar . DIRECTORY_SEPARATOR . '.env');
    $dbAplikasi  = $envAplikasi['database.default.database'] ?? '';

    if ($dbAplikasi !== '' && $dbAplikasi === $database) {
        gagalLingkunganUji('nama basis data "' . $database . '" adalah basis data aplikasi, bukan basis data uji.');
    }
}

/**
 * Mengambil nilai lingkungan uji.
 */
function nilaiUji(string $kunci, string $cadangan = ''): string
{
    $nilai = muatLingkunganUji();

    return $nilai[$kunci] ?? $cadangan;
}
