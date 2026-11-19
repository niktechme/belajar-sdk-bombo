<?php

use CodeIgniter\Database\Migration;

/**
 * Menambahkan data rombel pada tabel kelas.
 *
 * Kolom baru:
 * - wali_kelas_id : guru yang menjadi wali kelas (boleh kosong)
 * - ruangan       : nama ruang belajar (boleh kosong)
 * - kurikulum     : kurikulum yang dipakai (boleh kosong)
 *
 * Tahun ajaran TIDAK ditambahkan pada tabel kelas. Nama kelas tetap unik
 * sehingga satu rombel hanya muncul satu kali. Tahun ajaran aktif dipakai
 * saat menghubungkan pengampu.
 */
class TambahWaliKelasRuanganKurikulumKeKelas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('kelas', [
            'wali_kelas_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'tingkat',
            ],
            'ruangan' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
                'after'      => 'wali_kelas_id',
            ],
            'kurikulum' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'ruangan',
            ],
        ]);

        $this->forge->addForeignKey(
            'wali_kelas_id',
            'guru',
            'id',
            'CASCADE',
            'SET NULL',
            'kelas_wali_kelas_id_foreign'
        );
        $this->forge->processIndexes('kelas');
    }

    public function down()
    {
        $this->forge->dropForeignKey('kelas', 'kelas_wali_kelas_id_foreign');
        $this->forge->dropColumn('kelas', ['wali_kelas_id', 'ruangan', 'kurikulum']);
    }
}
