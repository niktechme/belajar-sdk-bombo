<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Models\GuruModel;
use App\Models\MateriModel;
use App\Models\SoalKunciModel;
use App\Models\SoalModel;
use App\Models\SoalOpsiModel;
use App\Services\PengampuService;
use App\Services\SoalService;
use App\Services\UnggahService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Modul C: bank soal milik guru.
 *
 * Seluruh penulisan ke tabel `soal`, `soal_opsi`, dan `soal_kunci`
 * dilakukan melalui `App\Services\SoalService`. Controller hanya
 * memvalidasi masukan, memeriksa hak pengampu, dan menangani unggahan gambar.
 */
class SoalController extends BaseController
{
    private SoalModel $model;
    private SoalOpsiModel $opsi;
    private SoalKunciModel $kunci;
    private SoalService $service;
    private PengampuService $pengampu;
    private UnggahService $unggah;

    public function __construct()
    {
        $this->model    = new SoalModel();
        $this->opsi     = new SoalOpsiModel();
        $this->kunci    = new SoalKunciModel();
        $this->service  = new SoalService();
        $this->pengampu = new PengampuService();
        $this->unggah   = new UnggahService();
    }

    /**
     * Daftar soal milik guru.
     */
    public function index(): ResponseInterface|string
    {
        $guruId   = $this->guruId();
        $pengampu = $this->pengampu->mapelKelasGuru($guruId);

        $filter = [
            'mapel_id' => (int) $this->request->getGet('mapel_id'),
            'kelas_id' => (int) $this->request->getGet('kelas_id'),
            'jenis'    => (string) $this->request->getGet('jenis'),
        ];

        $builder = $this->model
            ->select('soal.*, mata_pelajaran.nama AS mapel_nama, kelas.nama AS kelas_nama')
            ->join('mata_pelajaran', 'mata_pelajaran.id = soal.mapel_id')
            ->join('kelas', 'kelas.id = soal.kelas_id', 'left')
            ->where('soal.guru_id', $guruId);

        $idsMapel = array_values(array_unique(array_column($pengampu, 'mapel_id')));

        if ($idsMapel !== []) {
            $builder->whereIn('soal.mapel_id', $idsMapel);
        } else {
            $builder->where('soal.id', 0);
        }

        if ($filter['mapel_id'] > 0) {
            $builder->where('soal.mapel_id', $filter['mapel_id']);
        }

        if ($filter['kelas_id'] > 0) {
            $builder->where('soal.kelas_id', $filter['kelas_id']);
        }

        if (in_array($filter['jenis'], SoalModel::tipeSoal(), true)) {
            $builder->where('soal.jenis', $filter['jenis']);
        }

        $soal = $builder->orderBy('soal.id', 'DESC')->findAll();

        foreach ($soal as &$baris) {
            $pemakai = $this->model->kuisPemakai((int) $baris['id']);

            $baris['terkunci']    = $this->model->terkunci((int) $baris['id']);
            $baris['jumlah_kuis'] = count($pemakai);
            $baris['daftar_kuis'] = implode(', ', array_column($pemakai, 'kuis_judul'));
        }

        unset($baris);

        return $this->render('guru/soal/index', [
            'pageTitle' => 'Bank Soal',
            'soal'      => $soal,
            'pengampu'  => $pengampu,
            'filter'    => $filter,
            'tipeSoal'  => SoalModel::tipeSoal(),
        ]);
    }

    /**
     * Formulir tambah soal.
     */
    public function create(): ResponseInterface|string
    {
        $pengampu = $this->pengampu->mapelKelasGuru($this->guruId());

        if ($pengampu === []) {
            return redirect()
                ->to(route_to('guru.soal'))
                ->with('error', 'Anda belum ditunjuk sebagai pengampu mata pelajaran. Hubungi administrator.');
        }

        return $this->render('guru/soal/form', [
            'pageTitle' => 'Tambah Soal',
            'soal'      => null,
            'opsi'      => [],
            'kunci'     => [],
            'pengampu'  => $pengampu,
            'materi'    => $this->daftarMateri(),
            'terkunci'  => false,
            'nilaiAwal' => $this->awalanSoalBaru(),
        ]);
    }

    /**
     * Menyimpan soal baru.
     */
    public function save(): ResponseInterface
    {
        $guruId = $this->guruId();
        $data   = $this->ambilData($guruId);
        $jenis  = (string) $data['jenis'];
        $opsi   = $this->ambilOpsi($jenis);
        $kunci  = $this->ambilKunci();

        if (! $this->validateData($data, $this->model->rules())) {
            return redirect()
                ->to(route_to('guru.soal.create'))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        $pesanPengampu = $this->periksaPengampu($data);

        if ($pesanPengampu !== null) {
            return redirect()
                ->to(route_to('guru.soal.create'))
                ->withInput()
                ->with('error', $pesanPengampu);
        }

        $gambarBaru = null;

        try {
            $gambarBaru = $this->unggah->simpanGambarSoal($this->request->getFile('gambar'));
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route_to('guru.soal.create'))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $data['gambar'] = $gambarBaru;
        $data['is_demo'] = 0;

        $hasil = $this->service->simpanSoal($data, $opsi, $kunci);

        if (! $hasil['berhasil']) {
            if ($gambarBaru !== null) {
                $this->unggah->hapusBerkasLama($gambarBaru, UnggahService::FOLDER_SOAL);
            }

            return redirect()
                ->to(route_to('guru.soal.create'))
                ->withInput()
                ->with('error', $this->gabungPesan($hasil));
        }

        if ((string) $this->request->getPost('aksi') === 'simpan_tambah') {
            $tujuan = route_to('guru.soal.create') . '?' . http_build_query([
                'mapel_id'          => $data['mapel_id'],
                'kelas_id'          => $data['kelas_id'],
                'materi_id'         => $data['materi_id'] ?? '',
                'jenis'             => $data['jenis'],
                'tingkat_kesukaran' => $data['tingkat_kesukaran'],
                'bobot'             => $data['bobot'],
            ]);

            return redirect()
                ->to($tujuan)
                ->with('success', 'Soal berhasil disimpan. Silakan tambah soal berikutnya.');
        }

        return redirect()
            ->to(route_to('guru.soal'))
            ->with('success', 'Soal berhasil disimpan.');
    }

    /**
     * Formulir ubah soal.
     */
    public function edit(int $id): ResponseInterface|string
    {
        $soal = $this->soalMilikGuru($id);

        if ($soal === null) {
            return redirect()->to(route_to('guru.soal'))->with('error', 'Soal tidak ditemukan.');
        }

        return $this->render('guru/soal/form', [
            'pageTitle' => 'Ubah Soal',
            'soal'      => $soal,
            'opsi'      => $this->opsi->opsiBySoal($id),
            'kunci'     => $this->kunci->kunciBySoal($id),
            'pengampu'  => $this->pengampu->mapelKelasGuru($this->guruId()),
            'materi'    => $this->daftarMateri(),
            'terkunci'  => $this->service->soalTerkunci($id),
        ]);
    }

    /**
     * Menyimpan perubahan soal.
     */
    public function update(int $id): ResponseInterface
    {
        $soal = $this->soalMilikGuru($id);

        if ($soal === null) {
            return redirect()->to(route_to('guru.soal'))->with('error', 'Soal tidak ditemukan.');
        }

        $guruId = $this->guruId();
        $data   = $this->ambilData($guruId);
        $jenis  = (string) $data['jenis'];
        $opsi   = $this->ambilOpsi($jenis);
        $kunci  = $this->ambilKunci();

        if (! $this->validateData($data, $this->model->rules($id))) {
            return redirect()
                ->to(route_to('guru.soal.edit', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        $pesanPengampu = $this->periksaPengampu($data);

        if ($pesanPengampu !== null) {
            return redirect()
                ->to(route_to('guru.soal.edit', $id))
                ->withInput()
                ->with('error', $pesanPengampu);
        }

        $gambarBaru = null;

        try {
            $gambarBaru = $this->unggah->simpanGambarSoal($this->request->getFile('gambar'));
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route_to('guru.soal.edit', $id))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $data['gambar'] = $gambarBaru ?? $soal['gambar'];

        $hasil = $this->service->simpanSoal($data, $opsi, $kunci, $id);

        if (! $hasil['berhasil']) {
            if ($gambarBaru !== null) {
                $this->unggah->hapusBerkasLama($gambarBaru, UnggahService::FOLDER_SOAL);
            }

            return redirect()
                ->to(route_to('guru.soal.edit', $id))
                ->withInput()
                ->with('error', $this->gabungPesan($hasil));
        }

        if ($gambarBaru !== null) {
            $this->unggah->hapusBerkasLama($soal['gambar'], UnggahService::FOLDER_SOAL);
        }

        return redirect()
            ->to(route_to('guru.soal'))
            ->with('success', 'Soal berhasil diperbarui.');
    }

    /**
     * Menghapus soal.
     */
    public function delete(int $id): ResponseInterface
    {
        $soal = $this->soalMilikGuru($id);

        if ($soal === null) {
            return redirect()->to(route_to('guru.soal'))->with('error', 'Soal tidak ditemukan.');
        }

        $hasil = $this->service->hapusSoal($id);

        if (! $hasil['berhasil']) {
            return redirect()->to(route_to('guru.soal'))->with('error', $this->gabungPesan($hasil));
        }

        $this->unggah->hapusBerkasLama($soal['gambar'], UnggahService::FOLDER_SOAL);

        return redirect()->to(route_to('guru.soal'))->with('success', 'Soal berhasil dihapus.');
    }

    /**
     * Nilai awal formulir tambah soal setelah "Simpan & Tambah Lagi".
     *
     * Hanya nilai yang masih sah dan berada pada pengampu guru yang dipakai,
     * sehingga parameter URL tidak dapat mengisi pilihan di luar hak akses.
     *
     * @return array<string, string>
     */
    private function awalanSoalBaru(): array
    {
        $guruId = $this->guruId();

        $awalan = [
            'mapel_id'          => '',
            'kelas_id'          => '',
            'materi_id'         => '',
            'jenis'             => 'pilihan_ganda',
            'tingkat_kesukaran' => '1',
            'bobot'             => '1',
        ];

        $jenis = (string) $this->request->getGet('jenis');

        if (in_array($jenis, SoalModel::tipeSoal(), true)) {
            $awalan['jenis'] = $jenis;
        }

        $tingkat = (string) $this->request->getGet('tingkat_kesukaran');

        if (in_array($tingkat, ['1', '2', '3'], true)) {
            $awalan['tingkat_kesukaran'] = $tingkat;
        }

        $bobot = $this->request->getGet('bobot');

        if (is_numeric($bobot) && (float) $bobot >= 0 && (float) $bobot <= 100) {
            $awalan['bobot'] = (string) (float) $bobot;
        }

        $mapelId  = (int) $this->request->getGet('mapel_id');
        $kelasId  = (int) $this->request->getGet('kelas_id');
        $materiId = (int) $this->request->getGet('materi_id');

        if ($mapelId <= 0 || $kelasId <= 0 || ! $this->pengampu->diajar($guruId, $mapelId, $kelasId)) {
            return $awalan;
        }

        $awalan['mapel_id'] = (string) $mapelId;
        $awalan['kelas_id'] = (string) $kelasId;

        if ($materiId > 0) {
            $materi = (new MateriModel())->find($materiId);

            if (
                $materi !== null
                && (int) $materi['guru_id'] === $guruId
                && (int) $materi['mapel_id'] === $mapelId
                && (int) $materi['kelas_id'] === $kelasId
            ) {
                $awalan['materi_id'] = (string) $materiId;
            }
        }

        return $awalan;
    }

    /**
     * Mengambil data soal dari formulir.
     *
     * @return array<string, mixed>
     */
    private function ambilData(int $guruId): array
    {
        return [
            'mapel_id'          => (int) $this->request->getPost('mapel_id'),
            'kelas_id'          => (int) $this->request->getPost('kelas_id'),
            'materi_id'         => (int) $this->request->getPost('materi_id') ?: null,
            'guru_id'           => $guruId,
            'jenis'             => (string) $this->request->getPost('jenis'),
            'pertanyaan'        => trim((string) $this->request->getPost('pertanyaan')),
            'pembahasan'        => trim((string) $this->request->getPost('pembahasan')),
            'tingkat_kesukaran' => (int) $this->request->getPost('tingkat_kesukaran'),
            'bobot'             => (float) $this->request->getPost('bobot'),
        ];
    }

    /**
     * Menyusun opsi jawaban dari formulir.
     *
     * @return list<array<string, mixed>>
     */
    private function ambilOpsi(string $jenis): array
    {
        if ($jenis === 'benar_salah') {
            $kunci = (string) $this->request->getPost('kunci_opsi');

            return [
                ['label' => 'A', 'isi' => 'Benar', 'is_kunci' => $kunci === 'A' ? 1 : 0, 'urutan' => 1],
                ['label' => 'B', 'isi' => 'Salah', 'is_kunci' => $kunci === 'B' ? 1 : 0, 'urutan' => 2],
            ];
        }

        if ($jenis !== 'pilihan_ganda') {
            return [];
        }

        $isi   = $this->request->getPost('opsi');
        $kunci = (string) $this->request->getPost('kunci_opsi');
        $hasil = [];
        $urutan = 1;

        foreach (['A', 'B', 'C', 'D'] as $label) {
            $teks = trim((string) (is_array($isi) ? ($isi[$label] ?? '') : ''));

            if ($teks === '') {
                continue;
            }

            $hasil[] = [
                'label'    => $label,
                'isi'      => $teks,
                'is_kunci' => $kunci === $label ? 1 : 0,
                'urutan'   => $urutan,
            ];

            $urutan++;
        }

        return $hasil;
    }

    /**
     * Menyusun kunci jawaban isian dari formulir.
     *
     * @return list<string>
     */
    private function ambilKunci(): array
    {
        $kunci = $this->request->getPost('kunci');

        if (! is_array($kunci)) {
            $kunci = [$kunci];
        }

        $hasil = [];

        foreach ($kunci as $baris) {
            $teks = trim((string) $baris);

            if ($teks !== '') {
                $hasil[] = $teks;
            }
        }

        return $hasil;
    }

    /**
     * Memeriksa pengampu dan keterkaitan materi.
     */
    private function periksaPengampu(array $data): ?string
    {
        $guruId  = (int) ($data['guru_id'] ?? 0);
        $mapelId = (int) ($data['mapel_id'] ?? 0);
        $kelasId = (int) ($data['kelas_id'] ?? 0);
        $materiId = (int) ($data['materi_id'] ?? 0);

        if ($kelasId <= 0) {
            return 'Kelas wajib dipilih.';
        }

        if (! $this->pengampu->diajar($guruId, $mapelId, $kelasId)) {
            return 'Mata pelajaran dan kelas tersebut tidak berada pada pengampu Anda.';
        }

        if ($materiId > 0) {
            $materi = (new MateriModel())->find($materiId);

            if (
                $materi === null
                || (int) $materi['mapel_id'] !== $mapelId
                || (int) $materi['kelas_id'] !== $kelasId
            ) {
                return 'Materi yang dipilih tidak sesuai dengan mata pelajaran dan kelas soal.';
            }
        }

        return null;
    }

    /**
     * Soal milik guru yang sedang login.
     *
     * @return array<string, mixed>|null
     */
    private function soalMilikGuru(int $id): ?array
    {
        $soal = $this->model->find($id);

        if ($soal === null || (int) $soal['guru_id'] !== $this->guruId()) {
            return null;
        }

        return $soal;
    }

    /**
     * Daftar materi milik guru untuk pilihan pada formulir.
     *
     * @return list<array<string, mixed>>
     */
    private function daftarMateri(): array
    {
        return (new MateriModel())
            ->where('guru_id', $this->guruId())
            ->orderBy('mapel_id', 'ASC')
            ->orderBy('kelas_id', 'ASC')
            ->orderBy('judul', 'ASC')
            ->findAll();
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
        $pesan = (string) ($hasil['pesan'] ?? 'Data soal belum benar.');
        $galat = $hasil['galat'] ?? [];

        if (is_array($galat) && $galat !== []) {
            $pesan .= ' ' . implode(' ', $galat);
        }

        return $pesan;
    }
}
