<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model instrumen angket kelayakan.
 */
class AngketModel extends Model
{
    protected $table          = 'angket';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'is_demo',
        'kode',
        'judul',
        'deskripsi',
        'kelompok_responden',
        'status',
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
            'kode'               => "required|max_length[30]|is_unique[angket.kode,id,{$abaikan}]",
            'judul'              => 'required|max_length[200]',
            'deskripsi'          => 'permit_empty|max_length[1000]',
            'kelompok_responden' => 'required|in_list[ahli_materi,ahli_media,guru,siswa]',
            'status'             => 'required|in_list[draft,aktif,selesai]',
        ];
    }

    /**
     * Relasi ke aspek.
     */
    public function aspek()
    {
        return $this->hasMany('AngketAspekModel', 'angket_id');
    }

    /**
     * Relasi ke butir pernyataan.
     */
    public function item()
    {
        return $this->hasMany('AngketItemModel', 'angket_id');
    }

    /**
     * Relasi ke responden.
     */
    public function responden()
    {
        return $this->hasMany('AngketRespondenModel', 'angket_id');
    }

    /**
     * Angket aktif pada suatu kelompok responden.
     */
    public function aktifUntukKelompok(string $kelompok): array
    {
        return $this->where('kelompok_responden', $kelompok)
            ->where('status', 'aktif')
            ->findAll();
    }
}
