<?php

namespace App\Services;

use App\Models\KuisModel;
use App\Models\MapelKktpModel;
use App\Models\PercobaanModel;
use App\Models\PengaturanModel;
use App\Models\SiswaModel;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Perhitungan efektivitas belajar (Modul F).
 *
 * ATURAN:
 * - Pasangan diambil dari kuis `post_test`; kolom `pasangan_id` menunjuk
 *   kuis `pre_test`. Bila kosong, pre-test dicari berdasarkan mapel, kelas,
 *   dan tahun ajaran yang sama.
 * - Nilai pre-test dan post-test mengikuti pengaturan
 *   `pengaturan.pilih_nilai_pre` dan `pengaturan.pilih_nilai_post`.
 * - Hanya percobaan yang sudah final (`selesai`, `habis_waktu`, `dinilai`)
 *   yang dihitung. Percobaan `menunggu_penilaian` diabaikan.
 * - N-Gain = (nilai_post - nilai_pre) / (100 - nilai_pre).
 *   Bila nilai_pre = 100, N-Gain = 0.
 * - Kategori N-Gain: Tinggi (>= 0,7), Sedang (>= 0,3), Rendah (< 0,3).
 * - Ketuntasan: nilai post-test >= `mapel_kktp.nilai_kkm` untuk mapel,
 *   kelas, dan tahun ajaran yang sama.
 *
 * Seluruh rekap dihitung real-time; tidak ada tabel cache.
 */
class EfektivitasService
{
    public const KATEGORI = ['Tinggi', 'Sedang', 'Rendah'];

    protected ConnectionInterface $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Daftar kuis post-test yang memiliki pasangan pre-test.
     *
     * @return list<array<string, mixed>>
     */
    public function daftarPasangan(?int $guruId = null, int $mapelId = 0, int $kelasId = 0): array
    {
        $builder = (new KuisModel())
            ->select('kuis.*, mata_pelajaran.nama AS mapel_nama, kelas.nama AS kelas_nama, '
                . 'tahun_ajaran.tahun, tahun_ajaran.semester, guru.nama_lengkap AS guru_nama')
            ->join('mata_pelajaran', 'mata_pelajaran.id = kuis.mapel_id')
            ->join('kelas', 'kelas.id = kuis.kelas_id')
            ->join('tahun_ajaran', 'tahun_ajaran.id = kuis.tahun_ajaran_id')
            ->join('guru', 'guru.id = kuis.guru_id', 'left')
            ->where('kuis.jenis', 'post_test');

        if ($guruId !== null) {
            $builder->where('kuis.guru_id', $guruId);
        }

        if ($mapelId > 0) {
            $builder->where('kuis.mapel_id', $mapelId);
        }

        if ($kelasId > 0) {
            $builder->where('kuis.kelas_id', $kelasId);
        }

        $daftar = [];

        foreach ($builder->orderBy('kuis.id', 'DESC')->findAll() as $postTest) {
            $preTest = $this->preTestPasangan($postTest);

            if ($preTest === null) {
                continue;
            }

            $postTest['pre_id']    = (int) $preTest['id'];
            $postTest['pre_judul'] = $preTest['judul'];

            $daftar[] = $postTest;
        }

        return $daftar;
    }

    /**
     * Mengambil pasangan pre-test/post-test beserta pemeriksaan lingkup guru.
     *
     * @return array{post: array<string, mixed>, pre: array<string, mixed>}|null
     */
    public function pasangan(int $postTestId, ?int $guruId = null): ?array
    {
        $kuisModel = new KuisModel();
        $postTest  = $kuisModel
            ->select('kuis.*, mata_pelajaran.nama AS mapel_nama, kelas.nama AS kelas_nama, '
                . 'tahun_ajaran.tahun, tahun_ajaran.semester, guru.nama_lengkap AS guru_nama')
            ->join('mata_pelajaran', 'mata_pelajaran.id = kuis.mapel_id')
            ->join('kelas', 'kelas.id = kuis.kelas_id')
            ->join('tahun_ajaran', 'tahun_ajaran.id = kuis.tahun_ajaran_id')
            ->join('guru', 'guru.id = kuis.guru_id', 'left')
            ->where('kuis.id', $postTestId)
            ->first();

        if ($postTest === null || (string) $postTest['jenis'] !== 'post_test') {
            return null;
        }

        if ($guruId !== null && (int) $postTest['guru_id'] !== $guruId) {
            return null;
        }

        $preTest = $this->preTestPasangan($postTest);

        if ($preTest === null) {
            return null;
        }

        return [
            'post' => $postTest,
            'pre'  => $preTest,
        ];
    }

    /**
     * Menghitung rekap efektivitas satu pasangan pre-test/post-test.
     *
     * @return array<string, mixed>
     */
    public function rekap(int $postTestId, ?int $guruId = null): array
    {
        $pasangan = $this->pasangan($postTestId, $guruId);

        if ($pasangan === null) {
            return $this->rekapKosong();
        }

        $postTest = $pasangan['post'];
        $preTest  = $pasangan['pre'];

        $aturan = (new PengaturanModel())->aturanNilai();
        $kkm    = (new MapelKktpModel())->nilaiKkm(
            (int) $postTest['mapel_id'],
            (int) $postTest['kelas_id'],
            (int) $postTest['tahun_ajaran_id']
        );

        $siswa = (new SiswaModel())
            ->where('kelas_id', (int) $postTest['kelas_id'])
            ->orderBy('nama_lengkap', 'ASC')
            ->findAll();

        $percobaanModel = new PercobaanModel();
        $baris          = [];

        foreach ($siswa as $dataSiswa) {
            $siswaId = (int) $dataSiswa['id'];

            $pre  = $percobaanModel->nilaiTerpilih((int) $preTest['id'], $siswaId, $aturan['pre']);
            $post = $percobaanModel->nilaiTerpilih((int) $postTest['id'], $siswaId, $aturan['post']);

            $nilaiPre  = $pre === null ? null : (float) $pre['nilai'];
            $nilaiPost = $post === null ? null : (float) $post['nilai'];

            $gain     = $this->hitungGain($nilaiPre, $nilaiPost);
            $kategori = $gain === null ? null : $this->kategoriGain($gain);

            $baris[] = [
                'siswa_id'          => $siswaId,
                'nisn'              => $dataSiswa['nisn'],
                'nama_lengkap'      => $dataSiswa['nama_lengkap'],
                'kelas_id'          => (int) $dataSiswa['kelas_id'],
                'nilai_pre'         => $nilaiPre,
                'nilai_post'        => $nilaiPost,
                'pre_percobaan_id'  => $pre === null ? null : (int) $pre['id'],
                'post_percobaan_id' => $post === null ? null : (int) $post['id'],
                'pre_nomor'         => $pre === null ? null : (int) $pre['nomor_percobaan'],
                'post_nomor'        => $post === null ? null : (int) $post['nomor_percobaan'],
                'gain'              => $gain,
                'kategori'          => $kategori,
                'kkm'               => $kkm,
                'tuntas'            => $nilaiPost === null ? null : $nilaiPost >= $kkm,
            ];
        }

        return [
            'pasangan'  => $postTest,
            'pre'       => $preTest,
            'baris'     => $baris,
            'ringkasan' => $this->ringkasan($baris),
            'kkm'       => $kkm,
            'aturan'    => $aturan,
        ];
    }

    /**
     * Struktur hasil ketika pasangan belum dipilih atau tidak ditemukan.
     *
     * @return array<string, mixed>
     */
    public function rekapKosong(): array
    {
        return [
            'pasangan'  => null,
            'pre'       => null,
            'baris'     => [],
            'ringkasan' => $this->ringkasan([]),
            'kkm'       => 0.0,
            'aturan'    => ['pre' => 'pertama', 'post' => 'tertinggi'],
        ];
    }

    /**
     * Menghitung N-Gain dari nilai pre-test dan post-test.
     */
    public function hitungGain(?float $nilaiPre, ?float $nilaiPost): ?float
    {
        if ($nilaiPre === null || $nilaiPost === null) {
            return null;
        }

        if ($nilaiPre >= 100.0) {
            return 0.0;
        }

        return round(($nilaiPost - $nilaiPre) / (100.0 - $nilaiPre), 4);
    }

    /**
     * Mengelompokkan N-Gain menjadi Tinggi, Sedang, atau Rendah.
     */
    public function kategoriGain(float $gain): string
    {
        if ($gain >= 0.7) {
            return 'Tinggi';
        }

        if ($gain >= 0.3) {
            return 'Sedang';
        }

        return 'Rendah';
    }

    /**
     * Ringkasan statistik rekap.
     *
     * @param list<array<string, mixed>> $baris
     *
     * @return array<string, mixed>
     */
    private function ringkasan(array $baris): array
    {
        $pre  = [];
        $post = [];
        $gain = [];
        $distribusi = ['Tinggi' => 0, 'Sedang' => 0, 'Rendah' => 0];
        $tuntas     = 0;
        $belum      = 0;
        $berpasangan = 0;

        foreach ($baris as $item) {
            if ($item['gain'] !== null) {
                $pre[]  = (float) $item['nilai_pre'];
                $post[] = (float) $item['nilai_post'];
                $gain[] = (float) $item['gain'];
                $berpasangan++;

                if (isset($distribusi[$item['kategori']])) {
                    $distribusi[$item['kategori']]++;
                }
            }

            if ($item['tuntas'] === true) {
                $tuntas++;
            } elseif ($item['tuntas'] === false) {
                $belum++;
            }
        }

        $dinilai = $tuntas + $belum;

        return [
            'jumlahSiswa'       => count($baris),
            'jumlahBerpasangan' => $berpasangan,
            'rataPre'           => $this->rataRata($pre),
            'rataPost'          => $this->rataRata($post),
            'rataGain'          => $gain === [] ? 0.0 : round(array_sum($gain) / count($gain), 4),
            'jumlahTuntas'      => $tuntas,
            'jumlahBelum'       => $belum,
            'persentaseTuntas'  => $dinilai > 0 ? round(($tuntas / $dinilai) * 100, 2) : 0.0,
            'distribusi'        => $distribusi,
        ];
    }

    /**
     * Rata-rata dengan dua desimal, atau 0 bila tidak ada data.
     *
     * @param list<float> $nilai
     */
    private function rataRata(array $nilai): float
    {
        return $nilai === [] ? 0.0 : round(array_sum($nilai) / count($nilai), 2);
    }

    /**
     * Mencari pre-test pasangan bagi sebuah post-test.
     *
     * Urutan: `pasangan_id`, lalu mapel + kelas + tahun ajaran yang sama.
     *
     * @param array<string, mixed> $postTest
     *
     * @return array<string, mixed>|null
     */
    private function preTestPasangan(array $postTest): ?array
    {
        $kuisModel = new KuisModel();

        if (! empty($postTest['pasangan_id'])) {
            $pasangan = $kuisModel->find((int) $postTest['pasangan_id']);

            if ($pasangan !== null && (string) $pasangan['jenis'] === 'pre_test') {
                return $pasangan;
            }
        }

        return $kuisModel
            ->where('mapel_id', (int) $postTest['mapel_id'])
            ->where('kelas_id', (int) $postTest['kelas_id'])
            ->where('tahun_ajaran_id', (int) $postTest['tahun_ajaran_id'])
            ->where('jenis', 'pre_test')
            ->orderBy('id', 'DESC')
            ->first();
    }
}
