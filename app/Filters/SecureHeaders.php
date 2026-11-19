<?php

namespace App\Filters;

use CodeIgniter\Filters\SecureHeaders as BaseSecureHeaders;

/**
 * Header keamanan aplikasi.
 *
 * Referrer-Policy memakai `strict-origin-when-cross-origin` agar iframe
 * YouTube tetap menerima origin halaman. Nilai bawaan `same-origin` membuat
 * peramban tidak mengirim Referer sama sekali ke youtube-nocookie.com dan
 * dapat memicu galat pemutar (Error 153).
 */
class SecureHeaders extends BaseSecureHeaders
{
    /**
     * @var array<string, string>
     */
    protected $headers = [
        'X-Frame-Options'                   => 'SAMEORIGIN',
        'X-Content-Type-Options'            => 'nosniff',
        'X-Download-Options'                => 'noopen',
        'X-Permitted-Cross-Domain-Policies' => 'none',
        'Referrer-Policy'                   => 'strict-origin-when-cross-origin',
    ];
}
