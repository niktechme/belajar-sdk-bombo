<?php

use CodeIgniter\Database\Migration;

/**
 * Menjamin adanya indeks UNIQUE komposit (tahun, semester) pada tabel
 * `tahun_ajaran`.
 *
 * Catatan: indeks ini sebenarnya sudah dibuat oleh migrasi awal
 * (`2026-01-01-000002_Create_Tahun_Ajaran_Table`). Migrasi ini bersifat
 * idempoten: indeks hanya dibuat bila belum ada, sehingga aman untuk
 * basis data lama yang belum memiliki batasan tersebut dan tidak
 * menyebabkan galat "duplicate key name".
 *
 * Migration lama tidak diubah.
 */
class AddUniqTahunSemesterKeTahunAjaran extends Migration
{
    /**
     * Nama indeks UNIQUE komposit.
     */
    private const NAMA_INDEKS = 'tahun_semester';

    public function up()
    {
        if ($this->sudahAdaIndeks()) {
            return;
        }

        $duplikat = $this->db->table('tahun_ajaran')
            ->select('tahun, semester, COUNT(*) AS jumlah')
            ->groupBy('tahun, semester')
            ->having('COUNT(*)', '>', 1)
            ->get()
            ->getRowArray();

        if ($duplikat !== null) {
            throw new \RuntimeException(
                'Pemasangan indeks UNIQUE (tahun, semester) dibatalkan karena terdapat data ganda: '
                . $duplikat['tahun'] . ' semester ' . $duplikat['semester'] . '.'
            );
        }

        $this->forge->addUniqueKey(['tahun', 'semester'], self::NAMA_INDEKS);

        // Catatan: pada CodeIgniter 4.7 method `alterTable()` sudah tidak
        // tersedia. Pembuatan indeks dilakukan lewat `processIndexes()`.
        $this->forge->processIndexes('tahun_ajaran');
    }

    public function down()
    {
        if (! $this->sudahAdaIndeks()) {
            return;
        }

        // Urutan argumen Forge adalah (tabel, nama indeks).
        $this->forge->dropKey('tahun_ajaran', self::NAMA_INDEKS);
    }

    /**
     * Memeriksa apakah indeks UNIQUE komposit (tahun, semester) sudah ada.
     */
    private function sudahAdaIndeks(): bool
    {
        $indeks = $this->db->query('SHOW INDEX FROM tahun_ajaran')->getResultArray();

        $grup = [];

        foreach ($indeks as $baris) {
            if ((int) $baris['Non_unique'] !== 0) {
                continue;
            }

            $grup[$baris['Key_name']][$baris['Seq_in_index']] = $baris['Column_name'];
        }

        foreach ($grup as $nama => $kolom) {
            ksort($kolom);

            if (array_values($kolom) === ['tahun', 'semester']) {
                return true;
            }
        }

        return false;
    }
}
