<?php

namespace App\Services;

use App\Models\PengaturanModel;

/**
 * Menentukan apakah akun siswa boleh mengakses aplikasi.
 *
 * Kebijakan diambil dari Pengaturan: bila batasan akses siswa per kelas
 * diaktifkan, hanya siswa pada tingkat kelas yang terdaftar yang boleh
 * masuk (bawaan: kelas 5 dan 6). Administrator dapat mengubahnya dari
 * halaman Pengaturan. Akun demo (is_demo = 1) dikecualikan karena dipakai
 * untuk uji coba dan pengujian otomatis, bukan data siswa sungguhan.
 * Akun siswa tanpa data master siswa tertaut juga ditolak selama batasan
 * aktif (tingkat tidak dapat ditentukan).
 */
class AksesSiswaKelasService
{
    /**
     * Tingkat kelas bawaan bila pengaturan belum tersedia.
     *
     * @var list<int>
     */
    public const TINGKAT_BAWAAN = [5, 6];

    /**
     * Memeriksa izin akses akun siswa berdasarkan kelas pada data master.
     */
    public function bolehAkses(int $userId): bool
    {
        $baris = db_connect()->table('users')
            ->select('users.is_demo, kelas.tingkat, kelas.nama AS kelas_nama')
            ->join('siswa', 'siswa.user_id = users.id', 'left')
            ->join('kelas', 'kelas.id = siswa.kelas_id', 'left')
            ->where('users.id', $userId)
            ->get()
            ->getRowArray();

        if ($baris === null) {
            return false;
        }

        if ((int) ($baris['is_demo'] ?? 0) === 1) {
            return true;
        }

        $pengaturan = new PengaturanModel();

        if (! $pengaturan->batasiAksesSiswaKelas()) {
            return true;
        }

        $tingkat = self::parseTingkat($baris['tingkat'] ?? null)
            ?? self::parseTingkat($baris['kelas_nama'] ?? null);

        return in_array($tingkat, $pengaturan->tingkatKelasSiswaIzin(), true);
    }

    /**
     * Pesan penolakan yang menyebut tingkat kelas yang saat ini diizinkan.
     */
    public function pesanDitolak(): string
    {
        $izin = (new PengaturanModel())->tingkatKelasSiswaIzin();

        if ($izin === []) {
            return 'Akun siswa tidak termasuk tingkat kelas yang diizinkan mengakses aplikasi. Hubungi administrator sekolah bila Anda memerlukan bantuan.';
        }

        $terakhir = array_pop($izin);
        $daftar   = $izin === [] ? (string) $terakhir : implode(', ', $izin) . ' dan ' . $terakhir;

        return 'Akun siswa hanya dapat digunakan oleh siswa kelas ' . $daftar
            . '. Hubungi administrator sekolah bila Anda memerlukan bantuan.';
    }

    /**
     * Mengekstrak angka tingkat dari teks kelas.
     *
     * Contoh: "Kelas 5" -> 5, "5A" -> 5, "6" -> 6. Nilai tanpa angka -> null.
     */
    public static function parseTingkat(?string $teks): ?int
    {
        $teks = trim((string) $teks);

        if ($teks === '' || preg_match('/(\d{1,2})/', $teks, $cocok) !== 1) {
            return null;
        }

        return (int) $cocok[1];
    }
}
