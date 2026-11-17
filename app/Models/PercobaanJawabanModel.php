<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model jawaban siswa pada setiap percobaan kuis.
 *
 * ACUAN JAWABAN:
 * - Jawaban pilihan ganda, benar salah, dan isian disimpan pada `opsi_id`
 *   (opsi yang dipilih) atau `jawaban_teks` (isian dan esai).
 * - `jawaban_terpilih` (huruf label) merupakan kolom warisan dan tidak lagi
 *   dipakai sebagai acuan jawaban.
 * - `urutan_soal` dan `urutan_opsi` menyimpan urutan soal dan opsi **per
 *   percobaan** sehingga urutannya tetap sama ketika halaman dimuat ulang
 *   atau dilanjutkan.
 *
 * ATURAN SKOR:
 * - Skor setiap jawaban disimpan pada `skor` (otomatis maupun dari guru).
 * - Skor esai hanya diisi setelah guru menilai jawaban tersebut
 *   (`dinilai_oleh` dan `dinilai_pada` terisi).
 */
class PercobaanJawabanModel extends Model
{
    protected $table          = 'percobaan_jawaban';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'percobaan_id',
        'soal_id',
        'opsi_id',
        'jawaban_terpilih',
        'is_benar',
        'skor',
        'durasi_detik',
        'urutan_soal',
        'urutan_opsi',
        'jawaban_teks',
        'catatan_guru',
        'dinilai_oleh',
        'dinilai_pada',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'percobaan_id'     => 'required|is_natural_no_zero|exists[percobaan.id]',
            'soal_id'          => 'required|is_natural_no_zero|exists[soal.id]',
            'opsi_id'          => 'permit_empty|is_natural_no_zero|exists[soal_opsi.id]',
            'jawaban_terpilih' => 'permit_empty|in_list[A,B,C,D]',
            'is_benar'         => 'required|in_list[0,1]',
            'skor'             => 'required|numeric|greater_than_equal_to[0]',
            'durasi_detik'     => 'required|is_natural_no_zero|greater_than_equal_to[0]',
        ];
    }

    /**
     * Relasi ke percobaan.
     */
    public function percobaan()
    {
        return $this->belongsTo('PercobaanModel', 'percobaan_id');
    }

    /**
     * Relasi ke soal.
     */
    public function soal()
    {
        return $this->belongsTo('SoalModel', 'soal_id');
    }

    /**
     * Jawaban pada sebuah percobaan, urut sesuai urutan soal pada percobaan.
     *
     * @return list<array<string, mixed>>
     */
    public function jawabanByPercobaan(int $percobaanId): array
    {
        return $this->where('percobaan_id', $percobaanId)
            ->orderBy('urutan_soal', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Memeriksa apakah jawaban ini masih menunggu penilaian guru.
     */
    public static function menungguPenilaian(array $jawaban): bool
    {
        return ($jawaban['dinilai_oleh'] ?? null) === null;
    }
}
