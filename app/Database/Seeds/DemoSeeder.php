<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder data demo.
 *
 * Data demo hanya diperlukan untuk proses pengembangan dan uji coba
 * aplikasi. Data ini dapat dihapus kembali dengan perintah:
 *
 *     php spark demo:bersihkan
 *
 * Isi:
 * - Satu akun administrator demo (is_demo = 1)
 * - Data guru dan siswa beserta akunnya
 * - Data pengampu guru
 * - Materi pembelajaran dan bank soal beserta opsi jawaban
 * - Kuis latihan, pre-test, dan post-test (berpasangan)
 * - KKTP beserta nilai ketuntasan
 * - Instrumen angket kelayakan beserta contoh responden dan jawabannya
 */
class DemoSeeder extends Seeder
{
    use DemoSeederTrait;

    public function run()
    {
        if ($this->stopJikaLingkunganProduksi()) {
            return;
        }

        $this->call('DemoAdminSeeder');
        $this->call('GuruSiswaSeeder');
        $this->call('PengampuSeeder');
        $this->call('MateriSoalSeeder');
        $this->call('KuisSeeder');
        $this->call('AngketSeeder');
    }
}
