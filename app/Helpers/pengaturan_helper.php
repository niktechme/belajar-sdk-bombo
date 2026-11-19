<?php

/**
 * Helper identitas sekolah.
 *
 * Seluruh halaman publik dan autentikasi mengambil nama sekolah, alamat,
 * dan kontak dari tabel `pengaturan` (satu baris, id = 1). Tidak ada
 * identitas sekolah yang ditulis langsung di dalam view, sehingga operator
 * cukup mengubahnya melalui menu Pengaturan.
 */

use App\Libraries\AlamatPublik;
use App\Models\PengaturanModel;

if (! function_exists('profil_sekolah')) {
    /**
     * Profil sekolah yang sedang aktif.
     *
     * Hasil dibaca sekali per permintaan. Bila tabel belum tersedia
     * (misalnya saat migrasi pertama), nilai bawaan yang aman dipakai agar
     * halaman tidak gagal total.
     *
     * @return array<string, string>
     */
    function profil_sekolah(): array
    {
        static $profil = null;

        if ($profil !== null) {
            return $profil;
        }

        $bawaan = [
            'nama_sekolah'        => 'E-Belajar SDK Bombo',
            'npsn'                => '',
            'alamat'              => '',
            'telepon'             => '',
            'email'               => '',
            'website'             => '',
            'logo'                => '',
            'nama_kepala_sekolah' => '',
            'nip_kepala_sekolah'  => '',
        ];

        try {
            $baris = (new PengaturanModel())->aktif();
        } catch (Throwable $e) {
            $baris = null;
        }

        $profil = array_merge($bawaan, is_array($baris) ? $baris : []);

        foreach ($profil as $kunci => $nilai) {
            $profil[$kunci] = trim((string) $nilai);
        }

        return $profil;
    }
}

if (! function_exists('pengaturan_sekolah')) {
    /**
     * Satu kolom profil sekolah.
     */
    function pengaturan_sekolah(string $kolom, string $bawaan = ''): string
    {
        $profil = profil_sekolah();

        return $profil[$kolom] !== '' ? $profil[$kolom] : $bawaan;
    }
}

if (! function_exists('nama_sekolah')) {
    /**
     * Nama sekolah untuk judul, meta, dan footer.
     */
    function nama_sekolah(): string
    {
        return pengaturan_sekolah('nama_sekolah', 'E-Belajar SDK Bombo');
    }
}

if (! function_exists('app_setting')) {
    /**
     * Satu kolom tabel `pengaturan` (seluruh kolom, bukan hanya profil).
     *
     * Nilai dibaca sekali per permintaan. Bila tabel belum tersedia atau
     * kolom tidak ada, nilai bawaan dikembalikan agar halaman tidak gagal.
     */
    function app_setting(string $kolom, string $bawaan = ''): string
    {
        static $baris = null;
        static $terbaca = false;

        if (! $terbaca) {
            $terbaca = true;

            try {
                $baris = (new PengaturanModel())->aktif();
            } catch (Throwable $e) {
                $baris = null;
            }
        }

        if (! is_array($baris) || ! array_key_exists($kolom, $baris)) {
            return $bawaan;
        }

        $nilai = trim((string) $baris[$kolom]);

        return $nilai !== '' ? $nilai : $bawaan;
    }
}

if (! function_exists('app_name')) {
    /**
     * Nama aplikasi yang tampil pada sidebar dan halaman masuk.
     *
     * Kolom `nama_aplikasi` bersifat opsional (belum ada pada skema saat
     * ini). Bila tidak tersedia, nama bawaan aplikasi dipakai.
     */
    function app_name(): string
    {
        return app_setting('nama_aplikasi', 'E-Belajar SDK Bombo');
    }
}

if (! function_exists('app_logo_url')) {
    /**
     * URL logo aplikasi yang selalu dapat dipakai.
     *
     * Logo unggahan dipakai bila tercatat di pengaturan dan berkasnya masih
     * ada di server. Selain itu, logo default pada aset publik dipakai agar
     * sidebar dan halaman masuk tidak pernah kosong. Cache-buster
     * `?v=filemtime` membuat logo baru langsung tampil setelah diganti.
     */
    function app_logo_url(): string
    {
        $bawaan = 'assets/img/logo.png';
        $logo   = str_replace('\\', '/', ltrim(app_setting('logo'), '/'));
        $jalur  = $bawaan;

        if ($logo !== '' && ! str_contains($logo, '..') && is_file(FCPATH . $logo)) {
            $jalur = $logo;
        }

        $berkas = FCPATH . $jalur;
        $versi  = is_file($berkas) ? filemtime($berkas) : null;

        return base_url($jalur) . ($versi !== false && $versi !== null ? '?v=' . $versi : '');
    }
}

if (! function_exists('logo_sekolah_url')) {
    /**
     * Alias lama untuk app_logo_url().
     *
     * Dipertahankan agar pemanggil lama tetap mendapat fallback logo default
     * dan cache-buster yang sama.
     */
    function logo_sekolah_url(): ?string
    {
        return app_logo_url();
    }
}

if (! function_exists('alamat_sekolah')) {
    /**
     * Alamat lengkap sekolah (satu baris).
     */
    function alamat_sekolah(): string
    {
        return pengaturan_sekolah('alamat');
    }
}

if (! function_exists('kontak_sekolah')) {
    /**
     * Daftar kontak sekolah yang terisi.
     *
     * Bagian kontak pada landing page hanya dirender bila daftar ini tidak
     * kosong. Alamat tidak dimasukkan karena sudah tampil sebagai lokasi.
     *
     * @return list<array{jenis: string, label: string, nilai: string, tautan: string}>
     */
    function kontak_sekolah(): array
    {
        $profil = profil_sekolah();
        $hasil  = [];

        if ($profil['telepon'] !== '') {
            $nomor = preg_replace('/[^0-9+]/', '', $profil['telepon']);

            $hasil[] = [
                'jenis'  => 'telepon',
                'label'  => 'Telepon',
                'nilai'  => $profil['telepon'],
                'tautan' => 'tel:' . $nomor,
            ];
        }

        if ($profil['email'] !== '' && filter_var($profil['email'], FILTER_VALIDATE_EMAIL) !== false) {
            $hasil[] = [
                'jenis'  => 'email',
                'label'  => 'Email',
                'nilai'  => $profil['email'],
                'tautan' => 'mailto:' . $profil['email'],
            ];
        }

        if ($profil['website'] !== '') {
            $tautan = $profil['website'];

            if (! preg_match('#^https?://#i', $tautan)) {
                $tautan = 'https://' . $tautan;
            }

            $hasil[] = [
                'jenis'  => 'website',
                'label'  => 'Situs Web',
                'nilai'  => $profil['website'],
                'tautan' => $tautan,
            ];
        }

        return $hasil;
    }
}

if (! function_exists('base_url_final')) {
    /**
     * Apakah alamat publik sudah final (bukan localhost/placeholder).
     */
    function base_url_final(): bool
    {
        return AlamatPublik::baseUrlFinal();
    }
}

if (! function_exists('url_sitemap')) {
    /**
     * URL sitemap bila alamat publik sudah final.
     */
    function url_sitemap(): ?string
    {
        return base_url_final() ? AlamatPublik::urlDasar() . '/sitemap.xml' : null;
    }
}
