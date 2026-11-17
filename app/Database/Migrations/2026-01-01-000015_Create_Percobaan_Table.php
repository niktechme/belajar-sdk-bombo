<?php

use CodeIgniter\Database\Migration;

/**
 * Tabel percobaan pengerjaan kuis oleh siswa.
 */
class CreatePercobaanTable extends Migration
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
            'siswa_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'nomor_percobaan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 1,
            ],
            'started_at' => [
                'type' => 'DATETIME',
            ],
            'finished_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'durasi_detik' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'jumlah_soal' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'total_benar' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'total_salah' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'nilai' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 0,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['berjalan', 'selesai', 'habis_waktu'],
                'default'    => 'berjalan',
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
        $this->forge->addUniqueKey(['kuis_id', 'siswa_id', 'nomor_percobaan']);
        $this->forge->addForeignKey('kuis_id', 'kuis', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('siswa_id', 'siswa', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('percobaan', true);
    }

    public function down()
    {
        $this->forge->dropTable('percobaan', true);
    }
}
