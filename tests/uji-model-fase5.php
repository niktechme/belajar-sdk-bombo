<?php
/**
 * Uji model dan service Fase 5 (LANGKAH 5B).
 *
 * Menguji:
 * 1. Validasi per tipe soal (pilihan ganda, benar/salah, isian, esai).
 * 2. Normalisasi kunci dan jawaban isian (trim, huruf kecil, spasi ganda,
 *    serta koma dan titik desimal untuk bilangan).
 * 3. Kuncian soal yang sudah dipakai pada kuis yang memiliki percobaan
 *    (kunci, opsi, jenis, hapus soal, dan komposisi kuis_soal).
 * 4. Batas percobaan dan klik ganda saat memulai percobaan.
 * 5. Autosave ditolak setelah waktu pengerjaan habis.
 * 6. Penutupan malas (percobaan yang lewat batas waktu otomatis diselesaikan).
 * 7. Penilaian esai dan status menunggu_penilaian.
 * 8. Perhitungan nilai akhir dan nilai tertinggi.
 * 9. Validasi pasangan pre-test dan post-test.
 *
 * Pemakaian:
 *     php tests/uji-model-fase5.php
 */

require __DIR__ . '/lib/bootstrap-ci.php';

use App\Models\KuisModel;
use App\Models\KuisSoalModel;
use App\Models\PercobaanJawabanModel;
use App\Models\PercobaanModel;
use App\Models\SoalKunciModel;
use App\Models\SoalModel;
use App\Models\SoalOpsiModel;
use App\Services\PerhitunganNilaiService;
use App\Services\PercobaanService;
use App\Services\SoalService;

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

$db        = db_connect();
$soalService = new SoalService();
$percobaanService = new PercobaanService();
$perhitungan = new PerhitunganNilaiService();

$soalModel  = new SoalModel();
$opsiModel  = new SoalOpsiModel();
$kunciModel = new SoalKunciModel();
$kuisModel  = new KuisModel();
$kuisSoalModel = new KuisSoalModel();
$percobaanModel = new PercobaanModel();
$jawabanModel   = new PercobaanJawabanModel();

/**
 * Objek yang dibuat selama pengujian (dihapus pada akhir skrip).
 */
$bersih = [
    'soal'         => [],
    'kuis'         => [],
    'percobaan'    => [],
    'kuis_soal'    => [],
    'percobaan_jawaban' => [],
];

$penanda = 'UJI FASE 5 ' . strtoupper(substr(md5((string) microtime(true)), 0, 8));

// Pembersihan sisa pengujian sebelumnya (mis. skrip terhenti di tengah jalan).
$kuisSisa = $db->table('kuis')->select('id')->like('judul', 'UJI FASE 5%')->get()->getResultArray();

foreach ($kuisSisa as $baris) {
    $idKuis = (int) $baris['id'];

    $percobaanSisa = $db->table('percobaan')->select('id')->where('kuis_id', $idKuis)->get()->getResultArray();

    foreach ($percobaanSisa as $percobaan) {
        $db->table('percobaan_jawaban')->where('percobaan_id', (int) $percobaan['id'])->delete();
    }

    $db->table('percobaan')->where('kuis_id', $idKuis)->delete();
    $db->table('kuis_soal')->where('kuis_id', $idKuis)->delete();
    $db->table('kuis')->where('id', $idKuis)->delete();
}

$soalSisa = $db->table('soal')->select('id')->like('pertanyaan', 'Soal uji Fase 5%')->get()->getResultArray();

foreach ($soalSisa as $baris) {
    $idSoal = (int) $baris['id'];

    $db->table('soal_kunci')->where('soal_id', $idSoal)->delete();
    $db->table('soal_opsi')->where('soal_id', $idSoal)->delete();
    $db->table('soal')->where('id', $idSoal)->delete();
}

// ---------------------------------------------------------------------------
// Data dasar yang dipakai pengujian.
// ---------------------------------------------------------------------------
$mapel = $db->table('mata_pelajaran')->select('id')->orderBy('id', 'ASC')->get()->getRowArray();
$kelas = $db->table('kelas')->select('id')->orderBy('id', 'ASC')->get()->getRowArray();
$guru  = $db->table('guru')->select('id')->orderBy('id', 'ASC')->get()->getRowArray();
$siswa = $db->table('siswa')->select('id')->orderBy('id', 'ASC')->get()->getRowArray();
$tahun = $db->table('tahun_ajaran')->select('id')->where('is_active', 1)->orderBy('id', 'ASC')->get()->getRowArray();

if ($mapel === null || $kelas === null || $guru === null || $siswa === null || $tahun === null) {
    fwrite(STDERR, "Data dasar tidak tersedia. Jalankan php spark db:seed DemoSeeder lebih dahulu.\n");

    exit(2);
}

// Pengguna yang dipakai sebagai penilai esai (kolom `dinilai_oleh` merujuk
// tabel `users`, bukan tabel `guru`).
$profilGuru = $db->table('guru')->select('id, user_id')->where('id', (int) $guru['id'])->get()->getRowArray();

if ($profilGuru !== null && $profilGuru['user_id'] !== null) {
    $idPenilai = (int) $profilGuru['user_id'];
} else {
    $idPenilai = (int) $db->table('users')->select('id')->where('role', 'admin')->orderBy('id', 'ASC')->get()->getRowArray()['id'];
}

/**
 * Membuat kuis uji.
 */
function buatKuis(KuisModel $model, array $data): int
{
    $model->insert($data);

    return (int) $model->insertID();
}

/**
 * Membuat soal uji melalui service.
 *
 * @param list<array<string, mixed>> $opsi
 * @param list<string>               $kunci
 */
function buatSoal(SoalService $service, array $opsi = [], array $kunci = [], string $jenis = 'pilihan_ganda'): int
{
    global $bersih, $mapel, $kelas, $guru;

    $hasil = $service->simpanSoal([
        'mapel_id'          => (int) $mapel['id'],
        'kelas_id'          => (int) $kelas['id'],
        'materi_id'         => null,
        'guru_id'           => (int) $guru['id'],
        'jenis'             => $jenis,
        'pertanyaan'        => 'Soal uji Fase 5 - soal',
        'pembahasan'        => 'Pembahasan uji.',
        'tingkat_kesukaran' => 2,
        'bobot'             => 10,
    ], $opsi, $kunci);

    if (! $hasil['berhasil']) {
        fwrite(STDERR, 'Gagal membuat soal uji: ' . $hasil['pesan'] . ' ' . implode(' ', $hasil['galat']) . PHP_EOL);

        exit(2);
    }

    $bersih['soal'][] = (int) $hasil['id'];

    return (int) $hasil['id'];
}

/**
 * Membuat kuis uji yang berisi satu soal.
 */
function buatKuisDenganSoal(SoalService $service, KuisModel $kuisModel, int $soalId, int $jumlahPercobaan = 1, int $durasiMenit = 30): int
{
    global $bersih, $penanda, $mapel, $kelas, $guru, $tahun;

    $kuisId = buatKuis($kuisModel, [
        'judul'           => $penanda . ' Kuis',
        'mapel_id'        => (int) $mapel['id'],
        'kelas_id'        => (int) $kelas['id'],
        'guru_id'         => (int) $guru['id'],
        'jenis'           => 'latihan',
        'deskripsi'       => 'Kuis uji Fase 5.',
        'durasi_menit'    => $durasiMenit,
        'acak_soal'       => 0,
        'acak_opsi'       => 0,
        'jumlah_soal'     => 1,
        'batas_percobaan' => $jumlahPercobaan,
        'skor_per_soal'   => 0,
        'status'          => 'dipublikasikan',
        'tahun_ajaran_id' => (int) $tahun['id'],
        'tampilkan_hasil' => 'setelah',
    ]);

    $bersih['kuis'][] = $kuisId;

    $hasil = $service->tambahSoalKeKuis($kuisId, $soalId);

    if (! $hasil['berhasil']) {
        fwrite(STDERR, 'Gagal menambahkan soal ke kuis: ' . $hasil['pesan'] . PHP_EOL);

        exit(2);
    }

    $bersih['kuis_soal'][] = (int) $hasil['id'];

    return $kuisId;
}

/**
 * Membuat satu percobaan berisi jawaban tertentu.
 */
function buatPercobaan(PercobaanService $layanan, int $kuisId, int $siswaId, int $soalId, ?int $opsiId, array $pilihan = []): int
{
    global $bersih;

    $mulai = $layanan->mulaiPercobaan($kuisId, $siswaId);

    if (! $mulai['berhasil']) {
        fwrite(STDERR, 'Gagal memulai percobaan uji: ' . $mulai['pesan'] . PHP_EOL);

        exit(2);
    }

    $percobaanId = (int) $mulai['id'];
    $bersih['percobaan'][] = $percobaanId;

    if ($opsiId !== null) {
        $simpan = $layanan->simpanJawaban($percobaanId, $soalId, ['opsi_id' => $opsiId] + $pilihan);

        if (! $simpan['berhasil']) {
            fwrite(STDERR, 'Gagal menyimpan jawaban uji: ' . $simpan['pesan'] . PHP_EOL);

            exit(2);
        }
    }

    $selesai = $layanan->selesaikanPercobaan($percobaanId);

    if (! $selesai['berhasil']) {
        fwrite(STDERR, 'Gagal menyelesaikan percobaan uji: ' . $selesai['pesan'] . PHP_EOL);

        exit(2);
    }

    return $percobaanId;
}

echo PHP_EOL . '=== Fase 5B - Model, Service, dan Aturan Penilaian ===' . PHP_EOL . PHP_EOL;

// ---------------------------------------------------------------------------
// 1. Validasi per tipe soal.
// ---------------------------------------------------------------------------
$opsiLengkap = [
    ['label' => 'A', 'isi' => 'Dua', 'is_kunci' => 1],
    ['label' => 'B', 'isi' => 'Lima', 'is_kunci' => 0],
    ['label' => 'C', 'isi' => 'Tiga', 'is_kunci' => 0],
    ['label' => 'D', 'isi' => 'Satu', 'is_kunci' => 0],
];

$hasilPg = $soalService->simpanSoal([
    'mapel_id'          => (int) $mapel['id'],
    'kelas_id'          => (int) $kelas['id'],
    'materi_id'         => null,
    'guru_id'           => (int) $guru['id'],
    'jenis'             => 'pilihan_ganda',
    'pertanyaan'        => 'Soal uji Fase 5 - soal',
    'tingkat_kesukaran' => 2,
    'bobot'             => 10,
], $opsiLengkap);

cek('Pilihan ganda dengan 4 opsi dan 1 kunci diterima', $hasilPg['berhasil'], $hasilPg['pesan']);
$bersih['soal'][] = (int) $hasilPg['id'];

$hasilPgBuruk = $soalService->simpanSoal([
    'mapel_id'          => (int) $mapel['id'],
    'kelas_id'          => (int) $kelas['id'],
    'materi_id'         => null,
    'guru_id'           => (int) $guru['id'],
    'jenis'             => 'pilihan_ganda',
    'pertanyaan'        => 'Soal uji Fase 5 - soal',
    'tingkat_kesukaran' => 2,
    'bobot'             => 10,
], [
    ['label' => 'A', 'isi' => 'Dua', 'is_kunci' => 1],
    ['label' => 'B', 'isi' => 'Lima', 'is_kunci' => 1],
]);

cek('Pilihan ganda dengan dua kunci ditolak', ! $hasilPgBuruk['berhasil'], $hasilPgBuruk['pesan']);
cek('Pesan galat pilihan ganda berbahasa Indonesia', $hasilPgBuruk['galat'] !== [] && str_contains(implode(' ', $hasilPgBuruk['galat']), 'kunci'));

$hasilBenarSalah = $soalService->simpanSoal([
    'mapel_id'          => (int) $mapel['id'],
    'kelas_id'          => (int) $kelas['id'],
    'materi_id'         => null,
    'guru_id'           => (int) $guru['id'],
    'jenis'             => 'benar_salah',
    'pertanyaan'        => 'Soal uji Fase 5 - benar salah',
    'tingkat_kesukaran' => 1,
    'bobot'             => 5,
], [
    ['label' => 'A', 'isi' => 'Benar', 'is_kunci' => 1],
    ['label' => 'B', 'isi' => 'Salah', 'is_kunci' => 0],
]);

cek('Benar salah dengan 2 opsi dan 1 kunci diterima', $hasilBenarSalah['berhasil'], $hasilBenarSalah['pesan']);
$bersih['soal'][] = (int) $hasilBenarSalah['id'];

$hasilBenarSalahBuruk = $soalService->simpanSoal([
    'mapel_id'          => (int) $mapel['id'],
    'kelas_id'          => (int) $kelas['id'],
    'materi_id'         => null,
    'guru_id'           => (int) $guru['id'],
    'jenis'             => 'benar_salah',
    'pertanyaan'        => 'Soal uji Fase 5 - benar salah',
    'tingkat_kesukaran' => 1,
    'bobot'             => 5,
], [
    ['label' => 'A', 'isi' => 'Benar', 'is_kunci' => 1],
    ['label' => 'B', 'isi' => 'Salah', 'is_kunci' => 0],
    ['label' => 'C', 'isi' => 'Mungkin', 'is_kunci' => 0],
]);

cek('Benar salah dengan tiga opsi ditolak', ! $hasilBenarSalahBuruk['berhasil'], $hasilBenarSalahBuruk['pesan']);

$hasilIsian = $soalService->simpanSoal([
    'mapel_id'          => (int) $mapel['id'],
    'kelas_id'          => (int) $kelas['id'],
    'materi_id'         => null,
    'guru_id'           => (int) $guru['id'],
    'jenis'             => 'isian',
    'pertanyaan'        => 'Soal uji Fase 5 - isian',
    'tingkat_kesukaran' => 2,
    'bobot'             => 10,
], [], ['Dua']);

cek('Isian tanpa opsi dan dengan satu kunci diterima', $hasilIsian['berhasil'], $hasilIsian['pesan']);
$bersih['soal'][] = (int) $hasilIsian['id'];

$hasilIsianBuruk = $soalService->simpanSoal([
    'mapel_id'          => (int) $mapel['id'],
    'kelas_id'          => (int) $kelas['id'],
    'materi_id'         => null,
    'guru_id'           => (int) $guru['id'],
    'jenis'             => 'isian',
    'pertanyaan'        => 'Soal uji Fase 5 - isian',
    'tingkat_kesukaran' => 2,
    'bobot'             => 10,
], []);

cek('Isian tanpa kunci ditolak', ! $hasilIsianBuruk['berhasil'], $hasilIsianBuruk['pesan']);

$hasilEsai = $soalService->simpanSoal([
    'mapel_id'          => (int) $mapel['id'],
    'kelas_id'          => (int) $kelas['id'],
    'materi_id'         => null,
    'guru_id'           => (int) $guru['id'],
    'jenis'             => 'esai',
    'pertanyaan'        => 'Soal uji Fase 5 - esai',
    'tingkat_kesukaran' => 3,
    'bobot'             => 20,
], []);

cek('Esai tanpa opsi diterima', $hasilEsai['berhasil'], $hasilEsai['pesan']);
$bersih['soal'][] = (int) $hasilEsai['id'];

$hasilEsaiBuruk = $soalService->simpanSoal([
    'mapel_id'          => (int) $mapel['id'],
    'kelas_id'          => (int) $kelas['id'],
    'materi_id'         => null,
    'guru_id'           => (int) $guru['id'],
    'jenis'             => 'esai',
    'pertanyaan'        => 'Soal uji Fase 5 - esai',
    'tingkat_kesukaran' => 3,
    'bobot'             => 20,
], [['label' => 'A', 'isi' => 'Dua', 'is_kunci' => 1]]);

cek('Esai dengan opsi ditolak', ! $hasilEsaiBuruk['berhasil'], $hasilEsaiBuruk['pesan']);

// ---------------------------------------------------------------------------
// 2. Normalisasi kunci dan jawaban isian.
// ---------------------------------------------------------------------------
cek('Normalisasi memangkas spasi', SoalKunciModel::normalisasi(' Dua Puluhan  ') === 'dua puluhan');
cek('Normalisasioufounder huruf kecil', SoalKunciModel::normalisasi('DUA') === 'dua');
cek('Normalisasi merapatkan spasi ganda', SoalKunciModel::normalisasi('dua    puluh') === 'dua puluh');

cek('Kunci dan jawaban huruf besar dianggap sama', SoalKunciModel::setara('Dua Puluhan', '  DUA   PULUHAN '));
cek('Kunci angka dengan koma dan titik dianggap sama', SoalKunciModel::setara('2,5', '2.5'));
cek('Kunci angka dan jawaban huruf tidak dianggap sama', ! SoalKunciModel::setara('2,5', 'dua koma lima'));
cek('Kunci angka bulat dan angka desimal tidak dianggap sama', ! SoalKunciModel::setara('2', '2.5'));

$soalIsianId = (int) $hasilIsian['id'];

$simpanKunci = $soalService->simpanKunci($soalIsianId, '  DUA   Puluhan  ');

cek('Kunci isian disimpan dalam bentuk ternormalisasi', $simpanKunci['berhasil']
    && $kunciModel->find((int) $simpanKunci['id'])['kunci'] === 'dua puluhan', $simpanKunci['pesan']);

cek('Isian dengan dua kunci diterima', $soalService->simpanKunci($soalIsianId, 'Dua Belas')['berhasil']);
cek('Kunci ganda yang sama ditolak', ! $soalService->simpanKunci($soalIsianId, '  DUA   PULUHAN ')['berhasil']);

$jawabanBenar = $kunciModel->jawabanBenar($soalIsianId, 'DUA PULUHAN');

cek('Jawaban isian dicocokkan dengan kunci (normalisasi)', $jawabanBenar);
cek('Jawaban isian yang salah tidak dicocokkan', ! $kunciModel->jawabanBenar($soalIsianId, 'tiga puluh'));

// ---------------------------------------------------------------------------
// 3. Kuncian soal yang sudah dipakai pada kuis yang punya percobaan.
// ---------------------------------------------------------------------------
$soalTerkunciId = buatSoal($soalService, [
    ['label' => 'A', 'isi' => 'Benar', 'is_kunci' => 1],
    ['label' => 'B', 'isi' => 'Salah', 'is_kunci' => 0],
], [], 'benar_salah');

$kuisTerkunciId = buatKuisDenganSoal($soalService, $kuisModel, $soalTerkunciId, 2, 30);
$kuisSoalTerkunciId = (int) $db->table('kuis_soal')->select('id')->where('kuis_id', $kuisTerkunciId)->where('soal_id', $soalTerkunciId)->get()->getRowArray()['id'];

$opsiTerkunci = $opsiModel->where('soal_id', $soalTerkunciId)->where('is_kunci', 1)->first();

$percobaanTerkunciId = buatPercobaan($percobaanService, $kuisTerkunciId, (int) $siswa['id'], $soalTerkunciId, (int) $opsiTerkunci['id']);
$jawabanTerkunci = $db->table('percobaan_jawaban')->select('id')->where('percobaan_id', $percobaanTerkunciId)->get()->getResultArray();

foreach ($jawabanTerkunci as $jawaban) {
    $bersih['percobaan_jawaban'][] = (int) $jawaban['id'];
}

cek('Soal terkunci terdeteksi setelah kuis memiliki percobaan', $soalService->soalTerkunci($soalTerkunciId));

$hasilUbahKunci = $soalService->simpanOpsi($soalTerkunciId, [
    'label'    => 'A',
    'isi'      => 'Salah',
    'is_kunci' => 0,
], (int) $opsiTerkunci['id']);

cek('Kunci opsi soal terkunci tidak dapat diubah', ! $hasilUbahKunci['berhasil'], $hasilUbahKunci['pesan']);

$hasilUbahOpsi = $soalService->simpanOpsi($soalTerkunciId, [
    'label'    => 'B',
    'isi'      => 'Maybe salah',
    'is_kunci' => 0,
], (int) $opsiTerkunci['id']);

cek('Isi opsi soal terkunci tidak dapat diubah', ! $hasilUbahOpsi['berhasil'], $hasilUbahOpsi['pesan']);

$hasilUbahJenis = $soalService->simpanSoal([
    'mapel_id'          => (int) $mapel['id'],
    'kelas_id'          => (int) $kelas['id'],
    'materi_id'         => null,
    'guru_id'           => (int) $guru['id'],
    'jenis'             => 'pilihan_ganda',
    'pertanyaan'        => 'Soal uji Fase 5 - soal',
    'tingkat_kesukaran' => 2,
    'bobot'             => 10,
], $opsiLengkap, [], $soalTerkunciId);

cek('Jenis soal terkunci tidak dapat diubah', ! $hasilUbahJenis['berhasil'], $hasilUbahJenis['pesan']);

$hasilHapusSoal = $soalService->hapusSoal($soalTerkunciId);

cek('Soal terkunci tidak dapat dihapus', ! $hasilHapusSoal['berhasil'], $hasilHapusSoal['pesan']);

$hasilHapusKuisSoal = $soalService->hapusSoalDariKuis($kuisSoalTerkunciId);

cek('Komposisi kuis_soal terkunci tidak dapat dihapus', ! $hasilHapusKuisSoal['berhasil'], $hasilHapusKuisSoal['pesan']);

$hasilUbahKuisSoal = $soalService->ubahSoalDiKuis($kuisSoalTerkunciId, 5, 50);

cek('Urutan dan skor kuis_soal terkunci tidak dapat diubah', ! $hasilUbahKuisSoal['berhasil'], $hasilUbahKuisSoal['pesan']);

// Mengubah bobot soal TIDAK boleh mengubah kuis_soal.skor.
$skorSebelum = (float) $db->table('kuis_soal')->select('skor')->where('id', $kuisSoalTerkunciId)->get()->getRowArray()['skor'];

$hasilUbahBobot = $soalService->simpanSoal([
    'mapel_id'          => (int) $mapel['id'],
    'kelas_id'          => (int) $kelas['id'],
    'materi_id'         => null,
    'guru_id'           => (int) $guru['id'],
    'jenis'             => 'benar_salah',
    'pertanyaan'        => 'Soal uji Fase 5 - bobot diubah',
    'tingkat_kesukaran' => 2,
    'bobot'             => 99,
], [], [], $soalTerkunciId);

$skorSesudah = (float) $db->table('kuis_soal')->select('skor')->where('id', $kuisSoalTerkunciId)->get()->getRowArray()['skor'];

cek('Bobot soal terkunci masih boleh diubah', $hasilUbahBobot['berhasil'], $hasilUbahBobot['pesan']);
cek('Perubahan bobot tidak mengubah kuis_soal.skor', $skorSebelum === $skorSesudah, "sebelum {$skorSebelum}, sesudah {$skorSesudah}");

// ---------------------------------------------------------------------------
// 4. Batas percobaan dan klik ganda.
// ---------------------------------------------------------------------------
$soalBatasId = buatSoal($soalService, $opsiLengkap);
$kuisBatasId = buatKuisDenganSoal($soalService, $kuisModel, $soalBatasId, 1, 30);
$opsiBatas  = $opsiModel->where('soal_id', $soalBatasId)->where('is_kunci', 1)->first();

$percobaanSatu = $percobaanService->mulaiPercobaan($kuisBatasId, (int) $siswa['id']);
$bersih['percobaan'][] = (int) $percobaanSatu['id'];

cek('Percobaan pertama berhasil dimulai', $percobaanSatu['berhasil'], $percobaanSatu['pesan']);

$percobaanDua = $percobaanService->mulaiPercobaan($kuisBatasId, (int) $siswa['id']);

cek('Klik ganda melanjutkan percobaan yang sedang berjalan',
    $percobaanDua['berhasil'] && (int) $percobaanDua['id'] === (int) $percobaanSatu['id'],
    $percobaanDua['pesan']);

cek('Jumlah percobaan tidak bertambah saat klik ganda',
    (int) $db->table('percobaan')->where('kuis_id', $kuisBatasId)->where('siswa_id', (int) $siswa['id'])->countAllResults() === 1);

$percobaanService->selesaikanPercobaan((int) $percobaanSatu['id']);

$percobaanKetiga = $percobaanService->mulaiPercobaan($kuisBatasId, (int) $siswa['id']);

cek('Percobaan kedua ditolak karena batas percobaan tercapai',
    ! $percobaanKetiga['berhasil'] && str_contains($percobaanKetiga['pesan'], 'atas'),
    $percobaanKetiga['pesan']);

// ---------------------------------------------------------------------------
// 5. Autosave dan tenggat waktu.
// ---------------------------------------------------------------------------
$soalWaktuId = buatSoal($soalService, $opsiLengkap);
$kuisWaktuId = buatKuisDenganSoal($soalService, $kuisModel, $soalWaktuId, 3, 30);
$opsiWaktu  = $opsiModel->where('soal_id', $soalWaktuId)->where('is_kunci', 1)->first();

$mulaiWaktu = $percobaanService->mulaiPercobaan($kuisWaktuId, (int) $siswa['id']);
$bersih['percobaan'][] = (int) $mulaiWaktu['id'];

$simpanAwal = $percobaanService->simpanJawaban((int) $mulaiWaktu['id'], $soalWaktuId, ['opsi_id' => (int) $opsiWaktu['id']]);

cek('Autosave jawaban diterima saat percobaan berjalan', $simpanAwal['berhasil'], $simpanAwal['pesan']);
cek('Autosave memakai upsert (satu baris jawaban per soal)',
    (int) $db->table('percobaan_jawaban')->where('percobaan_id', (int) $mulaiWaktu['id'])->countAllResults() === 1);

$simpanUlang = $percobaanService->simpanJawaban((int) $mulaiWaktu['id'], $soalWaktuId, ['opsi_id' => (int) $opsiWaktu['id']]);

cek('Autosave kedua tidak menambah baris jawaban',
    (int) $db->table('percobaan_jawaban')->where('percobaan_id', (int) $mulaiWaktu['id'])->countAllResults() === 1,
    $simpanUlang['pesan']);

// Batas waktu dipaksa lewat (simulasi waktu habis).
$db->table('percobaan')->where('id', (int) $mulaiWaktu['id'])->update([
    'batas_waktu' => date('Y-m-d H:i:s', time() - 120),
]);

$simpanTerlambat = $percobaanService->simpanJawaban((int) $mulaiWaktu['id'], $soalWaktuId, ['opsi_id' => (int) $opsiWaktu['id']]);

cek('Autosave ditolak setelah waktu pengerjaan habis', ! $simpanTerlambat['berhasil'], $simpanTerlambat['pesan']);

$statusSetelah = (string) $db->table('percobaan')->select('status')->where('id', (int) $mulaiWaktu['id'])->get()->getRowArray()['status'];

cek('Percobaan yang lewat waktu ditutup otomatis (habis_waktu)', $statusSetelah === 'habis_waktu', $statusSetelah);

// ---------------------------------------------------------------------------
// 6. Penutupan malas.
// ---------------------------------------------------------------------------
$soalMalasId = buatSoal($soalService, $opsiLengkap);
$kuisMalasId = buatKuisDenganSoal($soalService, $kuisModel, $soalMalasId, 3, 30);
$opsiMalas  = $opsiModel->where('soal_id', $soalMalasId)->where('is_kunci', 1)->first();

$mulaiMalas = $percobaanService->mulaiPercobaan($kuisMalasId, (int) $siswa['id']);
$bersih['percobaan'][] = (int) $mulaiMalas['id'];

$percobaanService->simpanJawaban((int) $mulaiMalas['id'], $soalMalasId, ['opsi_id' => (int) $opsiMalas['id']]);

$db->table('percobaan')->where('id', (int) $mulaiMalas['id'])->update([
    'batas_waktu' => date('Y-m-d H:i:s', time() - 120),
]);

$ditutup = $percobaanService->tutupPercobaanTerlambat((int) $siswa['id'], $kuisMalasId);

cek('Penutupan malas menutup percobaan yang lewat batas waktu', $ditutup >= 1, 'ditutup ' . $ditutup);

$barisMalas = $db->table('percobaan')->select('status, nilai, finished_at')->where('id', (int) $mulaiMalas['id'])->get()->getRowArray();

cek('Percobaan yang ditutup berstatus habis_waktu', (string) $barisMalas['status'] === 'habis_waktu', (string) $barisMalas['status']);
cek('Percobaan yang ditutup memiliki waktu selesai', $barisMalas['finished_at'] !== null);
cek('Nilai percobaan yang ditutup dihitung', (float) $barisMalas['nilai'] > 0, 'nilai ' . $barisMalas['nilai']);

// ---------------------------------------------------------------------------
// 7. Penilaian esai dan status menunggu_penilaian.
// ---------------------------------------------------------------------------
$soalEsaiId = (int) $hasilEsai['id'];
$kuisEsaiId = buatKuisDenganSoal($soalService, $kuisModel, $soalEsaiId, 2, 30);

$mulaiEsai = $percobaanService->mulaiPercobaan($kuisEsaiId, (int) $siswa['id']);
$bersih['percobaan'][] = (int) $mulaiEsai['id'];

$percobaanService->simpanJawaban((int) $mulaiEsai['id'], $soalEsaiId, ['jawaban_teks' => 'Jawaban essay siswa.']);

$selesaiEsai = $percobaanService->selesaikanPercobaan((int) $mulaiEsai['id']);

cek('Percobaan dengan esai belum dinilai berstatus menunggu_penilaian',
    (string) $selesaiEsai['hasil']['status'] === 'menunggu_penilaian',
    (string) $selesaiEsai['hasil']['status']);

cek('Esai belum dinilai tidak dihitung sebagai benar maupun salah',
    (int) $selesaiEsai['hasil']['total_benar'] === 0 && (int) $selesaiEsai['hasil']['total_salah'] === 0);

cek('Esai belum dinilai membuat nilai percobaan belum final',
    (float) $selesaiEsai['hasil']['nilai'] === 0.0, (string) $selesaiEsai['hasil']['nilai']);

$jawabanEsai = $jawabanModel->where('percobaan_id', (int) $mulaiEsai['id'])->first();

$hasilNilai = $percobaanService->nilaiJawabanEsai((int) $jawabanEsai['id'], [
    'skor'         => 20,
    'catatan_guru' => 'Jawaban baik.',
], $idPenilai);

cek('Guru dapat menilai jawaban esai', $hasilNilai['berhasil'], $hasilNilai['pesan']);
cek('Nilai percobaan dihitung ulang setelah esai dinilai',
    (float) $hasilNilai['hasil']['nilai'] === 100.0, (string) $hasilNilai['hasil']['nilai']);
cek('Percobaan berstatus dinilai setelah seluruh esai dinilai',
    (string) $hasilNilai['hasil']['status'] === 'dinilai', (string) $hasilNilai['hasil']['status']);

$hasilNilaiXL = $percobaanService->nilaiJawabanEsai((int) $jawabanEsai['id'], ['skor' => 50], $idPenilai);

cek('Skor esai di atas bobot ditolak', ! $hasilNilaiXL['berhasil'], $hasilNilaiXL['pesan']);

// ---------------------------------------------------------------------------
// 8. Perhitungan nilai akhir dan nilai tertinggi.
// ---------------------------------------------------------------------------
$soalNilaiId = buatSoal($soalService, $opsiLengkap);
$kuisNilaiId = buatKuisDenganSoal($soalService, $kuisModel, $soalNilaiId, 3, 30);
$opsiNilai  = $opsiModel->where('soal_id', $soalNilaiId)->where('is_kunci', 1)->first();

$percobaanTinggi = buatPercobaan($percobaanService, $kuisNilaiId, (int) $siswa['id'], $soalNilaiId, (int) $opsiNilai['id']);

foreach ($db->table('percobaan_jawaban')->select('id')->where('percobaan_id', $percobaanTinggi)->get()->getResultArray() as $jawaban) {
    $bersih['percobaan_jawaban'][] = (int) $jawaban['id'];
}

$percobaanRendah = buatPercobaan($percobaanService, $kuisNilaiId, (int) $siswa['id'], $soalNilaiId, null);

foreach ($db->table('percobaan_jawaban')->select('id')->where('percobaan_id', $percobaanRendah)->get()->getResultArray() as $jawaban) {
    $bersih['percobaan_jawaban'][] = (int) $jawaban['id'];
}

$nilaiTinggi = $perhitungan->nilaiTertinggi($kuisNilaiId, (int) $siswa['id']);

cek('Nilai tertinggi diambil dari seluruh percobaan', $nilaiTinggi === 100.0, (string) $nilaiTinggi);

// ---------------------------------------------------------------------------
// 9. Validasi pasangan pre-test dan post-test.
// ---------------------------------------------------------------------------
$preTestId = buatKuis($kuisModel, [
    'judul'           => $penanda . ' Pre-Test',
    'mapel_id'        => (int) $mapel['id'],
    'kelas_id'        => (int) $kelas['id'],
    'guru_id'         => (int) $guru['id'],
    'jenis'           => 'pre_test',
    'deskripsi'       => 'Pre-test uji.',
    'durasi_menit'    => 20,
    'acak_soal'       => 0,
    'acak_opsi'       => 0,
    'jumlah_soal'     => 1,
    'batas_percobaan' => 1,
    'skor_per_soal'   => 0,
    'status'          => 'dipublikasikan',
    'tahun_ajaran_id' => (int) $tahun['id'],
    'tampilkan_hasil' => 'setelah',
]);
$bersih['kuis'][] = $preTestId;

$postTestId = buatKuis($kuisModel, [
    'judul'           => $penanda . ' Post-Test',
    'mapel_id'        => (int) $mapel['id'],
    'kelas_id'        => (int) $kelas['id'],
    'guru_id'         => (int) $guru['id'],
    'jenis'           => 'post_test',
    'pasangan_id'     => $preTestId,
    'deskripsi'       => 'Post-test uji.',
    'durasi_menit'    => 20,
    'acak_soal'       => 0,
    'acak_opsi'       => 0,
    'jumlah_soal'     => 1,
    'batas_percobaan' => 1,
    'skor_per_soal'   => 0,
    'status'          => 'dipublikasikan',
    'tahun_ajaran_id' => (int) $tahun['id'],
    'tampilkan_hasil' => 'setelah',
]);
$bersih['kuis'][] = $postTestId;

$galatPasangan = $kuisModel->validasiPasangan([
    'jenis'           => 'post_test',
    'pasangan_id'     => $preTestId,
    'mapel_id'        => (int) $mapel['id'],
    'kelas_id'        => (int) $kelas['id'],
    'tahun_ajaran_id' => (int) $tahun['id'],
]);

cek('Pasangan pre-test dan post-test dengan mapel, kelas, dan tahun ajaran sama diterima', $galatPasangan === [], implode(' ', $galatPasangan));

$galatTahun = $kuisModel->validasiPasangan([
    'jenis'           => 'post_test',
    'pasangan_id'     => $preTestId,
    'mapel_id'        => (int) $mapel['id'],
    'kelas_id'        => (int) $kelas['id'],
    'tahun_ajaran_id' => (int) $tahun['id'] + 100,
]);

cek('Pasangan dengan tahun ajaran berbeda ditolak', $galatTahun !== [], implode(' ', $galatTahun));

$galatJenis = $kuisModel->validasiPasangan([
    'jenis'           => 'post_test',
    'pasangan_id'     => $postTestId,
    'mapel_id'        => (int) $mapel['id'],
    'kelas_id'        => (int) $kelas['id'],
    'tahun_ajaran_id' => (int) $tahun['id'],
]);

cek('Pasangan harus bertipe pre-test', $galatJenis !== [], implode(' ', $galatJenis));

$galatLatihan = $kuisModel->validasiPasangan([
    'jenis'           => 'latihan',
    'pasangan_id'     => $preTestId,
    'mapel_id'        => (int) $mapel['id'],
    'kelas_id'        => (int) $kelas['id'],
    'tahun_ajaran_id' => (int) $tahun['id'],
]);

cek('Kuis latihan tidak boleh memiliki pasangan', $galatLatihan !== [], implode(' ', $galatLatihan));

// ---------------------------------------------------------------------------
// 10. Aturan skor: kuis_soal.skor adalah skor yang berlaku.
// ---------------------------------------------------------------------------
$skorKuisSoal = (float) $db->table('kuis_soal')->select('skor')->where('kuis_id', $kuisNilaiId)->get()->getRowArray()['skor'];

cek('Skor kuis_soal diambil dari bobot soal', $skorKuisSoal === 10.0, (string) $skorKuisSoal);

$hasilTambah = $soalService->tambahSoalKeKuis($kuisNilaiId, $soalNilaiId);

cek('Soal yang sudah ada pada kuis tidak dapat ditambahkan dua kali', ! $hasilTambah['berhasil'], $hasilTambah['pesan']);

// ---------------------------------------------------------------------------
// Pembersihan data uji.
// ---------------------------------------------------------------------------
foreach ($bersih['percobaan_jawaban'] as $id) {
    $db->table('percobaan_jawaban')->where('id', $id)->delete();
}

foreach ($bersih['percobaan'] as $id) {
    $db->table('percobaan')->where('id', $id)->delete();
}

foreach ($bersih['kuis_soal'] as $id) {
    $db->table('kuis_soal')->where('id', $id)->delete();
}

foreach ($bersih['kuis'] as $id) {
    $db->table('kuis')->where('id', $id)->delete();
}

foreach ($bersih['soal'] as $id) {
    $db->table('soal_kunci')->where('soal_id', $id)->delete();
    $db->table('soal_opsi')->where('soal_id', $id)->delete();
    $db->table('soal')->where('id', $id)->delete();
}

// ---------------------------------------------------------------------------
// Hasil.
// ---------------------------------------------------------------------------
echo PHP_EOL . ('Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal) . PHP_EOL;

if ($jumlahGagal > 0) {
    exit(1);
}

exit(0);
