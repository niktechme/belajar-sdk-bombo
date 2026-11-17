<?php

use CodeIgniter\Database\Migration;

/**
 * Tabel jawaban siswa pada setiap percobaan kuis.
 */
class CreatePercobaanJawabanTable extends Migration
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
            'percobaan_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'soal_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'opsi_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'jawaban_terpilih' => [
                'type'       => 'CHAR',
                'constraint' => 1,
                'null'       => true,
            ],
            'is_benar' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'skor' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 0,
            ],
            'durasi_detik' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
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
        $this->forge->addUniqueKey(['percobaan_id', 'soal_id']);
        $this->forge->addForeignKey('percobaan_id', 'percobaan', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('soal_id', 'soal', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('opsi_id', 'soal_opsi', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('percobaan_jawaban', true);
    }

    public function down()
    {
        $this->forge->dropTable('percobaan_jawaban', true);
    }
}
