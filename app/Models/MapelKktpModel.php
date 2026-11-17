<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model KKTP beserta nilai ketuntasan (KKM) per mata pelajaran dan kelas.
 */
class MapelKktpModel extends Model
{
    protected $table          = 'mapel_kktp';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'mapel_id',
        'kelas_id',
        'tahun_ajaran_id',
        'kode',
        'deskripsi',
        'skor_maks',
        'bobot',
        'nilai_kkm',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'mapel_id'        => 'required|is_natural_no_zero|exists[mata_pelajaran.id]',
            'kelas_id'        => 'required|is_natural_no_zero|exists[kelas.id]',
            'tahun_ajaran_id' => 'required|is_natural_no_zero|exists[tahun_ajaran.id]',
            'kode'            => 'required|max_length[30]',
            'deskripsi'       => 'required|max_length[1000]',
            'skor_maks'       => 'required|numeric|greater_than_equal_to[0]',
            'bobot'           => 'required|numeric|greater_than_equal_to[0]',
            'nilai_kkm'       => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[100]',
        ];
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

    /**
     * Nilai ketuntasan (KKM) untuk mapel dan kelas tertentu.
     */
    public function nilaiKkm(int $mapelId, int $kelasId, ?int $tahunAjaranId = null): float
    {
        $builder = $this->select('nilai_kkm')
            ->where('mapel_id', $mapelId)
            ->where('kelas_id', $kelasId);

        if ($tahunAjaranId !== null) {
            $builder->where('tahun_ajaran_id', $tahunAjaranId);
        }

        $baris = $builder->orderBy('id', 'ASC')->first();

        return (float) ($baris['nilai_kkm'] ?? 75);
    }
}
