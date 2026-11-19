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
        'jabatan',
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
            'jabatan'       => 'permit_empty|max_length[50]',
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
     * Menyimpan guru baru.
     *
     * Kolom unik opsional (NIP/NUPTK) dinormalkan lebih dahulu agar string
     * kosong tidak bentrok dengan indeks unik. MySQL mengizinkan banyak NULL
     * pada indeks unik, tetapi tidak mengizinkan banyak string kosong.
     *
     * @param array<string, mixed>|object|null $row
     *
     * @return int|string|bool
     */
    public function insert($row = null, bool $returnID = true)
    {
        return parent::insert($this->normalisasiKunciUnik($row), $returnID);
    }

    /**
     * Memperbarui data guru.
     *
     * @param int|string|list<int|string>|null $id
     * @param array<string, mixed>|object|null $row
     */
    public function update($id = null, $row = null): bool
    {
        return parent::update($id, $this->normalisasiKunciUnik($row));
    }

    /**
     * Mengubah NIP/NUPTK kosong menjadi NULL.
     *
     * @param array<string, mixed>|object|null $data
     *
     * @return array<string, mixed>|object|null
     */
    private function normalisasiKunciUnik($data)
    {
        if (! is_array($data)) {
            return $data;
        }

        foreach (['nip', 'nuptk'] as $kolom) {
            if (array_key_exists($kolom, $data) && trim((string) $data[$kolom]) === '') {
                $data[$kolom] = null;
            }
        }

        return $data;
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
