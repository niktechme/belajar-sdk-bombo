<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Models\GuruModel;
use App\Models\MateriLampiranModel;
use App\Models\MateriModel;
use App\Services\PengampuService;
use App\Services\SanitasiHtmlService;
use App\Services\UnggahService;
use App\Services\YoutubeService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Modul B: pengelolaan materi pembelajaran oleh guru.
 *
 * Guru hanya dapat mengelola materi pada mata pelajaran dan kelas yang
 * diampunya. Pemeriksaan ini dilakukan di sisi server melalui tabel
 * `pengampu`, bukan hanya pada tampilan.
 */
class MateriController extends BaseController
{
    private MateriModel $model;
    private PengampuService $pengampu;
    private SanitasiHtmlService $sanitasi;
    private YoutubeService $youtube;
    private UnggahService $unggah;

    public function __construct()
    {
        $this->model    = new MateriModel();
        $this->pengampu = new PengampuService();
        $this->sanitasi = new SanitasiHtmlService();
        $this->youtube  = new YoutubeService();
        $this->unggah   = new UnggahService();
    }

    /**
     * Daftar materi milik guru.
     */
    public function index(): ResponseInterface|string
    {
        $guruId = $this->guruId();

        if ($guruId === 0) {
            return $this->render('guru/materi/index', [
                'pageTitle' => 'Materi Pembelajaran',
                'materi'    => [],
                'pengampu'  => [],
                'filter'    => ['mapel_id' => 0, 'kelas_id' => 0, 'status' => ''],
            ]);
        }

        $pengampu  = $this->pengampu->mapelKelasGuru($guruId);
        $filterMapel = (int) $this->request->getGet('mapel_id');
        $filterKelas = (int) $this->request->getGet('kelas_id');
        $filterStatus = (string) $this->request->getGet('status');

        $builder = $this->model->select('materi.*, mata_pelajaran.nama AS mapel_nama, kelas.nama AS kelas_nama')
            ->join('mata_pelajaran', 'mata_pelajaran.id = materi.mapel_id')
            ->join('kelas', 'kelas.id = materi.kelas_id')
            ->where('materi.guru_id', $guruId);

        // Batasan kelas dan mata pelajaran tetap dilakukan di server.
        $idsMapel = array_column($pengampu, 'mapel_id');

        if ($idsMapel !== []) {
            $builder->whereIn('materi.mapel_id', $idsMapel);
        } else {
            $builder->where('materi.id', 0);
        }

        if ($filterMapel > 0) {
            $builder->where('materi.mapel_id', $filterMapel);
        }

        if ($filterKelas > 0) {
            $builder->where('materi.kelas_id', $filterKelas);
        }

        if (in_array($filterStatus, ['draft', 'terbit'], true)) {
            $builder->where('materi.status', $filterStatus);
        }

        return $this->render('guru/materi/index', [
            'pageTitle' => 'Materi Pembelajaran',
            'materi'    => $builder->orderBy('materi.mapel_id', 'ASC')
                ->orderBy('materi.kelas_id', 'ASC')
                ->orderBy('materi.urutan', 'ASC')
                ->orderBy('materi.id', 'DESC')
                ->findAll(),
            'pengampu'  => $pengampu,
            'filter'    => [
                'mapel_id' => $filterMapel,
                'kelas_id' => $filterKelas,
                'status'   => $filterStatus,
            ],
        ]);
    }

    /**
     * Formulir tambah materi.
     */
    public function create(): ResponseInterface|string
    {
        $pengampu = $this->pengampu->mapelKelasGuru($this->guruId());

        if ($pengampu === []) {
            return redirect()
                ->to(route_to('guru.materi'))
                ->with('error', 'Anda belum ditunjuk sebagai pengampu mata pelajaran. Hubungi administrator.');
        }

        return $this->render('guru/materi/form', [
            'pageTitle' => 'Tambah Materi',
            'materi'    => null,
            'pengampu'  => $pengampu,
            'lampiran'  => [],
        ]);
    }

    /**
     * Menyimpan materi baru.
     */
    public function save(): ResponseInterface
    {
        $guruId = $this->guruId();
        $data   = $this->ambilData();

        $data['guru_id'] = $guruId;

        if (! $this->validateData($data, $this->model->rules())) {
            return redirect()
                ->to(route_to('guru.materi.create'))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        // Pemeriksaan di server: mapel-kelas harus diampu oleh guru ini.
        if (! $this->pengampu->diajar($guruId, (int) $data['mapel_id'], (int) $data['kelas_id'])) {
            return redirect()
                ->to(route_to('guru.materi.create'))
                ->withInput()
                ->with('error', 'Mata pelajaran dan kelas tersebut tidak berada pada pengampu Anda.');
        }

        $tautanVideo = trim((string) $data['tautan_video']);

        if ($tautanVideo !== '' && ! $this->youtube->valid($tautanVideo)) {
            return redirect()
                ->to(route_to('guru.materi.create'))
                ->withInput()
                ->with('error', 'Tautan video harus berupa URL YouTube yang sah (watch, youtu.be, shorts, atau embed).');
        }

        // Isi HTML dibersihkan sebelum disimpan (pencegahan XSS).
        $data['isi'] = $this->sanitasi->bersihkan((string) $data['isi']);

        try {
            $data['gambar'] = $this->unggah->simpanFoto($this->request->getFile('gambar'));
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route_to('guru.materi.create'))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $data['guru_id'] = $guruId;
        $data['is_demo'] = 0;

        $this->model->insert($data);

        $materiId = (int) $this->model->insertID();

        $this->simpanLampiran($materiId);

        return redirect()
            ->to(route_to('guru.materi'))
            ->with('success', 'Materi berhasil disimpan.');
    }

    /**
     * Formulir ubah materi.
     */
    public function edit(int $id): ResponseInterface|string
    {
        $materi = $this->model->find($id);

        if ($materi === null || (int) $materi['guru_id'] !== $this->guruId()) {
            return redirect()->to(route_to('guru.materi'))->with('error', 'Materi tidak ditemukan.');
        }

        return $this->render('guru/materi/form', [
            'pageTitle' => 'Ubah Materi',
            'materi'    => $materi,
            'pengampu'  => $this->pengampu->mapelKelasGuru($this->guruId()),
            'lampiran'  => (new MateriLampiranModel())->where('materi_id', $id)->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    /**
     * Menyimpan perubahan materi.
     */
    public function update(int $id): ResponseInterface
    {
        $materi = $this->model->find($id);

        if ($materi === null || (int) $materi['guru_id'] !== $this->guruId()) {
            return redirect()->to(route_to('guru.materi'))->with('error', 'Materi tidak ditemukan.');
        }

        $data = $this->ambilData();

        $data['guru_id'] = $this->guruId();

        if (! $this->validateData($data, $this->model->rules($id))) {
            return redirect()
                ->to(route_to('guru.materi.edit', $id))
                ->withInput()
                ->with('error', $this->pesanValidasi());
        }

        if (! $this->pengampu->diajar($this->guruId(), (int) $data['mapel_id'], (int) $data['kelas_id'])) {
            return redirect()
                ->to(route_to('guru.materi.edit', $id))
                ->withInput()
                ->with('error', 'Mata pelajaran dan kelas tersebut tidak berada pada pengampu Anda.');
        }

        $tautanVideo = trim((string) $data['tautan_video']);

        if ($tautanVideo !== '' && ! $this->youtube->valid($tautanVideo)) {
            return redirect()
                ->to(route_to('guru.materi.edit', $id))
                ->withInput()
                ->with('error', 'Tautan video harus berupa URL YouTube yang sah (watch, youtu.be, shorts, atau embed).');
        }

        $data['isi'] = $this->sanitasi->bersihkan((string) $data['isi']);

        try {
            $data['gambar'] = $this->unggah->simpanFoto($this->request->getFile('gambar'), $materi['gambar']);
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route_to('guru.materi.edit', $id))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $this->model->update($id, $data);

        $this->simpanLampiran($id);

        return redirect()
            ->to(route_to('guru.materi'))
            ->with('success', 'Materi berhasil diperbarui.');
    }

    /**
     * Menghapus materi.
     */
    public function delete(int $id): ResponseInterface
    {
        $materi = $this->model->find($id);

        if ($materi === null || (int) $materi['guru_id'] !== $this->guruId()) {
            return redirect()->to(route_to('guru.materi'))->with('error', 'Materi tidak ditemukan.');
        }

        $lampiran = (new MateriLampiranModel())->where('materi_id', $id)->findAll();

        foreach ($lampiran as $berkas) {
            $this->unggah->hapusBerkasLama($berkas['path'], UnggahService::FOLDER_MATERI);
        }

        (new MateriLampiranModel())->where('materi_id', $id)->delete();

        $this->unggah->hapusBerkasLama($materi['gambar'], UnggahService::FOLDER_MATERI);

        $this->model->delete($id);

        return redirect()
            ->to(route_to('guru.materi'))
            ->with('success', 'Materi berhasil dihapus.');
    }

    /**
     * Menghapus satu lampiran materi.
     */
    public function hapusLampiran(int $id): ResponseInterface
    {
        $lampiranModel = new MateriLampiranModel();
        $lampiran     = $lampiranModel->find($id);

        if ($lampiran === null) {
            return redirect()->to(route_to('guru.materi'))->with('error', 'Lampiran tidak ditemukan.');
        }

        $materi = $this->model->find((int) $lampiran['materi_id']);

        if ($materi === null || (int) $materi['guru_id'] !== $this->guruId()) {
            return redirect()->to(route_to('guru.materi'))->with('error', 'Lampiran tidak ditemukan.');
        }

        $this->unggah->hapusBerkasLama($lampiran['path'], UnggahService::FOLDER_MATERI);
        $lampiranModel->delete($id);

        return redirect()
            ->to(route_to('guru.materi'))
            ->with('success', 'Lampiran berhasil dihapus.');
    }

    /**
     * Menerbitkan materi atau menyimpannya kembali sebagai draft.
     */
    public function ubahStatus(int $id): ResponseInterface
    {
        $materi = $this->model->find($id);

        if ($materi === null || (int) $materi['guru_id'] !== $this->guruId()) {
            return redirect()->to(route_to('guru.materi'))->with('error', 'Materi tidak ditemukan.');
        }

        $status = $materi['status'] === 'terbit' ? 'draft' : 'terbit';

        $this->model->update($id, ['status' => $status]);

        return redirect()
            ->to(route_to('guru.materi'))
            ->with('success', 'Status materi berhasil diubah menjadi ' . ($status === 'terbit' ? 'terbit' : 'draft') . '.');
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
     * Mengambil data dari formulir.
     *
     * @return array<string, mixed>
     */
    private function ambilData(): array
    {
        return [
            'mapel_id'            => (int) $this->request->getPost('mapel_id'),
            'kelas_id'            => (int) $this->request->getPost('kelas_id'),
            'judul'               => trim((string) $this->request->getPost('judul')),
            'tujuan_pembelajaran' => trim((string) $this->request->getPost('tujuan_pembelajaran')),
            'isi'                 => (string) $this->request->getPost('isi'),
            'tautan_video'        => trim((string) $this->request->getPost('tautan_video')),
            'durasi_menit'        => (int) $this->request->getPost('durasi_menit'),
            'urutan'              => (int) $this->request->getPost('urutan'),
            'status'              => (string) $this->request->getPost('status'),
        ];
    }

    /**
     * Menyimpan berkas lampiran yang diunggah.
     */
    private function simpanLampiran(int $materiId): void
    {
        $files = $this->request->getFileMultiple('lampiran');

        if (! is_array($files)) {
            return;
        }

        $model = new MateriLampiranModel();

        foreach ($files as $file) {
            if ($file === null || ! $file->isValid() || $file->getSize() === 0) {
                continue;
            }

            try {
                $path = $this->unggah->simpanLampiran($file);
            } catch (RuntimeException $e) {
                session()->setFlashdata('error', $e->getMessage());

                continue;
            }

            if ($path === null) {
                continue;
            }

            $model->insert([
                'is_demo'    => 0,
                'materi_id'  => $materiId,
                'nama_file'  => $file->getClientName(),
                'path'       => $path,
                'tipe'       => strtoupper(pathinfo($path, PATHINFO_EXTENSION)),
                'ukuran'     => $file->getSize(),
            ]);
        }
    }
}
