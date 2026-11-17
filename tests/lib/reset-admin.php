<?php
/**
 * Menyiapkan kembali akun administrator untuk pengujian otomatis.
 *
 * Kata sandi administrator ditetapkan menjadi `admin123` dan flag
 * wajib ganti kata sandi diaktifkan kembali, sehingga setiap skrip uji
 * selalu dapat masuk dengan satu percobaan (tidak terkena pembatas
 * percobaan login).
 *
 * Pemakaian:
 *     php tests/lib/reset-admin.php
 */

$akar = dirname(__DIR__, 2);

require $akar . '/vendor/autoload.php';

require __DIR__ . '/koneksi.php';

$koneksi = koneksiBasisData();

$koneksi->query(
    "UPDATE users SET password_hash = '" . password_hash('admin123', PASSWORD_DEFAULT) . "', "
    . "must_change_password = 1, is_active = 1 WHERE username = 'admin'"
);

echo "Akun administrator siap untuk pengujian (kata sandi admin123).\n";

exit(0);
