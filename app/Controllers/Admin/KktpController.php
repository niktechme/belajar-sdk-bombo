<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\MataPelajaranModel;
use App\Models\MapelKktpModel;
use App\Models\TahunAjaranModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul A: pengelolaan KKTP beserta nilai ketuntasan (KKM)
 * untuk setiap mata pelajaran dan kelas.
 */
class KktpController extends BaseController
{
    private MapelKktpModel $model;

    public function __construct()
    {
        $this->model = new MapelKktpModel();
    }

    /**
     * Daftar KKTP.
     */
    public function index(): ResponseInterface|string
    {
        $builder = $this->model->select('mapel_kktp.*, mata_pelajaran.nama AS mapel_nama, kelas.nama AS kelas_nama, tahun_ajaran.tahun, tahun_ajaran.semester')
            ->join('mata_pelajaran', 'mata_pelajaran.id = mapel_kktp.mapel_id')
            ->join('kelas', 'kelas.id = mapel_kktp.kelas_id')
            ->join('tahun_ajaran', 'tahun_ajaran.id = mapel_kktp.tahun_ajaran_id');

        $mapelId = (int) $this->request->getGet('mapel_id');
        $kelasId = (int) $this->request->getGet('kelas_id');

        if ($mapelId > 0) {
            $builder->where('mapel_kktp.mapel_id', $mapelId);
        }

        if ($kelasId > 0) {
            $builder->where('mapel_kktp.kelas_id', $kelasId);
        }

        return $this->render('admin/kktp/index', [
            'pageTitle'   => 'KKTP dan Nilai Ketuntasan',
            'kktp'        => $builder->orderBy('mapel_kktp.id', 'DESC')->findAll(),
            'mapel'       => (new MataPelajaranModel())->orderBy('nama', 'ASC')->findAll(),
            'kelas'       => (new KelasModel())->orderBy('nama', 'ASC')->findAll(),
            'filterMapel' => $mapelId,
            'filterKelas' => $kelasId,
        ]);
    }

    /**
     * Formulir tambah KKTP.
     */
    public function create(): ResponseInterface|string
    {
        return $this->render('admin/kktp/form', [
            'pageTitle'    => 'Tambah KKTP',
            'kktp'         => null,
            'mapel'        => (new MataPelajaranModel())->orderBy('nama', 'ASC')->findAll(),
            'kelas'        => (new KelasModel())->orderBy('nama', 'ASC')->findAll(),
            'tahunAjaran'  => (new TahunAjaranModel())->orderBy('tahun', 'DESC')->findAll(),
        ]);
    }

    /**
     * Menyimpan KKTP baru.
     */
    public function save(): ResponseInterface
    {
        $data = $this->ambilData();

        if (! $this->validateData($data, $this->model->rules())) {
            return redirect()
                ->to(route_to('admin.kktp.create'))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        if ($this->cekKodeGanda($data)) {
            return redirect()
                ->to(route_to('admin.kktp.create'))
                ->withInput()
                ->with('error', 'Kode KKTP tersebut sudah digunakan pada mata pelajaran, kelas, dan tahun ajaran yang sama.');
        }

        $this->model->insert($data);

        return redirect()
            ->to(route_to('admin.kktp'))
            ->with('success', 'Data KKTP berhasil ditambahkan.');
    }

    /**
     * Formulir ubah KKTP.
     */
    public function edit(int $id): ResponseInterface|string
    {
        $kktp = $this->model->find($id);

        if ($kktp === null) {
            return redirect()->to(route_to('admin.kktp'))->with('error', 'Data KKTP tidak ditemukan.');
        }

        return $this->render('admin/kktp/form', [
            'pageTitle'   => 'Ubah KKTP',
            'kktp'        => $kktp,
            'mapel'       => (new MataPelajaranModel())->orderBy('nama', 'ASC')->findAll(),
            'kelas'       => (new KelasModel())->orderBy('nama', 'ASC')->findAll(),
            'tahunAjaran' => (new TahunAjaranModel())->orderBy('tahun', 'DESC')->findAll(),
        ]);
    }

    /**
     * Menyimpan perubahan KKTP.
     */
    public function update(int $id): ResponseInterface
    {
        if ($this->model->find($id) === null) {
            return redirect()->to(route_to('admin.kktp'))->with('error', 'Data KKTP tidak ditemukan.');
        }

        $data = $this->ambilData();

        if (! $this->validateData($data, $this->model->rules($id))) {
            return redirect()
                ->to(route_to('admin.kktp.edit', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        if ($this->cekKodeGanda($data, $id)) {
            return redirect()
                ->to(route_to('admin.kktp.edit', $id))
                ->withInput()
                ->with('error', 'Kode KKTP tersebut sudah digunakan pada mata pelajaran, kelas, dan tahun ajaran yang sama.');
        }

        $this->model->update($id, $data);

        return redirect()
            ->to(route_to('admin.kktp'))
            ->with('success', 'Data KKTP berhasil diperbarui.');
    }

    /**
     * Menghapus KKTP.
     */
    public function delete(int $id): ResponseInterface
    {
        if ($this->model->find($id) === null) {
            return redirect()->to(route_to('admin.kktp'))->with('error', 'Data KKTP tidak ditemukan.');
        }

        $this->model->delete($id);

        return redirect()
            ->to(route_to('admin.kktp'))
            ->with('success', 'Data KKTP berhasil dihapus.');
    }

    /**
     * Mengambil data dari formulir.
     *
     * @return array<string, int|string|float>
     */
    private function ambilData(): array
    {
        return [
            'mapel_id'        => (int) $this->request->getPost('mapel_id'),
            'kelas_id'        => (int) $this->request->getPost('kelas_id'),
            'tahun_ajaran_id' => (int) $this->request->getPost('tahun_ajaran_id'),
            'kode'            => trim((string) $this->request->getPost('kode')),
            'deskripsi'       => trim((string) $this->request->getPost('deskripsi')),
            'skor_maks'       => (float) $this->request->getPost('skor_maks'),
            'bobot'           => (float) $this->request->getPost('bobot'),
            'nilai_kkm'       => (float) $this->request->getPost('nilai_kkm'),
        ];
    }

    /**
     * Memeriksa kode KKTP ganda pada mapel, kelas, dan tahun ajaran yang sama.
     *
     * @param array<string, int|string|float> $data
     */
    private function cekKodeGanda(array $data, ?int $id = null): bool
    {
        $builder = $this->model->where('mapel_id', $data['mapel_id'])
            ->where('kelas_id', $data['kelas_id'])
            ->where('tahun_ajaran_id', $data['tahun_ajaran_id'])
            ->where('kode', $data['kode']);

        if ($id !== null) {
            $builder->where('id !=', $id);
        }

        return $builder->countAllResults() > 0;
    }
}
