<?php

namespace App\Database\Seeds;

use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\SiswaModel;
use App\Models\UsersModel;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Seeder impor massal data guru, siswa, dan rombel dari berkas CSV/Excel.
 *
 * Berkas sumber letak di `writable/import/` dan dibaca menggunakan PhpSpreadsheet.
 * Jika tidak ada argumen, seeder mencari `{target}.xlsx` lalu `{target}.csv`.
 * Impor idempoten: menjalankan ulang tidak membuat data ganda.
 *
 * Format header (tidak peka huruf besar/kecil):
 * - Guru   : nip, nama_lengkap, jenis_kelamin, tmp_lahir, tgl_lahir, alamat, no_hp, email, foto
 *            (opsional: nuptk, jabatan)
 * - Siswa  : nisn, nis, nama_lengkap, jenis_kelamin, tmp_lahir, tgl_lahir, alamat, no_hp, kelas, agama, nama_ayah, nama_ibu
 * - Rombel : no, nama_rombel, tingkat, jumlah_laki, jumlah_perempuan, jumlah_total, wali_kelas, kurikulum, ruangan
 *
 * Catatan guru tanpa NIP: username akun memakai NUPTK; bila NUPTK juga kosong,
 * dipakai slug dari nama lengkap.
 */
class ImportSeeder extends Seeder
{
    /**
     * Kolom yang dikenali untuk guru.
     *
     * @var list<string>
     */
    private const KOLOM_GURU = [
        'nip', 'nuptk', 'jabatan', 'nama_lengkap', 'jenis_kelamin',
        'tmp_lahir', 'tgl_lahir', 'alamat', 'no_hp', 'email', 'foto',
    ];

    /**
     * Kolom yang dikenali untuk siswa.
     *
     * @var list<string>
     */
    private const KOLOM_SISWA = [
        'nisn', 'nis', 'nama_lengkap', 'jenis_kelamin', 'tmp_lahir', 'tgl_lahir',
        'alamat', 'no_hp', 'kelas', 'agama', 'nama_ayah', 'nama_ibu',
    ];

    /**
     * Ringkasan hasil impor terakhir.
     *
     * @var array<string, mixed>
     */
    private array $ringkasan = [];

    /**
     * Kredensial akun baru (hanya di memori sampai ditulis ke berkas).
     *
     * @var list<array{nama: string, username: string, password: string, peran: string, kelas?: string}>
     */
    private array $kredensial = [];

    /**
     * Titik masuk `php spark db:seed ImportSeeder`.
     *
     * @param string|null $target 'guru' | 'siswa' | 'rombel' (dipakai untuk menentukan berkas default)
     * @param string|null $berkas Jalur berkas relatif terhadap WRITEPATH (opsional)
     *
     * @return void
     */
    public function run(?string $target = 'guru', ?string $berkas = null)
    {
        $target = $target ?? 'guru';

        $this->ringkasan = [
            'berkas'         => '',
            'target'         => '',
            'dibuat'         => 0,
            'diperbarui'     => 0,
            'dilewati_baris' => [],
            'akun_baru'      => 0,
            'tanpa_nisn'     => 0,
        ];
        $this->kredensial = [];

        $jalur = $this->jalurBerkas($target, $berkas);

        if (! is_file($jalur) || ! is_readable($jalur)) {
            throw new \RuntimeException(
                'Berkas impor tidak ditemukan: ' . $jalur
                . '. Salin berkas ke writable/import/' . $target . '.xlsx atau ' . $target . '.csv'
            );
        }

        $this->ringkasan['berkas'] = $jalur;

        // Semua sel dibaca sebagai teks agar NIP/NISN panjang tidak berubah
        // menjadi notasi ilmiah (mis. 1.98405E+17) saat membaca CSV.
        $binderLama = Cell::getValueBinder();
        Cell::setValueBinder(new StringValueBinder());

        try {
            $spreadsheet = IOFactory::createReaderForFile($jalur)
                ->setReadDataOnly(true)
                ->load($jalur);
        } finally {
            Cell::setValueBinder($binderLama);
        }

        $sheet = $spreadsheet->getActiveSheet();

        // Header ada di baris pertama
        $kolomHeader = [];
        $barisHeader = $sheet->getRowIterator(1)->current();
        foreach ($barisHeader->getCellIterator() as $cell) {
            $judul = $this->normalisasiJudul((string) $cell->getFormattedValue());
            if ($judul !== '' && ! isset($kolomHeader[$judul])) {
                $kolomHeader[$judul] = $cell->getColumn();
            }
        }

        $target = $this->deteksiTarget($kolomHeader, $target);

        if ($target === null) {
            $spreadsheet->disconnectWorksheets();

            throw new \RuntimeException(
                'Tidak dapat mendeteksi format berkas. Header yang diperlukan: '
                . 'guru (nip, nama_lengkap, ...), siswa (nisn, nama_lengkap, kelas, ...) '
                . 'atau rombel (no, nama_rombel, ...)'
            );
        }

        $this->ringkasan['target'] = $target;

        // Baca baris data mulai dari baris 2
        $barisData = [];
        $tertinggi = (int) $sheet->getHighestDataRow();

        for ($r = 2; $r <= $tertinggi; $r++) {
            $mentah = [];

            foreach ($kolomHeader as $judul => $kolomHuruf) {
                $mentah[$judul] = trim((string) $sheet->getCell($kolomHuruf . $r)->getFormattedValue());
            }

            // Lewati baris yang seluruhnya kosong
            if (array_filter($mentah, static fn ($v) => $v !== '') === []) {
                continue;
            }

            $mentah['_baris'] = $r;
            $barisData[]      = $mentah;
        }

        $spreadsheet->disconnectWorksheets();

        if ($barisData === []) {
            throw new \RuntimeException('Berkas impor tidak berisi data baris.');
        }

        switch ($target) {
            case 'guru':
                $this->imporGuru($barisData);
                break;

            case 'siswa':
                $this->imporSiswa($barisData);
                break;

            case 'rombel':
                $this->imporRombel($barisData);
                break;

            default:
                throw new \InvalidArgumentException('Target impor tidak valid: ' . $target);
        }

        $jalurKartu = null;
        if ($this->kredensial !== []) {
            $jalurKartu = $this->tulisKartuLogin($target);
        }

        $this->cetakRingkasan($jalurKartu);
    }

    /**
     * Mendeteksi target impor berdasarkan header kolom.
     *
     * Urutan: rombel -> siswa -> guru, karena siswa dan guru sama-sama punya
     * `nama_lengkap` sehingga harus dibedakan lewat kolom pengenal.
     *
     * @param array<string, string> $kolomHeader
     * @param string                $targetAwal  cadangan bila header hanya berisi kolom umum
     *
     * @return string|null 'guru' | 'siswa' | 'rombel' | null
     */
    private function deteksiTarget(array $kolomHeader, string $targetAwal): ?string
    {
        $judul = array_keys($kolomHeader);
        $punya = static fn (string ...$kunci): bool => array_intersect($kunci, $judul) !== [];

        if ($punya('nama_rombel')) {
            return 'rombel';
        }

        if ($punya('nisn', 'nis', 'kelas')) {
            return 'siswa';
        }

        if ($punya('nip', 'nuptk')) {
            return 'guru';
        }

        if ($punya(...self::KOLOM_GURU) || $punya(...self::KOLOM_SISWA)) {
            return in_array($targetAwal, ['guru', 'siswa'], true) ? $targetAwal : null;
        }

        return null;
    }

    /**
     * Mendapatkan jalur berkas berdasarkan target dan nama file opsional.
     *
     * @param string      $target 'guru' | 'siswa' | 'rombel'
     * @param string|null $berkas
     *
     * @return string
     */
    private function jalurBerkas(string $target, ?string $berkas): string
    {
        $dasar = rtrim(WRITEPATH, '\\/') . DIRECTORY_SEPARATOR;

        if (is_string($berkas) && trim($berkas) !== '') {
            return $dasar . trim($berkas);
        }

        $folder = $dasar . 'import' . DIRECTORY_SEPARATOR;

        foreach (['xlsx', 'csv'] as $ekstensi) {
            if (is_file($folder . $target . '.' . $ekstensi)) {
                return $folder . $target . '.' . $ekstensi;
            }
        }

        return $folder . $target . '.csv';
    }

    /**
     * Mengimpor data guru.
     *
     * @param list<array<string, mixed>> $barisData
     */
    private function imporGuru(array $barisData): void
    {
        $guru  = new GuruModel();
        $users = new UsersModel();

        foreach ($barisData as $item) {
            $baris = (int) ($item['_baris'] ?? 0);
            $nama  = $this->rapikanTeks((string) ($item['nama_lengkap'] ?? ''));

            if ($nama === '') {
                $this->lewati($baris, 'Nama lengkap kosong, dilewati.');
                continue;
            }

            $nip   = trim((string) ($item['nip'] ?? ''));
            $nuptk = trim((string) ($item['nuptk'] ?? ''));

            // Username: NIP, lalu NUPTK, lalu slug nama
            $username = $nip !== '' ? $nip : ($nuptk !== '' ? $nuptk : $this->buatSlug($nama));
            $email    = $this->emailAtauDefault((string) ($item['email'] ?? ''), $username);

            $user = $users->where('username', $username)->where('is_demo', 1)->first();

            if ($user !== null) {
                $userId = (int) $user['id'];
            } else {
                $passwordBaru = 'guru' . random_int(100000, 999999);

                $users->insert([
                    'username'             => $username,
                    'email'                => $email,
                    'password_hash'        => password_hash($passwordBaru, PASSWORD_DEFAULT),
                    'nama_lengkap'         => $nama,
                    'role'                 => 'guru',
                    'is_demo'              => 1,
                    'must_change_password' => 1,
                    'is_active'            => 1,
                ]);
                $userId = (int) $users->insertID();
                $this->ringkasan['akun_baru']++;

                $this->kredensial[] = [
                    'nama'     => $nama,
                    'username' => $username,
                    'password' => $passwordBaru,
                    'peran'    => 'guru',
                ];
            }

            $dataGuru = [
                'user_id'       => $userId,
                'nip'           => $nip !== '' ? $nip : null,
                'nuptk'         => $nuptk,
                'jabatan'       => ($item['jabatan'] ?? '') !== '' ? $item['jabatan'] : 'Guru Kelas',
                'nama_lengkap'  => $nama,
                'jenis_kelamin' => $this->normalisasiJenisKelamin((string) ($item['jenis_kelamin'] ?? '')),
                'tempat_lahir'  => $this->rapikanTeks((string) ($item['tmp_lahir'] ?? '')),
                'tanggal_lahir' => $this->bacaTanggal((string) ($item['tgl_lahir'] ?? '')),
                'alamat'        => (string) ($item['alamat'] ?? ''),
                'no_hp'         => (string) ($item['no_hp'] ?? ''),
                'email'         => $email,
                'foto'          => (string) ($item['foto'] ?? ''),
                'is_demo'       => 1,
            ];

            // Idempoten: cari berdasarkan akun, lalu berdasarkan NIP
            $existing = $guru->where('user_id', $userId)->first();
            if ($existing === null && $nip !== '') {
                $existing = $guru->where('nip', $nip)->first();
            }

            if ($existing !== null) {
                $guru->update((int) $existing['id'], $dataGuru);
                $this->ringkasan['diperbarui']++;
                continue;
            }

            if (! $guru->insert($dataGuru)) {
                $this->lewati($baris, 'Guru "' . $nama . '" gagal disimpan: ' . implode(', ', $guru->errors()));
                continue;
            }

            $this->ringkasan['dibuat']++;
        }
    }

    /**
     * Mengimpor data siswa.
     *
     * @param list<array<string, mixed>> $barisData
     */
    private function imporSiswa(array $barisData): void
    {
        $siswa      = new SiswaModel();
        $users      = new UsersModel();
        $kelasModel = new KelasModel();

        // Peta kelas: kunci dinormalisasi dengan fungsi yang sama dengan data impor
        $petaKelas = [];
        foreach ($kelasModel->select('id, nama')->findAll() as $k) {
            $petaKelas[$this->normalisasiNamaKelas((string) $k['nama'])] = (int) $k['id'];
        }

        foreach ($barisData as $item) {
            $baris = (int) ($item['_baris'] ?? 0);
            $nama  = $this->rapikanTeks((string) ($item['nama_lengkap'] ?? ''));

            if ($nama === '') {
                $this->lewati($baris, 'Nama lengkap kosong, dilewati.');
                continue;
            }

            $nisn = trim((string) ($item['nisn'] ?? ''));
            $nis  = trim((string) ($item['nis'] ?? ''));

            $username = $nisn !== '' ? $nisn : $nis;
            if ($username === '') {
                $this->lewati($baris, 'Siswa "' . $nama . '" tidak punya NISN maupun NIS, dilewati.');
                continue;
            }

            // Validasi kelas sebelum membuat akun agar tidak ada akun yatim
            $rawKelas = (string) ($item['kelas'] ?? '');
            $kelasId  = $petaKelas[$this->normalisasiNamaKelas($rawKelas)] ?? 0;

            if ($kelasId === 0) {
                $this->lewati($baris, 'Kelas "' . $rawKelas . '" tidak dikenal. Pastikan kelas sudah terdaftar di tabel kelas.');
                continue;
            }

            $user = $users->where('username', $username)->where('is_demo', 1)->first();

            if ($user !== null) {
                $userId = (int) $user['id'];
            } else {
                $passwordBaru = 'siswa' . random_int(100000, 999999);

                $users->insert([
                    'username'             => $username,
                    'email'                => $this->emailAtauDefault((string) ($item['email'] ?? ''), $username),
                    'password_hash'        => password_hash($passwordBaru, PASSWORD_DEFAULT),
                    'nama_lengkap'         => $nama,
                    'role'                 => 'siswa',
                    'is_demo'              => 1,
                    'must_change_password' => 0,
                    'is_active'            => 1,
                ]);
                $userId = (int) $users->insertID();
                $this->ringkasan['akun_baru']++;

                $this->kredensial[] = [
                    'nama'     => $nama,
                    'username' => $username,
                    'password' => $passwordBaru,
                    'peran'    => 'siswa',
                    'kelas'    => $rawKelas,
                ];
            }

            if ($nisn === '') {
                $this->ringkasan['tanpa_nisn']++;
            }

            $dataSiswa = [
                'user_id'       => $userId,
                'nisn'          => $nisn !== '' ? $nisn : null,
                'nis'           => $nis !== '' ? $nis : null,
                'agama'         => (string) ($item['agama'] ?? ''),
                'nama_ayah'     => (string) ($item['nama_ayah'] ?? ''),
                'nama_ibu'      => (string) ($item['nama_ibu'] ?? ''),
                'nama_lengkap'  => $nama,
                'kelas_id'      => $kelasId,
                'jenis_kelamin' => $this->normalisasiJenisKelamin((string) ($item['jenis_kelamin'] ?? '')),
                'tempat_lahir'  => $this->rapikanTeks((string) ($item['tmp_lahir'] ?? '')),
                'tanggal_lahir' => $this->bacaTanggal((string) ($item['tgl_lahir'] ?? '')),
                'alamat'        => (string) ($item['alamat'] ?? ''),
                'no_hp'         => (string) ($item['no_hp'] ?? ''),
                'foto'          => (string) ($item['foto'] ?? ''),
                'is_demo'       => 1,
            ];

            // Idempoten: cari berdasarkan akun, lalu berdasarkan NISN
            $existing = $siswa->where('user_id', $userId)->first();
            if ($existing === null && $nisn !== '') {
                $existing = $siswa->where('nisn', $nisn)->first();
            }

            if ($existing !== null) {
                $siswa->update((int) $existing['id'], $dataSiswa);
                $this->ringkasan['diperbarui']++;
                continue;
            }

            if (! $siswa->insert($dataSiswa)) {
                $this->lewati($baris, 'Siswa "' . $nama . '" gagal disimpan: ' . implode(', ', $siswa->errors()));
                continue;
            }

            $this->ringkasan['dibuat']++;
        }
    }

    /**
     * Mengimpor data rombel (kelas).
     *
     * @param list<array<string, mixed>> $barisData
     */
    private function imporRombel(array $barisData): void
    {
        $db = db_connect();

        foreach ($barisData as $item) {
            $baris      = (int) ($item['_baris'] ?? 0);
            $namaRombel = $this->rapikanTeks((string) ($item['nama_rombel'] ?? ''));

            if ($namaRombel === '') {
                $this->lewati($baris, 'Nama rombel kosong, dilewati.');
                continue;
            }

            $data = [
                'wali_kelas'       => (string) ($item['wali_kelas'] ?? ''),
                'kurikulum'        => (string) ($item['kurikulum'] ?? ''),
                'ruangan'          => (string) ($item['ruangan'] ?? ''),
                'jumlah_laki'      => (int) ($item['jumlah_laki'] ?? 0),
                'jumlah_perempuan' => (int) ($item['jumlah_perempuan'] ?? 0),
                'jumlah_total'     => (int) ($item['jumlah_total'] ?? 0),
            ];

            $existing = $db->table('kelas')
                ->where('nama', $namaRombel)
                ->get()
                ->getRowArray();

            if ($existing !== null) {
                $db->table('kelas')->where('id', $existing['id'])->update($data);
                $this->ringkasan['diperbarui']++;
                continue;
            }

            $db->table('kelas')->insert(['nama' => $namaRombel, 'is_demo' => 1] + $data);
            $this->ringkasan['dibuat']++;
        }
    }

    /**
     * Menyimpan kartu kredensial ke berkas teks sementara (izin 0600).
     *
     * @param string $target 'guru' | 'siswa'
     *
     * @return string Jalur berkas yang ditulis
     */
    private function tulisKartuLogin(string $target): string
    {
        $folder = rtrim(WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'kredensial';

        if (! is_dir($folder) && ! @mkdir($folder, 0700, true) && ! is_dir($folder)) {
            throw new \RuntimeException('Folder kredensial sementara tidak dapat dibuat: ' . $folder);
        }

        $jalur = $folder . DIRECTORY_SEPARATOR . $target . '-impor-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.txt';

        $isi  = 'DAFTAR KREDENSIAL AKUN ' . strtoupper($target) . " HASIL IMPOR\n";
        $isi .= "========================================\n\n";

        foreach ($this->kredensial as $k) {
            $isi .= 'Nama       : ' . $k['nama'] . "\n";
            $isi .= 'Username   : ' . $k['username'] . "\n";
            $isi .= 'Kata Sandi : ' . $k['password'] . "\n";
            $isi .= 'Peran      : ' . $k['peran'] . "\n";
            if (isset($k['kelas'])) {
                $isi .= 'Kelas      : ' . $k['kelas'] . "\n";
            }
            $isi .= "---\n\n";
        }

        if (@file_put_contents($jalur, $isi, LOCK_EX) === false) {
            throw new \RuntimeException('Kartu login gagal ditulis: ' . $jalur);
        }

        @chmod($jalur, 0600);

        return $jalur;
    }

    /**
     * Menampilkan ringkasan impor di konsol.
     */
    private function cetakRingkasan(?string $jalurKartu): void
    {
        if (! is_cli()) {
            return;
        }

        CLI::write('Impor ' . $this->ringkasan['target'] . ' selesai: ' . $this->ringkasan['berkas'], 'green');
        CLI::write('  Dibuat      : ' . $this->ringkasan['dibuat']);
        CLI::write('  Diperbarui  : ' . $this->ringkasan['diperbarui']);
        CLI::write('  Akun baru   : ' . $this->ringkasan['akun_baru']);
        CLI::write('  Dilewati    : ' . count($this->ringkasan['dilewati_baris']));

        foreach ($this->ringkasan['dilewati_baris'] as $l) {
            CLI::write('    baris ' . $l['baris'] . ': ' . $l['pesan'], 'yellow');
        }

        if ($jalurKartu !== null) {
            CLI::write('Kredensial akun baru: ' . $jalurKartu . ' (hapus setelah dibagikan)', 'yellow');
        }
    }

    /**
     * Normalisasi nama kelas agar "Kelas 1", "KELAS 1", dan "1" dianggap sama.
     */
    private function normalisasiNamaKelas(string $nama): string
    {
        $nama = mb_strtoupper($this->rapikanTeks($nama));
        $nama = (string) preg_replace('/^KELAS\s*/u', '', $nama);

        return trim($nama);
    }

    /**
     * Normalisasi jenis kelamin menjadi 'L' atau 'P' (bawaan 'P').
     */
    private function normalisasiJenisKelamin(string $teks): string
    {
        $awal = strtoupper(substr(trim($teks), 0, 1));

        return $awal === 'L' ? 'L' : 'P';
    }

    /**
     * Membaca tanggal dari berbagai format (termasuk serial Excel).
     *
     * @return string|null Format YYYY-MM-DD atau null
     */
    private function bacaTanggal(string $teks): ?string
    {
        $teks = trim($teks);

        if ($teks === '') {
            return null;
        }

        // Serial tanggal Excel (mis. 30833)
        if (preg_match('/^\d{4,6}(\.\d+)?$/', $teks) === 1 && (float) $teks > 1000 && (float) $teks < 80000) {
            return ExcelDate::excelToDateTimeObject((float) $teks)->format('Y-m-d');
        }

        // DD/MM/YYYY atau DD-MM-YYYY
        if (preg_match('/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})$/', $teks, $cocok) === 1) {
            [$hari, $bulan, $tahun] = [(int) $cocok[1], (int) $cocok[2], (int) $cocok[3]];

            if (checkdate($bulan, $hari, $tahun)) {
                return sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
            }
        }

        // YYYY-MM-DD atau YYYY/MM/DD
        if (preg_match('/^(\d{4})[\/-](\d{1,2})[\/-](\d{1,2})/', $teks, $cocok) === 1) {
            [$tahun, $bulan, $hari] = [(int) $cocok[1], (int) $cocok[2], (int) $cocok[3]];

            if (checkdate($bulan, $hari, $tahun)) {
                return sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
            }
        }

        $waktu = strtotime($teks);

        return $waktu === false ? null : date('Y-m-d', $waktu);
    }

    /**
     * Normalisasi judul kolom: huruf kecil, spasi menjadi garis bawah, tanpa BOM dan titik dua.
     */
    private function normalisasiJudul(string $judul): string
    {
        $judul = (string) preg_replace('/^\x{FEFF}/u', '', $judul);
        $judul = mb_strtolower(trim($judul));
        $judul = rtrim($judul, ':');
        $judul = (string) preg_replace('/\s+/u', '_', trim($judul));

        return $judul;
    }

    /**
     * Merapikan teks bebas (spasi ganda dan spasi tepi).
     */
    private function rapikanTeks(string $teks): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }

    /**
     * Membuat slug huruf kecil dari nama (untuk username cadangan).
     */
    private function buatSlug(string $nama): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '.', $nama), '.'));

        return $slug !== '' ? $slug : 'user' . random_int(1000, 9999);
    }

    /**
     * Mengembalikan email jika terisi, jika tidak membuat email bawaan dari username.
     */
    private function emailAtauDefault(string $email, string $username): string
    {
        $email = trim($email);

        return $email !== '' ? $email : $username . '@sd.sch.id';
    }

    /**
     * Mencatat baris yang dilewati.
     */
    private function lewati(int $baris, string $pesan): void
    {
        $this->ringkasan['dilewati_baris'][] = ['baris' => $baris, 'pesan' => $pesan];
    }

    /**
     * Mendapatkan ringkasan impor.
     *
     * @return array<string, mixed>
     */
    public function getRingkasan(): array
    {
        return $this->ringkasan;
    }
}