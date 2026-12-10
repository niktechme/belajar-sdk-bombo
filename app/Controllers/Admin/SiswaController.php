<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\PercobaanModel;
use App\Models\SiswaModel;
use App\Models\UsersModel;
use App\Services\AkunService;
use App\Services\EksporService;
use App\Services\ImporExcelService;
use App\Services\KredensialService;
use App\Services\UnggahService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Modul A: pengelolaan data siswa, impor dari Excel, dan ekspor daftar.
 */
class SiswaController extends BaseController
{
    private SiswaModel $model;

    public function __construct()
    {
        $this->model = new SiswaModel();
    }

    /**
     * Daftar data siswa.
     */
    public function index(): ResponseInterface|string
    {
        $kelasDipilih = (int) $this->request->getGet('kelas');
        $statusAkun   = (string) $this->request->getGet('akun');

        $builder = $this->model->select('siswa.*, users.username, users.is_active, users.last_login_at, kelas.nama AS kelas_nama')
            ->join('users', 'users.id = siswa.user_id', 'left')
            ->join('kelas', 'kelas.id = siswa.kelas_id', 'left');

        if ($kelasDipilih > 0) {
            $builder->where('siswa.kelas_id', $kelasDipilih);
        }

        if ($statusAkun === 'punya') {
            $builder->where('siswa.user_id IS NOT NULL', null, false);
        } elseif ($statusAkun === 'belum') {
            $builder->where('siswa.user_id', null);
        }

        $jumlahPerKelas = ['total' => 0];

        foreach (db_connect()->table('siswa')->select('kelas_id, COUNT(*) AS jumlah', false)->groupBy('kelas_id')->get()->getResultArray() as $barisJumlah) {
            $jumlahPerKelas[(int) $barisJumlah['kelas_id']] = (int) $barisJumlah['jumlah'];
            $jumlahPerKelas['total'] += (int) $barisJumlah['jumlah'];
        }

        return $this->render('admin/siswa/index', [
            'pageTitle'      => 'Data Siswa',
            'siswa'          => $builder->orderBy('kelas.nama', 'ASC')->orderBy('siswa.nama_lengkap', 'ASC')->findAll(),
            'kelas'          => (new KelasModel())->orderBy('nama', 'ASC')->findAll(),
            'kelasDipilih'   => $kelasDipilih,
            'statusAkun'     => $statusAkun,
            'jumlahPerKelas' => $jumlahPerKelas,
        ]);
    }

    /**
     * Formulir tambah siswa.
     */
    public function create(): ResponseInterface|string
    {
        return $this->render('admin/siswa/form', [
            'pageTitle' => 'Tambah Data Siswa',
            'siswa'     => null,
            'kelas'     => (new KelasModel())->orderBy('nama', 'ASC')->findAll(),
        ]);
    }

    /**
     * Menyimpan data siswa baru.
     */
    public function save(): ResponseInterface
    {
        $data = $this->ambilData();

        if (! $this->validateData($data, $this->model->rules())) {
            return redirect()
                ->to(route_to('admin.siswa.create'))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        try {
            $data['foto'] = (new UnggahService())->simpanFoto($this->request->getFile('foto'));
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route_to('admin.siswa.create'))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $akun = null;

        if ((int) $this->request->getPost('buat_akun') === 1) {
            $akun = (new AkunService())->buatAkunSiswa((string) $data['nisn'], (string) $data['nama_lengkap']);
            $data['user_id'] = $akun['user_id'];
        }

        $this->model->insert($data);

        if ($akun !== null) {
            $token = (new KredensialService())->simpan('Akun Siswa Baru', [[
                'nama'     => (string) $data['nama_lengkap'],
                'username' => (string) $akun['username'],
                'password' => (string) $akun['password'],
                'peran'    => 'siswa',
            ]]);

            return redirect()->to(route_to('admin.kredensial', $token));
        }

        return redirect()
            ->to(route_to('admin.siswa'))
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    /**
     * Formulir ubah siswa.
     */
    public function edit(int $id): ResponseInterface|string
    {
        $siswa = $this->model->find($id);

        if ($siswa === null) {
            return redirect()->to(route_to('admin.siswa'))->with('error', 'Data siswa tidak ditemukan.');
        }

        return $this->render('admin/siswa/form', [
            'pageTitle' => 'Ubah Data Siswa',
            'siswa'     => $siswa,
            'kelas'     => (new KelasModel())->orderBy('nama', 'ASC')->findAll(),
        ]);
    }

    /**
     * Menyimpan perubahan data siswa.
     */
    public function update(int $id): ResponseInterface
    {
        $siswa = $this->model->find($id);

        if ($siswa === null) {
            return redirect()->to(route_to('admin.siswa'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $data = $this->ambilData();

        if (! $this->validateData($data, $this->model->rules($id))) {
            return redirect()
                ->to(route_to('admin.siswa.edit', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        try {
            $data['foto'] = (new UnggahService())->simpanFoto($this->request->getFile('foto'), $siswa['foto']);
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route_to('admin.siswa.edit', $id))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $this->model->update($id, $data);

        return redirect()
            ->to(route_to('admin.siswa'))
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    /**
     * Menghapus data siswa.
     */
    public function delete(int $id): ResponseInterface
    {
        $siswa = $this->model->find($id);

        if ($siswa === null) {
            return redirect()->to(route_to('admin.siswa'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $jumlahPercobaan = (new PercobaanModel())->where('siswa_id', $id)->countAllResults();

        if ($jumlahPercobaan > 0) {
            return redirect()
                ->to(route_to('admin.siswa'))
                ->with('error', 'Data siswa sudah memiliki riwayat pengerjaan kuis (' . $jumlahPercobaan . ') sehingga tidak dapat dihapus.');
        }

        (new UnggahService())->hapusFotoLama($siswa['foto']);
        $this->model->delete($id);

        return redirect()
            ->to(route_to('admin.siswa'))
            ->with('success', 'Data siswa berhasil dihapus.');
    }

    /**
     * Halaman impor data siswa dari Excel.
     */
    public function import(): ResponseInterface|string
    {
        return $this->render('admin/siswa/import', [
            'pageTitle' => 'Impor Data Siswa dari Excel',
            'hasil'     => null,
            'kolom'     => ImporExcelService::KOLOM['siswa'],
        ]);
    }

    /**
     * Memproses berkas Excel data siswa.
     */
    public function prosesImport(): ResponseInterface|string
    {
        $file = $this->request->getFile('berkas');


        if ($file === null || ! $file->isValid()) {
            return redirect()
                ->to(route_to('admin.siswa.import'))
                ->with('error', 'Berkas Excel gagal diunggah. Pastikan format berkas .xlsx dan berukuran wajar.');
        }

        try {
            $hasil = (new ImporExcelService(new AkunService()))->imporSiswa($file);
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route_to('admin.siswa.import'))
                ->with('error', $e->getMessage());
        }

        return $this->render('admin/siswa/import', [
            'pageTitle' => 'Impor Data Siswa dari Excel',
            'hasil'     => $hasil,
            'kolom'     => ImporExcelService::KOLOM['siswa'],
        ]);
    }

    /**
     * Mengunduh templat Excel untuk impor data siswa.
     */
    public function template(): ResponseInterface
    {
        return $this->responsExcel((new EksporService())->templatSiswa(), 'templat-import-siswa');
    }

    /**
     * Mengekspor daftar siswa ke format Excel.
     */
    public function ekspor(): ResponseInterface
    {
        $siswa = $this->model->select('siswa.*, users.username, kelas.nama AS kelas_nama')
            ->join('users', 'users.id = siswa.user_id', 'left')
            ->join('kelas', 'kelas.id = siswa.kelas_id', 'left')
            ->orderBy('kelas.nama', 'ASC')
            ->orderBy('siswa.nama_lengkap', 'ASC')
            ->findAll();

        $spreadsheet = (new EksporService())->eksporSiswa($siswa);

        return $this->responsExcel($spreadsheet, 'daftar-siswa-' . date('Ymd'));
    }

    /**
     * Mengatur ulang kata sandi akun siswa.
     */
    public function resetPassword(int $id): ResponseInterface
    {
        $siswa = $this->model->find($id);

        if ($siswa === null || empty($siswa['user_id'])) {
            return redirect()->to(route_to('admin.siswa'))->with('error', 'Akun pengguna siswa tidak ditemukan.');
        }

        $hasil = (new AkunService())->resetPassword((int) $siswa['user_id']);
        $akun  = (new UsersModel())->find((int) $siswa['user_id']);

        $token = (new KredensialService())->simpan('Kata Sandi Siswa Diatur Ulang', [[
            'nama'     => (string) $siswa['nama_lengkap'],
            'username' => (string) ($akun['username'] ?? ''),
            'password' => (string) $hasil['password'],
            'peran'    => 'siswa',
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
            'nisn'          => trim((string) $this->request->getPost('nisn')),
            'nis'           => trim((string) $this->request->getPost('nis')),
            'nama_lengkap'  => trim((string) $this->request->getPost('nama_lengkap')),
            'kelas_id'      => (int) $this->request->getPost('kelas_id'),
            'jenis_kelamin' => (string) $this->request->getPost('jenis_kelamin'),
            'tempat_lahir'  => trim((string) $this->request->getPost('tempat_lahir')),
            'tanggal_lahir' => trim((string) $this->request->getPost('tanggal_lahir')),
            'alamat'        => trim((string) $this->request->getPost('alamat')),
            'no_hp'         => trim((string) $this->request->getPost('no_hp')),
        ];
    }
}
