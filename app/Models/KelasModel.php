<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model kelas (kelas 1 sampai 6).
 */
class KelasModel extends Model
{
    protected $table          = 'kelas';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'nama',
        'tingkat',
        'wali_kelas_id',
        'ruangan',
        'kurikulum',
    ];

    /**
     * Aturan validasi.
     *
     * Pemeriksaan keunikan memakai id record yang sedang diubah sehingga
     * data boleh diubah tanpa mengganti kolom uniknya, tetapi tetap
     * ditolak bila nilai baru milik record lain.
     *
     * @param int|null $id ID record saat proses ubah data.
     */
    public function rules(?int $id = null): array
    {
        $abaikan = $id === null ? '' : (int) $id;

        return [
            'nama'    => "required|max_length[20]|is_unique[kelas.nama,id,{$abaikan}]",
            'tingkat' => 'permit_empty|max_length[20]',
        ];
    }

    /**
     * Relasi ke siswa pada kelas ini.
     */
    public function siswa()
    {
        return $this->hasMany('SiswaModel', 'kelas_id');
    }

    /**
     * Relasi ke materi.
     */
    public function materi()
    {
        return $this->hasMany('MateriModel', 'kelas_id');
    }

    /**
     * Relasi ke kuis.
     */
    public function kuis()
    {
        return $this->hasMany('KuisModel', 'kelas_id');
    }
}
