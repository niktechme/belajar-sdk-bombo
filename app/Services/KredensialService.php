<?php

namespace App\Services;

/**
 * Penyimpanan sementara kredensial akun yang baru dibuat atau diatur ulang.
 *
 * Kata sandi asli hanya berada di memori dan sesi selama beberapa menit,
 * lalu dihapus setelah ditampilkan satu kali. Nilai ini tidak pernah
 * disimpan pada basis data maupun berkas log.
 */
class KredensialService
{
    /**
     * Kunci sesi penyimpan kredensial sementara.
     */
    private const KUNCI_SESI = 'kredensial_sekali';

    /**
     * Masa berlaku kredensial sementara (detik).
     */
    public const UMUR_DETIK = 900;

    /**
     * Folder berkas kredensial sekali baca (di luar document root).
     */
    public static function folderBerkas(): string
    {
        return WRITEPATH . 'kredensial';
    }

    /**
     * Menghapus berkas kredensial sementara yang sudah lebih lama dari
     * 15 menit. Berkas .txt (kata sandi satu akun) dan .pdf (kartu login
     * hasil impor) tidak boleh menetap di server.
     *
     * @return list<string> Berkas yang dihapus (atau akan dihapus bila
     *                      $pratinjau bernilai true).
     */
    public static function bersihkanBerkasKedaluwarsa(?int $umurDetik = null, bool $pratinjau = false): array
    {
        $umur   = $umurDetik ?? self::UMUR_DETIK;
        $folder = self::folderBerkas();

        if (! is_dir($folder)) {
            return [];
        }

        $batas = time() - max(1, $umur);
        $hasil = [];

        // glob() tidak mendukung brace di semua sistem (terutama Windows),
        // sehingga kedua pola dipindai terpisah.
        $daftar = array_merge(
            glob($folder . DIRECTORY_SEPARATOR . '*.txt') ?: [],
            glob($folder . DIRECTORY_SEPARATOR . '*.pdf') ?: []
        );

        foreach ($daftar as $jalur) {
            if (! is_file($jalur)) {
                continue;
            }

            $waktu = @filemtime($jalur);

            if ($waktu === false || $waktu >= $batas) {
                continue;
            }

            if ($pratinjau) {
                $hasil[] = $jalur;

                continue;
            }

            if (@unlink($jalur)) {
                $hasil[] = $jalur;
            }
        }

        return $hasil;
    }

    /**
     * Menyimpan sekumpulan kredensial dan mengembalikan token sekali pakai.
     *
     * @param list<array{nama: string, username: string, password: string, peran: string, kelas?: string}> $daftar
     */
    public function simpan(string $judul, array $daftar): string
    {
        $token = bin2hex(random_bytes(16));
        $semua = $this->semua();

        // Bersihkan entri kedaluwarsa.
        $batas = time() - self::UMUR_DETIK;

        foreach ($semua as $kunci => $item) {
            if ((int) ($item['waktu'] ?? 0) < $batas) {
                unset($semua[$kunci]);
            }
        }

        $semua[$token] = [
            'judul' => $judul,
            'daftar' => array_values($daftar),
            'waktu' => time(),
        ];

        session()->set(self::KUNCI_SESI, $semua);

        return $token;
    }

    /**
     * Mengambil sekaligus menghapus kredensial berdasarkan token.
     *
     * @return array{judul: string, daftar: list<array<string, string>>}|null
     */
    public function ambil(string $token): ?array
    {
        $semua = $this->semua();
        $item  = $semua[$token] ?? null;

        unset($semua[$token]);
        session()->set(self::KUNCI_SESI, $semua);

        if (! is_array($item)) {
            return null;
        }

        if ((int) ($item['waktu'] ?? 0) < time() - self::UMUR_DETIK) {
            return null;
        }

        return [
            'judul'  => (string) $item['judul'],
            'daftar' => $this->normalisasi($item['daftar'] ?? []),
        ];
    }

    /**
     * Membaca seluruh kredensial sementara pada sesi.
     *
     * @return array<string, array<string, mixed>>
     */
    private function semua(): array
    {
        $nilai = session()->get(self::KUNCI_SESI);

        return is_array($nilai) ? $nilai : [];
    }

    /**
     * Menormalkan data kredensial agar hanya memuat kolom yang dikenal.
     *
     * @param array<int, array<string, mixed>> $daftar
     *
     * @return list<array<string, string>>
     */
    public function normalisasi(array $daftar): array
    {
        $hasil = [];

        foreach ($daftar as $item) {
            if (! is_array($item)) {
                continue;
            }

            $username = trim((string) ($item['username'] ?? ''));
            $password = (string) ($item['password'] ?? '');

            if ($username === '' || $password === '') {
                continue;
            }

            $hasil[] = [
                'nama'     => trim((string) ($item['nama'] ?? '')),
                'username' => $username,
                'password' => $password,
                'peran'    => trim((string) ($item['peran'] ?? '')),
                'kelas'    => trim((string) ($item['kelas'] ?? '')),
            ];
        }

        return $hasil;
    }
}
