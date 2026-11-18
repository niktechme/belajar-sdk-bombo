<?php
/**
 * Memeriksa bahwa skrip uji benar-benar menuju basis data uji.
 *
 * Keluaran berupa JSON agar dapat dibaca tests/run-tests.ps1. Skrip
 * berhenti dengan kode 3 bila lingkungan atau basis data tidak sesuai.
 *
 * Pemakaian:
 *     php tests/lib/cek-db-uji.php
 */

require_once __DIR__ . '/koneksi.php';

$koneksi = koneksiBasisData();
$database = nilaiUji('database.tests.database');

echo json_encode([
    'lingkungan' => nilaiUji('CI_ENVIRONMENT'),
    'database'   => $database,
    'hostname'   => nilaiUji('database.tests.hostname'),
], JSON_UNESCAPED_UNICODE) . PHP_EOL;

$koneksi->close();

exit(0);
