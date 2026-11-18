<?php

namespace App\Database\Seeds;

use App\Models\UsersModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data demo: satu akun administrator untuk pengembangan/pengujian.
 *
 * Akun ini hanya dibuat pada lingkungan development/testing dan ditandai
 * `is_demo = 1`. Pada instalasi produksi, akun administrator dibuat oleh
 * pengguna melalui perintah interaktif:
 *
 *     php spark user:buat-admin
 *
 * Dengan demikian tidak ada akun atau kata sandi bawaan pada produksi.
 */
class DemoAdminSeeder extends Seeder
{
    use DemoSeederTrait;

    public function run()
    {
        if ($this->stopJikaLingkunganProduksi()) {
            return;
        }

        $users = new UsersModel();

        if ($users->where('username', 'admin')->countAllResults() > 0) {
            return;
        }

        $users->insert([
            'is_demo'              => 1,
            'username'             => 'admin',
            'email'                => 'admin@sdkatolikbombo.sch.id',
            'password_hash'        => password_hash('admin123', PASSWORD_DEFAULT),
            'nama_lengkap'         => 'Administrator SD Katolik Bombo',
            'role'                 => 'admin',
            'is_active'            => 1,
            'must_change_password' => 1,
        ]);
    }
}
