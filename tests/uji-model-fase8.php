<?php
/**
 * Uji model dan service Fase 8 (Modul H & I — dasbor akhir, pengaturan,
 * dan pencadangan basis data).
 *
 * Menguji:
 * 1. Ringkasan, grafik aktivitas, distribusi nilai, komposisi pengguna,
 *    ringkasan kelayakan, aktivitas terbaru, dan informasi sistem dasbor.
 * 2. Pembuatan, pendaftaran, pengunduhan (lokasi berkas), dan penghapusan
 *    cadangan basis data, termasuk penolakan path traversal.
 * 3. Aturan nilai dan kebijakan paksa ganti kata sandi pada model pengaturan.
 * 4. Penentuan kategori kelayakan dan urutan kategori.
 * 5. Akses akun siswa berdasarkan tingkat kelas (hanya kelas 5 dan 6;
 *    akun demo dikecualikan).
 *
 * Pemakaian:
 *     php tests/uji-model-fase8.php
 */

require __DIR__ . '/lib/bootstrap-ci.php';

use App\Models\KategoriKelayakanModel;
use App\Models\PengaturanModel;
use App\Services\AksesSiswaKelasService;
use App\Services\BackupService;
use App\Services\DasborService;

$jumlahCek   = 0;
$jumlahGagal = 0;

/**
 * Mencatat hasil pemeriksaan.
 */
function cek(string $nama, bool $kondisi, string $keterangan = ''): void
{
    global $jumlahCek, $jumlahGagal;

    $jumlahCek++;

    if ($kondisi) {
        echo '[OK  ] ' . $nama . PHP_EOL;

        return;
    }

    $jumlahGagal++;

    echo '[GAGAL] ' . $nama . ($keterangan === '' ? '' : ' — ' . $keterangan) . PHP_EOL;
}

$db = db_connect();

/**
 * Membersihkan seluruh data uji Fase 8 (kategori dan cadangan).
 */
function bersihkanUjiFase8($db): void
{
    $db->table('kategori_kelayakan')->like('nama', 'UJI8', 'after')->delete();

    $daftar = $db->table('db_backup')->select('id, path')->like('nama_file', 'uji8-', 'after')->get()->getResultArray();

    foreach ($daftar as $baris) {
        $berkas = WRITEPATH . BackupService::FOLDER . DIRECTORY_SEPARATOR . basename((string) $baris['path']);

        if (is_file($berkas)) {
            @unlink($berkas);
        }
    }

    $db->table('db_backup')->like('nama_file', 'uji8-', 'after')->delete();
}

bersihkanUjiFase8($db);

$dasbor = new DasborService();

// -------------------------------------------------------------------------
// 1. Dasbor (Modul H)
// -------------------------------------------------------------------------
$ringkasan = $dasbor->ringkasan();

$kunciWajib = [
    'totalSiswa', 'totalGuru', 'totalMapel', 'totalKelas', 'totalAkun',
    'totalMateri', 'materiTerbit', 'totalKuis', 'kuisTerbit', 'totalSoal',
    'totalPercobaan', 'percobaanFinal', 'totalAktivitas', 'totalAngket',
    'totalResponden', 'totalBackup', 'rataNilai', 'nilaiTertinggi',
];

$lengkap = true;

foreach ($kunciWajib as $kunci) {
    if (! array_key_exists($kunci, $ringkasan)) {
        $lengkap = false;
        break;
    }
}

cek('Ringkasan dasbor memuat seluruh kunci utama', $lengkap);
cek('Jumlah siswa pada ringkasan sesuai tabel', $ringkasan['totalSiswa'] === $db->table('siswa')->countAllResults());
cek('Jumlah akun pada ringkasan sesuai tabel', $ringkasan['totalAkun'] === $db->table('users')->countAllResults());
cek('Materi terbit tidak melebihi total materi', $ringkasan['materiTerbit'] <= $ringkasan['totalMateri']);
cek('Kuis terbit tidak melebihi total kuis', $ringkasan['kuisTerbit'] <= $ringkasan['totalKuis']);
cek('Percobaan final tidak melebihi total percobaan', $ringkasan['percobaanFinal'] <= $ringkasan['totalPercobaan']);
cek('Rata-rata nilai berada pada rentang 0–100', $ringkasan['rataNilai'] >= 0 && $ringkasan['rataNilai'] <= 100);
cek('Nilai tertinggi berada pada rentang 0–100', $ringkasan['nilaiTertinggi'] >= 0 && $ringkasan['nilaiTertinggi'] <= 100);

$aktivitas = $dasbor->aktivitasHarian(14);

cek('Grafik aktivitas memiliki 14 label', count($aktivitas['labels']) === 14);
cek('Grafik aktivitas memiliki 14 nilai', count($aktivitas['values']) === 14);
cek('Total aktivitas sama dengan jumlah nilai harian', $aktivitas['total'] === array_sum($aktivitas['values']));
cek('Label aktivitas berformat tanggal', preg_match('/^\d{2}\/\d{2}$/', $aktivitas['labels'][0]) === 1);

$distribusi = $dasbor->distribusiNilai();

cek('Distribusi nilai memiliki lima rentang', count($distribusi['labels']) === 5 && count($distribusi['values']) === 5);
cek('Total distribusi sama dengan percobaan final', $distribusi['total'] === $ringkasan['percobaanFinal']);
cek('Seluruh nilai distribusi berupa bilangan bulat', array_sum($distribusi['values']) === array_sum(array_map('intval', $distribusi['values'])));

$komposisi = $dasbor->komposisiPengguna();

cek('Komposisi pengguna memuat empat peran', count($komposisi['labels']) === 4);
cek('Total komposisi pengguna sama dengan total akun', $komposisi['total'] === $ringkasan['totalAkun']);

$kelayakan = $dasbor->kelayakanRingkas(6);

cek('Jumlah label kelayakan sama dengan jumlah nilai', count($kelayakan['labels']) === count($kelayakan['values']));
cek('Jumlah butir kelayakan tidak melebihi batas', count($kelayakan['items']) <= 6);

$persentaseSah = true;

foreach ($kelayakan['items'] as $item) {
    if ($item['persentase'] < 0 || $item['persentase'] > 100 || $item['jumlah_responden'] <= 0) {
        $persentaseSah = false;
    }
}

cek('Persentase kelayakan berada pada rentang 0–100', $persentaseSah);

$terbaru = $dasbor->aktivitasTerbaru(5);

cek('Aktivitas terbaru tidak melebihi batas', count($terbaru) <= 5);

$adaLabel = true;

foreach ($terbaru as $item) {
    if (($item['label_jenis'] ?? '') === '') {
        $adaLabel = false;
    }
}

cek('Setiap aktivitas terbaru memiliki label jenis', $adaLabel);

$sistem = $dasbor->informasiSistem();

cek('Informasi sistem memuat versi CodeIgniter', ($sistem['versiCi'] ?? '') !== '');
cek('Informasi sistem memuat versi PHP', ($sistem['versiPhp'] ?? '') === PHP_VERSION);
cek('Informasi sistem memuat nama basis data', ($sistem['namaDb'] ?? '') !== '' && $sistem['namaDb'] !== '-');
cek('Informasi sistem menghitung jumlah tabel', ($sistem['jumlahTabel'] ?? 0) > 0);
cek('Folder writable dapat ditulis', ($sistem['writable'] ?? false) === true);

// -------------------------------------------------------------------------
// 2. Pencadangan basis data (Modul I)
// -------------------------------------------------------------------------
$backup = new BackupService();

$dump = $backup->dumpSql();

cek('Dump SQL memuat kepala berkas aplikasi', str_contains($dump, '-- E-Belajar SDK Bombo'));
cek('Dump SQL mematikan pemeriksaan foreign key', str_contains($dump, 'SET FOREIGN_KEY_CHECKS = 0'));
cek('Dump SQL memuat perintah CREATE TABLE', str_contains($dump, 'CREATE TABLE'));
cek('Dump SQL memuat perintah INSERT', str_contains($dump, 'INSERT INTO'));
cek('Dump SQL memuat tabel pengaturan', str_contains($dump, '`pengaturan`'));
cek('Dump SQL ditutup dengan COMMIT', str_contains($dump, 'COMMIT;'));

$hasilBuat = $backup->buat(null, 'uji8-model');

cek('Cadangan berhasil dibuat', $hasilBuat['berhasil'] === true, $hasilBuat['pesan']);
cek('Hasil pembuatan memuat data cadangan', is_array($hasilBuat['backup'] ?? null));

$idBackup = (int) ($hasilBuat['backup']['id'] ?? 0);
$namaBackup = (string) ($hasilBuat['backup']['nama_file'] ?? '');

cek('Nama berkas cadangan memakai awalan uji', str_starts_with($namaBackup, 'uji8-model-'));
cek('Nama berkas cadangan berakhiran .sql', str_ends_with($namaBackup, '.sql'));
cek('Ukuran cadangan lebih dari nol', (int) ($hasilBuat['backup']['ukuran'] ?? 0) > 0);
cek('Path cadangan berada di folder cadangan', str_starts_with((string) ($hasilBuat['backup']['path'] ?? ''), BackupService::AWALAN_PATH));

$lokasi = $backup->lokasi($hasilBuat['backup'] ?? []);

cek('Berkas cadangan tersedia di disk', $lokasi !== null && is_file($lokasi));

if ($lokasi !== null) {
    $isiBerkas = (string) file_get_contents($lokasi);

    cek('Isi berkas cadangan sama dengan dump SQL', $isiBerkas === $dump);
}

$daftarBackup = $backup->daftar();
$adaDiDaftar  = false;

foreach ($daftarBackup as $item) {
    if ((int) $item['id'] === $idBackup) {
        $adaDiDaftar = true;
        cek('Cadangan baru tercatat pada daftar', true);
        cek('Daftar menandai berkas tersedia', ! empty($item['ada_berkas']));
        cek('Daftar memuat ukuran terformat', ($item['ukuran_format'] ?? '') !== '');
    }
}

cek('Cadangan baru ditemukan pada daftar', $adaDiDaftar);

$totalUkuran = 0;

foreach ($daftarBackup as $item) {
    $totalUkuran += (int) $item['ukuran'];
}

cek('Total ukuran cadangan sesuai jumlah daftar', $backup->totalUkuran() === $totalUkuran);

$lokasiTerlarang = $backup->lokasi([
    'path'      => 'writable/backups/../../berbahaya.sql',
    'nama_file' => 'berbahaya.sql',
]);

cek('Path traversal di luar folder cadangan ditolak', $lokasiTerlarang === null);

$lokasiDiLuar = $backup->lokasi([
    'path'      => 'public/berkas.sql',
    'nama_file' => 'berkas.sql',
]);

cek('Path di luar writable/backups ditolak', $lokasiDiLuar === null);

$hasilHapus = $backup->hapus($idBackup);

cek('Cadangan berhasil dihapus', $hasilHapus['berhasil'] === true, $hasilHapus['pesan']);
cek('Berkas cadangan hilang dari disk', $lokasi === null || ! is_file($lokasi));
cek('Catatan cadangan hilang dari basis data', $db->table('db_backup')->where('id', $idBackup)->countAllResults() === 0);

$hasilHapusLagi = $backup->hapus($idBackup);

cek('Penghapusan cadangan yang tidak ada ditolak', $hasilHapusLagi['berhasil'] === false);

// -------------------------------------------------------------------------
// 3. Pengaturan (Modul I)
// -------------------------------------------------------------------------
$pengaturan = new PengaturanModel();
$baris      = $pengaturan->aktif();

cek('Baris pengaturan utama tersedia', is_array($baris));
cek('Nama sekolah terisi', trim((string) ($baris['nama_sekolah'] ?? '')) !== '');

$aturan = $pengaturan->aturanNilai();

cek('Aturan nilai pre-test valid', in_array($aturan['pre'], ['pertama', 'tertinggi'], true));
cek('Aturan nilai post-test valid', in_array($aturan['post'], ['pertama', 'tertinggi'], true));
cek('Peran tidak dikenal tidak diwajibkan ganti sandi', $pengaturan->wajibGantiSandi('tidak-ada') === false);
cek('Perubahan peran tidak dikenal ditolak', $pengaturan->setWajibGantiSandi('tidak-ada', true) === false);

// -------------------------------------------------------------------------
// 4. Kategori kelayakan
// -------------------------------------------------------------------------
$kategori = new KategoriKelayakanModel();

$kategori->insert([
    'nama'           => 'UJI8 Sangat Layak',
    'min_persentase' => 86,
    'max_persentase' => 100,
    'keterangan'     => 'Kategori uji Fase 8.',
]);

$kategori->insert([
    'nama'           => 'UJI8 Cukup Layak',
    'min_persentase' => 62,
    'max_persentase' => 69.99,
    'keterangan'     => 'Kategori uji Fase 8.',
]);

$ditemukan = $kategori->tentukanKategori(90);

cek('Kategori untuk persentase 90 ditemukan', is_array($ditemukan));
cek('Kategori dengan batas bawah tertinggi dipilih', ($ditemukan['nama'] ?? '') === 'UJI8 Sangat Layak');

$ditemukanBawah = $kategori->tentukanKategori(65);

cek('Kategori untuk persentase 65 ditemukan', is_array($ditemukanBawah));
cek('Kategori tengah dipilih sesuai rentang', ($ditemukanBawah['nama'] ?? '') === 'UJI8 Cukup Layak');

$semua = $kategori->semuaUrutan();
$urutBenar = true;
$sebelumnya = null;

foreach ($semua as $item) {
    if ($sebelumnya !== null && (float) $item['min_persentase'] > $sebelumnya) {
        $urutBenar = false;
    }

    $sebelumnya = (float) $item['min_persentase'];
}

cek('Kategori terurut dari batas bawah tertinggi', $urutBenar);

$aturanKategori = $kategori->rules();

cek('Aturan kategori mewajibkan nama', str_contains($aturanKategori['nama'], 'required'));
cek('Aturan kategori membatasi persentase 0–100', str_contains($aturanKategori['min_persentase'], 'less_than_equal_to[100]'));

// -------------------------------------------------------------------------
// 5. Akses akun siswa berdasarkan tingkat kelas
// -------------------------------------------------------------------------
$aksesKelas = new AksesSiswaKelasService();

cek('parseTingkat membaca Kelas 5', AksesSiswaKelasService::parseTingkat('Kelas 5') === 5);
cek('parseTingkat membaca 6B', AksesSiswaKelasService::parseTingkat('6B') === 6);
cek('parseTingkat menolak teks tanpa angka', AksesSiswaKelasService::parseTingkat('satu') === null);

$db->table('siswa')->whereIn('nisn', ['0099999201', '0099999204', '0099999205'])->delete();
$db->table('users')->whereIn('username', ['uji8.kelas5', 'uji8.kelas4', 'uji8.demo1', 'uji8.yatim'])->delete();
$db->table('kelas')->whereIn('nama', ['UJI8-5A', 'UJI8-4'])->delete();

$db->table('kelas')->insert(['nama' => 'UJI8-5A', 'tingkat' => 'Kelas 5', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
$kelasLimaId = (int) $db->insertID();
$db->table('kelas')->insert(['nama' => 'UJI8-4', 'tingkat' => 'Kelas 4', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
$kelasEmpatId = (int) $db->insertID();

$kasusAkses = [
    ['uji8.kelas5', $kelasLimaId, 0, true, 'Siswa kelas 5 boleh mengakses aplikasi'],
    ['uji8.kelas4', $kelasEmpatId, 0, false, 'Siswa kelas 4 ditolak mengakses aplikasi'],
    ['uji8.demo1', $kelasEmpatId, 1, true, 'Akun siswa demo dikecualikan dari batasan kelas'],
];
$idPenggunaUji = [];

foreach ($kasusAkses as [$usernameUji, $kelasUjiId, $isDemoUji, $harapUji, $namaUji]) {
    $db->table('users')->insert([
        'username'             => $usernameUji,
        'password_hash'        => password_hash('uji12345', PASSWORD_DEFAULT),
        'nama_lengkap'         => 'Siswa Uji Akses',
        'role'                 => 'siswa',
        'is_active'            => 1,
        'is_demo'              => $isDemoUji,
        'must_change_password' => 0,
        'created_at'           => date('Y-m-d H:i:s'),
        'updated_at'           => date('Y-m-d H:i:s'),
    ]);
    $idPenggunaUji[] = (int) $db->insertID();
    $db->table('siswa')->insert([
        'user_id'       => $idPenggunaUji[array_key_last($idPenggunaUji)],
        'nisn'          => '00999992' . ($kelasUjiId === $kelasLimaId ? '05' : ($isDemoUji === 1 ? '01' : '04')),
        'nama_lengkap'  => 'Siswa Uji Akses',
        'kelas_id'      => $kelasUjiId,
        'jenis_kelamin' => 'L',
        'created_at'    => date('Y-m-d H:i:s'),
        'updated_at'    => date('Y-m-d H:i:s'),
    ]);

    cek($namaUji, $aksesKelas->bolehAkses($idPenggunaUji[array_key_last($idPenggunaUji)]) === $harapUji);
}

$db->table('users')->insert([
    'username'             => 'uji8.yatim',
    'password_hash'        => password_hash('uji12345', PASSWORD_DEFAULT),
    'nama_lengkap'         => 'Siswa Uji Tanpa Master',
    'role'                 => 'siswa',
    'is_active'            => 1,
    'is_demo'              => 0,
    'must_change_password' => 0,
    'created_at'           => date('Y-m-d H:i:s'),
    'updated_at'           => date('Y-m-d H:i:s'),
]);
$idPenggunaUji[] = (int) $db->insertID();

cek('Akun siswa tanpa data master ditolak', $aksesKelas->bolehAkses($idPenggunaUji[array_key_last($idPenggunaUji)]) === false);

cek('uraiTingkatKelas menyaring duplikat dan nilai di luar 1-6', \App\Models\PengaturanModel::uraiTingkatKelas('6,5,5,9,x') === [5, 6]);
cek('uraiTingkatKelas membaca larik centang', \App\Models\PengaturanModel::uraiTingkatKelas(['3', '1', '3']) === [1, 3]);
cek('uraiTingkatKelas kosong menghasilkan daftar kosong', \App\Models\PengaturanModel::uraiTingkatKelas('') === []);

$pengaturanUji = new PengaturanModel();
cek('Tingkat izin bawaan adalah kelas 5 dan 6', $pengaturanUji->tingkatKelasSiswaIzin() === [5, 6]);

if (in_array('tingkat_kelas_akses_siswa', $db->getFieldNames('pengaturan'), true)) {
    $pengaturanAsli = $db->table('pengaturan')->where('id', 1)->get()->getRowArray();

    $db->table('pengaturan')->where('id', 1)->update(['batasi_akses_siswa_kelas' => 1, 'tingkat_kelas_akses_siswa' => '4']);
    cek('Dinamis: siswa kelas 4 boleh masuk bila tingkat izin diubah ke 4', $aksesKelas->bolehAkses($idPenggunaUji[1]) === true);
    cek('Dinamis: siswa kelas 5 ditolak bila tingkat izin hanya 4', $aksesKelas->bolehAkses($idPenggunaUji[0]) === false);
    cek('Pesan penolakan mengikuti tingkat izin dinamis', str_contains($aksesKelas->pesanDitolak(), 'kelas 4'));

    $db->table('pengaturan')->where('id', 1)->update(['batasi_akses_siswa_kelas' => 0]);
    cek('Dinamis: semua siswa boleh masuk bila batasan dinonaktifkan', $aksesKelas->bolehAkses($idPenggunaUji[1]) === true);

    $db->table('pengaturan')->where('id', 1)->update([
        'batasi_akses_siswa_kelas'  => (int) ($pengaturanAsli['batasi_akses_siswa_kelas'] ?? 1),
        'tingkat_kelas_akses_siswa' => (string) ($pengaturanAsli['tingkat_kelas_akses_siswa'] ?? '5,6'),
    ]);
}

$db->table('siswa')->whereIn('nisn', ['0099999201', '0099999204', '0099999205'])->delete();
$db->table('users')->whereIn('id', $idPenggunaUji)->delete();
$db->table('kelas')->whereIn('id', [$kelasLimaId, $kelasEmpatId])->delete();

cek(
    'Data uji akses kelas bersih setelah pengujian',
    $db->table('users')->whereIn('username', ['uji8.kelas5', 'uji8.kelas4', 'uji8.demo1', 'uji8.yatim'])->countAllResults() === 0
);

bersihkanUjiFase8($db);

cek('Data uji Fase 8 bersih setelah pengujian', $db->table('kategori_kelayakan')->like('nama', 'UJI8', 'after')->countAllResults() === 0);

echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal === 0 ? 0 : 1);
