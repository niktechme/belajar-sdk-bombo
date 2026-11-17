<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\KuisModel;
use App\Models\MateriModel;
use App\Models\MapelKktpModel;
use App\Models\PengampuModel;
use App\Models\SiswaModel;
use App\Models\SoalModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul A: pengelolaan kelas.
 */
class KelasController extends BaseController
{
    private KelasModel $model;

    public function __construct()
    {
        $this->model = new KelasModel();
    }

    /**
     * Daftar kelas beserta jumlah siswa pada setiap kelas.
     */
    public function index(): ResponseInterface|string
    {
        $kelas = $this->model->select('kelas.*, COUNT(siswa.id) AS jumlah_siswa')
            ->join('siswa', 'siswa.kelas_id = kelas.id', 'left')
            ->groupBy('kelas.id')
            ->orderBy('kelas.nama', 'ASC')
            ->findAll();

        return $this->render('admin/kelas/index', [
            'pageTitle' => 'Data Kelas',
            'kelas'     => $kelas,
        ]);
    }

    /**
     * Formulir tambah kelas.
     */
    public function create(): ResponseInterface|string
    {
        return $this->render('admin/kelas/form', [
            'pageTitle' => 'Tambah Kelas',
            'kelas'     => null,
        ]);
    }

    /**
     * Menyimpan kelas baru.
     */
    public function save(): ResponseInterface
    {
        $data = [
            'nama'    => trim((string) $this->request->getPost('nama')),
            'tingkat' => trim((string) $this->request->getPost('tingkat')),
        ];

        if (! $this->validateData($data, $this->model->rules())) {
            return redirect()
                ->to(route_to('admin.kelas.create'))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        $this->model->insert($data);

        return redirect()
            ->to(route_to('admin.kelas'))
            ->with('success', 'Data kelas berhasil ditambahkan.');
    }

    /**
     * Formulir ubah kelas.
     */
    public function edit(int $id): ResponseInterface|string
    {
        $kelas = $this->model->find($id);

        if ($kelas === null) {
            return redirect()->to(route_to('admin.kelas'))->with('error', 'Data kelas tidak ditemukan.');
        }

        return $this->render('admin/kelas/form', [
            'pageTitle' => 'Ubah Kelas',
            'kelas'     => $kelas,
        ]);
    }

    /**
     * Menyimpan perubahan kelas.
     */
    public function update(int $id): ResponseInterface
    {
        if ($this->model->find($id) === null) {
            return redirect()->to(route_to('admin.kelas'))->with('error', 'Data kelas tidak ditemukan.');
        }

        $data = [
            'nama'    => trim((string) $this->request->getPost('nama')),
            'tingkat' => trim((string) $this->request->getPost('tingkat')),
        ];

        if (! $this->validateData($data, $this->model->rules($id))) {
            return redirect()
                ->to(route_to('admin.kelas.edit', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        $this->model->update($id, $data);

        return redirect()
            ->to(route_to('admin.kelas'))
            ->with('success', 'Data kelas berhasil diperbarui.');
    }

    /**
     * Menghapus kelas.
     */
    public function delete(int $id): ResponseInterface
    {
        if ($this->model->find($id) === null) {
            return redirect()->to(route_to('admin.kelas'))->with('error', 'Data kelas tidak ditemukan.');
        }

        $pemakai = [
            'siswa'    => (new SiswaModel())->where('kelas_id', $id)->countAllResults(),
            'pengampu' => (new PengampuModel())->where('kelas_id', $id)->countAllResults(),
            'materi'   => (new MateriModel())->where('kelas_id', $id)->countAllResults(),
            'soal'     => (new SoalModel())->where('kelas_id', $id)->countAllResults(),
            'kuis'     => (new KuisModel())->where('kelas_id', $id)->countAllResults(),
            'kktp'     => (new MapelKktpModel())->where('kelas_id', $id)->countAllResults(),
        ];

        $terpakai = array_filter($pemakai);

        if ($terpakai !== []) {
            $rincian = [];

            foreach ($terpakai as $nama => $jumlah) {
                $rincian[] = $nama . ' (' . $jumlah . ')';
            }

            return redirect()
                ->to(route_to('admin.kelas'))
                ->with('error', 'Kelas masih digunakan pada data ' . implode(', ', $rincian) . ' sehingga tidak dapat dihapus.');
        }

        $this->model->delete($id);

        return redirect()
            ->to(route_to('admin.kelas'))
            ->with('success', 'Data kelas berhasil dihapus.');
    }
}
