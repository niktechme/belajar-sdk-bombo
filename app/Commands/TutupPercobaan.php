<?php

namespace App\Commands;

use App\Services\PercobaanService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Perintah `php spark percobaan:tutup`.
 *
 * Menutup percobaan yang sudah melewati batas waktu (penutupan malas).
 *
 * CATATAN:
 * - Penutupan malas tetap berjalan otomatis tanpa perintah ini: saat seorang
 *   siswa membuka halamannya atau seorang guru membuka rekap, percobaan yang
 *   lewat batas waktu langsung diselesaikan. Perintah ini hanya pelengkap,
 *   misalnya untuk dijalankan terjadwal dari Task Scheduler.
 *
 * Pemakaian:
 *     php spark percobaan:tutup
 */
class TutupPercobaan extends BaseCommand
{
    protected $group       = 'Percobaan';
    protected $name        = 'percobaan:tutup';
    protected $description = 'Menutup percobaan kuis yang sudah melewati batas waktu.';

    public function run(array $params)
    {
        $layanan = new PercobaanService();

        $jumlah = $layanan->tutupPercobaanTerlambat();

        if ($jumlah === 0) {
            CLI::write('Tidak ada percobaan yang melewati batas waktu.', 'green');

            return 0;
        }

        CLI::write(sprintf('%d percobaan ditutup (habis_waktu) dan dinilai.', $jumlah), 'green');

        return 0;
    }
}
