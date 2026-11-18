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

        $profil = profil_sekolah();

        return view('landing', [
            'pageTitle'     => 'Beranda',
            'metaDeskripsi' => 'Media pembelajaran digital ' . $profil['nama_sekolah']
                . ' untuk guru dan siswa: materi pelajaran, latihan, dan hasil belajar dalam satu tempat.',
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
     * Halaman pemeriksaan perilaku tombol masuk pada ponsel.
     *
     * Halaman masuk dimuat di dalam iframe, lalu dikirim secara simulasi
     * untuk memastikan tombol nonaktif dan berubah menjadi "Memproses...".
     * tests/uji-browser.php membaca hasilnya dari DOM.
     */
    public function ujiLoginPerilaku(): ResponseInterface|string
    {
        return view('uji_login_perilaku', ['pageTitle' => 'Pemeriksaan Perilaku Tombol Masuk']);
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
