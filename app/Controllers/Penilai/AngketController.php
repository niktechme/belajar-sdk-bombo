<?php

namespace App\Controllers\Penilai;

use App\Controllers\BaseController;
use App\Models\AngketModel;
use App\Services\KelayakanService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul G: pengisian angket kelayakan sesuai kelompok responden.
 *
 * Controller ini dipakai area penilai (ahli materi/media) dan menjadi
 * induk bagi controller guru dan siswa dengan nama rute berbeda.
 * Seorang pengguna hanya dapat mengisi satu angket satu kali. Angket yang
 * sudah diisi tetap dapat dilihat hasilnya walaupun status angket berubah.
 */
class AngketController extends BaseController
{
    private KelayakanService $kelayakan;
    private AngketModel $angket;

    public function __construct()
    {
        $this->kelayakan = new KelayakanService();
        $this->angket    = new AngketModel();
    }

    /**
     * Dasar nama rute angket pada area pengguna saat ini
     * (mis. "penilai.angket", "guru.angket", atau "siswa.angket").
     */
    protected function dasarRoute(): string
    {
        return 'penilai.angket';
    }

    /**
     * Daftar angket aktif dan riwayat pengisian pengguna.
     */
    public function index(): ResponseInterface|string
    {
        $userId = (int) current_user_id();

        return $this->render('penilai/angket/index', [
            'pageTitle'   => 'Angket Kelayakan',
            'daftar'      => $this->kelayakan->daftarAngketPengguna($userId, (string) current_role()),
            'riwayat'     => $this->kelayakan->riwayatPenilai($userId),
            'dasarRoute'  => $this->dasarRoute(),
        ]);
    }

    /**
     * Formulir pengisian angket.
     */
    public function isi(int $id): ResponseInterface|string
    {
        $userId   = (int) current_user_id();
        $struktur = $this->kelayakan->angketTerstruktur($id);

        if ($struktur === null) {
            return redirect()->to(route_to($this->dasarRoute()))->with('error', 'Angket tidak ditemukan.');
        }

        $angket = $struktur['angket'];

        if (! in_array(
            (string) $angket['kelompok_responden'],
            KelayakanService::kelompokUntukPeran((string) current_role()),
            true
        )) {
            return redirect()->to(route_to($this->dasarRoute()))->with('error', 'Angket ini bukan untuk kelompok Anda.');
        }

        if ((string) $angket['status'] !== 'aktif') {
            return redirect()->to(route_to($this->dasarRoute()))->with('error', 'Angket tidak sedang aktif.');
        }

        $sudah = $this->kelayakan->respondenPenggunaAngket($userId, $id);

        if ($sudah !== null) {
            return redirect()
                ->to(route_to($this->dasarRoute() . '.hasil', $id))
                ->with('info', 'Anda sudah mengisi angket ini.');
        }

        if ($struktur['item'] === []) {
            return redirect()->to(route_to($this->dasarRoute()))->with('error', 'Angket belum memiliki butir pernyataan.');
        }

        return $this->render('penilai/angket/isi', [
            'pageTitle'   => 'Isi ' . $angket['judul'],
            'angket'      => $angket,
            'aspek'       => $struktur['aspek'],
            'ideal'       => $struktur['ideal'],
            'nama'        => user_display_name(),
            'dasarRoute'  => $this->dasarRoute(),
        ]);
    }

    /**
     * Menyimpan jawaban angket.
     */
    public function simpan(int $id): ResponseInterface
    {
        $userId = (int) current_user_id();

        $hasil = $this->kelayakan->simpan(
            $id,
            $userId,
            trim((string) $this->request->getPost('nama_responden')),
            (array) $this->request->getPost('skor'),
            trim((string) $this->request->getPost('saran')),
            $this->request->getPost('is_anonim') === '1'
        );

        if (! $hasil['berhasil']) {
            return redirect()
                ->to(route_to($this->dasarRoute() . '.isi', $id))
                ->withInput()
                ->with('error', $hasil['pesan']);
        }

        return redirect()
            ->to(route_to($this->dasarRoute() . '.hasil', $id))
            ->with('success', $hasil['pesan']);
    }

    /**
     * Hasil pengisian angket milik penilai.
     */
    public function hasil(int $id): ResponseInterface|string
    {
        $userId    = (int) current_user_id();
        $responden = $this->kelayakan->respondenPenggunaAngket($userId, $id);

        if ($responden === null) {
            return redirect()->to(route_to($this->dasarRoute()))->with('error', 'Anda belum mengisi angket ini.');
        }

        $hasil = $this->kelayakan->hasilResponden($id, (int) $responden['id']);

        if ($hasil === null) {
            return redirect()->to(route_to($this->dasarRoute()))->with('error', 'Hasil angket tidak ditemukan.');
        }

        return $this->render('penilai/angket/hasil', [
            'pageTitle'   => 'Hasil ' . $hasil['angket']['judul'],
            'hasil'       => $hasil,
            'dasarRoute'  => $this->dasarRoute(),
        ]);
    }
}
