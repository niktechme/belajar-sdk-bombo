<?php

namespace App\Services;

use App\Models\PercobaanModel;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Perhitungan nilai asesmen.
 *
 * ATURAN NILAI:
 * - Skor yang berlaku untuk sebuah soal pada sebuah kuis adalah `kuis_soal.skor`.
 * - Poin diperoleh = jumlah `percobaan_jawaban.skor` pada percobaan tersebut.
 * - Total poin = jumlah `kuis_soal.skor` untuk soal-soal pada kuis tersebut.
 * - Nilai akhir = (poin diperoleh / total poin) x 100, dibulatkan 2 desimal.
 * - Jawaban esai yang belum dinilai guru TIDAK dihitung sebagai benar maupun
 *   salah, dan tidak ikut masuk ke dalam poin. Percobaan yang demikian
 *   berstatus `menunggu_penilaian` dan nilainya belum final.
 * - Jawaban esai yang sudah dinilai dihitung: skor lebih besar dari nol
 *   berarti benar, selain itu salah.
 */
class PerhitunganNilaiService
{
    protected ConnectionInterface $db;
    protected PercobaanModel $percobaan;

    public function __construct()
    {
        $this->db        = db_connect();
        $this->percobaan = new PercobaanModel();
    }

    /**
     * Menghitung nilai sebuah percobaan beserta rinciannya.
     *
     * @return array{
     *     nilai: float,
     *     poin: float,
     *     total_poin: float,
     *     total_benar: int,
     *     total_salah: int,
     *     menunggu_penilaian: bool,
     *     jumlah_soal: int
     * }
     */
    public function hitung(int $percobaanId): array
    {
        $percobaan = $this->percobaan->find($percobaanId);

        $hasil = [
            'nilai'                => 0.0,
            'poin'                 => 0.0,
            'total_poin'           => 0.0,
            'total_benar'          => 0,
            'total_salah'          => 0,
            'menunggu_penilaian'   => false,
            'jumlah_soal'          => 0,
        ];

        if ($percobaan === null) {
            return $hasil;
        }

        $kuisId = (int) $percobaan['kuis_id'];

        // Total poin: jumlah skor kuis_soal untuk kuis tersebut.
        $totalPoin = (float) ($this->db->table('kuis_soal')
            ->select('COALESCE(SUM(skor), 0) AS total')
            ->where('kuis_id', $kuisId)
            ->get()
            ->getRowArray()['total']);

        // Jawaban siswa beserta tipe soalnya.
        $jawaban = $this->db->table('percobaan_jawaban')
            ->select('percobaan_jawaban.*, soal.jenis AS soal_jenis')
            ->join('soal', 'soal.id = percobaan_jawaban.soal_id')
            ->where('percobaan_jawaban.percobaan_id', $percobaanId)
            ->orderBy('percobaan_jawaban.urutan_soal', 'ASC')
            ->get()
            ->getResultArray();

        $poin        = 0.0;
        $totalBenar  = 0;
        $totalSalah  = 0;
        $menunggu    = false;
        $jumlahSoal  = 0;

        foreach ($jawaban as $jawabanData) {
            $jumlahSoal++;

            if ((string) $jawabanData['soal_jenis'] === 'esai') {
                // Esai belum dinilai: tidak dihitung benar/salah dan belum
                // masuk ke dalam poin.
                if ($jawabanData['dinilai_oleh'] === null) {
                    $menunggu = true;

                    continue;
                }

                $skor = (float) $jawabanData['skor'];
                $poin += $skor;

                if ($skor > 0) {
                    $totalBenar++;
                } else {
                    $totalSalah++;
                }

                continue;
            }

            $poin += (float) $jawabanData['skor'];

            if ((int) $jawabanData['is_benar'] === 1) {
                $totalBenar++;
            } else {
                $totalSalah++;
            }
        }

        $nilai = $totalPoin > 0 ? round(($poin / $totalPoin) * 100, 2) : 0.0;

        $hasil['nilai']              = $nilai;
        $hasil['poin']               = round($poin, 2);
        $hasil['total_poin']         = round($totalPoin, 2);
        $hasil['total_benar']        = $totalBenar;
        $hasil['total_salah']        = $totalSalah;
        $hasil['menunggu_penilaian'] = $menunggu;
        $hasil['jumlah_soal']        = $jumlahSoal;

        return $hasil;
    }

    /**
     * Nilai tertinggi dari seluruh percobaan seorang siswa pada sebuah kuis.
     *
     * Percobaan berstatus `menunggu_penilaian` tidak dihitung karena nilainya
     * belum final.
     */
    public function nilaiTertinggi(int $kuisId, int $siswaId): ?float
    {
        return $this->percobaan->nilaiTertinggi($kuisId, $siswaId);
    }
}
