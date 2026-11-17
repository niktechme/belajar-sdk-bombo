<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model akun pengguna (admin, guru, siswa, penilai).
 */
class UsersModel extends Model
{
    protected $table           = 'users';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';
    protected $allowedFields  = [
        'is_demo',
        'username',
        'email',
        'password_hash',
        'nama_lengkap',
        'role',
        'is_active',
        'must_change_password',
        'last_login_at',
        'last_login_ip',
    ];

    /**
     * Aturan validasi.
     *
     * @param int|null $id ID saat proses ubah data.
     */
    public function rules(?int $id = null): array
    {
        $abaikan = $id === null ? '' : (int) $id;

        return [
            'username'      => "required|min_length[3]|max_length[50]|alpha_numeric_punct|is_unique[users.username,id,{$abaikan}]",
            'email'         => "required|valid_email|max_length[100]|is_unique[users.email,id,{$abaikan}]",
            'nama_lengkap'  => 'required|max_length[100]',
            'role'          => 'required|in_list[admin,guru,siswa,penilai]',
            'is_active'     => 'required|in_list[0,1]',
            'password_hash' => 'required|min_length[8]|max_length[255]',
        ];
    }

    /**
     * Relasi ke profil guru (satu akun satu profil).
     */
    public function guru()
    {
        return $this->hasOne('GuruModel', 'user_id');
    }

    /**
     * Relasi ke profil siswa (satu akun satu profil).
     */
    public function siswa()
    {
        return $this->hasOne('SiswaModel', 'user_id');
    }

    /**
     * Mencari akun berdasarkan nama pengguna.
     */
    public function findByUsername(string $username): ?array
    {
        return $this->where('username', $username)->first();
    }

    /**
     * Mencari akun yang aktif.
     */
    public function findActiveByUsername(string $username): ?array
    {
        return $this->where('username', $username)->where('is_active', 1)->first();
    }
}
