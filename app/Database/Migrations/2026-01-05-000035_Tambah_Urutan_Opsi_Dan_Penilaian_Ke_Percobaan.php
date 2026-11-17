<?php

use CodeIgniter\Database\Migration;

/**
 * FASE 5A - Migrasi 3 dari 3: perluasan tabel percobaan dan jawaban.
 *
 * ATURAN PENCATATAN JAWABAN:
 * - Jawaban siswa pada pilihan ganda/benar-salah SELALU mengacu ke `opsi_id`
 *   (bukan huruf label yang tampil). Kolom `jawaban_terpilih` yang berisi
 *   huruf hanya warisan dan tidak lagi dipakai sebagai acuan.
 * - `percobaan_jawaban.urutan_soal` menyimpan urutan soal pada percobaan
 *   tersebut dan `percobaan_jawaban.urutan_opsi` menyimpan urutan opsi pada
 *   percobaan tersebut. Karena keduanya disimpan per percobaan, urutan soal
 *   dan opsi tetap sama ketika halaman dimuat ulang atau dilanjutkan.
 *
 * ATURAN SKOR PER JAWABAN:
 * - Skor tiap jawaban disimpan pada `percobaan_jawaban.skor` (baik skor
 *   otomatis maupun skor esai yang diberikan guru).
 * - Nilai percobaan dihitung ulang setiap kali guru menilai esai; tidak ada
 *   kolom nilai_otomatis/nilai_esai pada tabel `percobaan`.
 * - Nilai akhir percobaan = (poin diperoleh / total poin) x 100, 2 desimal.
 *   Poin diperoleh = jumlah `percobaan_jawaban.skor`; total poin = jumlah
 *   `kuis_soal.skor` untuk soal-soal pada kuis tersebut.
 * - Bila seorang siswa melakukan beberapa percobaan, nilai yang dipakai
 *   adalah nilai tertinggi.
 *
 * ATURAN TENGGAT PERCOBAAN:
 * - Tenggat = waktu yang lebih awal antara (`started_at` + `kuis.durasi_menit`)
 *   dan `kuis.tanggal_selesai`. Tenggat yang berlaku saat percobaan dimulai
 *   disimpan pada `percobaan.batas_waktu` agar tetap konsisten.
 *
 * KEAMANAN down():
 * - `down()` tidak menghapus data tanpa peringatan. Kolom yang sudah berisi
 *   data penilaian akan dipertahankan dan dilaporkan, bukan dihapus sepihak.
 */
class TambahUrutanOpsiDanPenilaianKePercobaan extends Migration
{
    /**
     * Status percobaan sebelum migrasi ini.
     *
     * @var list<string>
     */
    private const STATUS_LAMA = ['berjalan', 'selesai', 'habis_waktu'];

    /**
     * Status percobaan setelah migrasi ini.
     *
     * @var list<string>
     */
    private const STATUS_BARU = ['berjalan', 'selesai', 'habis_waktu', 'menunggu_penilaian', 'dinilai'];

    /**
     * Nama constraint kunci asing jawaban ke pengguna (guru/penilai).
     */
    private const FK_DINILAI_OLEH = 'percobaan_jawaban_dinilai_oleh_foreign';

    /**
     * Nama constraint kunci asing jawaban ke opsi soal.
     */
    private const FK_OPSI = 'percobaan_jawaban_opsi_id_foreign';

    public function up()
    {
        // 1. Status percobaan ditambah status menunggu dan telah dinilai.
        $this->forge->modifyColumn('percobaan', [
            'status' => [
                'type'       => 'ENUM',
                'constraint' => self::STATUS_BARU,
                'default'    => 'berjalan',
                'null'       => false,
                'comment'    => 'Status percobaan: berjalan, selesai, habis_waktu, menunggu_penilaian, atau dinilai.',
            ],
        ]);

        // 2. Tenggat percobaan yang berlaku sejak percobaan dimulai.
        if (! $this->kolomAda('percobaan', 'batas_waktu')) {
            $this->forge->addColumn('percobaan', [
                'batas_waktu' => [
                    'type'    => 'DATETIME',
                    'null'    => true,
                    'comment' => 'Tenggat percobaan = waktu lebih awal antara (started_at + kuis.durasi_menit) dan kuis.tanggal_selesai.',
                ],
            ]);
        }

        // 3. Nilai percobaan: penjelasan rumus perhitungan.
        $this->forge->modifyColumn('percobaan', [
            'nilai' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 0.00,
                'null'       => false,
                'comment'    => 'Nilai akhir percobaan = (poin diperoleh / total poin) x 100, 2 desimal. Dihitung ulang setiap guru menilai esai.',
            ],
        ]);

        // 4. Urutan soal per percobaan.
        if (! $this->kolomAda('percobaan_jawaban', 'urutan_soal')) {
            $this->forge->addColumn('percobaan_jawaban', [
                'urutan_soal' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 0,
                    'null'       => false,
                    'comment'    => 'Urutan soal pada percobaan ini. Tetap sama saat halaman dimuat ulang atau dilanjutkan.',
                ],
            ]);
        }

        // 5. Urutan opsi per percobaan (hasil pengacakan bila diaktifkan).
        if (! $this->kolomAda('percobaan_jawaban', 'urutan_opsi')) {
            $this->forge->addColumn('percobaan_jawaban', [
                'urutan_opsi' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'comment'    => 'Urutan opsi pada percobaan ini. Tetap sama saat halaman dimuat ulang atau dilanjutkan.',
                ],
            ]);
        }

        // 6. Jawaban teks untuk soal isian dan esai.
        if (! $this->kolomAda('percobaan_jawaban', 'jawaban_teks')) {
            $this->forge->addColumn('percobaan_jawaban', [
                'jawaban_teks' => [
                    'type'    => 'TEXT',
                    'null'    => true,
                    'comment' => 'Jawaban teks siswa untuk soal isian atau esai.',
                ],
            ]);
        }

        // 7. Catatan dan metadata penilaian guru.
        if (! $this->kolomAda('percobaan_jawaban', 'catatan_guru')) {
            $this->forge->addColumn('percobaan_jawaban', [
                'catatan_guru' => [
                    'type'    => 'TEXT',
                    'null'    => true,
                    'comment' => 'Catatan dari guru/wali kelas atas penilaian jawaban ini.',
                ],
            ]);
        }

        if (! $this->kolomAda('percobaan_jawaban', 'dinilai_oleh')) {
            $this->forge->addColumn('percobaan_jawaban', [
                'dinilai_oleh' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'comment'    => 'Pengguna yang menilai jawaban esai ini.',
                ],
            ]);
        }

        if (! $this->kolomAda('percobaan_jawaban', 'dinilai_pada')) {
            $this->forge->addColumn('percobaan_jawaban', [
                'dinilai_pada' => [
                    'type'    => 'DATETIME',
                    'null'    => true,
                    'comment' => 'Waktu jawaban ini dinilai.',
                ],
            ]);
        }

        if (! $this->foreignKeyAda('percobaan_jawaban', self::FK_DINILAI_OLEH)) {
            $this->forge->addForeignKey('dinilai_oleh', 'users', 'id', 'CASCADE', 'SET NULL');
            $this->forge->processIndexes('percobaan_jawaban');
        }

        // 8. Penjelasan pada kolom warisan dan kolom nilai jawaban.
        //    Kolom `opsi_id` dipakai pada foreign key constraint, sehingga
        //    constraint-nya dilepas sementara lalu dipasang kembali.
        if ($this->foreignKeyAda('percobaan_jawaban', self::FK_OPSI)) {
            $this->forge->dropForeignKey('percobaan_jawaban', self::FK_OPSI);
        }

        $this->forge->modifyColumn('percobaan_jawaban', [
            'opsi_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'Opsi jawaban yang dipilih siswa. Acuan jawaban adalah opsi_id, bukan huruf label.',
            ],
        ]);

        // Kunci asing ke opsi soal selalu dipasang kembali (dilepas pada
        // langkah sebelumnya bila sudah ada).
        $this->forge->addForeignKey('opsi_id', 'soal_opsi', 'id', 'CASCADE', 'SET NULL');
        $this->forge->processIndexes('percobaan_jawaban');

        $this->forge->modifyColumn('percobaan_jawaban', [
            'jawaban_terpilih' => [
                'type'       => 'CHAR',
                'constraint' => 1,
                'null'       => true,
                'comment'    => 'Kolom warisan (huruf label). Tidak lagi dipakai sebagai acuan jawaban; gunakan opsi_id.',
            ],
        ]);

        $this->forge->modifyColumn('percobaan_jawaban', [
            'is_benar' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'comment'    => '1 bila jawaban dinyatakan benar. Untuk soal esai nilainya diisi setelah guru menilai.',
            ],
        ]);

        $this->forge->modifyColumn('percobaan_jawaban', [
            'skor' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 0.00,
                'null'       => false,
                'comment'    => 'Skor jawaban ini (otomatis atau dari guru). Nilai percobaan = jumlah skor jawaban.',
            ],
        ]);

        // 9. Lengkapi urutan pada jawaban lama yang sudah tersimpan.
        $this->db->query(
            'UPDATE percobaan_jawaban pj '
            . 'JOIN percobaan p ON p.id = pj.percobaan_id '
            . 'JOIN kuis_soal ks ON ks.kuis_id = p.kuis_id AND ks.soal_id = pj.soal_id '
            . 'SET pj.urutan_soal = ks.urutan '
            . 'WHERE pj.urutan_soal = 0'
        );

        $this->db->query(
            'UPDATE percobaan_jawaban pj '
            . 'JOIN soal_opsi o ON o.id = pj.opsi_id '
            . 'SET pj.urutan_opsi = o.urutan '
            . 'WHERE pj.urutan_opsi IS NULL'
        );
    }

    public function down()
    {
        // 1. Kolom penilaian guru hanya dihapus bila seluruhnya kosong.
        foreach (
            [
                'jawaban_teks' => 'isi jawaban teks',
                'catatan_guru' => 'catatan guru',
                'dinilai_pada' => 'waktu penilaian',
            ] as $kolom => $keterangan
        ) {
            $terisi = (int) $this->db->table('percobaan_jawaban')
                ->where($kolom . ' IS NOT NULL')
                ->countAllResults();

            if ($terisi > 0) {
                $this->peringatan(
                    'Terdapat ' . $terisi . ' baris dengan ' . $keterangan . ' sehingga kolom '
                    . '`percobaan_jawaban.' . $kolom . '` TIDAK dihapus.'
                );
            } else {
                $this->forge->dropColumn('percobaan_jawaban', $kolom);
            }
        }

        // 2. Kolom `dinilai_oleh` (relasi ke pengguna).
        $dinilaiOleh = (int) $this->db->table('percobaan_jawaban')
            ->where('dinilai_oleh IS NOT NULL')
            ->countAllResults();

        if ($dinilaiOleh > 0) {
            $this->peringatan(
                'Terdapat ' . $dinilaiOleh . ' jawaban yang sudah dinilai sehingga kolom '
                . '`percobaan_jawaban.dinilai_oleh` TIDAK dihapus.'
            );
        } else {
            $this->hapusForeignKey('percobaan_jawaban', self::FK_DINILAI_OLEH);
            $this->forge->dropColumn('percobaan_jawaban', 'dinilai_oleh');
        }

        // 3. Kolom urutan hanya dihapus bila masih kosong/nol.
        $urutanSoalTerisi = (int) $this->db->table('percobaan_jawaban')
            ->where('urutan_soal !=', 0)
            ->countAllResults();

        if ($urutanSoalTerisi > 0) {
            $this->peringatan(
                'Terdapat ' . $urutanSoalTerisi . ' jawaban dengan urutan soal sehingga kolom '
                . '`percobaan_jawaban.urutan_soal` TIDAK dihapus.'
            );
        } else {
            $this->forge->dropColumn('percobaan_jawaban', 'urutan_soal');
        }

        $urutanOpsiTerisi = (int) $this->db->table('percobaan_jawaban')
            ->where('urutan_opsi IS NOT NULL')
            ->countAllResults();

        if ($urutanOpsiTerisi > 0) {
            $this->peringatan(
                'Terdapat ' . $urutanOpsiTerisi . ' jawaban dengan urutan opsi sehingga kolom '
                . '`percobaan_jawaban.urutan_opsi` TIDAK dihapus.'
            );
        } else {
            $this->forge->dropColumn('percobaan_jawaban', 'urutan_opsi');
        }

        // 4. Tenggat percobaan hanya dihapus bila seluruhnya kosong.
        $batasTerisi = (int) $this->db->table('percobaan')
            ->where('batas_waktu IS NOT NULL')
            ->countAllResults();

        if ($batasTerisi > 0) {
            $this->peringatan(
                'Terdapat ' . $batasTerisi . ' percobaan yang sudah memiliki tenggat sehingga kolom '
                . '`percobaan.batas_waktu` TIDAK dihapus.'
            );
        } else {
            $this->forge->dropColumn('percobaan', 'batas_waktu');
        }

        // 5. Status percobaan hanya dikembalikan bila tidak ada percobaan
        //    berstatus menunggu_penilaian atau dinilai.
        $statusBaruTerisi = (int) $this->db->table('percobaan')
            ->whereIn('status', array_diff(self::STATUS_BARU, self::STATUS_LAMA))
            ->countAllResults();

        if ($statusBaruTerisi > 0) {
            $this->peringatan(
                'Terdapat ' . $statusBaruTerisi . ' percobaan berstatus menunggu_penilaian/dinilai sehingga '
                . 'kolom `percobaan.status` TIDAK dikembalikan.'
            );
        } else {
            $this->forge->modifyColumn('percobaan', [
                'status' => [
                    'type'       => 'ENUM',
                    'constraint' => self::STATUS_LAMA,
                    'default'    => 'berjalan',
                    'null'       => false,
                ],
            ]);
        }

        // 6. Komentar kolom dikembalikan ke kondisi semula.
        $this->forge->modifyColumn('percobaan', [
            'nilai' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 0.00,
                'null'       => false,
            ],
        ]);

        $this->hapusForeignKey('percobaan_jawaban', self::FK_OPSI);

        $this->forge->modifyColumn('percobaan_jawaban', [
            'opsi_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
        ]);

        $this->forge->addForeignKey('opsi_id', 'soal_opsi', 'id', 'CASCADE', 'SET NULL');
        $this->forge->processIndexes('percobaan_jawaban');

        $this->forge->modifyColumn('percobaan_jawaban', [
            'jawaban_terpilih' => [
                'type'       => 'CHAR',
                'constraint' => 1,
                'null'       => true,
            ],
        ]);

        $this->forge->modifyColumn('percobaan_jawaban', [
            'is_benar' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
            ],
        ]);

        $this->forge->modifyColumn('percobaan_jawaban', [
            'skor' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 2],
                'default'    => 0.00,
                'null'       => false,
            ],
        ]);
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
        log_message('warning', '[Migrasi 000035] ' . $pesan);

        echo '    ! PERINGATAN: ' . $pesan . PHP_EOL;
    }
}
