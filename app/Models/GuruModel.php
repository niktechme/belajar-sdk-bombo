<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model data guru.
 */
class GuruModel extends Model
{
    protected $table          = 'guru';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'user_id',
        'nip',
        'nuptk',
        'nik',
        'nama_lengkap',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'no_hp',
        'email',
        'foto',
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
            'nip'           => "permit_empty|max_length[30]|is_unique[guru.nip,id,{$abaikan}]",
            'nuptk'         => "permit_empty|max_length[30]|is_unique[guru.nuptk,id,{$abaikan}]",
            'nik'           => 'permit_empty|max_length[30]',
            'nama_lengkap'  => 'required|max_length[100]',
            'jenis_kelamin' => 'required|in_list[L,P]',
            'tempat_lahir'  => 'permit_empty|max_length[50]',
            'tanggal_lahir' => 'permit_empty|valid_date',
            'alamat'        => 'permit_empty|max_length[500]',
            'no_hp'         => 'permit_empty|max_length[20]',
            'email'         => 'permit_empty|valid_email|max_length[100]',
        ];
    }

    /**
     * Relasi ke akun pengguna.
     */
    public function user()
    {
        return $this->belongsTo('UsersModel', 'user_id');
    }

    /**
     * Relasi ke data pengampu.
     */
    public function pengampu()
    {
        return $this->hasMany('PengampuModel', 'guru_id');
    }

    /**
     * Relasi ke materi yang dibuat.
     */
    public function materi()
    {
        return $this->hasMany('MateriModel', 'guru_id');
    }
}
