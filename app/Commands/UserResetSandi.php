<?php

namespace App\Commands;

use App\Models\PengaturanModel;
use App\Models\UsersModel;
use App\Services\AkunService;
use App\Services\KebijakanSandiService;
use App\Services\KredensialService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Perintah interaktif `php spark user:reset-sandi`.
 *
 * Mengatur ulang kata sandi satu akun. Bila kata sandi baru dikosongkan,
 * sistem membuat kata sandi acak yang sesuai kebijakan. Staf (admin, guru,
 * penilai) wajib mengganti kata sandi pada login berikutnya.
 *
 * Kata sandi acak disimpan sementara pada `writable/kredensial/*.txt`
 * (di luar document root). Berkas TIDAK terhapus dengan sendirinya:
 * penghapusan bergantung pada jadwal `php spark kredensial:bersihkan`
 * (disarankan setiap 5 menit) atau saat perintah pengguna berikutnya
 * dijalankan.
 */
class UserResetSandi extends BaseCommand
{
    protected $group       = 'Pengguna';
    protected $name        = 'user:reset-sandi';
    protected $description = 'Mengatur ulang kata sandi akun secara interaktif.';

    public function run(array $params)
    {
        $users = new UsersModel();

        // Bersihkan berkas kredensial dari perintah sebelumnya yang sudah
        // melewati 15 menit. Berkas berisi kata sandi tidak boleh menetap.
        $kedaluwarsa = KredensialService::bersihkanBerkasKedaluwarsa();

        CLI::write('Pengaturan ulang kata sandi akun', 'yellow');
        CLI::write('Basis data: ' . db_connect()->getDatabase() . ' (lingkungan: ' . ENVIRONMENT . ')');

        if ($kedaluwarsa !== []) {
            CLI::write('Berkas kredensial kedaluwarsa dibersihkan: ' . count($kedaluwarsa), 'green');
        }

        CLI::newLine();

        $username = trim(CLI::prompt('Nama pengguna'));

        if ($username === '') {
            CLI::error('Nama pengguna wajib diisi.');

            return 1;
        }

        $akun = $users->where('username', $username)->first();

        if ($akun === null) {
            CLI::error('Akun "' . $username . '" tidak ditemukan.');

            return 1;
        }

        $kebijakan = new KebijakanSandiService();
        $sandi     = $this->bacaSandi('Kata sandi baru (kosongkan untuk membuat acak)');

        if ($sandi === '') {
            $sandi = $akun['role'] === 'siswa'
                ? (new AkunService())->kataSandiSiswa()
                : $kebijakan->sandiStafAcak();

            // Kata sandi acak tidak pernah dicetak ke layar maupun log.
            // Nilainya disimpan pada berkas sekali baca di luar document root
            // agar pengelola server dapat mencatatnya lalu menghapus berkas.
            try {
                $berkasKredensial = $this->simpanKredensialSekali((string) $akun['username'], $sandi);
            } catch (RuntimeException $e) {
                CLI::error($e->getMessage());

                return 1;
            }

            CLI::newLine();
            CLI::write('Kata sandi acak dibuat dan TIDAK ditampilkan di layar.', 'yellow');
            CLI::write('Baca lalu hapus berkas berikut:', 'yellow');
            CLI::write('  ' . $berkasKredensial, 'green');
            CLI::write('Berkas berada di luar document root dan hanya dapat dibaca pengelola server.', 'yellow');
            CLI::write('Pindahkan kata sandi ke pengelola kata sandi, lalu hapus berkas SEGERA.', 'yellow');
            CLI::write('Berkas TIDAK terhapus dengan sendirinya. Hapus segera setelah dibaca, atau pastikan jadwal kredensial:bersihkan berjalan setiap 5 menit.', 'yellow');

            if (DIRECTORY_SEPARATOR === '\\') {
                CLI::write('Peringatan: izin 0600 TIDAK berlaku pada Windows (NTFS). Berkas dapat dibaca pengguna lain yang memiliki akses folder.', 'red');
            }
        } else {
            $kesalahan = $kebijakan->kesalahan($sandi, (string) $akun['role']);

            if ($kesalahan !== null) {
                CLI::error($kesalahan);

                return 1;
            }

            $ulangi = $this->bacaSandi('Ulangi kata sandi baru');

            if ($sandi !== $ulangi) {
                CLI::error('Kata sandi dan ulangannya tidak sama.');

                return 1;
            }
        }

        $wajib = (new PengaturanModel())->wajibGantiSandi((string) $akun['role']);

        $users->update($akun['id'], [
            'password_hash'        => password_hash($sandi, PASSWORD_DEFAULT),
            'must_change_password' => $wajib ? 1 : 0,
        ]);

        CLI::newLine();
        CLI::write('Kata sandi akun "' . $username . '" berhasil diatur ulang.', 'green');

        if ($wajib) {
            CLI::write('Pengguna wajib mengganti kata sandi pada login berikutnya.', 'green');
        }

        return 0;
    }

    /**
     * Menyimpan kata sandi acak pada berkas sekali baca.
     *
     * Berkas dibuat di `writable/kredensial` (di luar document root) dengan
     * izin terbatas. Perintah tidak pernah mencetak nilai kata sandi.
     */
    private function simpanKredensialSekali(string $username, string $sandi): string
    {
        $folder = WRITEPATH . 'kredensial';

        if (! is_dir($folder) && ! @mkdir($folder, 0700, true) && ! is_dir($folder)) {
            throw new RuntimeException('Folder kredensial sementara tidak dapat dibuat: ' . $folder);
        }

        $nama   = preg_replace('/[^A-Za-z0-9._-]/', '_', $username)
            . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.txt';
        $berkas = $folder . DIRECTORY_SEPARATOR . $nama;

        $isi = "KREDENSIAL SEMENTARA - E-Belajar SDK Bombo\n"
            . "Dibuat        : " . date('Y-m-d H:i:s') . "\n"
            . "Nama pengguna : " . $username . "\n"
            . "Kata sandi    : " . $sandi . "\n\n"
            . "Hapus berkas ini segera setelah dicatat. Nilai tidak dapat ditampilkan ulang.\n";

        if (@file_put_contents($berkas, $isi, LOCK_EX) === false) {
            throw new RuntimeException('Berkas kredensial sementara gagal ditulis: ' . $berkas);
        }

        @chmod($berkas, 0600);

        return $berkas;
    }

    /**
     * Membaca kata sandi dari terminal.
     */
    private function bacaSandi(string $label): string
    {
        $tersembunyi = DIRECTORY_SEPARATOR !== '\\' && function_exists('shell_exec');

        if ($tersembunyi) {
            @shell_exec('stty -echo 2>/dev/null');
        }

        try {
            return (string) CLI::prompt($label);
        } finally {
            if ($tersembunyi) {
                @shell_exec('stty echo 2>/dev/null');
                CLI::newLine();
            }
        }
    }
}
