<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder data produksi.
 *
 * Berisi data yang wajib ada pada setiap instalasi aplikasi, baik di
 * lingkungan pengembangan maupun di hosting sekolah:
 *
 * - Konfigurasi aplikasi dan profil sekolah
 * - Tahun ajaran (2025/2026 semester 1 sebagai tahun ajaran aktif)
 * - Batas kategori kelayakan angket
 * - Kelas 1 sampai 6
 * - Mata pelajaran
 * - KKTP dan nilai ketuntasan per mata pelajaran dan kelas
 * - Instrumen angket kelayakan (AM-01 s.d. AM-04)
 * - Penugasan pengampu dari wali kelas yang sudah ditetapkan
 *
 * Seeder ini TIDAK membuat akun pengguna. Akun administrator dibuat
 * oleh pengguna melalui perintah interaktif `php spark user:buat-admin`
 * sehingga tidak ada kata sandi bawaan pada basis data produksi.
 */
class ProduksiSeeder extends Seeder
{
    public function run()
    {
        $this->call('PengaturanSeeder');
        $this->call('TahunAjaranSeeder');
        $this->call('KategoriKelayakanSeeder');
        $this->call('KelasMapelSeeder');
        $this->call('KktpSeeder');
        $this->call('AngketSeeder');
        $this->call('PengampuSeeder');
    }
}
