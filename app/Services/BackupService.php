<?php

namespace App\Services;

use App\Models\DbBackupModel;
use CodeIgniter\Database\ConnectionInterface;
use RuntimeException;

/**
 * Pencadangan basis data (Modul I).
 *
 * Berkas cadangan berupa skrip SQL yang ditulis ke `writable/backups`
 * (di luar document root) dan dicatat pada tabel `db_backup`.
 *
 * ATURAN KEAMANAN:
 * - Nama berkas dibuat oleh sistem, tidak memakai masukan pengguna.
 * - Unduhan dan penghapusan hanya boleh menyentuh berkas di dalam folder
 *   `writable/backups`; path traversal ditolak.
 * - Pemulihan (restore) tidak dijalankan dari antarmuka agar data aktif
 *   tidak terhapus tanpa sengaja. Berkas cadangan dapat diunduh lalu
 *   dipulihkan secara manual melalui phpMyAdmin atau CLI.
 */
class BackupService
{
    /**
     * Nama folder cadangan di dalam `writable`.
     */
    public const FOLDER = 'backups';

    /**
     * Awalan path yang disimpan pada tabel `db_backup`.
     */
    public const AWALAN_PATH = 'writable/backups/';

    protected ConnectionInterface $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Membuat berkas cadangan baru beserta catatannya.
     *
     * @param string $awalan Awalan nama berkas (dipakai pengujian agar mudah dibersihkan).
     *
     * @return array{berhasil: bool, pesan: string, backup: array<string, mixed>|null}
     */
    public function buat(?int $userId = null, string $awalan = 'backup'): array
    {
        $folder = $this->folder();

        if (! is_dir($folder) && ! @mkdir($folder, 0755, true) && ! is_dir($folder)) {
            return $this->gagal('Folder cadangan tidak dapat dibuat: ' . $folder);
        }

        if (! is_writable($folder)) {
            return $this->gagal('Folder cadangan tidak dapat ditulis: ' . $folder);
        }

        $nama = $this->namaBerkas($awalan);
        $path = self::AWALAN_PATH . $nama;
        $lokasi = $folder . DIRECTORY_SEPARATOR . $nama;

        try {
            $isi = $this->dumpSql();
        } catch (\Throwable $galat) {
            return $this->gagal('Gagal menyusun cadangan: ' . $galat->getMessage());
        }

        if (@file_put_contents($lokasi, $isi, LOCK_EX) === false) {
            return $this->gagal('Berkas cadangan gagal ditulis.');
        }

        $ukuran = @filesize($lokasi);
        $ukuran = $ukuran === false ? 0 : (int) $ukuran;

        $model = new DbBackupModel();
        $id    = $model->insert([
            'nama_file'  => $nama,
            'path'       => $path,
            'ukuran'     => $ukuran,
            'dibuat_oleh' => $userId,
        ]);

        if ($id === false) {
            @unlink($lokasi);

            return $this->gagal('Catatan cadangan gagal disimpan: ' . implode(' ', $model->errors()));
        }

        return [
            'berhasil' => true,
            'pesan'    => 'Cadangan basis data berhasil dibuat (' . $this->formatUkuran($ukuran) . ').',
            'backup'   => $model->find((int) $id),
        ];
    }

    /**
     * Daftar cadangan terbaru beserta nama pembuatnya.
     *
     * @return list<array<string, mixed>>
     */
    public function daftar(): array
    {
        $baris = (new DbBackupModel())
            ->select('db_backup.*, users.nama_lengkap AS pembuat_nama')
            ->join('users', 'users.id = db_backup.dibuat_oleh', 'left')
            ->orderBy('db_backup.id', 'DESC')
            ->findAll();

        foreach ($baris as &$item) {
            $item['ukuran_format'] = $this->formatUkuran((int) $item['ukuran']);
            $item['ada_berkas']    = $this->lokasi($item) !== null;
            $item['pembuat_nama']  = (string) ($item['pembuat_nama'] ?? 'Sistem');
        }

        unset($item);

        return $baris;
    }

    /**
     * Menghapus berkas dan catatan cadangan.
     *
     * @return array{berhasil: bool, pesan: string}
     */
    public function hapus(int $id): array
    {
        $model = new DbBackupModel();
        $baris = $model->find($id);

        if ($baris === null) {
            return $this->gagal('Cadangan tidak ditemukan.', false);
        }

        $lokasi = $this->lokasi($baris);

        if ($lokasi !== null && is_file($lokasi) && ! @unlink($lokasi)) {
            return $this->gagal('Berkas cadangan gagal dihapus.', false);
        }

        $model->delete($id);

        return [
            'berhasil' => true,
            'pesan'    => 'Cadangan ' . $baris['nama_file'] . ' berhasil dihapus.',
        ];
    }

    /**
     * Lokasi fisik berkas cadangan, atau null bila di luar folder cadangan.
     *
     * @param array<string, mixed> $baris
     */
    public function lokasi(array $baris): ?string
    {
        $path = str_replace('\\', '/', (string) ($baris['path'] ?? ''));
        $nama = basename($path);

        if ($nama === '' || ! str_starts_with($path, self::AWALAN_PATH)) {
            return null;
        }

        if (isset($baris['nama_file']) && $nama !== basename((string) $baris['nama_file'])) {
            return null;
        }

        $lokasi = $this->folder() . DIRECTORY_SEPARATOR . $nama;

        return is_file($lokasi) ? $lokasi : null;
    }

    /**
     * Folder fisik cadangan.
     */
    public function folder(): string
    {
        return WRITEPATH . self::FOLDER;
    }

    /**
     * Total ukuran seluruh berkas cadangan (byte).
     */
    public function totalUkuran(): int
    {
        $total = 0;

        foreach ($this->daftar() as $item) {
            $total += (int) $item['ukuran'];
        }

        return $total;
    }

    /**
     * Menyusun isi berkas SQL dari seluruh tabel.
     */
    public function dumpSql(): string
    {
        $tabel = $this->db->listTables();
        sort($tabel);

        $isi = "-- E-Belajar SDK Bombo\n"
            . "-- Cadangan basis data: " . (string) ($this->db->database ?? '-') . "\n"
            . "-- Dibuat: " . date('Y-m-d H:i:s') . " (" . app_timezone() . ")\n"
            . "-- Jangan mengubah berkas ini secara manual.\n\n"
            . "SET NAMES utf8mb4;\n"
            . "SET FOREIGN_KEY_CHECKS = 0;\n"
            . "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n"
            . "START TRANSACTION;\n\n";

        foreach ($tabel as $nama) {
            $kutip = '`' . str_replace('`', '``', $nama) . '`';
            $baris = $this->db->query('SHOW CREATE TABLE ' . $kutip)->getRowArray();

            if ($baris === null) {
                continue;
            }

            $ddl = $baris['Create Table'] ?? (string) array_values($baris)[1];

            $isi .= 'DROP TABLE IF EXISTS ' . $kutip . ";\n" . $ddl . ";\n\n";

            $data = $this->db->table($nama)->get()->getResultArray();

            if ($data === []) {
                continue;
            }

            $kolom = array_keys($data[0]);
            $daftarKolom = implode(', ', array_map(static fn (string $kolom): string => '`' . str_replace('`', '``', $kolom) . '`', $kolom));

            foreach (array_chunk($data, 100) as $potongan) {
                $nilai = [];

                foreach ($potongan as $record) {
                    $nilai[] = '(' . implode(', ', array_map(fn ($item): string => $this->escapeNilai($item), array_values($record))) . ')';
                }

                $isi .= 'INSERT INTO ' . $kutip . ' (' . $daftarKolom . ") VALUES\n"
                    . implode(",\n", $nilai) . ";\n\n";
            }
        }

        return $isi . "COMMIT;\nSET FOREIGN_KEY_CHECKS = 1;\n";
    }

    /**
     * Membuat nama berkas yang aman dan unik.
     */
    protected function namaBerkas(string $awalan): string
    {
        $bersih = preg_replace('/[^A-Za-z0-9_-]+/', '-', $awalan) ?? 'backup';
        $bersih = trim($bersih, '-');

        if ($bersih === '') {
            $bersih = 'backup';
        }

        return $bersih . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sql';
    }

    /**
     * Mengubah nilai PHP menjadi literal SQL.
     */
    protected function escapeNilai(mixed $nilai): string
    {
        if ($nilai === null) {
            return 'NULL';
        }

        if (is_int($nilai) || is_float($nilai)) {
            return (string) $nilai;
        }

        return $this->db->escape((string) $nilai);
    }

    /**
     * Format ukuran berkas.
     */
    protected function formatUkuran(int $ukuran): string
    {
        if ($ukuran < 1024) {
            return $ukuran . ' B';
        }

        if ($ukuran < 1048576) {
            return number_format($ukuran / 1024, 1, ',', '.') . ' KB';
        }

        return number_format($ukuran / 1048576, 2, ',', '.') . ' MB';
    }

    /**
     * Hasil kegagalan.
     *
     * @return array{berhasil: bool, pesan: string, backup?: null}
     */
    protected function gagal(string $pesan, bool $denganBackup = true): array
    {
        $hasil = [
            'berhasil' => false,
            'pesan'    => $pesan,
        ];

        if ($denganBackup) {
            $hasil['backup'] = null;
        }

        return $hasil;
    }
}
