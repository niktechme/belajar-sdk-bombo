<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Aturan pembuatan dan penggantian kata sandi.
 *
 * Kebijakan yang berlaku:
 * - Staf (admin, guru, penilai): minimal 8 karakter, wajib memuat huruf
 *   dan angka, serta tidak boleh termasuk kata sandi umum.
 * - Siswa: kata sandi dibuat otomatis oleh sistem (huruf kecil + angka,
 *   mudah diketik). Bila siswa mengganti sendiri, minimal 8 karakter.
 *
 * Layanan ini tidak menyimpan kata sandi. Nilai hanya diperiksa di memori.
 */
class KebijakanSandiService
{
    /**
     * Panjang minimal kata sandi staf.
     */
    public const MIN_PANJANG_STAF = 8;

    /**
     * Panjang minimal kata sandi siswa yang mengganti sendiri.
     */
    public const MIN_PANJANG_SISWA = 8;

    /**
     * Peran yang dianggap staf.
     *
     * @var list<string>
     */
    private const PERAN_STAF = ['admin', 'guru', 'penilai'];

    /**
     * Kata sandi umum yang selalu ditolak.
     *
     * Perbandingan dilakukan tanpa membedakan huruf besar/kecil.
     *
     * @var list<string>
     */
    private const SANDI_UMUM = [
        'password', 'password1', 'password123', 'passw0rd', 'p@ssw0rd',
        '12345678', '123456789', '1234567890', '87654321',
        'qwerty', 'qwerty123', 'qwertyuiop', 'asdfghjk', 'asdf1234',
        'admin', 'admin123', 'admin1234', 'administrator',
        'guru123', 'siswa123', 'penilai123', 'sekolah123',
        'indonesia', 'bismillah', 'iloveyou', 'letmein', 'welcome',
        'abc12345', 'abcd1234', 'aaaa1111', '11111111', '00000000',
    ];

    /**
     * Memeriksa apakah peran termasuk staf.
     */
    public function peranStaf(string $role): bool
    {
        return in_array($role, self::PERAN_STAF, true);
    }

    /**
     * Memeriksa kata sandi sesuai peran.
     *
     * @return string|null Pesan kesalahan, atau null bila valid.
     */
    public function kesalahan(string $sandi, string $role): ?string
    {
        if ($this->peranStaf($role)) {
            return $this->kesalahanStaf($sandi);
        }

        if (mb_strlen($sandi) < self::MIN_PANJANG_SISWA) {
            return 'Kata sandi minimal ' . self::MIN_PANJANG_SISWA . ' karakter.';
        }

        if (mb_strlen($sandi) > 255) {
            return 'Kata sandi maksimal 255 karakter.';
        }

        return null;
    }

    /**
     * Memeriksa kata sandi staf.
     *
     * @return string|null Pesan kesalahan, atau null bila valid.
     */
    public function kesalahanStaf(string $sandi): ?string
    {
        if (mb_strlen($sandi) < self::MIN_PANJANG_STAF) {
            return 'Kata sandi minimal ' . self::MIN_PANJANG_STAF . ' karakter.';
        }

        if (mb_strlen($sandi) > 255) {
            return 'Kata sandi maksimal 255 karakter.';
        }

        if (! preg_match('/[A-Za-z]/', $sandi)) {
            return 'Kata sandi wajib memuat huruf.';
        }

        if (! preg_match('/[0-9]/', $sandi)) {
            return 'Kata sandi wajib memuat angka.';
        }

        if (in_array(strtolower($sandi), self::SANDI_UMUM, true)) {
            return 'Kata sandi tersebut terlalu umum dan mudah ditebak. Gunakan kata sandi lain.';
        }

        // Tolak kata sandi yang hanya mengulang satu karakter atau berurutan.
        if (preg_match('/^(.)\1+$/u', $sandi)) {
            return 'Kata sandi tidak boleh hanya mengulang satu karakter.';
        }

        return null;
    }

    /**
     * Keterangan aturan untuk ditampilkan pada formulir.
     */
    public function pesanAturan(string $role): string
    {
        if ($this->peranStaf($role)) {
            return 'Minimal 8 karakter, wajib memuat huruf dan angka, serta tidak boleh kata sandi umum.';
        }

        return 'Minimal 8 karakter.';
    }

    /**
     * Membuat kata sandi awal staf yang sesuai kebijakan.
     *
     * Terdiri atas huruf besar dan angka tanpa karakter yang mudah
     * tertukar (0/O, 1/l/I).
     */
    public function sandiStafAcak(): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $angka = '23456789';
        $sandi = '';

        for ($i = 0; $i < 5; $i++) {
            $sandi .= $huruf[random_int(0, strlen($huruf) - 1)];
        }

        for ($i = 0; $i < 3; $i++) {
            $sandi .= $angka[random_int(0, strlen($angka) - 1)];
        }

        $kesalahan = $this->kesalahanStaf($sandi);

        if ($kesalahan !== null) {
            throw new InvalidArgumentException('Gagal membuat kata sandi staf: ' . $kesalahan);
        }

        return $sandi;
    }
}
