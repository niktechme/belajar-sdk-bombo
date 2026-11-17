<?php

namespace App\Database\Seeds;

use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\SiswaModel;
use App\Models\UsersModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data demo: data guru dan siswa beserta akun pengguna.
 *
 * Kata sandi seluruh akun di-hash dengan PASSWORD_DEFAULT.
 */
class GuruSiswaSeeder extends Seeder
{
    use DemoSeederTrait;

    public function run()
    {
        if ($this->stopJikaLingkunganProduksi()) {
            return;
        }

        $users = new UsersModel();
        $guru  = new GuruModel();
        $siswa = new SiswaModel();

        // Data demo hanya dibuat bila belum ada data demo sebelumnya.
        // Data asli (hasil impor) tidak diperiksa agar data demo tetap lengkap.
        if ($users->where('is_demo', 1)->whereIn('role', ['guru', 'siswa', 'penilai'])->countAllResults() > 0) {
            return;
        }

        //-----------------------------------------------------------------
        // Guru
        //-----------------------------------------------------------------
        $akunGuru = [
            [
                'username'      => 'guru1',
                'email'         => 'guru1@sdkatolikbombo.sch.id',
                'password_hash' => password_hash('guru123', PASSWORD_DEFAULT),
                'nama_lengkap'  => 'Maria Sela Roga, S.Pd',
                'role'          => 'guru',
                'is_demo'         => 1,
                'must_change_password' => 1,
                'is_active'     => 1,
            ],
            [
                'username'      => 'guru2',
                'email'         => 'guru2@sdkatolikbombo.sch.id',
                'password_hash' => password_hash('guru123', PASSWORD_DEFAULT),
                'nama_lengkap'  => 'Yohanus Bere, S.Pd',
                'role'          => 'guru',
                'is_demo'         => 1,
                'must_change_password' => 1,
                'is_active'     => 1,
            ],
        ];

        foreach ($akunGuru as $akun) {
            $users->insert($akun);

            $userId = (int) $users->insertID();

            $guru->insert([
                'user_id'       => $userId,
                'nip'           => $akun['username'] === 'guru1' ? '198704122011011002' : '198809152014011003',
                'nik'           => $akun['username'] === 'guru1' ? '5171012504110001' : '5171011509110002',
                'nama_lengkap'  => $akun['nama_lengkap'],
                'jenis_kelamin' => $akun['username'] === 'guru1' ? 'P' : 'L',
                'is_demo'       => 1,
                'tempat_lahir'  => 'Waikabubak',
                'tanggal_lahir' => $akun['username'] === 'guru1' ? '1987-04-12' : '1988-09-15',
                'alamat'        => 'Bombo, Sumba Barat Daya, NTT',
                'no_hp'         => '081238765401',
                'email'         => $akun['email'],
            ]);
        }

        //-----------------------------------------------------------------
        // Siswa kelas 1
        //-----------------------------------------------------------------
        $kelasSatu = (new KelasModel())->where('nama', '1')->first();

        if ($kelasSatu === null) {
            return;
        }

        $akunSiswa = [
            ['username' => 'siswa1', 'nama' => 'Yohanes Ndona', 'jk' => 'L', 'nisn' => '0081234501', 'nis' => 'S-001'],
            ['username' => 'siswa2', 'nama' => 'Maria Bella', 'jk' => 'P', 'nisn' => '0081234502', 'nis' => 'S-002'],
            ['username' => 'siswa3', 'nama' => 'Petrus Tana', 'jk' => 'L', 'nisn' => '0081234503', 'nis' => 'S-003'],
            ['username' => 'siswa4', 'nama' => 'Ana Febriani', 'jk' => 'P', 'nisn' => '0081234504', 'nis' => 'S-004'],
        ];

        foreach ($akunSiswa as $index => $akun) {
            $users->insert([
                'username'      => $akun['username'],
                'email'         => $akun['username'] . '@sdkatolikbombo.sch.id',
                'password_hash' => password_hash('siswa123', PASSWORD_DEFAULT),
                'nama_lengkap'  => $akun['nama'],
                'role'          => 'siswa',
                'is_demo'         => 1,
                'must_change_password' => 0,
                'is_active'     => 1,
            ]);

            $userId = (int) $users->insertID();

            $siswa->insert([
                'user_id'       => $userId,
                'nisn'          => $akun['nisn'],
                'nis'           => $akun['nis'],
                'nama_lengkap'  => $akun['nama'],
                'kelas_id'      => $kelasSatu['id'],
                'jenis_kelamin' => $akun['jk'],
                'is_demo'       => 1,
                'tempat_lahir'  => 'Bombo',
                'tanggal_lahir' => sprintf('2015-%02d-%02d', $index + 1, $index + 5),
                'alamat'        => 'Bombo, Sumba Barat Daya, NTT',
                'no_hp'         => '',
            ]);
        }

        //-----------------------------------------------------------------
        // Penilai (Ahli Materi & Ahli Media)
        //-----------------------------------------------------------------
        $akunPenilai = [
            ['username' => 'penilai1', 'nama' => 'Dr. Gregorius Wayan, M.Pd', 'email' => 'ahlimateri1@example.com'],
            ['username' => 'penilai2', 'nama' => 'Kornelis Samba, S.Kom.', 'email' => 'ahlimedia1@example.com'],
        ];

        foreach ($akunPenilai as $akun) {
            $users->insert([
                'username'      => $akun['username'],
                'email'         => $akun['email'],
                'password_hash' => password_hash('penilai123', PASSWORD_DEFAULT),
                'nama_lengkap'  => $akun['nama'],
                'role'          => 'penilai',
                'is_demo'         => 1,
                'must_change_password' => 1,
                'is_active'     => 1,
            ]);
        }
    }
}
