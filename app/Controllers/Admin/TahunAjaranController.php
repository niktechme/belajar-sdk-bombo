<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\MapelKktpModel;
use App\Models\PengampuModel;
use App\Models\TahunAjaranModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul A: pengelolaan tahun ajaran.
 *
 * Hanya satu tahun ajaran yang dapat berstatus aktif pada satu waktu.
 */
class TahunAjaranController extends BaseController
{
    private TahunAjaranModel $model;

    public function __construct()
    {
        $this->model = new TahunAjaranModel();
    }

    /**
     * Daftar tahun ajaran.
     */
    public function index(): ResponseInterface|string
    {
        return $this->render('admin/tahun_ajaran/index', [
            'pageTitle'    => 'Data Tahun Ajaran',
            'tahunAjaran'  => $this->model->orderBy('tahun', 'DESC')->orderBy('semester', 'DESC')->findAll(),
        ]);
    }

    /**
     * Formulir tambah tahun ajaran.
     */
    public function create(): ResponseInterface|string
    {
        return $this->render('admin/tahun_ajaran/form', [
            'pageTitle'   => 'Tambah Tahun Ajaran',
            'tahunAjaran' => null,
        ]);
    }

    /**
     * Menyimpan tahun ajaran baru.
     */
    public function save(): ResponseInterface
    {
        $data = [
            'tahun'     => trim((string) $this->request->getPost('tahun')),
            'semester'  => (int) $this->request->getPost('semester'),
            'is_active' => (int) $this->request->getPost('is_active'),
        ];

        if (! $this->validateData($data, $this->model->rules())) {
            return redirect()
                ->to(route_to('admin.tahun_ajaran.create'))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        if ($this->model->cekDuplikat($data['tahun'], $data['semester'])) {
            return redirect()
                ->to(route_to('admin.tahun_ajaran.create'))
                ->withInput()
                ->with('error', 'Kombinasi tahun ajaran dan semester tersebut sudah digunakan.');
        }

        $this->model->insert($data);
        $this->setTahunAjaranAktif((int) $this->model->insertID(), $data['is_active']);

        return redirect()
            ->to(route_to('admin.tahun_ajaran'))
            ->with('success', 'Data tahun ajaran berhasil ditambahkan.');
    }

    /**
     * Formulir ubah tahun ajaran.
     */
    public function edit(int $id): ResponseInterface|string
    {
        $tahunAjaran = $this->model->find($id);

        if ($tahunAjaran === null) {
            return redirect()->to(route_to('admin.tahun_ajaran'))->with('error', 'Data tahun ajaran tidak ditemukan.');
        }

        return $this->render('admin/tahun_ajaran/form', [
            'pageTitle'   => 'Ubah Tahun Ajaran',
            'tahunAjaran' => $tahunAjaran,
        ]);
    }

    /**
     * Menyimpan perubahan tahun ajaran.
     */
    public function update(int $id): ResponseInterface
    {
        $tahunAjaran = $this->model->find($id);

        if ($tahunAjaran === null) {
            return redirect()->to(route_to('admin.tahun_ajaran'))->with('error', 'Data tahun ajaran tidak ditemukan.');
        }

        $data = [
            'tahun'     => trim((string) $this->request->getPost('tahun')),
            'semester'  => (int) $this->request->getPost('semester'),
            'is_active' => (int) $this->request->getPost('is_active'),
        ];

        if (! $this->validateData($data, $this->model->rules($id))) {
            return redirect()
                ->to(route_to('admin.tahun_ajaran.edit', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        if ($this->model->cekDuplikat($data['tahun'], $data['semester'], $id)) {
            return redirect()
                ->to(route_to('admin.tahun_ajaran.edit', $id))
                ->withInput()
                ->with('error', 'Kombinasi tahun ajaran dan semester tersebut sudah digunakan.');
        }

        $this->model->update($id, $data);
        $this->setTahunAjaranAktif($id, $data['is_active']);

        return redirect()
            ->to(route_to('admin.tahun_ajaran'))
            ->with('success', 'Data tahun ajaran berhasil diperbarui.');
    }

    /**
     * Menghapus tahun ajaran.
     */
    public function delete(int $id): ResponseInterface
    {
        $tahunAjaran = $this->model->find($id);

        if ($tahunAjaran === null) {
            return redirect()->to(route_to('admin.tahun_ajaran'))->with('error', 'Data tahun ajaran tidak ditemukan.');
        }

        $dipakaiPengampu = (new PengampuModel())->where('tahun_ajaran_id', $id)->countAllResults();
        $dipakaiKktp     = (new MapelKktpModel())->where('tahun_ajaran_id', $id)->countAllResults();

        if ($dipakaiPengampu > 0 || $dipakaiKktp > 0) {
            return redirect()
                ->to(route_to('admin.tahun_ajaran'))
                ->with('error', 'Tahun ajaran masih digunakan pada data pengampu atau KKTP sehingga tidak dapat dihapus.');
        }

        $this->model->delete($id);

        return redirect()
            ->to(route_to('admin.tahun_ajaran'))
            ->with('success', 'Data tahun ajaran berhasil dihapus.');
    }

    /**
     * Mengaktifkan satu tahun ajaran dan menonaktifkan yang lain.
     */
    private function setTahunAjaranAktif(int $id, int $isAktif): void
    {
        if ($isAktif !== 1) {
            return;
        }

        // Pembaruan massal memakai query builder (Model::update() menerima id, bukan data).
        $this->model->builder()
            ->where('is_active', 1)
            ->where('id !=', $id)
            ->update(['is_active' => 0]);
    }

}
