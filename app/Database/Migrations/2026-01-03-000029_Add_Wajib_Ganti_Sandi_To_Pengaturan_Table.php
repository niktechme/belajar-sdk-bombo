<?php

use CodeIgniter\Database\Migration;

/**
 * Menambahkan pengaturan paksa ganti kata sandi untuk setiap peran
 * pada tabel `pengaturan`.
 *
 * Nilai bawaan:
 * - Administrator : wajib mengganti kata sandi (1)
 * - Guru          : wajib mengganti kata sandi (1)
 * - Penilai       : wajib mengganti kata sandi (1)
 * - Siswa         : tidak wajib mengganti kata sandi (0), dapat
 *                   diaktifkan kembali oleh administrator
 */
class AddWajibGantiSandiToPengaturanTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('pengaturan', [
            'wajib_ganti_sandi_admin' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
                'after'      => 'pilih_nilai_post',
            ],
            'wajib_ganti_sandi_guru' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
                'after'      => 'wajib_ganti_sandi_admin',
            ],
            'wajib_ganti_sandi_siswa' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'after'      => 'wajib_ganti_sandi_guru',
            ],
            'wajib_ganti_sandi_penilai' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
                'after'      => 'wajib_ganti_sandi_siswa',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('pengaturan', [
            'wajib_ganti_sandi_admin',
            'wajib_ganti_sandi_guru',
            'wajib_ganti_sandi_siswa',
            'wajib_ganti_sandi_penilai',
        ]);
    }
}
