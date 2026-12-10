<?php

namespace App\Database\Seeds;

use App\Models\KategoriKelayakanModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data awal: batas kategori kelayakan angket.
 *
 * Rumus: persentase = (total skor aktual / total skor ideal) x 100.
 */
class KategoriKelayakanSeeder extends Seeder
{
    public function run()
    {
        $model = new KategoriKelayakanModel();

        if ($model->findAll() !== []) {
            return;
        }

        $model->insertBatch([
            [
                'nama'           => 'Sangat Layak',
                'min_persentase' => 81,
                'max_persentase' => 100,
                'keterangan'     => 'Aplikasi sangat sesuai dan dapat langsung digunakan.',
            ],
            [
                'nama'           => 'Layak',
                'min_persentase' => 61,
                'max_persentase' => 80,
                'keterangan'     => 'Aplikasi sesuai dengan sedikit penyesuaian.',
            ],
            [
                'nama'           => 'Cukup Layak',
                'min_persentase' => 41,
                'max_persentase' => 60,
                'keterangan'     => 'Aplikasi cukup sesuai, perlu penyesuaian lebih lanjut.',
            ],
            [
                'nama'           => 'Kurang Layak',
                'min_persentase' => 21,
                'max_persentase' => 40,
                'keterangan'     => 'Aplikasi kurang sesuai dan perlu perbaikan mendasar.',
            ],
            [
                'nama'           => 'Tidak Layak',
                'min_persentase' => 0,
                'max_persentase' => 20,
                'keterangan'     => 'Aplikasi belum sesuai pada fitur yang dinilai; perlu pengembangan pada fitur tersebut.',
            ],
        ]);
    }
}
