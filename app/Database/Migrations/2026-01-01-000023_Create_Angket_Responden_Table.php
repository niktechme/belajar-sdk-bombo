<?php

use CodeIgniter\Database\Migration;

/**
 * Tabel responden angket beserta kolom saran/masukan.
 */
class CreateAngketRespondenTable extends Migration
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
            'angket_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'kelompok' => [
                'type'       => 'ENUM',
                'constraint' => ['ahli_materi', 'ahli_media', 'guru', 'siswa'],
            ],
            'nama_responden' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'is_anonim' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'saran' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'tanggal_mengisi' => [
                'type' => 'DATETIME',
                'null' => true,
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
        $this->forge->addForeignKey('angket_id', 'angket', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('angket_responden', true);
    }

    public function down()
    {
        $this->forge->dropTable('angket_responden', true);
    }
}
