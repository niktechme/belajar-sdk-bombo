<?php

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Layanan unggah berkas (foto sampul, lampiran materi, dan gambar pada
 * editor Summernote).
 *
 * Memastikan berkas yang diunggah sesuai jenis dan ukuran yang
 * diperbolehkan, lalu menyimpannya pada folder unggahan publik dengan
 * nama berkas acak agar tidak menimpa berkas lain.
 */
class UnggahService
{
    /**
     * Folder unggahan foto profil (guru dan siswa).
     */
    public const FOLDER_PROFIL = 'profil';

    /**
     * Folder unggahan materi (gambar sampul, lampiran, dan gambar editor).
     */
    public const FOLDER_MATERI = 'materi';

    /**
     * Folder unggahan gambar soal pada bank soal.
     */
    public const FOLDER_SOAL = 'soal';

    /**
     * Folder unggahan logo sekolah pada pengaturan aplikasi.
     */
    public const FOLDER_PENGATURAN = 'pengaturan';

    /**
     * Ukuran maksimum berkas foto (2 MB).
     */
    public const UKURAN_MAKS_FOTO = 2097152;

    /**
     * Ukuran maksimum berkas lampiran (5 MB).
     */
    public const UKURAN_MAKS_LAMPIRAN = 5242880;

    /**
     * Daftar jenis berkas gambar yang diizinkan.
     *
     * @var array<string, string>
     */
    public const TIPE_GAMBAR = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Daftar jenis berkas lampiran yang diizinkan.
     *
     * @var array<string, string>
     */
    public const TIPE_LAMPIRAN = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
    ];

    /**
     * Menyimpan foto profil guru atau siswa.
     *
     * @return string|null Path relatif foto, atau null bila tidak ada berkas baru.
     *
     * @throws RuntimeException Bila jenis atau ukuran berkas tidak sesuai.
     */
    public function simpanFoto(?UploadedFile $file, ?string $fotoLama = null): ?string
    {
        return $this->simpan($file, self::FOLDER_PROFIL, self::TIPE_GAMBAR, self::UKURAN_MAKS_FOTO, $fotoLama, 'Format foto harus berupa JPG, PNG, atau WEBP.');
    }

    /**
     * Menyimpan lampiran materi (PDF atau gambar).
     *
     * @return string|null Path relatif berkas, atau null bila tidak ada berkas baru.
     *
     * @throws RuntimeException Bila jenis atau ukuran berkas tidak sesuai.
     */
    public function simpanLampiran(?UploadedFile $file, ?string $lama = null): ?string
    {
        return $this->simpan($file, self::FOLDER_MATERI, self::TIPE_LAMPIRAN, self::UKURAN_MAKS_LAMPIRAN, $lama, 'Format lampiran harus berupa PDF, JPG, PNG, atau WEBP.');
    }

    /**
     * Menyimpan gambar yang diunggah dari editor Summernote.
     *
     * @throws RuntimeException Bila jenis atau ukuran berkas tidak sesuai.
     */
    public function simpanGambarEditor(?UploadedFile $file): ?string
    {
        return $this->simpan($file, self::FOLDER_MATERI, self::TIPE_GAMBAR, self::UKURAN_MAKS_FOTO, null, 'Format gambar harus berupa JPG, PNG, atau WEBP.');
    }

    /**
     * Menyimpan gambar soal pada bank soal.
     *
     * Bila `$gambarLama` diisi, berkas lama dihapus setelah berkas baru
     * berhasil disimpan.
     *
     * @throws RuntimeException Bila jenis atau ukuran berkas tidak sesuai.
     */
    public function simpanGambarSoal(?UploadedFile $file, ?string $gambarLama = null): ?string
    {
        return $this->simpan($file, self::FOLDER_SOAL, self::TIPE_GAMBAR, self::UKURAN_MAKS_FOTO, $gambarLama, 'Format gambar soal harus berupa JPG, PNG, atau WEBP.');
    }

    /**
     * Menyimpan logo sekolah.
     *
     * @throws RuntimeException Bila jenis atau ukuran berkas tidak sesuai.
     */
    public function simpanLogo(?UploadedFile $file, ?string $logoLama = null): ?string
    {
        return $this->simpan($file, self::FOLDER_PENGATURAN, self::TIPE_GAMBAR, self::UKURAN_MAKS_FOTO, $logoLama, 'Format logo harus berupa JPG, PNG, atau WEBP.');
    }

    /**
     * Menyimpan berkas secara umum.
     *
     * @param array<string, string> $tipeDiizinkan
     *
     * @throws RuntimeException Bila jenis atau ukuran berkas tidak sesuai.
     */
    private function simpan(
        ?UploadedFile $file,
        string $folder,
        array $tipeDiizinkan,
        int $ukuranMaks,
        ?string $berkasLama,
        string $pesanJenis
    ): ?string {
        if ($file === null || ! $file->isValid() || $file->getSize() === 0) {
            return $berkasLama;
        }

        if ($file->getSize() > $ukuranMaks) {
            throw new RuntimeException('Ukuran berkas melebihi batas ' . round($ukuranMaks / 1048576, 1) . ' MB.');
        }

        $mime = (string) $file->getMimeType();

        if (! isset($tipeDiizinkan[$mime])) {
            throw new RuntimeException($pesanJenis);
        }

        $folderTujuan = FCPATH . 'uploads/' . $folder;

        if (! is_dir($folderTujuan)) {
            mkdir($folderTujuan, 0755, true);
        }

        $namaBaru = $folder . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $tipeDiizinkan[$mime];

        $file->move($folderTujuan, $namaBaru);

        $this->hapusBerkasLama($berkasLama, $folder);

        return 'uploads/' . $folder . '/' . $namaBaru;
    }

    /**
     * Menghapus berkas lama.
     *
     * Keamanan: hanya berkas di dalam folder unggahan yang boleh dihapus.
     */
    public function hapusBerkasLama(?string $path, string $folder): void
    {
        if ($path === null || $path === '') {
            return;
        }

        if (! str_starts_with($path, 'uploads/' . $folder . '/')) {
            return;
        }

        $lokasi = FCPATH . $path;

        if (is_file($lokasi)) {
            unlink($lokasi);
        }
    }

    /**
     * Menghapus berkas foto lama pada folder profil.
     */
    public function hapusFotoLama(?string $pathFoto): void
    {
        $this->hapusBerkasLama($pathFoto, self::FOLDER_PROFIL);
    }
}
