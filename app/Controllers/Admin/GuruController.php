<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\GuruModel;
use App\Models\MateriModel;
use App\Models\PengampuModel;
use App\Models\SoalModel;
use App\Models\UsersModel;
use App\Services\AkunService;
use App\Services\EksporService;
use App\Services\ImporExcelService;
use App\Services\KredensialService;
use App\Services\UnggahService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Modul A: pengelolaan data guru, impor dari Excel, dan ekspor daftar.
 */
class GuruController extends BaseController
{
    private GuruModel $model;

    public function __construct()
    {
        $this->model = new GuruModel();
    }

    /**
     * Daftar data guru.
     */
    public function index(): ResponseInterface|string
    {
        $statusAkun = (string) $this->request->getGet('akun');

        $builder = $this->model->select('guru.*, users.username, users.is_active, users.last_login_at')
            ->join('users', 'users.id = guru.user_id', 'left');

        if ($statusAkun === 'punya') {
            $builder->where('guru.user_id IS NOT NULL', null, false);
        } elseif ($statusAkun === 'belum') {
            $builder->where('guru.user_id', null);
        }

        $totalGuru  = (new GuruModel())->countAllResults();
        $belumAkun  = (new GuruModel())->where('user_id', null)->countAllResults();
        $jumlahAkun = [
            'total' => $totalGuru,
            'punya' => $totalGuru - $belumAkun,
            'belum' => $belumAkun,
        ];

        return $this->render('admin/guru/index', [
            'pageTitle'  => 'Data Guru',
            'guru'       => $builder->orderBy('guru.nama_lengkap', 'ASC')->findAll(),
            'statusAkun' => $statusAkun,
            'jumlahAkun' => $jumlahAkun,
        ]);
    }

    /**
     * Formulir tambah guru.
     */
    public function create(): ResponseInterface|string
    {
        return $this->render('admin/guru/form', [
            'pageTitle' => 'Tambah Data Guru',
            'guru'      => null,
        ]);
    }

    /**
     * Menyimpan data guru baru.
     */
    public function save(): ResponseInterface
    {
        $data = $this->ambilData();

        if (! $this->validateData($data, $this->model->rules())) {
            return redirect()
                ->to(route_to('admin.guru.create'))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        try {
            $data['foto'] = (new UnggahService())->simpanFoto($this->request->getFile('foto'));
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route_to('admin.guru.create'))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $akun = null;

        if ((int) $this->request->getPost('buat_akun') === 1) {
            $akun    = (new AkunService())->buatAkunGuru((string) $data['nip'], (string) $data['nama_lengkap'], (string) $data['nuptk'], (string) $data['nik']);
            $data['user_id'] = $akun['user_id'];
        }

        $this->model->insert($data);

        if ($akun !== null) {
            $token = (new KredensialService())->simpan('Akun Guru Baru', [[
                'nama'     => (string) $data['nama_lengkap'],
                'username' => (string) $akun['username'],
                'password' => (string) $akun['password'],
                'peran'    => 'guru',
            ]]);

            return redirect()->to(route_to('admin.kredensial', $token));
        }

        return redirect()
            ->to(route_to('admin.guru'))
            ->with('success', 'Data guru berhasil ditambahkan.');
    }

    /**
     * Formulir ubah guru.
     */
    public function edit(int $id): ResponseInterface|string
    {
        $guru = $this->model->find($id);

        if ($guru === null) {
            return redirect()->to(route_to('admin.guru'))->with('error', 'Data guru tidak ditemukan.');
        }

        return $this->render('admin/guru/form', [
            'pageTitle' => 'Ubah Data Guru',
            'guru'      => $guru,
        ]);
    }

    /**
     * Menyimpan perubahan data guru.
     */
    public function update(int $id): ResponseInterface
    {
        $guru = $this->model->find($id);

        if ($guru === null) {
            return redirect()->to(route_to('admin.guru'))->with('error', 'Data guru tidak ditemukan.');
        }

        $data = $this->ambilData();

        if (! $this->validateData($data, $this->model->rules($id))) {
            return redirect()
                ->to(route_to('admin.guru.edit', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        try {
            $data['foto'] = (new UnggahService())->simpanFoto($this->request->getFile('foto'), $guru['foto']);
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route_to('admin.guru.edit', $id))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $this->model->update($id, $data);

        return redirect()
            ->to(route_to('admin.guru'))
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    /**
     * Menghapus data guru.
     */
    public function delete(int $id): ResponseInterface
    {
        $guru = $this->model->find($id);

        if ($guru === null) {
            return redirect()->to(route_to('admin.guru'))->with('error', 'Data guru tidak ditemukan.');
        }

        $pemakai = [
            'pengampu' => (new PengampuModel())->where('guru_id', $id)->countAllResults(),
            'materi'   => (new MateriModel())->where('guru_id', $id)->countAllResults(),
            'soal'     => (new SoalModel())->where('guru_id', $id)->countAllResults(),
        ];

        $terpakai = array_filter($pemakai);

        if ($terpakai !== []) {
            $rincian = [];

            foreach ($terpakai as $nama => $jumlah) {
                $rincian[] = $nama . ' (' . $jumlah . ')';
            }

            return redirect()
                ->to(route_to('admin.guru'))
                ->with('error', 'Data guru masih digunakan pada data ' . implode(', ', $rincian) . ' sehingga tidak dapat dihapus.');
        }

        (new UnggahService())->hapusFotoLama($guru['foto']);
        $this->model->delete($id);

        return redirect()
            ->to(route_to('admin.guru'))
            ->with('success', 'Data guru berhasil dihapus.');
    }

    /**
     * Halaman impor data guru dari Excel.
     */
    public function import(): ResponseInterface|string
    {
        return $this->render('admin/guru/import', [
            'pageTitle'   => 'Impor Data Guru dari Excel',
            'hasil'       => null,
            'kolom'       => ImporExcelService::KOLOM['guru'],
        ]);
    }

    /**
     * Memproses berkas Excel data guru.
     */
    public function prosesImport(): ResponseInterface|string
    {
        $file = $this->request->getFile('berkas');

        if ($file === null || ! $file->isValid()) {
            return redirect()
                ->to(route_to('admin.guru.import'))
                ->with('error', 'Berkas Excel gagal diunggah. Pastikan format berkas .xlsx dan berukuran wajar.');
        }

        try {
            $hasil = (new ImporExcelService(new AkunService()))->imporGuru($file);
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route_to('admin.guru.import'))
                ->with('error', $e->getMessage());
        }

        return $this->render('admin/guru/import', [
            'pageTitle' => 'Impor Data Guru dari Excel',
            'hasil'     => $hasil,
            'kolom'     => ImporExcelService::KOLOM['guru'],
        ]);
    }

    /**
     * Mengunduh templat Excel untuk impor data guru.
     */
    public function template(): ResponseInterface
    {
        $spreadsheet = (new EksporService())->templatGuru();

        return $this->responsExcel($spreadsheet, 'templat-import-guru');
    }

    /**
     * Mengekspor daftar guru ke format Excel.
     */
    public function ekspor(): ResponseInterface
    {
        $guru = $this->model->select('guru.*, users.username')
            ->join('users', 'users.id = guru.user_id', 'left')
            ->orderBy('guru.nama_lengkap', 'ASC')
            ->findAll();

        $spreadsheet = (new EksporService())->eksporGuru($guru);

        return $this->responsExcel($spreadsheet, 'daftar-guru-' . date('Ymd'));
    }

    /**
     * Mengatur ulang kata sandi akun guru.
     */
    public function resetPassword(int $id): ResponseInterface
    {
        $guru = $this->model->find($id);

        if ($guru === null || empty($guru['user_id'])) {
            return redirect()->to(route_to('admin.guru'))->with('error', 'Akun pengguna guru tidak ditemukan.');
        }

        $hasil = (new AkunService())->resetPassword((int) $guru['user_id']);
        $akun  = (new UsersModel())->find((int) $guru['user_id']);

        $token = (new KredensialService())->simpan('Kata Sandi Guru Diatur Ulang', [[
            'nama'     => (string) $guru['nama_lengkap'],
            'username' => (string) ($akun['username'] ?? ''),
            'password' => (string) $hasil['password'],
            'peran'    => 'guru',
        ]]);

        return redirect()->to(route_to('admin.kredensial', $token));
    }

    /**
     * Mengambil data dari formulir.
     *
     * @return array<string, mixed>
     */
    private function ambilData(): array
    {
        return [
            'nip'           => trim((string) $this->request->getPost('nip')),
            'nuptk'         => trim((string) $this->request->getPost('nuptk')),
            'nik'           => trim((string) $this->request->getPost('nik')),
            'jabatan'       => trim((string) $this->request->getPost('jabatan')),
            'nama_lengkap'  => trim((string) $this->request->getPost('nama_lengkap')),
            'jenis_kelamin' => (string) $this->request->getPost('jenis_kelamin'),
            'tempat_lahir'  => trim((string) $this->request->getPost('tempat_lahir')),
            'tanggal_lahir' => trim((string) $this->request->getPost('tanggal_lahir')),
            'alamat'        => trim((string) $this->request->getPost('alamat')),
            'no_hp'         => trim((string) $this->request->getPost('no_hp')),
            'email'         => trim((string) $this->request->getPost('email')),
        ];
    }
}
