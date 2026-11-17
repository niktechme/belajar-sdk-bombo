<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model batas kategori kelayakan angket.
 */
class KategoriKelayakanModel extends Model
{
    protected $table          = 'kategori_kelayakan';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'nama',
        'min_persentase',
        'max_persentase',
        'keterangan',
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
            'nama'           => "required|max_length[50]|is_unique[kategori_kelayakan.nama,id,{$abaikan}]",
            'min_persentase' => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[100]',
            'max_persentase' => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[100]',
            'keterangan'     => 'permit_empty|max_length[150]',
        ];
    }

    /**
     * Menentukan kategori kelayakan dari sebuah persentase.
     */
    public function tentukanKategori(float $persentase): ?array
    {
        return $this->where('min_persentase <=', $persentase)
            ->where('max_persentase >=', $persentase)
            ->orderBy('min_persentase', 'DESC')
            ->first();
    }

    /**
     * Seluruh kategori terurut dari nilai tertinggi.
     *
     * @return list<array<string, mixed>>
     */
    public function semuaUrutan(): array
    {
        return $this->orderBy('min_persentase', 'DESC')->findAll();
    }
}
