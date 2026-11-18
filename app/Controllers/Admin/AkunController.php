<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\PengaturanModel;
use App\Models\SiswaModel;
use App\Models\UsersModel;
use App\Services\AkunService;
use App\Services\EksporService;
use App\Services\KebijakanSandiService;
use App\Services\KredensialService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul A: pengelolaan akun pengguna, pengaturan ulang kata sandi,
 * serta cetak dan ekspor daftar akun per kelas.
 */
class AkunController extends BaseController
{
    private UsersModel $model;

    public function __construct()
    {
        $this->model = new UsersModel();
    }

    /**
     * Daftar akun pengguna.
     */
    public function index(): ResponseInterface|string
    {
        $builder = $this->model->select('users.*, siswa.nisn, siswa.nis, kelas.nama AS kelas_nama')
            ->join('siswa', 'siswa.user_id = users.id', 'left')
            ->join('kelas', 'kelas.id = siswa.kelas_id', 'left');

        $peran = (string) $this->request->getGet('peran');

        if (in_array($peran, ['admin', 'guru', 'siswa', 'penilai'], true)) {
            $builder->where('users.role', $peran);
        }

        return $this->render('admin/akun/index', [
            'pageTitle'   => 'Akun Pengguna',
            'akun'        => $builder->orderBy('users.role', 'ASC')->orderBy('users.nama_lengkap', 'ASC')->findAll(),
            'filterPeran' => $peran,
        ]);
    }

    /**
     * Formulir tambah akun.
     */
    public function create(): ResponseInterface|string
    {
        return $this->render('admin/akun/form', [
            'pageTitle' => 'Tambah Akun Pengguna',
            'akun'      => null,
        ]);
    }

    /**
     * Menyimpan akun baru.
     */
    public function save(): ResponseInterface
    {
        $data = [
            'username'      => trim((string) $this->request->getPost('username')),
            'email'         => trim((string) $this->request->getPost('email')),
            'nama_lengkap'  => trim((string) $this->request->getPost('nama_lengkap')),
            'role'          => (string) $this->request->getPost('role'),
            'is_active'     => (int) $this->request->getPost('is_active'),
        ];

        // Staf wajib mengganti kata sandi pada login pertama. Siswa mengikuti
        // pengaturan `wajib_ganti_sandi_siswa` pada menu Pengaturan.
        $data['must_change_password'] = (new PengaturanModel())->wajibGantiSandi((string) $data['role']) ? 1 : 0;

        $password = (string) $this->request->getPost('password');

        if ($password === '') {
            $password = (new AkunService())->kataSandiAcak();
        } else {
            $kesalahan = (new KebijakanSandiService())->kesalahan($password, (string) $data['role']);

            if ($kesalahan !== null) {
                return redirect()
                    ->to(route_to('admin.akun.create'))
                    ->withInput(['username' => $data['username'], 'email' => $data['email'], 'nama_lengkap' => $data['nama_lengkap'], 'role' => $data['role']])
                    ->with('error', $kesalahan);
            }
        }

        $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);

        if (! $this->validateData($data, $this->model->rules())) {
            return redirect()
                ->to(route_to('admin.akun.create'))
                ->withInput(['username' => $data['username'], 'email' => $data['email'], 'nama_lengkap' => $data['nama_lengkap'], 'role' => $data['role']])
                ->with('error', $this->pesanValidasi());
        }

        $this->model->insert($data);

        $token = (new KredensialService())->simpan('Akun Pengguna Baru', [[
            'nama'     => (string) $data['nama_lengkap'],
            'username' => (string) $data['username'],
            'password' => $password,
            'peran'    => (string) $data['role'],
        ]]);

        return redirect()->to(route_to('admin.kredensial', $token));
    }

    /**
     * Formulir ubah akun.
     */
    public function edit(int $id): ResponseInterface|string
    {
        $akun = $this->model->find($id);

        if ($akun === null) {
            return redirect()->to(route_to('admin.akun'))->with('error', 'Akun pengguna tidak ditemukan.');
        }

        return $this->render('admin/akun/form', [
            'pageTitle' => 'Ubah Akun Pengguna',
            'akun'      => $akun,
        ]);
    }

    /**
     * Menyimpan perubahan akun.
     */
    public function update(int $id): ResponseInterface
    {
        if ($this->model->find($id) === null) {
            return redirect()->to(route_to('admin.akun'))->with('error', 'Akun pengguna tidak ditemukan.');
        }

        $data = [
            'username'     => trim((string) $this->request->getPost('username')),
            'email'        => trim((string) $this->request->getPost('email')),
            'nama_lengkap' => trim((string) $this->request->getPost('nama_lengkap')),
            'role'         => (string) $this->request->getPost('role'),
            'is_active'    => (int) $this->request->getPost('is_active'),
        ];

        $rules = $this->model->rules($id);
        unset($rules['password_hash']);

        if (! $this->validateData($data, $rules)) {
            return redirect()
                ->to(route_to('admin.akun.edit', $id))
                ->withInput(['username' => $data['username'], 'email' => $data['email'], 'nama_lengkap' => $data['nama_lengkap'], 'role' => $data['role']])
                ->with('error', $this->pesanValidasi());
        }

        $password = (string) $this->request->getPost('password');

        if ($password !== '') {
            $kesalahan = (new KebijakanSandiService())->kesalahan($password, (string) $data['role']);

            if ($kesalahan !== null) {
                return redirect()
                    ->to(route_to('admin.akun.edit', $id))
                    ->withInput(['username' => $data['username'], 'email' => $data['email'], 'nama_lengkap' => $data['nama_lengkap'], 'role' => $data['role']])
                    ->with('error', $kesalahan);
            }

            $data['password_hash']        = password_hash($password, PASSWORD_DEFAULT);
            $data['must_change_password'] = (new PengaturanModel())->wajibGantiSandi((string) $data['role']) ? 1 : 0;
        }

        $this->model->update($id, $data);

        return redirect()
            ->to(route_to('admin.akun'))
            ->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    /**
     * Menghapus akun pengguna.
     */
    public function delete(int $id): ResponseInterface
    {
        $akun = $this->model->find($id);

        if ($akun === null) {
            return redirect()->to(route_to('admin.akun'))->with('error', 'Akun pengguna tidak ditemukan.');
        }

        if ($akun['role'] === 'admin' && $this->model->where('role', 'admin')->countAllResults() <= 1) {
            return redirect()
                ->to(route_to('admin.akun'))
                ->with('error', 'Akun administrator terakhir tidak dapat dihapus.');
        }

        $this->model->delete($id);

        return redirect()
            ->to(route_to('admin.akun'))
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }

    /**
     * Mengatur ulang kata sandi akun.
     */
    public function resetPassword(int $id): ResponseInterface
    {
        $akun = $this->model->find($id);

        if ($akun === null) {
            return redirect()->to(route_to('admin.akun'))->with('error', 'Akun pengguna tidak ditemukan.');
        }

        $hasil = (new AkunService())->resetPassword($id);

        $token = (new KredensialService())->simpan('Kata Sandi Diatur Ulang', [[
            'nama'     => (string) $akun['nama_lengkap'],
            'username' => (string) $akun['username'],
            'password' => (string) $hasil['password'],
            'peran'    => (string) $akun['role'],
        ]]);

        return redirect()->to(route_to('admin.kredensial', $token));
    }

    /**
     * Halaman daftar akun per kelas.
     */
    public function daftarKelas(): ResponseInterface|string
    {
        return $this->render('admin/akun/daftar_kelas', [
            'pageTitle' => 'Cetak Daftar Akun per Kelas',
            'kelas'     => (new KelasModel())->orderBy('nama', 'ASC')->findAll(),
        ]);
    }

    /**
     * Menampilkan, mencetak, atau mengekspor daftar akun pada suatu kelas.
     */
    public function daftarAkun(int $kelasId): ResponseInterface|string
    {
        $kelas = (new KelasModel())->find($kelasId);

        if ($kelas === null) {
            return redirect()->to(route_to('admin.akun.daftarKelas'))->with('error', 'Data kelas tidak ditemukan.');
        }

        $akun = $this->model->select('users.*, siswa.nisn, siswa.nis')
            ->join('siswa', 'siswa.user_id = users.id', 'left')
            ->where('siswa.kelas_id', $kelasId)
            ->orderBy('users.nama_lengkap', 'ASC')
            ->findAll();

        $format = (string) $this->request->getGet('format');

        if ($format === 'excel') {
            return $this->responsExcel((new EksporService())->eksporAkun($akun), 'daftar-akun-kelas-' . $kelas['nama']);
        }

        if ($format === 'pdf') {
            $judulKolom = ['No', 'NISN', 'NIS', 'Nama Pengguna', 'Nama Lengkap', 'Peran', 'Status'];
            $baris      = [];

            foreach ($akun as $no => $item) {
                $baris[] = [
                    $no + 1,
                    $item['nisn'],
                    $item['nis'],
                    $item['username'],
                    $item['nama_lengkap'],
                    $item['role'],
                    $item['is_active'] == 1 ? 'Aktif' : 'Nonaktif',
                ];
            }

            $pdf = (new EksporService())->pdfDaftar(
                'Daftar Akun Pengguna Kelas ' . $kelas['nama'],
                $judulKolom,
                $baris,
                [
                    'sekolah' => 'SD Katolik Bombo',
                    'kelas'   => 'Kelas ' . $kelas['nama'],
                    'jumlah'  => count($baris) . ' akun',
                ]
            );

            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="daftar-akun-kelas-' . $kelas['nama'] . '.pdf"')
                ->setBody($pdf);
        }

        return $this->render('admin/akun/daftar_akun', [
            'pageTitle' => 'Daftar Akun Kelas ' . $kelas['nama'],
            'kelas'     => $kelas,
            'akun'      => $akun,
        ]);
    }
}
