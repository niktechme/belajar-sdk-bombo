<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;
use App\Models\KuisModel;
use App\Models\MateriModel;
use App\Models\PercobaanModel;
use App\Models\SiswaModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Dasbor Siswa.
 *
 * Menampilkan ringkasan materi yang tersedia, latihan yang dapat dikerjakan,
 * serta nilai terakhir yang pernah dikerjakan siswa.
 */
class DashboardController extends BaseController
{
    public function index(): ResponseInterface|string
    {
        $siswa   = (new SiswaModel())->where('user_id', current_user_id())->first();
        $kelasId = $siswa === null ? 0 : (int) $siswa['kelas_id'];
        $siswaId = $siswa === null ? 0 : (int) $siswa['id'];

        $materi = new MateriModel();
        $kuis   = new KuisModel();

        $percobaanTerakhir = null;

        if ($siswaId > 0) {
            $percobaanTerakhir = (new PercobaanModel())
                ->select('percobaan.*, kuis.judul, kuis.jenis')
                ->join('kuis', 'kuis.id = percobaan.kuis_id')
                ->where('percobaan.siswa_id', $siswaId)
                ->whereIn('percobaan.status', ['selesai', 'habis_waktu'])
                ->orderBy('percobaan.finished_at', 'DESC')
                ->first();
        }

        return $this->render('siswa/dashboard', [
            'pageTitle' => 'Beranda Belajar',
            'namaSiswa' => $siswa['nama_lengkap'] ?? user_display_name(),
            'statistik' => [
                'totalMateri' => $materi->where('kelas_id', $kelasId)->where('status', 'terbit')->countAllResults(),
                'totalKuis'   => $kuis->where('kelas_id', $kelasId)->where('status', 'dipublikasikan')->countAllResults(),
                'totalDikerjakan' => $siswaId > 0
                    ? (new PercobaanModel())->where('siswa_id', $siswaId)->whereIn('status', ['selesai', 'habis_waktu'])->countAllResults()
                    : 0,
            ],
            'percobaanTerakhir' => $percobaanTerakhir,
        ]);
    }
}
