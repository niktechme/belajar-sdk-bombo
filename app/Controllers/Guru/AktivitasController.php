<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Models\AktivitasSiswaModel;
use App\Models\KelasModel;
use App\Models\MateriModel;
use App\Models\SiswaModel;
use App\Services\EksporService;
use App\Services\PengampuService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul E: laporan aktivitas belajar siswa.
 *
 * Guru hanya dapat melihat aktivitas siswa pada kelas yang diampunya.
 */
class AktivitasController extends BaseController
{
    /**
     * Daftar aktivitas belajar.
     */
    public function index(): ResponseInterface|string
    {
        $filter   = $this->ambilFilter();
        $data     = $this->ambilDataAktivitas($filter);
        $kelasIds = $this->scopeKelasId();

        return $this->render('guru/aktivitas/index', [
            'pageTitle' => 'Laporan Aktivitas Belajar',
            'aktivitas' => $data['baris'],
            'ringkasan' => $data['ringkasan'],
            'kelas'     => $this->daftarKelas(),
            'siswa'     => $this->daftarSiswa($kelasIds),
            'materi'    => $this->daftarMateri($kelasIds),
            'filter'    => $filter,
        ]);
    }

    /**
     * Mengekspor laporan aktivitas ke format Excel.
     */
    public function ekspor(): ResponseInterface
    {
        $filter = $this->ambilFilter();
        $data   = $this->ambilDataAktivitas($filter);

        $spreadsheet = (new EksporService())->eksporAktivitas($data['baris']);

        return $this->responsExcel($spreadsheet, 'aktivitas-belajar-' . date('Ymd'));
    }

    /**
     * Daftar kelas yang berada dalam lingkup laporan.
     *
     * @return list<int>
     */
    protected function scopeKelasId(): array
    {
        $guru = (new \App\Models\GuruModel())->where('user_id', current_user_id())->first();

        if ($guru === null) {
            return [];
        }

        return (new PengampuService())->kelasIds((int) $guru['id']);
    }

    /**
     * Daftar kelas yang dapat dipilih pada filter.
     *
     * @return list<array<string, mixed>>
     */
    protected function daftarKelas(): array
    {
        $kelasIds = $this->scopeKelasId();

        $builder = (new KelasModel())->orderBy('nama', 'ASC');

        if ($kelasIds !== []) {
            $builder->whereIn('id', $kelasIds);
        } else {
            $builder->where('id', 0);
        }

        return $builder->findAll();
    }

    /**
     * Daftar siswa sesuai lingkup laporan.
     *
     * @param list<int> $kelasIds
     *
     * @return list<array<string, mixed>>
     */
    protected function daftarSiswa(array $kelasIds): array
    {
        $builder = (new SiswaModel())->select('siswa.id, siswa.nisn, siswa.nama_lengkap, kelas.nama AS kelas_nama')
            ->join('kelas', 'kelas.id = siswa.kelas_id')
            ->orderBy('kelas.nama', 'ASC')
            ->orderBy('siswa.nama_lengkap', 'ASC');

        if ($kelasIds !== []) {
            $builder->whereIn('siswa.kelas_id', $kelasIds);
        } else {
            $builder->where('siswa.id', 0);
        }

        return $builder->findAll();
    }

    /**
     * Daftar materi sesuai lingkup laporan.
     *
     * @param list<int> $kelasIds
     *
     * @return list<array<string, mixed>>
     */
    protected function daftarMateri(array $kelasIds): array
    {
        $builder = (new MateriModel())->select('materi.id, materi.judul, kelas.nama AS kelas_nama')
            ->join('kelas', 'kelas.id = materi.kelas_id')
            ->orderBy('materi.judul', 'ASC');

        if ($kelasIds !== []) {
            $builder->whereIn('materi.kelas_id', $kelasIds);
        } else {
            $builder->where('materi.id', 0);
        }

        return $builder->findAll();
    }

    /**
     * Mengambil nilai filter dari permintaan.
     *
     * @return array<string, mixed>
     */
    protected function ambilFilter(): array
    {
        return [
            'dari'      => (string) ($this->request->getGet('dari') ?? date('Y-m-d', strtotime('-30 days'))),
            'sampai'    => (string) ($this->request->getGet('sampai') ?? date('Y-m-d')),
            'kelas_id'  => (int) ($this->request->getGet('kelas_id') ?? 0),
            'siswa_id'  => (int) ($this->request->getGet('siswa_id') ?? 0),
            'materi_id' => (int) ($this->request->getGet('materi_id') ?? 0),
            'jenis'     => (string) ($this->request->getGet('jenis') ?? ''),
        ];
    }

    /**
     * Mengambil data aktivitas sesuai filter.
     *
     * @param array<string, mixed> $filter
     *
     * @return array{baris: list<array<string, mixed>>, ringkasan: array<string, int>}
     */
    protected function ambilDataAktivitas(array $filter): array
    {
        $kelasIds = $this->scopeKelasId();

        $builder = (new AktivitasSiswaModel())
            ->select('aktivitas_siswa.*, siswa.nama_lengkap AS nama_siswa, siswa.nisn, kelas.nama AS kelas_nama, materi.judul')
            ->join('siswa', 'siswa.id = aktivitas_siswa.siswa_id', 'left')
            ->join('kelas', 'kelas.id = siswa.kelas_id', 'left')
            ->join('materi', 'materi.id = aktivitas_siswa.ref_id', 'left')
            ->where('aktivitas_siswa.jenis !=', 'login')
            ->where('aktivitas_siswa.jenis !=', 'logout');

        if ($kelasIds !== []) {
            $builder->whereIn('siswa.kelas_id', $kelasIds);
        } else {
            $builder->where('aktivitas_siswa.id', 0);
        }

        if (! empty($filter['dari'])) {
            $builder->where('aktivitas_siswa.created_at >=', $filter['dari'] . ' 00:00:00');
        }

        if (! empty($filter['sampai'])) {
            $builder->where('aktivitas_siswa.created_at <=', $filter['sampai'] . ' 23:59:59');
        }

        if ($filter['kelas_id'] > 0) {
            $builder->where('siswa.kelas_id', $filter['kelas_id']);
        }

        if ($filter['siswa_id'] > 0) {
            $builder->where('aktivitas_siswa.siswa_id', $filter['siswa_id']);
        }

        if ($filter['materi_id'] > 0) {
            $builder->where('aktivitas_siswa.ref_id', $filter['materi_id']);
        }

        if (in_array($filter['jenis'], ['materi', 'materi_dibaca', 'materi_selesai', 'kuis'], true)) {
            $builder->where('aktivitas_siswa.jenis', $filter['jenis']);
        }

        $baris = $builder->orderBy('aktivitas_siswa.created_at', 'DESC')->findAll();

        $totalDurasi = 0;
        $siswaAktif  = [];
        $jumlahSelesai = 0;

        foreach ($baris as $item) {
            $totalDurasi += (int) ($item['durasi_detik'] ?? 0);

            if (! empty($item['siswa_id'])) {
                $siswaAktif[(int) $item['siswa_id']] = true;
            }

            if ($item['jenis'] === 'materi_selesai') {
                $jumlahSelesai++;
            }
        }

        return [
            'baris'     => $baris,
            'ringkasan' => [
                'totalData'     => count($baris),
                'totalDurasi'   => $totalDurasi,
                'siswaAktif'    => count($siswaAktif),
                'materiSelesai' => $jumlahSelesai,
            ],
        ];
    }
}
