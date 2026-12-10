<?php
/**
 * Uji perintah `data-sekolah:impor` pada basis data uji.
 *
 * Cakupan:
 * 1. Perencanaan tanpa menulis dan penyamaran NIP/NUPTK pada pratinjau.
 * 2. Pembatalan konfirmasi tidak menulis apa pun.
 * 3. Impor guru + rombel: akun, wali kelas, rename kelas, relasi siswa/kuis.
 * 4. Impor ulang idempoten (tidak mengganti nama pengguna/kata sandi).
 * 5. `--guru` dan `--rombel` hanya membaca berkas yang diminta.
 * 6. Rollback penuh bila satu baris gagal disimpan.
 * 7. Opsi `--pengampu-wali` (default mati, tidak menambah saat diulang).
 * 8. Normalisasi nama rombel/ruangan dan penolakan data tidak valid.
 * 9. Migrasi 038/039 dapat turun dan naik kembali, NUPTK kosong menjadi NULL.
 * 10. Berkas CSV sumber tidak ikut repositori/deploy.
 * 11. Format berkas guru.csv alternatif (tmp_lahir/tgl_lahir/alamat/no_hp/email/foto)
 *     diterima tanpa kolom Dapodik dan dipetakan ke kolom tabel guru.
 *
 * SELURUH pengujian berjalan pada basis data uji dan memakai CSV sintetis
 * di tests/fixtures/impor-sekolah. Data uji selalu dibersihkan di akhir.
 *
 * Pemakaian:
 *     php tests/uji-impor-data-sekolah.php
 */

require __DIR__ . '/lib/bootstrap-ci.php';
require __DIR__ . '/lib/koneksi.php';
require __DIR__ . '/lib/bersihkan-impor-uji.php';

use App\Commands\DataSekolahImpor;
use App\Services\ImporDataSekolahService;

$akar          = dirname(__DIR__);
$koneksi       = koneksiBasisData();
$folderFixture = $akar . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'fixtures' . DIRECTORY_SEPARATOR . 'impor-sekolah';
$folderKredensial = $akar . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'kredensial';
$mulaiUji      = time();

$jumlahCek   = 0;
$jumlahGagal = 0;

function cek(string $nama, bool $kondisi, string $keterangan = ''): void
{
    global $jumlahCek, $jumlahGagal;

    $jumlahCek++;

    if ($kondisi) {
        echo '[OK  ] ' . $nama . PHP_EOL;

        return;
    }

    $jumlahGagal++;

    echo '[GAGAL] ' . $nama . ($keterangan === '' ? '' : ' - ' . $keterangan) . PHP_EOL;
}

/**
 * Menjalankan `php spark` pada basis data uji.
 *
 * @param list<string> $argumen
 *
 * @return array{kode: int, keluaran: string}
 */
function jalankanSpark(array $argumen, string $masukan = ''): array
{
    global $akar;

    $prepend  = $akar . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'prepend-env-uji.php';
    $perintah = array_merge(
        [PHP_BINARY, '-d', 'auto_prepend_file=' . $prepend, $akar . DIRECTORY_SEPARATOR . 'spark'],
        $argumen
    );

    $deskriptor = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $proses = proc_open($perintah, $deskriptor, $pipa, $akar);

    if (! is_resource($proses)) {
        return ['kode' => 255, 'keluaran' => 'proc_open gagal'];
    }

    if ($masukan !== '') {
        fwrite($pipa[0], $masukan);
    }

    fclose($pipa[0]);

    $keluaran = (string) stream_get_contents($pipa[1]);
    $galat    = (string) stream_get_contents($pipa[2]);

    fclose($pipa[1]);
    fclose($pipa[2]);

    $kode = proc_close($proses);

    return ['kode' => $kode, 'keluaran' => $keluaran . $galat];
}

/**
 * @return list<array<string, mixed>>
 */
function ujiImporBaris(mysqli $koneksi, string $sql): array
{
    $hasil = [];
    $res   = $koneksi->query($sql);

    if ($res instanceof mysqli_result) {
        while ($baris = $res->fetch_assoc()) {
            $hasil[] = $baris;
        }
    }

    return $hasil;
}

/**
 * @return mixed
 */
function ujiImporNilai(mysqli $koneksi, string $sql, $bawaan = null)
{
    $baris = ujiImporBaris($koneksi, $sql);

    if ($baris === []) {
        return $bawaan;
    }

    return array_values($baris[0])[0];
}

/**
 * @return list<string>
 */
function ujiImporKolom(mysqli $koneksi, string $tabel): array
{
    return array_column(
        ujiImporBaris(
            $koneksi,
            "SELECT COLUMN_NAME AS nama FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$tabel}'
             ORDER BY ORDINAL_POSITION"
        ),
        'nama'
    );
}

/**
 * @return array<string, int>
 */
function ujiImporHitung(mysqli $koneksi): array
{
    $tabel = ['guru', 'users', 'kelas', 'pengampu', 'siswa', 'kuis'];
    $hasil = [];

    foreach ($tabel as $nama) {
        $hasil[$nama] = (int) ujiImporNilai($koneksi, 'SELECT COUNT(*) FROM `' . $nama . '`', 0);
    }

    return $hasil;
}

/**
 * @return list<string>
 */
function ujiImporDaftarPdf(string $folder): array
{
    $daftar = glob($folder . DIRECTORY_SEPARATOR . '*.pdf');

    return $daftar === false ? [] : array_values($daftar);
}

/**
 * @return list<string>
 */
function ujiImporNamaKelas(mysqli $koneksi): array
{
    $nama = array_column(ujiImporBaris($koneksi, 'SELECT nama FROM kelas ORDER BY id'), 'nama');
    sort($nama);

    return $nama;
}

/**
 * Membuat folder sementara di dalam writable/logs.
 */
function ujiImporFolderSementara(string $akar): string
{
    $folder = $akar . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'logs'
        . DIRECTORY_SEPARATOR . 'uji-impor-' . bin2hex(random_bytes(4));

    if (! mkdir($folder, 0700, true) && ! is_dir($folder)) {
        throw new RuntimeException('Folder sementara gagal dibuat: ' . $folder);
    }

    return $folder;
}

function ujiImporHapusFolder(string $folder): void
{
    foreach (glob($folder . DIRECTORY_SEPARATOR . '*') ?: [] as $berkas) {
        if (is_file($berkas)) {
            @unlink($berkas);
        }
    }

    if (is_dir($folder)) {
        @rmdir($folder);
    }
}

$judulGuru = 'no,nama_lengkap,gelar_belakang,jenis_kelamin,nuptk,nip,status_kepegawaian,jabatan,wali_kelas_rombel';

$folderSementara = [];

putenv('E_UJI_ENVIRONMENT');
unset($_ENV['E_UJI_ENVIRONMENT'], $_SERVER['E_UJI_ENVIRONMENT']);

// Mulai dari kondisi bersih, lalu catat berkas kredensial yang sudah ada.
bersihkanImporUji($koneksi, $akar);

$berkasPdfAwal = ujiImporDaftarPdf($folderKredensial);

$awal = ujiImporHitung($koneksi);

echo '=== Pemeriksaan statis ===' . PHP_EOL;

cek(
    'samarkan() menyisakan empat digit terakhir',
    ImporDataSekolahService::samarkan('0099990000000001') === 'xxxxxxxxxxxx0001',
    ImporDataSekolahService::samarkan('0099990000000001')
);
cek('samarkan() nilai kosong menjadi tanda hubung', ImporDataSekolahService::samarkan('') === '-');
cek('samarkan() nilai pendek disamarkan seluruhnya', ImporDataSekolahService::samarkan('1234') === 'xxxx');
cek(
    'normalisasiNama() membuang gelar dan tanda baca',
    (new ImporDataSekolahService())->normalisasiNama('  Uji  Alfa Satu, S.Pd ') === 'uji alfa satu'
);
cek(
    'Gerbang --ya menolak basis data aplikasi',
    DataSekolahImpor::bolehLewatiKonfirmasi('ebelajar_sdk_bombo') === false
);
cek(
    'Gerbang --ya menerima basis data uji',
    DataSekolahImpor::bolehLewatiKonfirmasi('ebelajar_sdk_bombo_test') === true
);
cek(
    'Gerbang --ya menolak nama tanpa akhiran _test',
    DataSekolahImpor::bolehLewatiKonfirmasi('test') === false
);

echo PHP_EOL . '=== Perencanaan tanpa menulis ===' . PHP_EOL;

$layanan = new ImporDataSekolahService();
$rencana = $layanan->susun(true, true, false, $folderFixture);

cek('Rencana memuat 12 guru', count($rencana['guru']) === 12, 'jumlah ' . count($rencana['guru']));
cek('Rencana memuat 10 rombel', count($rencana['rombel']) === 10, 'jumlah ' . count($rencana['rombel']));
cek('Semua wali kelas pada CSV ditemukan', $rencana['peringatan'] === [], implode('; ', $rencana['peringatan']));
cek('Tahun ajaran aktif terbaca', $rencana['tahun_ajaran']['id'] !== null);

$namaRombel = array_map(static fn (array $baris): string => $baris['nama'], $rencana['rombel']);
cek(
    'Nama rombel dinormalkan (3A–6B)',
    $namaRombel === ['1', '2', '3A', '3B', '4A', '4B', '5A', '5B', '6A', '6B'],
    implode(',', $namaRombel)
);

$petaRombel = [];

foreach ($rencana['rombel'] as $baris) {
    $petaRombel[$baris['nama']] = $baris;
}

$idKelasTiga = (int) ujiImporNilai($koneksi, "SELECT id FROM kelas WHERE nama = '3'", 0);

cek(
    'Kelas 3 lama dipakai ulang untuk 3A',
    $idKelasTiga > 0
        && $petaRombel['3A']['kelas_id'] === $idKelasTiga
        && $petaRombel['3A']['ganti_nama_dari'] === '3'
);
cek('Kelas 3B dibuat baru', $petaRombel['3B']['aksi'] === 'buat' && $petaRombel['3B']['kelas_id'] === null);
cek('Ruangan "Ruang 3b" menjadi "Ruang 3B"', $petaRombel['3B']['ruangan'] === 'Ruang 3B', (string) $petaRombel['3B']['ruangan']);
cek(
    'Kurikulum dan jumlah siswa hanya dibaca dari CSV',
    $petaRombel['1']['kurikulum'] === 'Kurikulum Uji'
        && ! in_array('jumlah_total', ujiImporKolom($koneksi, 'kelas'), true)
);
cek('Wali tertaut pada rencana', $petaRombel['3A']['wali_plan_index'] !== null);

$usernameRencana = array_map(static fn (array $baris): string => (string) $baris['username'], $rencana['guru']);
sort($usernameRencana);

$usernameDiharapkan = [
    'uji.beta.kembar',
    'uji.delta.tiga',
    'uji.dua',
    'uji.empat',
    'uji.enam',
    'uji.foxtrot.empat',
    'uji.hotel.lima',
    'uji.juliet.enam',
    'uji.kembar',
    'uji.lima',
    'uji.satu',
    'uji.tiga',
];
sort($usernameDiharapkan);

cek('Nama pengguna unik dan sesuai pola', $usernameRencana === $usernameDiharapkan, implode(',', $usernameRencana));
cek(
    'Nama pengguna tidak memakai NIP/NUPTK/tanggal lahir',
    array_filter($usernameRencana, static fn (string $u): bool => preg_match('/\d/', $u) === 1) === []
);

$setelahSusun = ujiImporHitung($koneksi);
cek('susun() tidak menulis ke basis data', $setelahSusun === $awal);

$pratinjau = jalankanSpark(['data-sekolah:impor', '--dry-run', '--folder', 'tests/fixtures/impor-sekolah']);

cek('Pratinjau berhasil dijalankan', $pratinjau['kode'] === 0, 'kode ' . $pratinjau['kode']);
cek('Pratinjau memberi tahu tidak ada perubahan', str_contains($pratinjau['keluaran'], 'tidak ada perubahan yang ditulis'));
cek('Pratinjau menyamarkan NUPTK', str_contains($pratinjau['keluaran'], 'xxxxxxxxxxxx0001'));
cek('Pratinjau menyamarkan NIP', str_contains($pratinjau['keluaran'], 'xxxxxxxxxxxxxx0101'));
cek('Pratinjau tidak mencetak NUPTK asli', ! str_contains($pratinjau['keluaran'], '0099990000000001'));
cek('Pratinjau tidak mencetak NIP asli', ! str_contains($pratinjau['keluaran'], '009999000000000101'));
cek('Pratinjau menampilkan rencana akun baru', str_contains($pratinjau['keluaran'], 'akun baru (uji.satu)'));
cek('Pratinjau menampilkan rename kelas', str_contains($pratinjau['keluaran'], '3A (ganti dari 3)'));
cek('Pratinjau tidak menulis data', ujiImporHitung($koneksi) === $awal);
cek('Pratinjau tidak membuat PDF', count(ujiImporDaftarPdf($folderKredensial)) === count($berkasPdfAwal));

echo PHP_EOL . '=== Pembatalan konfirmasi ===' . PHP_EOL;

$batal = jalankanSpark(['data-sekolah:impor', '--folder', 'tests/fixtures/impor-sekolah'], "tidak\n");

cek('Pembatalan selesai tanpa galat', $batal['kode'] === 0, 'kode ' . $batal['kode']);
cek('Pembatalan memberi pesan jelas', str_contains($batal['keluaran'], 'Dibatalkan. Tidak ada perubahan yang ditulis.'));
cek('Pembatalan tidak menulis data', ujiImporHitung($koneksi) === $awal);

echo PHP_EOL . '=== Impor guru, rombel, dan akun ===' . PHP_EOL;

// Relasi lama ke kelas 3 harus tetap utuh setelah kelas diganti nama.
$guruLama = (int) ujiImporNilai($koneksi, 'SELECT id FROM guru WHERE is_demo = 0 ORDER BY id LIMIT 1', 0);
$mapelId  = (int) ujiImporNilai($koneksi, 'SELECT id FROM mata_pelajaran ORDER BY id LIMIT 1', 0);
$tahunId  = (int) ujiImporNilai($koneksi, 'SELECT id FROM tahun_ajaran WHERE is_active = 1 ORDER BY id LIMIT 1', 0);

$koneksi->query(
    "INSERT INTO siswa (nisn, nama_lengkap, kelas_id, jenis_kelamin, is_demo)
     VALUES ('UJI9900001', 'Siswa Uji Rename', {$idKelasTiga}, 'L', 0)"
);
$koneksi->query(
    "INSERT INTO kuis (judul, mapel_id, kelas_id, guru_id, jenis, tahun_ajaran_id, is_demo)
     VALUES ('UJI9 Rename Kelas', {$mapelId}, {$idKelasTiga}, {$guruLama}, 'latihan', {$tahunId}, 0)"
);

$sebelumImpor = ujiImporHitung($koneksi);

$impor = jalankanSpark(['data-sekolah:impor', '--ya', '--folder', 'tests/fixtures/impor-sekolah']);

cek('Impor berhasil dijalankan', $impor['kode'] === 0, 'kode ' . $impor['kode'] . ' | ' . substr($impor['keluaran'], -300));
cek('Impor melaporkan ringkasan', str_contains($impor['keluaran'], 'RINGKASAN IMPOR'));
cek('Impor melaporkan 12 guru dibuat', preg_match('/Guru\s*:\s*12 dibuat, 0 diperbarui, 0 dilewati; akun baru: 12/u', $impor['keluaran']) === 1);
cek(
    'Impor melaporkan rombel baru dan rename',
    preg_match('/Rombel\s*:\s*4 dibuat, 6 diperbarui, 0 dilewati; wali terhubung: 10/u', $impor['keluaran']) === 1
);
cek('Kata sandi tidak tercetak di terminal', preg_match('/[A-HJ-NP-Z]{5}[2-9]{3}/', $impor['keluaran']) !== 1);

$cocokPdf = preg_match('/Kartu login PDF: (.+\.pdf)\s*$/mu', $impor['keluaran'], $pdf);

cek('Jalur kartu login PDF dicetak', $cocokPdf === 1, $impor['keluaran']);
$jalurPdf = $cocokPdf === 1 ? trim($pdf[1]) : '';

cek('Kartu login PDF benar-benar dibuat', $jalurPdf !== '' && is_file($jalurPdf), $jalurPdf);
cek('Kartu login PDF berisi data', $jalurPdf !== '' && filesize($jalurPdf) > 1000, $jalurPdf === '' ? '' : (string) filesize($jalurPdf));
cek(
    'Kartu login berada di writable/kredensial',
    $jalurPdf !== '' && str_starts_with($jalurPdf, $folderKredensial . DIRECTORY_SEPARATOR)
);
cek(
    'Nama kartu login memakai awalan impor',
    $jalurPdf !== '' && str_starts_with(basename($jalurPdf), 'impor-data-sekolah-')
);

if (DIRECTORY_SEPARATOR === '\\') {
    cek('Izin 0600 tidak berlaku pada Windows', true, 'NTFS');
} else {
    $izin = $jalurPdf === '' ? 0 : (fileperms($jalurPdf) & 0777);
    cek('Izin kartu login 0600', $izin === 0600, sprintf('%04o', $izin));
}

$logBocor = [];

foreach (glob($akar . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'log-*.log') ?: [] as $log) {
    if (filemtime($log) < $mulaiUji - 1) {
        continue;
    }

    if (preg_match('/[A-HJ-NP-Z]{5}[2-9]{3}/', (string) file_get_contents($log)) === 1) {
        $logBocor[] = basename($log);
    }
}

cek('Kata sandi tidak bocor ke log', $logBocor === [], implode(',', $logBocor));

cek(
    '12 guru sintetis tersimpan',
    (int) ujiImporNilai($koneksi, "SELECT COUNT(*) FROM guru WHERE nama_lengkap LIKE 'Uji %'", 0) === 12
);
cek(
    '12 akun guru dibuat',
    (int) ujiImporNilai($koneksi, "SELECT COUNT(*) FROM users WHERE username LIKE 'uji.%' AND role = 'guru'", 0) === 12
);
cek(
    'Akun baru wajib ganti sandi, email NULL, bukan demo',
    (int) ujiImporNilai(
        $koneksi,
        "SELECT COUNT(*) FROM users
         WHERE username LIKE 'uji.%' AND must_change_password = 1 AND email IS NULL
           AND is_demo = 0 AND is_active = 1",
        0
    ) === 12
);
cek(
    'Kata sandi disimpan sebagai hash',
    (int) ujiImporNilai(
        $koneksi,
        "SELECT COUNT(*) FROM users WHERE username LIKE 'uji.%' AND CHAR_LENGTH(password_hash) >= 50",
        0
    ) === 12
);

$alfa = ujiImporBaris($koneksi, "SELECT nuptk, nip, nama_lengkap FROM guru WHERE nama_lengkap LIKE 'Uji Alfa Satu%'");
$alfa = $alfa[0] ?? [];

cek('NUPTK berawalan nol tetap utuh', ($alfa['nuptk'] ?? '') === '0099990000000001', (string) ($alfa['nuptk'] ?? ''));
cek('NIP berawalan nol tetap utuh', ($alfa['nip'] ?? '') === '009999000000000101', (string) ($alfa['nip'] ?? ''));
cek('Nama dan gelar digabung', ($alfa['nama_lengkap'] ?? '') === 'Uji Alfa Satu, S.Pd', (string) ($alfa['nama_lengkap'] ?? ''));
cek(
    'Guru tanpa NUPTK disimpan NULL',
    (int) ujiImporNilai(
        $koneksi,
        "SELECT COUNT(*) FROM guru
         WHERE nama_lengkap IN ('Uji Alfa Kembar', 'Uji Beta Kembar') AND nuptk IS NULL",
        0
    ) === 2
);
cek(
    'Jabatan dari CSV tersimpan',
    ujiImporNilai($koneksi, "SELECT jabatan FROM guru WHERE nama_lengkap LIKE 'Uji Juliet Enam%'") === 'Kepala Sekolah'
);
cek(
    'Status kepegawaian tidak menambah kolom',
    ! in_array('status_kepegawaian', ujiImporKolom($koneksi, 'guru'), true)
);

$namaKelas = ujiImporNamaKelas($koneksi);
$harapanKelas = ['1', '2', '3A', '3B', '4A', '4B', '5A', '5B', '6A', '6B'];
sort($harapanKelas);

cek('Kelas 1–2 tetap dan 3A–6B terbentuk', $namaKelas === $harapanKelas, implode(',', $namaKelas));
cek(
    'Kelas 3A memakai ID lama',
    (int) ujiImporNilai($koneksi, "SELECT id FROM kelas WHERE nama = '3A'", 0) === $idKelasTiga
);
cek(
    'Sepuluh rombel memiliki wali kelas',
    (int) ujiImporNilai(
        $koneksi,
        "SELECT COUNT(*) FROM kelas
         WHERE nama IN ('1','2','3A','3B','4A','4B','5A','5B','6A','6B') AND wali_kelas_id IS NOT NULL",
        0
    ) === 10
);
cek(
    'Wali 3A adalah guru yang tepat',
    ujiImporNilai(
        $koneksi,
        "SELECT g.nama_lengkap FROM kelas k JOIN guru g ON g.id = k.wali_kelas_id WHERE k.nama = '3A'"
    ) === 'Uji Charlie Tiga'
);
cek(
    'Ruangan 3B dinormalkan',
    ujiImporNilai($koneksi, "SELECT ruangan FROM kelas WHERE nama = '3B'") === 'Ruang 3B'
);
cek(
    'Kurikulum rombel tersimpan',
    ujiImporNilai($koneksi, "SELECT kurikulum FROM kelas WHERE nama = '6B'") === 'Kurikulum Uji'
);
cek(
    'Siswa tetap terhubung setelah rename kelas',
    (int) ujiImporNilai($koneksi, "SELECT kelas_id FROM siswa WHERE nisn = 'UJI9900001'", 0) === $idKelasTiga
);
cek(
    'Kuis tetap terhubung setelah rename kelas',
    (int) ujiImporNilai($koneksi, "SELECT kelas_id FROM kuis WHERE judul = 'UJI9 Rename Kelas'", 0) === $idKelasTiga
);

$setelahImpor = ujiImporHitung($koneksi);
cek('Impor tidak menyentuh data siswa', $setelahImpor['siswa'] === $sebelumImpor['siswa']);
cek('Impor tidak menyentuh data kuis', $setelahImpor['kuis'] === $sebelumImpor['kuis']);
cek('Guru bertambah 12', $setelahImpor['guru'] === $sebelumImpor['guru'] + 12);
cek('Akun bertambah 12', $setelahImpor['users'] === $sebelumImpor['users'] + 12);
cek('Pengampu tidak berubah tanpa opsi', $setelahImpor['pengampu'] === $sebelumImpor['pengampu']);

echo PHP_EOL . '=== Impor ulang (idempoten) ===' . PHP_EOL;

$hashSebelum = ujiImporBaris($koneksi, "SELECT username, password_hash FROM users WHERE username LIKE 'uji.%' ORDER BY username");
$jumlahPdfSebelum = count(ujiImporDaftarPdf($folderKredensial));

$ulang = jalankanSpark(['data-sekolah:impor', '--ya', '--folder', 'tests/fixtures/impor-sekolah']);

cek('Impor ulang berhasil', $ulang['kode'] === 0, 'kode ' . $ulang['kode']);
cek('Impor ulang tidak membuat guru', preg_match('/Guru\s*:\s*0 dibuat, 0 diperbarui, 12 dilewati; akun baru: 0/u', $ulang['keluaran']) === 1);
cek('Impor ulang tidak membuat rombel', preg_match('/Rombel\s*:\s*0 dibuat, 0 diperbarui, 10 dilewati/u', $ulang['keluaran']) === 1);
cek('Impor ulang tidak membuat PDF baru', str_contains($ulang['keluaran'], 'Tidak ada akun guru baru'));
cek('Jumlah PDF tidak bertambah', count(ujiImporDaftarPdf($folderKredensial)) === $jumlahPdfSebelum);
cek(
    'Nama pengguna dan kata sandi tidak diganti',
    ujiImporBaris($koneksi, "SELECT username, password_hash FROM users WHERE username LIKE 'uji.%' ORDER BY username") === $hashSebelum
);
cek('Jumlah akun tetap 12', (int) ujiImporNilai($koneksi, "SELECT COUNT(*) FROM users WHERE username LIKE 'uji.%'", 0) === 12);

echo PHP_EOL . '=== Opsi --pengampu-wali ===' . PHP_EOL;

$jumlahMapel    = (int) ujiImporNilai($koneksi, 'SELECT COUNT(*) FROM mata_pelajaran', 0);
$pengampuAwal   = (int) ujiImporNilai($koneksi, 'SELECT COUNT(*) FROM pengampu', 0);

$pratinjauPengampu = jalankanSpark(['data-sekolah:impor', '--dry-run', '--pengampu-wali', '--folder', 'tests/fixtures/impor-sekolah']);

cek('Pratinjau pengampu berhasil', $pratinjauPengampu['kode'] === 0, 'kode ' . $pratinjauPengampu['kode']);
cek(
    'Pratinjau pengampu melaporkan jumlah baris',
    preg_match('/Pengampu wali:\s*' . (10 * $jumlahMapel) . ' baris baru, 0 sudah ada/u', $pratinjauPengampu['keluaran']) === 1
);
cek(
    'Pratinjau pengampu tidak menulis',
    (int) ujiImporNilai($koneksi, 'SELECT COUNT(*) FROM pengampu', 0) === $pengampuAwal
);

$pengampu = jalankanSpark(['data-sekolah:impor', '--ya', '--pengampu-wali', '--folder', 'tests/fixtures/impor-sekolah']);

cek('Impor pengampu berhasil', $pengampu['kode'] === 0, 'kode ' . $pengampu['kode']);
cek(
    'Pengampu wali bertambah sesuai mata pelajaran',
    (int) ujiImporNilai($koneksi, 'SELECT COUNT(*) FROM pengampu', 0) === $pengampuAwal + (10 * $jumlahMapel)
);
cek(
    'Pengampu hasil impor bukan demo',
    (int) ujiImporNilai(
        $koneksi,
        "SELECT COUNT(*) FROM pengampu p
         INNER JOIN guru g ON g.id = p.guru_id
         WHERE g.nama_lengkap LIKE 'Uji %' AND p.is_demo = 0",
        0
    ) === 10 * $jumlahMapel
);
cek(
    'Wali menjadi pengampu kelasnya',
    (int) ujiImporNilai(
        $koneksi,
        "SELECT COUNT(*) FROM pengampu p
         INNER JOIN kelas k ON k.id = p.kelas_id AND k.wali_kelas_id = p.guru_id
         WHERE k.nama IN ('1','2','3A','3B','4A','4B','5A','5B','6A','6B')",
        0
    ) === 10 * $jumlahMapel
);

$pengampuUlang = jalankanSpark(['data-sekolah:impor', '--ya', '--pengampu-wali', '--folder', 'tests/fixtures/impor-sekolah']);

cek('Impor pengampu ulang berhasil', $pengampuUlang['kode'] === 0);
cek(
    'Pengampu ulang tidak menambah baris',
    preg_match('/Pengampu wali:\s*0 ditambahkan, ' . (10 * $jumlahMapel) . ' sudah ada/u', $pengampuUlang['keluaran']) === 1
);
cek(
    'Jumlah pengampu tetap',
    (int) ujiImporNilai($koneksi, 'SELECT COUNT(*) FROM pengampu', 0) === $pengampuAwal + (10 * $jumlahMapel)
);

echo PHP_EOL . '=== Impor terpisah dan rollback ===' . PHP_EOL;

bersihkanImporUji($koneksi, $akar);

cek('Pembersihan mengembalikan kelas 1–6', ujiImporNamaKelas($koneksi) === ['1', '2', '3', '4', '5', '6']);
cek('Pembersihan menghapus guru/akun uji', (int) ujiImporNilai($koneksi, "SELECT COUNT(*) FROM guru WHERE nama_lengkap LIKE 'Uji %'", 0) === 0);

$folderGuru = ujiImporFolderSementara($akar);
$folderSementara[] = $folderGuru;
file_put_contents(
    $folderGuru . DIRECTORY_SEPARATOR . 'guru.csv',
    $judulGuru . PHP_EOL
    . '1,Uji Alfa Satu,S.Pd,P,0099990000000001,009999000000000101,PPPK Paruh Waktu,Guru Kelas,Kelas 1' . PHP_EOL
);

$hanyaGuru = jalankanSpark(['data-sekolah:impor', '--ya', '--guru', '--folder', $folderGuru]);

cek('--guru tidak memerlukan rombel.csv', $hanyaGuru['kode'] === 0, 'kode ' . $hanyaGuru['kode'] . ' | ' . substr($hanyaGuru['keluaran'], -300));
cek('--guru membuat satu akun', (int) ujiImporNilai($koneksi, "SELECT COUNT(*) FROM users WHERE username = 'uji.satu'", 0) === 1);
cek('--guru tidak mengubah kelas', ujiImporNamaKelas($koneksi) === ['1', '2', '3', '4', '5', '6']);

bersihkanImporUji($koneksi, $akar);

$folderRombel = ujiImporFolderSementara($akar);
$folderSementara[] = $folderRombel;
copy($folderFixture . DIRECTORY_SEPARATOR . 'rombel.csv', $folderRombel . DIRECTORY_SEPARATOR . 'rombel.csv');

$hanyaRombel = jalankanSpark(['data-sekolah:impor', '--ya', '--rombel', '--folder', $folderRombel]);

cek('--rombel tidak memerlukan guru.csv', $hanyaRombel['kode'] === 0, 'kode ' . $hanyaRombel['kode'] . ' | ' . substr($hanyaRombel['keluaran'], -300));
cek(
    '--rombel tetap menormalkan nama kelas',
    in_array('3A', ujiImporNamaKelas($koneksi), true) && in_array('6B', ujiImporNamaKelas($koneksi), true)
);
cek('--rombel tidak membuat akun', (int) ujiImporNilai($koneksi, "SELECT COUNT(*) FROM users WHERE username LIKE 'uji.%'", 0) === 0);
cek('--rombel memperingatkan wali tidak ditemukan', str_contains($hanyaRombel['keluaran'], 'TIDAK DITEMUKAN'));

bersihkanImporUji($koneksi, $akar);

// Rollback: NIP sudah dipakai guru non-demo lain sehingga penyimpanan gagal.
$folderRollback = ujiImporFolderSementara($akar);
$folderSementara[] = $folderRollback;
$nipBentrok = (string) ujiImporNilai($koneksi, 'SELECT nip FROM guru WHERE is_demo = 0 AND nip IS NOT NULL ORDER BY id LIMIT 1', '');
file_put_contents(
    $folderRollback . DIRECTORY_SEPARATOR . 'guru.csv',
    $judulGuru . PHP_EOL
    . '1,Uji Transaksi Gagal,,L,,' . $nipBentrok . ',GTY/PTY,Guru Kelas,' . PHP_EOL
);

$sebelumRollback = ujiImporHitung($koneksi);
$jumlahPdfRollback = count(ujiImporDaftarPdf($folderKredensial));
$rollback = jalankanSpark(['data-sekolah:impor', '--ya', '--guru', '--folder', $folderRollback]);

cek('Impor gagal dilaporkan', $rollback['kode'] !== 0, 'kode ' . $rollback['kode']);
cek('Pesan rollback jelas', str_contains($rollback['keluaran'], 'rollback'));
cek('Tidak ada guru tersisa setelah rollback', (int) ujiImporNilai($koneksi, "SELECT COUNT(*) FROM guru WHERE nama_lengkap = 'Uji Transaksi Gagal'", 0) === 0);
cek('Tidak ada akun tersisa setelah rollback', (int) ujiImporNilai($koneksi, "SELECT COUNT(*) FROM users WHERE username LIKE 'uji.%'", 0) === 0);
cek('Jumlah data tidak berubah setelah rollback', ujiImporHitung($koneksi) === $sebelumRollback);
cek('PDF tidak dibuat saat rollback', count(ujiImporDaftarPdf($folderKredensial)) === $jumlahPdfRollback);

echo PHP_EOL . '=== Validasi masukan dan folder ===' . PHP_EOL;

$folderHilang = jalankanSpark(['data-sekolah:impor', '--dry-run', '--folder', 'tests/fixtures/folder-tidak-ada']);

cek('Folder hilang ditolak', $folderHilang['kode'] !== 0);
cek('Pesan folder hilang jelas', str_contains($folderHilang['keluaran'], 'Folder CSV tidak ditemukan'));
cek('Folder hilang tidak menulis', ujiImporHitung($koneksi) === $sebelumRollback);

$folderKurang = ujiImporFolderSementara($akar);
$folderSementara[] = $folderKurang;
file_put_contents($folderKurang . DIRECTORY_SEPARATOR . 'guru.csv', $judulGuru . PHP_EOL . '1,Uji Satu,,L,,,,,' . PHP_EOL);

$kurang = jalankanSpark(['data-sekolah:impor', '--dry-run', '--folder', $folderKurang]);
cek('Berkas rombel.csv wajib bila impor rombel', $kurang['kode'] !== 0);
cek('Pesan rombel.csv hilang jelas', str_contains($kurang['keluaran'], 'Berkas rombel.csv tidak ditemukan'));

$folderDuplikat = ujiImporFolderSementara($akar);
$folderSementara[] = $folderDuplikat;
file_put_contents(
    $folderDuplikat . DIRECTORY_SEPARATOR . 'guru.csv',
    $judulGuru . PHP_EOL
    . '1,Uji Satu,,L,0099990000000099,,,, ' . PHP_EOL
    . '2,Uji Dua,,L,0099990000000099,,,,' . PHP_EOL
);

$pesanDuplikat = '';

try {
    (new ImporDataSekolahService())->susun(true, false, false, $folderDuplikat);
} catch (Throwable $e) {
    $pesanDuplikat = $e->getMessage();
}

cek('NUPTK ganda ditolak', str_contains($pesanDuplikat, 'kunci guru ganda (NUPTK)'), $pesanDuplikat);

$folderGender = ujiImporFolderSementara($akar);
$folderSementara[] = $folderGender;
file_put_contents($folderGender . DIRECTORY_SEPARATOR . 'guru.csv', $judulGuru . PHP_EOL . '1,Uji Salah,,X,,,,Guru Kelas,' . PHP_EOL);

$pesanGender = '';

try {
    (new ImporDataSekolahService())->susun(true, false, false, $folderGender);
} catch (Throwable $e) {
    $pesanGender = $e->getMessage();
}

cek('Jenis kelamin selain L/P ditolak', str_contains($pesanGender, 'jenis_kelamin harus L atau P'), $pesanGender);

$folderFormatBaru = ujiImporFolderSementara($akar);
$folderSementara[] = $folderFormatBaru;
file_put_contents(
    $folderFormatBaru . DIRECTORY_SEPARATOR . 'guru.csv',
    'nip,nama_lengkap,jenis_kelamin,tmp_lahir,tgl_lahir,alamat,no_hp,email,foto' . PHP_EOL
    . '009999000000000999,Uji Format Baru,P,Kota Uji,31-12-1990,Jalan Uji No. 1,081234567890,uji.format.baru@contoh.sch.id,' . PHP_EOL
);

$rencanaFormatBaru = (new ImporDataSekolahService())->susun(true, false, false, $folderFormatBaru);
$dataFormatBaru    = $rencanaFormatBaru['guru'][0]['data'] ?? [];

cek('Format berkas guru alternatif diterima tanpa kolom Dapodik', count($rencanaFormatBaru['guru']) === 1);
cek('tmp_lahir dipetakan ke tempat_lahir', ($dataFormatBaru['tempat_lahir'] ?? '') === 'Kota Uji');
cek('tgl_lahir DD-MM-YYYY dinormalkan ke YYYY-MM-DD', ($dataFormatBaru['tanggal_lahir'] ?? '') === '1990-12-31');
cek(
    'alamat/no_hp/email ikut terpetakan',
    ($dataFormatBaru['alamat'] ?? '') === 'Jalan Uji No. 1'
    && ($dataFormatBaru['no_hp'] ?? '') === '081234567890'
    && ($dataFormatBaru['email'] ?? '') === 'uji.format.baru@contoh.sch.id'
);

$folderTanggalSalah = ujiImporFolderSementara($akar);
$folderSementara[] = $folderTanggalSalah;
file_put_contents(
    $folderTanggalSalah . DIRECTORY_SEPARATOR . 'guru.csv',
    'nip,nama_lengkap,jenis_kelamin,tmp_lahir,tgl_lahir,alamat,no_hp,email,foto' . PHP_EOL
    . '009999000000000998,Uji Tanggal Salah,L,Kota Uji,1990-02-31,,,,' . PHP_EOL
);

$pesanTanggal = '';

try {
    (new ImporDataSekolahService())->susun(true, false, false, $folderTanggalSalah);
} catch (Throwable $e) {
    $pesanTanggal = $e->getMessage();
}

cek('Tanggal lahir tidak valid ditolak', str_contains($pesanTanggal, 'tgl_lahir tidak valid'), $pesanTanggal);

echo PHP_EOL . '=== Berkas sumber tidak ikut repositori/deploy ===' . PHP_EOL;

$gitignore   = (string) file_get_contents($akar . DIRECTORY_SEPARATOR . '.gitignore');
$deployignore = (string) file_get_contents($akar . DIRECTORY_SEPARATOR . '.deployignore');

cek('CSV impor diabaikan git', str_contains($gitignore, '/writable/import/*'));
cek('Penjaga folder impor tetap dilacak git', str_contains($gitignore, '!/writable/import/index.html'));
cek('CSV impor tidak ikut deploy', str_contains($deployignore, '/writable/import/*'));
cek('Penjaga folder impor ikut deploy', str_contains($deployignore, '!/writable/import/index.html'));
cek(
    'Berkas penjaga writable/import ada',
    is_file($akar . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'import' . DIRECTORY_SEPARATOR . 'index.html')
);

echo PHP_EOL . '=== Migrasi 038/039 turun dan naik ===' . PHP_EOL;

bersihkanImporUji($koneksi, $akar);

require_once $akar . '/app/Database/Migrations/2026-01-07-000038_Tambah_Wali_Kelas_Ruangan_Kurikulum_Ke_Kelas.php';
require_once $akar . '/app/Database/Migrations/2026-01-07-000039_Tambah_Jabatan_Dan_Unik_Nuptk_Ke_Guru.php';

$forge  = \Config\Database::forge();
$migrasi38 = new TambahWaliKelasRuanganKurikulumKeKelas($forge);
$migrasi39 = new TambahJabatanDanUnikNuptkKeGuru($forge);

$kolomKelas = static fn (): array => ujiImporKolom($koneksi, 'kelas');
$kolomGuru  = static fn (): array => ujiImporKolom($koneksi, 'guru');
$indeksNuptk = static fn (): int => (int) ujiImporNilai(
    $koneksi,
    "SELECT COUNT(*) FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'guru' AND INDEX_NAME = 'guru_nuptk_unique'",
    0
);

$turun38 = false;
$turun39 = false;

try {
    $migrasi38->down();
    $turun38 = true;
    $migrasi39->down();
    $turun39 = true;

    cek(
        'down 038 menghapus kolom rombel',
        ! in_array('wali_kelas_id', $kolomKelas(), true)
            && ! in_array('ruangan', $kolomKelas(), true)
            && ! in_array('kurikulum', $kolomKelas(), true)
    );
    cek(
        'down 039 menghapus jabatan dan indeks unik',
        ! in_array('jabatan', $kolomGuru(), true) && $indeksNuptk() === 0
    );

    $koneksi->query(
        "INSERT INTO guru (nama_lengkap, jenis_kelamin, nuptk, is_demo)
         VALUES ('Uji Migrasi Kosong Satu', 'L', '', 0), ('Uji Migrasi Kosong Dua', 'P', '', 0)"
    );

    $migrasi39->up();
    $turun39 = false;

    cek(
        'up 039 menormalkan NUPTK kosong menjadi NULL',
        (int) ujiImporNilai(
            $koneksi,
            "SELECT COUNT(*) FROM guru
             WHERE nama_lengkap LIKE 'Uji Migrasi Kosong%' AND nuptk IS NULL",
            0
        ) === 2
    );
    cek('up 039 memasang indeks unik NUPTK', $indeksNuptk() > 0);

    $koneksi->query(
        "INSERT INTO guru (nama_lengkap, jenis_kelamin, nuptk, is_demo)
         VALUES ('Uji Migrasi Kosong Tiga', 'L', NULL, 0)"
    );

    cek(
        'Indeks unik NUPTK menerima banyak NULL',
        (int) ujiImporNilai(
            $koneksi,
            "SELECT COUNT(*) FROM guru
             WHERE nama_lengkap LIKE 'Uji Migrasi Kosong%' AND nuptk IS NULL",
            0
        ) === 3
    );

    $migrasi38->up();
    $turun38 = false;

    cek(
        'up 038 menambah kolom rombel',
        in_array('wali_kelas_id', $kolomKelas(), true)
            && in_array('ruangan', $kolomKelas(), true)
            && in_array('kurikulum', $kolomKelas(), true)
    );
    cek(
        'up 038 memasang foreign key wali kelas',
        (int) ujiImporNilai(
            $koneksi,
            "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'kelas'
               AND CONSTRAINT_TYPE = 'FOREIGN KEY' AND CONSTRAINT_NAME = 'kelas_wali_kelas_id_foreign'",
            0
        ) === 1
    );
} finally {
    // Pastikan skema selalu kembali ke keadaan semula, termasuk bila ada
    // pemeriksaan yang gagal di tengah jalan.
    if ($turun39) {
        try {
            $migrasi39->up();
        } catch (Throwable $e) {
            echo '[PERINGATAN] gagal memulihkan migrasi 039: ' . $e->getMessage() . PHP_EOL;
        }
    }

    if ($turun38) {
        try {
            $migrasi38->up();
        } catch (Throwable $e) {
            echo '[PERINGATAN] gagal memulihkan migrasi 038: ' . $e->getMessage() . PHP_EOL;
        }
    }

    $koneksi->query("DELETE FROM guru WHERE nama_lengkap LIKE 'Uji Migrasi Kosong%'");
}

cek(
    'Skema akhir sama dengan awal',
    in_array('wali_kelas_id', $kolomKelas(), true)
        && in_array('jabatan', $kolomGuru(), true)
        && $indeksNuptk() > 0
);

// Bersihkan seluruh sisa uji dan berkas sementara.
bersihkanImporUji($koneksi, $akar);

foreach ($folderSementara as $folder) {
    ujiImporHapusFolder($folder);
}

$pdfSisa = array_diff(ujiImporDaftarPdf($folderKredensial), $berkasPdfAwal);

foreach ($pdfSisa as $berkas) {
    @unlink($berkas);
}

$koneksi->close();

echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal === 0 ? 0 : 1);
