<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\MataPelajaranModel;
use App\Models\PengampuModel;
use App\Models\GuruModel;
use App\Models\TahunAjaranModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul A: pengelolaan penugasan guru pengampu mata pelajaran.
 */
class PengampuController extends BaseController
{
    private PengampuModel $model;

    public function __construct()
    {
        $this->model = new PengampuModel();
    }

    /**
     * Daftar data pengampu.
     */
    public function index(): ResponseInterface|string
    {
        $pengampu = $this->model->select('pengampu.*, guru.nama_lengkap AS guru_nama, guru.nip, mata_pelajaran.nama AS mapel_nama, kelas.nama AS kelas_nama, tahun_ajaran.tahun, tahun_ajaran.semester')
            ->join('guru', 'guru.id = pengampu.guru_id')
            ->join('mata_pelajaran', 'mata_pelajaran.id = pengampu.mapel_id')
            ->join('kelas', 'kelas.id = pengampu.kelas_id')
            ->join('tahun_ajaran', 'tahun_ajaran.id = pengampu.tahun_ajaran_id')
            ->orderBy('pengampu.id', 'DESC')
            ->findAll();

        return $this->render('admin/pengampu/index', [
            'pageTitle' => 'Data Pengampu Guru',
            'pengampu'  => $pengampu,
            'guru'      => (new GuruModel())->orderBy('nama_lengkap', 'ASC')->findAll(),
            'mapel'     => (new MataPelajaranModel())->orderBy('nama', 'ASC')->findAll(),
            'kelas'     => (new KelasModel())->orderBy('nama', 'ASC')->findAll(),
            'tahunAjaran' => (new TahunAjaranModel())->orderBy('tahun', 'DESC')->findAll(),
        ]);
    }

    /**
     * Formulir tambah data pengampu.
     */
    public function create(): ResponseInterface|string
    {
        return $this->render('admin/pengampu/form', [
            'pageTitle' => 'Tambah Data Pengampu',
            'pengampu'  => null,
            'guru'      => (new GuruModel())->orderBy('nama_lengkap', 'ASC')->findAll(),
            'mapel'     => (new MataPelajaranModel())->orderBy('nama', 'ASC')->findAll(),
            'kelas'     => (new KelasModel())->orderBy('nama', 'ASC')->findAll(),
            'tahunAjaran' => (new TahunAjaranModel())->orderBy('tahun', 'DESC')->findAll(),
        ]);
    }

    /**
     * Menyimpan data pengampu baru.
     */
    public function save(): ResponseInterface
    {
        $data = $this->ambilData();

        if (! $this->validateData($data, $this->model->rules())) {
            return redirect()
                ->to(route_to('admin.pengampu.create'))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        if ($this->model->where('guru_id', $data['guru_id'])->where('mapel_id', $data['mapel_id'])
            ->where('kelas_id', $data['kelas_id'])->where('tahun_ajaran_id', $data['tahun_ajaran_id'])
            ->countAllResults() > 0) {
            return redirect()
                ->to(route_to('admin.pengampu.create'))
                ->withInput()
                ->with('error', 'Data pengampu tersebut sudah ada.');
        }

        $this->model->insert($data);

        return redirect()
            ->to(route_to('admin.pengampu'))
            ->with('success', 'Data pengampu berhasil ditambahkan.');
    }

    /**
     * Formulir ubah data pengampu.
     */
    public function edit(int $id): ResponseInterface|string
    {
        $pengampu = $this->model->find($id);

        if ($pengampu === null) {
            return redirect()->to(route_to('admin.pengampu'))->with('error', 'Data pengampu tidak ditemukan.');
        }

        return $this->render('admin/pengampu/form', [
            'pageTitle' => 'Ubah Data Pengampu',
            'pengampu'  => $pengampu,
            'guru'      => (new GuruModel())->orderBy('nama_lengkap', 'ASC')->findAll(),
            'mapel'     => (new MataPelajaranModel())->orderBy('nama', 'ASC')->findAll(),
            'kelas'     => (new KelasModel())->orderBy('nama', 'ASC')->findAll(),
            'tahunAjaran' => (new TahunAjaranModel())->orderBy('tahun', 'DESC')->findAll(),
        ]);
    }

    /**
     * Menyimpan perubahan data pengampu.
     */
    public function update(int $id): ResponseInterface
    {
        if ($this->model->find($id) === null) {
            return redirect()->to(route_to('admin.pengampu'))->with('error', 'Data pengampu tidak ditemukan.');
        }

        $data = $this->ambilData();

        if (! $this->validateData($data, $this->model->rules($id))) {
            return redirect()
                ->to(route_to('admin.pengampu.edit', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        $this->model->update($id, $data);

        return redirect()
            ->to(route_to('admin.pengampu'))
            ->with('success', 'Data pengampu berhasil diperbarui.');
    }

    /**
     * Menghapus data pengampu.
     */
    public function delete(int $id): ResponseInterface
    {
        if ($this->model->find($id) === null) {
            return redirect()->to(route_to('admin.pengampu'))->with('error', 'Data pengampu tidak ditemukan.');
        }

        $this->model->delete($id);

        return redirect()
            ->to(route_to('admin.pengampu'))
            ->with('success', 'Data pengampu berhasil dihapus.');
    }

    /**
     * Mengambil data dari formulir.
     *
     * @return array<string, int>
     */
    private function ambilData(): array
    {
        return [
            'guru_id'         => (int) $this->request->getPost('guru_id'),
            'mapel_id'        => (int) $this->request->getPost('mapel_id'),
            'kelas_id'        => (int) $this->request->getPost('kelas_id'),
            'tahun_ajaran_id' => (int) $this->request->getPost('tahun_ajaran_id'),
        ];
    }
}
