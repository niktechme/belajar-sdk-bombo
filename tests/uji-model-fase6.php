<?php
/**
 * Uji model dan service Fase 6 (Modul F — efektivitas belajar).
 *
 * Menguji:
 * 1. Rumus N-Gain dan pengelompokan kategori (Tinggi/Sedang/Rendah).
 * 2. Pemilihan nilai pre-test/post-test sesuai pengaturan.
 * 3. Pencarian pasangan post-test -> pre-test (eksplisit dan otomatis).
 * 4. Rekap per siswa: nilai, N-Gain, kategori, KKM, dan ketuntasan.
 * 5. Ringkasan rata-rata, distribusi kategori, dan persentase ketuntasan.
 * 6. Pembatasan data berdasarkan guru.
 *
 * Pemakaian:
 *     php tests/uji-model-fase6.php
 */

require __DIR__ . '/lib/bootstrap-ci.php';

use App\Models\KuisModel;
use App\Models\MapelKktpModel;
use App\Models\PengaturanModel;
use App\Services\EfektivitasService;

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

$db      = db_connect();
$service = new EfektivitasService();
$kuis    = new KuisModel();

$penanda = 'UJI FASE 6 ' . strtoupper(substr(md5((string) microtime(true)), 0, 8));

/**
 * Membersihkan data uji Fase 6.
 */
function bersihkanUjiFase6($db): void
{
    $kuisIds = $db->table('kuis')->select('id')->like('judul', 'UJI FASE 6%')->get()->getResultArray();

    foreach ($kuisIds as $baris) {
        $idKuis = (int) $baris['id'];

        foreach ($db->table('percobaan')->select('id')->where('kuis_id', $idKuis)->get()->getResultArray() as $percobaan) {
            $db->table('percobaan_jawaban')->where('percobaan_id', (int) $percobaan['id'])->delete();
        }

        $db->table('percobaan')->where('kuis_id', $idKuis)->delete();
        $db->table('kuis_soal')->where('kuis_id', $idKuis)->delete();
        $db->table('kuis')->where('id', $idKuis)->delete();
    }

    $db->table('siswa')->like('nama_lengkap', 'Siswa Uji Fase 6%')->delete();
}

bersihkanUjiFase6($db);

// ---------------------------------------------------------------------------
// Data dasar.
// ---------------------------------------------------------------------------
$mapel = $db->table('mata_pelajaran')->select('id')->orderBy('id', 'ASC')->get()->getRowArray();
$kelas = $db->table('kelas')->select('id')->orderBy('id', 'ASC')->get()->getRowArray();
$guru  = $db->table('guru')->select('id, user_id')->orderBy('id', 'ASC')->get()->getRowArray();
$tahun = $db->table('tahun_ajaran')->select('id')->where('is_active', 1)->orderBy('id', 'ASC')->get()->getRowArray();

if ($mapel === null || $kelas === null || $guru === null || $tahun === null) {
    fwrite(STDERR, "Data dasar tidak tersedia. Jalankan php spark db:seed DemoSeeder lebih dahulu.\n");

    exit(2);
}

$mapelId = (int) $mapel['id'];
$kelasId = (int) $kelas['id'];
$guruId  = (int) $guru['id'];
$tahunId = (int) $tahun['id'];

// Guru lain untuk menguji pembatasan lingkup.
$guruLain = $db->table('guru')->select('id')->where('id !=', $guruId)->orderBy('id', 'ASC')->get()->getRowArray();
$guruLainId = $guruLain === null ? $guruId + 9999 : (int) $guruLain['id'];

// ---------------------------------------------------------------------------
// Data uji: tiga siswa pada satu kelas.
// ---------------------------------------------------------------------------
$nisnDasar = '9' . substr((string) abs(crc32($penanda)), 0, 9);
$siswaIds  = [];

foreach (['A', 'B', 'C'] as $indeks => $huruf) {
    $db->table('siswa')->insert([
        'user_id'       => null,
        'nisn'          => $nisnDasar . $indeks,
        'nis'           => 'UJI6-' . $huruf,
        'nama_lengkap'  => 'Siswa Uji Fase 6 ' . $huruf,
        'kelas_id'      => $kelasId,
        'jenis_kelamin' => $indeks === 1 ? 'P' : 'L',
        'is_demo'       => 0,
        'created_at'    => date('Y-m-d H:i:s'),
        'updated_at'    => date('Y-m-d H:i:s'),
    ]);

    $siswaIds[$huruf] = (int) $db->insertID();
}

// ---------------------------------------------------------------------------
// Data uji: pre-test dan post-test.
// ---------------------------------------------------------------------------
$dataKuis = [
    'mapel_id'        => $mapelId,
    'kelas_id'        => $kelasId,
    'guru_id'         => $guruId,
    'pasangan_id'     => null,
    'deskripsi'       => 'Data uji Fase 6',
    'durasi_menit'    => 30,
    'acak_soal'       => 0,
    'jumlah_soal'     => 0,
    'batas_percobaan' => 3,
    'skor_per_soal'   => 1,
    'tanggal_mulai'   => null,
    'tanggal_selesai' => null,
    'status'          => 'dipublikasikan',
    'tahun_ajaran_id' => $tahunId,
    'materi_id'       => null,
    'acak_opsi'       => 0,
    'tampilkan_hasil' => 'setelah',
];

$idPre = (int) $kuis->insert($dataKuis + [
    'judul' => $penanda . ' Pre-Test',
    'jenis' => 'pre_test',
]);

$idPost = (int) $kuis->insert($dataKuis + [
    'judul'       => $penanda . ' Post-Test',
    'jenis'       => 'post_test',
    'pasangan_id' => $idPre,
]);

// Post-test tanpa pasangan eksplisit untuk menguji pencarian otomatis.
$idPostOtomatis = (int) $kuis->insert($dataKuis + [
    'judul'       => $penanda . ' Post-Test Otomatis',
    'jenis'       => 'post_test',
    'pasangan_id' => null,
]);

if ($idPre <= 0 || $idPost <= 0 || $idPostOtomatis <= 0) {
    fwrite(STDERR, "Gagal membuat data kuis uji.\n");

    exit(2);
}

/**
 * Menambah satu percobaan final.
 */
function tambahPercobaan($db, int $kuisId, int $siswaId, int $nomor, float $nilai): void
{
    $sekarang = date('Y-m-d H:i:s');

    $db->table('percobaan')->insert([
        'kuis_id'         => $kuisId,
        'siswa_id'        => $siswaId,
        'nomor_percobaan' => $nomor,
        'started_at'      => $sekarang,
        'finished_at'     => $sekarang,
        'durasi_detik'    => 60,
        'jumlah_soal'     => 1,
        'total_benar'     => 0,
        'total_salah'     => 0,
        'nilai'           => $nilai,
        'status'          => 'selesai',
        'batas_waktu'     => null,
        'is_demo'         => 0,
        'created_at'      => $sekarang,
        'updated_at'      => $sekarang,
    ]);
}

// A: pre pertama = 40 (ada percobaan ke-2 = 60); post tertinggi = 80 (ada 60).
tambahPercobaan($db, $idPre, $siswaIds['A'], 1, 40);
tambahPercobaan($db, $idPre, $siswaIds['A'], 2, 60);
tambahPercobaan($db, $idPost, $siswaIds['A'], 1, 60);
tambahPercobaan($db, $idPost, $siswaIds['A'], 2, 80);

// B: pre 100 dan post 100 (N-Gain = 0).
tambahPercobaan($db, $idPre, $siswaIds['B'], 1, 100);
tambahPercobaan($db, $idPost, $siswaIds['B'], 1, 100);

// C: hanya pre-test, belum ada post-test.
tambahPercobaan($db, $idPre, $siswaIds['C'], 1, 50);

// ---------------------------------------------------------------------------
// Aturan N-Gain dan kategori.
// ---------------------------------------------------------------------------
cek('N-Gain 40 -> 80 = 0,6667', abs($service->hitungGain(40.0, 80.0) - 0.6667) < 0.00005);
cek('N-Gain 80 -> 90 = 0,5', abs($service->hitungGain(80.0, 90.0) - 0.5) < 0.000001);
cek('N-Gain pre 100 = 0', $service->hitungGain(100.0, 100.0) === 0.0);
cek('N-Gain tanpa nilai = null', $service->hitungGain(null, 80.0) === null);
cek('N-Gain menurun bernilai negatif', abs($service->hitungGain(50.0, 30.0) + 0.4) < 0.000001);

cek('Kategori 0,7 = Tinggi', $service->kategoriGain(0.7) === 'Tinggi');
cek('Kategori 0,6999 = Sedang', $service->kategoriGain(0.6999) === 'Sedang');
cek('Kategori 0,3 = Sedang', $service->kategoriGain(0.3) === 'Sedang');
cek('Kategori 0,2999 = Rendah', $service->kategoriGain(0.2999) === 'Rendah');

// ---------------------------------------------------------------------------
// Pencarian pasangan.
// ---------------------------------------------------------------------------
$pasangan = $service->pasangan($idPost, $guruId);
cek('Pasangan eksplisit ditemukan', $pasangan !== null && (int) $pasangan['pre']['id'] === $idPre);
cek('Pasangan menolak guru lain', $service->pasangan($idPost, $guruLainId) === null);
cek('Pasangan menolak kuis pre-test', $service->pasangan($idPre, $guruId) === null);

$pasanganOtomatis = $service->pasangan($idPostOtomatis, $guruId);
cek('Pasangan otomatis dicari dari mapel/kelas/tahun', $pasanganOtomatis !== null && (int) $pasanganOtomatis['pre']['id'] === $idPre);

$daftarGuru = $service->daftarPasangan($guruId);
$idDaftar   = array_map(static fn (array $item): int => (int) $item['id'], $daftarGuru);
cek('Daftar pasangan memuat post-test guru', in_array($idPost, $idDaftar, true) && in_array($idPostOtomatis, $idDaftar, true));
cek('Daftar pasangan guru lain tidak memuat data uji', ! in_array($idPost, array_map(
    static fn (array $item): int => (int) $item['id'],
    $service->daftarPasangan($guruLainId)
), true));

// ---------------------------------------------------------------------------
// Rekap dengan pengaturan bawaan: pre = pertama, post = tertinggi.
// ---------------------------------------------------------------------------
$pengaturan = new PengaturanModel();
$asli       = $pengaturan->aktif();
$pengaturan->update(1, ['pilih_nilai_pre' => 'pertama', 'pilih_nilai_post' => 'tertinggi']);

$rekap = $service->rekap($idPost, $guruId);

cek('Rekap memuat tiga siswa uji', count($rekap['baris']) >= 3, 'jumlah: ' . count($rekap['baris']));

$barisSiswa = [];

foreach ($rekap['baris'] as $baris) {
    $barisSiswa[$baris['nama_lengkap']] = $baris;
}

$barisA = $barisSiswa['Siswa Uji Fase 6 A'] ?? null;
$barisB = $barisSiswa['Siswa Uji Fase 6 B'] ?? null;
$barisC = $barisSiswa['Siswa Uji Fase 6 C'] ?? null;

cek('Siswa A memakai percobaan pre pertama (40)', $barisA !== null && $barisA['nilai_pre'] === 40.0 && $barisA['pre_nomor'] === 1);
cek('Siswa A memakai percobaan post tertinggi (80)', $barisA !== null && $barisA['nilai_post'] === 80.0 && $barisA['post_nomor'] === 2);
cek('Siswa A N-Gain 0,6667 kategori Sedang', $barisA !== null && abs($barisA['gain'] - 0.6667) < 0.00005 && $barisA['kategori'] === 'Sedang');
cek('Siswa A tuntas bila 80 >= KKM', $barisA !== null && $barisA['tuntas'] === (80.0 >= $barisA['kkm']));

cek('Siswa B N-Gain 0 kategori Rendah', $barisB !== null && $barisB['gain'] === 0.0 && $barisB['kategori'] === 'Rendah');
cek('Siswa B tuntas (nilai 100)', $barisB !== null && $barisB['tuntas'] === true);

cek('Siswa C tanpa nilai post-test', $barisC !== null && $barisC['nilai_post'] === null);
cek('Siswa C tanpa N-Gain dan kategori', $barisC !== null && $barisC['gain'] === null && $barisC['kategori'] === null);
cek('Siswa C tanpa status ketuntasan', $barisC !== null && $barisC['tuntas'] === null);

$ringkasan = $rekap['ringkasan'];
cek('Ringkasan: dua siswa berpasangan', $ringkasan['jumlahBerpasangan'] === 2);
cek('Ringkasan: rata-rata pre-test 70', $ringkasan['rataPre'] === 70.0);
cek('Ringkasan: rata-rata post-test 90', $ringkasan['rataPost'] === 90.0);
cek('Ringkasan: rata-rata N-Gain 0,3334', abs($ringkasan['rataGain'] - 0.3334) < 0.00005);
cek('Ringkasan: distribusi Sedang = 1', $ringkasan['distribusi']['Sedang'] === 1);
cek('Ringkasan: distribusi Rendah = 1', $ringkasan['distribusi']['Rendah'] === 1);
cek('Ringkasan: distribusi Tinggi = 0', $ringkasan['distribusi']['Tinggi'] === 0);
cek('Ringkasan: KKM sesuai mapel/kelas', $rekap['kkm'] === (new MapelKktpModel())->nilaiKkm($mapelId, $kelasId, $tahunId));
cek('Ringkasan: jumlah tuntas + belum = berpasangan', ($ringkasan['jumlahTuntas'] + $ringkasan['jumlahBelum']) === 2);

// ---------------------------------------------------------------------------
// Pengaturan nilai: pre = tertinggi, post = pertama.
// ---------------------------------------------------------------------------
$pengaturan->update(1, ['pilih_nilai_pre' => 'tertinggi', 'pilih_nilai_post' => 'pertama']);

$rekapLain  = $service->rekap($idPost, $guruId);
$barisALain = null;

foreach ($rekapLain['baris'] as $baris) {
    if ($baris['nama_lengkap'] === 'Siswa Uji Fase 6 A') {
        $barisALain = $baris;
    }
}

cek('Pengaturan pre tertinggi memilih nilai 60', $barisALain !== null && $barisALain['nilai_pre'] === 60.0 && $barisALain['pre_nomor'] === 2);
cek('Pengaturan post pertama memilih nilai 60', $barisALain !== null && $barisALain['nilai_post'] === 60.0 && $barisALain['post_nomor'] === 1);
cek('N-Gain dengan pre 60 dan post 60 = 0', $barisALain !== null && $barisALain['gain'] === 0.0);

// Kembalikan pengaturan semula.
if ($asli !== null) {
    $pengaturan->update(1, [
        'pilih_nilai_pre'  => $asli['pilih_nilai_pre'],
        'pilih_nilai_post' => $asli['pilih_nilai_post'],
    ]);
}

// ---------------------------------------------------------------------------
// Rekap kosong dan lingkup guru.
// ---------------------------------------------------------------------------
$kosong = $service->rekap($idPost, $guruLainId);
cek('Rekap guru lain kosong', $kosong['pasangan'] === null && $kosong['baris'] === []);
cek('Rekap kosong memiliki struktur ringkasan', isset($kosong['ringkasan']['distribusi']['Tinggi']));

// ---------------------------------------------------------------------------
// Bersihkan data uji.
// ---------------------------------------------------------------------------
bersihkanUjiFase6($db);

echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal > 0 ? 1 : 0);
