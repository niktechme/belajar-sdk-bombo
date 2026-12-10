<?php

use CodeIgniter\Database\Migration;

/**
 * Menambahkan pengaturan akses siswa berdasarkan tingkat kelas pada
 * tabel `pengaturan`.
 *
 * Bawaan mempertahankan perilaku awal: batasan aktif dengan tingkat
 * kelas yang diizinkan adalah 5 dan 6 (tersimpan sebagai "5,6").
 * Administrator dapat mengubahnya dari halaman Pengaturan.
 */
class TambahAksesSiswaKelasKePengaturan extends Migration
{
    public function up()
    {
        $this->forge->addColumn('pengaturan', [
            'batasi_akses_siswa_kelas' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
                'after'      => 'wajib_ganti_sandi_penilai',
            ],
            'tingkat_kelas_akses_siswa' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => '5,6',
                'null'       => false,
                'after'      => 'batasi_akses_siswa_kelas',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('pengaturan', [
            'batasi_akses_siswa_kelas',
            'tingkat_kelas_akses_siswa',
        ]);
    }
}
