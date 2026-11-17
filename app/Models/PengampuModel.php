<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model pengampu (guru - mata pelajaran - kelas - tahun ajaran).
 */
class PengampuModel extends Model
{
    protected $table          = 'pengampu';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'guru_id',
        'mapel_id',
        'kelas_id',
        'tahun_ajaran_id',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'guru_id'         => 'required|is_natural_no_zero|exists[guru.id]',
            'mapel_id'        => 'required|is_natural_no_zero|exists[mata_pelajaran.id]',
            'kelas_id'        => 'required|is_natural_no_zero|exists[kelas.id]',
            'tahun_ajaran_id' => 'required|is_natural_no_zero|exists[tahun_ajaran.id]',
        ];
    }

    /**
     * Relasi ke guru.
     */
    public function guru()
    {
        return $this->belongsTo('GuruModel', 'guru_id');
    }

    /**
     * Relasi ke mata pelajaran.
     */
    public function mapel()
    {
        return $this->belongsTo('MataPelajaranModel', 'mapel_id');
    }

    /**
     * Relasi ke kelas.
     */
    public function kelas()
    {
        return $this->belongsTo('KelasModel', 'kelas_id');
    }

    /**
     * Relasi ke tahun ajaran.
     */
    public function tahunAjaran()
    {
        return $this->belongsTo('TahunAjaranModel', 'tahun_ajaran_id');
    }
}
