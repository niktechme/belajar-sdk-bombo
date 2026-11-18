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
 * Perintah ini hanya tersedia pada lingkungan development/testing.
 * Tidak ada penghapusan otomatis: pengguna melihat pratinjau jumlah
 * baris dan harus mengonfirmasi.
 *
 * Pemakaian:
 *     php spark demo:bersihkan --dry-run   (pratinjau, tidak menghapus)
 *     php spark demo:bersihkan             (pratinjau + konfirmasi)
 *     php spark demo:bersihkan --force     (tanpa konfirmasi, setelah pratinjau)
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
        if (! in_array(ENVIRONMENT, ['development', 'testing'], true)) {
            CLI::error('Perintah ini hanya tersedia pada lingkungan development atau testing.');
            CLI::write('Data pada lingkungan ' . ENVIRONMENT . ' tidak boleh dihapus melalui perintah demo.');
            CLI::write('Tidak ada data yang dihapus.');

            return 1;
        }

        $pratinjau = in_array('--dry-run', $params, true)
            || in_array('--pratinjau', $params, true)
            || CLI::getOption('dry-run') !== null
            || CLI::getOption('pratinjau') !== null;

        $dipaksa = in_array('--force', $params, true)
            || CLI::getOption('force') !== null
            || ($params[0] ?? null) === 'ya';

        // Hitung seluruh baris demo lebih dahulu agar pengguna melihat
        // dampak perintah sebelum memutuskan.
        $rencana = [];
        $total   = 0;

        foreach ($this->urutan as $tahap) {
            $jumlah = db_connect()
                ->table($tahap['tabel'])
                ->where('is_demo', 1)
                ->countAllResults();

            $rencana[] = ['label' => $tahap['label'], 'tabel' => $tahap['tabel'], 'jumlah' => $jumlah];
            $total += $jumlah;
        }

        CLI::write('PRATINJAU data contoh (is_demo = 1) yang akan dihapus:', 'yellow');

        foreach ($rencana as $baris) {
            if ($baris['jumlah'] === 0) {
                continue;
            }

            CLI::write(sprintf('  - %-30s %3d baris', $baris['label'], $baris['jumlah']));
        }

        CLI::write(sprintf('Total %d baris data demo. Data asli (is_demo = 0) tidak akan tersentuh.', $total));

        if ($total === 0) {
            CLI::write('Tidak ada data demo untuk dihapus.', 'green');

            return 0;
        }

        if ($pratinjau) {
            CLI::write('Mode pratinjau: tidak ada data yang dihapus.', 'green');

            return 0;
        }

        $jawaban = $dipaksa ? 'ya' : CLI::prompt('Hapus seluruh data contoh (demo)? Data asli tidak akan tersentuh. (ya/tidak)', 'tidak');

        if ($jawaban !== 'ya') {
            CLI::error('Pembatalan. Tidak ada data yang dihapus.');

            return 1;
        }

        CLI::write('Menghapus data contoh (demo) ...', 'green');

        $terhapus = 0;

        foreach ($rencana as $tahap) {
            if ($tahap['jumlah'] === 0) {
                continue;
            }

            db_connect()
                ->table($tahap['tabel'])
                ->where('is_demo', 1)
                ->delete();

            $terhapus += $tahap['jumlah'];

            CLI::write(sprintf('  - %-30s %3d baris dihapus', $tahap['label'], $tahap['jumlah']));
        }

        CLI::write(sprintf('Total %d baris data demo dihapus.', $terhapus), 'green');
        CLI::write('Data asli (impor guru/siswa, data penelitian, dan data yang masuk lewat aplikasi) tetap utuh.', 'green');

        return 0;
    }
}
