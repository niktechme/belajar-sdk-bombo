<?php

namespace App\Controllers;

use App\Libraries\AlamatPublik;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Sitemap XML halaman publik.
 *
 * Rute controller ini hanya didaftarkan ketika `app.baseURL` sudah
 * menunjuk alamat sekolah yang sebenarnya. Pemeriksaan di dalam method
 * menjadi lapisan kedua agar sitemap tidak pernah menyajikan alamat uji.
 */
class SitemapController extends BaseController
{
    public function index(): ResponseInterface
    {
        if (! AlamatPublik::baseUrlFinal()) {
            return $this->response
                ->setStatusCode(404)
                ->setContentType('text/plain')
                ->setBody('Sitemap belum tersedia.');
        }

        $landing = AlamatPublik::urlLanding();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
            . '  <url>' . "\n"
            . '    <loc>' . esc($landing, 'xml') . '</loc>' . "\n"
            . '    <changefreq>monthly</changefreq>' . "\n"
            . '    <priority>1.0</priority>' . "\n"
            . '  </url>' . "\n"
            . '</urlset>' . "\n";

        return $this->response
            ->setContentType('application/xml')
            ->setBody($xml);
    }
}
