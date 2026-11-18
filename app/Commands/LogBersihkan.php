<?php

namespace App\Commands;

use App\Services\KredensialService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Membersihkan log aplikasi, berkas debugbar, dan kredensial sementara.
 *
 * Rotasi sederhana berbasis umur berkas, cocok dijalankan dari cron atau
 * Penjadwal Tugas Windows:
 *
 *     php spark log:bersihkan --hari=14
 *
 * Selain log dan debugbar, perintah ini menghapus berkas
 * `writable/kredensial/*.txt` yang lebih lama dari 15 menit. Berkas
 * kredensial tidak boleh menetap karena berisi kata sandi sementara.
 * Perintah pengguna (`user:buat-admin`, `user:reset-sandi`) juga
 * membersihkan berkas kedaluwarsa saat dijalankan.
 */
class LogBersihkan extends BaseCommand
{
    protected $group       = 'Pemeliharaan';
    protected $name        = 'log:bersihkan';
    protected $description = 'Menghapus log, debugbar, dan kredensial sementara yang kedaluwarsa.';
    protected $usage       = 'log:bersihkan [--hari=14] [--uji]';

    public function run(array $params)
    {
        $hari = (int) (CLI::getOption('hari') ?? 14);

        if ($hari < 1) {
            CLI::error('Nilai --hari minimal 1.');

            return EXIT_ERROR;
        }

        $batas = time() - ($hari * 86400);
        $uji   = (bool) CLI::getOption('uji');

        $daftar = [
            'log'      => WRITEPATH . 'logs',
            'debugbar' => WRITEPATH . 'debugbar',
        ];

        $total = 0;

        foreach ($daftar as $label => $folder) {
            if (! is_dir($folder)) {
                continue;
            }

            $berkas = glob($folder . DIRECTORY_SEPARATOR . '*') ?: [];
            $hapus  = 0;

            foreach ($berkas as $jalur) {
                if (! is_file($jalur)) {
                    continue;
                }

                $nama = basename($jalur);

                // Jangan hapus berkas penjaga direktori atau berkas aktif.
                if (in_array($nama, ['index.html', '.htaccess'], true)) {
                    continue;
                }

                if ($label === 'log' && ! preg_match('/^(log-|hari-uji-|server-uji)/', $nama)) {
                    continue;
                }

                if ($label === 'debugbar' && ! preg_match('/\.json$/', $nama)) {
                    continue;
                }

                $waktu = @filemtime($jalur);

                if ($waktu === false || $waktu >= $batas) {
                    continue;
                }

                if ($uji) {
                    CLI::write('[UJI] akan dihapus: ' . $jalur, 'yellow');
                    $hapus++;

                    continue;
                }

                if (@unlink($jalur)) {
                    $hapus++;
                }
            }

            $total += $hapus;

            CLI::write(sprintf('%-10s : %d berkas dihapus', $label, $hapus), 'green');
        }

        // Kredensial sementara: masa berlaku tetap 15 menit, terlepas dari
        // nilai --hari yang dipakai untuk log.
        $kredensial = KredensialService::bersihkanBerkasKedaluwarsa(
            KredensialService::UMUR_DETIK,
            $uji
        );

        if ($uji) {
            foreach ($kredensial as $jalur) {
                CLI::write('[UJI] akan dihapus: ' . $jalur, 'yellow');
            }
        }

        $total += count($kredensial);

        CLI::write(sprintf('%-10s : %d berkas dihapus', 'kredensial', count($kredensial)), 'green');

        if ($uji) {
            CLI::write('Mode uji: tidak ada berkas yang benar-benar dihapus.', 'yellow');
        }

        CLI::write('Total berkas lama dihapus: ' . $total, 'green');

        return EXIT_SUCCESS;
    }
}
