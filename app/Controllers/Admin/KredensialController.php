<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\EksporService;
use App\Services\KredensialService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Menampilkan kredensial akun satu kali dan mencetak kartu login (PDF).
 *
 * Kata sandi asli tidak pernah disimpan pada basis data. Nilainya hanya
 * berada pada sesi selama beberapa menit, ditampilkan satu kali, lalu
 * dihapus. Halaman ini tidak dapat dibuka ulang setelah ditampilkan.
 */
class KredensialController extends BaseController
{
    /**
     * Menampilkan kredensial berdasarkan token sekali pakai.
     */
    public function tampil(string $token): ResponseInterface|string
    {
        $data = (new KredensialService())->ambil($token);

        if ($data === null) {
            return redirect()
                ->to(route_to('admin.akun'))
                ->with('info', 'Kredensial sudah ditampilkan sebelumnya atau telah kedaluwarsa. Atur ulang kata sandi bila diperlukan.');
        }

        return $this->render('admin/kredensial/index', [
            'pageTitle' => 'Kredensial Akun',
            'judul'     => $data['judul'],
            'daftar'    => $data['daftar'],
        ]);
    }

    /**
     * Mencetak kartu login (PDF) dari kredensial yang sedang ditampilkan.
     *
     * Data dikirim melalui formulir halaman kredensial. Halaman tersebut
     * memang sudah menampilkan kata sandi satu kali, sehingga pengiriman
     * ulang lewat formulir tidak menambah paparan.
     */
    public function pdf(): ResponseInterface
    {
        $mentah = (string) $this->request->getPost('daftar');
        $daftar = json_decode($mentah, true);

        if (! is_array($daftar)) {
            return redirect()
                ->to(route_to('admin.akun'))
                ->with('error', 'Data kredensial untuk kartu login tidak valid.');
        }

        $daftar = (new KredensialService())->normalisasi($daftar);

        if ($daftar === []) {
            return redirect()
                ->to(route_to('admin.akun'))
                ->with('error', 'Tidak ada kredensial yang dapat dicetak.');
        }

        $judul = trim((string) $this->request->getPost('judul'));

        if ($judul === '') {
            $judul = 'Akun Pengguna';
        }

        $pdf = (new EksporService())->pdfKartuLogin($judul, $daftar);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="kartu-login.pdf"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($pdf);
    }
}
