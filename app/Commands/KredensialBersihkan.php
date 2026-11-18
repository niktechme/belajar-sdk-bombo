<?php

namespace App\Commands;

use App\Services\KredensialService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Membersihkan berkas kredensial sementara yang sudah kedaluwarsa.
 *
 * Perintah ini HANYA menyentuh `writable/kredensial/*.txt` yang lebih lama
 * dari 15 menit. Log, cache, dan berkas lain tidak dihapus.
 *
 * Berkas kredensial TIDAK terhapus dengan sendirinya. Penghapusan bergantung
 * pada jadwal yang menjalankan perintah ini, misalnya cron setiap 5 menit
 * atau Penjadwal Tugas Windows. Tanpa jadwal tersebut, berkas tetap ada.
 *
 * Pemakaian:
 *     php spark kredensial:bersihkan
 *     php spark kredensial:bersihkan --umur=900
 *     php spark kredensial:bersihkan --uji
 */
class KredensialBersihkan extends BaseCommand
{
    protected $group       = 'Pemeliharaan';
    protected $name        = 'kredensial:bersihkan';
    protected $description = 'Menghapus berkas kredensial sementara yang lebih lama dari 15 menit.';
    protected $usage       = 'kredensial:bersihkan [--umur=900] [--uji]';

    public function run(array $params)
    {
        $umur = (int) (CLI::getOption('umur') ?? KredensialService::UMUR_DETIK);

        if ($umur < 1) {
            CLI::error('Nilai --umur minimal 1 detik.');

            return EXIT_ERROR;
        }

        $uji   = (bool) CLI::getOption('uji');
        $folder = KredensialService::folderBerkas();

        if (! is_dir($folder)) {
            CLI::write('Folder kredensial belum ada: ' . $folder, 'yellow');
            CLI::write('Total berkas kedaluwarsa: 0', 'green');

            return EXIT_SUCCESS;
        }

        $daftar = KredensialService::bersihkanBerkasKedaluwarsa($umur, $uji);

        foreach ($daftar as $jalur) {
            CLI::write(($uji ? '[UJI] akan dihapus: ' : 'Dihapus: ') . $jalur, $uji ? 'yellow' : 'green');
        }

        if ($uji) {
            CLI::write('Mode uji: tidak ada berkas yang benar-benar dihapus.', 'yellow');
        }

        CLI::write(sprintf(
            'Total berkas kedaluwarsa: %d (batas umur %d detik)',
            count($daftar),
            $umur
        ), 'green');

        return EXIT_SUCCESS;
    }
}
