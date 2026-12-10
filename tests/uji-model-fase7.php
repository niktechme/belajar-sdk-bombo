<?php
/**
 * Uji model dan service Fase 7 (Modul G — angket kelayakan).
 *
 * Menguji:
 * 1. Rumus persentase kelayakan dan pembagian nol.
 * 2. Kategori kelayakan dari tabel `kategori_kelayakan`.
 * 3. Rekap responden, per aspek, dan per butir.
 * 4. Hasil pengisian satu responden.
 * 5. Penyimpanan jawaban: validasi kelengkapan, rentang skor, status angket,
 *    kelompok responden, dan pencegahan pengisian ganda.
 * 6. Daftar angket penilai dan riwayat pengisian.
 *
 * Pemakaian:
 *     php tests/uji-model-fase7.php
 */

require __DIR__ . '/lib/bootstrap-ci.php';

use App\Models\AngketAspekModel;
use App\Models\AngketItemModel;
use App\Models\AngketJawabanModel;
use App\Models\AngketModel;
use App\Models\AngketRespondenModel;
use App\Services\KelayakanService;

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
$service = new KelayakanService();

/**
 * Membersihkan data uji Fase 7.
 */
function bersihkanUjiFase7($db): void
{
    $daftar = $db->table('angket')->select('id')->like('kode', 'UJI7-', 'after')->get()->getResultArray();

    foreach ($daftar as $baris) {
        $angketId = (int) $baris['id'];

        $responden = $db->table('angket_responden')->select('id')->where('angket_id', $angketId)->get()->getResultArray();

        foreach ($responden as $orang) {
            $db->table('angket_jawaban')->where('responden_id', (int) $orang['id'])->delete();
        }

        $db->table('angket_responden')->where('angket_id', $angketId)->delete();
        $db->table('angket_item')->where('angket_id', $angketId)->delete();
        $db->table('angket_aspek')->where('angket_id', $angketId)->delete();
        $db->table('angket')->where('id', $angketId)->delete();
    }
}

bersihkanUjiFase7($db);

// ---------------------------------------------------------------------------
// Rumus dan kategori.
// ---------------------------------------------------------------------------
cek('Persentase 16 dari 20 = 80', $service->hitungPersentase(16.0, 20.0) === 80.0);
cek('Persentase 5 dari 20 = 25', $service->hitungPersentase(5.0, 20.0) === 25.0);
cek('Persentase 1 dari 3 dibulatkan 33,33', $service->hitungPersentase(1.0, 3.0) === 33.33);
cek('Persentase skor ideal 0 = 0', $service->hitungPersentase(10.0, 0.0) === 0.0);
cek('Persentase melebihi ideal tetap dihitung', $service->hitungPersentase(22.0, 20.0) === 110.0);

$kategori = static function (float $persen) use ($service): string {
    $baris = $service->kategori($persen);

    return (string) ($baris['nama'] ?? '-');
};

cek('Kategori 100 = Sangat Layak', $kategori(100.0) === 'Sangat Layak');
cek('Kategori 81 = Sangat Layak', $kategori(81.0) === 'Sangat Layak');
cek('Kategori 80 = Layak', $kategori(80.0) === 'Layak');
cek('Kategori 61 = Layak', $kategori(61.0) === 'Layak');
cek('Kategori 60 = Cukup Layak', $kategori(60.0) === 'Cukup Layak');
cek('Kategori 41 = Cukup Layak', $kategori(41.0) === 'Cukup Layak');
cek('Kategori 40 = Kurang Layak', $kategori(40.0) === 'Kurang Layak');
cek('Kategori 21 = Kurang Layak', $kategori(21.0) === 'Kurang Layak');
cek('Kategori 20 = Tidak Layak', $kategori(20.0) === 'Tidak Layak');
cek('Kategori 0 = Tidak Layak', $kategori(0.0) === 'Tidak Layak');

// ---------------------------------------------------------------------------
// Data dasar pengguna.
// ---------------------------------------------------------------------------
$pengguna = $db->table('users')->select('id, nama_lengkap')
    ->where('role', 'penilai')
    ->orderBy('id', 'ASC')
    ->get()->getResultArray();

if ($pengguna === []) {
    fwrite(STDERR, "Akun penilai tidak tersedia. Jalankan php spark db:seed DemoSeeder lebih dahulu.\n");

    exit(2);
}

$userId = (int) $pengguna[0]['id'];
$nama   = (string) $pengguna[0]['nama_lengkap'];

// ---------------------------------------------------------------------------
// Instrumen uji: 2 aspek x 2 butir (ideal 20).
// ---------------------------------------------------------------------------
$angketModel = new AngketModel();
$aspekModel  = new AngketAspekModel();
$itemModel   = new AngketItemModel();

$angketId = (int) $angketModel->insert([
    'kode'               => 'UJI7-001',
    'judul'              => 'UJI FASE 7 Instrumen Kelayakan',
    'deskripsi'          => 'Data uji model dan service Fase 7.',
    'kelompok_responden' => 'ahli_materi',
    'status'             => 'draft',
    'is_demo'            => 0,
]);

$aspekSatu = (int) $aspekModel->insert([
    'angket_id'  => $angketId,
    'nama_aspek' => 'Aspek Uji Satu',
    'deskripsi'  => 'Aspek pertama.',
    'urutan'     => 1,
    'is_demo'    => 0,
]);

$aspekDua = (int) $aspekModel->insert([
    'angket_id'  => $angketId,
    'nama_aspek' => 'Aspek Uji Dua',
    'deskripsi'  => 'Aspek kedua.',
    'urutan'     => 2,
    'is_demo'    => 0,
]);

$butir = [];

foreach ([[$aspekSatu, 'Butir satu'], [$aspekSatu, 'Butir dua'], [$aspekDua, 'Butir tiga'], [$aspekDua, 'Butir empat']] as $indeks => [$aspekId, $teks]) {
    $butir[] = (int) $itemModel->insert([
        'angket_id'  => $angketId,
        'aspek_id'   => $aspekId,
        'pertanyaan' => 'UJI FASE 7 ' . $teks,
        'skala_min'  => 1,
        'skala_max'  => 5,
        'bobot'      => 1,
        'urutan'     => ($indeks % 2) + 1,
        'is_demo'    => 0,
    ]);
}

if ($angketId <= 0 || $aspekSatu <= 0 || $aspekDua <= 0 || in_array(0, $butir, true)) {
    fwrite(STDERR, "Gagal membuat instrumen uji Fase 7.\n");
    bersihkanUjiFase7($db);

    exit(2);
}

// Struktur dan skor ideal.
$struktur = $service->angketTerstruktur($angketId);
cek('Struktur angket ditemukan', $struktur !== null);
cek('Struktur memiliki 2 aspek', $struktur !== null && count($struktur['aspek']) === 2);
cek('Struktur memiliki 4 butir', $struktur !== null && count($struktur['item']) === 4);
cek('Skor ideal angket = 20', $struktur !== null && $struktur['ideal'] === 20.0);
cek('Butir terbagi ke aspeknya', $struktur !== null && count($struktur['aspek'][0]['items']) === 2 && count($struktur['aspek'][1]['items']) === 2);

// Responden manual: 100%, 80%, dan 70%.
$respondenModel = new AngketRespondenModel();
$jawabanModel   = new AngketJawabanModel();

$idResponden = [];

foreach ([
    ['UJI7 R1', [5, 5, 5, 5], 'Sangat baik.'],
    ['UJI7 R2', [4, 4, 4, 4], 'Baik.'],
    ['UJI7 R3', [5, 4, 2, 3], 'Perlu perbaikan pada aspek kedua.'],
] as $indeks => [$namaResponden, $skor, $saran]) {
    $idResponden[$indeks] = (int) $respondenModel->insert([
        'angket_id'       => $angketId,
        'user_id'         => null,
        'kelompok'        => 'ahli_materi',
        'nama_responden'  => $namaResponden,
        'is_anonim'       => 0,
        'saran'           => $saran,
        'tanggal_mengisi' => date('Y-m-d H:i:s', strtotime('-' . (3 - $indeks) . ' day')),
        'is_demo'         => 0,
    ]);

    foreach ($butir as $urutan => $itemId) {
        $jawabanModel->insert([
            'responden_id' => $idResponden[$indeks],
            'item_id'      => $itemId,
            'skor'         => $skor[$urutan],
            'is_demo'      => 0,
        ]);
    }
}

// ---------------------------------------------------------------------------
// Rekap responden.
// ---------------------------------------------------------------------------
$rekap = $service->rekap($angketId);

cek('Rekap memuat 3 responden', $rekap['jumlah_responden'] === 3, 'jumlah: ' . $rekap['jumlah_responden']);
cek('Rekap total aktual = 50', $rekap['total_aktual'] === 50.0, 'aktual: ' . $rekap['total_aktual']);
cek('Rekap total ideal = 60', $rekap['total_ideal'] === 60.0, 'ideal: ' . $rekap['total_ideal']);
cek('Rekap persentase = 83,33', $rekap['persentase'] === 83.33, 'persen: ' . $rekap['persentase']);
cek('Rekap rata-rata responden = 83,33', $rekap['rata_persentase'] === 83.33, 'rata: ' . $rekap['rata_persentase']);
cek('Rekap kategori Sangat Layak', ($rekap['kategori']['nama'] ?? '') === 'Sangat Layak');
cek('Rekap label kelompok Ahli Materi', $rekap['label_kelompok'] === 'Ahli Materi');

$adaInterpretasi = true;

foreach ($rekap['baris'] as $barisResponden) {
    if (! isset($barisResponden['interpretasi']['teks'], $barisResponden['fokus'])) {
        $adaInterpretasi = false;
    }
}

cek('Rekap responden memiliki interpretasi dan fokus', $adaInterpretasi);
cek('Rekap gabungan memiliki interpretasi', isset($rekap['interpretasi']['teks'], $rekap['fokus']));

$namaBaris = array_column($rekap['baris'], 'nama_tampil');
cek('Rekap memuat nama responden', in_array('UJI7 R1', $namaBaris, true) && in_array('UJI7 R3', $namaBaris, true));

$r1 = null;
$r3 = null;

foreach ($rekap['baris'] as $baris) {
    if ($baris['nama_tampil'] === 'UJI7 R1') {
        $r1 = $baris;
    }

    if ($baris['nama_tampil'] === 'UJI7 R3') {
        $r3 = $baris;
    }
}

cek('Responden R1 persentase 100', $r1 !== null && $r1['persentase'] === 100.0 && ($r1['kategori']['nama'] ?? '') === 'Sangat Layak');
cek('Responden R1 menyimpan saran', $r1 !== null && $r1['saran'] === 'Sangat baik.');
cek('Responden R3 persentase 70', $r3 !== null && $r3['persentase'] === 70.0 && ($r3['kategori']['nama'] ?? '') === 'Layak');

// Rekap per aspek.
$aspekRekap = [];

foreach ($rekap['aspek'] as $barisAspek) {
    $aspekRekap[$barisAspek['aspek']['nama_aspek']] = $barisAspek;
}

$aspekSatuRekap = $aspekRekap['Aspek Uji Satu'] ?? null;
$aspekDuaRekap  = $aspekRekap['Aspek Uji Dua'] ?? null;

cek('Aspek satu aktual 27 dari ideal 30', $aspekSatuRekap !== null && $aspekSatuRekap['total_aktual'] === 27.0 && $aspekSatuRekap['total_ideal'] === 30.0);
cek('Aspek satu persentase 90', $aspekSatuRekap !== null && $aspekSatuRekap['persentase'] === 90.0);
cek('Aspek satu kategori Sangat Layak', $aspekSatuRekap !== null && ($aspekSatuRekap['kategori']['nama'] ?? '') === 'Sangat Layak');
cek('Aspek dua aktual 23 dari ideal 30', $aspekDuaRekap !== null && $aspekDuaRekap['total_aktual'] === 23.0 && $aspekDuaRekap['total_ideal'] === 30.0);
cek('Aspek dua persentase 76,67', $aspekDuaRekap !== null && $aspekDuaRekap['persentase'] === 76.67);
cek('Aspek dua kategori Layak', $aspekDuaRekap !== null && ($aspekDuaRekap['kategori']['nama'] ?? '') === 'Layak');

cek('Rekap butir memuat 4 baris', count($rekap['butir']) === 4);

$butirPertama = $rekap['butir'][0];
cek('Butir pertama rata skor 4,67', $butirPertama['rata_skor'] === 4.67);
cek('Butir pertama total aktual 14', $butirPertama['total_aktual'] === 14.0);
cek('Butir pertama persentase 93,33', $butirPertama['persentase'] === 93.33);

// ---------------------------------------------------------------------------
// Hasil satu responden.
// ---------------------------------------------------------------------------
$hasilR3 = $service->hasilResponden($angketId, $idResponden[2]);

cek('Hasil responden R3 ditemukan', $hasilR3 !== null);
cek('Hasil R3 persentase 70', $hasilR3 !== null && $hasilR3['persentase'] === 70.0);
cek('Hasil R3 kategori Layak', $hasilR3 !== null && ($hasilR3['kategori']['nama'] ?? '') === 'Layak');
cek('Hasil R3 memiliki 2 aspek', $hasilR3 !== null && count($hasilR3['aspek']) === 2);
cek('Hasil R3 skor butir pertama 5', $hasilR3 !== null && $hasilR3['aspek'][0]['butir'][0]['skor'] === 5);
cek('Hasil responden angket lain = null', $service->hasilResponden($angketId + 99999, $idResponden[0]) === null);

// ---------------------------------------------------------------------------
// Penyimpanan jawaban.
// ---------------------------------------------------------------------------
$daftarDraf = $service->daftarAngketPenilai($userId);
$idDraf     = array_map(static fn (array $item): int => (int) $item['id'], $daftarDraf);
cek('Angket draf belum tampil pada penilai', ! in_array($angketId, $idDraf, true));

$skorLengkap = [];

foreach ($butir as $itemId) {
    $skorLengkap[$itemId] = 5;
}

$gagalDraf = $service->simpan($angketId, $userId, $nama, $skorLengkap);
cek('Angket draf tidak dapat diisi', $gagalDraf['berhasil'] === false && $gagalDraf['responden_id'] === null);

$angketModel->update($angketId, ['status' => 'aktif']);

$daftarAktif = $service->daftarAngketPenilai($userId);
$barisAktif  = null;

foreach ($daftarAktif as $item) {
    if ((int) $item['id'] === $angketId) {
        $barisAktif = $item;
    }
}

cek('Angket aktif tampil pada penilai', $barisAktif !== null);
cek('Angket aktif belum diisi pengguna', $barisAktif !== null && $barisAktif['sudah_diisi'] === false);

$kurang = $skorLengkap;
unset($kurang[$butir[0]]);
$gagalKurang = $service->simpan($angketId, $userId, $nama, $kurang);
cek('Jawaban tidak lengkap ditolak', $gagalKurang['berhasil'] === false);

$lebih = $skorLengkap;
$lebih[$butir[0]] = 9;
$gagalLebih = $service->simpan($angketId, $userId, $nama, $lebih);
cek('Skor di luar skala ditolak', $gagalLebih['berhasil'] === false);

$berhasil = $service->simpan($angketId, $userId, $nama, $skorLengkap, 'Masukan penguji.', true);
cek('Jawaban lengkap berhasil disimpan', $berhasil['berhasil'] === true && $berhasil['responden_id'] !== null);

$ulang = $service->simpan($angketId, $userId, $nama, $skorLengkap);
cek('Pengisian ganda ditolak', $ulang['berhasil'] === false);

$rekapSetelah = $service->rekap($angketId);
cek('Rekap bertambah menjadi 4 responden', $rekapSetelah['jumlah_responden'] === 4);
cek('Responden anonim ditampilkan tanpa nama', in_array('Responden Anonim', array_column($rekapSetelah['baris'], 'nama_tampil'), true));
cek('Persentase gabungan menjadi 70/80 = 87,5', $rekapSetelah['persentase'] === 87.5);
cek('Kategori gabungan tetap Sangat Layak', ($rekapSetelah['kategori']['nama'] ?? '') === 'Sangat Layak');

$barisAktifSetelah = null;

foreach ($service->daftarAngketPenilai($userId) as $item) {
    if ((int) $item['id'] === $angketId) {
        $barisAktifSetelah = $item;
    }
}

cek('Daftar penilai menandai sudah diisi', $barisAktifSetelah !== null && $barisAktifSetelah['sudah_diisi'] === true);
cek('Daftar penilai menampilkan persentase 100', $barisAktifSetelah !== null && $barisAktifSetelah['persentase'] === 100.0);

$riwayat = $service->riwayatPenilai($userId);
$adaRiwayat = false;

foreach ($riwayat as $item) {
    if ((int) $item['angket_id'] === $angketId) {
        $adaRiwayat = (int) $item['is_anonim'] === 1
            && $item['persentase'] === 100.0
            && ($item['kategori']['nama'] ?? '') === 'Sangat Layak';
    }
}

cek('Riwayat penilai memuat hasil pengisian', $adaRiwayat);

// Angket kelompok guru tidak boleh diisi lewat area penilai.
$angketGuruId = (int) $angketModel->insert([
    'kode'               => 'UJI7-002',
    'judul'              => 'UJI FASE 7 Angket Guru',
    'deskripsi'          => 'Data uji kelompok guru.',
    'kelompok_responden' => 'guru',
    'status'             => 'aktif',
    'is_demo'            => 0,
]);

$gagalGuru = $service->simpan($angketGuruId, $userId, $nama, []);
cek('Angket kelompok guru ditolak area penilai', $gagalGuru['berhasil'] === false);

$hasilTidakAda = $service->hasilResponden($angketId, 99999999);
cek('Hasil responden tidak dikenal = null', $hasilTidakAda === null);

// ---------------------------------------------------------------------------
// Instrumen angket untuk keempat kelompok responden.
// ---------------------------------------------------------------------------
$instrumenMap = [];

foreach ((new AngketModel())->like('kode', 'AM-%', 'after')->findAll() as $barisInstrumen) {
    $instrumenMap[(string) $barisInstrumen['kelompok_responden']] = $barisInstrumen;
}

cek('Instrumen ahli materi tersedia', isset($instrumenMap['ahli_materi']));
cek('Instrumen ahli media tersedia', isset($instrumenMap['ahli_media']));
cek('Instrumen guru tersedia', isset($instrumenMap['guru']));
cek('Instrumen siswa tersedia', isset($instrumenMap['siswa']));

$artefakKelompok = [
    'ahli_materi' => ['kode' => 'AM-01', 'fokus' => 'Substansi dan isi materi'],
    'ahli_media'  => ['kode' => 'AM-02', 'fokus' => 'Desain, tampilan, navigasi, dan fungsionalitas media'],
    'guru'        => ['kode' => 'AM-03', 'fokus' => 'Kepraktisan dan kesesuaian penggunaan produk'],
    'siswa'       => ['kode' => 'AM-04', 'fokus' => 'Kemudahan, daya tarik, dan pengalaman penggunaan'],
];

foreach ($artefakKelompok as $kelompok => $artefak) {
    $instrumen = $instrumenMap[$kelompok] ?? null;

    if ($instrumen === null) {
        cek("Instrumen {$kelompok} ditemukan", false);

        continue;
    }

    cek("Instrumen {$kelompok} bernilai {$artefak['kode']}", (string) $instrumen['kode'] === $artefak['kode']);
    cek("Interpretasi {$kelompok} memiliki fokus kelompok", (string) $service->interpretasi(50.0, $kelompok)['fokus'] === $artefak['fokus']);
}

// ---------------------------------------------------------------------------
// Interpretasi dinamis seluruh kategori kelayakan untuk keempat kelompok.
// ---------------------------------------------------------------------------
$nilaiKategori = [
    'Sangat Layak' => 90.0,
    'Layak'         => 70.0,
    'Cukup Layak'  => 50.0,
    'Kurang Layak' => 30.0,
    'Tidak Layak'  => 10.0,
];

$kebutuhanFokus = [
    'ahli_materi' => ['Substansi', 'materi'],
    'ahli_media'  => ['Desain', 'media'],
    'guru'        => ['Kepraktisan', 'produk'],
    'siswa'       => ['Kemudahan', 'daya tarik'],
];

foreach (array_keys($artefakKelompok) as $kelompok) {
    foreach ($nilaiKategori as $namaKategori => $persenKategori) {
        $hasilInterpretasi = $service->interpretasi($persenKategori, $kelompok);

        cek("Interpretasi kategori {$namaKategori} untuk {$kelompok} memiliki teks", trim((string) $hasilInterpretasi['teks']) !== '');
        cek("Interpretasi kategori {$namaKategori} untuk {$kelompok} memakai nama kategori", (string) $hasilInterpretasi['nama_kategori'] === $namaKategori);
        cek(
            "Interpretasi kategori {$namaKategori} untuk {$kelompok} berfokus pada induksi kelompok",
            str_contains((string) $hasilInterpretasi['teks'], $kebutuhanFokus[$kelompok][0])
        );
    }
}

// ---------------------------------------------------------------------------
// Bersihkan data uji.
// ---------------------------------------------------------------------------
bersihkanUjiFase7($db);

echo PHP_EOL . 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit($jumlahGagal > 0 ? 1 : 0);
