<?php

use CodeIgniter\Database\Migration;

/**
 * Tabel butir pernyataan pada instrumen angket (skala Likert 1 sampai 5).
 */
class CreateAngketItemTable extends Migration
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
            'aspek_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'pertanyaan' => [
                'type' => 'TEXT',
            ],
            'skala_min' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'skala_max' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 5,
            ],
            'bobot' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 1,
            ],
            'urutan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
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
        $this->forge->addKey(['aspek_id', 'urutan']);
        $this->forge->addForeignKey('angket_id', 'angket', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('aspek_id', 'angket_aspek', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('angket_item', true);
    }

    public function down()
    {
        $this->forge->dropTable('angket_item', true);
    }
}
