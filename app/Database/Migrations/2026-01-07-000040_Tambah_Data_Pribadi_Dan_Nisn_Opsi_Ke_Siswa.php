<?php

use CodeIgniter\Database\Migration;

/**
 * Melengkapi data pribadi siswa dan membuat NISN boleh kosong.
 *
 * Kolom baru:
 * - nik       : NIK 16 digit (boleh kosong)
 * - agama     : agama siswa (boleh kosong)
 * - nama_ayah : nama ayah (boleh kosong)
 * - nama_ibu  : nama ibu (boleh kosong)
 *
 * Kolom `nisn` diubah menjadi boleh NULL agar siswa yang belum memiliki NISN
 * tetap dapat diimpor dengan NIPD sebagai identitas sementara. Indeks unik
 * `nisn` dipertahankan; MySQL/MariaDB mengizinkan lebih dari satu nilai NULL
 * pada indeks unik.
 */
class TambahDataPribadiDanNisnOpsiKeSiswa extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('siswa', [
            'nisn' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
        ]);

        $this->forge->addColumn('siswa', [
            'nik' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
                'null'       => true,
                'after'      => 'nis',
            ],
            'agama' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'after'      => 'nik',
            ],
            'nama_ayah' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'agama',
            ],
            'nama_ibu' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'nama_ayah',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('siswa', ['nik', 'agama', 'nama_ayah', 'nama_ibu']);

        $this->forge->modifyColumn('siswa', [
            'nisn' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
            ],
        ]);
    }
}
