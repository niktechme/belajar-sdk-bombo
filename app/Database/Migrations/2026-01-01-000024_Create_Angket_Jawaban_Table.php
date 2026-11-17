<?php

use CodeIgniter\Database\Migration;

/**
 * Tabel jawaban responden pada butir angket.
 */
class CreateAngketJawabanTable extends Migration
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
            'responden_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'item_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'skor' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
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
        $this->forge->addUniqueKey(['responden_id', 'item_id']);
        $this->forge->addForeignKey('responden_id', 'angket_responden', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('item_id', 'angket_item', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('angket_jawaban', true);
    }

    public function down()
    {
        $this->forge->dropTable('angket_jawaban', true);
    }
}
