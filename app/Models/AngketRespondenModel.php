<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model responden angket.
 */
class AngketRespondenModel extends Model
{
    protected $table          = 'angket_responden';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'angket_id',
        'user_id',
        'kelompok',
        'nama_responden',
        'is_anonim',
        'saran',
        'tanggal_mengisi',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'angket_id'      => 'required|is_natural_no_zero|exists[angket.id]',
            'kelompok'       => 'required|in_list[ahli_materi,ahli_media,guru,siswa]',
            'nama_responden' => 'permit_empty|max_length[150]',
            'is_anonim'      => 'required|in_list[0,1]',
            'saran'          => 'permit_empty|max_length[1000]',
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
     * Relasi ke jawaban yang diberikan.
     */
    public function jawaban()
    {
        return $this->hasMany('AngketJawabanModel', 'responden_id');
    }
}
