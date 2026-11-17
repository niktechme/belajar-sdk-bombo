<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model aspek pada instrumen angket.
 */
class AngketAspekModel extends Model
{
    protected $table          = 'angket_aspek';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'angket_id',
        'nama_aspek',
        'deskripsi',
        'urutan',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'angket_id'   => 'required|is_natural_no_zero|exists[angket.id]',
            'nama_aspek'  => 'required|max_length[150]',
            'deskripsi'   => 'permit_empty|max_length[500]',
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
     * Relasi ke butir pernyataan.
     */
    public function item()
    {
        return $this->hasMany('AngketItemModel', 'aspek_id');
    }
}
