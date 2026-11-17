<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PengaturanModel;
use App\Services\DasborService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Dasbor akhir Administrator (Modul H).
 *
 * Seluruh angka dihitung real-time melalui DasborService: jumlah pengguna,
 * materi, kuis, aktivitas belajar, distribusi nilai, komposisi akun,
 * ringkasan kelayakan, aktivitas terbaru, dan informasi sistem.
 */
class DashboardController extends BaseController
{
    public function index(): ResponseInterface|string
    {
        $dasbor = new DasborService();

        return $this->render('admin/dashboard', [
            'pageTitle'          => 'Dasbor Administrator',
            'statistik'          => $dasbor->ringkasan(),
            'aktivitasHarian'    => $dasbor->aktivitasHarian(14),
            'distribusiNilai'    => $dasbor->distribusiNilai(),
            'komposisiPengguna'  => $dasbor->komposisiPengguna(),
            'kelayakan'          => $dasbor->kelayakanRingkas(6),
            'aktivitasTerbaru'   => $dasbor->aktivitasTerbaru(8),
            'sistem'             => $dasbor->informasiSistem(),
            'sekolah'            => (new PengaturanModel())->aktif() ?? [],
        ]);
    }
}
