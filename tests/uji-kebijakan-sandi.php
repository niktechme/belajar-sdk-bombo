<?php
/**
 * Uji kebijakan kata sandi (Kelompok A).
 *
 * Menguji:
 * 1. Kata sandi staf minimal 8 karakter, wajib huruf dan angka.
 * 2. Kata sandi umum ditolak.
 * 3. Kata sandi staf acak selalu memenuhi kebijakan.
 * 4. Kata sandi siswa mengikuti pola huruf kecil + angka yang mudah diketik.
 *
 * Pemakaian:
 *     php tests/uji-kebijakan-sandi.php
 */

require __DIR__ . '/lib/bootstrap-ci.php';

use App\Services\AkunService;
use App\Services\KebijakanSandiService;

$jumlahCek   = 0;
$jumlahGagal = 0;

/**
 * Mencatat hasil pemeriksaan.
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

    echo '[GAGAL] ' . $nama . ($keterangan === '' ? '' : ' — ' . $keterangan) . PHP_EOL;
}

$kebijakan = new KebijakanSandiService();

// 1. Panjang minimal.
cek('Staf: kata sandi 7 karakter ditolak', $kebijakan->kesalahanStaf('Abc1234') !== null);
cek('Staf: kata sandi 8 karakter diterima', $kebijakan->kesalahanStaf('Bombo2026') === null);

// 2. Wajib huruf dan angka.
cek('Staf: kata sandi tanpa angka ditolak', $kebijakan->kesalahanStaf('hanyahuruf') !== null);
cek('Staf: kata sandi tanpa huruf ditolak', $kebijakan->kesalahanStaf('12345678') !== null);
cek('Staf: kombinasi huruf dan angka diterima', $kebijakan->kesalahanStaf('Bombo2026') === null);

// 3. Kata sandi umum.
foreach (['password123', 'admin123', 'guru123', 'siswa123', 'penilai123', 'qwerty123'] as $umum) {
    cek('Staf: kata sandi umum "' . $umum . '" ditolak', $kebijakan->kesalahanStaf($umum) !== null);
}

cek('Staf: kata sandi berulang ditolak', $kebijakan->kesalahanStaf('aaaaaaaa') !== null);

// 4. Kata sandi acak staf.
$acakSah = true;

for ($i = 0; $i < 25; $i++) {
    if ($kebijakan->kesalahanStaf($kebijakan->sandiStafAcak()) !== null) {
        $acakSah = false;
        break;
    }
}

cek('Kata sandi staf acak selalu memenuhi kebijakan', $acakSah);

$akunService = new AkunService();
$sandiUmum  = $akunService->kataSandiAcak();

cek('Kata sandi akun acak (AkunService) memenuhi kebijakan staf', $kebijakan->kesalahanStaf($sandiUmum) === null);

// 5. Kata sandi siswa.
$polaSiswa = true;

for ($i = 0; $i < 25; $i++) {
    if (! preg_match('/^[a-z]{4}[2-9]{2}$/', $akunService->kataSandiSiswa())) {
        $polaSiswa = false;
        break;
    }
}

cek('Kata sandi siswa berpola 4 huruf kecil + 2 angka', $polaSiswa);
cek('Siswa: kata sandi 7 karakter ditolak', $kebijakan->kesalahan('abcdefg', 'siswa') !== null);
cek('Siswa: kata sandi 8 karakter diterima', $kebijakan->kesalahan('abcdefgh', 'siswa') === null);

echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal === 0 ? 0 : 1);
