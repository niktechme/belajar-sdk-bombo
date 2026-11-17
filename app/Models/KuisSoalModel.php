<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model komposisi soal pada kuis.
 */
class KuisSoalModel extends Model
{
    protected $table          = 'kuis_soal';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'kuis_id',
        'soal_id',
        'urutan',
        'skor',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'kuis_id' => 'required|is_natural_no_zero|exists[kuis.id]',
            'soal_id' => 'required|is_natural_no_zero|exists[soal.id]',
            'urutan'  => 'required|is_natural_no_zero|greater_than_equal_to[1]',
            'skor'    => 'required|numeric|greater_than_equal_to[0]',
        ];
    }

    /**
     * Relasi ke kuis.
     */
    public function kuis()
    {
        return $this->belongsTo('KuisModel', 'kuis_id');
    }

    /**
     * Relasi ke soal.
     */
    public function soal()
    {
        return $this->belongsTo('SoalModel', 'soal_id');
    }
}
