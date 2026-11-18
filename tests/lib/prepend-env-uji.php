<?php
/**
 * Auto-prepend lingkungan pengujian.
 *
 * Berkas ini dipasang melalui opsi PHP `auto_prepend_file` oleh
 * tests/run-tests.ps1. Tujuannya menetapkan nilai `.env.testing`
 * (termasuk putenv, $_ENV, dan $_SERVER) SEBELUM CodeIgniter memuat
 * `.env`, sehingga nilai pengujian selalu menang.
 *
 * Tanpa berkas ini, CodeIgniter DotEnv akan mengisi $_ENV dengan nilai
 * `.env` (basis data aplikasi) dan pengujian dapat menyentuh data asli.
 */

require_once __DIR__ . '/lingkungan-uji.php';

muatLingkunganUji();

// Uji tertentu perlu menjalankan kode dengan lingkungan lain (misalnya
// `production`) sambil tetap memakai basis data uji. Nilai ini dibaca dari
// environment variable proses dan hanya berlaku untuk pemanggilan tersebut.
$lingkunganUjiKhusus = getenv('E_UJI_ENVIRONMENT');

if (is_string($lingkunganUjiKhusus) && in_array($lingkunganUjiKhusus, ['development', 'testing', 'production'], true)) {
    putenv('CI_ENVIRONMENT=' . $lingkunganUjiKhusus);
    $_ENV['CI_ENVIRONMENT']    = $lingkunganUjiKhusus;
    $_SERVER['CI_ENVIRONMENT'] = $lingkunganUjiKhusus;
}
