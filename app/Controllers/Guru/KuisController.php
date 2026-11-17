<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Models\GuruModel;
use App\Models\KuisModel;
use App\Models\KuisSoalModel;
use App\Models\MateriModel;
use App\Models\SoalModel;
use App\Models\TahunAjaranModel;
use App\Services\PengampuService;
use App\Services\SoalService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul C: pengelolaan kuis dan asesmen oleh guru.
 *
 * Guru hanya dapat mengelola kuis pada mata pelajaran dan kelas yang
 * diampunya. Seluruh penulisan komposisi soal (`kuis_soal`) dilakukan
 * melalui `App\Services\SoalService`.
 *
 * ATURAN PENTING:
 * - Kuis yang sudah memiliki percobaan siswa tidak boleh diubah mapel,
 *   kelas, jenis, maupun pasangannya.
 * - Komposisi soal tidak dapat diubah setelah kuis memiliki percobaan.
 * - Kuis hanya dapat dipublikasikan bila sudah memiliki soal dan aturan
 *   pasangan pre-test/post-test terpenuhi.
 */
class KuisController extends BaseController
{
    private KuisModel $model;
    private KuisSoalModel $kuisSoal;
    private SoalModel $soal;
    private SoalService $service;
    private PengampuService $pengampu;
    private TahunAjaranModel $tahunAjaran;

    public function __construct()
    {
        $this->model       = new KuisModel();
        $this->kuisSoal    = new KuisSoalModel();
        $this->soal        = new SoalModel();
        $this->service     = new SoalService();
        $this->pengampu    = new PengampuService();
        $this->tahunAjaran = new TahunAjaranModel();
    }

    /**
     * Daftar kuis milik guru.
     */
    public function index(): ResponseInterface|string
    {
        $guruId   = $this->guruId();
        $pengampu = $this->pengampu->mapelKelasGuru($guruId);

        $filter = [
            'mapel_id' => (int) $this->request->getGet('mapel_id'),
            'kelas_id' => (int) $this->request->getGet('kelas_id'),
            'jenis'    => (string) $this->request->getGet('jenis'),
            'status'   => (string) $this->request->getGet('status'),
        ];

        $builder = $this->model
            ->select('kuis.*, mata_pelajaran.nama AS mapel_nama, kelas.nama AS kelas_nama, '
                . 'tahun_ajaran.tahun AS tahun, tahun_ajaran.semester AS semester, guru.nama_lengkap AS guru_nama')
            ->join('mata_pelajaran', 'mata_pelajaran.id = kuis.mapel_id')
            ->join('kelas', 'kelas.id = kuis.kelas_id')
            ->join('tahun_ajaran', 'tahun_ajaran.id = kuis.tahun_ajaran_id')
            ->join('guru', 'guru.id = kuis.guru_id')
            ->where('kuis.guru_id', $guruId);

        $idsMapel = array_values(array_unique(array_column($pengampu, 'mapel_id')));

        if ($idsMapel !== []) {
            $builder->whereIn('kuis.mapel_id', $idsMapel);
        } else {
            $builder->where('kuis.id', 0);
        }

        if ($filter['mapel_id'] > 0) {
            $builder->where('kuis.mapel_id', $filter['mapel_id']);
        }

        if ($filter['kelas_id'] > 0) {
            $builder->where('kuis.kelas_id', $filter['kelas_id']);
        }

        if (in_array($filter['jenis'], ['latihan', 'pre_test', 'post_test'], true)) {
            $builder->where('kuis.jenis', $filter['jenis']);
        }

        if (in_array($filter['status'], ['draft', 'dipublikasikan', 'selesai'], true)) {
            $builder->where('kuis.status', $filter['status']);
        }

        $daftar = $builder->orderBy('kuis.id', 'DESC')->findAll();
        $db     = db_connect();

        foreach ($daftar as &$baris) {
            $kuisId = (int) $baris['id'];

            $baris['jumlah_komposisi'] = (int) $db->table('kuis_soal')
                ->where('kuis_id', $kuisId)
                ->countAllResults();
            $baris['jumlah_percobaan'] = (int) $db->table('percobaan')
                ->where('kuis_id', $kuisId)
                ->countAllResults();
            $baris['terkunci'] = $baris['jumlah_percobaan'] > 0;
        }

        unset($baris);

        return $this->render('guru/kuis/index', [
            'pageTitle' => 'Kuis dan Asesmen',
            'kuis'      => $daftar,
            'pengampu'  => $pengampu,
            'filter'    => $filter,
        ]);
    }

    /**
     * Formulir tambah kuis.
     */
    public function create(): ResponseInterface|string
    {
        $guruId   = $this->guruId();
        $pengampu = $this->pengampu->mapelKelasGuru($guruId);

        if ($pengampu === []) {
            return redirect()
                ->to(route_to('guru.kuis'))
                ->with('error', 'Anda belum ditunjuk sebagai pengampu mata pelajaran. Hubungi administrator.');
        }

        return $this->render('guru/kuis/form', [
            'pageTitle'    => 'Tambah Kuis',
            'kuis'         => null,
            'pengampu'     => $pengampu,
            'materi'       => $this->daftarMateri($guruId),
            'tahunAjaran'  => $this->daftarTahunAjaran(),
            'pasangan'     => $this->daftarPasangan($guruId),
        ]);
    }

    /**
     * Menyimpan kuis baru.
     */
    public function save(): ResponseInterface
    {
        $guruId = $this->guruId();
        $data   = $this->ambilData($guruId);

        if (! $this->validateData($data, $this->model->rules())) {
            return redirect()
                ->to(route_to('guru.kuis.create'))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        $galat = $this->periksaKeterkaitan($data);

        if ($galat !== null) {
            return redirect()
                ->to(route_to('guru.kuis.create'))
                ->withInput()
                ->with('error', $galat);
        }

        $data['is_demo'] = 0;

        $this->model->insert($data);

        $kuisId = (int) $this->model->insertID();

        return redirect()
            ->to(route_to('guru.kuis.soal', $kuisId))
            ->with('success', 'Kuis berhasil disimpan. Tambahkan soal untuk kuis ini.');
    }

    /**
     * Formulir ubah kuis.
     */
    public function edit(int $id): ResponseInterface|string
    {
        $kuis = $this->kuisMilikGuru($id);

        if ($kuis === null) {
            return redirect()->to(route_to('guru.kuis'))->with('error', 'Kuis tidak ditemukan.');
        }

        return $this->render('guru/kuis/form', [
            'pageTitle'   => 'Ubah Kuis',
            'kuis'        => $kuis,
            'pengampu'    => $this->pengampu->mapelKelasGuru($this->guruId()),
            'materi'      => $this->daftarMateri($this->guruId()),
            'tahunAjaran' => $this->daftarTahunAjaran(),
            'pasangan'    => $this->daftarPasangan($this->guruId(), $id),
        ]);
    }

    /**
     * Menyimpan perubahan kuis.
     */
    public function update(int $id): ResponseInterface
    {
        $kuis = $this->kuisMilikGuru($id);

        if ($kuis === null) {
            return redirect()->to(route_to('guru.kuis'))->with('error', 'Kuis tidak ditemukan.');
        }

        $data = $this->ambilData($this->guruId());

        if (! $this->validateData($data, $this->model->rules($id))) {
            return redirect()
                ->to(route_to('guru.kuis.edit', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        // Kuis yang sudah dikerjakan siswa tidak boleh dipindah mapel/kelas,
        // diubah jenis, atau diganti pasangannya.
        if ($this->model->terkunci($id)) {
            $berubah = (int) $kuis['mapel_id'] !== (int) $data['mapel_id']
                || (int) $kuis['kelas_id'] !== (int) $data['kelas_id']
                || (string) $kuis['jenis'] !== (string) $data['jenis']
                || (int) ($kuis['pasangan_id'] ?? 0) !== (int) ($data['pasangan_id'] ?? 0);

            if ($berubah) {
                return redirect()
                    ->to(route_to('guru.kuis.edit', $id))
                    ->withInput()
                    ->with('error', 'Mapel, kelas, jenis, dan pasangan kuis tidak dapat diubah karena kuis ini sudah memiliki percobaan siswa.');
            }
        }

        $galat = $this->periksaKeterkaitan($data);

        if ($galat !== null) {
            return redirect()
                ->to(route_to('guru.kuis.edit', $id))
                ->withInput()
                ->with('error', $galat);
        }

        $this->model->update($id, $data);

        return redirect()
            ->to(route_to('guru.kuis'))
            ->with('success', 'Kuis berhasil diperbarui.');
    }

    /**
     * Menghapus kuis yang belum pernah dikerjakan.
     */
    public function delete(int $id): ResponseInterface
    {
        $kuis = $this->kuisMilikGuru($id);

        if ($kuis === null) {
            return redirect()->to(route_to('guru.kuis'))->with('error', 'Kuis tidak ditemukan.');
        }

        if ($this->model->terkunci($id)) {
            return redirect()
                ->to(route_to('guru.kuis'))
                ->with('error', 'Kuis tidak dapat dihapus karena sudah memiliki percobaan siswa.');
        }

        $this->model->delete($id);

        return redirect()->to(route_to('guru.kuis'))->with('success', 'Kuis berhasil dihapus.');
    }

    /**
     * Mengubah status kuis (draft, dipublikasikan, atau selesai).
     */
    public function ubahStatus(int $id): ResponseInterface
    {
        $kuis = $this->kuisMilikGuru($id);

        if ($kuis === null) {
            return redirect()->to(route_to('guru.kuis'))->with('error', 'Kuis tidak ditemukan.');
        }

        $diminta = (string) $this->request->getPost('status');
        $status  = in_array($diminta, ['draft', 'dipublikasikan', 'selesai'], true)
            ? $diminta
            : ($kuis['status'] === 'dipublikasikan' ? 'draft' : 'dipublikasikan');

        if ($status === 'dipublikasikan') {
            $jumlahSoal = (int) $this->kuisSoal->where('kuis_id', $id)->countAllResults();

            if ($jumlahSoal === 0) {
                return redirect()
                    ->to(route_to('guru.kuis.soal', $id))
                    ->with('error', 'Kuis belum memiliki soal sehingga belum dapat dipublikasikan.');
            }

            if ((int) $kuis['jumlah_soal'] > 0 && (int) $kuis['jumlah_soal'] > $jumlahSoal) {
                return redirect()
                    ->to(route_to('guru.kuis.soal', $id))
                    ->with('error', 'Jumlah soal yang diambil (' . $kuis['jumlah_soal'] . ') melebihi jumlah soal pada komposisi (' . $jumlahSoal . ').');
            }

            $galatPasangan = $this->model->validasiPasangan($kuis, $id);

            if ($galatPasangan !== []) {
                return redirect()
                    ->to(route_to('guru.kuis.edit', $id))
                    ->with('error', implode(' ', $galatPasangan));
            }
        }

        $this->model->update($id, ['status' => $status]);

        $label = [
            'draft'          => 'draft',
            'dipublikasikan' => 'dipublikasikan',
            'selesai'        => 'selesai',
        ][$status];

        return redirect()
            ->to(route_to('guru.kuis'))
            ->with('success', 'Status kuis berhasil diubah menjadi ' . $label . '.');
    }

    /**
     * Halaman komposisi soal kuis.
     */
    public function soal(int $id): ResponseInterface|string
    {
        $kuis = $this->kuisMilikGuru($id);

        if ($kuis === null) {
            return redirect()->to(route_to('guru.kuis'))->with('error', 'Kuis tidak ditemukan.');
        }

        $komposisi = $this->komposisi($id);
        $terpakai  = array_map(static fn (array $baris): int => (int) $baris['soal_id'], $komposisi);

        $builder = $this->soal
            ->select('soal.*, materi.judul AS materi_judul')
            ->join('materi', 'materi.id = soal.materi_id', 'left')
            ->where('soal.guru_id', $this->guruId())
            ->where('soal.mapel_id', (int) $kuis['mapel_id'])
            ->where('soal.kelas_id', (int) $kuis['kelas_id']);

        if ($terpakai !== []) {
            $builder->whereNotIn('soal.id', $terpakai);
        }

        $tersedia = $builder->orderBy('soal.id', 'DESC')->findAll();

        $totalSkor = 0.0;

        foreach ($komposisi as $baris) {
            $totalSkor += (float) $baris['skor'];
        }

        return $this->render('guru/kuis/soal', [
            'pageTitle'  => 'Komposisi Soal Kuis',
            'kuis'       => $kuis,
            'komposisi'  => $komposisi,
            'tersedia'   => $tersedia,
            'totalSkor'  => $totalSkor,
            'terkunci'   => $this->model->terkunci($id),
            'pengampu'   => $this->pengampu->mapelKelasGuru($this->guruId()),
        ]);
    }

    /**
     * Menambahkan satu atau beberapa soal ke kuis.
     */
    public function tambahSoal(int $id): ResponseInterface
    {
        $kuis = $this->kuisMilikGuru($id);

        if ($kuis === null) {
            return redirect()->to(route_to('guru.kuis'))->with('error', 'Kuis tidak ditemukan.');
        }

        if ($this->model->terkunci($id)) {
            return redirect()
                ->to(route_to('guru.kuis.soal', $id))
                ->with('error', 'Komposisi soal tidak dapat diubah karena kuis ini sudah memiliki percobaan siswa.');
        }

        $diminta = $this->request->getPost('soal_id');
        $diminta = is_array($diminta) ? $diminta : [$diminta];
        $skor    = $this->request->getPost('skor');
        $skor    = is_array($skor) ? $skor : [];

        $berhasil = 0;
        $galat    = [];

        foreach ($diminta as $soalId) {
            $soalId = (int) $soalId;

            if ($soalId <= 0) {
                continue;
            }

            $soal = $this->soal->find($soalId);

            if (
                $soal === null
                || (int) $soal['guru_id'] !== $this->guruId()
                || (int) $soal['mapel_id'] !== (int) $kuis['mapel_id']
                || (int) $soal['kelas_id'] !== (int) $kuis['kelas_id']
            ) {
                $galat[] = 'Salah satu soal tidak berasal dari bank soal Anda pada mapel dan kelas kuis ini.';

                continue;
            }

            $nilaiSkor = null;

            if (array_key_exists($soalId, $skor) && $skor[$soalId] !== '') {
                $nilaiSkor = (float) $skor[$soalId];
            }

            $hasil = $this->service->tambahSoalKeKuis($id, $soalId, null, $nilaiSkor);

            if ($hasil['berhasil']) {
                $berhasil++;
            } else {
                $galat[] = (string) $hasil['pesan'];
            }
        }

        if ($berhasil === 0 && $galat === []) {
            return redirect()
                ->to(route_to('guru.kuis.soal', $id))
                ->with('error', 'Pilih minimal satu soal untuk ditambahkan.');
        }

        if ($galat !== []) {
            return redirect()
                ->to(route_to('guru.kuis.soal', $id))
                ->with('error', implode(' ', array_unique($galat)));
        }

        return redirect()
            ->to(route_to('guru.kuis.soal', $id))
            ->with('success', $berhasil . ' soal berhasil ditambahkan ke kuis.');
    }

    /**
     * Mengubah urutan dan skor satu soal pada komposisi kuis.
     */
    public function ubahSoal(int $id, int $kuisSoalId): ResponseInterface
    {
        $kuis = $this->kuisMilikGuru($id);

        if ($kuis === null) {
            return redirect()->to(route_to('guru.kuis'))->with('error', 'Kuis tidak ditemukan.');
        }

        $komposisi = $this->kuisSoal->find($kuisSoalId);

        if ($komposisi === null || (int) $komposisi['kuis_id'] !== $id) {
            return redirect()->to(route_to('guru.kuis.soal', $id))->with('error', 'Soal kuis tidak ditemukan.');
        }

        $urutan = trim((string) $this->request->getPost('urutan'));
        $skor   = trim((string) $this->request->getPost('skor'));

        $hasil = $this->service->ubahSoalDiKuis(
            $kuisSoalId,
            $urutan === '' ? null : (int) $urutan,
            $skor === '' ? null : (float) $skor
        );

        if (! $hasil['berhasil']) {
            return redirect()->to(route_to('guru.kuis.soal', $id))->with('error', $this->gabungPesan($hasil));
        }

        return redirect()->to(route_to('guru.kuis.soal', $id))->with('success', 'Komposisi soal berhasil diperbarui.');
    }

    /**
     * Melepas satu soal dari komposisi kuis.
     */
    public function hapusSoal(int $id, int $kuisSoalId): ResponseInterface
    {
        $kuis = $this->kuisMilikGuru($id);

        if ($kuis === null) {
            return redirect()->to(route_to('guru.kuis'))->with('error', 'Kuis tidak ditemukan.');
        }

        $komposisi = $this->kuisSoal->find($kuisSoalId);

        if ($komposisi === null || (int) $komposisi['kuis_id'] !== $id) {
            return redirect()->to(route_to('guru.kuis.soal', $id))->with('error', 'Soal kuis tidak ditemukan.');
        }

        $hasil = $this->service->hapusSoalDariKuis($kuisSoalId);

        if (! $hasil['berhasil']) {
            return redirect()->to(route_to('guru.kuis.soal', $id))->with('error', $this->gabungPesan($hasil));
        }

        return redirect()->to(route_to('guru.kuis.soal', $id))->with('success', 'Soal berhasil dilepas dari kuis.');
    }

    /**
     * Komposisi soal kuis beserta data soal.
     *
     * @return list<array<string, mixed>>
     */
    private function komposisi(int $kuisId): array
    {
        return $this->kuisSoal
            ->select('kuis_soal.*, soal.pertanyaan, soal.jenis, soal.bobot, soal.tingkat_kesukaran, soal.gambar')
            ->join('soal', 'soal.id = kuis_soal.soal_id')
            ->where('kuis_soal.kuis_id', $kuisId)
            ->orderBy('kuis_soal.urutan', 'ASC')
            ->orderBy('kuis_soal.id', 'ASC')
            ->findAll();
    }

    /**
     * Mengambil data kuis dari formulir.
     *
     * @return array<string, mixed>
     */
    private function ambilData(int $guruId): array
    {
        $pasangan = (int) $this->request->getPost('pasangan_id');
        $materi   = (int) $this->request->getPost('materi_id');

        return [
            'judul'           => trim((string) $this->request->getPost('judul')),
            'mapel_id'        => (int) $this->request->getPost('mapel_id'),
            'kelas_id'        => (int) $this->request->getPost('kelas_id'),
            'guru_id'         => $guruId,
            'jenis'           => (string) $this->request->getPost('jenis'),
            'pasangan_id'     => $pasangan > 0 ? $pasangan : null,
            'deskripsi'       => trim((string) $this->request->getPost('deskripsi')),
            'durasi_menit'    => (int) $this->request->getPost('durasi_menit'),
            'acak_soal'       => $this->request->getPost('acak_soal') ? 1 : 0,
            'acak_opsi'       => $this->request->getPost('acak_opsi') ? 1 : 0,
            'jumlah_soal'     => (int) $this->request->getPost('jumlah_soal'),
            'batas_percobaan' => (int) $this->request->getPost('batas_percobaan'),
            'skor_per_soal'   => (float) $this->request->getPost('skor_per_soal'),
            'tanggal_mulai'   => $this->normalkanTanggal($this->request->getPost('tanggal_mulai')),
            'tanggal_selesai' => $this->normalkanTanggal($this->request->getPost('tanggal_selesai')),
            'status'          => (string) $this->request->getPost('status'),
            'tahun_ajaran_id' => (int) $this->request->getPost('tahun_ajaran_id'),
            'materi_id'       => $materi > 0 ? $materi : null,
            'tampilkan_hasil' => (string) $this->request->getPost('tampilkan_hasil'),
        ];
    }

    /**
     * Memeriksa pengampu, materi, pasangan, dan rentang tanggal.
     */
    private function periksaKeterkaitan(array $data): ?string
    {
        $guruId  = (int) ($data['guru_id'] ?? 0);
        $mapelId = (int) ($data['mapel_id'] ?? 0);
        $kelasId = (int) ($data['kelas_id'] ?? 0);

        if (! $this->pengampu->diajar($guruId, $mapelId, $kelasId)) {
            return 'Mata pelajaran dan kelas tersebut tidak berada pada pengampu Anda.';
        }

        $materiId = (int) ($data['materi_id'] ?? 0);

        if ($materiId > 0) {
            $materi = (new MateriModel())->find($materiId);

            if (
                $materi === null
                || (int) $materi['mapel_id'] !== $mapelId
                || (int) $materi['kelas_id'] !== $kelasId
            ) {
                return 'Materi yang dipilih tidak sesuai dengan mata pelajaran dan kelas kuis.';
            }
        }

        $galatPasangan = $this->model->validasiPasangan($data);

        if ($galatPasangan !== []) {
            return implode(' ', $galatPasangan);
        }

        if (
            ! empty($data['tanggal_mulai'])
            && ! empty($data['tanggal_selesai'])
            && (string) $data['tanggal_selesai'] < (string) $data['tanggal_mulai']
        ) {
            return 'Tanggal selesai tidak boleh lebih awal daripada tanggal mulai.';
        }

        return null;
    }

    /**
     * Kuis milik guru yang sedang login.
     *
     * @return array<string, mixed>|null
     */
    private function kuisMilikGuru(int $id): ?array
    {
        $kuis = $this->model->find($id);

        if ($kuis === null || (int) $kuis['guru_id'] !== $this->guruId()) {
            return null;
        }

        return $kuis;
    }

    /**
     * Daftar materi milik guru.
     *
     * @return list<array<string, mixed>>
     */
    private function daftarMateri(int $guruId): array
    {
        return (new MateriModel())
            ->where('guru_id', $guruId)
            ->orderBy('mapel_id', 'ASC')
            ->orderBy('kelas_id', 'ASC')
            ->orderBy('judul', 'ASC')
            ->findAll();
    }

    /**
     * Daftar tahun ajaran (aktif lebih dahulu).
     *
     * @return list<array<string, mixed>>
     */
    private function daftarTahunAjaran(): array
    {
        return $this->tahunAjaran
            ->orderBy('is_active', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    /**
     * Daftar kuis pasangan yang mungkin dipilih.
     *
     * @return list<array<string, mixed>>
     */
    private function daftarPasangan(int $guruId, ?int $kecuali = null): array
    {
        $builder = $this->model
            ->select('kuis.id, kuis.judul, kuis.jenis, kuis.mapel_id, kuis.kelas_id, kuis.tahun_ajaran_id')
            ->where('kuis.guru_id', $guruId)
            ->whereIn('kuis.jenis', ['pre_test', 'post_test'])
            ->orderBy('kuis.id', 'DESC');

        if ($kecuali !== null) {
            $builder->where('kuis.id !=', $kecuali);
        }

        return $builder->findAll();
    }

    /**
     * Menormalkan nilai datetime-local menjadi format MySQL.
     */
    private function normalkanTanggal($nilai): ?string
    {
        $teks = trim((string) $nilai);

        if ($teks === '') {
            return null;
        }

        $teks = str_replace('T', ' ', $teks);

        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $teks) === 1) {
            $teks .= ':00';
        }

        return $teks;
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
