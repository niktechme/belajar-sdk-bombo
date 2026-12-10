<?php

namespace App\Services;

use App\Models\AngketAspekModel;
use App\Models\AngketItemModel;
use App\Models\AngketJawabanModel;
use App\Models\AngketModel;
use App\Models\AngketRespondenModel;
use App\Models\KategoriKelayakanModel;
use App\Models\UsersModel;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Perhitungan dan penyimpanan angket kelayakan (Modul G).
 *
 * ATURAN (lihat docs/ERD.md bagian 6):
 * - persentase = (total skor aktual / total skor ideal) x 100.
 * - Total skor ideal = jumlah `angket_item.skala_max` seluruh butir angket.
 * - Persentase per aspek memakai butir-butir pada aspek tersebut saja.
 * - Kategori ditentukan dari tabel `kategori_kelayakan` berdasarkan
 *   `min_persentase` dan `max_persentase`.
 * - Seorang pengguna hanya boleh mengisi satu angket satu kali.
 *
 * Seluruh rekap dihitung real-time; tidak ada tabel cache.
 */
class KelayakanService
{
    /**
     * Kelompok responden yang dapat mengisi angket melalui area penilai.
     *
     * @var list<string>
     */
    public const KELOMPOK_PENILAI = ['ahli_materi', 'ahli_media'];

    /**
     * Label kelompok responden.
     *
     * @var array<string, string>
     */
    public const LABEL_KELOMPOK = [
        'ahli_materi' => 'Ahli Materi',
        'ahli_media'  => 'Ahli Media',
        'guru'        => 'Guru',
        'siswa'       => 'Siswa',
    ];

    /**
     * Arah fokus penilaian kelayakan untuk tiap kelompok responden.
     *
     * Setiap kelompok memiliki induksi yang berbeda sehingga interpretasi
     * hasil angket tidak boleh disamakan mentah antara kelompok responden.
     *
     * @var array<string, array{
     *     label: string,
     *     fokus: string,
     *     kategori: array<string, string>,
     *     fallback: string
     * }>
     */
    public const INTERPRETASI_KELOMPOK = [
        'ahli_materi' => [
            'label'  => 'Ahli Materi',
            'fokus'  => 'Substansi dan isi materi',
            'kategori' => [
                'sangat layak' => 'Substansi dan isi materi sangat baik; seluruh butir sesuai tujuan pembelajaran.',
                'layak'         => 'Substansi dan isi materi baik; sebagian butir perlu disesuaikan.',
                'cukup layak'  => 'Substansi dan isi materi cukup baik; perlu penyesuaian isi materi.',
                'kurang layak' => 'Substansi dan isi materi kurang memadai; perlu penyempurnaan isi materi.',
                'tidak layak'  => 'Substansi dan isi materi belum memadai; materi perlu dikembangkan ulang.',
                'default'      => 'Kelayakan substansi dan isi materi belum dapat diinterpretasikan.',
            ],
            'fallback' => 'Kelayakan substansi dan isi materi belum dapat diinterpretasikan.',
        ],
        'ahli_media' => [
            'label'  => 'Ahli Media',
            'fokus'  => 'Desain, tampilan, navigasi, dan fungsionalitas media',
            'kategori' => [
                'sangat layak' => 'Desain, tampilan, navigasi, dan fungsionalitas media sangat baik.',
                'layak'         => 'Desain, tampilan, navigasi, dan fungsionalitas media baik; perbaikan kecil perlu dilakukan.',
                'cukup layak'  => 'Desain, tampilan, navigasi, dan fungsionalitas media cukup baik; perbaikan lebih lanjut perlu dilakukan.',
                'kurang layak' => 'Desain, tampilan, navigasi, dan fungsionalitas media kurang memuaskan; perbaikan mendasar perlu dilakukan.',
                'tidak layak'  => 'Desain, tampilan, navigasi, dan fungsionalitas media belum memadai; perlu pengembangan fitur.',
                'default'      => 'Kelayakan desain, tampilan, navigasi, dan fungsionalitas media belum dapat diinterpretasikan.',
            ],
            'fallback' => 'Kelayakan desain, tampilan, navigasi, dan fungsionalitas media belum dapat diinterpretasikan.',
        ],
        'guru' => [
            'label'  => 'Guru',
            'fokus'  => 'Kepraktisan dan kesesuaian penggunaan produk',
            'kategori' => [
                'sangat layak' => 'Kepraktisan dan kesesuaian penggunaan produk sangat baik.',
                'layak'         => 'Kepraktisan dan kesesuaian penggunaan produk baik; penyesuaian kecil perlu dilakukan.',
                'cukup layak'  => 'Kepraktisan dan kesesuaian penggunaan produk cukup baik; perlu penyesuaian produk.',
                'kurang layak' => 'Kepraktisan dan kesesuaian penggunaan produk kurang baik; perlu perbaikan produk.',
                'tidak layak'  => 'Kepraktisan dan kesesuaian penggunaan produk belum memadai; perlu pengembangan produk.',
                'default'      => 'Kelayakan kepraktisan dan kesesuaian penggunaan produk belum dapat diinterpretasikan.',
            ],
            'fallback' => 'Kelayakan kepraktisan dan kesesuaian penggunaan produk belum dapat diinterpretasikan.',
        ],
        'siswa' => [
            'label'  => 'Siswa',
            'fokus'  => 'Kemudahan, daya tarik, dan pengalaman penggunaan',
            'kategori' => [
                'sangat layak' => 'Kemudahan, daya tarik, dan pengalaman penggunaan sangat baik.',
                'layak'         => 'Kemudahan, daya tarik, dan pengalaman penggunaan baik; perbaikan kecil perlu dilakukan.',
                'cukup layak'  => 'Kemudahan, daya tarik, dan pengalaman penggunaan cukup baik; perlu perbaikan.',
                'kurang layak' => 'Kemudahan, daya tarik, dan pengalaman penggunaan kurang baik; perlu perbaikan.',
                'tidak layak'  => 'Kemudahan, daya tarik, dan pengalaman penggunaan belum memadai; perlu pengembangan fitur.',
                'default'      => 'Kelayakan kemudahan, daya tarik, dan pengalaman penggunaan belum dapat diinterpretasikan.',
            ],
            'fallback' => 'Kelayakan kemudahan, daya tarik, dan pengalaman penggunaan belum dapat diinterpretasikan.',
        ],
    ];

    protected ConnectionInterface $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Kelompok responden yang boleh diisi pengguna berdasarkan perannya.
     *
     * Penilai dapat mengisi angket ahli materi dan ahli media, guru hanya
     * angket kelompok guru, dan siswa hanya angket kelompok siswa.
     *
     * @return list<string>
     */
    public static function kelompokUntukPeran(string $peran): array
    {
        return match ($peran) {
            'penilai' => self::KELOMPOK_PENILAI,
            'guru'    => ['guru'],
            'siswa'   => ['siswa'],
            default   => [],
        };
    }

    /**
     * Daftar angket aktif yang dapat diisi pengguna dengan peran tertentu.
     *
     * @return list<array<string, mixed>>
     */
    public function daftarAngketPengguna(int $userId, string $peran): array
    {
        $daftar = (new AngketModel())
            ->whereIn('kelompok_responden', self::kelompokUntukPeran($peran))
            ->where('status', 'aktif')
            ->orderBy('kelompok_responden', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $sudah = $this->respondenPengguna($userId);
        $jawaban = [];

        foreach ($sudah as $baris) {
            $jawaban[(int) $baris['angket_id']] = $baris;
        }

        foreach ($daftar as &$item) {
            $id = (int) $item['id'];
            $item['sudah_diisi'] = isset($jawaban[$id]);
            $item['responden_id'] = isset($jawaban[$id]) ? (int) $jawaban[$id]['id'] : null;
            $item['persentase']   = null;

            if (isset($jawaban[$id])) {
                $item['persentase'] = $this->persentaseResponden(
                    (int) $jawaban[$id]['id'],
                    (new AngketItemModel())->totalSkorIdeal($id)
                );
            }
        }

        unset($item);

        return $daftar;
    }

    /**
     * Daftar angket aktif yang dapat diisi oleh seorang penilai.
     *
     * @return list<array<string, mixed>>
     */
    public function daftarAngketPenilai(int $userId): array
    {
        return $this->daftarAngketPengguna($userId, 'penilai');
    }

    /**
     * Seluruh angket beserta jumlah aspek, butir, dan responden (admin).
     *
     * @return list<array<string, mixed>>
     */
    public function daftarAngket(): array
    {
        $daftar = (new AngketModel())->orderBy('id', 'DESC')->findAll();

        $aspekModel     = new AngketAspekModel();
        $itemModel      = new AngketItemModel();
        $respondenModel = new AngketRespondenModel();

        foreach ($daftar as &$item) {
            $id = (int) $item['id'];

            $item['jumlah_aspek']     = $aspekModel->where('angket_id', $id)->countAllResults();
            $item['jumlah_butir']     = $itemModel->where('angket_id', $id)->countAllResults();
            $item['jumlah_responden'] = $respondenModel->where('angket_id', $id)->countAllResults();
            $item['label_kelompok']   = self::LABEL_KELOMPOK[$item['kelompok_responden']] ?? $item['kelompok_responden'];
        }

        unset($item);

        return $daftar;
    }

    /**
     * Mengambil angket beserta aspek dan butir yang tersusun.
     *
     * @return array<string, mixed>|null
     */
    public function angketTerstruktur(int $angketId): ?array
    {
        $angket = (new AngketModel())->find($angketId);

        if ($angket === null) {
            return null;
        }

        $aspek = (new AngketAspekModel())
            ->where('angket_id', $angketId)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $items = (new AngketItemModel())
            ->where('angket_id', $angketId)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $perAspek = [];

        foreach ($aspek as &$barisAspek) {
            $barisAspek['items'] = [];
            $perAspek[(int) $barisAspek['id']] = &$barisAspek;
        }

        unset($barisAspek);

        $tanpaAspek = [];
        $ideal      = 0.0;

        foreach ($items as $barisItem) {
            $ideal += (float) $barisItem['skala_max'];
            $idAspek = (int) $barisItem['aspek_id'];

            if (isset($perAspek[$idAspek])) {
                $perAspek[$idAspek]['items'][] = $barisItem;
            } else {
                $tanpaAspek[] = $barisItem;
            }
        }

        return [
            'angket'      => $angket,
            'aspek'       => $aspek,
            'item'        => $items,
            'tanpa_aspek' => $tanpaAspek,
            'ideal'       => $ideal,
        ];
    }

    /**
     * Responden milik seorang pengguna pada seluruh angket.
     *
     * @return list<array<string, mixed>>
     */
    public function respondenPengguna(int $userId): array
    {
        return (new AngketRespondenModel())
            ->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    /**
     * Riwayat pengisian angket seorang penilai.
     *
     * @return list<array<string, mixed>>
     */
    public function riwayatPenilai(int $userId): array
    {
        $baris = (new AngketRespondenModel())
            ->select('angket_responden.*, angket.kode, angket.judul, angket.status AS status_angket, angket.kelompok_responden')
            ->join('angket', 'angket.id = angket_responden.angket_id')
            ->where('angket_responden.user_id', $userId)
            ->orderBy('angket_responden.id', 'DESC')
            ->findAll();

        $idealCache = [];

        foreach ($baris as &$item) {
            $angketId = (int) $item['angket_id'];

            if (! isset($idealCache[$angketId])) {
                $idealCache[$angketId] = (new AngketItemModel())->totalSkorIdeal($angketId);
            }

            $persentase = $this->hitungPersentase(
                (new AngketJawabanModel())->totalSkor((int) $item['id']),
                $idealCache[$angketId]
            );

            $item['persentase']      = $persentase;
            $item['kategori']        = $this->kategori($persentase);
            $item['label_kelompok']  = self::LABEL_KELOMPOK[$item['kelompok_responden']] ?? $item['kelompok_responden'];
            $interpretasi            = $this->interpretasi($persentase, (string) $item['kelompok_responden']);
            $item['fokus']           = $interpretasi['fokus'];
            $item['interpretasi']   = $interpretasi;
            $item['nama_tampil']     = (int) $item['is_anonim'] === 1
                ? 'Responden Anonim'
                : (string) ($item['nama_responden'] ?? 'Responden');
        }

        unset($item);

        return $baris;
    }

    /**
     * Mencari responden milik pengguna pada satu angket.
     *
     * @return array<string, mixed>|null
     */
    public function respondenPenggunaAngket(int $userId, int $angketId): ?array
    {
        return (new AngketRespondenModel())
            ->where('user_id', $userId)
            ->where('angket_id', $angketId)
            ->first();
    }

    /**
     * Menghitung persentase kelayakan.
     */
    public function hitungPersentase(float $aktual, float $ideal): float
    {
        if ($ideal <= 0.0) {
            return 0.0;
        }

        return round(($aktual / $ideal) * 100, 2);
    }

    /**
     * Menentukan kategori kelayakan dari persentase.
     *
     * @return array<string, mixed>|null
     */
    public function kategori(float $persentase): ?array
    {
        return (new KategoriKelayakanModel())->tentukanKategori($persentase);
    }

    /**
     * Label kelompok responden yang dapat ditampilkan secara konsisten.
     */
    public function labelKelompok(?string $kelompok = null): string
    {
        $kunci = strtolower(trim((string) ($kelompok ?? '')));

        return self::LABEL_KELOMPOK[$kunci] ?? $kunci;
    }

    /**
     * Interpretasi dinamis hasil kelayakan berdasarkan kelompok responden.
     *
     * Pesan ditentukan oleh kelompok responden karena setiap kelompok punya
     * induksi penilaian yang berbeda (ahli materi: substansi dan isi materi;
     * ahli media: desain, tampilan, navigasi, dan fungsionalitas media; guru:
     * kepraktisan dan kesesuaian penggunaan produk; siswa: kemudahan, daya
     * tarik, dan pengalaman penggunaan).
     *
     * @return array{kelompok: string, fokus: string, kategori: array<string, mixed>|null, nama_kategori: string, persentase: float, teks: string}
     */
    public function interpretasi(float $persentase, string $kelompok = 'ahli_materi'): array
    {
        $kategori = $this->kategori($persentase);
        $kunci     = strtolower(trim($kelompok));
        $data      = self::INTERPRETASI_KELOMPOK[$kunci] ?? self::INTERPRETASI_KELOMPOK['ahli_materi'];
        $namaKategori = strtolower((string) ($kategori['nama'] ?? ''));

        return [
            'kelompok'       => $kunci,
            'fokus'          => (string) $data['fokus'],
            'kategori'       => $kategori,
            'nama_kategori' => (string) ($kategori['nama'] ?? ''),
            'persentase'     => $persentase,
            'teks'           => (string) ($data['kategori'][$namaKategori] ?? $data['fallback']),
        ];
    }

    /**
     * Menyimpan jawaban angket seorang pengguna sesuai kelompoknya.
     *
     * @param array<int|string, mixed> $skor Skor per `angket_item.id`.
     *
     * @return array{berhasil: bool, pesan: string, responden_id: int|null}
     */
    public function simpan(int $angketId, int $userId, string $nama, array $skor, string $saran = '', bool $anonim = false): array
    {
        $angket = (new AngketModel())->find($angketId);

        if ($angket === null) {
            return $this->gagal('Angket tidak ditemukan.');
        }

        if ((string) $angket['status'] !== 'aktif') {
            return $this->gagal('Angket tidak sedang aktif sehingga tidak dapat diisi.');
        }

        $pengguna = (new UsersModel())->find($userId);

        if ($pengguna === null) {
            return $this->gagal('Akun pengguna tidak ditemukan.');
        }

        if (! in_array(
            (string) $angket['kelompok_responden'],
            self::kelompokUntukPeran((string) $pengguna['role']),
            true
        )) {
            return $this->gagal('Angket ini bukan untuk kelompok Anda.');
        }

        if ($this->respondenPenggunaAngket($userId, $angketId) !== null) {
            return $this->gagal('Anda sudah mengisi angket ini.');
        }

        $items = (new AngketItemModel())
            ->where('angket_id', $angketId)
            ->orderBy('urutan', 'ASC')
            ->findAll();

        if ($items === []) {
            return $this->gagal('Angket belum memiliki butir pernyataan.');
        }

        $bersih = [];

        foreach ($items as $item) {
            $id     = (int) $item['id'];
            $nilai  = $skor[$id] ?? null;

            if ($nilai === null || $nilai === '' || ! is_numeric($nilai)) {
                return $this->gagal('Seluruh butir pernyataan wajib dijawab.');
            }

            $nilai = (int) $nilai;

            if ($nilai < (int) $item['skala_min'] || $nilai > (int) $item['skala_max']) {
                return $this->gagal('Skor jawaban harus berada di antara ' . $item['skala_min'] . ' dan ' . $item['skala_max'] . '.');
            }

            $bersih[$id] = $nilai;
        }

        $this->db->transBegin();

        try {
            $responden = new AngketRespondenModel();
            $responden->insert([
                'angket_id'       => $angketId,
                'user_id'         => $userId,
                'kelompok'        => $angket['kelompok_responden'],
                'nama_responden'  => $nama === '' ? 'Responden' : $nama,
                'is_anonim'       => $anonim ? 1 : 0,
                'saran'           => $saran,
                'tanggal_mengisi' => date('Y-m-d H:i:s'),
                'is_demo'         => 0,
            ]);

            $respondenId = (int) $responden->insertID();

            if ($respondenId <= 0) {
                throw new \RuntimeException('Gagal menyimpan data responden.');
            }

            $jawaban = new AngketJawabanModel();

            foreach ($bersih as $itemId => $nilai) {
                $jawaban->insert([
                    'responden_id' => $respondenId,
                    'item_id'      => $itemId,
                    'skor'         => $nilai,
                    'is_demo'      => 0,
                ]);
            }

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Gagal menyimpan jawaban angket.');
            }

            $this->db->transCommit();

            return [
                'berhasil'     => true,
                'pesan'        => 'Jawaban angket berhasil disimpan.',
                'responden_id' => $respondenId,
            ];
        } catch (\Throwable $galat) {
            $this->db->transRollback();

            return $this->gagal('Jawaban angket gagal disimpan: ' . $galat->getMessage());
        }
    }

    /**
     * Rekap lengkap sebuah angket: responden, aspek, butir, dan ringkasan.
     *
     * @return array<string, mixed>
     */
    public function rekap(int $angketId): array
    {
        $struktur = $this->angketTerstruktur($angketId);

        if ($struktur === null) {
            return $this->rekapKosong();
        }

        $angket    = $struktur['angket'];
        $aspek     = $struktur['aspek'];
        $items     = $struktur['item'];
        $ideal     = (float) $struktur['ideal'];
        $responden = (new AngketRespondenModel())
            ->where('angket_id', $angketId)
            ->orderBy('tanggal_mengisi', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $petaJawaban = $this->petaJawaban(array_map(static fn (array $baris): int => (int) $baris['id'], $responden));
        $itemById    = [];

        foreach ($items as $item) {
            $itemById[(int) $item['id']] = $item;
        }

        $idealAspek = [];

        foreach ($aspek as $barisAspek) {
            $idAspek = (int) $barisAspek['id'];
            $idealAspek[$idAspek] = 0.0;

            foreach ($barisAspek['items'] as $barisItem) {
                $idealAspek[$idAspek] += (float) $barisItem['skala_max'];
            }
        }

        $baris      = [];
        $totalAktual = 0.0;
        $daftarPersen = [];

        foreach ($responden as $dataResponden) {
            $respondenId = (int) $dataResponden['id'];
            $jawaban     = $petaJawaban[$respondenId] ?? [];
            $aktual      = 0.0;

            foreach ($items as $item) {
                $itemId = (int) $item['id'];

                if (isset($jawaban[$itemId])) {
                    $aktual += (float) $jawaban[$itemId];
                }
            }

            $persentase   = $this->hitungPersentase($aktual, $ideal);
            $kategori     = $this->kategori($persentase);
            $interpretasi = $this->interpretasi($persentase, (string) $dataResponden['kelompok']);

            $totalAktual += $aktual;
            $daftarPersen[] = $persentase;

            $baris[] = [
                'responden'      => $dataResponden,
                'nama_tampil'    => (int) $dataResponden['is_anonim'] === 1
                    ? 'Responden Anonim'
                    : (string) ($dataResponden['nama_responden'] ?? 'Responden'),
                'kelompok'       => $dataResponden['kelompok'],
                'label_kelompok' => self::LABEL_KELOMPOK[strtolower((string) $dataResponden['kelompok'])] ?? (string) ($dataResponden['kelompok'] ?? ''),
                'tanggal'        => $dataResponden['tanggal_mengisi'],
                'saran'          => $dataResponden['saran'],
                'jawaban'        => $jawaban,
                'total_aktual'   => $aktual,
                'total_ideal'    => $ideal,
                'persentase'     => $persentase,
                'kategori'       => $kategori,
                'fokus'          => $interpretasi['fokus'],
                'interpretasi'  => $interpretasi,
            ];
        }

        $jumlahResponden = count($baris);
        $idealGabungan   = $ideal * $jumlahResponden;
        $persenGabungan  = $this->hitungPersentase($totalAktual, $idealGabungan);
        $rataPersen      = $daftarPersen === [] ? 0.0 : round(array_sum($daftarPersen) / count($daftarPersen), 2);

        // Rekap per aspek.
        $rekapAspek = [];

        foreach ($aspek as $barisAspek) {
            $idAspek    = (int) $barisAspek['id'];
            $aktualAspek = 0.0;

            foreach ($baris as $dataBaris) {
                foreach ($barisAspek['items'] as $barisItem) {
                    $itemId = (int) $barisItem['id'];

                    if (isset($dataBaris['jawaban'][$itemId])) {
                        $aktualAspek += (float) $dataBaris['jawaban'][$itemId];
                    }
                }
            }

            $idealApekGabungan = $idealAspek[$idAspek] * $jumlahResponden;
            $persenAspek       = $this->hitungPersentase($aktualAspek, $idealApekGabungan);

            $rekapAspek[] = [
                'aspek'          => $barisAspek,
                'total_aktual'   => $aktualAspek,
                'total_ideal'    => $idealApekGabungan,
                'persentase'     => $persenAspek,
                'kategori'       => $jumlahResponden > 0 ? $this->kategori($persenAspek) : null,
                'interpretasi'   => $jumlahResponden > 0 ? $this->interpretasi($persenAspek, (string) $angket['kelompok_responden']) : null,
            ];
        }

        // Rekap per butir.
        $rekapButir = [];

        foreach ($items as $barisItem) {
            $itemId      = (int) $barisItem['id'];
            $aktualButir = 0.0;
            $jumlahJawab = 0;

            foreach ($baris as $dataBaris) {
                if (isset($dataBaris['jawaban'][$itemId])) {
                    $aktualButir += (float) $dataBaris['jawaban'][$itemId];
                    $jumlahJawab++;
                }
            }

            $idealButir = (float) $barisItem['skala_max'] * $jumlahResponden;

            $rekapButir[] = [
                'item'         => $barisItem,
                'jumlah_jawab' => $jumlahJawab,
                'rata_skor'    => $jumlahJawab === 0 ? 0.0 : round($aktualButir / $jumlahJawab, 2),
                'total_aktual' => $aktualButir,
                'total_ideal'  => $idealButir,
                'persentase'   => $this->hitungPersentase($aktualButir, $idealButir),
            ];
        }

        return [
            'angket'            => $angket,
            'baris'             => $baris,
            'aspek'             => $rekapAspek,
            'butir'             => $rekapButir,
            'jumlah_responden'  => $jumlahResponden,
            'total_aktual'      => $totalAktual,
            'total_ideal'       => $idealGabungan,
            'persentase'        => $persenGabungan,
            'rata_persentase'   => $rataPersen,
            'kategori'          => $jumlahResponden > 0 ? $this->kategori($persenGabungan) : null,
            'label_kelompok'    => self::LABEL_KELOMPOK[$angket['kelompok_responden']] ?? $angket['kelompok_responden'],
            'fokus'             => $jumlahResponden > 0 ? $this->interpretasi($persenGabungan, (string) $angket['kelompok_responden'])['fokus'] : '',
            'interpretasi'     => $jumlahResponden > 0 ? $this->interpretasi($persenGabungan, (string) $angket['kelompok_responden']) : null,
        ];
    }

    /**
     * Rekap hasil satu responden pada sebuah angket.
     *
     * @return array<string, mixed>|null
     */
    public function hasilResponden(int $angketId, int $respondenId): ?array
    {
        $struktur = $this->angketTerstruktur($angketId);

        if ($struktur === null) {
            return null;
        }

        $responden = (new AngketRespondenModel())->find($respondenId);

        if ($responden === null || (int) $responden['angket_id'] !== $angketId) {
            return null;
        }

        $jawaban = $this->petaJawaban([$respondenId])[$respondenId] ?? [];
        $ideal   = (float) $struktur['ideal'];
        $aktual  = 0.0;

        foreach ($struktur['item'] as $barisItem) {
            $itemId = (int) $barisItem['id'];

            if (isset($jawaban[$itemId])) {
                $aktual += (float) $jawaban[$itemId];
            }
        }

        $aspek = [];

        foreach ($struktur['aspek'] as $barisAspek) {
            $aktualAspek = 0.0;
            $idealAspek  = 0.0;
            $butir       = [];

            foreach ($barisAspek['items'] as $barisItem) {
                $itemId = (int) $barisItem['id'];
                $skor   = isset($jawaban[$itemId]) ? (int) $jawaban[$itemId] : null;

                $aktualAspek += $skor === null ? 0.0 : (float) $skor;
                $idealAspek  += (float) $barisItem['skala_max'];

                $butir[] = [
                    'item' => $barisItem,
                    'skor' => $skor,
                ];
            }

            $persenAspek = $this->hitungPersentase($aktualAspek, $idealAspek);

            $aspek[] = [
                'aspek'        => $barisAspek,
                'butir'        => $butir,
                'total_aktual' => $aktualAspek,
                'total_ideal'  => $idealAspek,
                'persentase'   => $persenAspek,
                'kategori'     => $this->kategori($persenAspek),
            ];
        }

        $persentase = $this->hitungPersentase($aktual, $ideal);
        $interpretasi = $this->interpretasi($persentase, (string) ($struktur['angket']['kelompok_responden'] ?? 'ahli_materi'));

        return [
            'angket'      => $struktur['angket'],
            'responden'   => $responden,
            'nama_tampil' => (int) $responden['is_anonim'] === 1 ? 'Responden Anonim' : (string) ($responden['nama_responden'] ?? 'Responden'),
            'aspek'       => $aspek,
            'total_aktual' => $aktual,
            'total_ideal'  => $ideal,
            'persentase'   => $persentase,
            'kategori'     => $interpretasi['kategori'],
            'label_kelompok' => self::LABEL_KELOMPOK[strtolower((string) ($struktur['angket']['kelompok_responden'] ?? ''))] ?? (string) ($struktur['angket']['kelompok_responden'] ?? ''),
            'fokus'        => $interpretasi['fokus'],
            'interpretasi' => $interpretasi,
        ];
    }

    /**
     * Struktur rekap kosong.
     *
     * @return array<string, mixed>
     */
    public function rekapKosong(): array
    {
        return [
            'angket'           => null,
            'baris'            => [],
            'aspek'            => [],
            'butir'            => [],
            'jumlah_responden' => 0,
            'total_aktual'     => 0.0,
            'total_ideal'      => 0.0,
            'persentase'       => 0.0,
            'rata_persentase'  => 0.0,
            'kategori'         => null,
            'label_kelompok'   => '-',
            'fokus'            => '',
            'interpretasi'     => null,
        ];
    }

    /**
     * Peta jawaban [responden_id][item_id] = skor.
     *
     * @param list<int> $respondenIds
     *
     * @return array<int, array<int, int>>
     */
    protected function petaJawaban(array $respondenIds): array
    {
        if ($respondenIds === []) {
            return [];
        }

        $baris = (new AngketJawabanModel())
            ->whereIn('responden_id', $respondenIds)
            ->findAll();

        $peta = [];

        foreach ($baris as $jawaban) {
            $peta[(int) $jawaban['responden_id']][(int) $jawaban['item_id']] = (int) $jawaban['skor'];
        }

        return $peta;
    }

    /**
     * Persentase seorang responden berdasarkan ideal yang diberikan.
     */
    protected function persentaseResponden(int $respondenId, float $ideal): float
    {
        return $this->hitungPersentase((new AngketJawabanModel())->totalSkor($respondenId), $ideal);
    }

    /**
     * Hasil kegagalan penyimpanan.
     *
     * @return array{berhasil: bool, pesan: string, responden_id: null}
     */
    protected function gagal(string $pesan): array
    {
        return [
            'berhasil'     => false,
            'pesan'        => $pesan,
            'responden_id' => null,
        ];
    }
}
