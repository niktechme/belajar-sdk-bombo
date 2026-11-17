<?php

namespace App\Database\Seeds;

/**
 * Trait untuk seeder data demo.
 *
 * Data contoh (guru, siswa, materi, soal, kuis, angket) hanya boleh dibuat
 * pada lingkungan pengembangan atau pengujian. Pada lingkungan produksi
 * (hosting sekolah) data demo tidak pernah dimuat sehingga basis data
 * produksi tetap bersih.
 */
trait DemoSeederTrait
{
    /**
     * Memeriksa apakah lingkungan saat ini mengizinkan data demo.
     */
    private function lingkunganDemoDiizinkan(): bool
    {
        return in_array(ENVIRONMENT, ['development', 'testing'], true);
    }

    /**
     * Menghentikan proses bila lingkungan tidak mengizinkan data demo.
     */
    private function stopJikaLingkunganProduksi(): bool
    {
        if ($this->lingkunganDemoDiizinkan()) {
            return false;
        }

        fwrite(STDOUT, 'Seeder data demo hanya dapat dijalankan pada lingkungan development atau testing.' . PHP_EOL);

        return true;
    }
}
