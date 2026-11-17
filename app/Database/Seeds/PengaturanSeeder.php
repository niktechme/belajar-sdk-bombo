<?php

namespace App\Database\Seeds;

use App\Models\PengaturanModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data awal: profil sekolah dan konfigurasi aplikasi.
 */
class PengaturanSeeder extends Seeder
{
    public function run()
    {
        $model = new PengaturanModel();

        if ($model->find(1) !== null) {
            return;
        }

        $model->insert([
            'id'                  => 1,
            'nama_sekolah'        => 'SD Katolik Bombo',
            'npsn'                => '69900123',
            'alamat'              => 'Desa Waimakoli, Desa Bombo, Kecamatan Bombo, Kabupaten Sumba Barat Daya, NTT',
            'telepon'             => '081238765432',
            'email'               => 'sdbombo@example.sch.id',
            'website'             => '',
            'logo'                => '',
            'nama_kepala_sekolah' => 'Petrus Roga, S.Pd',
            'nip_kepala_sekolah'  => '123456789012345678',
            'pilih_nilai_pre'     => 'pertama',
            'pilih_nilai_post'    => 'tertinggi',
        ]);
    }
}
