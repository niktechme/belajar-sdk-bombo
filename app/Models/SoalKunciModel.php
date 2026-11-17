<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model kunci jawaban isian.
 *
 * Satu soal bertipe `isian` boleh memiliki satu atau beberapa kunci yang
 * diterima. Semua kunci disimpan dalam bentuk **ternormalisasi**:
 * - spasi di awal dan akhir dihapus (trim),
 * - huruf menjadi huruf kecil,
 * - spasi ganda dan spasi beruntun dirapatkan menjadi satu spasi.
 *
 * Perbandingan jawaban siswa terhadap kunci memakai `setara()`: untuk kunci
 * dan jawaban yang **sama-sama angka**, koma dan titik desimal dianggap sama
 * (contoh: "2,5" dianggap sama dengan "2.5").
 */
class SoalKunciModel extends Model
{
    protected $table          = 'soal_kunci';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'soal_id',
        'kunci',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'soal_id' => 'required|is_natural_no_zero|exists[soal.id]',
            'kunci'   => 'required|max_length[255]',
        ];
    }

    /**
     * Relasi ke soal pemilik kunci.
     */
    public function soal()
    {
        return $this->belongsTo('SoalModel', 'soal_id');
    }

    /**
     * Normalisasi teks kunci atau jawaban isian.
     */
    public static function normalisasi(string $teks): string
    {
        $teks = trim($teks);
        $teks = (string) preg_replace('/\s+/u', ' ', $teks);

        return mb_strtolower($teks, 'UTF-8');
    }

    /**
     * Memeriksa apakah teks merupakan bilangan (opsional desimal dengan koma
     * atau titik).
     */
    public static function adalahAngka(string $teks): bool
    {
        return (bool) preg_match('/^-?\d+(?:[.,]\d+)?$/u', $teks);
    }

    /**
     * Membandingkan kunci jawaban dengan jawaban yang diberikan siswa.
     *
     * - Setelah normalisasi, teks yang sama dianggap sama.
     * - Kunci dan jawaban yang sama-sama angka dibandingkan secara numerik,
     *   sehingga koma dan titik desimal dianggap sama.
     */
    public static function setara(string $kunci, string $jawaban): bool
    {
        $kunciNormal   = self::normalisasi($kunci);
        $jawabanNormal = self::normalisasi($jawaban);

        if ($kunciNormal === $jawabanNormal) {
            return true;
        }

        if (self::adalahAngka($kunciNormal) && self::adalahAngka($jawabanNormal)) {
            return (float) str_replace(',', '.', $kunciNormal) === (float) str_replace(',', '.', $jawabanNormal);
        }

        return false;
    }

    /**
     * Daftar kunci ternormalisasi pada sebuah soal.
     *
     * @return list<string>
     */
    public function kunciBySoal(int $soalId): array
    {
        $baris = $this->where('soal_id', $soalId)->orderBy('id', 'ASC')->findAll();

        return array_map(
            static fn (array $b): string => (string) $b['kunci'],
            $baris
        );
    }

    /**
     * Memeriksa apakah jawaban siswa sesuai dengan salah satu kunci.
     */
    public function jawabanBenar(int $soalId, string $jawaban): bool
    {
        foreach ($this->kunciBySoal($soalId) as $kunci) {
            if (self::setara($kunci, $jawaban)) {
                return true;
            }
        }

        return false;
    }
}
