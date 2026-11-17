<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KuisModel;
use App\Models\MateriModel;
use App\Models\MataPelajaranModel;
use App\Models\MapelKktpModel;
use App\Models\PengampuModel;
use App\Models\SoalModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul A: pengelolaan mata pelajaran.
 */
class MataPelajaranController extends BaseController
{
    private MataPelajaranModel $model;

    public function __construct()
    {
        $this->model = new MataPelajaranModel();
    }

    /**
     * Daftar mata pelajaran.
     */
    public function index(): ResponseInterface|string
    {
        $mapel = $this->model->select('mata_pelajaran.*, COUNT(DISTINCT materi.id) AS jumlah_materi')
            ->join('materi', 'materi.mapel_id = mata_pelajaran.id', 'left')
            ->groupBy('mata_pelajaran.id')
            ->orderBy('mata_pelajaran.nama', 'ASC')
            ->findAll();

        // Nama guru pengampu diambil terpisah agar kolom "Pengampu" pada
        // daftar menampilkan nama, bukan ID atau sekadar jumlah baris.
        $barisPengampu = (new PengampuModel())
            ->select('pengampu.mapel_id, guru.nama_lengkap')
            ->join('guru', 'guru.id = pengampu.guru_id')
            ->orderBy('guru.nama_lengkap', 'ASC')
            ->findAll();

        $namaPengampu = [];

        foreach ($barisPengampu as $baris) {
            $idMapel = (int) $baris['mapel_id'];
            $nama    = (string) $baris['nama_lengkap'];

            if (! in_array($nama, $namaPengampu[$idMapel] ?? [], true)) {
                $namaPengampu[$idMapel][] = $nama;
            }
        }

        foreach ($mapel as $indeks => $item) {
            $mapel[$indeks]['pengampu_nama'] = $namaPengampu[(int) $item['id']] ?? [];
        }

        return $this->render('admin/mata_pelajaran/index', [
            'pageTitle' => 'Data Mata Pelajaran',
            'mapel'     => $mapel,
        ]);
    }

    /**
     * Formulir tambah mata pelajaran.
     */
    public function create(): ResponseInterface|string
    {
        return $this->render('admin/mata_pelajaran/form', [
            'pageTitle' => 'Tambah Mata Pelajaran',
            'mapel'     => null,
        ]);
    }

    /**
     * Menyimpan mata pelajaran baru.
     */
    public function save(): ResponseInterface
    {
        $data = [
            'kode'      => strtoupper(trim((string) $this->request->getPost('kode'))),
            'nama'      => trim((string) $this->request->getPost('nama')),
            'deskripsi' => trim((string) $this->request->getPost('deskripsi')),
        ];

        if (! $this->validateData($data, $this->model->rules())) {
            return redirect()
                ->to(route_to('admin.mata_pelajaran.create'))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        $this->model->insert($data);

        return redirect()
            ->to(route_to('admin.mata_pelajaran'))
            ->with('success', 'Data mata pelajaran berhasil ditambahkan.');
    }

    /**
     * Formulir ubah mata pelajaran.
     */
    public function edit(int $id): ResponseInterface|string
    {
        $mapel = $this->model->find($id);

        if ($mapel === null) {
            return redirect()->to(route_to('admin.mata_pelajaran'))->with('error', 'Data mata pelajaran tidak ditemukan.');
        }

        return $this->render('admin/mata_pelajaran/form', [
            'pageTitle' => 'Ubah Mata Pelajaran',
            'mapel'     => $mapel,
        ]);
    }

    /**
     * Menyimpan perubahan mata pelajaran.
     */
    public function update(int $id): ResponseInterface
    {
        if ($this->model->find($id) === null) {
            return redirect()->to(route_to('admin.mata_pelajaran'))->with('error', 'Data mata pelajaran tidak ditemukan.');
        }

        $data = [
            'kode'      => strtoupper(trim((string) $this->request->getPost('kode'))),
            'nama'      => trim((string) $this->request->getPost('nama')),
            'deskripsi' => trim((string) $this->request->getPost('deskripsi')),
        ];

        if (! $this->validateData($data, $this->model->rules($id))) {
            return redirect()
                ->to(route_to('admin.mata_pelajaran.edit', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        $this->model->update($id, $data);

        return redirect()
            ->to(route_to('admin.mata_pelajaran'))
            ->with('success', 'Data mata pelajaran berhasil diperbarui.');
    }

    /**
     * Menghapus mata pelajaran.
     */
    public function delete(int $id): ResponseInterface
    {
        if ($this->model->find($id) === null) {
            return redirect()->to(route_to('admin.mata_pelajaran'))->with('error', 'Data mata pelajaran tidak ditemukan.');
        }

        $pemakai = [
            'pengampu' => (new PengampuModel())->where('mapel_id', $id)->countAllResults(),
            'materi'   => (new MateriModel())->where('mapel_id', $id)->countAllResults(),
            'soal'     => (new SoalModel())->where('mapel_id', $id)->countAllResults(),
            'kuis'     => (new KuisModel())->where('mapel_id', $id)->countAllResults(),
            'kktp'     => (new MapelKktpModel())->where('mapel_id', $id)->countAllResults(),
        ];

        $terpakai = array_filter($pemakai);

        if ($terpakai !== []) {
            $rincian = [];

            foreach ($terpakai as $nama => $jumlah) {
                $rincian[] = $nama . ' (' . $jumlah . ')';
            }

            return redirect()
                ->to(route_to('admin.mata_pelajaran'))
                ->with('error', 'Mata pelajaran masih digunakan pada data ' . implode(', ', $rincian) . ' sehingga tidak dapat dihapus.');
        }

        $this->model->delete($id);

        return redirect()
            ->to(route_to('admin.mata_pelajaran'))
            ->with('success', 'Data mata pelajaran berhasil dihapus.');
    }
}
