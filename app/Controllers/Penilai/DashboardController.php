<?php

namespace App\Controllers\Penilai;

use App\Controllers\BaseController;
use App\Services\KelayakanService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Dasbor Penilai (Ahli Materi & Ahli Media).
 *
 * Menampilkan daftar angket yang tersedia untuk kelompok responden
 * penilai beserta status pengisiannya.
 */
class DashboardController extends BaseController
{
    public function index(): ResponseInterface|string
    {
        return $this->render('penilai/dashboard', [
            'pageTitle'    => 'Dasbor Penilai',
            'daftarAngket' => (new KelayakanService())->daftarAngketPenilai((int) current_user_id()),
        ]);
    }
}
