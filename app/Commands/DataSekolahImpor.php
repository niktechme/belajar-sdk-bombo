<?php

namespace App\Commands;

use App\Services\ImporDataSekolahService;
use App\Services\KredensialService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * Impor data guru dan rombel dari berkas CSV.
 *
 * Sumber bawaan: `writable/import/guru.csv` dan `writable/import/rombel.csv`.
 * Perintah ini tidak pernah menyalin berkas sumber dan tidak menyentuh data
 * siswa, kuis, atau akun lain.
 *
 * Keamanan:
 * - Semua penulisan berada dalam satu transaksi.
 * - `--dry-run` tidak menulis apa pun dan menyamarkan NIP/NUPTK.
 * - Kata sandi akun baru hanya ditulis ke kartu login PDF sementara di
 *   `writable/kredensial/`; terminal hanya menerima jalur berkasnya.
 * - `--ya` hanya boleh pada basis data uji berakhiran `_test`.
 */
class DataSekolahImpor extends BaseCommand
{
    protected $group       = 'Data Sekolah';
    protected $name        = 'data-sekolah:impor';
    protected $description = 'Mengimpor data guru dan rombel dari berkas CSV.';
    protected $usage       = 'data-sekolah:impor [--dry-run] [--guru] [--rombel] [--folder <folder>] [--ya] [--pengampu-wali]';
    protected $options     = [
        '--dry-run'      => 'Tampilkan rencana tanpa menulis ke basis data.',
        '--guru'         => 'Hanya impor guru.',
        '--rombel'       => 'Hanya impor rombel.',
        '--folder'       => 'Folder berisi guru.csv dan rombel.csv (bawaan writable/import).',
        '--ya'           => 'Lewati konfirmasi. Hanya diizinkan pada basis data uji berakhiran _test.',
        '--pengampu-wali' => 'Jadikan wali kelas sebagai pengampu semua mata pelajaran di kelasnya.',
    ];

    public function run(array $params)
    {
        $dryRun      = CLI::getOption('dry-run') !== null || in_array('--dry-run', $params, true);
        $mintaGuru   = CLI::getOption('guru') !== null || in_array('--guru', $params, true);
        $mintaRombel = CLI::getOption('rombel') !== null || in_array('--rombel', $params, true);
        $lewati      = CLI::getOption('ya') !== null || in_array('--ya', $params, true);
        $pengampu    = CLI::getOption('pengampu-wali') !== null || in_array('--pengampu-wali', $params, true);

        if (! $mintaGuru && ! $mintaRombel) {
            $mintaGuru   = true;
            $mintaRombel = true;
        }

        if (! $mintaRombel) {
            $pengampu = false;
        }

        $namaBasisData = (string) db_connect()->getDatabase();

        if ($lewati && ! self::bolehLewatiKonfirmasi($namaBasisData)) {
            CLI::error(
                'Opsi --ya hanya diizinkan bila nama basis data berakhiran _test. '
                . 'Basis data saat ini: ' . $namaBasisData . '. '
                . 'Pada basis data produksi, konfirmasi interaktif wajib dijawab.'
            );

            return EXIT_ERROR;
        }

        $folder = $this->folderImpor();

        CLI::write('Impor data sekolah', 'yellow');
        CLI::write('Basis data : ' . $namaBasisData . ' (lingkungan: ' . ENVIRONMENT . ')');
        CLI::write('Folder CSV : ' . $folder);

        if (! is_dir($folder)) {
            CLI::error('Folder CSV tidak ditemukan: ' . $folder);

            return EXIT_ERROR;
        }

        // Bersihkan kartu login/kredensial dari proses sebelumnya yang sudah
        // melewati 15 menit. Berkas berisi kata sandi tidak boleh menetap.
        $kedaluwarsa = KredensialService::bersihkanBerkasKedaluwarsa();

        if ($kedaluwarsa !== []) {
            CLI::write('Berkas kredensial kedaluwarsa dibersihkan: ' . count($kedaluwarsa), 'green');
        }

        try {
            $layanan = new ImporDataSekolahService();
            $rencana = $layanan->susun($mintaGuru, $mintaRombel, $pengampu, $folder);
        } catch (Throwable $e) {
            CLI::error($e->getMessage());

            return EXIT_ERROR;
        }

        $this->cetakRencana($layanan, $rencana, $dryRun);

        if ($dryRun) {
            CLI::newLine();
            CLI::write('PRATINJAU: tidak ada perubahan yang ditulis ke basis data.', 'yellow');

            return EXIT_SUCCESS;
        }

        if (! $lewati) {
            CLI::newLine();
            $jawab = strtolower(trim((string) CLI::prompt('Ketik "ya" untuk menulis perubahan ke basis data')));

            if (! in_array($jawab, ['ya', 'y'], true)) {
                CLI::write('Dibatalkan. Tidak ada perubahan yang ditulis.', 'yellow');

                return EXIT_SUCCESS;
            }
        }

        try {
            $hasil = $layanan->terapkan($rencana);
        } catch (Throwable $e) {
            CLI::error('Impor dibatalkan dan seluruh perubahan dibatalkan (rollback): ' . $e->getMessage());

            return EXIT_ERROR;
        }

        $this->cetakHasil($hasil);

        return EXIT_SUCCESS;
    }

    /**
     * Opsi --ya hanya untuk basis data uji.
     */
    public static function bolehLewatiKonfirmasi(string $namaBasisData): bool
    {
        return str_ends_with(strtolower(trim($namaBasisData)), '_test');
    }

    /**
     * Menentukan folder CSV.
     */
    private function folderImpor(): string
    {
        $folder = CLI::getOption('folder');

        if (! is_string($folder) || trim($folder) === '') {
            return rtrim(WRITEPATH . 'import', "\\/");
        }

        $folder = trim($folder);

        if (preg_match('#^([A-Za-z]:[\\\\/]|[\\\\/])#', $folder) !== 1) {
            $folder = ROOTPATH . $folder;
        }

        return rtrim($folder, "\\/");
    }

    /**
     * Mencetak rencana impor.
     *
     * @param array<string, mixed> $rencana
     */
    private function cetakRencana(ImporDataSekolahService $layanan, array $rencana, bool $dryRun): void
    {
        CLI::newLine();
        CLI::write($dryRun ? 'PRATINJAU RENCANA IMPOR' : 'RENCANA IMPOR', 'yellow');
        CLI::write('Tahun ajaran aktif: ' . (string) $rencana['tahun_ajaran']['label']);

        if ($rencana['guru'] !== []) {
            CLI::newLine();
            CLI::write('=== GURU ===', 'yellow');

            $baris = [];

            foreach ($rencana['guru'] as $guru) {
                $akun = $guru['akun_aksi'] === 'buat'
                    ? 'akun baru (' . $guru['username'] . ')'
                    : 'akun tetap';

                $baris[] = [
                    $guru['aksi'],
                    $guru['nama_lengkap'],
                    ImporDataSekolahService::samarkan((string) $guru['nuptk']),
                    ImporDataSekolahService::samarkan((string) $guru['nip']),
                    $akun,
                ];
            }

            CLI::table($baris, ['Status', 'Nama', 'NUPTK', 'NIP', 'Akun']);
        }

        if ($rencana['rombel'] !== []) {
            CLI::newLine();
            CLI::write('=== ROMBEL ===', 'yellow');

            $baris = [];

            foreach ($rencana['rombel'] as $rombel) {
                $wali = $rombel['wali_nama'] === ''
                    ? '-'
                    : $rombel['wali_nama'];

                if ($rombel['wali_nama'] !== ''
                    && $rombel['wali_plan_index'] === null
                    && $rombel['wali_guru_id'] === null) {
                    $wali .= ' (TIDAK DITEMUKAN)';
                }

                $ganti = $rombel['ganti_nama_dari'] !== null
                    ? ' (ganti dari ' . $rombel['ganti_nama_dari'] . ')'
                    : '';

                $baris[] = [
                    $rombel['aksi'],
                    $rombel['nama'] . $ganti,
                    $rombel['tingkat'],
                    $rombel['ruangan'] ?? '-',
                    $wali,
                ];
            }

            CLI::table($baris, ['Status', 'Nama', 'Tingkat', 'Ruangan', 'Wali Kelas']);
        }

        $ringkasan = $layanan->ringkasRencana($rencana);

        CLI::newLine();
        CLI::write('Ringkasan:', 'yellow');

        if ($rencana['minta_guru']) {
            CLI::write(sprintf(
                'Guru   : %d dibuat, %d diperbarui, %d dilewati; akun baru: %d',
                $ringkasan['guru']['dibuat'],
                $ringkasan['guru']['diperbarui'],
                $ringkasan['guru']['dilewati'],
                $ringkasan['guru']['akun_baru']
            ));
        }

        if ($rencana['minta_rombel']) {
            CLI::write(sprintf(
                'Rombel : %d dibuat, %d diperbarui, %d dilewati; wali terhubung: %d',
                $ringkasan['rombel']['dibuat'],
                $ringkasan['rombel']['diperbarui'],
                $ringkasan['rombel']['dilewati'],
                $ringkasan['rombel']['wali_terhubung']
            ));
        }

        if ($rencana['pengampu_wali']) {
            CLI::write(sprintf(
                'Pengampu wali: %d baris baru, %d sudah ada',
                $ringkasan['pengampu']['ditambah'],
                $ringkasan['pengampu']['sudah_ada']
            ));
        }

        foreach ($rencana['peringatan'] as $pesan) {
            CLI::write('Peringatan: ' . $pesan, 'yellow');
        }
    }

    /**
     * Mencetak hasil impor.
     *
     * @param array<string, mixed> $hasil
     */
    private function cetakHasil(array $hasil): void
    {
        CLI::newLine();
        CLI::write('RINGKASAN IMPOR', 'green');
        CLI::write('Tahun ajaran aktif: ' . (string) $hasil['tahun_ajaran']['label']);

        CLI::write(sprintf(
            'Guru   : %d dibuat, %d diperbarui, %d dilewati; akun baru: %d',
            $hasil['guru']['dibuat'],
            $hasil['guru']['diperbarui'],
            $hasil['guru']['dilewati'],
            $hasil['guru']['akun_baru']
        ));
        CLI::write(sprintf(
            'Rombel : %d dibuat, %d diperbarui, %d dilewati; wali terhubung: %d',
            $hasil['rombel']['dibuat'],
            $hasil['rombel']['diperbarui'],
            $hasil['rombel']['dilewati'],
            $hasil['rombel']['wali_terhubung']
        ));

        if ($hasil['pengampu']['ditambah'] > 0 || $hasil['pengampu']['sudah_ada'] > 0) {
            CLI::write(sprintf(
                'Pengampu wali: %d ditambahkan, %d sudah ada',
                $hasil['pengampu']['ditambah'],
                $hasil['pengampu']['sudah_ada']
            ));
        }

        CLI::newLine();
        CLI::write('Impor selesai. Seluruh perubahan tersimpan dalam satu transaksi.', 'green');

        if ($hasil['kredensial_pdf'] !== null) {
            CLI::write('Kartu login PDF: ' . $hasil['kredensial_pdf'], 'green');
            CLI::write('Kata sandi TIDAK ditampilkan di terminal maupun log.', 'yellow');
            CLI::write('Cetak kartu login, bagikan, lalu hapus berkas PDF SEGERA.', 'yellow');
            CLI::write('Berkas juga dibersihkan otomatis oleh kredensial:bersihkan setelah 15 menit.', 'yellow');

            if (DIRECTORY_SEPARATOR === '\\') {
                CLI::write('Peringatan: izin 0600 TIDAK berlaku pada Windows (NTFS).', 'red');
            }
        } else {
            CLI::write('Tidak ada akun guru baru; kartu login tidak dibuat.', 'yellow');
        }
    }
}
