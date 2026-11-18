<?php

namespace App\Libraries;

/**
 * Pemeriksaan alamat publik aplikasi.
 *
 * Sitemap dan baris `Sitemap:` pada robots.txt hanya boleh dipublikasikan
 * setelah `app.baseURL` menunjuk alamat sekolah yang sebenarnya. Selama
 * nilai tersebut masih berupa placeholder pengembangan, keduanya dilewati
 * agar mesin pencari tidak menerima alamat yang salah.
 */
class AlamatPublik
{
    /**
     * Penanda bahwa baseURL masih berupa placeholder.
     *
     * @var list<string>
     */
    private const PENANDA_PLACEHOLDER = [
        'localhost',
        '127.0.0.1',
        '[::1]',
        'example.',
        'example/',
        '<',
        'domain-sekolah',
    ];

    /**
     * Apakah app.baseURL sudah menunjuk alamat final (bukan placeholder).
     */
    public static function baseUrlFinal(): bool
    {
        $url = strtolower(trim((string) config('App')->baseURL));

        if ($url === '' || ! preg_match('#^https?://#', $url)) {
            return false;
        }

        foreach (self::PENANDA_PLACEHOLDER as $penanda) {
            if (str_contains($url, $penanda)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Alamat dasar tanpa garis miring di akhir.
     */
    public static function urlDasar(): string
    {
        return rtrim((string) config('App')->baseURL, '/');
    }

    /**
     * Alamat publik halaman landing.
     */
    public static function urlLanding(): string
    {
        return self::urlDasar() . '/';
    }
}
