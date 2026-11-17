<?php

namespace App\Database\Seeds;

use App\Models\KelasModel;
use App\Models\MataPelajaranModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data awal: kelas dan mata pelajaran.
 */
class KelasMapelSeeder extends Seeder
{
    public function run()
    {
        $kelas = new KelasModel();

        if ($kelas->findAll() === []) {
            for ($i = 1; $i <= 6; $i++) {
                $kelas->insert([
                    'nama'    => (string) $i,
                    'tingkat' => 'Kelas ' . $i,
                ]);
            }
        }

        $mapel = new MataPelajaranModel();

        if ($mapel->findAll() === []) {
            $mapel->insertBatch([
                [
                    'kode'       => 'MAT',
                    'nama'       => 'Matematika',
                    'deskripsi'  => 'Pembelajaran bilangan, geometri, dan pengukuran pada Kurikulum Merdeka.',
                ],
                [
                    'kode'       => 'BIN',
                    'nama'       => 'Bahasa Indonesia',
                    'deskripsi'  => 'Pembelajaran membaca, menulis, dan berbicara pada Kurikulum Merdeka.',
                ],
                [
                    'kode'       => 'PAK',
                    'nama'       => 'Pendidikan Agama Katolik dan Budi Pekerti',
                    'deskripsi'  => 'Pembelajaran nilai-nilai agama Katolik dan penerapannya.',
                ],
            ]);
        }
    }
}
