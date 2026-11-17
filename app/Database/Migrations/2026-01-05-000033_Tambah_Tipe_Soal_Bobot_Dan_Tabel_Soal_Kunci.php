<?php

use CodeIgniter\Database\Migration;

/**
 * FASE 5A - Migrasi 1 dari 3: perluasan bank soal.
 *
 * Tabel `soal` dan `soal_opsi` diperluas (bukan tabel kembar) agar bank soal
 * dapat menampung empat tipe soal, dan tabel baru `soal_kunci` dibuat untuk
 * menyimpan kunci jawaban isian (satu atau beberapa kunci yang diterima).
 *
 * ATURAN TIPE SOAL (dipertegakkan di level Model pada Langkah 5B):
 * - pilihan_ganda : memiliki opsi A..D, tepat satu opsi bertanda kunci.
 * - benar_salah   : memiliki tepat dua opsi, tepat satu opsi bertanda kunci.
 * - isian         : tidak memiliki opsi, minimal satu kunci pada `soal_kunci`.
 * - esai          : tidak memiliki opsi, dinilai guru (skor 0..bobot).
 *
 * ATURAN SKOR (berlaku sejak Fase 5, dijelaskan juga pada README):
 * - Skor yang berlaku untuk sebuah soal pada sebuah kuis adalah `kuis_soal.skor`.
 * - `kuis.skor_per_soal` hanya nilai BAWAAN (bukan penentu nilai).
 * - `soal.bobot` adalah bobot/poin maksimal soal dan menjadi nilai bawaan
 *   ketika soal ditambahkan ke sebuah kuis (disalin ke `kuis_soal.skor`).
 *
 * CATATAN KEAMANAN:
 * - Kunci dan opsi soal tidak boleh diubah apabila soal tersebut sudah dipakai
 *   pada kuis yang sudah memiliki percobaan siswa. Penjaga ini diimplementasikan
 *   pada level Model (Langkah 5B), bukan hanya di antarmuka.
 *
 * KEAMANAN down():
 * - `down()` tidak menghapus data tanpa peringatan. Setiap kolom/tabel yang
 *   masih berisi data penting akan dipertahankan dan dilaporkan lewat
 *   peringatan, bukan dihapus sepihak.
 */
class TambahTipeSoalBobotDanTabelSoalKunci extends Migration
{
    /**
     * Daftar tipe soal yang sah.
     *
     * @var list<string>
     */
    private const TIPE_SOAL = ['pilihan_ganda', 'benar_salah', 'isian', 'esai'];

    /**
     * Tipe soal sebelum migrasi ini (untuk pengembalikan pada down()).
     */
    private const TIPE_SOAL_LAMA = ['pilihan_ganda'];

    public function up()
    {
        $this->periksaTipeSoalSaatIni();

        // 1. Enum jenis soal diperluas ke empat tipe.
        $this->forge->modifyColumn('soal', [
            'jenis' => [
                'type'       => 'ENUM',
                'constraint' => self::TIPE_SOAL,
                'default'    => 'pilihan_ganda',
                'null'       => false,
                'comment'    => 'Tipe soal: pilihan_ganda, benar_salah, isian, atau esai.',
            ],
        ]);

        // 2. Bobot (poin maksimal) soal.
        if (! $this->kolomAda('soal', 'bobot')) {
            $this->forge->addColumn('soal', [
                'bobot' => [
                    'type'       => 'DECIMAL',
                    'constraint' => [5, 2],
                    'default'    => 1.00,
                    'null'       => false,
                    'comment'    => 'Bobot (poin maksimal) soal. Digunakan sebagai nilai bawaan skor pada kuis_soal.',
                ],
            ]);
        }

        // 3. Urutan tampil opsi pada soal.
        //    Urutan acak per percobaan disimpan terpisah pada
        //    percobaan_jawaban.urutan_opsi (migrasi 000035).
        if (! $this->kolomAda('soal_opsi', 'urutan')) {
            $this->forge->addColumn('soal_opsi', [
                'urutan' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 1,
                    'null'       => false,
                    'comment'    => 'Urutan tampil opsi pada soal. Urutan acak per percobaan disimpan pada percobaan_jawaban.urutan_opsi.',
                ],
            ]);

            // Isi ulang urutan opsi yang sudah ada mengikuti label A..D.
            $this->db->query("UPDATE soal_opsi SET urutan = FIELD(label, 'A', 'B', 'C', 'D')");
        }

        // 4. Tabel baru `soal_kunci` untuk kunci jawaban isian.
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'soal_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'comment'    => 'Soal pemilik kunci jawaban ini.',
            ],
            'kunci' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'comment'    => 'Teks kunci jawaban isian. Disimpan dalam bentuk ternormalisasi (trim, huruf kecil, spasi ganda dirapatkan).',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'is_demo' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'comment'    => '1 bila data ini merupakan data contoh (demo).',
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['soal_id', 'kunci']);
        $this->forge->addForeignKey('soal_id', 'soal', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('soal_kunci', true, [
            'ENGINE'  => 'InnoDB',
            'CHARSET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_general_ci',
        ]);
    }

    public function down()
    {
        // 1. Tabel `soal_kunci` hanya dihapus bila benar-benar kosong.
        if ($this->jumlahBaris('soal_kunci') > 0) {
            $this->peringatan(
                'Tabel `soal_kunci` masih berisi kunci jawaban sehingga TIDAK dihapus. '
                . 'Kosongkan tabel secara manual bila rollback penuh memang diinginkan.'
            );
        } else {
            $this->forge->dropTable('soal_kunci', true);
        }

        // 2. Enum jenis soal hanya dikembalikan bila tidak ada soal selain
        //    pilihan ganda (menghapus nilai enum lain akan merusak data).
        $nonPilihanGanda = (int) $this->db->table('soal')
            ->whereIn('jenis', array_diff(self::TIPE_SOAL, self::TIPE_SOAL_LAMA))
            ->countAllResults();

        if ($nonPilihanGanda > 0) {
            $this->peringatan(
                'Terdapat ' . $nonPilihanGanda . ' soal bertipe selain pilihan ganda sehingga '
                . 'kolom `soal.jenis` TIDAK dikembalikan menjadi satu tipe. '
                . 'Konversi soal terlebih dahulu bila rollback penuh diinginkan.'
            );
        } else {
            $this->forge->modifyColumn('soal', [
                'jenis' => [
                    'type'       => 'ENUM',
                    'constraint' => self::TIPE_SOAL_LAMA,
                    'default'    => 'pilihan_ganda',
                    'null'       => false,
                ],
            ]);
        }

        // 3. Kolom `soal.bobot` hanya dihapus bila seluruh nilai masih bawaan.
        $bobotDiubah = (int) $this->db->table('soal')
            ->where('bobot !=', 1.00)
            ->countAllResults();

        if ($bobotDiubah > 0) {
            $this->peringatan(
                'Terdapat ' . $bobotDiubah . ' soal dengan bobot berbeda dari nilai bawaan '
                . 'sehingga kolom `soal.bobot` TIDAK dihapus.'
            );
        } else {
            $this->forge->dropColumn('soal', 'bobot');
        }

        // 4. Kolom `soal_opsi.urutan` hanya dihapus bila urutannya masih bawaan.
        $urutanDiubah = (int) $this->db->table('soal_opsi')
            ->where('urutan !=', 1)
            ->countAllResults();

        if ($urutanDiubah > 0) {
            $this->peringatan(
                'Terdapat ' . $urutanDiubah . ' opsi dengan urutan berbeda dari nilai bawaan '
                . 'sehingga kolom `soal_opsi.urutan` TIDAK dihapus.'
            );
        } else {
            $this->forge->dropColumn('soal_opsi', 'urutan');
        }
    }

    /**
     * Memastikan tidak ada nilai enum jenis soal di luar daftar tipe baru.
     *
     * @throws \RuntimeException Bila terdapat tipe yang tidak dikenal.
     */
    private function periksaTipeSoalSaatIni(): void
    {
        $tipe = $this->db->table('soal')
            ->select('jenis')
            ->distinct()
            ->get()
            ->getResultArray();

        foreach ($tipe as $baris) {
            if (! in_array($baris['jenis'], self::TIPE_SOAL, true)) {
                throw new \RuntimeException(
                    'Migrasi dibatalkan karena terdapat soal dengan tipe yang tidak dikenal: '
                    . $baris['jenis'] . '.'
                );
            }
        }
    }

    /**
     * Memeriksa apakah sebuah kolom sudah ada pada sebuah tabel.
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
     * Menghitung jumlah baris sebuah tabel.
     */
    private function jumlahBaris(string $tabel): int
    {
        if (! $this->db->tableExists($tabel)) {
            return 0;
        }

        return (int) $this->db->table($tabel)->countAllResults();
    }

    /**
     * Menampilkan peringatan tanpa menghapus data.
     */
    private function peringatan(string $pesan): void
    {
        log_message('warning', '[Migrasi 000033] ' . $pesan);

        echo '    ! PERINGATAN: ' . $pesan . PHP_EOL;
    }
}
