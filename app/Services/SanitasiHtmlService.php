<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Layanan sanitasi HTML untuk isi materi.
 *
 * Isi materi ditulis melalui editor Summernote (HTML) sehingga harus
 * dibersihkan di sisi server sebelum disimpan. Hanya tag yang diizinkan
 * yang dipertahankan; skrip, atribut peristiwa (onclick, onerror), dan
 * alamat berbahaya dibuang oleh HTMLPurifier.
 */
class SanitasiHtmlService
{
    /**
     * Tag HTML yang diizinkan pada isi materi.
     *
     * @var string
     */
    private const TAG_DIIZINKAN = 'p,br,hr,div,span,strong,b,em,i,u,strike,sub,sup,'
        . 'h1,h2,h3,h4,h5,h6,ul,ol,li,blockquote,pre,code,'
        . 'a[href|title|target|rel],img[src|alt|title|width|height],'
        . 'table,thead,tbody,tfoot,tr,th,td,caption,'
        . 'iframe[src|width|height|title|frameborder]';

    /**
     * Membersihkan HTML dari isi materi.
     */
    public function bersihkan(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', self::TAG_DIIZINKAN);
        $config->set('HTML.TargetBlank', true);
        $config->set('HTML.Nofollow', true);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('Attr.EnableID', false);

        // Hanya video YouTube yang boleh ditampilkan melalui iframe.
        $config->set('URI.SafeIframeRegexp', '%^(https?:)?//(www\.)?youtube(-nocookie)?\.com/embed/[\w-]+%i');
        $config->set('HTML.SafeIframe', true);

        // Skrip sebar dan skrip inline dibuang.
        $config->set('Core.RemoveInvalidImg', true);
        $config->set('AutoFormat.AutoParagraph', false);
        $config->set('AutoFormat.RemoveEmpty', false);

        $config->set('Cache.SerializerPath', WRITEPATH . 'cache');

        $purifier = new HTMLPurifier($config);

        return $purifier->purify($html);
    }

    /**
     * Mengambil teks polos dari HTML (untuk ringkasan materi).
     */
    public function teksPolos(?string $html): string
    {
        if ($html === null) {
            return '';
        }

        $teks = strip_tags($html);
        $teks = html_entity_decode($teks, ENT_QUOTES, 'UTF-8');

        return trim(preg_replace('/\s+/', ' ', $teks) ?? '');
    }
}
