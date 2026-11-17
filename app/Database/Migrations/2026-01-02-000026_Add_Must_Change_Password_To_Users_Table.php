<?php

use CodeIgniter\Database\Migration;

/**
 * Menambahkan flag `must_change_password` pada tabel `users`.
 *
 * Flag ini digunakan untuk memaksa pengguna (admin/guru/siswa/penilai)
 * mengganti kata sandi pada login pertama, misalnya setelah_reset
 * kata sandi oleh administrator.
 *
 * Migration ini terpisah (tidak mengubah migration lama) agar riwayat
 * migration basis data tetap konsisten.
 */
class AddMustChangePasswordToUsersTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'must_change_password' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'after'      => 'is_active',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'must_change_password');
    }
}
