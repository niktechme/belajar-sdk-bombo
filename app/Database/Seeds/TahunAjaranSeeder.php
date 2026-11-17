<?php

namespace App\Database\Seeds;

use App\Models\TahunAjaranModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data awal: tahun ajaran.
 *
 * Tahun ajaran aktif ditandai dengan is_active = 1 (hanya satu baris).
 */
class TahunAjaranSeeder extends Seeder
{
    public function run()
    {
        $model = new TahunAjaranModel();

        if ($model->findAll() !== []) {
            return;
        }

        $model->insertBatch([
            [
                'tahun'     => '2025/2026',
                'semester'  => 1,
                'is_active' => 1,
            ],
            [
                'tahun'     => '2025/2026',
                'semester'  => 2,
                'is_active' => 0,
            ],
        ]);
    }
}
