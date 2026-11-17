<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model opsi jawaban (A sampai D) beserta penanda kunci jawaban.
 *
 * Pilihan ganda menggunakan empat opsi (A sampai D), benar salah
 * menggunakan dua opsi, sedangkan isian dan esai tidak memakai opsi.
 */
class SoalOpsiModel extends Model
{
    protected $table          = 'soal_opsi';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'soal_id',
        'label',
        'isi',
        'is_kunci',
        'urutan',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'soal_id'  => 'required|is_natural_no_zero|exists[soal.id]',
            'label'    => 'required|in_list[A,B,C,D]',
            'isi'      => 'required|max_length[1000]',
            'is_kunci' => 'required|in_list[0,1]',
            'urutan'   => 'permit_empty|is_natural_no_zero|greater_than_equal_to[1]',
        ];
    }

    /**
     * Relasi ke soal.
     */
    public function soal()
    {
        return $this->belongsTo('SoalModel', 'soal_id');
    }

    /**
     * Opsi jawaban pada sebuah soal, urut sesuai urutan tampil.
     *
     * @return list<array<string, mixed>>
     */
    public function opsiBySoal(int $soalId): array
    {
        return $this->where('soal_id', $soalId)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Opsi yang menjadi kunci jawaban pada sebuah soal.
     *
     * @return array<string, mixed>|null
     */
    public function opsiKunci(int $soalId): ?array
    {
        return $this->where('soal_id', $soalId)->where('is_kunci', 1)->first();
    }

    /**
     * Memeriksa apakah label opsi sudah dipakai oleh opsi lain pada soal
     * yang sama.
     */
    public function labelDipakai(int $soalId, string $label, ?int $abaikanId = null): bool
    {
        $builder = $this->where('soal_id', $soalId)->where('label', $label);

        if ($abaikanId !== null) {
            $builder->where('id !=', $abaikanId);
        }

        return $builder->countAllResults() > 0;
    }
}
