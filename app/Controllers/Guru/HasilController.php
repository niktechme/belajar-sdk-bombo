<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Models\GuruModel;
use App\Models\KuisModel;
use App\Models\PercobaanJawabanModel;
use App\Models\PercobaanModel;
use App\Models\SiswaModel;
use App\Services\PercobaanService;
use App\Services\PerhitunganNilaiService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul C: rekap hasil kuis dan penilaian esai oleh guru.
 *
 * Guru hanya dapat melihat percobaan pada kuis miliknya. Penilaian esai
 * dilakukan melalui `PercobaanService::nilaiJawabanEsai()` agar nilai
 * percobaan selalu dihitung ulang dengan aturan yang sama.
 */
class HasilController extends BaseController
{
    private KuisModel $kuis;
    private PercobaanModel $percobaan;
    private PercobaanJawabanModel $jawaban;
    private PercobaanService $service;
    private PerhitunganNilaiService $perhitungan;

    public function __construct()
    {
        $this->kuis        = new KuisModel();
        $this->percobaan   = new PercobaanModel();
        $this->jawaban     = new PercobaanJawabanModel();
        $this->service     = new PercobaanService();
        $this->perhitungan = new PerhitunganNilaiService();
    }

    /**
     * Daftar kuis beserta ringkasan hasil.
     */
    public function index(): ResponseInterface|string
    {
        $guruId = $this->guruId();

        $daftar = $this->kuis
            ->select('kuis.*, mata_pelajaran.nama AS mapel_nama, kelas.nama AS kelas_nama')
            ->join('mata_pelajaran', 'mata_pelajaran.id = kuis.mapel_id')
            ->join('kelas', 'kelas.id = kuis.kelas_id')
            ->where('kuis.guru_id', $guruId)
            ->orderBy('kuis.id', 'DESC')
            ->findAll();

        $db = db_connect();

        foreach ($daftar as &$baris) {
            $kuisId = (int) $baris['id'];

            $ringkasan = $db->table('percobaan')
                ->select('COUNT(*) AS jumlah, AVG(nilai) AS rata, MAX(nilai) AS tertinggi, MIN(nilai) AS terendah')
                ->where('kuis_id', $kuisId)
                ->whereIn('status', ['selesai', 'habis_waktu', 'dinilai', 'menunggu_penilaian'])
                ->get()
                ->getRowArray();

            $baris['jumlah_percobaan'] = (int) ($ringkasan['jumlah'] ?? 0);
            $baris['rata_rata']        = $ringkasan['rata'] === null ? null : (float) $ringkasan['rata'];
            $baris['nilai_tertinggi']  = $ringkasan['tertinggi'] === null ? null : (float) $ringkasan['tertinggi'];
            $baris['nilai_terendah']   = $ringkasan['terendah'] === null ? null : (float) $ringkasan['terendah'];
            $baris['menunggu_nilai']   = (int) $db->table('percobaan')
                ->where('kuis_id', $kuisId)
                ->where('status', 'menunggu_penilaian')
                ->countAllResults();
        }

        unset($baris);

        return $this->render('guru/hasil/index', [
            'pageTitle' => 'Hasil Kuis',
            'kuis'      => $daftar,
        ]);
    }

    /**
     * Daftar percobaan siswa pada sebuah kuis.
     */
    public function kuis(int $id): ResponseInterface|string
    {
        $kuis = $this->kuisMilikGuru($id);

        if ($kuis === null) {
            return redirect()->to(route_to('guru.hasil'))->with('error', 'Kuis tidak ditemukan.');
        }

        // Penutupan malas: percobaan yang sudah lewat waktu ikut ditutup.
        $this->service->tutupPercobaanTerlambat(null, $id);

        $daftar = $this->percobaan
            ->select('percobaan.*, siswa.nama_lengkap AS siswa_nama, siswa.nisn, kelas.nama AS kelas_nama')
            ->join('siswa', 'siswa.id = percobaan.siswa_id')
            ->join('kelas', 'kelas.id = siswa.kelas_id', 'left')
            ->where('percobaan.kuis_id', $id)
            ->orderBy('percobaan.id', 'DESC')
            ->findAll();

        $ringkasanEsai = $this->ringkasanEsai(array_map(
            static fn (array $baris): int => (int) $baris['id'],
            $daftar
        ));

        foreach ($daftar as &$baris) {
            $esai = $ringkasanEsai[(int) $baris['id']] ?? [
                'total_esai'         => 0,
                'esai_belum_dinilai' => 0,
                'esai_dinilai'       => 0,
            ];

            $baris['punya_esai']         = $esai['total_esai'] > 0;
            $baris['esai_belum_dinilai'] = $esai['esai_belum_dinilai'];
            $baris['esai_dinilai']       = $esai['esai_dinilai'];
            $baris['perlu_nilai']        = $esai['esai_belum_dinilai'] > 0
                || (string) $baris['status'] === 'menunggu_penilaian';
        }

        unset($baris);

        $kuisPunyaEsai = (int) db_connect()->table('kuis_soal')
            ->join('soal', 'soal.id = kuis_soal.soal_id')
            ->where('kuis_soal.kuis_id', $id)
            ->where('soal.jenis', 'esai')
            ->countAllResults() > 0;

        return $this->render('guru/hasil/kuis', [
            'pageTitle'     => 'Hasil Kuis: ' . $kuis['judul'],
            'kuis'          => $kuis,
            'percobaan'     => $daftar,
            'kuisPunyaEsai' => $kuisPunyaEsai,
        ]);
    }

    /**
     * Ringkasan jawaban esai untuk sekumpulan percobaan.
     *
     * @param list<int> $percobaanIds
     *
     * @return array<int, array{total_esai: int, esai_belum_dinilai: int, esai_dinilai: int}>
     */
    private function ringkasanEsai(array $percobaanIds): array
    {
        $ringkasan = [];

        if ($percobaanIds === []) {
            return $ringkasan;
        }

        $jawaban = db_connect()->table('percobaan_jawaban')
            ->select('percobaan_jawaban.percobaan_id, percobaan_jawaban.dinilai_oleh, soal.jenis')
            ->join('soal', 'soal.id = percobaan_jawaban.soal_id')
            ->whereIn('percobaan_jawaban.percobaan_id', $percobaanIds)
            ->get()
            ->getResultArray();

        foreach ($jawaban as $baris) {
            $percobaanId = (int) $baris['percobaan_id'];

            if (! isset($ringkasan[$percobaanId])) {
                $ringkasan[$percobaanId] = [
                    'total_esai'         => 0,
                    'esai_belum_dinilai' => 0,
                    'esai_dinilai'       => 0,
                ];
            }

            if ((string) $baris['jenis'] !== 'esai') {
                continue;
            }

            $ringkasan[$percobaanId]['total_esai']++;

            if ($baris['dinilai_oleh'] === null) {
                $ringkasan[$percobaanId]['esai_belum_dinilai']++;
            } else {
                $ringkasan[$percobaanId]['esai_dinilai']++;
            }
        }

        return $ringkasan;
    }

    /**
     * Rincian satu percobaan dan formulir penilaian esai.
     */
    public function percobaan(int $id): ResponseInterface|string
    {
        $percobaan = $this->percobaan->find($id);

        if ($percobaan === null) {
            return redirect()->to(route_to('guru.hasil'))->with('error', 'Percobaan tidak ditemukan.');
        }

        $kuis = $this->kuisMilikGuru((int) $percobaan['kuis_id']);

        if ($kuis === null) {
            return redirect()->to(route_to('guru.hasil'))->with('error', 'Percobaan tidak ditemukan.');
        }

        $data = $this->service->soalPercobaan($id, true);

        if ($data === null) {
            return redirect()->to(route_to('guru.hasil'))->with('error', 'Rincian percobaan tidak tersedia.');
        }

        $siswa = (new SiswaModel())->find((int) $percobaan['siswa_id']);

        return $this->render('guru/hasil/percobaan', [
            'pageTitle'   => 'Rincian Percobaan',
            'kuis'        => $kuis,
            'percobaan'   => $data['percobaan'],
            'siswa'       => $siswa,
            'soal'        => $data['soal'],
            'ringkasan'   => $this->perhitungan->hitung($id),
        ]);
    }

    /**
     * Menyimpan penilaian guru atas satu jawaban esai.
     */
    public function nilai(int $percobaanId, int $jawabanId): ResponseInterface
    {
        $percobaan = $this->percobaan->find($percobaanId);

        if ($percobaan === null) {
            return redirect()->to(route_to('guru.hasil'))->with('error', 'Percobaan tidak ditemukan.');
        }

        if ($this->kuisMilikGuru((int) $percobaan['kuis_id']) === null) {
            return redirect()->to(route_to('guru.hasil'))->with('error', 'Percobaan tidak ditemukan.');
        }

        $jawaban = $this->jawaban->find($jawabanId);

        if ($jawaban === null || (int) $jawaban['percobaan_id'] !== $percobaanId) {
            return redirect()
                ->to(route_to('guru.hasil.percobaan', $percobaanId))
                ->with('error', 'Jawaban tidak ditemukan pada percobaan ini.');
        }

        $hasil = $this->service->nilaiJawabanEsai($jawabanId, [
            'skor'         => (float) $this->request->getPost('skor'),
            'catatan_guru' => trim((string) $this->request->getPost('catatan_guru')),
        ], (int) current_user_id());

        if (! $hasil['berhasil']) {
            return redirect()
                ->to(route_to('guru.hasil.percobaan', $percobaanId))
                ->with('error', $this->gabungPesan($hasil));
        }

        return redirect()
            ->to(route_to('guru.hasil.percobaan', $percobaanId))
            ->with('success', 'Penilaian esai berhasil disimpan.');
    }

    /**
     * Kuis milik guru yang sedang login.
     *
     * @return array<string, mixed>|null
     */
    private function kuisMilikGuru(int $id): ?array
    {
        $kuis = $this->kuis->find($id);

        if ($kuis === null || (int) $kuis['guru_id'] !== $this->guruId()) {
            return null;
        }

        return $kuis;
    }

    /**
     * Id profil guru yang sedang login.
     */
    private function guruId(): int
    {
        $guru = (new GuruModel())->where('user_id', current_user_id())->first();

        return $guru === null ? 0 : (int) $guru['id'];
    }

    /**
     * Menggabungkan pesan hasil layanan dengan daftar galat.
     *
     * @param array<string, mixed> $hasil
     */
    private function gabungPesan(array $hasil): string
    {
        $pesan = (string) ($hasil['pesan'] ?? 'Data belum benar.');
        $galat = $hasil['galat'] ?? [];

        if (is_array($galat) && $galat !== []) {
            $pesan .= ' ' . implode(' ', $galat);
        }

        return $pesan;
    }
}
