<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;
use App\Models\AktivitasSiswaModel;
use App\Models\MateriModel;
use App\Models\MateriLampiranModel;
use App\Models\SiswaModel;
use App\Services\AktivitasService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Modul B & E (bagian siswa): halaman belajar materi.
 *
 * Siswa hanya dapat membuka materi pada kelasnya sendiri yang berstatus
 * terbit. Pemeriksaan kelas dan status dilakukan di sisi server.
 */
class MateriController extends BaseController
{
    private MateriModel $model;
    private AktivitasService $aktivitas;

    public function __construct()
    {
        $this->model     = new MateriModel();
        $this->aktivitas = new AktivitasService();
    }

    /**
     * Daftar materi yang tersedia untuk kelas siswa.
     */
    public function index(): ResponseInterface|string
    {
        $kelasId = $this->kelasId();
        $siswaId = $this->siswaId();

        $materi = [];

        if ($kelasId > 0) {
            $materi = $this->model->select('materi.*, mata_pelajaran.nama AS mapel_nama, guru.nama_lengkap AS guru_nama')
                ->join('mata_pelajaran', 'mata_pelajaran.id = materi.mapel_id')
                ->join('guru', 'guru.id = materi.guru_id')
                ->where('materi.kelas_id', $kelasId)
                ->where('materi.status', 'terbit')
                ->orderBy('materi.mapel_id', 'ASC')
                ->orderBy('materi.urutan', 'ASC')
                ->orderBy('materi.id', 'ASC')
                ->findAll();
        }

        // Tandai materi yang sudah diselesaikan siswa agar kartu pada daftar
        // menampilkan status selesai, bukan selalu "Mulai Belajar".
        $idMateri = array_map(static fn (array $baris): int => (int) $baris['id'], $materi);
        $selesai  = [];

        if ($idMateri !== []) {
            $selesai = array_map(
                static fn (array $baris): int => (int) $baris['ref_id'],
                (new AktivitasSiswaModel())
                    ->select('ref_id')
                    ->where('siswa_id', $siswaId)
                    ->where('jenis', 'materi_selesai')
                    ->whereIn('ref_id', $idMateri)
                    ->groupBy('ref_id')
                    ->findAll()
            );
        }

        $jumlahSelesai = 0;

        foreach ($materi as $indeks => $baris) {
            $materi[$indeks]['selesai'] = in_array((int) $baris['id'], $selesai, true);

            if ($materi[$indeks]['selesai']) {
                $jumlahSelesai++;
            }
        }

        return $this->render('siswa/materi/index', [
            'pageTitle' => 'Materi Belajar',
            'materi'    => $materi,
            'kelas'     => $this->kelasNama(),
            'progress'  => ['total' => count($materi), 'selesai' => $jumlahSelesai],
        ]);
    }

    /**
     * Halaman belajar materi.
     */
    public function belajar(int $id): ResponseInterface|string
    {
        $siswaId = $this->siswaId();
        $kelasId = $this->kelasId();

        $materi = $this->model->find($id);

        // Hanya materi terbit pada kelas siswa yang boleh dibuka.
        if (
            $materi === null
            || (int) $materi['kelas_id'] !== $kelasId
            || $materi['status'] !== 'terbit'
        ) {
            return redirect()->to(route_to('siswa.materi'))->with('error', 'Materi tidak tersedia.');
        }

        $aktivitas = new AktivitasSiswaModel();

        $this->aktivitas->catatMateriDibuka(current_user(), $id, (string) $materi['judul']);

        $embed = youtube_embed_url($materi['tautan_video']);

        return $this->render('siswa/materi/belajar', [
            'pageTitle'   => (string) $materi['judul'],
            'materi'      => $materi,
            'mapel'       => $this->namaMapel((int) $materi['mapel_id']),
            'guru'        => $this->namaGuru((int) $materi['guru_id']),
            'embed'       => $embed,
            'video_id'    => youtube_id($materi['tautan_video']),
            'video_tonton' => youtube_watch_url($materi['tautan_video']),
            'lampiran'    => (new MateriLampiranModel())->where('materi_id', $id)->orderBy('id', 'ASC')->findAll(),
            'sudahDibaca' => $aktivitas->sudahDibaca($siswaId, $id),
            'sudahSelesai' => $aktivitas->sudahSelesai($siswaId, $id),
            'durasiDetik' => $aktivitas->totalDurasiMateri($siswaId, $id),
        ]);
    }

    /**
     * Menandai materi sudah dibaca.
     */
    public function tandaiDibaca(int $id): ResponseInterface
    {
        $materi = $this->materiTersedia($id);

        if ($materi === null) {
            return redirect()->to(route_to('siswa.materi'))->with('error', 'Materi tidak tersedia.');
        }

        $aktivitas = new AktivitasSiswaModel();

        if (! $aktivitas->sudahDibaca($this->siswaId(), $id)) {
            $this->aktivitas->catatMateriDibaca(current_user(), $id, (string) $materi['judul']);
        }

        return redirect()
            ->to(route_to('siswa.materi.belajar', $id))
            ->with('success', 'Materi ditandai sudah dibaca.');
    }

    /**
     * Menandai materi selesai belajar.
     */
    public function tandaiSelesai(int $id): ResponseInterface
    {
        $materi = $this->materiTersedia($id);

        if ($materi === null) {
            return redirect()->to(route_to('siswa.materi'))->with('error', 'Materi tidak tersedia.');
        }

        $aktivitas = new AktivitasSiswaModel();
        $durasi    = $aktivitas->totalDurasiMateri($this->siswaId(), $id);

        if (! $aktivitas->sudahSelesai($this->siswaId(), $id)) {
            $this->aktivitas->catatMateriSelesai(current_user(), $id, (string) $materi['judul'], $durasi);
        }

        return redirect()
            ->to(route_to('siswa.materi'))
            ->with('success', 'Materi ditandai selesai. Terima kasih sudah belajar!');
    }

    /**
     * Heartbeat durasi belajar (dipanggil melalui AJAX).
     */
    public function heartbeat(): ResponseInterface
    {
        $id          = (int) $this->request->getPost('materi_id');
        $totalDetik  = (int) $this->request->getPost('durasi');

        $materi = $this->materiTersedia($id);

        if ($materi === null) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON(['sukses' => false, 'pesan' => 'Materi tidak tersedia.']);
        }

        $this->aktivitas->perbaruiDurasi(current_user(), $id, max(0, $totalDetik));

        return $this->response
            ->setStatusCode(200)
            ->setJSON(['sukses' => true, 'durasi' => $totalDetik]);
    }

    /**
     * Materi yang boleh dibuka siswa (kelasnya dan berstatus terbit).
     *
     * @return array<string, mixed>|null
     */
    private function materiTersedia(int $id): ?array
    {
        $materi = $this->model->find($id);

        if (
            $materi === null
            || (int) $materi['kelas_id'] !== $this->kelasId()
            || $materi['status'] !== 'terbit'
        ) {
            return null;
        }

        return $materi;
    }

    /**
     * Id profil siswa yang sedang login.
     */
    private function siswaId(): int
    {
        $siswa = (new SiswaModel())->where('user_id', current_user_id())->first();

        return $siswa === null ? 0 : (int) $siswa['id'];
    }

    /**
     * Id kelas siswa yang sedang login.
     */
    private function kelasId(): int
    {
        $siswa = (new SiswaModel())->where('user_id', current_user_id())->first();

        return $siswa === null ? 0 : (int) $siswa['kelas_id'];
    }

    /**
     * Nama kelas siswa yang sedang login.
     */
    private function kelasNama(): string
    {
        $siswa = (new SiswaModel())->select('kelas.nama')->join('kelas', 'kelas.id = siswa.kelas_id')
            ->where('siswa.user_id', current_user_id())->first();

        return $siswa === null ? '' : 'Kelas ' . $siswa['nama'];
    }

    /**
     * Nama mata pelajaran.
     */
    private function namaMapel(int $mapelId): string
    {
        $mapel = (new \App\Models\MataPelajaranModel())->find($mapelId);

        return $mapel === null ? '' : (string) $mapel['nama'];
    }

    /**
     * Nama guru pembuat materi.
     */
    private function namaGuru(int $guruId): string
    {
        $guru = (new \App\Models\GuruModel())->find($guruId);

        return $guru === null ? '' : (string) $guru['nama_lengkap'];
    }
}
