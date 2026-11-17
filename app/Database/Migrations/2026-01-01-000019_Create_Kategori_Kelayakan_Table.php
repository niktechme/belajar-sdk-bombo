<?php

use CodeIgniter\Database\Migration;

/**
 * Tabel batas kategori kelayakan angket. Nilai pada tabel ini dapat diubah
 * melalui modul pengaturan sehingga rumus kelayakan tetap fleksibel.
 */
class CreateKategoriKelayakanTable extends Migration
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
            'nama' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'min_persentase' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 0,
            ],
            'max_persentase' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 100,
            ],
            'keterangan' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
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
        $this->forge->addUniqueKey('nama');
        $this->forge->createTable('kategori_kelayakan', true);
    }

    public function down()
    {
        $this->forge->dropTable('kategori_kelayakan', true);
    }
}
