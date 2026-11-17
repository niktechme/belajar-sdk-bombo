<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder utama.
 *
 * Data produksi selalu dimuat. Data demo hanya dimuat pada lingkungan
 * pengembangan (ENVIRONMENT = development) agar instalasi pada hosting
 * sekolah tetap bersih dari data contoh.
 *
 * Perintah menjalankan:
 *     php spark db:seed DatabaseSeeder
 *
 * Menghapus data demo:
 *     php spark demo:bersihkan
 */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call('ProduksiSeeder');

        if (ENVIRONMENT === 'development') {
            $this->call('DemoSeeder');
        }
    }
}
