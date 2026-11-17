<?php

use CodeIgniter\Database\Migration;

/**
 * Memastikan indeks `materi_urutan_index` benar-benar ada.
 *
 * Migrasi `2026-01-03-000030_Add_Urutan_Ke_Tabel_Materi` hanya memanggil
 * `addKey()` tanpa `processIndexes()`, sehingga pada basis data yang sudah
 * terpasang indeks tersebut tidak pernah dibuat. Migrasi ini mengisi celah
 * tersebut secara idempoten tanpa mengubah data.
 */
class PastikanIndeksUrutanMateri extends Migration
{
    /**
     * Nama indeks komposit (mapel_id, kelas_id, urutan).
     */
    private const NAMA_INDEKS = 'materi_urutan_index';

    public function up()
    {
        if (! $this->kolomAda('materi', 'urutan')) {
            return;
        }

        if ($this->indeksAda(self::NAMA_INDEKS)) {
            return;
        }

        // addKey($key, $primary, $unique, $keyName)
        $this->forge->addKey(['mapel_id', 'kelas_id', 'urutan'], false, false, self::NAMA_INDEKS);
        $this->forge->processIndexes('materi');
    }

    public function down()
    {
        if ($this->indeksAda(self::NAMA_INDEKS)) {
            $this->forge->dropKey('materi', self::NAMA_INDEKS);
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
    private function indeksAda(string $nama): bool
    {
        $ada = $this->db->query(
            'SELECT COUNT(*) AS jumlah FROM information_schema.STATISTICS '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
            ['materi', $nama]
        )->getRowArray();

        return (int) ($ada['jumlah'] ?? 0) > 0;
    }
}
