<?php

use CodeIgniter\Database\Migration;

/**
 * Tabel komposisi soal pada kuis.
 */
class CreateKuisSoalTable extends Migration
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
            'kuis_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'soal_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'urutan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 1,
            ],
            'skor' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 1,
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
        $this->forge->addUniqueKey(['kuis_id', 'soal_id']);
        $this->forge->addForeignKey('kuis_id', 'kuis', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('soal_id', 'soal', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('kuis_soal', true);
    }

    public function down()
    {
        $this->forge->dropTable('kuis_soal', true);
    }
}
