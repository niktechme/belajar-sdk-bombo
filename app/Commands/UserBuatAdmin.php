<?php

namespace App\Commands;

use App\Models\UsersModel;
use App\Services\KebijakanSandiService;
use App\Services\KredensialService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Perintah interaktif `php spark user:buat-admin`.
 *
 * Membuat akun administrator tanpa kata sandi bawaan. Perintah ini
 * dijalankan oleh pengelola server setelah migrasi dan seeder produksi:
 *
 *     php spark migrate
 *     php spark db:seed ProduksiSeeder
 *     php spark user:buat-admin
 *
 * Kata sandi tidak ditampilkan kembali dan tidak disimpan dalam bentuk
 * asli. Administrator wajib mengganti kata sandinya pada login pertama.
 */
class UserBuatAdmin extends BaseCommand
{
    protected $group       = 'Pengguna';
    protected $name        = 'user:buat-admin';
    protected $description = 'Membuat akun administrator secara interaktif (tanpa kata sandi bawaan).';

    public function run(array $params)
    {
        $users = new UsersModel();

        // Bersihkan berkas kredensial sementara dari perintah sebelumnya.
        $kedaluwarsa = KredensialService::bersihkanBerkasKedaluwarsa();

        CLI::write('Pembuatan akun administrator E-Belajar SDK Bombo', 'yellow');
        CLI::write('Kata sandi tidak disimpan dalam bentuk asli dan wajib diganti saat login pertama.', 'yellow');
        CLI::write('Basis data: ' . db_connect()->getDatabase() . ' (lingkungan: ' . ENVIRONMENT . ')');

        if ($kedaluwarsa !== []) {
            CLI::write('Berkas kredensial kedaluwarsa dibersihkan: ' . count($kedaluwarsa), 'green');
        }

        CLI::newLine();

        $username = trim(CLI::prompt('Nama pengguna administrator', 'admin'));

        if (! preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            CLI::error('Nama pengguna harus 3-50 karakter dan hanya memuat huruf, angka, titik, garis bawah, atau tanda hubung.');

            return 1;
        }

        if ($users->where('username', $username)->countAllResults() > 0) {
            CLI::error('Nama pengguna "' . $username . '" sudah dipakai.');

            return 1;
        }

        $nama = trim(CLI::prompt('Nama lengkap administrator'));

        if ($nama === '' || mb_strlen($nama) > 100) {
            CLI::error('Nama lengkap wajib diisi (maksimal 100 karakter).');

            return 1;
        }

        $email = trim(CLI::prompt('Surel administrator'));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
            CLI::error('Surel tidak valid.');

            return 1;
        }

        if ($users->where('email', $email)->countAllResults() > 0) {
            CLI::error('Surel "' . $email . '" sudah dipakai.');

            return 1;
        }

        $sandi = $this->bacaSandi('Kata sandi administrator');

        $kesalahan = (new KebijakanSandiService())->kesalahanStaf($sandi);

        if ($kesalahan !== null) {
            CLI::error($kesalahan);

            return 1;
        }

        $ulangi = $this->bacaSandi('Ulangi kata sandi administrator');

        if ($sandi !== $ulangi) {
            CLI::error('Kata sandi dan ulangannya tidak sama.');

            return 1;
        }

        $users->insert([
            'username'             => $username,
            'email'                => $email,
            'password_hash'        => password_hash($sandi, PASSWORD_DEFAULT),
            'nama_lengkap'         => $nama,
            'role'                 => 'admin',
            'is_active'            => 1,
            'must_change_password' => 1,
        ]);

        CLI::newLine();
        CLI::write('Akun administrator berhasil dibuat.', 'green');
        CLI::write('Nama pengguna : ' . $username);
        CLI::write('Pengguna wajib mengganti kata sandi pada login pertama.', 'green');

        return 0;
    }

    /**
     * Membaca kata sandi dari terminal.
     *
     * Pada sistem operasi yang mendukung `stty`, masukan disembunyikan.
     * Pada Windows masukan terlihat; tetap tidak disimpan atau dicatat.
     */
    private function bacaSandi(string $label): string
    {
        $tersembunyi = DIRECTORY_SEPARATOR !== '\\' && function_exists('shell_exec');

        if ($tersembunyi) {
            @shell_exec('stty -echo 2>/dev/null');
        }

        try {
            return (string) CLI::prompt($label);
        } finally {
            if ($tersembunyi) {
                @shell_exec('stty echo 2>/dev/null');
                CLI::newLine();
            }
        }
    }
}
