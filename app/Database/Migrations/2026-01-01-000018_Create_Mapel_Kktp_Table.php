<?php

use CodeIgniter\Database\Migration;

/**
 * Tabel KKTP (Kriteria Ketercapaian Tujuan Pembelajaran) sekaligus nilai
 * ketuntasan (KKM) per mata pelajaran, kelas, dan tahun ajaran.
 *
 * Tabel ini menggabungkan KKTP dan KKM ke dalam satu struktur agar tidak
 * terjadi duplikasi data.
 */
class CreateMapelKktpTable extends Migration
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
            'mapel_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'kelas_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'tahun_ajaran_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'kode' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'deskripsi' => [
                'type' => 'TEXT',
            ],
            'skor_maks' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 100,
            ],
            'bobot' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 1,
            ],
            'nilai_kkm' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 75,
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
        $this->forge->addUniqueKey(['mapel_id', 'kelas_id', 'tahun_ajaran_id', 'kode']);
        $this->forge->addForeignKey('mapel_id', 'mata_pelajaran', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('kelas_id', 'kelas', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('tahun_ajaran_id', 'tahun_ajaran', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('mapel_kktp', true);
    }

    public function down()
    {
        $this->forge->dropTable('mapel_kktp', true);
    }
}
