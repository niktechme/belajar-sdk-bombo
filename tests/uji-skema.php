<?php
/**
 * Uji skema basis data Fase 5 (LANGKAH 5A).
 *
 * Memastikan hasil migrasi Fase 5A benar-benar terpasang pada basis data:
 * 1. Tabel dan kolom baru tersedia dengan tipe serta aturan NULL yang benar.
 * 2. Daftar ENUM (tipe soal, status percobaan, aturan penampilkan hasil)
 *    sesuai ketentuan.
 * 3. Aturan kunci asing (ON DELETE) sesuai ketentuan: RESTRICT untuk
 *    kuis terhadap tahun ajaran dan untuk jawaban terhadap soal, SET NULL
 *    untuk materi dan opsi jawaban, CASCADE untuk tabel anak.
 * 4. Batasan UNIQUE yang melindungi data jawaban tetap tersedia.
 *
 * Pemakaian:
 *     php tests/uji-skema.php
 */

$akar = dirname(__DIR__);

require $akar . '/tests/lib/koneksi.php';

$koneksi = koneksiBasisData();

$masalah = [];
$jumlahCek = 0;

/**
 * Menjalankan pemeriksaan dan mencatat hasilnya.
 */
function cek(string $nama, bool $kondisi, string $keterangan = ''): void
{
    global $masalah, $jumlahCek;

    $jumlahCek++;

    if (! $kondisi) {
        $masalah[] = $nama . ($keterangan === '' ? '' : ' — ' . $keterangan);
    }
}

/**
 * Mengambil daftar kolom sebuah tabel.
 *
 * @return array<string, array<string, mixed>>
 */
function ambilKolom(mysqli $koneksi, string $tabel): array
{
    $hasil  = $koneksi->query("SHOW COLUMNS FROM `{$tabel}`");
    $kolom  = [];

    if (! $hasil) {
        return $kolom;
    }

    while ($baris = $hasil->fetch_assoc()) {
        $kolom[$baris['Field']] = $baris;
    }

    return $kolom;
}

/**
 * Memeriksa keberadaan tabel.
 */
function cekTabel(mysqli $koneksi, string $tabel): bool
{
    $hasil = $koneksi->query(
        "SELECT COUNT(*) AS jumlah FROM information_schema.TABLES "
        . "WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$tabel}'"
    );

    return (int) ($hasil->fetch_assoc()['jumlah'] ?? 0) > 0;
}

/**
 * Memeriksa aturan kunci asing.
 *
 * @return array<string, array<string, string>>
 */
function ambilForeignKey(mysqli $koneksi): array
{
    $hasil = $koneksi->query(
        'SELECT rc.TABLE_NAME, rc.CONSTRAINT_NAME, rc.UPDATE_RULE, rc.DELETE_RULE, rc.REFERENCED_TABLE_NAME '
        . 'FROM information_schema.REFERENTIAL_CONSTRAINTS rc '
        . 'WHERE rc.CONSTRAINT_SCHEMA = DATABASE()'
    );

    $daftar = [];

    if (! $hasil) {
        return $daftar;
    }

    while ($baris = $hasil->fetch_assoc()) {
        $daftar[$baris['CONSTRAINT_NAME']] = $baris;
    }

    return $daftar;
}

/**
 * Memeriksa daftar indeks UNIQUE sebuah tabel.
 *
 * @return list<string>
 */
function ambilUnik(mysqli $koneksi, string $tabel): array
{
    $hasil = $koneksi->query("SHOW INDEX FROM `{$tabel}`");
    $grup  = [];

    if (! $hasil) {
        return [];
    }

    while ($baris = $hasil->fetch_assoc()) {
        if ((int) $baris['Non_unique'] !== 0) {
            continue;
        }

        $grup[$baris['Key_name']][(int) $baris['Seq_in_index']] = $baris['Column_name'];
    }

    $hasilAkhir = [];

    foreach ($grup as $nama => $kolom) {
        ksort($kolom);

        $hasilAkhir[] = $nama . '(' . implode(',', $kolom) . ')';
    }

    return $hasilAkhir;
}

// ---------------------------------------------------------------------------
// 1. Tabel wajib tersedia.
// ---------------------------------------------------------------------------
$tabelWajib = ['soal', 'soal_opsi', 'soal_kunci', 'kuis', 'kuis_soal', 'percobaan', 'percobaan_jawaban'];

foreach ($tabelWajib as $tabel) {
    cek('Tabel `' . $tabel . '` tersedia', cekTabel($koneksi, $tabel));
}

// ---------------------------------------------------------------------------
// 2. Kolom baru dengan tipe dan aturan NULL yang benar.
// ---------------------------------------------------------------------------
/**
 * Daftar pemeriksaan kolom: tabel => [kolom => [tipe, boleh null, bawaan]].
 */
$periksaKolom = [
    'soal' => [
        'jenis' => ['enum', false, 'pilihan_ganda'],
        'bobot' => ['decimal(5,2)', false, '1.00'],
    ],
    'soal_opsi' => [
        'urutan' => ['int unsigned', false, '1'],
    ],
    'soal_kunci' => [
        'id'          => ['int unsigned', false, null],
        'soal_id'     => ['int unsigned', false, null],
        'kunci'       => ['varchar(255)', false, null],
        'is_demo'     => ['tinyint(1)', false, '0'],
        'created_at'  => ['datetime', true, null],
        'updated_at'  => ['datetime', true, null],
    ],
    'kuis' => [
        'tahun_ajaran_id' => ['int unsigned', false, null],
        'materi_id'       => ['int unsigned', true, null],
        'acak_opsi'       => ['tinyint(1)', false, '0'],
        'tampilkan_hasil'  => ['enum', false, 'setelah'],
        'skor_per_soal'    => ['decimal(5,2)', false, '0.00'],
    ],
    'kuis_soal' => [
        'skor' => ['decimal(5,2)', false, '1.00'],
    ],
    'percobaan' => [
        'status'      => ['enum', false, 'berjalan'],
        'batas_waktu' => ['datetime', true, null],
        'nilai'       => ['decimal(5,2)', false, '0.00'],
    ],
    'percobaan_jawaban' => [
        'urutan_soal'   => ['int unsigned', false, '0'],
        'urutan_opsi'   => ['int unsigned', true, null],
        'jawaban_teks'  => ['text', true, null],
        'catatan_guru'  => ['text', true, null],
        'dinilai_oleh'  => ['int unsigned', true, null],
        'dinilai_pada'  => ['datetime', true, null],
        'opsi_id'       => ['int unsigned', true, null],
        'skor'          => ['decimal(5,2)', false, '0.00'],
    ],
];

foreach ($periksaKolom as $tabel => $kolomWajib) {
    $kolom = ambilKolom($koneksi, $tabel);

    foreach ($kolomWajib as $nama => [$tipe, $bolehNull, $bawaan]) {
        if (! isset($kolom[$nama])) {
            cek("Kolom `{$tabel}`.`{$nama}` tersedia", false, 'kolom tidak ada');

            continue;
        }

        $tipeHarus = strtolower($kolom[$nama]['Type']);

        // Tipe ENUM diperiksa terpisah (daftar nilainya diuji pada bagian 3).
        $tipeCocok = $tipe === 'enum'
            ? str_starts_with($tipeHarus, 'enum(')
            : $tipeHarus === strtolower($tipe);

        cek(
            "Tipe kolom `{$tabel}`.`{$nama}` = {$tipe}",
            $tipeCocok,
            'sekarang ' . $tipeHarus . ', harus ' . $tipe
        );

        $nullHarus = $bolehNull ? 'YES' : 'NO';

        cek(
            "Aturan NULL kolom `{$tabel}`.`{$nama}` = {$nullHarus}",
            $kolom[$nama]['Null'] === $nullHarus,
            'sekarang ' . $kolom[$nama]['Null']
        );

        if ($bawaan !== null) {
            $bawaanSekarang = $kolom[$nama]['Default'];

            cek(
                "Nilai bawaan kolom `{$tabel}`.`{$nama}` = {$bawaan}",
                (string) $bawaanSekarang === (string) $bawaan,
                'sekarang ' . var_export($bawaanSekarang, true)
            );
        }
    }
}

// ---------------------------------------------------------------------------
// 3. Daftar ENUM sesuai ketentuan.
// ---------------------------------------------------------------------------
$enumHarus = [
    'soal.jenis' => ['pilihan_ganda', 'benar_salah', 'isian', 'esai'],
    'kuis.tampilkan_hasil' => ['tidak', 'segera', 'setelah'],
    'percobaan.status' => ['berjalan', 'selesai', 'habis_waktu', 'menunggu_penilaian', 'dinilai'],
];

foreach ($enumHarus as $tujuan => $daftar) {
    [$tabel, $nama] = explode('.', $tujuan);

    $kolom = ambilKolom($koneksi, $tabel);

    if (! isset($kolom[$nama])) {
        cek("ENUM `{$tujuan}` tersedia", false, 'kolom tidak ada');

        continue;
    }

    $tipe = $kolom[$nama]['Type'];

    if (! preg_match('/^enum\((.*)\)$/i', $tipe, $cocok)) {
        cek("ENUM `{$tujuan}` memiliki daftar nilai", false, 'tipe ' . $tipe);

        continue;
    }

    $nilaiTersedia = array_map(
        static fn (string $v): string => trim($v, "'"),
        explode(',', $cocok[1])
    );

    cek(
        'ENUM `' . $tujuan . '` memuat nilai ' . implode(', ', $daftar),
        $nilaiTersedia === $daftar,
        'sekarang ' . implode(', ', $nilaiTersedia)
    );
}

// ---------------------------------------------------------------------------
// 4. Aturan kunci asing (ON DELETE).
// ---------------------------------------------------------------------------
$foreignKey = ambilForeignKey($koneksi);

/**
 * Aturan kunci asing yang wajib berlaku.
 */
$aturanForeignKey = [
    'kuis_tahun_ajaran_id_foreign'          => ['kuis', 'RESTRICT', 'tahun_ajaran'],
    'kuis_materi_id_foreign'                => ['kuis', 'SET NULL', 'materi'],
    'kuis_pasangan_id_foreign'              => ['kuis', 'SET NULL', 'kuis'],
    'soal_kunci_soal_id_foreign'            => ['soal_kunci', 'CASCADE', 'soal'],
    'soal_opsi_soal_id_foreign'             => ['soal_opsi', 'CASCADE', 'soal'],
    'kuis_soal_kuis_id_foreign'             => ['kuis_soal', 'CASCADE', 'kuis'],
    'kuis_soal_soal_id_foreign'             => ['kuis_soal', 'RESTRICT', 'soal'],
    'percobaan_kuis_id_foreign'             => ['percobaan', 'CASCADE', 'kuis'],
    'percobaan_siswa_id_foreign'            => ['percobaan', 'CASCADE', 'siswa'],
    'percobaan_jawaban_percobaan_id_foreign' => ['percobaan_jawaban', 'CASCADE', 'percobaan'],
    'percobaan_jawaban_soal_id_foreign'     => ['percobaan_jawaban', 'RESTRICT', 'soal'],
    'percobaan_jawaban_opsi_id_foreign'     => ['percobaan_jawaban', 'SET NULL', 'soal_opsi'],
    'percobaan_jawaban_dinilai_oleh_foreign' => ['percobaan_jawaban', 'SET NULL', 'users'],
];

foreach ($aturanForeignKey as $nama => [$tabel, $aturan, $rujukan]) {
    if (! isset($foreignKey[$nama])) {
        cek("Kunci asing `{$nama}` tersedia", false, 'constraint tidak ditemukan');

        continue;
    }

    cek(
        "ON DELETE `{$nama}` = {$aturan}",
        $foreignKey[$nama]['DELETE_RULE'] === $aturan,
        'sekarang ' . $foreignKey[$nama]['DELETE_RULE']
    );

    cek(
        "Tabel rujukan `{$nama}` = {$rujukan}",
        $foreignKey[$nama]['REFERENCED_TABLE_NAME'] === $rujukan,
        'sekarang ' . $foreignKey[$nama]['REFERENCED_TABLE_NAME']
    );
}

// ---------------------------------------------------------------------------
// 5. Batasan UNIQUE yang melindungi data jawaban.
// ---------------------------------------------------------------------------
$unikHarus = [
    'soal_kunci'        => ['soal_id,kunci'],
    'percobaan_jawaban' => ['percobaan_id,soal_id'],
    'kuis_soal'         => ['kuis_id,soal_id'],
    'soal_opsi'         => ['soal_id,label'],
];

foreach ($unikHarus as $tabel => $harus) {
    $unik = ambilUnik($koneksi, $tabel);

    $ditemukan = false;

    foreach ($unik as $nama) {
        if (str_contains($nama, '(' . $harus[0] . ')')) {
            $ditemukan = true;
        }
    }

    cek("Batasan UNIQUE `{$tabel}`({$harus[0]}) tersedia", $ditemukan, implode(', ', $unik));
}

// ---------------------------------------------------------------------------
// 6. Jumlah migrasi Fase 5A tercatat.
// ---------------------------------------------------------------------------
$hasil = $koneksi->query(
    "SELECT COUNT(*) AS jumlah FROM migrations WHERE version BETWEEN '2026-01-05-000033' AND '2026-01-05-000036'"
);

$jumlahMigrasi = (int) ($hasil->fetch_assoc()['jumlah'] ?? 0);

cek('Empat migrasi Fase 5A tercatat', $jumlahMigrasi === 4, 'tercatat ' . $jumlahMigrasi);

// ---------------------------------------------------------------------------
// 7. Indeks urutan materi benar-benar dibuat (migrasi 000030 dan 000037).
// ---------------------------------------------------------------------------
$indeksMateri = $koneksi->query(
    "SELECT COUNT(*) AS jumlah FROM information_schema.STATISTICS "
    . "WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'materi' AND INDEX_NAME = 'materi_urutan_index'"
);

$kolomIndeks = (int) ($indeksMateri->fetch_assoc()['jumlah'] ?? 0);

cek('Indeks materi_urutan_index tersedia', $kolomIndeks === 3, 'kolom indeks ' . $kolomIndeks);

// ---------------------------------------------------------------------------
// Hasil.
// ---------------------------------------------------------------------------
$jumlahGagal = count($masalah);

if ($masalah === []) {
    echo 'Seluruh pemeriksaan skema Fase 5 lulus (' . $jumlahCek . ' pemeriksaan).' . PHP_EOL;
    echo 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

    exit(0);
}

echo 'MASALAH SKEMA (' . $jumlahCek . ' pemeriksaan, ' . $jumlahGagal . ' gagal):' . PHP_EOL;

foreach ($masalah as $m) {
    echo '  - ' . $m . PHP_EOL;
}

echo 'Total pemeriksaan: ' . $jumlahCek . ', gagal: ' . $jumlahGagal . PHP_EOL;

exit(1);
