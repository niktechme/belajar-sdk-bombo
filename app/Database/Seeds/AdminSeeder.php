<?php

namespace App\Database\Seeds;

use App\Models\UsersModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data produksi: satu akun administrator.
 *
 * Kata sandi awal administrator dapat diganti melalui menu Pengaturan
 * pada aplikasi. Akun ini ditandai `must_change_password = 1` sehingga
 * administrator diminta mengganti kata sandi pada login pertama.
 */
class AdminSeeder extends Seeder
{
    public function run()
    {
        $users = new UsersModel();

        if ($users->where('role', 'admin')->countAllResults() > 0) {
            return;
        }

        $users->insert([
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
