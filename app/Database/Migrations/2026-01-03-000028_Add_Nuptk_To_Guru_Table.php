<?php

use CodeIgniter\Database\Migration;

/**
 * Menambahkan kolom NUPTTK (Nomor-Unique-Pendidik dan Tenaga-Tech)
 * pada tabel guru.
 *
 * NUPTK digunakan sebagai alternatif nama pengguna akun guru apabila
 * NIP tidak tersedia.
 */
class AddNuptkToGuruTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('guru', [
            'nuptk' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
                'after'      => 'nip',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('guru', 'nuptk');
    }
}
