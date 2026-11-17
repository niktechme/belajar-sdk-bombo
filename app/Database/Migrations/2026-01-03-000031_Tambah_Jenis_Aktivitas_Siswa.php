<?php

use CodeIgniter\Database\Migration;

/**
 * Menambah jenis aktivitas pada tabel `aktivitas_siswa`.
 *
 * Jenis baru:
 * - materi_dibaca   : siswa menandai materi sudah dibaca
 * - materi_selesai  : siswa menyatakan selesai belajar materi
 */
class TambahJenisAktivitasSiswa extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('aktivitas_siswa', [
            'jenis' => [
                'type'       => 'ENUM',
                'constraint' => ['login', 'logout', 'materi', 'materi_dibaca', 'materi_selesai', 'kuis'],
                'default'    => 'login',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->modifyColumn('aktivitas_siswa', [
            'jenis' => [
                'type'       => 'ENUM',
                'constraint' => ['login', 'logout', 'materi', 'kuis'],
                'default'    => 'login',
            ],
        ]);
    }
}
