<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Perintah `php spark demo:bersihkan`.
 *
 * Menghapus **hanya data contoh (demo)**. Setiap baris data demo
 * ditandai dengan kolom `is_demo = 1` saat dibuat oleh `DemoSeeder`.
 * Data asli (hasil impor guru/siswa, data penelitian, dan data
 * yang masuk melalui antarmuka aplikasi) memiliki `is_demo = 0`
 * sehingga tidak pernah ikut terhapus.
 *
 * Penghapusan dilakukan per baris (bukan TRUNCATE) dan mengikuti urutan
 * dependensi foreign key.
 *
 * Pemakaian:
 *     php spark demo:bersihkan          (menampilkan konfirmasi)
 *     php spark demo:bersihkan ya       (tanpa konfirmasi)
 *     php spark demo:bersihkan --force  (tanpa konfirmasi)
 */
class DemoBersihkan extends BaseCommand
{
    protected $group       = 'Demo';
    protected $name        = 'demo:bersihkan';
    protected $description = 'Menghapus hanya data contoh (demo) tanpa menyentuh data asli.';

    /**
     * Urutan penghapusan mengikuti dependensi foreign key.
     *
     * @var list<array{label: string, tabel: string}>
     */
    private array $urutan = [
        ['label' => 'Jawaban angket', 'tabel' => 'angket_jawaban'],
        ['label' => 'Responden angket', 'tabel' => 'angket_responden'],
        ['label' => 'Butir angket', 'tabel' => 'angket_item'],
        ['label' => 'Aspek angket', 'tabel' => 'angket_aspek'],
        ['label' => 'Angket', 'tabel' => 'angket'],
        ['label' => 'Jawaban percobaan', 'tabel' => 'percobaan_jawaban'],
        ['label' => 'Percobaan kuis', 'tabel' => 'percobaan'],
        ['label' => 'Soal pada kuis', 'tabel' => 'kuis_soal'],
        ['label' => 'Kuis', 'tabel' => 'kuis'],
        ['label' => 'Opsi jawaban', 'tabel' => 'soal_opsi'],
        ['label' => 'Bank soal', 'tabel' => 'soal'],
        ['label' => 'Lampiran materi', 'tabel' => 'materi_lampiran'],
        ['label' => 'Materi pembelajaran', 'tabel' => 'materi'],
        ['label' => 'Aktivitas siswa', 'tabel' => 'aktivitas_siswa'],
        ['label' => 'KKTP dan nilai ketuntasan', 'tabel' => 'mapel_kktp'],
        ['label' => 'Data pengampu', 'tabel' => 'pengampu'],
        ['label' => 'Data siswa', 'tabel' => 'siswa'],
        ['label' => 'Data guru', 'tabel' => 'guru'],
        ['label' => 'Akun pengguna demo', 'tabel' => 'users'],
    ];

    public function run(array $params)
    {
        $dipaksa = in_array('--force', $params, true) || ($params[0] ?? null) === 'ya';
        $jawaban = $dipaksa ? 'ya' : CLI::prompt('Hapus seluruh data contoh (demo)? Data asli tidak akan tersentuh. (ya/tidak)', 'tidak');

        if ($jawaban !== 'ya') {
            CLI::error('Pembatalan. Tidak ada data yang dihapus.');

            return 1;
        }

        CLI::write('Menghapus data contoh (demo) ...', 'green');

        $total = 0;

        foreach ($this->urutan as $tahap) {
            $jumlah = db_connect()
                ->table($tahap['tabel'])
                ->where('is_demo', 1)
                ->countAllResults();

            if ($jumlah === 0) {
                continue;
            }

            db_connect()
                ->table($tahap['tabel'])
                ->where('is_demo', 1)
                ->delete();

            $total += $jumlah;

            CLI::write(sprintf('  - %-30s %3d baris dihapus', $tahap['label'], $jumlah));
        }

        CLI::write(sprintf('Total %d baris data demo dihapus.', $total), 'green');
        CLI::write('Data asli (impor guru/siswa, data penelitian, dan data yang masuk lewat aplikasi) tetap utuh.', 'green');

        return 0;
    }
}
