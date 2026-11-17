<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model mata pelajaran.
 */
class MataPelajaranModel extends Model
{
    protected $table          = 'mata_pelajaran';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'kode',
        'nama',
        'deskripsi',
    ];

    /**
     * Aturan validasi.
     *
     * @param int|null $id ID record saat proses ubah data.
     */
    public function rules(?int $id = null): array
    {
        $abaikan = $id === null ? '' : (int) $id;

        return [
            'kode'       => "required|max_length[20]|alpha_numeric_punct|is_unique[mata_pelajaran.kode,id,{$abaikan}]",
            'nama'       => "required|max_length[100]|is_unique[mata_pelajaran.nama,id,{$abaikan}]",
            'deskripsi'  => 'permit_empty|max_length[500]',
        ];
    }

    /**
     * Relasi ke materi.
     */
    public function materi()
    {
        return $this->hasMany('MateriModel', 'mapel_id');
    }

    /**
     * Relasi ke soal.
     */
    public function soal()
    {
        return $this->hasMany('SoalModel', 'mapel_id');
    }

    /**
     * Relasi ke kuis.
     */
    public function kuis()
    {
        return $this->hasMany('KuisModel', 'mapel_id');
    }

    /**
     * Relasi ke pengampu.
     */
    public function pengampu()
    {
        return $this->hasMany('PengampuModel', 'mapel_id');
    }
}
