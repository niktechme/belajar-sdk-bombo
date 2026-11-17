<?php

use CodeIgniter\Database\Migration;

/**
 * FASE 5A - Migrasi 4 dari 4: perubahan aturan kunci asing jawaban siswa.
 *
 * ATURAN BARU:
 * - `percobaan_jawaban.soal_id` memakai ON DELETE RESTRICT (sebelumnya CASCADE).
 *   Answers siswa tidak boleh ikut terhapus ketika soal dihapus.
 * - `kuis_soal.soal_id` memakai ON DELETE RESTRICT (sebelumnya CASCADE).
 *   Soal yang sudah dipakai pada sebuah kuis tidak boleh dihapus langsung;
 *   baris kuis_soal harus dilepas lebih dahulu (hanya boleh bila kuis tersebut
 *   belum memiliki percobaan siswa).
 * - `percobaan_jawaban.opsi_id` tetap memakai ON DELETE SET NULL. Bila opsi
 *   soal dihapus, jawaban siswa tetap tersimpan sebagai jawaban tanpa opsi
 *   (opsi_id menjadi NULL) dan tidak ikut terhapus.
 *
 * KEAMANAN down():
 * - `down()` mengembalikan aturan CASCADE seperti semula dan tidak menghapus
 *   data jawaban siswa.
 */
class UbahForeignKeyJawabanKeRestrict extends Migration
{
    /**
     * Nama constraint kunci asing jawaban ke soal.
     */
    private const FK_PERCOBAAN_JAWABAN_SOAL = 'percobaan_jawaban_soal_id_foreign';

    /**
     * Nama constraint kunci asing komposisi soal ke soal.
     */
    private const FK_KUIS_SOAL_SOAL = 'kuis_soal_soal_id_foreign';

    public function up()
    {
        // 0. Jaring pengaman: kunci asing jawaban ke opsi soal harus selalu
        //    ada (ON DELETE SET NULL) supaya jawaban siswa tidak ikut terhapus
        //    ketika opsi soal dihapus.
        if (! $this->foreignKeyAda('percobaan_jawaban', 'percobaan_jawaban_opsi_id_foreign')) {
            $this->forge->addForeignKey('opsi_id', 'soal_opsi', 'id', 'CASCADE', 'SET NULL');
            $this->forge->processIndexes('percobaan_jawaban');
        }

        // 1. Jawaban siswa -> soal: CASCADE menjadi RESTRICT.
        $this->forge->dropForeignKey('percobaan_jawaban', self::FK_PERCOBAAN_JAWABAN_SOAL);
        $this->forge->addForeignKey('soal_id', 'soal', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->processIndexes('percobaan_jawaban');

        // 2. Komposisi soal kuis -> soal: CASCADE menjadi RESTRICT.
        $this->forge->dropForeignKey('kuis_soal', self::FK_KUIS_SOAL_SOAL);
        $this->forge->addForeignKey('soal_id', 'soal', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->processIndexes('kuis_soal');
    }

    public function down()
    {
        // 1. Jawaban siswa -> soal: kembali menjadi CASCADE.
        $this->forge->dropForeignKey('percobaan_jawaban', self::FK_PERCOBAAN_JAWABAN_SOAL);
        $this->forge->addForeignKey('soal_id', 'soal', 'id', 'CASCADE', 'CASCADE');
        $this->forge->processIndexes('percobaan_jawaban');

        // 2. Komposisi soal kuis -> soal: kembali menjadi CASCADE.
        $this->forge->dropForeignKey('kuis_soal', self::FK_KUIS_SOAL_SOAL);
        $this->forge->addForeignKey('soal_id', 'soal', 'id', 'CASCADE', 'CASCADE');
        $this->forge->processIndexes('kuis_soal');
    }

    /**
     * Memeriksa apakah sebuah kunci asing sudah ada.
     */
    private function foreignKeyAda(string $tabel, string $nama): bool
    {
        $ada = $this->db->query(
            'SELECT COUNT(*) AS jumlah FROM information_schema.REFERENTIAL_CONSTRAINTS '
            . 'WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?',
            [$tabel, $nama]
        )->getRowArray();

        return (int) ($ada['jumlah'] ?? 0) > 0;
    }
}
