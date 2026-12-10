<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KategoriKelayakanModel;
use App\Models\PengaturanModel;
use App\Services\UnggahService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Modul I: pengaturan aplikasi.
 *
 * Menyimpan profil sekolah beserta logo, aturan pemilihan nilai
 * pre-test/post-test, kebijakan paksa ganti kata sandi per peran, dan
 * batas kategori kelayakan angket.
 */
class PengaturanController extends BaseController
{
    private PengaturanModel $pengaturan;
    private KategoriKelayakanModel $kategori;

    public function __construct()
    {
        $this->pengaturan = new PengaturanModel();
        $this->kategori   = new KategoriKelayakanModel();
    }

    /**
     * Halaman pengaturan dengan tiga bagian: profil sekolah, aturan nilai
     * dan kata sandi, serta kategori kelayakan.
     */
    public function index(): ResponseInterface|string
    {
        return $this->render('admin/pengaturan/index', [
            'pageTitle'  => 'Pengaturan Aplikasi',
            'pengaturan' => $this->pengaturan->aktif() ?? [],
            'kategori'   => $this->kategori->semuaUrutan(),
        ]);
    }

    /**
     * Menyimpan profil sekolah dan logo.
     */
    public function simpanProfil(): ResponseInterface
    {
        $lama = $this->pengaturan->aktif();

        $data = [
            'nama_sekolah'        => trim((string) $this->request->getPost('nama_sekolah')),
            'npsn'                => trim((string) $this->request->getPost('npsn')),
            'alamat'              => trim((string) $this->request->getPost('alamat')),
            'telepon'             => trim((string) $this->request->getPost('telepon')),
            'email'               => trim((string) $this->request->getPost('email')),
            'website'             => trim((string) $this->request->getPost('website')),
            'nama_kepala_sekolah' => trim((string) $this->request->getPost('nama_kepala_sekolah')),
            'nip_kepala_sekolah'  => trim((string) $this->request->getPost('nip_kepala_sekolah')),
        ];

        $aturan = [
            'nama_sekolah'        => 'required|max_length[150]',
            'npsn'                => 'permit_empty|max_length[20]',
            'alamat'              => 'permit_empty|max_length[1000]',
            'telepon'             => 'permit_empty|max_length[30]',
            'email'               => 'permit_empty|valid_email|max_length[100]',
            'website'             => 'permit_empty|max_length[150]',
            'nama_kepala_sekolah' => 'permit_empty|max_length[100]',
            'nip_kepala_sekolah'  => 'permit_empty|max_length[30]',
        ];

        if (! $this->validateData($data, $aturan)) {
            return redirect()
                ->to(route_to('admin.pengaturan'))
                ->withInput()
                ->with('error', $this->pesanValidasi())
                ->with('tab_aktif', 'profil');
        }

        $logo = $lama['logo'] ?? null;

        try {
            $berkas = $this->request->getFile('logo');

            if ($berkas !== null && $berkas->isValid() && $berkas->getSize() > 0) {
                $logo = (new UnggahService())->simpanLogo($berkas, $logo);
            } elseif ($this->request->getPost('hapus_logo') === '1') {
                (new UnggahService())->hapusBerkasLama($logo, UnggahService::FOLDER_PENGATURAN);
                $logo = '';
            }
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route_to('admin.pengaturan'))
                ->withInput()
                ->with('error', $e->getMessage())
                ->with('tab_aktif', 'profil');
        }

        $data['logo'] = $logo;

        if ($lama === null) {
            $data['id'] = 1;
            $this->pengaturan->insert($data);
        } else {
            $this->pengaturan->update(1, $data);
        }

        return redirect()
            ->to(route_to('admin.pengaturan'))
            ->with('success', 'Profil sekolah berhasil diperbarui.')
            ->with('tab_aktif', 'profil');
    }

    /**
     * Menyimpan aturan pemilihan nilai dan kebijakan paksa ganti kata sandi.
     */
    public function simpanNilai(): ResponseInterface
    {
        $data = [
            'pilih_nilai_pre'  => (string) $this->request->getPost('pilih_nilai_pre'),
            'pilih_nilai_post' => (string) $this->request->getPost('pilih_nilai_post'),
        ];

        $aturan = [
            'pilih_nilai_pre'  => 'required|in_list[pertama,tertinggi]',
            'pilih_nilai_post' => 'required|in_list[pertama,tertinggi]',
        ];

        if (! $this->validateData($data, $aturan)) {
            return redirect()
                ->to(route_to('admin.pengaturan'))
                ->withInput()
                ->with('error', $this->pesanValidasi())
                ->with('tab_aktif', 'nilai');
        }

        if ($this->pengaturan->aktif() === null) {
            return redirect()
                ->to(route_to('admin.pengaturan'))
                ->with('error', 'Profil sekolah belum tersedia. Simpan profil sekolah terlebih dahulu.')
                ->with('tab_aktif', 'nilai');
        }

        // Batasan akses siswa berdasarkan tingkat kelas bersifat opsional:
        // formulir baru selalu mengirimkannya (hidden 0 + centang 1), tetapi
        // kiriman lama tanpanya tidak mengubah pengaturan yang ada.
        if ($this->request->getPost('batasi_akses_siswa_kelas') !== null
            || $this->request->getPost('tingkat_kelas_akses_siswa') !== null) {
            $batasiAkses = $this->request->getPost('batasi_akses_siswa_kelas') === '1' ? 1 : 0;
            $tingkatIzin = PengaturanModel::uraiTingkatKelas(
                (array) ($this->request->getPost('tingkat_kelas_akses_siswa') ?? [])
            );

            if ($batasiAkses === 1 && $tingkatIzin === []) {
                return redirect()
                    ->to(route_to('admin.pengaturan'))
                    ->withInput()
                    ->with('error', 'Pilih minimal satu tingkat kelas yang diizinkan mengakses aplikasi, atau nonaktifkan batasan akses siswa.')
                    ->with('tab_aktif', 'nilai');
            }

            $kolomAda = db_connect()->getFieldNames('pengaturan');

            if (in_array('batasi_akses_siswa_kelas', $kolomAda, true)) {
                $data['batasi_akses_siswa_kelas'] = $batasiAkses;
            }

            if (in_array('tingkat_kelas_akses_siswa', $kolomAda, true)) {
                $data['tingkat_kelas_akses_siswa'] = implode(',', $tingkatIzin);
            }
        }

        $this->pengaturan->update(1, $data);

        foreach (['admin', 'guru', 'siswa', 'penilai'] as $peran) {
            $wajib = $this->request->getPost('wajib_ganti_sandi_' . $peran) === '1';
            $this->pengaturan->setWajibGantiSandi($peran, $wajib);
        }

        return redirect()
            ->to(route_to('admin.pengaturan'))
            ->with('success', 'Aturan nilai, kebijakan kata sandi, dan akses siswa berhasil diperbarui.')
            ->with('tab_aktif', 'nilai');
    }

    /**
     * Menambah kategori kelayakan baru.
     */
    public function simpanKategori(): ResponseInterface
    {
        $data = $this->ambilDataKategori();

        if (! $this->validateData($data, $this->kategori->rules())) {
            return redirect()
                ->to(route_to('admin.pengaturan'))
                ->withInput()
                ->with('error', $this->pesanValidasi())
                ->with('tab_aktif', 'kategori');
        }

        if ($data['min_persentase'] > $data['max_persentase']) {
            return redirect()
                ->to(route_to('admin.pengaturan'))
                ->withInput()
                ->with('error', 'Batas bawah kategori tidak boleh lebih besar daripada batas atas.')
                ->with('tab_aktif', 'kategori');
        }

        $this->kategori->insert($data);

        return redirect()
            ->to(route_to('admin.pengaturan'))
            ->with('success', 'Kategori kelayakan berhasil ditambahkan.')
            ->with('tab_aktif', 'kategori');
    }

    /**
     * Mengubah kategori kelayakan.
     */
    public function updateKategori(int $id): ResponseInterface
    {
        if ($this->kategori->find($id) === null) {
            return redirect()
                ->to(route_to('admin.pengaturan'))
                ->with('error', 'Kategori kelayakan tidak ditemukan.')
                ->with('tab_aktif', 'kategori');
        }

        $data = $this->ambilDataKategori();

        if (! $this->validateData($data, $this->kategori->rules($id))) {
            return redirect()
                ->to(route_to('admin.pengaturan'))
                ->withInput()
                ->with('error', $this->pesanValidasi())
                ->with('tab_aktif', 'kategori');
        }

        if ($data['min_persentase'] > $data['max_persentase']) {
            return redirect()
                ->to(route_to('admin.pengaturan'))
                ->withInput()
                ->with('error', 'Batas bawah kategori tidak boleh lebih besar daripada batas atas.')
                ->with('tab_aktif', 'kategori');
        }

        $this->kategori->update($id, $data);

        return redirect()
            ->to(route_to('admin.pengaturan'))
            ->with('success', 'Kategori kelayakan berhasil diperbarui.')
            ->with('tab_aktif', 'kategori');
    }

    /**
     * Menghapus kategori kelayakan.
     */
    public function hapusKategori(int $id): ResponseInterface
    {
        $kategori = $this->kategori->find($id);

        if ($kategori === null) {
            return redirect()
                ->to(route_to('admin.pengaturan'))
                ->with('error', 'Kategori kelayakan tidak ditemukan.')
                ->with('tab_aktif', 'kategori');
        }

        $this->kategori->delete($id);

        return redirect()
            ->to(route_to('admin.pengaturan'))
            ->with('success', 'Kategori kelayakan "' . $kategori['nama'] . '" berhasil dihapus.')
            ->with('tab_aktif', 'kategori');
    }

    /**
     * Membaca data formulir kategori.
     *
     * @return array<string, float|string>
     */
    private function ambilDataKategori(): array
    {
        return [
            'nama'           => trim((string) $this->request->getPost('nama')),
            'min_persentase' => (float) $this->request->getPost('min_persentase'),
            'max_persentase' => (float) $this->request->getPost('max_persentase'),
            'keterangan'     => trim((string) $this->request->getPost('keterangan')),
        ];
    }
}
