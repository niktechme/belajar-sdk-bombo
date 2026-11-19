<?php

use CodeIgniter\Database\Migration;

/**
 * Menambahkan jabatan guru dan indeks unik NUPTK.
 *
 * Indeks unik NUPTK hanya aman dipasang karena data yang ada tidak memiliki
 * NUPTK ganda. Nilai NULL tetap boleh lebih dari satu (guru tanpa NUPTK).
 */
class TambahJabatanDanUnikNuptkKeGuru extends Migration
{
    public function up()
    {
        $this->forge->addColumn('guru', [
            'jabatan' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'nik',
            ],
        ]);

        // Data lama dapat menyimpan NUPTK kosong sebagai string kosong.
        // Indeks unik menganggap string kosong sebagai nilai nyata sehingga
        // dua guru tanpa NUPTK akan bentrok. Samakan nilai kosong menjadi
        // NULL; MySQL mengizinkan lebih dari satu NULL pada indeks unik.
        $this->db->query("UPDATE guru SET nuptk = NULL WHERE nuptk = ''");

        $this->forge->addUniqueKey('nuptk', 'guru_nuptk_unique');
        $this->forge->processIndexes('guru');
    }

    public function down()
    {
        $this->forge->dropKey('guru', 'guru_nuptk_unique');
        $this->forge->dropColumn('guru', 'jabatan');
    }
}
