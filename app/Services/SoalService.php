<?php

namespace App\Services;

use App\Models\KuisModel;
use App\Models\KuisSoalModel;
use App\Models\SoalKunciModel;
use App\Models\SoalModel;
use App\Models\SoalOpsiModel;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Pintu tunggal penulisan bank soal dan komposisi soal kuis.
 *
 * ATURAN PEMAKAIAN:
 * - SELURUH penulisan ke tabel `soal`, `soal_opsi`, `soal_kunci`, dan
 *   `kuis_soal` HARUS melalui layanan ini. Pengujian statis
 *   (`tests/uji-aturan-tulis.php`) memastikan tidak ada penulisan langsung
 *   dari controller, model, atau command di luar layanan ini.
 *
 * ATURAN KUNCIAN (soal terkunci):
 * - Soal terkunci apabila soal tersebut dipakai pada kuis yang sudah memiliki
 *   percobaan siswa.
 * - Dalam keadaan terkunci DILARANG: mengubah kunci jawaban, mengubah atau
 *   menghapus opsi, mengubah jenis soal, menghapus soal, serta mengubah atau
 *   menghapus komposisi soal pada kuis tersebut.
 * - Mengubah bobot soal tetap diperbolehkan, tetapi TIDAK mengubah
 *   `kuis_soal.skor` yang sudah tersimpan (skor kuis tidak pernah mengikuti
 *   perubahan bobot soal).
 *
 * SELURUH pemanggilan metode menghasilkan array dengan kunci:
 * - `berhasil` (bool), `pesan` (string), `galat` (list<string>), dan
 *   `id` (int|null) bila data berhasil disimpan.
 */
class SoalService
{
    protected SoalModel $soal;
    protected SoalOpsiModel $opsi;
    protected SoalKunciModel $kunci;
    protected KuisSoalModel $kuisSoal;
    protected KuisModel $kuis;
    protected ConnectionInterface $db;

    public function __construct()
    {
        $this->soal     = new SoalModel();
        $this->opsi     = new SoalOpsiModel();
        $this->kunci    = new SoalKunciModel();
        $this->kuisSoal = new KuisSoalModel();
        $this->kuis     = new KuisModel();
        $this->db       = db_connect();
    }

    // -----------------------------------------------------------------------
    // Soal
    // -----------------------------------------------------------------------

    /**
     * Menyimpan soal baru atau mengubah soal yang sudah ada.
     *
     * @param array<string, mixed>   $data  Data soal.
     * @param list<array<string,mixed>> $opsi  Daftar opsi jawaban (pilihan ganda/benar salah).
     * @param list<string>            $kunci Daftar kunci jawaban isian.
     * @param int|null                $id    Id soal saat mengubah, null saat membuat baru.
     *
     * @return array<string, mixed>
     */
    public function simpanSoal(array $data, array $opsi = [], array $kunci = [], ?int $id = null): array
    {
        $jenis = (string) ($data['jenis'] ?? 'pilihan_ganda');

        $soalTersimpan = $id === null ? null : $this->soal->find($id);

        if ($id !== null && $soalTersimpan === null) {
            return $this->gagal('Soal tidak ditemukan.');
        }

        $terkunci = $id !== null && $this->soal->terkunci($id);

        // 1. Validasi aturan bawaan (rules pada model).
        $galat = $this->validasiModel($data, $this->soal->rules($id));

        if ($galat !== []) {
            return $this->gagal('Data soal belum benar.', $galat);
        }

        // 2. Untuk soal terkunci, susunan opsi dan kunci tidak boleh berubah,
        //    sehingga validasi memakai susunan yang tersimpan.
        if ($terkunci) {
            if ($opsi === []) {
                $opsi = $this->opsi->opsiBySoal($id);
            }

            if ($kunci === []) {
                $kunci = $this->kunci->kunciBySoal($id);
            }
        }

        // 3. Validasi aturan per tipe soal.
        $galatTipe = $this->soal->validasiTipe($jenis, $opsi, $kunci);

        if ($galatTipe !== []) {
            return $this->gagal('Susunan soal belum sesuai.', $galatTipe);
        }

        $data['jenis'] = $jenis;

        $this->db->transStart();

        try {
            if ($id === null) {
                $this->soal->insert($data);

                $id = (int) $this->soal->insertID();
            } else {
                // Soal terkunci: jenis, kunci, dan opsi tidak boleh berubah.
                if ($terkunci) {
                    if ((string) $soalTersimpan['jenis'] !== $jenis) {
                        $this->db->transRollback();

                        return $this->gagal(
                            'Jenis soal tidak dapat diubah karena soal ini sudah dipakai pada kuis yang memiliki percobaan siswa.'
                        );
                    }

                    if ($this->opsiBerubah($id, $opsi)) {
                        $this->db->transRollback();

                        return $this->gagal(
                            'Opsi jawaban tidak dapat diubah karena soal ini sudah dipakai pada kuis yang memiliki percobaan siswa.'
                        );
                    }

                    if ($this->kunciBerubah($id, $kunci)) {
                        $this->db->transRollback();

                        return $this->gagal(
                            'Kunci jawaban tidak dapat diubah karena soal ini sudah dipakai pada kuis yang memiliki percobaan siswa.'
                        );
                    }
                }

                $this->soal->update($id, $data);
            }

            // 4. Opsi jawaban hanya berlaku untuk pilihan ganda dan benar salah.
            //    Untuk soal terkunci, opsi dan kunci TIDAK ditulis ulang
            //    (supaya id opsi lama tetap berlaku pada jawaban siswa).
            if (! $terkunci) {
                if (SoalModel::memakaiOpsi($jenis)) {
                    $this->gantiOpsi($id, $opsi);
                } elseif ($opsi !== []) {
                    $this->db->transRollback();

                    return $this->gagal('Soal ' . $jenis . ' tidak boleh memiliki opsi jawaban.');
                }

                // 5. Kunci jawaban isian.
                if ($jenis === 'isian') {
                    $this->gantiKunci($id, $kunci);
                } elseif ($kunci !== []) {
                    $this->db->transRollback();

                    return $this->gagal('Soal ' . $jenis . ' tidak boleh memiliki kunci jawaban isian.');
                }
            }

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return $this->gagal('Gagal menyimpan soal: ' . $e->getMessage());
        }

        return $this->berhasil('Soal berhasil disimpan.', $id);
    }

    /**
     * Menghapus soal beserta opsi dan kuncinya.
     *
     * @return array<string, mixed>
     */
    public function hapusSoal(int $id): array
    {
        $soal = $this->soal->find($id);

        if ($soal === null) {
            return $this->gagal('Soal tidak ditemukan.');
        }

        if ($this->soal->terkunci($id)) {
            return $this->gagal(
                'Soal tidak dapat dihapus karena soal ini sudah dipakai pada kuis yang memiliki percobaan siswa.'
            );
        }

        $this->db->transStart();
        $this->db->table('soal_kunci')->where('soal_id', $id)->delete();
        $this->db->table('soal_opsi')->where('soal_id', $id)->delete();
        $this->db->table('soal')->where('id', $id)->delete();
        $this->db->transComplete();

        return $this->berhasil('Soal berhasil dihapus.', $id);
    }

    // -----------------------------------------------------------------------
    // Opsi jawaban
    // -----------------------------------------------------------------------

    /**
     * Menyimpan satu opsi jawaban (menambah atau mengubah).
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function simpanOpsi(int $soalId, array $data, ?int $opsiId = null): array
    {
        $soal = $this->soal->find($soalId);

        if ($soal === null) {
            return $this->gagal('Soal tidak ditemukan.');
        }

        if (! SoalModel::memakaiOpsi((string) $soal['jenis'])) {
            return $this->gagal('Soal ' . $soal['jenis'] . ' tidak boleh memiliki opsi jawaban.');
        }

        if ($this->soal->terkunci($soalId)) {
            return $this->gagal(
                'Opsi jawaban tidak dapat diubah karena soal ini sudah dipakai pada kuis yang memiliki percobaan siswa.'
            );
        }

        $data['soal_id'] = $soalId;
        $data['label']  = strtoupper(trim((string) ($data['label'] ?? '')));

        $galat = $this->validasiModel($data, $this->opsi->rules($opsiId));

        if ($galat !== []) {
            return $this->gagal('Opsi jawaban belum benar.', $galat);
        }

        if ($this->opsi->labelDipakai($soalId, $data['label'], $opsiId)) {
            return $this->gagal('Label opsi ' . $data['label'] . ' sudah dipakai pada soal ini.');
        }

        $data['is_kunci'] = (int) ($data['is_kunci'] ?? 0);
        $data['urutan']   = (int) ($data['urutan'] ?? ($opsiId === null ? $this->urutanOpsiBerikutnya($soalId) : 1));

        $this->db->transStart();

        try {
            if ($opsiId === null) {
                $this->opsi->insert($data);

                $opsiId = (int) $this->opsi->insertID();
            } else {
                $this->opsi->update($opsiId, $data);
            }

            // Hanya satu opsi kunci jawaban pada pilihan ganda dan benar salah.
            if ($data['is_kunci'] === 1) {
                $this->db->table('soal_opsi')
                    ->where('soal_id', $soalId)
                    ->where('id !=', $opsiId)
                    ->update(['is_kunci' => 0]);
            }

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return $this->gagal('Gagal menyimpan opsi jawaban: ' . $e->getMessage());
        }

        return $this->berhasil('Opsi jawaban berhasil disimpan.', $opsiId);
    }

    /**
     * Menghapus satu opsi jawaban.
     *
     * @return array<string, mixed>
     */
    public function hapusOpsi(int $opsiId): array
    {
        $opsi = $this->opsi->find($opsiId);

        if ($opsi === null) {
            return $this->gagal('Opsi jawaban tidak ditemukan.');
        }

        $soalId = (int) $opsi['soal_id'];

        if ($this->soal->terkunci($soalId)) {
            return $this->gagal(
                'Opsi jawaban tidak dapat dihapus karena soal ini sudah dipakai pada kuis yang memiliki percobaan siswa.'
            );
        }

        $this->db->table('soal_opsi')->where('id', $opsiId)->delete();

        return $this->berhasil('Opsi jawaban berhasil dihapus.', $opsiId);
    }

    // -----------------------------------------------------------------------
    // Kunci jawaban isian
    // -----------------------------------------------------------------------

    /**
     * Menyimpan kunci jawaban isian (kunci disimpan dalam bentuk ternormalisasi).
     *
     * @return array<string, mixed>
     */
    public function simpanKunci(int $soalId, string $kunci): array
    {
        $soal = $this->soal->find($soalId);

        if ($soal === null) {
            return $this->gagal('Soal tidak ditemukan.');
        }

        if ((string) $soal['jenis'] !== 'isian') {
            return $this->gagal('Kunci jawaban isian hanya berlaku untuk soal bertipe isian.');
        }

        if ($this->soal->terkunci($soalId)) {
            return $this->gagal(
                'Kunci jawaban tidak dapat diubah karena soal ini sudah dipakai pada kuis yang memiliki percobaan siswa.'
            );
        }

        $kunciNormal = SoalKunciModel::normalisasi($kunci);

        if ($kunciNormal === '') {
            return $this->gagal('Kunci jawaban tidak boleh kosong.');
        }

        $sudahAda = $this->kunci->where('soal_id', $soalId)->where('kunci', $kunciNormal)->first();

        if ($sudahAda !== null) {
            return $this->gagal('Kunci jawaban tersebut sudah ada pada soal ini.');
        }

        $this->kunci->insert([
            'soal_id' => $soalId,
            'kunci'   => $kunciNormal,
        ]);

        return $this->berhasil('Kunci jawaban berhasil disimpan.', (int) $this->kunci->insertID());
    }

    /**
     * Menghapus satu kunci jawaban isian.
     *
     * @return array<string, mixed>
     */
    public function hapusKunci(int $kunciId): array
    {
        $kunci = $this->kunci->find($kunciId);

        if ($kunci === null) {
            return $this->gagal('Kunci jawaban tidak ditemukan.');
        }

        if ($this->soal->terkunci((int) $kunci['soal_id'])) {
            return $this->gagal(
                'Kunci jawaban tidak dapat dihapus karena soal ini sudah dipakai pada kuis yang memiliki percobaan siswa.'
            );
        }

        $this->db->table('soal_kunci')->where('id', $kunciId)->delete();

        return $this->berhasil('Kunci jawaban berhasil dihapus.', $kunciId);
    }

    // -----------------------------------------------------------------------
    // Komposisi soal pada kuis
    // -----------------------------------------------------------------------

    /**
     * Menambahkan soal ke dalam kuis.
     *
     * Skor yang berlaku diambil dari `soal.bobot` bila parameter skor tidak
     * diisi. Skor kuis tidak pernah mengikuti perubahan bobot soal.
     *
     * @return array<string, mixed>
     */
    public function tambahSoalKeKuis(int $kuisId, int $soalId, ?int $urutan = null, ?float $skor = null): array
    {
        $kuis = $this->kuis->find($kuisId);
        $soal = $this->soal->find($soalId);

        if ($kuis === null || $soal === null) {
            return $this->gagal('Kuis atau soal tidak ditemukan.');
        }

        if ($this->kuis->terkunci($kuisId)) {
            return $this->gagal(
                'Komposisi soal tidak dapat diubah karena kuis ini sudah memiliki percobaan siswa.'
            );
        }

        if ($this->kuisSoal->where('kuis_id', $kuisId)->where('soal_id', $soalId)->first() !== null) {
            return $this->gagal('Soal tersebut sudah ada pada kuis ini.');
        }

        $data = [
            'kuis_id' => $kuisId,
            'soal_id' => $soalId,
            'urutan'  => $urutan ?? $this->urutanSoalBerikutnya($kuisId),
            'skor'    => $skor ?? (float) $soal['bobot'],
        ];

        $galat = $this->validasiModel($data, $this->kuisSoal->rules());

        if ($galat !== []) {
            return $this->gagal('Komposisi soal belum benar.', $galat);
        }

        $this->kuisSoal->insert($data);

        return $this->berhasil('Soal berhasil ditambahkan ke kuis.', (int) $this->kuisSoal->insertID());
    }

    /**
     * Mengubah urutan dan skor soal pada kuis.
     *
     * @return array<string, mixed>
     */
    public function ubahSoalDiKuis(int $kuisSoalId, ?int $urutan = null, ?float $skor = null): array
    {
        $kuisSoal = $this->kuisSoal->find($kuisSoalId);

        if ($kuisSoal === null) {
            return $this->gagal('Komposisi soal tidak ditemukan.');
        }

        if ($this->kuis->terkunci((int) $kuisSoal['kuis_id'])) {
            return $this->gagal(
                'Komposisi soal tidak dapat diubah karena kuis ini sudah memiliki percobaan siswa.'
            );
        }

        $data = [];

        if ($urutan !== null) {
            $data['urutan'] = $urutan;
        }

        if ($skor !== null) {
            $data['skor'] = $skor;
        }

        if ($data === []) {
            return $this->gagal('Tidak ada perubahan yang disimpan.');
        }

        $galat = $this->validasiModel($data, $this->kuisSoal->rules($kuisSoalId));

        if ($galat !== []) {
            return $this->gagal('Komposisi soal belum benar.', $galat);
        }

        $this->kuisSoal->update($kuisSoalId, $data);

        return $this->berhasil('Komposisi soal berhasil diperbarui.', $kuisSoalId);
    }

    /**
     * Menghapus soal dari komposisi kuis.
     *
     * @return array<string, mixed>
     */
    public function hapusSoalDariKuis(int $kuisSoalId): array
    {
        $kuisSoal = $this->kuisSoal->find($kuisSoalId);

        if ($kuisSoal === null) {
            return $this->gagal('Komposisi soal tidak ditemukan.');
        }

        if ($this->kuis->terkunci((int) $kuisSoal['kuis_id'])) {
            return $this->gagal(
                'Komposisi soal tidak dapat diubah karena kuis ini sudah memiliki percobaan siswa.'
            );
        }

        $this->db->table('kuis_soal')->where('id', $kuisSoalId)->delete();

        return $this->berhasil('Soal berhasil dilepas dari kuis.', $kuisSoalId);
    }

    // -----------------------------------------------------------------------
    // Pemeriksaan kuncian
    // -----------------------------------------------------------------------

    /**
     * Memeriksa apakah soal sedang terkunci.
     */
    public function soalTerkunci(int $soalId): bool
    {
        return $this->soal->terkunci($soalId);
    }

    /**
     * Memeriksa apakah kuis sedang terkunci (sudah memiliki percobaan).
     */
    public function kuisTerkunci(int $kuisId): bool
    {
        return $this->kuis->terkunci($kuisId);
    }

    /**
     * Memeriksa apakah susunan opsi yang dikirim berbeda dari opsi tersimpan.
     *
     * @param list<array<string, mixed>> $opsiBaru
     */
    private function opsiBerubah(int $soalId, array $opsiBaru): bool
    {
        $tersimpan = [];

        foreach ($this->opsi->opsiBySoal($soalId) as $opsi) {
            $tersimpan[$opsi['label']] = [
                'isi'      => trim((string) $opsi['isi']),
                'is_kunci' => (int) $opsi['is_kunci'],
            ];
        }

        $baru = [];

        foreach ($opsiBaru as $opsi) {
            $baru[strtoupper(trim((string) ($opsi['label'] ?? '')))] = [
                'isi'      => trim((string) ($opsi['isi'] ?? '')),
                'is_kunci' => (int) ($opsi['is_kunci'] ?? 0),
            ];
        }

        ksort($tersimpan);
        ksort($baru);

        return $tersimpan !== $baru;
    }

    /**
     * Memeriksa apakah susunan kunci yang dikirim berbeda dari kunci tersimpan.
     *
     * @param list<string> $kunciBaru
     */
    private function kunciBerubah(int $soalId, array $kunciBaru): bool
    {
        $tersimpan = $this->kunci->kunciBySoal($soalId);
        $baru      = [];

        foreach ($kunciBaru as $kunci) {
            $baru[] = SoalKunciModel::normalisasi((string) $kunci);
        }

        sort($tersimpan);
        sort($baru);

        return $tersimpan !== $baru;
    }

    /**
     * Mengganti seluruh opsi jawaban sebuah soal.
     *
     * @param list<array<string, mixed>> $opsi
     */
    private function gantiOpsi(int $soalId, array $opsi): void
    {
        $this->db->table('soal_opsi')->where('soal_id', $soalId)->delete();

        $urutan = 1;

        foreach ($opsi as $data) {
            $this->db->table('soal_opsi')->insert([
                'soal_id'  => $soalId,
                'label'    => strtoupper(trim((string) ($data['label'] ?? ''))),
                'isi'      => trim((string) ($data['isi'] ?? '')),
                'is_kunci' => (int) ($data['is_kunci'] ?? 0),
                'urutan'   => (int) ($data['urutan'] ?? $urutan),
                'is_demo'  => (int) ($data['is_demo'] ?? 0),
            ]);

            $urutan++;
        }
    }

    /**
     * Mengganti seluruh kunci jawaban isian sebuah soal.
     *
     * @param list<string> $kunci
     */
    private function gantiKunci(int $soalId, array $kunci): void
    {
        $this->db->table('soal_kunci')->where('soal_id', $soalId)->delete();

        $terpakai = [];

        foreach ($kunci as $isi) {
            $normal = SoalKunciModel::normalisasi((string) $isi);

            if ($normal === '' || in_array($normal, $terpakai, true)) {
                continue;
            }

            $terpakai[] = $normal;

            $this->db->table('soal_kunci')->insert([
                'soal_id' => $soalId,
                'kunci'   => $normal,
            ]);
        }
    }

    /**
     * Urutan opsi berikutnya pada sebuah soal.
     */
    private function urutanOpsiBerikutnya(int $soalId): int
    {
        $tertinggi = (int) $this->db->table('soal_opsi')
            ->selectMax('urutan')
            ->where('soal_id', $soalId)
            ->get()
            ->getRowArray()['urutan'];

        return $tertinggi + 1;
    }

    /**
     * Urutan soal berikutnya pada sebuah kuis.
     */
    private function urutanSoalBerikutnya(int $kuisId): int
    {
        $tertinggi = (int) $this->db->table('kuis_soal')
            ->selectMax('urutan')
            ->where('kuis_id', $kuisId)
            ->get()
            ->getRowArray()['urutan'];

        return $tertinggi + 1;
    }

    /**
     * Menjalankan validasi rules model.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $rules
     *
     * @return list<string>
     */
    private function validasiModel(array $data, array $rules): array
    {
        $validasi = service('validation');
        $validasi->reset();
        $validasi->setRules($rules);

        if ($validasi->run($data)) {
            return [];
        }

        return $validasi->getErrors();
    }

    /**
     * Hasil gagal.
     *
     * @param list<string> $galat
     *
     * @return array<string, mixed>
     */
    private function gagal(string $pesan, array $galat = []): array
    {
        return [
            'berhasil' => false,
            'pesan'    => $pesan,
            'galat'    => $galat,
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
