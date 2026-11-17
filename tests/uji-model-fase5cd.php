<?php
/**
 * Uji model dan service Fase 5C/5D.
 *
 * Menguji:
 * 1. Aturan model kuis (durasi dan jumlah soal boleh 0, skor per soal,
 *    validasi tanggal).
 * 2. Perhitungan tenggat dan sisa waktu percobaan.
 * 3. Penyiapan lembar jawaban: urutan soal dan opsi disimpan permanen.
 * 4. Penyembunyian kunci jawaban pada halaman pengerjaan.
 * 5. Validasi Autosave (opsi dan soal harus anggota kuis).
 * 6. Kuncian kuis setelah memiliki percobaan.
 * 7. Penilaian esai oleh guru.
 * 8. Kuis yang belum/sudah ditutup tidak dapat dimulai.
 *
 * Pemakaian:
 *     php tests/uji-model-fase5cd.php
 */

require __DIR__ . '/lib/bootstrap-ci.php';

use App\Models\KuisModel;
use App\Models\KuisSoalModel;
use App\Models\PercobaanJawabanModel;
use App\Models\PercobaanModel;
use App\Models\SoalKunciModel;
use App\Models\SoalModel;
use App\Models\SoalOpsiModel;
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

$db               = db_connect();
$soalService      = new SoalService();
$percobaanService = new PercobaanService();

$kuisModel      = new KuisModel();
$kuisSoalModel  = new KuisSoalModel();
$percobaanModel = new PercobaanModel();
$jawabanModel   = new PercobaanJawabanModel();
$soalModel      = new SoalModel();
$opsiModel      = new SoalOpsiModel();

$bersih = [
    'soal'      => [],
    'kuis'      => [],
    'percobaan' => [],
];

$penanda = 'UJI FASE 5CD ' . strtoupper(substr(md5((string) microtime(true)), 0, 8));

// ---------------------------------------------------------------------------
// Bersihkan sisa pengujian sebelumnya.
// ---------------------------------------------------------------------------
$kuisSisa = $db->table('kuis')->select('id')->like('judul', 'UJI FASE 5CD%')->get()->getResultArray();

foreach ($kuisSisa as $baris) {
    $idKuis = (int) $baris['id'];

    foreach ($db->table('percobaan')->select('id')->where('kuis_id', $idKuis)->get()->getResultArray() as $percobaan) {
        $db->table('percobaan_jawaban')->where('percobaan_id', (int) $percobaan['id'])->delete();
    }

    $db->table('percobaan')->where('kuis_id', $idKuis)->delete();
    $db->table('kuis_soal')->where('kuis_id', $idKuis)->delete();
    $db->table('kuis')->where('id', $idKuis)->delete();
}

foreach ($db->table('soal')->select('id')->like('pertanyaan', 'Soal uji Fase 5CD%')->get()->getResultArray() as $baris) {
    $idSoal = (int) $baris['id'];

    $db->table('soal_kunci')->where('soal_id', $idSoal)->delete();
    $db->table('soal_opsi')->where('soal_id', $idSoal)->delete();
    $db->table('soal')->where('id', $idSoal)->delete();
}

// ---------------------------------------------------------------------------
// Data dasar.
// ---------------------------------------------------------------------------
$mapel = $db->table('mata_pelajaran')->select('id')->orderBy('id', 'ASC')->get()->getRowArray();
$kelas = $db->table('kelas')->select('id')->orderBy('id', 'ASC')->get()->getRowArray();
$guru  = $db->table('guru')->select('id, user_id')->orderBy('id', 'ASC')->get()->getRowArray();
$siswa = $db->table('siswa')->select('id')->orderBy('id', 'ASC')->get()->getRowArray();
$tahun = $db->table('tahun_ajaran')->select('id')->where('is_active', 1)->orderBy('id', 'ASC')->get()->getRowArray();

if ($mapel === null || $kelas === null || $guru === null || $siswa === null || $tahun === null) {
    fwrite(STDERR, "Data dasar tidak tersedia. Jalankan php spark db:seed DemoSeeder lebih dahulu.\n");

    exit(2);
}

$idPenilai = $guru['user_id'] !== null
    ? (int) $guru['user_id']
    : (int) $db->table('users')->select('id')->orderBy('id', 'ASC')->get()->getRowArray()['id'];

/**
 * Membuat soal uji melalui service.
 *
 * @param list<array<string, mixed>> $opsi
 * @param list<string>               $kunci
 */
function buatSoalUji(SoalService $service, string $jenis, array $opsi = [], array $kunci = [], int $bobot = 10): int
{
    global $bersih, $mapel, $kelas, $guru, $penanda;

    $hasil = $service->simpanSoal([
        'mapel_id'          => (int) $mapel['id'],
        'kelas_id'          => (int) $kelas['id'],
        'materi_id'         => null,
        'guru_id'           => (int) $guru['id'],
        'jenis'             => $jenis,
        'pertanyaan'        => 'Soal uji Fase 5CD ' . $penanda,
        'pembahasan'        => 'Pembahasan uji Fase 5CD.',
        'tingkat_kesukaran' => 2,
        'bobot'             => $bobot,
    ], $opsi, $kunci);

    if (! $hasil['berhasil']) {
        fwrite(STDERR, 'Gagal membuat soal uji: ' . $hasil['pesan'] . ' ' . implode(' ', $hasil['galat']) . PHP_EOL);

        exit(2);
    }

    $bersih['soal'][] = (int) $hasil['id'];

    return (int) $hasil['id'];
}

/**
 * Membuat kuis uji kosong.
 *
 * @param array<string, mixed> $ganti
 */
function buatKuisUji(string $jenis = 'latihan', array $ganti = []): int
{
    global $kuisModel, $bersih, $mapel, $kelas, $guru, $tahun, $penanda;

    $data = array_merge([
        'judul'           => $penanda . ' Kuis',
        'mapel_id'        => (int) $mapel['id'],
        'kelas_id'        => (int) $kelas['id'],
        'guru_id'         => (int) $guru['id'],
        'jenis'           => $jenis,
        'deskripsi'       => 'Kuis uji Fase 5CD.',
        'durasi_menit'    => 30,
        'acak_soal'       => 0,
        'acak_opsi'       => 0,
        'jumlah_soal'     => 0,
        'batas_percobaan' => 3,
        'skor_per_soal'   => 0,
        'status'          => 'dipublikasikan',
        'tahun_ajaran_id' => (int) $tahun['id'],
        'tampilkan_hasil' => 'segera',
    ], $ganti);

    $kuisModel->insert($data);
    $id = (int) $kuisModel->insertID();

    $bersih['kuis'][] = $id;

    return $id;
}

/**
 * Menambahkan soal ke kuis melalui service.
 */
function tambahSoalUji(int $kuisId, int $soalId, ?float $skor = null): int
{
    global $soalService, $bersih;

    $hasil = $soalService->tambahSoalKeKuis($kuisId, $soalId, null, $skor);

    if (! $hasil['berhasil']) {
        fwrite(STDERR, 'Gagal menambahkan soal ke kuis: ' . $hasil['pesan'] . PHP_EOL);

        exit(2);
    }

    return (int) $hasil['id'];
}

/**
 * Memulai percobaan dan menyiapkan lembar jawaban.
 *
 * @return array<string, mixed>
 */
function mulaiUji(int $kuisId, int $siswaId): array
{
    global $percobaanService, $bersih;

    $mulai = $percobaanService->mulaiPercobaan($kuisId, $siswaId);

    if (! $mulai['berhasil']) {
        fwrite(STDERR, 'Gagal memulai percobaan: ' . $mulai['pesan'] . PHP_EOL);

        exit(2);
    }

    $bersih['percobaan'][] = (int) $mulai['id'];

    $siap = $percobaanService->siapkanLembarJawaban((int) $mulai['id']);

    if (! $siap['berhasil']) {
        fwrite(STDERR, 'Gagal menyiapkan lembar jawaban: ' . $siap['pesan'] . PHP_EOL);

        exit(2);
    }

    return $mulai;
}

$opsiPg = [
    ['label' => 'A', 'isi' => 'Satu', 'is_kunci' => 0],
    ['label' => 'B', 'isi' => 'Dua', 'is_kunci' => 1],
    ['label' => 'C', 'isi' => 'Tiga', 'is_kunci' => 0],
    ['label' => 'D', 'isi' => 'Empat', 'is_kunci' => 0],
];

echo PHP_EOL . '=== Fase 5C/5D - Bank Soal, Kuis, Pengerjaan, dan Hasil ===' . PHP_EOL . PHP_EOL;

// ---------------------------------------------------------------------------
// 1. Aturan model kuis.
// ---------------------------------------------------------------------------
$aturanKuis = $kuisModel->rules();

cek('Durasi kuis boleh 0 (tanpa batas waktu)', str_contains($aturanKuis['durasi_menit'], 'greater_than_equal_to[0]'));
cek('Jumlah soal kuis boleh 0 (seluruh soal)', str_contains($aturanKuis['jumlah_soal'], 'greater_than_equal_to[0]'));
cek('Skor per soal divalidasi', isset($aturanKuis['skor_per_soal']) && str_contains($aturanKuis['skor_per_soal'], 'numeric'));
cek('Tanggal mulai divalidasi', isset($aturanKuis['tanggal_mulai']) && str_contains($aturanKuis['tanggal_mulai'], 'valid_date'));
cek('Tampilan hasil dibatasi tiga pilihan', str_contains($aturanKuis['tampilkan_hasil'], 'in_list[tidak,segera,setelah]'));

$validasiKuis = service('validation');
$validasiKuis->reset();
$validasiKuis->setRules($aturanKuis);
$dataKuisUji = [
    'judul'           => 'Validasi kuis',
    'mapel_id'        => (int) $mapel['id'],
    'kelas_id'        => (int) $kelas['id'],
    'guru_id'         => (int) $guru['id'],
    'jenis'           => 'latihan',
    'durasi_menit'    => 0,
    'acak_soal'       => 0,
    'acak_opsi'       => 0,
    'jumlah_soal'     => 0,
    'batas_percobaan' => 1,
    'skor_per_soal'   => 0,
    'tahun_ajaran_id' => (int) $tahun['id'],
    'tampilkan_hasil' => 'setelah',
    'status'          => 'draft',
];

cek('Kuis dengan durasi 0 dan jumlah soal 0 lolos validasi', $validasiKuis->run($dataKuisUji), implode(' ', $validasiKuis->getErrors()));

// ---------------------------------------------------------------------------
// 2. Tenggat dan sisa waktu.
// ---------------------------------------------------------------------------
$awal = '2026-01-10 08:00:00';

cek('Tenggat memakai durasi bila lebih awal',
    PercobaanModel::hitungBatasWaktu($awal, 30, '2026-01-10 12:00:00') === '2026-01-10 08:30:00');
cek('Tenggat memakai tanggal selesai bila lebih awal',
    PercobaanModel::hitungBatasWaktu($awal, 300, '2026-01-10 09:00:00') === '2026-01-10 09:00:00');
cek('Tenggat null bila tanpa durasi dan tanggal selesai',
    PercobaanModel::hitungBatasWaktu($awal, 0, null) === null);

$sisa = PercobaanModel::sisaDetik(['batas_waktu' => date('Y-m-d H:i:s', time() + 60)]);
cek('Sisa waktu dihitung dalam detik', $sisa !== null && $sisa >= 55 && $sisa <= 60, (string) $sisa);
cek('Sisa waktu null bila tidak ada tenggat', PercobaanModel::sisaDetik(['batas_waktu' => null]) === null);
cek('Percobaan dengan tenggat lampau dianggap lewat batas',
    PercobaanModel::lewatBatas(['batas_waktu' => date('Y-m-d H:i:s', time() - 60)]));
cek('Percobaan dengan tenggat masa depan belum lewat batas',
    ! PercobaanModel::lewatBatas(['batas_waktu' => date('Y-m-d H:i:s', time() + 60)]));

// ---------------------------------------------------------------------------
// 3. Permutasi opsi.
// ---------------------------------------------------------------------------
cek('Kode permutasi null untuk kurang dari dua opsi', PercobaanService::kodePermutasiAcak(1) === null);

$kodeAcak = PercobaanService::kodePermutasiAcak(4);
cek('Kode permutasi berada pada rentang 1..n!', $kodeAcak !== null && $kodeAcak >= 1 && $kodeAcak <= 24, (string) $kodeAcak);

$opsiUji = [
    ['id' => 1, 'isi' => 'A', 'urutan' => 1],
    ['id' => 2, 'isi' => 'B', 'urutan' => 2],
    ['id' => 3, 'isi' => 'C', 'urutan' => 3],
    ['id' => 4, 'isi' => 'D', 'urutan' => 4],
];

$urutKode1 = PercobaanService::urutkanOpsi($opsiUji, 1);
cek('Kode 1 mempertahankan urutan asli', array_column($urutKode1, 'id') === [1, 2, 3, 4]);

$urutKode24 = PercobaanService::urutkanOpsi($opsiUji, 24);
cek('Kode n! membalik urutan', array_column($urutKode24, 'id') === [4, 3, 2, 1]);

$semuaPermutasi = [];

for ($kode = 1; $kode <= 24; $kode++) {
    $hasilUrut = PercobaanService::urutkanOpsi($opsiUji, $kode);
    $idUrut    = array_column($hasilUrut, 'id');

    sort($idUrut);
    $semuaPermutasi[] = implode(',', $idUrut);
}

cek('Seluruh kode permutasi berisi opsi yang sama tanpa duplikat',
    count(array_unique($semuaPermutasi)) === 1 && $semuaPermutasi[0] === '1,2,3,4');
cek('Kode permutasi di luar rentang tetap menghasilkan urutan sah',
    count(PercobaanService::urutkanOpsi($opsiUji, 999)) === 4);

// ---------------------------------------------------------------------------
// 4. Lembar jawaban: urutan soal dan opsi permanen.
// ---------------------------------------------------------------------------
$soalAcak = [];

for ($i = 1; $i <= 5; $i++) {
    $soalAcak[] = buatSoalUji($soalService, 'pilihan_ganda', $opsiPg, [], 10);
}

$kuisAcak = buatKuisUji('latihan', [
    'acak_soal' => 1,
    'acak_opsi' => 1,
    'jumlah_soal' => 3,
]);

foreach ($soalAcak as $idSoal) {
    tambahSoalUji($kuisAcak, $idSoal);
}

$mulaiAcak   = mulaiUji($kuisAcak, (int) $siswa['id']);
$percobaanId = (int) $mulaiAcak['id'];

$lembarPertama = $db->table('percobaan_jawaban')
    ->select('soal_id, urutan_soal, urutan_opsi')
    ->where('percobaan_id', $percobaanId)
    ->orderBy('urutan_soal', 'ASC')
    ->get()
    ->getResultArray();

cek('Jumlah soal percobaan mengikuti jumlah_soal kuis', count($lembarPertama) === 3, (string) count($lembarPertama));
cek('Urutan soal tersimpan 1..n', array_map('intval', array_column($lembarPertama, 'urutan_soal')) === [1, 2, 3]);
cek('Setiap soal memiliki kode permutasi opsi', array_filter($lembarPertama, static fn (array $b): bool => $b['urutan_opsi'] === null) === []);

$percobaanService->siapkanLembarJawaban($percobaanId);

$lembarKedua = $db->table('percobaan_jawaban')
    ->select('soal_id, urutan_soal, urutan_opsi')
    ->where('percobaan_id', $percobaanId)
    ->orderBy('urutan_soal', 'ASC')
    ->get()
    ->getResultArray();

cek('Menyiapkan ulang tidak menambah soal melebihi jumlah_soal', count($lembarKedua) === 3, (string) count($lembarKedua));
cek('Menyiapkan ulang tidak mengubah urutan soal', $lembarPertama === $lembarKedua);

$dataKerja = $percobaanService->soalPercobaan($percobaanId, false);
$idOpsiKerja = array_map(static fn (array $item): array => array_column($item['opsi'], 'id'), $dataKerja['soal']);

$dataKerjaUlang = $percobaanService->soalPercobaan($percobaanId, false);
$idOpsiUlang    = array_map(static fn (array $item): array => array_column($item['opsi'], 'id'), $dataKerjaUlang['soal']);

cek('Urutan opsi tetap sama ketika halaman dimuat ulang', $idOpsiKerja === $idOpsiUlang);

// ---------------------------------------------------------------------------
// 5. Kunci jawaban disembunyikan saat mengerjakan.
// ---------------------------------------------------------------------------
$opsiKerja = $dataKerja['soal'][0]['opsi'];
cek('Kunci opsi tidak dikirim ke halaman pengerjaan', ! array_key_exists('is_kunci', $opsiKerja[0]));
cek('Pembahasan tidak dikirim ke halaman pengerjaan', $dataKerja['soal'][0]['soal']['pembahasan'] === null);

$dataHasil = $percobaanService->soalPercobaan($percobaanId, true);
cek('Kunci opsi tersedia pada rincian hasil guru', array_key_exists('is_kunci', $dataHasil['soal'][0]['opsi'][0]));
cek('Pembahasan tersedia pada rincian hasil guru', $dataHasil['soal'][0]['soal']['pembahasan'] !== null);

// ---------------------------------------------------------------------------
// 6. Validasi Autosave.
// ---------------------------------------------------------------------------
$soalLain    = buatSoalUji($soalService, 'pilihan_ganda', $opsiPg);
$opsiSoalLain = $opsiModel->where('soal_id', $soalLain)->where('is_kunci', 1)->first();
$soalAnggota  = (int) $dataKerja['soal'][0]['soal']['id'];
$opsiAnggota  = (int) $opsiModel->where('soal_id', $soalAnggota)->where('is_kunci', 1)->first()['id'];

$simpanOpsiAsing = $percobaanService->simpanJawaban($percobaanId, $soalAnggota, ['opsi_id' => (int) $opsiSoalLain['id']]);
cek('Opsi milik soal lain ditolak', ! $simpanOpsiAsing['berhasil'], $simpanOpsiAsing['pesan']);

$simpanSoalAsing = $percobaanService->simpanJawaban($percobaanId, $soalLain, ['opsi_id' => (int) $opsiSoalLain['id']]);
cek('Soal di luar komposisi kuis ditolak', ! $simpanSoalAsing['berhasil'], $simpanSoalAsing['pesan']);

$simpanBenar = $percobaanService->simpanJawaban($percobaanId, $soalAnggota, ['opsi_id' => $opsiAnggota, 'durasi_detik' => 12]);
cek('Jawaban benar pada soal anggota kuis diterima', $simpanBenar['berhasil'], $simpanBenar['pesan']);
cek('Jawaban benar memperoleh skor sesuai kuis_soal', (float) $simpanBenar['nilai']['skor'] > 0, (string) $simpanBenar['nilai']['skor']);
cek('Durasi pengerjaan tersimpan', (int) $jawabanModel->where('percobaan_id', $percobaanId)->where('soal_id', $soalAnggota)->first()['durasi_detik'] === 12);

// Skor kuis_soal yang diatur guru berlaku pada penilaian otomatis.
$kuisSkor = buatKuisUji('latihan', ['judul' => $penanda . ' Skor Khusus']);
tambahSoalUji($kuisSkor, $soalLain, 25.0);

$mulaiSkor = mulaiUji($kuisSkor, (int) $siswa['id']);
$jawabSkor = $percobaanService->simpanJawaban((int) $mulaiSkor['id'], $soalLain, [
    'opsi_id' => (int) $opsiSoalLain['id'],
]);

cek('Skor jawaban mengikuti kuis_soal (bukan bobot soal)',
    $jawabSkor['berhasil'] && (float) $jawabSkor['nilai']['skor'] === 25.0,
    (string) ($jawabSkor['nilai']['skor'] ?? ''));

$percobaanService->selesaikanPercobaan((int) $mulaiSkor['id']);

// ---------------------------------------------------------------------------
// 7. Kuncian kuis setelah memiliki percobaan.
// ---------------------------------------------------------------------------
cek('Kuis terdeteksi terkunci setelah memiliki percobaan', $kuisModel->terkunci($kuisAcak));
cek('Service melaporkan kuis terkunci', $soalService->kuisTerkunci($kuisAcak));

$tambahTerkunci = $soalService->tambahSoalKeKuis($kuisAcak, $soalAcak[4]);
cek('Soal tidak dapat ditambahkan ke kuis terkunci', ! $tambahTerkunci['berhasil'], $tambahTerkunci['pesan']);

$kuisSoalPertama = $kuisSoalModel->where('kuis_id', $kuisAcak)->first();
$ubahTerkunci    = $soalService->ubahSoalDiKuis((int) $kuisSoalPertama['id'], 9, 99);
cek('Urutan/skor kuis terkunci tidak dapat diubah', ! $ubahTerkunci['berhasil'], $ubahTerkunci['pesan']);

$hapusTerkunci = $soalService->hapusSoalDariKuis((int) $kuisSoalPertama['id']);
cek('Soal kuis terkunci tidak dapat dilepas', ! $hapusTerkunci['berhasil'], $hapusTerkunci['pesan']);

$soalTerkunci = $soalService->hapusSoal($soalAnggota);
cek('Soal yang dipakai kuis terkunci tidak dapat dihapus', ! $soalTerkunci['berhasil'], $soalTerkunci['pesan']);

// ---------------------------------------------------------------------------
// 8. Kuis yang belum/sudah ditutup tidak dapat dimulai.
// ---------------------------------------------------------------------------
$kuisDraft = buatKuisUji('latihan', ['status' => 'draft', 'judul' => $penanda . ' Draft']);
$mulaiDraft = $percobaanService->mulaiPercobaan($kuisDraft, (int) $siswa['id']);
cek('Kuis draft tidak dapat dimulai', ! $mulaiDraft['berhasil'], $mulaiDraft['pesan']);

$kuisSelesai = buatKuisUji('latihan', ['status' => 'selesai', 'judul' => $penanda . ' Selesai']);
$mulaiSelesai = $percobaanService->mulaiPercobaan($kuisSelesai, (int) $siswa['id']);
cek('Kuis yang sudah ditutup tidak dapat dimulai', ! $mulaiSelesai['berhasil'], $mulaiSelesai['pesan']);

$kuisBelumMulai = buatKuisUji('latihan', [
    'judul'         => $penanda . ' Belum Mulai',
    'tanggal_mulai' => date('Y-m-d H:i:s', time() + 3600),
]);
$mulaiBelum = $percobaanService->mulaiPercobaan($kuisBelumMulai, (int) $siswa['id']);
cek('Kuis yang belum memasuki jadwal tidak dapat dimulai', ! $mulaiBelum['berhasil'], $mulaiBelum['pesan']);

$kuisBerakhir = buatKuisUji('latihan', [
    'judul'           => $penanda . ' Berakhir',
    'tanggal_selesai' => date('Y-m-d H:i:s', time() - 3600),
]);
$mulaiBerakhir = $percobaanService->mulaiPercobaan($kuisBerakhir, (int) $siswa['id']);
cek('Kuis yang sudah melewati tanggal selesai tidak dapat dimulai', ! $mulaiBerakhir['berhasil'], $mulaiBerakhir['pesan']);

// ---------------------------------------------------------------------------
// 9. Penilaian esai.
// ---------------------------------------------------------------------------
$soalEsai = buatSoalUji($soalService, 'esai', [], [], 20);
$kuisEsai = buatKuisUji('latihan', ['judul' => $penanda . ' Esai']);
tambahSoalUji($kuisEsai, $soalEsai);

$mulaiEsai = mulaiUji($kuisEsai, (int) $siswa['id']);
$percobaanEsaiId = (int) $mulaiEsai['id'];

$simpanEsai = $percobaanService->simpanJawaban($percobaanEsaiId, $soalEsai, ['jawaban_teks' => 'Jawaban esai uji 5CD.']);
cek('Jawaban esai dapat disimpan', $simpanEsai['berhasil'], $simpanEsai['pesan']);
cek('Esai tidak dinilai otomatis', (float) $simpanEsai['nilai']['skor'] === 0.0);

$selesaiEsai = $percobaanService->selesaikanPercobaan($percobaanEsaiId);
cek('Percobaan esai berstatus menunggu_penilaian',
    (string) $selesaiEsai['hasil']['status'] === 'menunggu_penilaian',
    (string) $selesaiEsai['hasil']['status']);

$jawabanEsai = $jawabanModel->where('percobaan_id', $percobaanEsaiId)->where('soal_id', $soalEsai)->first();

$nilaiBukanEsai = $percobaanService->nilaiJawabanEsai((int) $jawabanModel->where('percobaan_id', $percobaanId)->first()['id'], ['skor' => 5], $idPenilai);
cek('Penilaian manual ditolak untuk soal non-esai', ! $nilaiBukanEsai['berhasil'], $nilaiBukanEsai['pesan']);

$nilaiLebih = $percobaanService->nilaiJawabanEsai((int) $jawabanEsai['id'], ['skor' => 25], $idPenilai);
cek('Skor esai melebihi bobot ditolak', ! $nilaiLebih['berhasil'], $nilaiLebih['pesan']);

$nilaiEsai = $percobaanService->nilaiJawabanEsai((int) $jawabanEsai['id'], [
    'skor'         => 15,
    'catatan_guru' => 'Jawaban cukup baik.',
], $idPenilai);

cek('Guru dapat menilai jawaban esai', $nilaiEsai['berhasil'], $nilaiEsai['pesan']);
cek('Status percobaan menjadi dinilai setelah seluruh esai dinilai',
    (string) $nilaiEsai['hasil']['status'] === 'dinilai',
    (string) $nilaiEsai['hasil']['status']);
cek('Nilai percobaan dihitung ulang (15/20 = 75)',
    (float) $nilaiEsai['hasil']['nilai'] === 75.0,
    (string) $nilaiEsai['hasil']['nilai']);

$barisJawabanEsai = $jawabanModel->find((int) $jawabanEsai['id']);
cek('Catatan guru tersimpan', (string) $barisJawabanEsai['catatan_guru'] === 'Jawaban cukup baik.');
cek('Penilai esai tersimpan', (int) $barisJawabanEsai['dinilai_oleh'] === $idPenilai);

// ---------------------------------------------------------------------------
// 10. Perhitungan nilai akhir dan nilai tertinggi.
// ---------------------------------------------------------------------------
$siswaId   = (int) $siswa['id'];
$percobaanService->selesaikanPercobaan($percobaanId);

$nilaiTertinggi = $percobaanModel->nilaiTertinggi($kuisAcak, $siswaId);
cek('Nilai tertinggi tersedia setelah percobaan selesai', $nilaiTertinggi !== null, (string) $nilaiTertinggi);

$ringkasan = (new App\Services\PerhitunganNilaiService())->hitung($percobaanId);
cek('Ringkasan nilai memiliki total poin', (float) $ringkasan['total_poin'] > 0, (string) $ringkasan['total_poin']);
cek('Ringkasan nilai memiliki jumlah soal', (int) $ringkasan['jumlah_soal'] === 3, (string) $ringkasan['jumlah_soal']);

// ---------------------------------------------------------------------------
// Pembersihan data uji.
// ---------------------------------------------------------------------------
foreach ($bersih['percobaan'] as $id) {
    $db->table('percobaan_jawaban')->where('percobaan_id', $id)->delete();
    $db->table('percobaan')->where('id', $id)->delete();
}

foreach ($bersih['kuis'] as $id) {
    $db->table('kuis_soal')->where('kuis_id', $id)->delete();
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
