<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model lampiran berkas pada materi.
 */
class MateriLampiranModel extends Model
{
    protected $table          = 'materi_lampiran';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'materi_id',
        'nama_file',
        'path',
        'tipe',
        'ukuran',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'materi_id' => 'required|is_natural_no_zero|exists[materi.id]',
            'nama_file' => 'required|max_length[255]',
            'path'      => 'required|max_length[255]',
            'tipe'      => 'permit_empty|max_length[50]',
            'ukuran'    => 'required|is_natural_no_zero|greater_than_equal_to[0]',
        ];
    }

    /**
     * Relasi ke materi.
     */
    public function materi()
    {
        return $this->belongsTo('MateriModel', 'materi_id');
    }
}
