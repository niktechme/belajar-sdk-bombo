<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;
use App\Models\KuisModel;
use App\Models\PercobaanModel;
use App\Models\SiswaModel;
use App\Services\PercobaanService;
use App\Services\PerhitunganNilaiService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul C & D (bagian siswa): pengerjaan kuis dan tampilan hasil.
 *
 * ATURAN:
 * - Siswa hanya dapat mengerjakan kuis yang dipublikasikan pada kelasnya.
 * - Percobaan berjalan dilanjutkan, bukan dibuat baru.
 * - Jawaban disimpan melalui `PercobaanService::simpanJawaban()` (Autosave).
 * - Hasil hanya ditampilkan sesuai `kuis.tampilkan_hasil`.
 */
class KuisController extends BaseController
{
    private KuisModel $kuis;
    private PercobaanModel $percobaan;
    private SiswaModel $siswa;
    private PercobaanService $service;
    private PerhitunganNilaiService $perhitungan;

    public function __construct()
    {
        $this->kuis        = new KuisModel();
        $this->percobaan   = new PercobaanModel();
        $this->siswa       = new SiswaModel();
        $this->service     = new PercobaanService();
        $this->perhitungan = new PerhitunganNilaiService();
    }

    /**
     * Daftar kuis untuk siswa.
     */
    public function index(): ResponseInterface|string
    {
        $profil = $this->profilSiswa();

        if ($profil === null) {
            return redirect()->to(route_to('siswa.dashboard'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $kelasId = (int) $profil['kelas_id'];
        $siswaId = (int) $profil['id'];

        $this->service->tutupPercobaanTerlambat($siswaId);

        $jenisAktif = (string) ($this->request->getGet('jenis') ?? '');

        if (! in_array($jenisAktif, ['latihan', 'pre_test', 'post_test'], true)) {
            $jenisAktif = '';
        }

        // Kuis yang sudah ditutup tetap ditampilkan agar siswa dapat membuka
        // hasilnya. Kuis draft tetap disembunyikan.
        $daftar = $this->kuis
            ->select('kuis.*, mata_pelajaran.nama AS mapel_nama, guru.nama_lengkap AS guru_nama')
            ->join('mata_pelajaran', 'mata_pelajaran.id = kuis.mapel_id')
            ->join('guru', 'guru.id = kuis.guru_id')
            ->where('kuis.kelas_id', $kelasId)
            ->whereIn('kuis.status', ['dipublikasikan', 'selesai']);

        if ($jenisAktif !== '') {
            $daftar->where('kuis.jenis', $jenisAktif);
        }

        $daftar = $daftar->orderBy('kuis.id', 'DESC')->findAll();

        foreach ($daftar as &$baris) {
            $baris = $this->lengkapiRingkasan($baris, $siswaId);
        }

        unset($baris);

        return $this->render('siswa/kuis/index', [
            'pageTitle'  => 'Latihan dan Ujian',
            'kuis'       => $daftar,
            'jenisAktif' => $jenisAktif,
        ]);
    }

    /**
     * Detail kuis sebelum dikerjakan.
     */
    public function detail(int $id): ResponseInterface|string
    {
        $profil = $this->profilSiswa();

        if ($profil === null) {
            return redirect()->to(route_to('siswa.dashboard'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $kuis = $this->kuis->find($id);

        if ($kuis === null || (int) $kuis['kelas_id'] !== (int) $profil['kelas_id']) {
            return redirect()->to(route_to('siswa.kuis'))->with('error', 'Kuis tidak tersedia untuk kelas Anda.');
        }

        $siswaId = (int) $profil['id'];

        $this->service->tutupPercobaanTerlambat($siswaId, $id);

        $riwayat = $this->percobaan
            ->where('kuis_id', $id)
            ->where('siswa_id', $siswaId)
            ->orderBy('nomor_percobaan', 'ASC')
            ->findAll();

        $berjalan = null;

        foreach ($riwayat as $baris) {
            if ((string) $baris['status'] === 'berjalan') {
                $berjalan = $baris;

                break;
            }
        }

        $jumlahKomposisi = (int) db_connect()->table('kuis_soal')->where('kuis_id', $id)->countAllResults();
        $alasan          = $this->alasanTidakBisaMulai($kuis, $riwayat, $jumlahKomposisi);

        return $this->render('siswa/kuis/detail', [
            'pageTitle'      => (string) $kuis['judul'],
            'kuis'           => $kuis,
            'mapel'          => $this->namaMapel((int) $kuis['mapel_id']),
            'guru'           => $this->namaGuru((int) $kuis['guru_id']),
            'riwayat'        => $riwayat,
            'berjalan'       => $berjalan,
            'nilaiTertinggi' => $this->percobaan->nilaiTertinggi($id, $siswaId),
            'jumlahKomposisi' => $jumlahKomposisi,
            'alasan'         => $alasan,
            'bisaMulai'      => $alasan === null,
        ]);
    }

    /**
     * Memulai atau melanjutkan percobaan.
     */
    public function mulai(int $id): ResponseInterface
    {
        $profil = $this->profilSiswa();

        if ($profil === null) {
            return redirect()->to(route_to('siswa.dashboard'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $kuis = $this->kuis->find($id);

        if ($kuis === null || (int) $kuis['kelas_id'] !== (int) $profil['kelas_id']) {
            return redirect()->to(route_to('siswa.kuis'))->with('error', 'Kuis tidak tersedia untuk kelas Anda.');
        }

        // Validasi server: kuis yang ditutup tidak boleh dimulai kembali,
        // termasuk bila siswa mencoba mengakses URL mulai secara langsung.
        if ((string) $kuis['status'] !== 'dipublikasikan') {
            $pesan = (string) $kuis['status'] === 'selesai'
                ? 'Kuis ini sudah ditutup oleh guru.'
                : 'Kuis ini belum dipublikasikan.';

            return redirect()
                ->to(route_to('siswa.kuis.detail', $id))
                ->with('error', $pesan);
        }

        $hasil = $this->service->mulaiPercobaan($id, (int) $profil['id']);

        if (! $hasil['berhasil']) {
            return redirect()
                ->to(route_to('siswa.kuis.detail', $id))
                ->with('error', (string) $hasil['pesan']);
        }

        $percobaanId = (int) $hasil['id'];
        $siapkan     = $this->service->siapkanLembarJawaban($percobaanId);

        if (! $siapkan['berhasil']) {
            return redirect()
                ->to(route_to('siswa.kuis.detail', $id))
                ->with('error', (string) $siapkan['pesan']);
        }

        return redirect()
            ->to(route_to('siswa.kuis.kerjakan', $percobaanId))
            ->with('success', $hasil['lanjut'] ? 'Melanjutkan percobaan.' : 'Percobaan dimulai. Selamat mengerjakan!');
    }

    /**
     * Halaman pengerjaan kuis.
     */
    public function kerjakan(int $id): ResponseInterface|string
    {
        $profil = $this->profilSiswa();

        if ($profil === null) {
            return redirect()->to(route_to('siswa.dashboard'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $buka = $this->service->bukaPercobaan($id, (int) $profil['id']);

        if (! $buka['berhasil']) {
            return redirect()->to(route_to('siswa.kuis'))->with('error', (string) $buka['pesan']);
        }

        $percobaan = $buka['percobaan'];

        if ((string) $percobaan['status'] !== 'berjalan') {
            return redirect()->to(route_to('siswa.kuis.hasil', $id));
        }

        $siapkan = $this->service->siapkanLembarJawaban($id);

        if (! $siapkan['berhasil']) {
            return redirect()
                ->to(route_to('siswa.kuis.detail', (int) $percobaan['kuis_id']))
                ->with('error', (string) $siapkan['pesan']);
        }

        $data = $this->service->soalPercobaan($id, false);

        if ($data === null) {
            return redirect()->to(route_to('siswa.kuis'))->with('error', 'Soal kuis tidak tersedia.');
        }

        return $this->render('siswa/kuis/kerjakan', [
            'pageTitle'  => (string) $data['kuis']['judul'],
            'kuis'       => $data['kuis'],
            'percobaan'  => $data['percobaan'],
            'soal'       => $data['soal'],
            'sisaDetik'  => PercobaanModel::sisaDetik($data['percobaan']),
        ]);
    }

    /**
     * Menyimpan jawaban melalui Autosave (AJAX).
     */
    public function jawab(int $id): ResponseInterface
    {
        $profil = $this->profilSiswa();

        if ($profil === null) {
            return $this->responsJson(false, 'Data siswa tidak ditemukan.', 403);
        }

        $percobaan = $this->percobaan->find($id);

        if ($percobaan === null || (int) $percobaan['siswa_id'] !== (int) $profil['id']) {
            return $this->responsJson(false, 'Percobaan tidak ditemukan.', 404);
        }

        $hasil = $this->service->simpanJawaban($id, (int) $this->request->getPost('soal_id'), [
            'opsi_id'       => $this->request->getPost('opsi_id'),
            'jawaban_teks'  => $this->request->getPost('jawaban_teks'),
            'durasi_detik'  => (int) $this->request->getPost('durasi_detik'),
            'urutan_soal'   => (int) $this->request->getPost('urutan_soal'),
            'urutan_opsi'   => $this->request->getPost('urutan_opsi'),
        ]);

        return $this->responsJson(
            (bool) $hasil['berhasil'],
            (string) $hasil['pesan'],
            $hasil['berhasil'] ? 200 : 400,
            $hasil['nilai'] ?? null
        );
    }

    /**
     * Menyelesaikan percobaan.
     */
    public function selesai(int $id): ResponseInterface
    {
        $profil = $this->profilSiswa();

        if ($profil === null) {
            return redirect()->to(route_to('siswa.dashboard'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $percobaan = $this->percobaan->find($id);

        if ($percobaan === null || (int) $percobaan['siswa_id'] !== (int) $profil['id']) {
            return redirect()->to(route_to('siswa.kuis'))->with('error', 'Percobaan tidak ditemukan.');
        }

        if ((string) $percobaan['status'] === 'berjalan') {
            $this->service->selesaikanPercobaan($id, 'selesai');
        }

        return redirect()
            ->to(route_to('siswa.kuis.hasil', $id))
            ->with('success', 'Percobaan selesai. Terima kasih sudah mengerjakan!');
    }

    /**
     * Tampilan hasil percobaan siswa.
     */
    public function hasil(int $id): ResponseInterface|string
    {
        $profil = $this->profilSiswa();

        if ($profil === null) {
            return redirect()->to(route_to('siswa.dashboard'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $percobaan = $this->percobaan->find($id);

        if ($percobaan === null || (int) $percobaan['siswa_id'] !== (int) $profil['id']) {
            return redirect()->to(route_to('siswa.kuis'))->with('error', 'Percobaan tidak ditemukan.');
        }

        if ((string) $percobaan['status'] === 'berjalan') {
            $buka = $this->service->bukaPercobaan($id, (int) $profil['id']);

            if (! $buka['berhasil']) {
                return redirect()->to(route_to('siswa.kuis'))->with('error', (string) $buka['pesan']);
            }

            $percobaan = $buka['percobaan'];

            if ((string) $percobaan['status'] === 'berjalan') {
                return redirect()
                    ->to(route_to('siswa.kuis.kerjakan', $id))
                    ->with('error', 'Percobaan masih berjalan. Selesaikan terlebih dahulu.');
            }
        }

        $kuis = $this->kuis->find((int) $percobaan['kuis_id']);

        if ($kuis === null) {
            return redirect()->to(route_to('siswa.kuis'))->with('error', 'Kuis tidak ditemukan.');
        }

        $alasan = $this->alasanTertutup($kuis, $percobaan);

        if ($alasan !== null) {
            return $this->render('siswa/kuis/tertutup', [
                'pageTitle' => 'Hasil Belum Ditampilkan',
                'kuis'      => $kuis,
                'alasan'    => $alasan,
            ]);
        }

        $data = $this->service->soalPercobaan($id, true);

        if ($data === null) {
            return redirect()->to(route_to('siswa.kuis'))->with('error', 'Rincian hasil tidak tersedia.');
        }

        return $this->render('siswa/kuis/hasil', [
            'pageTitle'      => 'Hasil: ' . $kuis['judul'],
            'kuis'           => $kuis,
            'percobaan'      => $data['percobaan'],
            'soal'           => $data['soal'],
            'ringkasan'      => $this->perhitungan->hitung($id),
            'nilaiTertinggi' => $this->percobaan->nilaiTertinggi((int) $kuis['id'], (int) $profil['id']),
        ]);
    }

    /**
     * Melengkapi satu baris kuis dengan ringkasan percobaan siswa.
     *
     * @param array<string, mixed> $kuis
     *
     * @return array<string, mixed>
     */
    private function lengkapiRingkasan(array $kuis, int $siswaId): array
    {
        $kuisId = (int) $kuis['id'];

        $percobaan = $this->percobaan
            ->where('kuis_id', $kuisId)
            ->where('siswa_id', $siswaId)
            ->orderBy('nomor_percobaan', 'ASC')
            ->findAll();

        $berjalan = null;
        $selesai  = 0;
        $idHasil  = null;
        $percobaanSelesai = null;

        foreach ($percobaan as $baris) {
            if ((string) $baris['status'] === 'berjalan') {
                $berjalan = $baris;
            } elseif (in_array((string) $baris['status'], ['selesai', 'habis_waktu', 'dinilai', 'menunggu_penilaian'], true)) {
                $selesai++;
                $idHasil = (int) $baris['id'];
                $percobaanSelesai = $baris;
            }
        }

        $kuis['jumlah_percobaan'] = count($percobaan);
        $kuis['percobaan_berjalan'] = $berjalan;
        $kuis['percobaan_selesai'] = $selesai;
        $kuis['id_hasil'] = $idHasil;
        $kuis['aturan_hasil'] = (string) ($kuis['tampilkan_hasil'] ?? 'setelah');
        $kuis['hasil_boleh_dilihat'] = $percobaanSelesai !== null
            && $this->alasanTertutup($kuis, $percobaanSelesai) === null;
        $kuis['nilai_tertinggi'] = $this->percobaan->nilaiTertinggi($kuisId, $siswaId);
        $kuis['sisa_percobaan'] = max(0, (int) $kuis['batas_percobaan'] - count($percobaan));
        $kuis['alasan'] = $this->alasanTidakBisaMulai($kuis, $percobaan, null);

        return $kuis;
    }

    /**
     * Alasan kuis belum dapat dimulai, atau null bila dapat dimulai.
     *
     * @param array<string, mixed>       $kuis
     * @param list<array<string, mixed>> $riwayat
     */
    private function alasanTidakBisaMulai(array $kuis, array $riwayat, ?int $jumlahKomposisi): ?string
    {
        if ((string) $kuis['status'] === 'selesai') {
            return 'Kuis ini sudah ditutup oleh guru.';
        }

        if ((string) $kuis['status'] !== 'dipublikasikan') {
            return 'Kuis ini belum dipublikasikan.';
        }

        $sekarang = PercobaanModel::sekarang();

        if (! empty($kuis['tanggal_mulai']) && $sekarang < (string) $kuis['tanggal_mulai']) {
            return 'Kuis ini belum dimulai. Jadwal mulai: ' . date('d-m-Y H:i', strtotime((string) $kuis['tanggal_mulai'])) . '.';
        }

        if (! empty($kuis['tanggal_selesai']) && $sekarang > (string) $kuis['tanggal_selesai']) {
            return 'Kuis ini sudah berakhir pada ' . date('d-m-Y H:i', strtotime((string) $kuis['tanggal_selesai'])) . '.';
        }

        if ($jumlahKomposisi !== null && $jumlahKomposisi === 0) {
            return 'Kuis ini belum memiliki soal.';
        }

        foreach ($riwayat as $baris) {
            if ((string) $baris['status'] === 'berjalan') {
                return null;
            }
        }

        if (count($riwayat) >= (int) $kuis['batas_percobaan']) {
            return 'Batas percobaan untuk kuis ini telah tercapai.';
        }

        return null;
    }

    /**
     * Alasan hasil belum boleh ditampilkan, atau null bila boleh.
     *
     * @param array<string, mixed> $kuis
     * @param array<string, mixed> $percobaan
     */
    private function alasanTertutup(array $kuis, array $percobaan): ?string
    {
        $aturan = (string) ($kuis['tampilkan_hasil'] ?? 'setelah');

        if ($aturan === 'tidak') {
            return 'Guru tidak menampilkan rincian hasil untuk kuis ini. Silakan hubungi guru Anda untuk mengetahui hasilnya.';
        }

        if ($aturan === 'segera') {
            return null;
        }

        // Aturan "setelah": hasil tampil setelah kuis ditutup (status selesai)
        // atau setelah tanggal selesai terlewati.
        $sekarang = PercobaanModel::sekarang();

        if ((string) $kuis['status'] === 'selesai') {
            return null;
        }

        if (! empty($kuis['tanggal_selesai']) && $sekarang > (string) $kuis['tanggal_selesai']) {
            return null;
        }

        return 'Hasil akan ditampilkan setelah kuis ini ditutup oleh guru.';
    }

    /**
     * Profil siswa yang sedang login.
     *
     * @return array<string, mixed>|null
     */
    private function profilSiswa(): ?array
    {
        return $this->siswa->where('user_id', current_user_id())->first();
    }

    /**
     * Nama mata pelajaran.
     */
    private function namaMapel(int $id): string
    {
        $mapel = (new \App\Models\MataPelajaranModel())->find($id);

        return $mapel === null ? '' : (string) $mapel['nama'];
    }

    /**
     * Nama guru.
     */
    private function namaGuru(int $id): string
    {
        $guru = (new \App\Models\GuruModel())->find($id);

        return $guru === null ? '' : (string) $guru['nama_lengkap'];
    }

    /**
     * Respons JSON dengan token CSRF terbaru.
     *
     * @param array<string, mixed>|null $nilai
     */
    private function responsJson(bool $sukses, string $pesan, int $status = 200, ?array $nilai = null): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setJSON([
                'sukses'          => $sukses,
                'pesan'           => $pesan,
                'nilai'           => $nilai,
                'csrf_token_name' => csrf_token(),
                'csrf_hash'       => csrf_hash(),
            ]);
    }
}
