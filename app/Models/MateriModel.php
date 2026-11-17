<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model materi pembelajaran.
 */
class MateriModel extends Model
{
    protected $table          = 'materi';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'mapel_id',
        'kelas_id',
        'guru_id',
        'judul',
        'tujuan_pembelajaran',
        'isi',
        'gambar',
        'tautan_video',
        'durasi_menit',
        'urutan',
        'status',
    ];

    public function rules(?int $id = null): array
    {
        return [
            'mapel_id'            => 'required|is_natural_no_zero|exists[mata_pelajaran.id]',
            'kelas_id'            => 'required|is_natural_no_zero|exists[kelas.id]',
            'guru_id'             => 'required|is_natural_no_zero|exists[guru.id]',
            'judul'               => 'required|max_length[200]',
            'tujuan_pembelajaran' => 'permit_empty|max_length[1000]',
            'isi'                 => 'permit_empty',
            'tautan_video'        => 'permit_empty|max_length[255]',
            'durasi_menit'        => 'required|is_natural_no_zero|greater_than_equal_to[0]',
            'urutan'              => 'required|is_natural_no_zero|greater_than_equal_to[0]',
            'status'              => 'required|in_list[draft,terbit]',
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
     * Relasi ke guru pembuat materi.
     */
    public function guru()
    {
        return $this->belongsTo('GuruModel', 'guru_id');
    }

    /**
     * Relasi ke lampiran berkas.
     */
    public function lampiran()
    {
        return $this->hasMany('MateriLampiranModel', 'materi_id');
    }

    /**
     * Relasi ke soal yang kaitannya.
     */
    public function soal()
    {
        return $this->hasMany('SoalModel', 'materi_id');
    }

    /**
     * Materi yang sudah terbit.
     */
    public function published()
    {
        return $this->select('materi.*, mata_pelajaran.nama AS mapel_nama, kelas.nama AS kelas_nama, guru.nama_lengkap AS guru_nama')
            ->join('mata_pelajaran', 'mata_pelajaran.id = materi.mapel_id')
            ->join('kelas', 'kelas.id = materi.kelas_id')
            ->join('guru', 'guru.id = materi.guru_id')
            ->where('materi.status', 'terbit')
            ->orderBy('materi.id', 'DESC');
    }
}
