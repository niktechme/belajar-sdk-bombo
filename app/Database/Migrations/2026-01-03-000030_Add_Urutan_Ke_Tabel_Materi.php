<?php

use CodeIgniter\Database\Migration;

/**
 * Menambahkan kolom `urutan` pada tabel materi.
 *
 * Urutan menentukan tampilan materi pada halaman belajar siswa untuk
 * setiap kombinasi mata pelajaran dan kelas.
 *
 * Catatan: `addKey()` pada CodeIgniter 4.7 hanya menampung definisi indeks;
 * indeks baru benar-benar dibuat setelah `processIndexes()` dipanggil.
 */
class AddUrutanKeTabelMateri extends Migration
{
    /**
     * Nama indeks komposit (mapel_id, kelas_id, urutan).
     */
    private const NAMA_INDEKS = 'materi_urutan_index';

    public function up()
    {
        if (! $this->kolomAda('materi', 'urutan')) {
            $this->forge->addColumn('materi', [
                'urutan' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 0,
                    'after'      => 'durasi_menit',
                ],
            ]);
        }

        if (! $this->indeksAda('materi', self::NAMA_INDEKS)) {
            // addKey($key, $primary, $unique, $keyName)
            $this->forge->addKey(['mapel_id', 'kelas_id', 'urutan'], false, false, self::NAMA_INDEKS);
            $this->forge->processIndexes('materi');
        }
    }

    public function down()
    {
        // Urutan argumen Forge adalah (tabel, nama indeks). Indeks juga
        // diperiksa lebih dahulu agar rollback tetap aman pada basis data
        // lama yang belum memiliki indeks ini.
        if ($this->indeksAda('materi', self::NAMA_INDEKS)) {
            $this->forge->dropKey('materi', self::NAMA_INDEKS);
        }

        if ($this->kolomAda('materi', 'urutan')) {
            $this->forge->dropColumn('materi', 'urutan');
        }
    }

    /**
     * Memeriksa apakah sebuah kolom sudah ada.
     */
    private function kolomAda(string $tabel, string $kolom): bool
    {
        $ada = $this->db->query(
            'SELECT COUNT(*) AS jumlah FROM information_schema.COLUMNS '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$tabel, $kolom]
        )->getRowArray();

        return (int) ($ada['jumlah'] ?? 0) > 0;
    }

    /**
     * Memeriksa apakah sebuah indeks sudah ada.
     */
    private function indeksAda(string $tabel, string $nama): bool
    {
        $ada = $this->db->query(
            'SELECT COUNT(*) AS jumlah FROM information_schema.STATISTICS '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$tabel, $nama]
        )->getRowArray();

        return (int) ($ada['jumlah'] ?? 0) > 0;
    }
}
