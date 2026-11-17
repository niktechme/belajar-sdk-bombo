<?php

use CodeIgniter\Database\Migration;

/**
 * Menambahkan penanda `is_demo` pada seluruh tabel yang dapat diisi
 * oleh data contoh (data demo).
 *
 * Tanda ini menjadi dasar pemisahan data:
 * - `demo:bersihkan` hanya menghapus baris dengan `is_demo = 1`
 * - Data asli hasil impor dan data penelitian (`is_demo = 0`) tidak
 *   pernah tersentuh
 *
 * Tabel murni produksi (pengaturan, tahun_ajaran, kategori_kelayakan,
 * kelas, mata_pelajaran, db_backup) tidak diberi kolom ini.
 */
class AddIsDemoToTables extends Migration
{
    /**
     * Daftar tabel yang menerima kolom is_demo.
     *
     * @var list<string>
     */
    private array $tabel = [
        'users',
        'guru',
        'siswa',
        'pengampu',
        'mapel_kktp',
        'materi',
        'materi_lampiran',
        'soal',
        'soal_opsi',
        'kuis',
        'kuis_soal',
        'percobaan',
        'percobaan_jawaban',
        'aktivitas_siswa',
        'angket',
        'angket_aspek',
        'angket_item',
        'angket_responden',
        'angket_jawaban',
    ];

    public function up()
    {
        foreach ($this->tabel as $tabel) {
            $this->forge->addColumn($tabel, [
                'is_demo' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'null'       => false,
                    'comment'    => '1 bila data ini merupakan data contoh (demo).',
                ],
            ]);
        }
    }

    public function down()
    {
        foreach ($this->tabel as $tabel) {
            $this->forge->dropColumn($tabel, 'is_demo');
        }
    }
}
