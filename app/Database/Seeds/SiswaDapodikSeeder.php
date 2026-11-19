<?php

namespace App\Database\Seeds;

use App\Models\SiswaModel;
use App\Services\AkunService;
use App\Services\EksporService;
use App\Services\KredensialService;
use CodeIgniter\Database\Seeder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Seeder data siswa dari berkas Excel Dapodik.
 *
 * Berkas sumber TIDAK disimpan di repositori. Seeder membaca berkas dari
 * `writable/import/siswa.xlsx` (atau jalur pada environment variable
 * `SISWA_DAPODIK_XLSX`) sehingga data asli tetap berada di luar kode.
 *
 * Format yang didukung:
 * - Ekspor Dapodik: judul di beberapa baris awal, header berisi
 *   `Nama`, `NIPD`, `JK`, `NISN`, `Tempat Lahir`, `Tanggal Lahir`,
 *   `Alamat`, dan `Kelas`; data dimulai setelah header.
 * - Templat impor aplikasi: header pada baris pertama dengan kolom
 *   `Nama Lengkap`, `NIS`, `NISN`, `Jenis Kelamin`, dan seterusnya.
 *
 * Ketentuan:
 * - Semua nilai dibaca sebagai teks agar NIPD/NISN berawalan nol tetap utuh.
 * - NISN unik bila diisi. Baris tanpa NISN tetap diimpor dengan NIPD sebagai
 *   identitas sementara (kolom `nisn` dibiarkan NULL dan dilaporkan).
 * - Kelas dinormalkan: `Kelas 3` menjadi `3A`, `Kelas 3b` menjadi `3B`,
 *   dan seterusnya. Kelas 1 dan 2 tetap. Bila kelas tujuan belum ada,
 *   seeder berhenti sebelum menulis apa pun (jalankan impor rombel dahulu).
 * - Khusus `Kelas 6` tanpa sufiks, siswa dibagi merata secara alfabetis:
 *   paruh pertama ke `6A`, paruh kedua ke `6B`. Bila `6B` belum ada, semua
 *   masuk `6A`.
 * - NIK, agama, nama ayah, dan nama ibu diimpor bila kolomnya tersedia.
 * - Impor ulang idempoten berdasarkan NISN (atau NIPD bila NISN kosong):
 *   data siswa dilengkapi, akun yang sudah ada tidak diganti nama pengguna
 *   maupun kata sandinya.
 * - Akun siswa baru memakai NISN sebagai nama pengguna, atau NIPD bila NISN
 *   kosong, dengan kata sandi acak. Kata sandi hanya ditulis ke kartu login
 *   PDF sementara di `writable/kredensial/`; terminal hanya mencetak jalur
 *   berkasnya.
 */
class SiswaDapodikSeeder extends Seeder
{
    /**
     * Environment variable untuk menunjuk berkas sumber lain (dipakai uji).
     */
    public const ENV_BERKAS = 'SISWA_DAPODIK_XLSX';

    /**
     * Nama kolom yang dikenali beserta aliasnya.
     *
     * @var array<string, list<string>>
     */
    private const KOLOM = [
        'nama_lengkap'   => ['NAMA LENGKAP', 'NAMA'],
        'nis'            => ['NIS', 'NIPD', 'NOMOR INDUK SISWA'],
        'nisn'           => ['NISN'],
        'nik'            => ['NIK'],
        'agama'          => ['AGAMA'],
        'nama_ayah'      => ['NAMA AYAH', 'AYAH'],
        'nama_ibu'       => ['NAMA IBU', 'IBU'],
        'jenis_kelamin'  => ['JENIS KELAMIN', 'JK'],
        'tempat_lahir'   => ['TEMPAT LAHIR'],
        'tanggal_lahir'  => ['TANGGAL LAHIR'],
        'alamat'         => ['ALAMAT'],
        'no_hp'          => ['NOMOR HP', 'NO HP', 'NO. HP', 'NO HP/WA'],
        'kelas'          => ['KELAS'],
    ];

    /**
     * Ringkasan hasil proses terakhir.
     *
     * @var array<string, mixed>
     */
    private array $ringkasan = [];

    /**
     * Kredensial akun baru (hanya di memori sampai ditulis ke PDF).
     *
     * @var list<array{nama: string, username: string, password: string, peran: string, kelas: string}>
     */
    private array $kredensial = [];

    /**
     * Titik masuk `php spark db:seed SiswaDapodikSeeder`.
     */
    public function run()
    {
        try {
            $ringkasan = $this->jalankan();
        } catch (Throwable $e) {
            fwrite(STDERR, 'Impor siswa dibatalkan: ' . $e->getMessage() . PHP_EOL);

            return;
        }

        fwrite(STDOUT, PHP_EOL . 'Impor siswa Dapodik' . PHP_EOL);
        fwrite(STDOUT, 'Berkas      : ' . $ringkasan['berkas'] . PHP_EOL);
        fwrite(STDOUT, 'Basis data  : ' . $ringkasan['basis_data'] . PHP_EOL);
        fwrite(STDOUT, 'Dibuat      : ' . $ringkasan['dibuat'] . PHP_EOL);
        fwrite(STDOUT, 'Diperbarui  : ' . $ringkasan['diperbarui'] . PHP_EOL);
        fwrite(STDOUT, 'Tidak diimpor: ' . count($ringkasan['dilewati_baris']) . PHP_EOL);
        fwrite(STDOUT, 'Akun baru   : ' . $ringkasan['akun_baru'] . PHP_EOL);

        if ($ringkasan['tanpa_nisn'] > 0) {
            fwrite(
                STDOUT,
                'NISN kosong : ' . $ringkasan['tanpa_nisn']
                . ' (memakai NIPD sebagai username; lengkapi NISN lalu jalankan ulang)' . PHP_EOL
            );
        }

        foreach ($ringkasan['dilewati_baris'] as $baris) {
            fwrite(STDOUT, '  - Baris ' . $baris['baris'] . ': ' . $baris['pesan'] . PHP_EOL);
        }

        if ($ringkasan['kredensial_pdf'] !== null) {
            fwrite(STDOUT, 'Kartu login : ' . $ringkasan['kredensial_pdf'] . PHP_EOL);
            fwrite(STDOUT, 'Cetak, bagikan, lalu hapus berkas tersebut. Terminal tidak menampilkan kata sandi.' . PHP_EOL);
        }
    }

    /**
     * Menjalankan impor dan mengembalikan ringkasan.
     *
     * @return array<string, mixed>
     */
    public function jalankan(): array
    {
        $this->ringkasan = [
            'berkas'          => '',
            'basis_data'      => (string) $this->db->getDatabase(),
            'dibuat'          => 0,
            'diperbarui'      => 0,
            'akun_baru'       => 0,
            'tanpa_nisn'      => 0,
            'dilewati_baris'  => [],
            'kredensial_pdf'  => null,
        ];
        $this->kredensial = [];

        $jalur = $this->jalurBerkas();

        if (! is_file($jalur) || ! is_readable($jalur)) {
            throw new \RuntimeException(
                'Berkas Excel siswa tidak ditemukan: ' . $jalur
                . '. Salin berkas Dapodik ke writable/import/siswa.xlsx.'
            );
        }

        $this->ringkasan['berkas'] = $jalur;

        $spreadsheet = IOFactory::createReaderForFile($jalur)
            ->setReadDataOnly(true)
            ->load($jalur);
        $sheet = $spreadsheet->getActiveSheet();
        $header = $this->cariHeader($sheet);
        $baris = $this->bacaBaris($sheet, $header);

        $spreadsheet->disconnectWorksheets();

        if ($baris === []) {
            throw new \RuntimeException('Berkas Excel tidak berisi baris siswa yang dapat diimpor.');
        }

        $kelas = $this->petaKelas();
        $valid = [];
        $hilang = [];
        $bagi  = [];

        foreach ($baris as $item) {
            $target = $this->petakanKelas($item['kelas_mentah'], $kelas);

            if ($target['status'] === 'asing') {
                $this->ringkasan['dilewati_baris'][] = [
                    'baris' => $item['baris'],
                    'pesan' => 'Kelas "' . $item['kelas_mentah'] . '" tidak dikenali (gunakan Kelas 1-6, 3b, 4b, dan seterusnya).',
                ];

                continue;
            }

            if ($target['status'] === 'hilang') {
                $hilang[$target['nama']] = true;

                continue;
            }

            $item['kelas_nama'] = $target['nama'];
            $item['kelas_id']   = $target['id'];

            if (! empty($target['bagi'])) {
                $bagi[] = count($valid);
            }

            $valid[] = $item;
        }

        $this->bagiKelasEnam($valid, $bagi, $kelas);

        if ($hilang !== []) {
            $daftar = array_keys($hilang);
            sort($daftar);

            throw new \RuntimeException(
                'Kelas tujuan belum tersedia: ' . implode(', ', $daftar)
                . '. Jalankan impor rombel (php spark data-sekolah:impor --rombel) terlebih dahulu.'
            );
        }

        if ($valid === []) {
            return $this->ringkasan;
        }

        $this->terapkan($valid);

        return $this->ringkasan;
    }

    /**
     * Menentukan jalur berkas sumber.
     */
    private function jalurBerkas(): string
    {
        $dariEnv = getenv(self::ENV_BERKAS);

        if (is_string($dariEnv) && trim($dariEnv) !== '') {
            return trim($dariEnv);
        }

        return rtrim(WRITEPATH, "\\/") . DIRECTORY_SEPARATOR . 'import' . DIRECTORY_SEPARATOR . 'siswa.xlsx';
    }

    /**
     * Mencari baris header pada 15 baris pertama.
     *
     * @return array{baris: int, kolom: array<string, int>}
     */
    private function cariHeader($sheet): array
    {
        $tertinggi = (int) $sheet->getHighestDataRow();
        $batas     = min(15, $tertinggi);
        $terbaik   = null;

        for ($r = 1; $r <= $batas; $r++) {
            $kolom = [];

            foreach ($sheet->getRowIterator($r, $r) as $baris) {
                foreach ($baris->getCellIterator() as $sel) {
                    $judul = $this->normalisasiJudul((string) $sel->getFormattedValue());

                    if ($judul === '') {
                        continue;
                    }

                    foreach (self::KOLOM as $kunci => $alias) {
                        if (in_array($judul, $alias, true) && ! isset($kolom[$kunci])) {
                            $kolom[$kunci] = Coordinate::columnIndexFromString($sel->getColumn());
                        }
                    }
                }
            }

            $skor = count($kolom);

            if (isset($kolom['nama_lengkap'], $kolom['kelas']) && $skor >= 3
                && ($terbaik === null || $skor > $terbaik['skor'])) {
                $terbaik = ['baris' => $r, 'kolom' => $kolom, 'skor' => $skor];
            }
        }

        if ($terbaik === null) {
            throw new \RuntimeException(
                'Header kolom siswa tidak ditemukan. Diperlukan setidaknya kolom Nama dan Kelas.'
            );
        }

        $kolom = $terbaik['kolom'];
        $this->lengkapiSubheader($sheet, $terbaik['baris'], $kolom);

        return ['baris' => $terbaik['baris'], 'kolom' => $kolom];
    }

    /**
     * Melengkapi kolom ayah/ibu dari subheader "Nama Orang Tua".
     *
     * Ekspor Dapodik memakai satu sel gabungan `Nama Orang Tua` dengan
     * subheader `AYAH` dan `IBU` pada baris berikutnya.
     *
     * @param array<string, int> $kolom
     */
    private function lengkapiSubheader($sheet, int $barisHeader, array &$kolom): void
    {
        if (! $this->adaJudulOrangTua($sheet, $barisHeader)) {
            return;
        }

        $tertinggi = (int) $sheet->getHighestDataRow();
        $baris     = $barisHeader + 1;

        if ($baris > $tertinggi) {
            return;
        }

        foreach ($sheet->getRowIterator($baris, $baris) as $row) {
            foreach ($row->getCellIterator() as $sel) {
                $judul = $this->normalisasiJudul((string) $sel->getFormattedValue());

                foreach (['nama_ayah', 'nama_ibu'] as $kunci) {
                    if (! isset($kolom[$kunci]) && in_array($judul, self::KOLOM[$kunci], true)) {
                        $kolom[$kunci] = Coordinate::columnIndexFromString($sel->getColumn());
                    }
                }
            }
        }
    }

    /**
     * Memeriksa apakah baris header memiliki judul gabungan orang tua.
     */
    private function adaJudulOrangTua($sheet, int $baris): bool
    {
        $judulOrangTua = ['NAMA ORANG TUA', 'ORANG TUA', 'NAMA ORANGTUA'];

        foreach ($sheet->getRowIterator($baris, $baris) as $row) {
            foreach ($row->getCellIterator() as $sel) {
                if (in_array($this->normalisasiJudul((string) $sel->getFormattedValue()), $judulOrangTua, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Membaca dan memvalidasi baris data.
     *
     * @param array{baris: int, kolom: array<string, int>} $header
     *
     * @return list<array<string, mixed>>
     */
    private function bacaBaris($sheet, array $header): array
    {
        $tertinggi = (int) $sheet->getHighestDataRow();
        $hasil     = [];

        for ($r = $header['baris'] + 1; $r <= $tertinggi; $r++) {
            $mentah = [];

            foreach ($header['kolom'] as $kunci => $kolom) {
                $sel = $sheet->getCell([$kolom, $r]);
                $mentah[$kunci] = $this->nilaiSel($sel, in_array($kunci, ['nisn', 'nis', 'nik'], true));
            }

            $terisi = array_filter($mentah, static fn ($nilai) => $nilai !== '');

            if ($terisi === []) {
                continue;
            }

            // Baris subheader (mis. AYAH/IBU di bawah "Nama Orang Tua") bukan
            // baris siswa; lewati tanpa dihitung sebagai baris gagal.
            if (($mentah['nama_lengkap'] ?? '') === ''
                && ($mentah['nisn'] ?? '') === ''
                && ($mentah['nis'] ?? '') === ''
                && ($mentah['kelas'] ?? '') === '') {
                continue;
            }

            $nama      = $this->rapikanTeks($mentah['nama_lengkap'] ?? '');
            $nisn      = $mentah['nisn'] ?? '';
            $nis       = $mentah['nis'] ?? '';
            $identitas = $nisn !== '' ? $nisn : $nis;

            if ($nama === '') {
                $this->lewati($r, 'Nama kosong.');

                continue;
            }

            if ($identitas === '') {
                $this->lewati($r, 'NISN dan NIPD kosong untuk "' . $nama . '".');

                continue;
            }

            if (mb_strlen($nisn) > 20 || mb_strlen($nis) > 20) {
                $this->lewati($r, 'NISN/NIS melebihi 20 karakter untuk "' . $nama . '".');

                continue;
            }

            $nik = (string) preg_replace('/\D/', '', $mentah['nik'] ?? '');

            if (strlen($nik) !== 16) {
                $nik = '';
            }

            $agama = $this->rapikanTeks($mentah['agama'] ?? '');

            if (mb_strlen($agama) > 20) {
                $this->lewati($r, 'Agama melebihi 20 karakter untuk "' . $nama . '".');

                continue;
            }

            $namaAyah = $this->rapikanTeks($mentah['nama_ayah'] ?? '');
            $namaIbu  = $this->rapikanTeks($mentah['nama_ibu'] ?? '');

            if (mb_strlen($namaAyah) > 100 || mb_strlen($namaIbu) > 100) {
                $this->lewati($r, 'Nama orang tua melebihi 100 karakter untuk "' . $nama . '".');

                continue;
            }

            if (mb_strlen($nama) > 100) {
                $this->lewati($r, 'Nama melebihi 100 karakter.');

                continue;
            }

            $jk = strtoupper(substr(trim((string) ($mentah['jenis_kelamin'] ?? '')), 0, 1));

            if (! in_array($jk, ['L', 'P'], true)) {
                $this->lewati($r, 'Jenis kelamin harus L atau P untuk "' . $nama . '".');

                continue;
            }

            $tempat = $this->rapikanTeks($mentah['tempat_lahir'] ?? '');

            if (mb_strlen($tempat) > 50) {
                $this->lewati($r, 'Tempat lahir melebihi 50 karakter untuk "' . $nama . '".');

                continue;
            }

            $tanggalMentah = trim((string) ($mentah['tanggal_lahir'] ?? ''));
            $selTanggal    = isset($header['kolom']['tanggal_lahir'])
                ? $sheet->getCell([$header['kolom']['tanggal_lahir'], $r])
                : null;
            $tanggal       = $this->bacaTanggal($tanggalMentah, $selTanggal);

            if ($tanggalMentah !== '' && $tanggal === null) {
                $this->lewati($r, 'Tanggal lahir tidak valid ("' . $tanggalMentah . '") untuk "' . $nama . '".');

                continue;
            }

            $alamat = $this->rapikanTeks($mentah['alamat'] ?? '');

            if (mb_strlen($alamat) > 500) {
                $this->lewati($r, 'Alamat melebihi 500 karakter untuk "' . $nama . '".');

                continue;
            }

            $kelasMentah = $this->rapikanTeks($mentah['kelas'] ?? '');

            if ($kelasMentah === '') {
                $this->lewati($r, 'Kelas kosong untuk "' . $nama . '".');

                continue;
            }

            $noHp = $this->rapikanTeks($mentah['no_hp'] ?? '');

            if (mb_strlen($noHp) > 20) {
                $this->lewati($r, 'Nomor HP melebihi 20 karakter untuk "' . $nama . '".');

                continue;
            }

            $hasil[] = [
                'baris'         => $r,
                'nama_lengkap'  => $nama,
                'nisn'          => $nisn,
                'nis'           => $nis,
                'identitas'     => $identitas,
                'nik'           => $nik,
                'agama'         => $agama,
                'nama_ayah'     => $namaAyah,
                'nama_ibu'      => $namaIbu,
                'jenis_kelamin' => $jk,
                'tempat_lahir'  => $tempat,
                'tanggal_lahir' => $tanggal,
                'alamat'        => $alamat,
                'no_hp'         => $noHp,
                'kelas_mentah'  => $kelasMentah,
            ];
        }

        return $hasil;
    }

    /**
     * Menyimpan baris valid dalam satu transaksi.
     *
     * @param list<array<string, mixed>> $valid
     */
    private function terapkan(array $valid): void
    {
        $siswa = new SiswaModel();
        $akun  = new AkunService();
        $pdf   = null;
        $identitasTerpakai = [];

        $this->db->transBegin();

        try {
            foreach ($valid as $item) {
                $kunci = ($item['nisn'] === '' ? 'NIPD:' : 'NISN:') . $item['identitas'];

                if (isset($identitasTerpakai[$kunci])) {
                    $label = $item['nisn'] === '' ? 'NIPD' : 'NISN';
                    $this->lewati($item['baris'], $label . ' "' . $item['identitas'] . '" ganda di dalam berkas.');

                    continue;
                }

                $identitasTerpakai[$kunci] = true;

                if ($item['nisn'] === '') {
                    $this->ringkasan['tanpa_nisn']++;
                }

                $data = [
                    'nisn'          => $item['nisn'] === '' ? null : $item['nisn'],
                    'nis'           => $item['nis'] === '' ? null : $item['nis'],
                    'nik'           => $item['nik'] === '' ? null : $item['nik'],
                    'agama'         => $item['agama'] === '' ? null : $item['agama'],
                    'nama_ayah'     => $item['nama_ayah'] === '' ? null : $item['nama_ayah'],
                    'nama_ibu'      => $item['nama_ibu'] === '' ? null : $item['nama_ibu'],
                    'nama_lengkap'  => $item['nama_lengkap'],
                    'kelas_id'      => $item['kelas_id'],
                    'jenis_kelamin' => $item['jenis_kelamin'],
                    'tempat_lahir'  => $item['tempat_lahir'] === '' ? null : $item['tempat_lahir'],
                    'tanggal_lahir' => $item['tanggal_lahir'],
                    'alamat'        => $item['alamat'] === '' ? null : $item['alamat'],
                    'no_hp'         => $item['no_hp'] === '' ? null : $item['no_hp'],
                    'is_demo'       => 0,
                ];

                if ($item['nisn'] !== '') {
                    $lama = $siswa->where('nisn', $item['nisn'])->first();
                } else {
                    $lama = $siswa->where('nis', $item['nis'])->where('nisn', null)->first();
                }

                if ($lama !== null) {
                    $perbarui = [
                        'nama_lengkap'  => $item['nama_lengkap'],
                        'kelas_id'      => $item['kelas_id'],
                        'jenis_kelamin' => $item['jenis_kelamin'],
                        'is_demo'       => 0,
                    ];

                    foreach (['nis', 'nik', 'agama', 'nama_ayah', 'nama_ibu', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'no_hp'] as $kolom) {
                        if ($data[$kolom] !== null && $data[$kolom] !== '') {
                            $perbarui[$kolom] = $data[$kolom];
                        }
                    }

                    if (! $siswa->update((int) $lama['id'], $perbarui)) {
                        throw new \RuntimeException('Siswa "' . $item['nama_lengkap'] . '" gagal diperbarui: ' . $this->pesanModel($siswa));
                    }

                    $this->ringkasan['diperbarui']++;

                    $userId = (int) ($lama['user_id'] ?? 0);

                    if ($userId <= 0 || $this->db->table('users')->where('id', $userId)->countAllResults() === 0) {
                        $userId = $this->pastikanAkun($akun, $item);
                        $siswa->update((int) $lama['id'], ['user_id' => $userId]);
                    }

                    continue;
                }

                $data['user_id'] = $this->pastikanAkun($akun, $item);

                if (! $siswa->insert($data)) {
                    throw new \RuntimeException('Siswa "' . $item['nama_lengkap'] . '" gagal disimpan: ' . $this->pesanModel($siswa));
                }

                $this->ringkasan['dibuat']++;
            }

            if ($this->kredensial !== []) {
                $pdf = $this->tulisPdfKartuLogin();
            }

            if (! $this->db->transCommit()) {
                throw new \RuntimeException('Transaksi impor siswa gagal di-commit.');
            }

            $this->ringkasan['kredensial_pdf'] = $pdf;
        } catch (Throwable $e) {
            $this->db->transRollback();

            if ($pdf !== null && is_file($pdf)) {
                @unlink($pdf);
            }

            throw $e;
        }
    }

    /**
     * Memastikan akun siswa tersedia tanpa mengganti akun yang sudah ada.
     *
     * @param array<string, mixed> $item
     */
    private function pastikanAkun(AkunService $akun, array $item): int
    {
        $ada = $this->db->table('users')
            ->select('id')
            ->where('username', $item['identitas'])
            ->get()
            ->getRowArray();

        if ($ada !== null) {
            return (int) $ada['id'];
        }

        $baru = $akun->buatAkunSiswa((string) $item['identitas'], (string) $item['nama_lengkap']);
        $this->ringkasan['akun_baru']++;

        $this->kredensial[] = [
            'nama'     => (string) $item['nama_lengkap'],
            'username' => (string) $baru['username'],
            'password' => (string) $baru['password'],
            'peran'    => 'siswa',
            'kelas'    => (string) $item['kelas_nama'],
        ];

        return (int) $baru['user_id'];
    }

    /**
     * Menulis kartu login PDF sementara.
     */
    private function tulisPdfKartuLogin(): string
    {
        $folder = KredensialService::folderBerkas();

        if (! is_dir($folder) && ! @mkdir($folder, 0700, true) && ! is_dir($folder)) {
            throw new \RuntimeException('Folder kredensial sementara tidak dapat dibuat: ' . $folder);
        }

        $nama  = 'siswa-dapodik-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.pdf';
        $jalur = $folder . DIRECTORY_SEPARATOR . $nama;
        $isi   = (new EksporService())->pdfKartuLogin('Akun Siswa Hasil Impor Dapodik', $this->kredensial);

        if (@file_put_contents($jalur, $isi, LOCK_EX) === false) {
            throw new \RuntimeException('Kartu login PDF gagal ditulis: ' . $jalur);
        }

        @chmod($jalur, 0600);

        return $jalur;
    }

    /**
     * Membaca peta nama kelas => ID dari basis data.
     *
     * @return array<string, int>
     */
    private function petaKelas(): array
    {
        $hasil = [];

        foreach ($this->db->table('kelas')->select('id, nama')->get()->getResultArray() as $kelas) {
            $hasil[(string) $kelas['nama']] = (int) $kelas['id'];
        }

        if ($hasil === []) {
            throw new \RuntimeException(
                'Tabel kelas masih kosong. Jalankan php spark db:seed ProduksiSeeder dan impor rombel terlebih dahulu.'
            );
        }

        return $hasil;
    }

    /**
     * Memetakan kelas sumber ke nama kelas di basis data.
     *
     * @param array<string, int> $kelas
     *
     * @return array{status: string, nama?: string, id?: int}
     */
    private function petakanKelas(string $mentah, array $kelas): array
    {
        $teks = mb_strtolower($mentah);
        $teks = (string) preg_replace('/\bkelas\b/u', '', $teks);
        $teks = (string) preg_replace('/[^0-9ab]/u', '', $teks);

        if (preg_match('/^([1-6])([ab])?$/', $teks, $cocok) !== 1) {
            return ['status' => 'asing'];
        }

        $tingkat = $cocok[1];
        $sufiks  = strtoupper($cocok[2] ?? '');

        if ($sufiks !== '') {
            $nama = $tingkat . $sufiks;

            return isset($kelas[$nama])
                ? ['status' => 'ok', 'nama' => $nama, 'id' => $kelas[$nama]]
                : ['status' => 'hilang', 'nama' => $nama];
        }

        if (isset($kelas[$tingkat])) {
            return ['status' => 'ok', 'nama' => $tingkat, 'id' => $kelas[$tingkat]];
        }

        $nama = $tingkat . 'A';

        if (! isset($kelas[$nama])) {
            return ['status' => 'hilang', 'nama' => $nama];
        }

        if ($tingkat === '6' && isset($kelas['6B'])) {
            return ['status' => 'ok', 'nama' => $nama, 'id' => $kelas[$nama], 'bagi' => true];
        }

        return ['status' => 'ok', 'nama' => $nama, 'id' => $kelas[$nama]];
    }

    /**
     * Membagi siswa `Kelas 6` secara merata dan alfabetis ke 6A/6B.
     *
     * Urutan baris pada umumnya sudah alfabetis. Paruh pertama dipertahankan
     * di 6A dan paruh kedua dipindahkan ke 6B. Pembagian deterministik agar
     * impor ulang menghasilkan kelas yang sama.
     *
     * @param list<array<string, mixed>> $valid
     * @param list<int>                  $indeks posisi item yang berasal dari `Kelas 6`
     * @param array<string, int>         $kelas
     */
    private function bagiKelasEnam(array &$valid, array $indeks, array $kelas): void
    {
        $jumlah = count($indeks);

        if ($jumlah === 0 || ! isset($kelas['6A'], $kelas['6B'])) {
            return;
        }

        $setengah = intdiv($jumlah + 1, 2);

        foreach ($indeks as $posisi => $i) {
            $nama = $posisi < $setengah ? '6A' : '6B';

            $valid[$i]['kelas_nama'] = $nama;
            $valid[$i]['kelas_id']   = $kelas[$nama];
        }
    }

    /**
     * Membaca tanggal lahir dari sel Excel.
     *
     * @param Cell|null $sel
     */
    private function bacaTanggal(string $teks, ?Cell $sel): ?string
    {
        if ($teks === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})$/', $teks, $cocok) === 1) {
            $hari   = (int) $cocok[1];
            $bulan  = (int) $cocok[2];
            $tahun  = (int) $cocok[3];

            if (checkdate($bulan, $hari, $tahun)) {
                return sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
            }
        }

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $teks, $cocok) === 1) {
            $tahun  = (int) $cocok[1];
            $bulan  = (int) $cocok[2];
            $hari   = (int) $cocok[3];

            if (checkdate($bulan, $hari, $tahun)) {
                return sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
            }
        }

        if ($sel instanceof Cell && is_numeric($sel->getValue()) && (float) $sel->getValue() > 0) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $sel->getValue())->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        $waktu = strtotime($teks);

        return $waktu === false ? null : date('Y-m-d', $waktu);
    }

    /**
     * Membaca nilai sel sebagai teks.
     */
    private function nilaiSel(Cell $sel, bool $identitas): string
    {
        $teks = trim((string) $sel->getFormattedValue());

        if ($identitas) {
            $teks = (string) preg_replace('/[\s\x{00A0}]+/u', '', $teks);

            if (preg_match('/^(\d+)[.,]0+$/', $teks, $cocok) === 1) {
                $teks = $cocok[1];
            }

            if (stripos($teks, 'E+') !== false && is_numeric($sel->getValue())) {
                $teks = number_format((float) $sel->getValue(), 0, '', '');
            }
        }

        return $teks;
    }

    /**
     * Menormalkan judul kolom.
     */
    private function normalisasiJudul(string $judul): string
    {
        $judul = (string) preg_replace('/^\x{FEFF}/u', '', $judul);
        $judul = strtoupper(trim($judul));
        $judul = (string) preg_replace('/\s+/u', ' ', $judul);

        return rtrim($judul, ':');
    }

    /**
     * Merapikan teks bebas (spasi ganda dan spasi tepi).
     */
    private function rapikanTeks(string $teks): string
    {
        $teks = (string) preg_replace('/\s+/u', ' ', trim($teks));

        return trim($teks);
    }

    /**
     * Mencatat baris yang dilewati.
     */
    private function lewati(int $baris, string $pesan): void
    {
        $this->ringkasan['dilewati_baris'][] = ['baris' => $baris, 'pesan' => $pesan];
    }

    /**
     * Mengambil pesan galat model.
     */
    private function pesanModel($model): string
    {
        $galat = $model->errors();

        return $galat === [] ? 'tidak ada detail' : implode(' ', $galat);
    }
}
