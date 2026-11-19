<?php

namespace App\Database\Seeds;

use App\Models\TahunAjaranModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data awal: tahun ajaran.
 *
 * Seeder ini idempoten:
 * - Pada instalasi baru, 2026/2027 semester 1 dibuat aktif dan semester 2
 *   tidak aktif.
 * - Pada basis data yang sudah berisi tahun ajaran, hanya baris yang belum
 *   ada yang ditambahkan (sebagai tidak aktif). Tahun ajaran yang sedang
 *   aktif TIDAK diubah agar data development/produksi tidak berpindah
 *   diam-diam. Pengelola dapat mengaktifkannya melalui menu Tahun Ajaran.
 *
 * Tahun ajaran aktif ditandai dengan is_active = 1 (hanya satu baris).
 */
class TahunAjaranSeeder extends Seeder
{
    public function run()
    {
        $model = new TahunAjaranModel();

        $pasangan = [
            ['tahun' => '2026/2027', 'semester' => 1],
            ['tahun' => '2026/2027', 'semester' => 2],
        ];

        // Instalasi baru: semester 1 langsung aktif.
        if ($model->findAll() === []) {
            $model->insertBatch([
                [
                    'tahun'     => '2026/2027',
                    'semester'  => 1,
                    'is_active' => 1,
                ],
                [
                    'tahun'     => '2026/2027',
                    'semester'  => 2,
                    'is_active' => 0,
                ],
            ]);

            return;
        }

        // Basis data yang sudah berisi data: lengkapi baris yang belum ada
        // tanpa mengubah tahun ajaran yang sedang aktif.
        foreach ($pasangan as $baris) {
            $ada = $model->where('tahun', $baris['tahun'])
                ->where('semester', $baris['semester'])
                ->first();

            if ($ada === null) {
                $model->insert([
                    'tahun'     => $baris['tahun'],
                    'semester'  => $baris['semester'],
                    'is_active' => 0,
                ]);
            }
        }
    }
}
