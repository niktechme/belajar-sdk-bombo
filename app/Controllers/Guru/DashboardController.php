<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Models\KuisModel;
use App\Models\MateriModel;
use App\Models\SoalModel;
use App\Models\SiswaModel;
use App\Models\GuruModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Dasbor Guru.
 *
 * Menampilkan ringkasan materi, bank soal, dan kuis yang dibuat guru
 * beserta jumlah siswa pada kelas yang diampu.
 */
class DashboardController extends BaseController
{
    public function index(): ResponseInterface|string
    {
        $guru  = (new GuruModel())->where('user_id', current_user_id())->first();
        $guruId = $guru === null ? 0 : (int) $guru['id'];

        $materi = new MateriModel();
        $soal   = new SoalModel();
        $kuis   = new KuisModel();

        return $this->render('guru/dashboard', [
            'pageTitle' => 'Dasbor Guru',
            'namaGuru'  => $guru['nama_lengkap'] ?? user_display_name(),
            'statistik' => [
                'totalMateri'  => $materi->where('guru_id', $guruId)->countAllResults(),
                'materiTerbit' => $materi->where('guru_id', $guruId)->where('status', 'terbit')->countAllResults(),
                'totalSoal'    => $soal->where('guru_id', $guruId)->countAllResults(),
                'totalKuis'    => $kuis->where('guru_id', $guruId)->countAllResults(),
                'kuisAktif'    => $kuis->where('guru_id', $guruId)->where('status', 'dipublikasikan')->countAllResults(),
                'totalSiswa'   => (new SiswaModel())->countAllResults(),
            ],
        ]);
    }
}
