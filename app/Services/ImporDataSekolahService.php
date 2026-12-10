<?php

namespace App\Services;

use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\UsersModel;
use RuntimeException;
use Throwable;

/**
 * Impor data guru dan rombel dari berkas CSV (sumber Dapodik).
 *
 * Alur kerja dipisah menjadi dua tahap:
 * 1. `susun()` membaca CSV dan basis data lalu menyusun rencana tanpa
 *    menulis apa pun. Tahap ini dipakai oleh mode `--dry-run`.
 * 2. `terapkan()` menjalankan rencana dalam satu transaksi.
 *
 * Semua nilai CSV dibaca sebagai teks sehingga NIP/NUPTK yang berawalan
 * nol tetap utuh. Kata sandi akun baru hanya berada di memori sampai kartu
 * login PDF ditulis; nilainya tidak pernah dicetak ke terminal atau log.
 */
class ImporDataSekolahService
{
    /**
     * Kolom lengkap format Dapodik guru.csv (dipertahankan untuk kompatibilitas).
     *
     * @var list<string>
     */
    public const KOLOM_GURU = [
        'no',
        'nama_lengkap',
        'gelar_belakang',
        'jenis_kelamin',
        'nuptk',
        'nip',
        'status_kepegawaian',
        'jabatan',
        'wali_kelas_rombel',
    ];

    /**
     * Kolom guru.csv yang benar-benar wajib. Kolom lain bersifat opsional
     * sehingga berkas dengan format aplikasi (nip, nama_lengkap,
     * jenis_kelamin, tmp_lahir, tgl_lahir, alamat, no_hp, email, foto)
     * juga diterima.
     *
     * @var list<string>
     */
    public const KOLOM_GURU_WAJIB = [
        'nama_lengkap',
        'jenis_kelamin',
    ];

    /**
     * Kolom opsional guru.csv dari kedua format yang dikenali.
     *
     * @var list<string>
     */
    public const KOLOM_GURU_OPSIONAL = [
        'no',
        'gelar_belakang',
        'nuptk',
        'nip',
        'nik',
        'status_kepegawaian',
        'jabatan',
        'wali_kelas_rombel',
        'tmp_lahir',
        'tgl_lahir',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'no_hp',
        'email',
        'foto',
    ];

    /**
     * Kolom wajib pada rombel.csv.
     *
     * @var list<string>
     */
    public const KOLOM_ROMBEL = [
        'no',
        'nama_rombel',
        'tingkat',
        'jumlah_laki',
        'jumlah_perempuan',
        'jumlah_total',
        'wali_kelas',
        'kurikulum',
        'ruangan',
    ];

    private AkunService $akun;
    private KebijakanSandiService $kebijakan;
    private EksporService $ekspor;
    private UsersModel $users;
    private GuruModel $guru;
    private KelasModel $kelas;
    private object $db;

    public function __construct(
        ?AkunService $akun = null,
        ?KebijakanSandiService $kebijakan = null,
        ?EksporService $ekspor = null
    ) {
        $this->akun      = $akun ?? new AkunService();
        $this->kebijakan = $kebijakan ?? new KebijakanSandiService();
        $this->ekspor    = $ekspor ?? new EksporService();
        $this->users     = new UsersModel();
        $this->guru      = new GuruModel();
        $this->kelas     = new KelasModel();
        $this->db        = db_connect();
    }

    /**
     * Menyusun rencana impor tanpa menulis ke basis data.
     *
     * @return array<string, mixed>
     */
    public function susun(bool $guru, bool $rombel, bool $pengampuWali, string $folder): array
    {
        $folder = rtrim($folder, "\\/");

        $tahun = $this->db->table('tahun_ajaran')
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        if (($rombel || $pengampuWali) && $tahun === null) {
            throw new RuntimeException(
                'Tahun ajaran aktif belum ditetapkan. Tetapkan tahun ajaran aktif melalui menu Tahun Ajaran sebelum mengimpor rombel.'
            );
        }

        $guruCsv   = $guru ? $this->bacaCsv(
            $folder . DIRECTORY_SEPARATOR . 'guru.csv',
            self::KOLOM_GURU_WAJIB,
            'guru',
            self::KOLOM_GURU_OPSIONAL
        ) : [];
        $rombelCsv = $rombel ? $this->bacaCsv($folder . DIRECTORY_SEPARATOR . 'rombel.csv', self::KOLOM_ROMBEL, 'rombel') : [];

        $guruDb   = $this->db->table('guru')
            ->select('id, user_id, nip, nuptk, nik, nama_lengkap, jenis_kelamin, jabatan, tempat_lahir, tanggal_lahir, alamat, no_hp, email, foto')
            ->where('is_demo', 0)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        $usersDb  = $this->db->table('users')
            ->select('id, username, nama_lengkap, role')
            ->get()
            ->getResultArray();
        $kelasDb  = $this->db->table('kelas')
            ->select('*')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $rencanaGuru   = $guru ? $this->rencanaGuru($guruCsv, $guruDb, $usersDb) : [];
        $rencanaRombel = $rombel
            ? $this->rencanaRombel($rombelCsv, $kelasDb, $rencanaGuru, $guruDb)
            : [];

        $peringatan = [];

        foreach ($rencanaRombel as $rombel) {
            if ($rombel['wali_nama'] !== ''
                && $rombel['wali_plan_index'] === null
                && $rombel['wali_guru_id'] === null) {
                $peringatan[] = 'Wali kelas "' . $rombel['wali_nama'] . '" untuk rombel '
                    . $rombel['nama'] . ' tidak ditemukan; wali dibiarkan kosong.';
            }
        }

        $hasil = [
            'folder'          => $folder,
            'minta_guru'      => $guru,
            'minta_rombel'    => $rombel,
            'tahun_ajaran'    => $tahun === null
                ? ['id' => null, 'tahun' => '', 'semester' => null, 'label' => 'tidak digunakan (impor guru saja)']
                : [
                    'id'       => (int) $tahun['id'],
                    'tahun'    => (string) $tahun['tahun'],
                    'semester' => (int) $tahun['semester'],
                    'label'    => (string) $tahun['tahun'] . ' Semester ' . (int) $tahun['semester'],
                ],
            'guru'            => $rencanaGuru,
            'rombel'          => $rencanaRombel,
            'pengampu_wali'   => $pengampuWali,
            'pengampu_baru'   => 0,
            'pengampu_sudah'  => 0,
            'peringatan'      => $peringatan,
        ];

        if ($pengampuWali) {
            [$baru, $sudah] = $this->hitungPengampu($rencanaRombel, $rencanaGuru, (int) $tahun['id']);
            $hasil['pengampu_baru']  = $baru;
            $hasil['pengampu_sudah'] = $sudah;
        }

        return $hasil;
    }

    /**
     * Menjalankan rencana dalam satu transaksi.
     *
     * @param array<string, mixed> $rencana
     *
     * @return array<string, mixed>
     */
    public function terapkan(array $rencana): array
    {
        $guruPlan   = $rencana['guru'];
        $rombelPlan = $rencana['rombel'];
        $kredensial = [];
        $pdf        = null;

        $this->db->transBegin();

        try {
            // Guru lebih dahulu agar wali kelas dapat dihubungkan.
            foreach ($guruPlan as $i => $item) {
                $data = $item['data'];
                $data['is_demo'] = 0;

                if (! array_key_exists('nuptk', $data)) {
                    $data['nuptk'] = null;
                }

                if (! array_key_exists('nip', $data)) {
                    $data['nip'] = null;
                }

                if (! array_key_exists('jabatan', $data)) {
                    $data['jabatan'] = null;
                }

                if ($item['aksi'] === 'buat') {
                    if ($this->guru->insert($data) === false) {
                        throw new RuntimeException('Guru "' . $item['nama_lengkap'] . '" gagal disimpan.');
                    }

                    $guruPlan[$i]['guru_id'] = (int) $this->guru->insertID();
                } elseif ($item['aksi'] === 'perbarui') {
                    if ($this->guru->update((int) $item['guru_id'], $data) === false) {
                        throw new RuntimeException('Guru "' . $item['nama_lengkap'] . '" gagal diperbarui.');
                    }
                }

                if ($guruPlan[$i]['guru_id'] === null) {
                    throw new RuntimeException('ID guru "' . $item['nama_lengkap'] . '" tidak terbentuk.');
                }

                if ($item['akun_aksi'] === 'buat') {
                    $sandi = $this->kebijakan->sandiStafAcak();

                    if ($this->users->insert([
                        'username'             => $item['username'],
                        'email'                => null,
                        'password_hash'        => password_hash($sandi, PASSWORD_DEFAULT),
                        'nama_lengkap'         => $data['nama_lengkap'],
                        'role'                 => 'guru',
                        'is_active'            => 1,
                        'must_change_password' => 1,
                        'is_demo'              => 0,
                    ]) === false) {
                        throw new RuntimeException('Akun guru "' . $item['nama_lengkap'] . '" gagal dibuat.');
                    }

                    $userId = (int) $this->users->insertID();

                    if ($this->guru->update($guruPlan[$i]['guru_id'], ['user_id' => $userId]) === false) {
                        throw new RuntimeException('Akun guru "' . $item['nama_lengkap'] . '" gagal dihubungkan.');
                    }

                    $guruPlan[$i]['user_id'] = $userId;
                    $kredensial[] = [
                        'nama'     => (string) $data['nama_lengkap'],
                        'username' => (string) $item['username'],
                        'password' => $sandi,
                        'peran'    => 'guru',
                    ];
                } elseif ($item['user_id'] !== null) {
                    $akunLama = null;

                    foreach ($this->db->table('users')->select('id, nama_lengkap')->where('id', (int) $item['user_id'])->get()->getResultArray() as $baris) {
                        $akunLama = $baris;
                    }

                    if ($akunLama !== null && (string) $akunLama['nama_lengkap'] !== (string) $data['nama_lengkap']) {
                        if ($this->users->update((int) $item['user_id'], ['nama_lengkap' => $data['nama_lengkap']]) === false) {
                            throw new RuntimeException('Nama akun guru "' . $item['nama_lengkap'] . '" gagal diperbarui.');
                        }
                    }
                }
            }

            // Rombel setelah guru.
            foreach ($rombelPlan as $i => $item) {
                $data = [
                    'nama'    => $item['nama'],
                    'tingkat' => $item['tingkat'],
                ];

                if ($item['ruangan'] !== null) {
                    $data['ruangan'] = $item['ruangan'];
                }

                if ($item['kurikulum'] !== null) {
                    $data['kurikulum'] = $item['kurikulum'];
                }

                if ($item['wali_plan_index'] !== null) {
                    $data['wali_kelas_id'] = $guruPlan[$item['wali_plan_index']]['guru_id'];
                } elseif ($item['wali_guru_id'] !== null) {
                    $data['wali_kelas_id'] = $item['wali_guru_id'];
                }

                if ($item['aksi'] === 'buat') {
                    if ($this->kelas->insert($data) === false) {
                        throw new RuntimeException('Kelas "' . $item['nama'] . '" gagal disimpan.');
                    }

                    $rombelPlan[$i]['kelas_id'] = (int) $this->kelas->insertID();
                } elseif ($item['aksi'] === 'perbarui') {
                    if ($this->kelas->update((int) $item['kelas_id'], $data) === false) {
                        throw new RuntimeException('Kelas "' . $item['nama'] . '" gagal diperbarui.');
                    }
                }

                if ($rombelPlan[$i]['kelas_id'] === null) {
                    throw new RuntimeException('ID kelas "' . $item['nama'] . '" tidak terbentuk.');
                }
            }

            $pengampuDitambah = 0;
            $pengampuSudah     = 0;

            if ($rencana['pengampu_wali']) {
                [$pengampuDitambah, $pengampuSudah] = $this->terapkanPengampu(
                    $rombelPlan,
                    $guruPlan,
                    (int) $rencana['tahun_ajaran']['id']
                );
            }

            if ($kredensial !== []) {
                $pdf = $this->tulisPdfKartuLogin($kredensial);
            }

            // Ringkasan dihitung sebelum commit agar tidak ada pekerjaan yang
            // dapat gagal setelah transaksi tersimpan.
            $ringkasan = [
                'tahun_ajaran'      => $rencana['tahun_ajaran'],
                'guru'              => $this->ringkasGuru($guruPlan, (bool) $rencana['minta_guru']),
                'rombel'            => $this->ringkasRombel($rombelPlan, (bool) $rencana['minta_rombel']),
                'pengampu'          => [
                    'ditambah'  => $pengampuDitambah,
                    'sudah_ada' => $pengampuSudah,
                ],
                'kredensial_pdf'    => $pdf,
            ];

            if (! $this->db->transCommit()) {
                throw new RuntimeException('Transaksi impor gagal diselesaikan.');
            }

            return $ringkasan;
        } catch (Throwable $e) {
            $this->db->transRollback();

            if ($pdf !== null && is_file($pdf)) {
                @unlink($pdf);
            }

            throw $e;
        }
    }

    /**
     * Ringkasan rencana untuk mode pratinjau.
     *
     * @param array<string, mixed> $rencana
     *
     * @return array<string, mixed>
     */
    public function ringkasRencana(array $rencana): array
    {
        return [
            'tahun_ajaran' => $rencana['tahun_ajaran'],
            'guru'         => $this->ringkasGuru($rencana['guru'], $rencana['minta_guru']),
            'rombel'       => $this->ringkasRombel($rencana['rombel'], (bool) $rencana['minta_rombel']),
            'pengampu'     => [
                'ditambah'  => (int) $rencana['pengampu_baru'],
                'sudah_ada' => (int) $rencana['pengampu_sudah'],
            ],
        ];
    }

    /**
     * Menyamarkan nomor identitas: semua digit kecuali empat terakhir.
     */
    public static function samarkan(string $nilai): string
    {
        $nilai = trim($nilai);

        if ($nilai === '') {
            return '-';
        }

        if (strlen($nilai) <= 4) {
            return str_repeat('x', strlen($nilai));
        }

        return str_repeat('x', strlen($nilai) - 4) . substr($nilai, -4);
    }

    /**
     * Membaca CSV sebagai teks dan memetakan kolom berdasarkan judul.
     *
     * Kolom opsional yang tidak ada pada berkas diisi string kosong;
     * kolom lain pada berkas diabaikan.
     *
     * @param list<string> $kolomWajib
     * @param list<string> $kolomOpsional
     *
     * @return list<array<string, string|int>>
     */
    private function bacaCsv(string $jalur, array $kolomWajib, string $jenis, array $kolomOpsional = []): array
    {
        if (! is_file($jalur)) {
            throw new RuntimeException('Berkas ' . $jenis . '.csv tidak ditemukan: ' . $jalur);
        }

        $handle = @fopen($jalur, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Berkas ' . $jenis . '.csv tidak dapat dibuka: ' . $jalur);
        }

        try {
            $judul = fgetcsv($handle, 0, ',', '"', '');

            if ($judul === false || $judul === [null]) {
                throw new RuntimeException('Berkas ' . $jenis . '.csv kosong.');
            }

            $judul[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $judul[0]);
            $judul    = array_map(
                static fn ($nilai): string => strtolower(trim((string) $nilai)),
                $judul
            );

            foreach ($kolomWajib as $kolom) {
                if (! in_array($kolom, $judul, true)) {
                    throw new RuntimeException(
                        'Kolom "' . $kolom . '" tidak ditemukan pada ' . $jenis . '.csv. '
                        . 'Kolom yang ada: ' . implode(', ', $judul) . '.'
                    );
                }
            }

            $kolomDipetakan = array_values(array_unique(array_merge($kolomWajib, $kolomOpsional)));

            $hasil  = [];
            $nomor  = 1;

            while (($baris = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $nomor++;

                $terisi = false;

                foreach ($baris as $nilai) {
                    if (trim((string) $nilai) !== '') {
                        $terisi = true;
                        break;
                    }
                }

                if (! $terisi) {
                    continue;
                }

                $data = ['_baris' => $nomor];

                foreach ($kolomDipetakan as $kolom) {
                    $posisi       = array_search($kolom, $judul, true);
                    $data[$kolom] = $posisi === false ? '' : trim((string) ($baris[$posisi] ?? ''));
                }

                $hasil[] = $data;
            }

            if ($hasil === []) {
                throw new RuntimeException('Berkas ' . $jenis . '.csv tidak berisi baris data.');
            }

            return $hasil;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Menyusun rencana guru beserta akunnya.
     *
     * @param list<array<string, string|int>> $guruCsv
     * @param list<array<string, mixed>>      $guruDb
     * @param list<array<string, mixed>>      $usersDb
     *
     * @return list<array<string, mixed>>
     */
    private function rencanaGuru(array $guruCsv, array $guruDb, array $usersDb): array
    {
        $usersById  = [];
        $usernames  = [];

        foreach ($usersDb as $user) {
            $usersById[(int) $user['id']] = $user;
            $usernames[strtolower((string) $user['username'])] = true;
        }

        $namaDb = [];

        foreach ($guruDb as $guru) {
            $kunci = $this->normalisasiNama((string) $guru['nama_lengkap']);

            if (! isset($namaDb[$kunci])) {
                $namaDb[$kunci] = $guru;
            }
        }

        $dipakaiId = [];
        $kunciCsv  = [];
        $hasil     = [];

        foreach ($guruCsv as $baris) {
            $nomor = (int) $baris['_baris'];
            $nama  = trim((string) $baris['nama_lengkap']);

            if ($nama === '') {
                throw new RuntimeException('Baris ' . $nomor . ' guru.csv: nama_lengkap wajib diisi.');
            }

            $namaNorm = $this->normalisasiNama($nama);

            if ($namaNorm === '') {
                throw new RuntimeException('Baris ' . $nomor . ' guru.csv: nama_lengkap tidak valid.');
            }

            $gelar   = ltrim(trim((string) ($baris['gelar_belakang'] ?? '')), ', ');
            $namaPenuh = $this->namaDenganGelar($nama, $gelar);

            if (strlen($namaPenuh) > 100) {
                throw new RuntimeException('Baris ' . $nomor . ' guru.csv: nama beserta gelar melebihi 100 karakter.');
            }

            $jk = strtoupper(trim((string) $baris['jenis_kelamin']));

            if (! in_array($jk, ['L', 'P'], true)) {
                throw new RuntimeException('Baris ' . $nomor . ' guru.csv: jenis_kelamin harus L atau P.');
            }

            $nuptk   = trim((string) ($baris['nuptk'] ?? ''));
            $nip     = trim((string) ($baris['nip'] ?? ''));
            $jabatan = trim((string) ($baris['jabatan'] ?? ''));
            $nik     = trim((string) ($baris['nik'] ?? ''));

            // Kolom format aplikasi dipetakan ke kolom tabel guru.
            // tmp_lahir/tgl_lahir didahulukan atas tempat_lahir/tanggal_lahir.
            $tempatLahir  = trim((string) (($baris['tmp_lahir'] ?? '') !== '' ? $baris['tmp_lahir'] : ($baris['tempat_lahir'] ?? '')));
            $tanggalMentah = trim((string) (($baris['tgl_lahir'] ?? '') !== '' ? $baris['tgl_lahir'] : ($baris['tanggal_lahir'] ?? '')));
            $tanggalLahir = $tanggalMentah === '' ? '' : $this->normalisasiTanggal($tanggalMentah);
            $alamat       = trim((string) ($baris['alamat'] ?? ''));
            $noHp         = trim((string) ($baris['no_hp'] ?? ''));
            $email        = trim((string) ($baris['email'] ?? ''));
            $foto         = trim((string) ($baris['foto'] ?? ''));

            if (strlen($nuptk) > 30 || strlen($nip) > 30) {
                throw new RuntimeException('Baris ' . $nomor . ' guru.csv: NUPTK/NIP melebihi 30 karakter.');
            }

            if (strlen($nik) > 30) {
                throw new RuntimeException('Baris ' . $nomor . ' guru.csv: NIK melebihi 30 karakter.');
            }

            if (strlen($jabatan) > 50) {
                throw new RuntimeException('Baris ' . $nomor . ' guru.csv: jabatan melebihi 50 karakter.');
            }

            if ($tanggalMentah !== '' && $tanggalLahir === null) {
                throw new RuntimeException(
                    'Baris ' . $nomor . ' guru.csv: tgl_lahir tidak valid (pakai format YYYY-MM-DD atau DD-MM-YYYY).'
                );
            }

            if (strlen($tempatLahir) > 50) {
                throw new RuntimeException('Baris ' . $nomor . ' guru.csv: tempat lahir melebihi 50 karakter.');
            }

            if (strlen($alamat) > 500) {
                throw new RuntimeException('Baris ' . $nomor . ' guru.csv: alamat melebihi 500 karakter.');
            }

            if (strlen($noHp) > 20) {
                throw new RuntimeException('Baris ' . $nomor . ' guru.csv: nomor HP melebihi 20 karakter.');
            }

            if (strlen($email) > 100 || ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
                throw new RuntimeException('Baris ' . $nomor . ' guru.csv: email tidak valid.');
            }

            if (strlen($foto) > 255) {
                throw new RuntimeException('Baris ' . $nomor . ' guru.csv: foto melebihi 255 karakter.');
            }

            $kunci = $nuptk !== '' ? 'nuptk:' . $nuptk : 'nama:' . $namaNorm;

            if (isset($kunciCsv[$kunci])) {
                throw new RuntimeException(
                    'Baris ' . $nomor . ' guru.csv: kunci guru ganda (' . ($nuptk !== '' ? 'NUPTK' : 'nama') . ').'
                );
            }

            $kunciCsv[$kunci] = true;

            if ($nip !== '') {
                if (isset($kunciCsv['nip:' . $nip])) {
                    throw new RuntimeException('Baris ' . $nomor . ' guru.csv: NIP ganda.');
                }

                $kunciCsv['nip:' . $nip] = true;
            }

            $cocok = null;

            if ($nuptk !== '') {
                foreach ($guruDb as $guru) {
                    if (! isset($dipakaiId[(int) $guru['id']])
                        && trim((string) $guru['nuptk']) === $nuptk) {
                        $cocok = $guru;
                        break;
                    }
                }
            }

            if ($cocok === null && isset($namaDb[$namaNorm])) {
                $kandidat = $namaDb[$namaNorm];

                if (! isset($dipakaiId[(int) $kandidat['id']])) {
                    $cocok = $kandidat;
                }
            }

            $data = [
                'nama_lengkap'  => $namaPenuh,
                'jenis_kelamin' => $jk,
            ];

            if ($nuptk !== '') {
                $data['nuptk'] = $nuptk;
            }

            if ($nip !== '') {
                $data['nip'] = $nip;
            }

            if ($jabatan !== '') {
                $data['jabatan'] = $jabatan;
            }

            if ($nik !== '') {
                $data['nik'] = $nik;
            }

            if ($tempatLahir !== '') {
                $data['tempat_lahir'] = $tempatLahir;
            }

            if ($tanggalLahir !== '' && $tanggalLahir !== null) {
                $data['tanggal_lahir'] = $tanggalLahir;
            }

            if ($alamat !== '') {
                $data['alamat'] = $alamat;
            }

            if ($noHp !== '') {
                $data['no_hp'] = $noHp;
            }

            if ($email !== '') {
                $data['email'] = $email;
            }

            if ($foto !== '') {
                $data['foto'] = $foto;
            }

            $aksi    = $cocok === null ? 'buat' : 'tetap';
            $guruId  = $cocok === null ? null : (int) $cocok['id'];
            $userId  = null;
            $akun    = 'buat';
            $username = null;

            if ($cocok !== null) {
                $dipakaiId[(int) $cocok['id']] = true;

                foreach (['nama_lengkap', 'jenis_kelamin', 'nuptk', 'nip', 'nik', 'jabatan', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'no_hp', 'email', 'foto'] as $kolom) {
                    if (array_key_exists($kolom, $data)
                        && (string) ($cocok[$kolom] ?? '') !== (string) $data[$kolom]) {
                        $aksi = 'perbarui';
                    }
                }
            }

            if ($cocok !== null && ! empty($cocok['user_id'])) {
                $akunLama = $usersById[(int) $cocok['user_id']] ?? null;

                if ($akunLama !== null && (string) $akunLama['role'] === 'guru') {
                    $userId = (int) $akunLama['id'];
                    $akun   = 'tetap';

                    if ((string) $akunLama['nama_lengkap'] !== (string) $data['nama_lengkap']) {
                        $aksi = 'perbarui';
                    }
                }
            }

            if ($akun === 'buat') {
                $username = $this->usernameUnik($namaNorm, $usernames);
                $usernames[strtolower($username)] = true;
                $aksi = $cocok === null ? 'buat' : 'perbarui';
            }

            $hasil[] = [
                'baris'        => $nomor,
                'nama_lengkap' => $namaPenuh,
                'nama_norm'    => $namaNorm,
                'nuptk'        => $nuptk,
                'nip'          => $nip,
                'data'         => $data,
                'aksi'         => $aksi,
                'guru_id'      => $guruId,
                'akun_aksi'    => $akun,
                'user_id'      => $userId,
                'username'     => $username,
            ];
        }

        return $hasil;
    }

    /**
     * Menyusun rencana rombel.
     *
     * @param list<array<string, string|int>> $rombelCsv
     * @param list<array<string, mixed>>      $kelasDb
     * @param list<array<string, mixed>>      $rencanaGuru
     * @param list<array<string, mixed>>      $guruDb
     *
     * @return list<array<string, mixed>>
     */
    private function rencanaRombel(
        array $rombelCsv,
        array $kelasDb,
        array $rencanaGuru,
        array $guruDb
    ): array {
        $levelsWithB = [];

        foreach ($rombelCsv as $baris) {
            $parsed = $this->parseRombel((string) $baris['nama_rombel'], (string) $baris['tingkat']);

            if ($parsed['sufiks'] === 'B') {
                $levelsWithB[$parsed['tingkat']] = true;
            }
        }

        $kelasByNama = [];

        foreach ($kelasDb as $kelas) {
            $kelasByNama[(string) $kelas['nama']] = $kelas;
        }

        $guruPlanByNama = [];

        foreach ($rencanaGuru as $i => $guru) {
            if (! isset($guruPlanByNama[$guru['nama_norm']])) {
                $guruPlanByNama[$guru['nama_norm']] = $i;
            }
        }

        $guruDbByNama = [];

        foreach ($guruDb as $guru) {
            $kunci = $this->normalisasiNama((string) $guru['nama_lengkap']);

            if (! isset($guruDbByNama[$kunci])) {
                $guruDbByNama[$kunci] = (int) $guru['id'];
            }
        }

        $dipakaiKelas = [];
        $namaTarget   = [];
        $hasil        = [];

        foreach ($rombelCsv as $baris) {
            $nomor     = (int) $baris['_baris'];
            $parsed    = $this->parseRombel((string) $baris['nama_rombel'], (string) $baris['tingkat']);
            $tingkat   = $parsed['tingkat'];
            $sufiks    = $parsed['sufiks'];

            if ($tingkat < 1 || $tingkat > 6) {
                throw new RuntimeException('Baris ' . $nomor . ' rombel.csv: tingkat harus 1 sampai 6.');
            }

            $sufiksEfektif = $sufiks;

            if ($sufiksEfektif === '') {
                $sufiksEfektif = isset($levelsWithB[$tingkat]) ? 'A' : '';
            }

            $nama   = (string) $tingkat . $sufiksEfektif;
            $label  = 'Kelas ' . $tingkat;

            if (isset($namaTarget[$nama])) {
                throw new RuntimeException('Baris ' . $nomor . ' rombel.csv: nama rombel "' . $nama . '" ganda.');
            }

            $namaTarget[$nama] = true;

            $ruangan   = trim((string) $baris['ruangan']);
            $kurikulum = trim((string) $baris['kurikulum']);

            if (strlen($ruangan) > 30) {
                throw new RuntimeException('Baris ' . $nomor . ' rombel.csv: ruangan melebihi 30 karakter.');
            }

            if (strlen($kurikulum) > 100) {
                throw new RuntimeException('Baris ' . $nomor . ' rombel.csv: kurikulum melebihi 100 karakter.');
            }

            $ruangan = $ruangan === '' ? null : $this->normalisasiRuangan($ruangan);

            $waliNama = trim((string) $baris['wali_kelas']);
            $waliPlan = null;
            $waliId   = null;

            if ($waliNama !== '') {
                $waliNorm = $this->normalisasiNama($waliNama);

                if (isset($guruPlanByNama[$waliNorm])) {
                    $waliPlan = $guruPlanByNama[$waliNorm];
                } elseif (isset($guruDbByNama[$waliNorm])) {
                    $waliId = $guruDbByNama[$waliNorm];
                }
            }

            $cocok     = $kelasByNama[$nama] ?? null;
            $gantiDari = null;

            if ($cocok === null
                && isset($levelsWithB[$tingkat])
                && $sufiksEfektif === 'A'
                && isset($kelasByNama[(string) $tingkat])) {
                $cocok     = $kelasByNama[(string) $tingkat];
                $gantiDari = (string) $tingkat;
            }

            if ($cocok !== null && isset($dipakaiKelas[(int) $cocok['id']])) {
                throw new RuntimeException('Baris ' . $nomor . ' rombel.csv: kelas yang sama dipakai dua kali.');
            }

            if ($cocok !== null) {
                $dipakaiKelas[(int) $cocok['id']] = true;
            }

            $aksi = $cocok === null ? 'buat' : 'tetap';

            if ($cocok !== null) {
                if ($gantiDari !== null || (string) $cocok['nama'] !== $nama) {
                    $aksi = 'perbarui';
                }

                if ((string) ($cocok['tingkat'] ?? '') !== $label) {
                    $aksi = 'perbarui';
                }

                if ($ruangan !== null && (string) ($cocok['ruangan'] ?? '') !== $ruangan) {
                    $aksi = 'perbarui';
                }

                if ($kurikulum !== '' && (string) ($cocok['kurikulum'] ?? '') !== $kurikulum) {
                    $aksi = 'perbarui';
                }

                if ($waliPlan !== null || $waliId !== null) {
                    $waliRencana = $waliPlan !== null
                        ? ($rencanaGuru[$waliPlan]['guru_id'] ?? null)
                        : $waliId;

                    if ($waliRencana === null
                        || (int) ($cocok['wali_kelas_id'] ?? 0) !== (int) $waliRencana) {
                        $aksi = 'perbarui';
                    }
                }
            }

            if ($waliNama !== '' && $waliPlan === null && $waliId === null) {
                // Peringatan dikumpulkan oleh pemanggil melalui nama rombel.
                $hasil[] = [
                    'baris'           => $nomor,
                    'nama'            => $nama,
                    'tingkat'         => $label,
                    'ruangan'         => $ruangan,
                    'kurikulum'       => $kurikulum === '' ? null : $kurikulum,
                    'wali_nama'       => $waliNama,
                    'wali_plan_index' => null,
                    'wali_guru_id'    => null,
                    'aksi'            => $aksi,
                    'kelas_id'        => $cocok === null ? null : (int) $cocok['id'],
                    'ganti_nama_dari' => $gantiDari,
                ];

                continue;
            }

            $hasil[] = [
                'baris'           => $nomor,
                'nama'            => $nama,
                'tingkat'         => $label,
                'ruangan'         => $ruangan,
                'kurikulum'       => $kurikulum === '' ? null : $kurikulum,
                'wali_nama'       => $waliNama,
                'wali_plan_index' => $waliPlan,
                'wali_guru_id'    => $waliId,
                'aksi'            => $aksi,
                'kelas_id'        => $cocok === null ? null : (int) $cocok['id'],
                'ganti_nama_dari' => $gantiDari,
            ];
        }

        return $hasil;
    }

    /**
     * Menghitung pengampu yang akan ditambahkan / sudah ada.
     *
     * @param list<array<string, mixed>> $rombelPlan
     * @param list<array<string, mixed>> $guruPlan
     *
     * @return array{0: int, 1: int}
     */
    private function hitungPengampu(array $rombelPlan, array $guruPlan, int $tahunId): array
    {
        $mapel = $this->db->table('mata_pelajaran')->select('id')->get()->getResultArray();

        if ($mapel === []) {
            return [0, 0];
        }

        $ada = [];

        foreach ($this->db->table('pengampu')->select('guru_id, mapel_id, kelas_id, tahun_ajaran_id')->get()->getResultArray() as $p) {
            $ada[(int) $p['guru_id'] . '|' . (int) $p['mapel_id'] . '|' . (int) $p['kelas_id'] . '|' . (int) $p['tahun_ajaran_id']] = true;
        }

        $baru  = 0;
        $sudah = 0;

        foreach ($rombelPlan as $rombel) {
            // Wali yang gurunya baru dibuat belum punya guru_id saat pratinjau,
            // tetapi baris pengampunya tetap akan dibuat saat penerapan.
            if ($rombel['wali_plan_index'] === null && $rombel['wali_guru_id'] === null) {
                continue;
            }

            $guruId = $rombel['wali_plan_index'] !== null
                ? ($guruPlan[$rombel['wali_plan_index']]['guru_id'] ?? null)
                : $rombel['wali_guru_id'];

            $kelasId = $rombel['kelas_id'];

            foreach ($mapel as $m) {
                $kunci = (int) $guruId . '|' . (int) $m['id'] . '|' . (int) $kelasId . '|' . $tahunId;

                if ($guruId !== null && $kelasId !== null && isset($ada[$kunci])) {
                    $sudah++;

                    continue;
                }

                $baru++;
            }
        }

        return [$baru, $sudah];
    }

    /**
     * Menambahkan pengampu wali kelas untuk semua mata pelajaran.
     *
     * @param list<array<string, mixed>> $rombelPlan
     * @param list<array<string, mixed>> $guruPlan
     *
     * @return array{0: int, 1: int}
     */
    private function terapkanPengampu(array $rombelPlan, array $guruPlan, int $tahunId): array
    {
        $mapel = $this->db->table('mata_pelajaran')->select('id')->get()->getResultArray();

        $ditambah = 0;
        $sudah    = 0;
        $waktu    = date('Y-m-d H:i:s');

        foreach ($rombelPlan as $rombel) {
            $guruId = $rombel['wali_plan_index'] !== null
                ? ($guruPlan[$rombel['wali_plan_index']]['guru_id'] ?? null)
                : $rombel['wali_guru_id'];

            if ($guruId === null || $rombel['kelas_id'] === null) {
                continue;
            }

            foreach ($mapel as $m) {
                $builder = $this->db->table('pengampu');

                if ($builder->ignore(true)->insert([
                    'guru_id'         => (int) $guruId,
                    'mapel_id'        => (int) $m['id'],
                    'kelas_id'        => (int) $rombel['kelas_id'],
                    'tahun_ajaran_id' => $tahunId,
                    'created_at'      => $waktu,
                    'updated_at'      => $waktu,
                    'is_demo'         => 0,
                ]) === false) {
                    throw new RuntimeException('Pengampu wali kelas gagal disimpan.');
                }

                if ($this->db->affectedRows() > 0) {
                    $ditambah++;
                } else {
                    $sudah++;
                }
            }
        }

        return [$ditambah, $sudah];
    }

    /**
     * Menyusun ringkasan guru.
     *
     * @param list<array<string, mixed>> $guruPlan
     *
     * @return array<string, int>
     */
    private function ringkasGuru(array $guruPlan, bool $diminta): array
    {
        if (! $diminta) {
            return ['dibuat' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'akun_baru' => 0, 'akun_tetap' => 0];
        }

        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'akun_baru' => 0, 'akun_tetap' => 0];

        foreach ($guruPlan as $guru) {
            if ($guru['aksi'] === 'buat') {
                $hasil['dibuat']++;
            } elseif ($guru['aksi'] === 'perbarui') {
                $hasil['diperbarui']++;
            } else {
                $hasil['dilewati']++;
            }

            if ($guru['akun_aksi'] === 'buat') {
                $hasil['akun_baru']++;
            } else {
                $hasil['akun_tetap']++;
            }
        }

        return $hasil;
    }

    /**
     * Menyusun ringkasan rombel.
     *
     * @param list<array<string, mixed>> $rombelPlan
     *
     * @return array<string, int>
     */
    private function ringkasRombel(array $rombelPlan, bool $diminta): array
    {
        if (! $diminta) {
            return ['dibuat' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'wali_terhubung' => 0];
        }

        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'wali_terhubung' => 0];

        foreach ($rombelPlan as $rombel) {
            if ($rombel['aksi'] === 'buat') {
                $hasil['dibuat']++;
            } elseif ($rombel['aksi'] === 'perbarui') {
                $hasil['diperbarui']++;
            } else {
                $hasil['dilewati']++;
            }

            if ($rombel['wali_plan_index'] !== null || $rombel['wali_guru_id'] !== null) {
                $hasil['wali_terhubung']++;
            }
        }

        return $hasil;
    }

    /**
     * Menormalkan nama untuk pencocokan dan nama pengguna.
     *
     * Gelar setelah koma dibuang sehingga "Nama, S.Pd" dan "Nama" dianggap
     * orang yang sama. Huruf kecil, tanda baca, dan spasi berlebih
     * dinormalkan.
     */
    public function normalisasiNama(string $nama): string
    {
        $nama = trim($nama);
        $nama = explode(',', $nama, 2)[0];
        $nama = strtolower($nama);
        $nama = (string) preg_replace('/\b(s\.?pd|m\.?pd|s\.?si|m\.?si|s\.?kom|m\.?kom|dr|drs|dra)\b/u', ' ', $nama);
        $nama = (string) preg_replace('/[^a-z0-9\s]/u', ' ', $nama);
        $nama = (string) preg_replace('/\s+/', ' ', $nama);

        return trim($nama);
    }

    /**
     * Menggabungkan nama dan gelar belakang.
     */
    private function namaDenganGelar(string $nama, string $gelar): string
    {
        $nama  = trim($nama);
        $gelar = trim($gelar);

        if ($gelar === '') {
            return $nama;
        }

        if (preg_match('/,\s*' . preg_quote($gelar, '/') . '\s*$/i', $nama) === 1) {
            return $nama;
        }

        return rtrim($nama, " ,") . ', ' . $gelar;
    }

    /**
     * Menormalkan tanggal lahir ke format YYYY-MM-DD.
     *
     * Menerima YYYY-MM-DD, YYYY/MM/DD, DD-MM-YYYY, dan DD/MM/YYYY
     * (diikuti pemeriksaan tanggal kalender yang valid).
     */
    private function normalisasiTanggal(string $teks): ?string
    {
        $teks = trim($teks);

        if ($teks === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})$/', $teks, $cocok) === 1) {
            [$hari, $bulan, $tahun] = [(int) $cocok[1], (int) $cocok[2], (int) $cocok[3]];

            return checkdate($bulan, $hari, $tahun) ? sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari) : null;
        }

        if (preg_match('/^(\d{4})[\/-](\d{1,2})[\/-](\d{1,2})$/', $teks, $cocok) === 1) {
            [$tahun, $bulan, $hari] = [(int) $cocok[1], (int) $cocok[2], (int) $cocok[3]];

            return checkdate($bulan, $hari, $tahun) ? sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari) : null;
        }

        $waktu = strtotime($teks);

        return $waktu === false ? null : date('Y-m-d', $waktu);
    }

    /**
     * Membuat nama pengguna unik: kata pertama + kata terakhir.
     *
     * Bila bentrok, dipakai kata tengah lalu akhiran angka. NIP, NUPTK,
     * NIK, dan tanggal lahir tidak pernah dipakai sebagai nama pengguna.
     *
     * @param array<string, bool> $dipakai
     */
    private function usernameUnik(string $namaNorm, array $dipakai): string
    {
        $kata = array_values(array_filter(preg_split('/\s+/', $namaNorm) ?: []));

        if ($kata === []) {
            $kata = ['guru'];
        }

        $pertama  = $kata[0];
        $terakhir = count($kata) > 1 ? $kata[count($kata) - 1] : '';
        $dasar    = $terakhir !== '' ? $pertama . '.' . $terakhir : $pertama;

        $kandidat = [$dasar];

        if (count($kata) >= 3) {
            $tengah   = array_slice($kata, 1, -1);
            $kandidat[] = $pertama . '.' . implode('.', $tengah) . '.' . $terakhir;
        }

        foreach ($kandidat as $kandidatSatu) {
            $bersih = $this->bersihkanUsername($kandidatSatu);

            if (! isset($dipakai[strtolower($bersih)])) {
                return $bersih;
            }
        }

        $dasarBersih = $this->bersihkanUsername($dasar);
        $urutan      = 2;

        do {
            $kandidat = $dasarBersih . $urutan;
            $urutan++;
        } while (isset($dipakai[strtolower($kandidat)]));

        return $kandidat;
    }

    /**
     * Membersihkan nama pengguna agar hanya berisi huruf, angka, dan titik.
     */
    private function bersihkanUsername(string $nilai): string
    {
        $nilai = strtolower($nilai);
        $nilai = (string) preg_replace('/[^a-z0-9.]/', '', $nilai);
        $nilai = (string) preg_replace('/\.+/', '.', $nilai);
        $nilai = trim($nilai, '.');

        if ($nilai === '') {
            $nilai = 'guru';
        }

        if (strlen($nilai) < 3) {
            $nilai = 'guru.' . $nilai;
        }

        return substr($nilai, 0, 50);
    }

    /**
     * Membaca nama dan tingkat rombel.
     *
     * Contoh: "Kelas 3b" menjadi tingkat 3 dengan sufiks B.
     *
     * @return array{tingkat: int, sufiks: string}
     */
    private function parseRombel(string $nama, string $tingkatCsv): array
    {
        $nama = trim($nama);

        if (preg_match('/^\s*kelas\s*(\d{1,2})\s*([a-zA-Z])?\s*$/i', $nama, $cocok) === 1) {
            return [
                'tingkat' => (int) $cocok[1],
                'sufiks'  => isset($cocok[2]) && $cocok[2] !== '' ? strtoupper($cocok[2]) : '',
            ];
        }

        $angka = (int) preg_replace('/\D/', '', $tingkatCsv);

        if ($angka < 1 && preg_match('/(\d{1,2})/', $nama, $cocok) === 1) {
            $angka = (int) $cocok[1];
        }

        $sufiks = '';

        if (preg_match('/([a-zA-Z])\s*$/', $nama, $cocok) === 1) {
            $huruf = strtoupper($cocok[1]);

            if (in_array($huruf, ['A', 'B'], true)) {
                $sufiks = $huruf;
            }
        }

        return ['tingkat' => $angka, 'sufiks' => $sufiks];
    }

    /**
     * Menormalkan nama ruangan, termasuk huruf kecil setelah angka.
     *
     * Contoh: "Ruang 3b" menjadi "Ruang 3B".
     */
    private function normalisasiRuangan(string $ruangan): string
    {
        $ruangan = trim((string) preg_replace('/\s+/', ' ', $ruangan));

        return (string) preg_replace_callback(
            '/(\d)\s*([a-z])\b/i',
            static fn (array $cocok): string => $cocok[1] . strtoupper($cocok[2]),
            $ruangan
        );
    }

    /**
     * Menulis kartu login PDF sementara.
     *
     * Berkas dibuat di `writable/kredensial` (di luar document root).
     * Perintah pemanggil hanya mencetak jalur berkas, bukan kata sandi.
     *
     * @param list<array<string, string>> $kredensial
     */
    private function tulisPdfKartuLogin(array $kredensial): string
    {
        $folder = KredensialService::folderBerkas();

        if (! is_dir($folder) && ! @mkdir($folder, 0700, true) && ! is_dir($folder)) {
            throw new RuntimeException('Folder kredensial sementara tidak dapat dibuat: ' . $folder);
        }

        $nama  = 'impor-data-sekolah-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.pdf';
        $jalur = $folder . DIRECTORY_SEPARATOR . $nama;
        $isi   = $this->ekspor->pdfKartuLogin('Akun Guru Hasil Impor Data Sekolah', $kredensial);

        if (@file_put_contents($jalur, $isi, LOCK_EX) === false) {
            throw new RuntimeException('Kartu login PDF gagal ditulis: ' . $jalur);
        }

        @chmod($jalur, 0600);

        return $jalur;
    }
}
