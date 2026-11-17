<?php

use CodeIgniter\Database\Migration;

/**
 * FASE 5A - Migrasi 2 dari 3: perluasan tabel kuis (asesmen).
 *
 * Tabel `kuis` diperluas dengan data tahun ajaran, materi asal, pengaturan
 * acak opsi, dan aturan penampilkan hasil. Tidak ada tabel kembar.
 *
 * ATURAN SKOR YANG BERLAKU (ringkasan; penjelasan lengkap pada README):
 * - Skor yang berlaku untuk sebuah soal pada sebuah kuis adalah `kuis_soal.skor`.
 * - `kuis.skor_per_soal` HANYA nilai bawaan (bukan penentu nilai). Nilai ini
 *   dipakai sebagai acuan awal ketika soal ditambahkan ke kuis.
 * - `soal.bobot` adalah bobot/poin maksimal soal dan menjadi nilai bawaan
 *   `kuis_soal.skor` ketika soal ditambahkan ke kuis.
 * - Nilai akhir percobaan = (poin diperoleh / total poin) x 100, dibulatkan
 *   2 desimal. Poin diperoleh = jumlah `percobaan_jawaban.skor` pada percobaan
 *   tersebut; total poin = jumlah `kuis_soal.skor` untuk soal-soal pada kuis.
 * - Bila seorang siswa melakukan beberapa percobaan, nilai yang dipakai
 *   adalah NILAI TERTINGGI dari percobaan-percobaan tersebut.
 * - Skor esai diisi guru dan tersimpan pada `percobaan_jawaban.skor`;
 *   nilai percobaan dihitung ulang setiap kali guru menilai esai.
 *
 * ATURAN TENGGAT PERCOBAAN:
 * - Tenggat percobaan adalah waktu yang lebih awal antara
 *   (`started_at` + `kuis.durasi_menit`) dan `kuis.tanggal_selesai`.
 * - Tenggat yang berlaku saat percobaan dimulai disimpan pada
 *   `percobaan.batas_waktu` (migrasi 000035) sehingga tetap konsisten
 *   walaupun data kuis berubah di kemudian hari.
 *
 * CATATAN KUNCI ASING:
 * - `kuis.tahun_ajaran_id` memakai ON DELETE RESTRICT: data kuis tidak boleh
 *   dihapus bersama tahun ajarannya agar riwayat asesmen tetap utuh.
 * - `kuis.materi_id` memakai ON DELETE SET NULL: menghapus materi tidak
 *   menghapus kuis yang terkait.
 *
 * KEAMANAN down():
 * - `down()` tidak menghapus data tanpa peringatan. Kolom yang masih berisi
 *   data akan dipertahankan dan dilaporkan, bukan dihapus sepihak.
 */
class TambahTahunAjaranDanMateriKeKuis extends Migration
{
    /**
     * Nama constraint kunci asing kuis ke tahun ajaran.
     */
    private const FK_TAHUN_AJARAN = 'kuis_tahun_ajaran_id_foreign';

    /**
     * Nama constraint kunci asing kuis ke materi.
     */
    private const FK_MATERI = 'kuis_materi_id_foreign';

    public function up()
    {
        // 1. Tahun ajaran ditambahkan lebih dulu sebagai nullable.
        if (! $this->kolomAda('kuis', 'tahun_ajaran_id')) {
            $this->forge->addColumn('kuis', [
                'tahun_ajaran_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'comment'    => 'Tahun ajaran kuis. Wajib diisi (menjadi NOT NULL setelah migrasi ini).',
                ],
            ]);
        }

        // 2. Seluruh kuis yang belum memiliki tahun ajaran diisi dengan tahun
        //    ajaran aktif (data demo maupun data asli).
        $this->isiTahunAjaranKuis();

        // 3. Kunci asing yang sudah ada dilepas sementara. MySQL tidak
        //    mengizinkan perubahan definisi kolom yang sedang dipakai pada
        //    foreign key constraint.
        $sudahAdaForeignKey = $this->foreignKeyAda('kuis', self::FK_TAHUN_AJARAN);

        if ($sudahAdaForeignKey) {
            $this->forge->dropForeignKey('kuis', self::FK_TAHUN_AJARAN);
        }

        // 4. Tahun ajaran menjadi wajib (NOT NULL).
        $this->forge->modifyColumn('kuis', [
            'tahun_ajaran_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
                'comment'    => 'Tahun ajaran kuis (wajib). ON DELETE RESTRICT agar riwayat asesmen tetap utuh.',
            ],
        ]);

        // 5. Kunci asing ke tahun ajaran dengan ON DELETE RESTRICT.
        $this->forge->addForeignKey('tahun_ajaran_id', 'tahun_ajaran', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->processIndexes('kuis');

        // 6. Materi asal kuis (nullable, ON DELETE SET NULL).
        if (! $this->kolomAda('kuis', 'materi_id')) {
            $this->forge->addColumn('kuis', [
                'materi_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'comment'    => 'Materi pembelajaran asal kuis. ON DELETE SET NULL.',
                ],
            ]);
        }

        if (! $this->foreignKeyAda('kuis', self::FK_MATERI)) {
            $this->forge->addForeignKey('materi_id', 'materi', 'id', 'CASCADE', 'SET NULL');
            $this->forge->processIndexes('kuis');
        }

        // 7. Pengaturan acak opsi (berbeda dari acak soal).
        if (! $this->kolomAda('kuis', 'acak_opsi')) {
            $this->forge->addColumn('kuis', [
                'acak_opsi' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'null'       => false,
                    'comment'    => '1 bila urutan opsi jawaban diacak pada setiap percobaan.',
                ],
            ]);
        }

        // 8. Aturan penampilkan hasil asesmen.
        if (! $this->kolomAda('kuis', 'tampilkan_hasil')) {
            $this->forge->addColumn('kuis', [
                'tampilkan_hasil' => [
                    'type'       => 'ENUM',
                    'constraint' => ['tidak', 'segera', 'setelah'],
                    'default'    => 'setelah',
                    'null'       => false,
                    'comment'    => 'Kapan hasil asesmen ditampilkan ke siswa: tidak, segera, atau setelah.',
                ],
            ]);
        }

        // 9. Penjelasan aturan skor pada komentar kolom.
        $this->forge->modifyColumn('kuis', [
            'skor_per_soal' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 0.00,
                'null'       => false,
                'comment'    => 'Nilai bawaan saja. Skor yang berlaku untuk setiap soal ada pada kuis_soal.skor (diambil dari soal.bobot saat soal ditambahkan ke kuis).',
            ],
        ]);

        $this->forge->modifyColumn('kuis_soal', [
            'skor' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 1.00,
                'null'       => false,
                'comment'    => 'Skor yang berlaku untuk soal ini pada kuis ini. Nilai akhir = (poin diperoleh / total poin) x 100, 2 desimal.',
            ],
        ]);
    }

    public function down()
    {
        // 1. `kuis.materi_id` hanya dihapus bila seluruh nilainya kosong.
        $materiDipakai = (int) $this->db->table('kuis')
            ->where('materi_id IS NOT NULL')
            ->countAllResults();

        if ($materiDipakai > 0) {
            $this->peringatan(
                'Terdapat ' . $materiDipakai . ' kuis yang masih menunjuk materi sehingga kolom '
                . '`kuis.materi_id` TIDAK dihapus.'
            );
        } else {
            $this->hapusForeignKey('kuis', self::FK_MATERI);
            $this->forge->dropColumn('kuis', 'materi_id');
        }

        // 2. `kuis.acak_opsi` hanya dihapus bila masih bernilai bawaan.
        $acakBerbeda = (int) $this->db->table('kuis')
            ->where('acak_opsi', 1)
            ->countAllResults();

        if ($acakBerbeda > 0) {
            $this->peringatan(
                'Terdapat ' . $acakBerbeda . ' kuis dengan pengaturan acak opsi aktif sehingga kolom '
                . '`kuis.acak_opsi` TIDAK dihapus.'
            );
        } else {
            $this->forge->dropColumn('kuis', 'acak_opsi');
        }

        // 3. `kuis.tampilkan_hasil` hanya dihapus bila masih bernilai bawaan.
        $hasilBerbeda = (int) $this->db->table('kuis')
            ->where('tampilkan_hasil !=', 'setelah')
            ->countAllResults();

        if ($hasilBerbeda > 0) {
            $this->peringatan(
                'Terdapat ' . $hasilBerbeda . ' kuis dengan aturan penampilkan hasil berbeda sehingga kolom '
                . '`kuis.tampilkan_hasil` TIDAK dihapus.'
            );
        } else {
            $this->forge->dropColumn('kuis', 'tampilkan_hasil');
        }

        // 4. `kuis.tahun_ajaran_id` kembali menjadi nullable. Kolom hanya
        //    dihapus bila seluruh nilainya kosong (tidak ada data yang hilang).
        $this->hapusForeignKey('kuis', self::FK_TAHUN_AJARAN);

        $this->forge->modifyColumn('kuis', [
            'tahun_ajaran_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
        ]);

        $tahunTerisi = (int) $this->db->table('kuis')
            ->where('tahun_ajaran_id IS NOT NULL')
            ->countAllResults();

        if ($tahunTerisi > 0) {
            $this->peringatan(
                'Terdapat ' . $tahunTerisi . ' kuis yang masih terisi tahun ajarannya sehingga kolom '
                . '`kuis.tahun_ajaran_id` TIDAK dihapus (nilainya dikosongkan menjadi NULL).'
            );

            $this->db->table('kuis')->update(['tahun_ajaran_id' => null]);
        } else {
            $this->forge->dropColumn('kuis', 'tahun_ajaran_id');
        }

        // 5. Komentar kolom skor dikembalikan ke kondisi semula.
        $this->forge->modifyColumn('kuis', [
            'skor_per_soal' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 0.00,
                'null'       => false,
            ],
        ]);

        $this->forge->modifyColumn('kuis_soal', [
            'skor' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 1.00,
                'null'       => false,
            ],
        ]);
    }

    /**
     * Mengisi `kuis.tahun_ajaran_id` dengan tahun ajaran aktif.
     *
     * Pada pemasangan dari nol (basis data masih kosong) tidak ada kuis yang
     * perlu diisi, sehingga fungsi ini dilewati dan kolom dapat langsung
     * dijadikan NOT NULL.
     *
     * @throws \RuntimeException Bila ada kuis tetapi tidak ada data tahun ajaran.
     */
    private function isiTahunAjaranKuis(): void
    {
        $jumlahKuis = (int) $this->db->table('kuis')->countAllResults();

        if ($jumlahKuis === 0) {
            return;
        }

        $tahunAktif = $this->db->table('tahun_ajaran')
            ->select('id')
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        if ($tahunAktif === null) {
            $tahunAktif = $this->db->table('tahun_ajaran')
                ->select('id')
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();
        }

        if ($tahunAktif === null) {
            throw new \RuntimeException(
                'Migrasi dibatalkan karena tabel `tahun_ajaran` masih kosong sementara '
                . 'tabel `kuis` sudah berisi ' . $jumlahKuis . ' baris. '
                . 'Tambahkan data tahun ajaran terlebih dahulu sebelum menjalankan migrasi ini.'
            );
        }

        $this->db->table('kuis')
            ->where('tahun_ajaran_id IS NULL')
            ->update(['tahun_ajaran_id' => (int) $tahunAktif['id']]);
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

    /**
     * Menghapus kunci asing bila constraint tersebut masih ada.
     */
    private function hapusForeignKey(string $tabel, string $nama): void
    {
        if ($this->foreignKeyAda($tabel, $nama)) {
            $this->forge->dropForeignKey($tabel, $nama);
        }
    }

    /**
     * Menampilkan peringatan tanpa menghapus data.
     */
    private function peringatan(string $pesan): void
    {
        log_message('warning', '[Migrasi 000034] ' . $pesan);

        echo '    ! PERINGATAN: ' . $pesan . PHP_EOL;
    }
}
