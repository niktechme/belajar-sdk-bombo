<?php

use CodeIgniter\Database\Migration;

/**
 * Tabel tahun ajaran. Baris dengan is_active = 1 merupakan satu-satunya
 * tahun ajaran aktif pada aplikasi.
 */
class CreateTahunAjaranTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'tahun' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'semester' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tahun', 'semester']);
        $this->forge->createTable('tahun_ajaran', true);
    }

    public function down()
    {
        $this->forge->dropTable('tahun_ajaran', true);
    }
}
