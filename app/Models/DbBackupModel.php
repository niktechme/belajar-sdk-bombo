<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model riwayat pencadangan basis data.
 */
class DbBackupModel extends Model
{
    protected $table          = 'db_backup';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'nama_file',
        'path',
        'ukuran',
        'dibuat_oleh',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'nama_file'  => 'required|max_length[255]',
            'path'       => 'required|max_length[255]',
            'ukuran'     => 'required|is_natural_no_zero|greater_than_equal_to[0]',
            'dibuat_oleh' => 'permit_empty|is_natural_no_zero|exists[users.id]',
        ];
    }

    /**
     * Relasi ke pembuat cadangan.
     */
    public function pembuat()
    {
        return $this->belongsTo('UsersModel', 'dibuat_oleh');
    }
}
