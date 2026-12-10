<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\PengaturanModel;
use App\Models\SiswaModel;
use App\Models\UsersModel;
use App\Services\AkunService;
use App\Services\EksporService;
use App\Services\KebijakanSandiService;
use App\Services\KredensialService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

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

        $jumlahPeran = ['total' => 0, 'admin' => 0, 'guru' => 0, 'siswa' => 0, 'penilai' => 0];

        foreach (db_connect()->table('users')->select('role, COUNT(*) AS jumlah', false)->groupBy('role')->get()->getResultArray() as $barisJumlah) {
            $jumlahPeran[(string) $barisJumlah['role']] = (int) $barisJumlah['jumlah'];
            $jumlahPeran['total'] += (int) $barisJumlah['jumlah'];
        }

        return $this->render('admin/akun/index', [
            'pageTitle'   => 'Akun Pengguna',
            'akun'        => $builder->orderBy('users.role', 'ASC')->orderBy('users.nama_lengkap', 'ASC')->findAll(),
            'filterPeran' => $peran,
            'jumlahPeran' => $jumlahPeran,
        ]);
    }

    /**
     * Formulir tambah akun.
     */
    public function create(): ResponseInterface|string
    {
        return $this->render('admin/akun/form', [
            'pageTitle' => 'Tambah Akun Admin/Penilai',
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

        // Akun siswa dan guru hanya dibuat dari data master (menu Tambah
        // Akun Siswa / Tambah Akun Guru) agar selalu tertaut ke master.
        if (in_array($data['role'], ['siswa', 'guru'], true)) {
            return redirect()
                ->to(route_to('admin.akun.create'))
                ->withInput(['username' => $data['username'], 'email' => $data['email'], 'nama_lengkap' => $data['nama_lengkap'], 'role' => $data['role']])
                ->with('error', 'Akun ' . $data['role'] . ' dibuat dari data master. Gunakan menu Tambah Akun ' . ucfirst($data['role']) . '.');
        }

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
     * Halaman tambah akun siswa dari data master siswa yang belum memiliki akun.
     */
    public function tambahSiswa(): ResponseInterface|string
    {
        $kelasDipilih = (int) $this->request->getGet('kelas');

        $builder = (new SiswaModel())
            ->select('siswa.*, kelas.nama AS kelas_nama')
            ->join('kelas', 'kelas.id = siswa.kelas_id', 'left')
            ->where('siswa.user_id', null);

        if ($kelasDipilih > 0) {
            $builder->where('siswa.kelas_id', $kelasDipilih);
        }

        $jumlahPerKelas = ['total' => 0];

        foreach (db_connect()->table('siswa')->select('kelas_id, COUNT(*) AS jumlah', false)->where('user_id', null)->groupBy('kelas_id')->get()->getResultArray() as $barisJumlah) {
            $jumlahPerKelas[(int) $barisJumlah['kelas_id']] = (int) $barisJumlah['jumlah'];
            $jumlahPerKelas['total'] += (int) $barisJumlah['jumlah'];
        }

        return $this->render('admin/akun/tambah_master', [
            'pageTitle'      => 'Tambah Akun Siswa',
            'judul'          => 'Tambah Akun Siswa dari Data Master',
            'deskripsi'      => 'Pilih satu atau lebih siswa yang belum memiliki akun. Nama pengguna otomatis memakai NISN (atau nama pengguna unik bila NISN kosong) dan kata sandi acak yang mudah diketik; kartu loginnya ditampilkan setelah akun dibuat.',
            'namaCentang'    => 'siswa_id',
            'kolom'          => [
                ['nisn', 'NISN'],
                ['nama_lengkap', 'Nama Lengkap'],
                ['kelas_nama', 'Kelas'],
                ['jenis_kelamin', 'Jenis Kelamin'],
            ],
            'baris'          => $builder->orderBy('kelas_nama', 'ASC')->orderBy('siswa.nama_lengkap', 'ASC')->findAll(),
            'routeSimpan'    => 'admin.akun.simpanSiswa',
            'pesanKosong'    => 'Semua data siswa sudah memiliki akun.',
            'daftarKelas'    => (new KelasModel())->orderBy('nama', 'ASC')->findAll(),
            'routeFilter'    => 'admin.akun.tambahSiswa',
            'kelasDipilih'   => $kelasDipilih,
            'jumlahPerKelas' => $jumlahPerKelas,
        ]);
    }

    /**
     * Halaman tambah akun guru dari data master guru yang belum memiliki akun.
     */
    public function tambahGuru(): ResponseInterface|string
    {
        $baris = (new GuruModel())
            ->where('user_id', null)
            ->orderBy('nama_lengkap', 'ASC')
            ->findAll();

        return $this->render('admin/akun/tambah_master', [
            'pageTitle'    => 'Tambah Akun Guru',
            'judul'        => 'Tambah Akun Guru dari Data Master',
            'deskripsi'    => 'Pilih satu atau lebih guru yang belum memiliki akun. Nama pengguna otomatis memakai NIP, lalu NUPTK, lalu NIK (atau kode guru otomatis), dengan kata sandi acak; kartu loginnya ditampilkan setelah akun dibuat.',
            'namaCentang'  => 'guru_id',
            'kolom'        => [
                ['nama_lengkap', 'Nama Lengkap'],
                ['nip', 'NIP'],
                ['nuptk', 'NUPTK'],
                ['jabatan', 'Jabatan'],
            ],
            'baris'        => $baris,
            'routeSimpan'  => 'admin.akun.simpanGuru',
            'pesanKosong'  => 'Semua data guru sudah memiliki akun.',
        ]);
    }

    /**
     * Menyimpan pembuatan akun siswa dari data master terpilih.
     */
    public function simpanAkunSiswa(): ResponseInterface
    {
        return $this->simpanAkunMaster('siswa');
    }

    /**
     * Menyimpan pembuatan akun guru dari data master terpilih.
     */
    public function simpanAkunGuru(): ResponseInterface
    {
        return $this->simpanAkunMaster('guru');
    }

    /**
     * Membuat akun untuk data master terpilih (siswa/guru) yang belum
     * memiliki akun, sekaligus menautkan master ke akun barunya.
     * Seluruh pembuatan dilakukan dalam satu transaksi.
     */
    private function simpanAkunMaster(string $peran): ResponseInterface
    {
        $halamanTambah = route_to($peran === 'siswa' ? 'admin.akun.tambahSiswa' : 'admin.akun.tambahGuru');
        $namaCentang   = $peran === 'siswa' ? 'siswa_id' : 'guru_id';

        $ids = array_values(array_filter(array_map(
            static fn ($nilai): int => (int) $nilai,
            (array) ($this->request->getPost($namaCentang) ?? [])
        ), static fn (int $nilai): bool => $nilai > 0));

        if ($ids === []) {
            return redirect()
                ->to($halamanTambah)
                ->with('error', 'Centang terlebih dahulu data ' . $peran . ' yang akan dibuatkan akun.');
        }

        $model = $peran === 'siswa' ? new SiswaModel() : new GuruModel();
        $barisMaster = $model->whereIn('id', $ids)->where('user_id', null)->orderBy('id', 'ASC')->findAll();

        if ($barisMaster === []) {
            return redirect()
                ->to($halamanTambah)
                ->with('error', 'Data ' . $peran . ' terpilih tidak ditemukan atau sudah memiliki akun.');
        }

        $db      = db_connect();
        $layanan = new AkunService();
        $kredensial = [];

        $db->transBegin();

        try {
            foreach ($barisMaster as $baris) {
                $akun = $peran === 'siswa'
                    ? $layanan->buatAkunSiswa((string) ($baris['nisn'] ?? ''), (string) $baris['nama_lengkap'])
                    : $layanan->buatAkunGuru(
                        (string) ($baris['nip'] ?? ''),
                        (string) $baris['nama_lengkap'],
                        (string) ($baris['nuptk'] ?? ''),
                        (string) ($baris['nik'] ?? '')
                    );

                if ($model->update((int) $baris['id'], ['user_id' => $akun['user_id']]) === false) {
                    throw new RuntimeException('Data ' . $peran . ' "' . $baris['nama_lengkap'] . '" gagal ditautkan ke akun barunya.');
                }

                $kredensial[] = [
                    'nama'     => (string) $baris['nama_lengkap'],
                    'username' => (string) $akun['username'],
                    'password' => (string) $akun['password'],
                    'peran'    => $peran,
                ];
            }

            if (! $db->transCommit()) {
                throw new RuntimeException('Transaksi pembuatan akun gagal diselesaikan.');
            }
        } catch (Throwable $e) {
            $db->transRollback();

            return redirect()
                ->to($halamanTambah)
                ->with('error', 'Pembuatan akun dibatalkan: ' . $e->getMessage());
        }

        $token = (new KredensialService())->simpan(
            $peran === 'siswa' ? 'Akun Siswa Baru' : 'Akun Guru Baru',
            $kredensial
        );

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
        $kelas = (new KelasModel())
            ->select('kelas.*, COUNT(users.id) AS jumlah_akun')
            ->join('siswa', 'siswa.kelas_id = kelas.id', 'left')
            ->join('users', "users.id = siswa.user_id AND users.role = 'siswa'", 'left')
            ->groupBy('kelas.id')
            ->orderBy('kelas.nama', 'ASC')
            ->findAll();

        return $this->render('admin/akun/daftar_kelas', [
            'pageTitle' => 'Cetak Daftar Akun per Kelas',
            'kelas'     => $kelas,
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

    /**
     * Menghapus akun siswa berdasarkan kelas: akun terpilih atau semua akun
     * pada kelas. Data siswa tidak dihapus, hanya akun loginnya.
     * POST aksi=terpilih (akun_id[]) atau aksi=semua.
     */
    public function hapusKelas(int $kelasId): ResponseInterface
    {
        $kelas = (new KelasModel())->find($kelasId);

        if ($kelas === null) {
            return redirect()->to(route_to('admin.akun.daftarKelas'))->with('error', 'Data kelas tidak ditemukan.');
        }

        $aksi = (string) $this->request->getPost('aksi');
        $ids  = null;

        if ($aksi === 'terpilih') {
            $ids = array_values(array_filter(array_map(
                static fn ($nilai): int => (int) $nilai,
                (array) ($this->request->getPost('akun_id') ?? [])
            ), static fn (int $nilai): bool => $nilai > 0));

            if ($ids === []) {
                return redirect()
                    ->to(route_to('admin.akun.daftarAkun', $kelasId))
                    ->with('error', 'Centang terlebih dahulu akun siswa yang akan dihapus.');
            }
        } elseif ($aksi !== 'semua') {
            return redirect()
                ->to(route_to('admin.akun.daftarAkun', $kelasId))
                ->with('error', 'Aksi hapus tidak dikenal.');
        }

        $jumlah = (new AkunService())->hapusAkunKelas($kelasId, $ids);

        if ($jumlah === 0) {
            return redirect()
                ->to(route_to('admin.akun.daftarAkun', $kelasId))
                ->with('error', 'Tidak ada akun siswa pada kelas ' . $kelas['nama'] . ' yang dapat dihapus.');
        }

        return redirect()
            ->to(route_to('admin.akun.daftarAkun', $kelasId))
            ->with('success', $jumlah . ' akun siswa kelas ' . $kelas['nama'] . ' berhasil dihapus. Data siswa tetap ada tanpa akun.');
    }
}
