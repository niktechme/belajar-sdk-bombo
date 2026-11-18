<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * Halaman publik (landing page).
 */
class HomeController extends BaseController
{
    /**
     * Menampilkan halaman awal aplikasi.
     *
     * Jika pengguna sudah login, halaman langsung dialihkan ke
     * dashboard sesuai perannya.
     */
    public function index(): ResponseInterface|string
    {
        if (is_logged_in()) {
            return $this->redirectToDashboard();
        }

        return view('landing', [
            'pageTitle' => 'Selamat Datang',
        ]);
    }

    /**
     * Halaman pemeriksaan tampilan (hanya pada lingkungan pengembangan).
     */
    public function ujiHalaman(): ResponseInterface|string
    {
        return view('smoke_test', ['pageTitle' => 'Pemeriksaan Tampilan']);
    }

    /**
     * Halaman pemeriksaan perilaku tombol tampil/sembunyi kata sandi.
     *
     * Halaman ini memuat halaman masuk di dalam iframe, mengklik tombol
     * toggle secara nyata melalui JavaScript, lalu menuliskan hasil
     * pemeriksaan ke DOM induk. tests/uji-browser.php membaca hasil itu
     * dari DOM yang dihasilkan peramban headless.
     */
    public function ujiToggleSandi(): ResponseInterface|string
    {
        return view('uji_toggle_sandi', ['pageTitle' => 'Pemeriksaan Toggle Kata Sandi']);
    }

    /**
     * Menampilkan lingkungan dan basis data yang sedang dipakai server.
     *
     * Hanya tersedia pada lingkungan development/testing. Dipakai oleh
     * tests/run-tests.ps1 untuk memastikan server uji tidak menunjuk ke
     * basis data aplikasi.
     */
    public function ujiLingkungan(): ResponseInterface
    {
        $koneksi = db_connect();
        $hasil   = $koneksi->query('SELECT DATABASE() AS nama');
        $database = $hasil === false ? '' : (string) ($hasil->getRow()->nama ?? '');

        return $this->response->setJSON([
            'lingkungan' => ENVIRONMENT,
            'database'   => $database,
        ]);
    }

    /**
     * Memberi informasi ketika halaman keluar diakses melalui GET.
     *
     * Keluar aplikasi hanya dapat dilakukan melalui tombol "Keluar"
     * pada halaman aplikasi (metode POST).
     */
    public function logoutInfo(): ResponseInterface
    {
        return redirect()
            ->to(route_to('auth.login'))
            ->with('info', 'Silakan gunakan tombol "Keluar" pada pojok kanan atas untuk keluar dari aplikasi.');
    }
}
