<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model butir pernyataan angket (skala Likert 1 sampai 5).
 */
class AngketItemModel extends Model
{
    protected $table          = 'angket_item';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'angket_id',
        'aspek_id',
        'pertanyaan',
        'skala_min',
        'skala_max',
        'bobot',
        'urutan',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'angket_id'   => 'required|is_natural_no_zero|exists[angket.id]',
            'aspek_id'    => 'required|is_natural_no_zero|exists[angket_aspek.id]',
            'pertanyaan'  => 'required|max_length[500]',
            'skala_min'   => 'required|is_natural_no_zero|greater_than_equal_to[1]',
            'skala_max'   => 'required|is_natural_no_zero|less_than_equal_to[5]',
            'bobot'       => 'required|numeric|greater_than_equal_to[0]',
            'urutan'      => 'required|is_natural_no_zero|greater_than_equal_to[1]',
        ];
    }

    /**
     * Relasi ke angket.
     */
    public function angket()
    {
        return $this->belongsTo('AngketModel', 'angket_id');
    }

    /**
     * Relasi ke aspek.
     */
    public function aspek()
    {
        return $this->belongsTo('AngketAspekModel', 'aspek_id');
    }

    /**
     * Total skor ideal (jumlah skala maksimal) seluruh butir angket.
     */
    public function totalSkorIdeal(int $angketId): float
    {
        $jumlah = $this->selectSum('skala_max', 'total')->where('angket_id', $angketId)->first();

        return (float) ($jumlah['total'] ?? 0);
    }
}
