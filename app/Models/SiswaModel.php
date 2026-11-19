<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model data siswa.
 */
class SiswaModel extends Model
{
    protected $table          = 'siswa';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'user_id',
        'nisn',
        'nis',
        'nik',
        'agama',
        'nama_ayah',
        'nama_ibu',
        'nama_lengkap',
        'kelas_id',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'no_hp',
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
            'nisn'          => "permit_empty|max_length[20]|is_unique[siswa.nisn,id,{$abaikan}]",
            'nis'           => 'permit_empty|max_length[20]',
            'nik'           => 'permit_empty|exact_length[16]|numeric',
            'agama'         => 'permit_empty|max_length[20]',
            'nama_ayah'     => 'permit_empty|max_length[100]',
            'nama_ibu'      => 'permit_empty|max_length[100]',
            'nama_lengkap'  => 'required|max_length[100]',
            'kelas_id'      => 'required|is_natural_no_zero|exists[kelas.id]',
            'jenis_kelamin' => 'required|in_list[L,P]',
            'tempat_lahir'  => 'permit_empty|max_length[50]',
            'tanggal_lahir' => 'permit_empty|valid_date',
            'alamat'        => 'permit_empty|max_length[500]',
            'no_hp'         => 'permit_empty|max_length[20]',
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
     * Relasi ke kelas.
     */
    public function kelas()
    {
        return $this->belongsTo('KelasModel', 'kelas_id');
    }

    /**
     * Relasi ke percobaan kuis.
     */
    public function percobaan()
    {
        return $this->hasMany('PercobaanModel', 'siswa_id');
    }

    /**
     * Relasi ke aktivitas belajar.
     */
    public function aktivitas()
    {
        return $this->hasMany('AktivitasSiswaModel', 'siswa_id');
    }
}
