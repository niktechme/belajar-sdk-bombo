<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model jawaban responden pada butir angket.
 */
class AngketJawabanModel extends Model
{
    protected $table          = 'angket_jawaban';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'responden_id',
        'item_id',
        'skor',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'responden_id' => 'required|is_natural_no_zero|exists[angket_responden.id]',
            'item_id'      => 'required|is_natural_no_zero|exists[angket_item.id]',
            'skor'         => 'required|is_natural_no_zero|greater_than_equal_to[1]|less_than_equal_to[5]',
        ];
    }

    /**
     * Relasi ke responden.
     */
    public function responden()
    {
        return $this->belongsTo('AngketRespondenModel', 'responden_id');
    }

    /**
     * Relasi ke butir pernyataan.
     */
    public function item()
    {
        return $this->belongsTo('AngketItemModel', 'item_id');
    }

    /**
     * Total skor aktual seorang responden pada sebuah angket.
     */
    public function totalSkor(int $respondenId): float
    {
        $jumlah = $this->selectSum('skor', 'total')->where('responden_id', $respondenId)->first();

        return (float) ($jumlah['total'] ?? 0);
    }
}
