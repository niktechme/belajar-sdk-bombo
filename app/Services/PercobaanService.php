<?php

namespace App\Services;

use App\Models\KuisModel;
use App\Models\KuisSoalModel;
use App\Models\PercobaanJawabanModel;
use App\Models\PercobaanModel;
use App\Models\SoalKunciModel;
use App\Models\SoalModel;
use App\Models\SoalOpsiModel;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Layanan pengerjaan asesmen oleh siswa.
 *
 * ATURAN MULAI PERCOBAAN:
 * - Pemeriksaan batas percobaan dilakukan dalam satu transaksi dengan
 *   `SELECT ... FOR UPDATE` pada baris kuis, sehingga dua klik ganda tidak
 *   menghasilkan dua percobaan.
 * - Bila sudah ada percobaan berstatus `berjalan` milik siswa tersebut,
 *   percobaan itu dilanjutkan (bukan dibuat baru).
 * - Batas percobaan tidak boleh terlampaui.
 *
 * ATURAN TENGGAT:
 * - Tenggat = waktu lebih awal antara (`started_at` + `kuis.durasi_menit`) dan
 *   `kuis.tanggal_selesai`, dihitung di PHP memakai zona waktu aplikasi.
 * - Jawaban tidak lagi dapat disimpan setelah waktu habis (toleransi 10
 *   detik untuk Autosave).
 *
 * ATURAN PENUTUPAN MALAS (tanpa cron):
 * - Saat percobaan diakses atau rekap dibuka, percobaan yang sudah melewati
 *   batas waktu otomatis diselesaikan (`habis_waktu`) dan dinilai.
 * - Perintah `php spark percobaan:tutup` merupakan pelengkap.
 */
class PercobaanService
{
    protected ConnectionInterface $db;
    protected PercobaanModel $percobaan;
    protected PercobaanJawabanModel $jawaban;
    protected KuisModel $kuis;
    protected KuisSoalModel $kuisSoal;
    protected SoalModel $soal;
    protected SoalOpsiModel $opsi;
    protected SoalKunciModel $kunci;
    protected PerhitunganNilaiService $perhitungan;

    public function __construct()
    {
        $this->db          = db_connect();
        $this->percobaan   = new PercobaanModel();
        $this->jawaban     = new PercobaanJawabanModel();
        $this->kuis        = new KuisModel();
        $this->kuisSoal    = new KuisSoalModel();
        $this->soal        = new SoalModel();
        $this->opsi        = new SoalOpsiModel();
        $this->kunci       = new SoalKunciModel();
        $this->perhitungan = new PerhitunganNilaiService();
    }

    // -----------------------------------------------------------------------
    // Mulai dan lanjutkan percobaan
    // -----------------------------------------------------------------------

    /**
     * Memulai atau melanjutkan percobaan kuis seorang siswa.
     *
     * @return array<string, mixed>
     */
    public function mulaiPercobaan(int $kuisId, int $siswaId): array
    {
        $this->db->transStart();

        try {
            // Kunci baris kuis agar pemeriksaan batas percobaan bersifat atomik.
            $kuis = $this->db->query(
                'SELECT id, judul, durasi_menit, tanggal_selesai, tanggal_mulai, batas_percobaan, '
                . 'status, jumlah_soal, acak_soal FROM kuis WHERE id = ? FOR UPDATE',
                [$kuisId]
            )->getRowArray();

            if ($kuis === null) {
                $this->db->transRollback();

                return $this->gagal('Kuis tidak ditemukan.');
            }

            if ((string) $kuis['status'] !== 'dipublikasikan') {
                $this->db->transRollback();

                return $this->gagal('Kuis ini belum tersedia untuk dikerjakan.');
            }

            $sekarang = PercobaanModel::sekarang();

            if (! empty($kuis['tanggal_mulai']) && $sekarang < (string) $kuis['tanggal_mulai']) {
                $this->db->transRollback();

                return $this->gagal('Kuis ini belum dimulai.');
            }

            if (! empty($kuis['tanggal_selesai']) && $sekarang > (string) $kuis['tanggal_selesai']) {
                $this->db->transRollback();

                return $this->gagal('Kuis ini sudah berakhir.');
            }

            // Percobaan yang sedang berjalan (baris dikunci).
            $berjalan = $this->db->query(
                'SELECT * FROM percobaan WHERE kuis_id = ? AND siswa_id = ? AND status = ? FOR UPDATE',
                [$kuisId, $siswaId, 'berjalan']
            )->getRowArray();

            if ($berjalan !== null) {
                if (PercobaanModel::lewatBatas($berjalan)) {
                    $this->db->transRollback();

                    // Penutupan malas: percobaan yang lewat waktu diselesaikan.
                    $this->tutupPercobaanTerlambat($siswaId, $kuisId);

                    return $this->gagal('Waktu pengerjaan kuis ini telah habis.');
                }

                $this->db->transCommit();

                return [
                    'berhasil' => true,
                    'pesan'    => 'Percobaan dilanjutkan.',
                    'galat'    => [],
                    'id'       => (int) $berjalan['id'],
                    'percobaan' => $berjalan,
                    'lanjut'   => true,
                ];
            }

            // Jumlah percobaan yang sudah pernah dilakukan.
            $jumlah = (int) $this->db->query(
                'SELECT COUNT(*) AS jumlah FROM percobaan WHERE kuis_id = ? AND siswa_id = ?',
                [$kuisId, $siswaId]
            )->getRowArray()['jumlah'];

            if ($jumlah >= (int) $kuis['batas_percobaan']) {
                $this->db->transRollback();

                return $this->gagal('Batas percobaan untuk kuis ini telah tercapai.');
            }

            $awal  = PercobaanModel::sekarang();
            $batas  = PercobaanModel::hitungBatasWaktu(
                $awal,
                (int) $kuis['durasi_menit'],
                $kuis['tanggal_selesai'] === null ? null : (string) $kuis['tanggal_selesai']
            );

            $jumlahSoal = (int) $this->db->table('kuis_soal')
                ->where('kuis_id', $kuisId)
                ->countAllResults();

            $this->db->table('percobaan')->insert([
                'kuis_id'         => $kuisId,
                'siswa_id'        => $siswaId,
                'nomor_percobaan' => $jumlah + 1,
                'started_at'      => $awal,
                'finished_at'     => null,
                'durasi_detik'    => 0,
                'jumlah_soal'     => $jumlahSoal,
                'total_benar'     => 0,
                'total_salah'     => 0,
                'nilai'           => 0,
                'status'          => 'berjalan',
                'batas_waktu'     => $batas,
            ]);

            $percobaanId = (int) $this->db->insertID();

            $this->db->transCommit();

            $percobaan = $this->percobaan->find($percobaanId);

            return [
                'berhasil'  => true,
                'pesan'     => 'Percobaan dimulai.',
                'galat'     => [],
                'id'        => $percobaanId,
                'percobaan' => $percobaan,
                'lanjut'    => false,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return $this->gagal('Gagal memulai percobaan: ' . $e->getMessage());
        }
    }

    // -----------------------------------------------------------------------
    // Lembar jawaban percobaan
    // -----------------------------------------------------------------------

    /**
     * Menyiapkan baris jawaban untuk seluruh soal pada percobaan.
     *
     * Urutan soal dan opsi disimpan **per percobaan** pada
     * `percobaan_jawaban.urutan_soal` dan `percobaan_jawaban.urutan_opsi`
     * sehingga tidak berubah ketika halaman dimuat ulang. Pengacakan hanya
     * dilakukan sekali, yaitu saat baris jawaban pertama kali dibuat.
     *
     * @return array<string, mixed>
     */
    public function siapkanLembarJawaban(int $percobaanId): array
    {
        $percobaan = $this->percobaan->find($percobaanId);

        if ($percobaan === null) {
            return $this->gagal('Percobaan tidak ditemukan.');
        }

        $kuis = $this->kuis->find((int) $percobaan['kuis_id']);

        if ($kuis === null) {
            return $this->gagal('Kuis tidak ditemukan.');
        }

        $kuisSoal = $this->db->table('kuis_soal')
            ->where('kuis_id', (int) $kuis['id'])
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if ($kuisSoal === []) {
            return $this->gagal('Kuis ini belum memiliki soal.');
        }

        $tersimpan = $this->db->table('percobaan_jawaban')
            ->where('percobaan_id', $percobaanId)
            ->orderBy('urutan_soal', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $idTersimpan = array_map(static fn (array $baris): int => (int) $baris['soal_id'], $tersimpan);
        $urutanAwal  = 1;

        if ($tersimpan !== []) {
            $urutanAwal = (int) max(array_map(static fn (array $baris): int => (int) $baris['urutan_soal'], $tersimpan)) + 1;
        }

        $sisa = array_values(array_filter(
            $kuisSoal,
            static fn (array $baris): bool => ! in_array((int) $baris['soal_id'], $idTersimpan, true)
        ));

        if ($sisa === []) {
            return $this->berhasil('Lembar jawaban sudah siap.', $percobaanId);
        }

        // Pemilihan soal hanya dilakukan saat lembar masih kosong. Bila
        // sebagian sudah tersimpan (mis. percobaan lama), soal yang belum ada
        // ditambahkan mengikuti urutan komposisi kuis tanpa melebihi
        // `kuis.jumlah_soal`. Baris yang sudah tersimpan tidak pernah diubah
        // agar urutan soal dan opsi tetap permanen.
        $batas = (int) $kuis['jumlah_soal'];
        $acak  = $tersimpan === [] && (int) $kuis['acak_soal'] === 1;

        if ($batas > 0) {
            $kurang = $batas - count($tersimpan);

            if ($kurang <= 0) {
                return $this->berhasil('Lembar jawaban sudah siap.', $percobaanId);
            }

            if ($acak) {
                shuffle($sisa);
            }

            if (count($sisa) > $kurang) {
                $sisa = array_slice($sisa, 0, $kurang);
            }
        } elseif ($acak) {
            shuffle($sisa);
        }

        $baris = [];
        $urutan = $urutanAwal;

        foreach ($sisa as $komposisi) {
            $soalId = (int) $komposisi['soal_id'];
            $kodeOpsi = null;

            if ((int) $kuis['acak_opsi'] === 1) {
                $jumlahOpsi = count($this->opsi->opsiBySoal($soalId));
                $kodeOpsi   = self::kodePermutasiAcak($jumlahOpsi);
            }

            $sekarang = PercobaanModel::sekarang();

            $baris[] = [
                'percobaan_id' => $percobaanId,
                'soal_id'      => $soalId,
                'opsi_id'      => null,
                'is_benar'     => 0,
                'skor'         => 0,
                'durasi_detik' => 0,
                'urutan_soal'  => $urutan,
                'urutan_opsi'  => $kodeOpsi,
                'jawaban_teks' => null,
                'created_at'   => $sekarang,
                'updated_at'   => $sekarang,
            ];

            $urutan++;
        }

        // `ignore` mencegah galat duplikat bila dua permintaan datang
        // bersamaan (klik ganda atau muat ulang cepat).
        $this->db->table('percobaan_jawaban')->ignore(true)->insertBatch($baris);

        $jumlahSoal = (int) $this->db->table('percobaan_jawaban')
            ->where('percobaan_id', $percobaanId)
            ->countAllResults();

        $this->db->table('percobaan')->where('id', $percobaanId)->update([
            'jumlah_soal' => $jumlahSoal,
            'updated_at'  => PercobaanModel::sekarang(),
        ]);

        return $this->berhasil('Lembar jawaban disiapkan.', $percobaanId);
    }

    /**
     * Daftar soal pada sebuah percobaan beserta opsi dan jawaban siswa.
     *
     * @param bool $sertakanKunci Sertakan penanda kunci jawaban dan pembahasan
     *                            (hanya untuk guru dan halaman hasil siswa).
     *
     * @return array{percobaan: array<string, mixed>, kuis: array<string, mixed>, soal: list<array<string, mixed>>}|null
     */
    public function soalPercobaan(int $percobaanId, bool $sertakanKunci = false): ?array
    {
        $percobaan = $this->percobaan->find($percobaanId);

        if ($percobaan === null) {
            return null;
        }

        $kuis = $this->kuis->find((int) $percobaan['kuis_id']);

        if ($kuis === null) {
            return null;
        }

        $jawaban = $this->db->table('percobaan_jawaban')
            ->where('percobaan_id', $percobaanId)
            ->orderBy('urutan_soal', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $daftar = [];

        foreach ($jawaban as $baris) {
            $soal = $this->soal->find((int) $baris['soal_id']);

            if ($soal === null) {
                continue;
            }

            $opsi = self::urutkanOpsi(
                $this->opsi->opsiBySoal((int) $soal['id']),
                $baris['urutan_opsi'] === null ? null : (int) $baris['urutan_opsi']
            );

            if (! $sertakanKunci) {
                foreach ($opsi as &$satuOpsi) {
                    unset($satuOpsi['is_kunci']);
                }

                unset($satuOpsi);

                $soal['pembahasan'] = null;
            }

            $daftar[] = [
                'jawaban' => $baris,
                'soal'    => $soal,
                'opsi'    => $opsi,
            ];
        }

        return [
            'percobaan' => $percobaan,
            'kuis'      => $kuis,
            'soal'      => $daftar,
        ];
    }

    /**
     * Mengacak urutan opsi secara stabil dengan menyimpan kode permutasi.
     *
     * Kode 1..n! cukup untuk seluruh kemungkinan urutan dua sampai empat opsi
     * dan disimpan pada kolom INT `percobaan_jawaban.urutan_opsi`.
     */
    public static function kodePermutasiAcak(int $jumlah): ?int
    {
        if ($jumlah < 2) {
            return null;
        }

        return random_int(1, self::faktorial($jumlah));
    }

    /**
     * Mengurutkan opsi sesuai kode permutasi yang tersimpan.
     *
     * @param list<array<string, mixed>> $opsi
     *
     * @return list<array<string, mixed>>
     */
    public static function urutkanOpsi(array $opsi, ?int $kode): array
    {
        usort($opsi, static function (array $a, array $b): int {
            return [(int) ($a['urutan'] ?? 0), (int) ($a['id'] ?? 0)] <=> [(int) ($b['urutan'] ?? 0), (int) ($b['id'] ?? 0)];
        });

        $jumlah = count($opsi);

        if ($kode === null || $jumlah < 2) {
            return $opsi;
        }

        $total   = self::faktorial($jumlah);
        $peringkat = max(0, min($total - 1, $kode - 1));

        $tersedia = range(0, $jumlah - 1);
        $hasil    = [];

        for ($i = 0; $i < $jumlah; $i++) {
            $faktorial = self::faktorial($jumlah - 1 - $i);
            $indeks    = intdiv($peringkat, $faktorial);
            $peringkat %= $faktorial;

            $dipilih = $tersedia[$indeks];

            unset($tersedia[$indeks]);
            $tersedia = array_values($tersedia);

            $hasil[] = $opsi[$dipilih];
        }

        return $hasil;
    }

    /**
     * Faktorial bilangan kecil (dipakai untuk kode permutasi opsi).
     */
    private static function faktorial(int $n): int
    {
        $hasil = 1;

        for ($i = 2; $i <= $n; $i++) {
            $hasil *= $i;
        }

        return $hasil;
    }

    // -----------------------------------------------------------------------
    // Autosave jawaban
    // -----------------------------------------------------------------------

    /**
     * Menyimpan jawaban siswa (Autosave) memakai upsert pada batasan UNIQUE
     * (percobaan_id, soal_id).
     *
     * Jawaban ditolak apabila percobaan tidak berstatus `berjalan` atau waktu
     * pengerjaan sudah habis (toleransi 10 detik).
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function simpanJawaban(int $percobaanId, int $soalId, array $data): array
    {
        $percobaan = $this->percobaan->find($percobaanId);

        if ($percobaan === null) {
            return $this->gagal('Percobaan tidak ditemukan.');
        }

        if ((string) $percobaan['status'] !== 'berjalan') {
            return $this->gagal('Percobaan ini sudah berakhir sehingga jawaban tidak dapat disimpan.');
        }

        if (PercobaanModel::lewatBatas($percobaan, PercobaanModel::TOLERANSI_DETIK)) {
            // Penutupan malas: selesaikan percobaan yang lewat waktu.
            $this->selesaikanPercobaan($percobaanId, 'habis_waktu');

            return $this->gagal('Waktu pengerjaan telah habis sehingga jawaban tidak dapat disimpan.');
        }

        $soal = $this->soal->find($soalId);

        if ($soal === null) {
            return $this->gagal('Soal tidak ditemukan.');
        }

        // Soal harus benar-benar bagian dari kuis pada percobaan ini.
        $anggota = $this->db->table('kuis_soal')
            ->where('kuis_id', (int) $percobaan['kuis_id'])
            ->where('soal_id', $soalId)
            ->countAllResults();

        if ($anggota === 0) {
            return $this->gagal('Soal tersebut bukan bagian dari kuis ini.');
        }

        $opsiId      = isset($data['opsi_id']) && $data['opsi_id'] !== '' ? (int) $data['opsi_id'] : null;
        $jawabanTeks = isset($data['jawaban_teks']) ? (string) $data['jawaban_teks'] : null;

        if ($opsiId !== null) {
            $opsi = $this->opsi->find($opsiId);

            if ($opsi === null || (int) $opsi['soal_id'] !== $soalId) {
                return $this->gagal('Opsi jawaban tidak sesuai dengan soal ini.');
            }
        }

        // Penilaian otomatis (pilihan ganda, benar salah, dan isian).
        $penilaian = $this->nilaiOtomatis($percobaan, $soal, $opsiId, $jawabanTeks);

        // Urutan soal dan opsi yang sudah tersimpan tidak boleh berubah.
        $tersimpan = $this->db->table('percobaan_jawaban')
            ->where('percobaan_id', $percobaanId)
            ->where('soal_id', $soalId)
            ->get()
            ->getRowArray();

        $urutanSoal = $tersimpan === null
            ? (int) ($data['urutan_soal'] ?? 0)
            : (int) $tersimpan['urutan_soal'];
        $urutanOpsi = $tersimpan === null
            ? (isset($data['urutan_opsi']) && $data['urutan_opsi'] !== '' ? (int) $data['urutan_opsi'] : null)
            : ($tersimpan['urutan_opsi'] === null ? null : (int) $tersimpan['urutan_opsi']);

        $baris = [
            'percobaan_id'    => $percobaanId,
            'soal_id'         => $soalId,
            'opsi_id'         => $opsiId,
            'jawaban_teks'    => $jawabanTeks,
            'is_benar'        => $penilaian['is_benar'],
            'skor'            => $penilaian['skor'],
            'durasi_detik'    => (int) ($data['durasi_detik'] ?? 0),
            'urutan_soal'     => $urutanSoal,
            'urutan_opsi'     => $urutanOpsi,
            'updated_at'      => PercobaanModel::sekarang(),
        ];

        // Upsert: batasan UNIQUE (percobaan_id, soal_id) dipakai.
        $this->db->table('percobaan_jawaban')->upsert($baris);

        return [
            'berhasil' => true,
            'pesan'    => 'Jawaban tersimpan.',
            'galat'    => [],
            'id'       => null,
            'nilai'    => $penilaian,
        ];
    }

    // -----------------------------------------------------------------------
    // Menyelesaikan percobaan
    // -----------------------------------------------------------------------

    /**
     * Menyelesaikan percobaan dan menghitung nilainya.
     *
     * @param string $status Status akhir (selesai atau habis_waktu).
     *
     * @return array<string, mixed>
     */
    public function selesaikanPercobaan(int $percobaanId, string $status = 'selesai'): array
    {
        $percobaan = $this->percobaan->find($percobaanId);

        if ($percobaan === null) {
            return $this->gagal('Percobaan tidak ditemukan.');
        }

        if ((string) $percobaan['status'] === 'berjalan') {
            $hasil = $this->perhitungan->hitung($percobaanId);

            $selesai = PercobaanModel::sekarang();

            $durasi = strtotime($selesai) - strtotime((string) $percobaan['started_at']);

            $statusAkhir = $hasil['menunggu_penilaian'] ? 'menunggu_penilaian' : $status;

            $this->db->table('percobaan')->where('id', $percobaanId)->update([
                'finished_at'  => $selesai,
                'durasi_detik' => $durasi > 0 ? $durasi : 0,
                'total_benar'  => $hasil['total_benar'],
                'total_salah'  => $hasil['total_salah'],
                'nilai'        => $hasil['nilai'],
                'status'       => $statusAkhir,
                'updated_at'   => $selesai,
            ]);

            $hasil['status'] = $statusAkhir;

            return [
                'berhasil' => true,
                'pesan'    => $statusAkhir === 'menunggu_penilaian'
                    ? 'Percobaan disimpan dan menunggu penilaian esai.'
                    : 'Percobaan selesai.',
                'galat'    => [],
                'id'       => $percobaanId,
                'hasil'    => $hasil,
            ];
        }

        $hasil = $this->perhitungan->hitung($percobaanId);

        return [
            'berhasil' => true,
            'pesan'    => 'Percobaan sudah berakhir.',
            'galat'    => [],
            'id'       => $percobaanId,
            'hasil'    => $hasil,
        ];
    }

    // -----------------------------------------------------------------------
    // Penutupan malas
    // -----------------------------------------------------------------------

    /**
     * Menutup percobaan yang sudah melewati batas waktu (penutupan malas).
     *
     * Dipanggil saat percobaan diakses atau rekap dibuka, serta oleh perintah
     * `php spark percobaan:tutup`.
     *
     * @return int Jumlah percobaan yang ditutup.
     */
    public function tutupPercobaanTerlambat(?int $siswaId = null, ?int $kuisId = null): int
    {
        $builder = $this->db->table('percobaan')
            ->where('status', 'berjalan')
            ->where('batas_waktu IS NOT NULL')
            ->where('batas_waktu <=', PercobaanModel::sekarang());

        if ($siswaId !== null) {
            $builder->where('siswa_id', $siswaId);
        }

        if ($kuisId !== null) {
            $builder->where('kuis_id', $kuisId);
        }

        $percobaan = $builder->get()->getResultArray();
        $ditutup   = 0;

        foreach ($percobaan as $baris) {
            $this->selesaikanPercobaan((int) $baris['id'], 'habis_waktu');

            $ditutup++;
        }

        return $ditutup;
    }

    /**
     * Memastikan percobaan milik siswa yang sedang dibuka masih berlaku.
     *
     * Bila waktu sudah habis, percobaan ditutup lebih dahulu.
     *
     * @return array<string, mixed>
     */
    public function bukaPercobaan(int $percobaanId, int $siswaId): array
    {
        $percobaan = $this->percobaan->find($percobaanId);

        if ($percobaan === null || (int) $percobaan['siswa_id'] !== $siswaId) {
            return $this->gagal('Percobaan tidak ditemukan.');
        }

        if ((string) $percobaan['status'] === 'berjalan' && PercobaanModel::lewatBatas($percobaan)) {
            $this->selesaikanPercobaan($percobaanId, 'habis_waktu');

            $percobaan = $this->percobaan->find($percobaanId);
        }

        return [
            'berhasil'  => true,
            'pesan'     => '',
            'galat'     => [],
            'id'        => $percobaanId,
            'percobaan' => $percobaan,
        ];
    }

    // -----------------------------------------------------------------------
    // Penilaian esai oleh guru
    // -----------------------------------------------------------------------

    /**
     * Menyimpan penilaian guru atas satu jawaban esai.
     *
     * Setelah nilai disimpan, nilai percobaan dihitung ulang.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function nilaiJawabanEsai(int $jawabanId, array $data, int $guruId): array
    {
        $jawaban = $this->jawaban->find($jawabanId);

        if ($jawaban === null) {
            return $this->gagal('Jawaban tidak ditemukan.');
        }

        $soal = $this->soal->find((int) $jawaban['soal_id']);

        if ($soal === null || (string) $soal['jenis'] !== 'esai') {
            return $this->gagal('Penilaian manual hanya berlaku untuk soal bertipe esai.');
        }

        $percobaan = $this->percobaan->find((int) $jawaban['percobaan_id']);

        if ($percobaan === null) {
            return $this->gagal('Percobaan tidak ditemukan.');
        }

        $skor = (float) ($data['skor'] ?? 0);
        $bobot = (float) $soal['bobot'];

        if ($skor < 0 || $skor > $bobot) {
            return $this->gagal('Skor harus berada antara 0 dan ' . $bobot . '.');
        }

        $this->db->table('percobaan_jawaban')->where('id', $jawabanId)->update([
            'skor'         => $skor,
            'is_benar'     => $skor > 0 ? 1 : 0,
            'catatan_guru' => isset($data['catatan_guru']) ? (string) $data['catatan_guru'] : null,
            'dinilai_oleh' => $guruId,
            'dinilai_pada' => PercobaanModel::sekarang(),
            'updated_at'   => PercobaanModel::sekarang(),
        ]);

        // Nilai percobaan dihitung ulang.
        $hasil = $this->perhitungan->hitung((int) $percobaan['id']);

        $status = (string) $percobaan['status'];

        if ($status === 'menunggu_penilaian' || $status === 'dinilai' || $status === 'selesai' || $status === 'habis_waktu') {
            $statusBaru = $hasil['menunggu_penilaian'] ? 'menunggu_penilaian' : 'dinilai';

            $this->db->table('percobaan')->where('id', (int) $percobaan['id'])->update([
                'total_benar' => $hasil['total_benar'],
                'total_salah' => $hasil['total_salah'],
                'nilai'       => $hasil['nilai'],
                'status'      => $statusBaru,
                'updated_at'  => PercobaanModel::sekarang(),
            ]);

            $hasil['status'] = $statusBaru;
        }

        return [
            'berhasil' => true,
            'pesan'    => 'Penilaian esai tersimpan.',
            'galat'    => [],
            'id'       => $jawabanId,
            'hasil'    => $hasil,
        ];
    }

    // -----------------------------------------------------------------------
    // Pembantu
    // -----------------------------------------------------------------------

    /**
     * Menghitung nilai otomatis sebuah jawaban.
     *
     * - Pilihan ganda dan benar salah: benar bila opsi yang dipilih adalah
     *   opsi kunci.
     * - Isian: benar bila jawaban sama dengan salah satu kunci isian.
     * - Esai: dinilai guru, sehingga otomatis bernilai nol.
     *
     * @param array<string, mixed>       $percobaan
     * @param array<string, mixed>       $soal
     *
     * @return array{is_benar: int, skor: float}
     */
    private function nilaiOtomatis(array $percobaan, array $soal, ?int $opsiId, ?string $jawabanTeks): array
    {
        $jenis = (string) $soal['jenis'];

        if ($jenis === 'esai') {
            return ['is_benar' => 0, 'skor' => 0.0];
        }

        // Skor yang berlaku: kuis_soal.skor.
        $skor = (float) ($this->db->table('kuis_soal')
            ->select('skor')
            ->where('kuis_id', (int) $percobaan['kuis_id'])
            ->where('soal_id', (int) $soal['id'])
            ->get()
            ->getRowArray()['skor'] ?? 0.0);

        if ($jenis === 'isian') {
            $teks = trim((string) $jawabanTeks);

            if ($teks === '') {
                return ['is_benar' => 0, 'skor' => 0.0];
            }

            $benar = $this->kunci->jawabanBenar((int) $soal['id'], $teks);

            return ['is_benar' => $benar ? 1 : 0, 'skor' => $benar ? $skor : 0.0];
        }

        // Pilihan ganda dan benar salah.
        if ($opsiId === null) {
            return ['is_benar' => 0, 'skor' => 0.0];
        }

        $opsi = $this->opsi->find($opsiId);

        if ($opsi === null || (int) $opsi['soal_id'] !== (int) $soal['id']) {
            return ['is_benar' => 0, 'skor' => 0.0];
        }

        $benar = (int) $opsi['is_kunci'] === 1;

        return ['is_benar' => $benar ? 1 : 0, 'skor' => $benar ? $skor : 0.0];
    }

    /**
     * Hasil gagal.
     *
     * @return array<string, mixed>
     */
    private function gagal(string $pesan): array
    {
        return [
            'berhasil' => false,
            'pesan'    => $pesan,
            'galat'    => [],
            'id'       => null,
        ];
    }

    /**
     * Hasil berhasil.
     *
     * @return array<string, mixed>
     */
    private function berhasil(string $pesan, ?int $id = null): array
    {
        return [
            'berhasil' => true,
            'pesan'    => $pesan,
            'galat'    => [],
            'id'       => $id,
        ];
    }
}
