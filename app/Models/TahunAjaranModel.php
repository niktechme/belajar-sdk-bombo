<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model tahun ajaran.
 */
class TahunAjaranModel extends Model
{
    protected $table          = 'tahun_ajaran';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'tahun',
        'semester',
        'is_active',
    ];

    /**
     * Aturan validasi.
     *
     * Keunikan tahun ajaran berupa pasangan (tahun, semester) sehingga
     * diperiksa pada controller, bukan dengan aturan is_unique.
     *
     * @param int|null $id ID saat proses ubah data.
     */
    public function rules(?int $id = null): array
    {
        return [
            'tahun'     => 'required|max_length[20]',
            'semester'  => 'required|in_list[1,2]',
            'is_active' => 'required|in_list[0,1]',
        ];
    }

    /**
     * Memeriksa apakah kombinasi tahun dan semester sudah dipakai.
     */
    public function cekDuplikat(string $tahun, int $semester, ?int $id = null): bool
    {
        $builder = $this->where('tahun', $tahun)->where('semester', $semester);

        if ($id !== null) {
            $builder->where('id !=', $id);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Tahun ajaran aktif (hanya satu baris yang berstatus aktif).
     */
    public function active(): ?array
    {
        return $this->where('is_active', 1)->first();
    }

    /**
     * Relasi ke data pengampu.
     */
    public function pengampu()
    {
        return $this->hasMany('PengampuModel', 'tahun_ajaran_id');
    }

    /**
     * Relasi ke KKTP.
     */
    public function kktp()
    {
        return $this->hasMany('MapelKktpModel', 'tahun_ajaran_id');
    }
}
