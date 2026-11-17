<#
    Uji autosave pilihan ganda pada kuis dengan opsi teracak.

    Cakupan:
    - Kode permutasi opsi (`percobaan_jawaban.urutan_opsi`) tersimpan dan
      sama dengan urutan opsi yang tampil pada halaman pengerjaan.
    - Autosave tidak mengubah kode permutasi yang sudah tersimpan.
    - Urutan opsi tetap sama saat halaman pengerjaan dimuat ulang dan pada
      halaman hasil siswa.

    Prasyarat: server pengembangan berjalan (php spark serve).

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\uji-opsi-teracak.ps1
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Opsi Teracak - Autosave dan Konsistensi Urutan'

$akar = Split-Path -Parent $PSScriptRoot

function Ambil-Token-Baru {
    param([System.Net.CookieContainer]$Cookies)

    $respons = Invoke-Http 'GET' "$script:BaseUrl/csrf-token" $null $Cookies

    if ($respons.Status -ne 200) {
        return $null
    }

    try {
        return ($respons.Html | ConvertFrom-Json).csrf_hash
    } catch {
        return $null
    }
}

function Jalankan-PhpSementara {
    <#
        Menjalankan kode PHP dari berkas sementara agar tanda kutip di dalam
        kode tidak diubah oleh PowerShell saat memakai `php -r`.
    #>
    param(
        [string]$Kode,
        [string[]]$Argumen = @()
    )

    $berkas = Join-Path $env:TEMP ('uji-opsi-teracak-' + [guid]::NewGuid().ToString('N') + '.php')

    if (-not $Kode.TrimStart().StartsWith('<?php')) {
        $Kode = "<?php`n" + $Kode
    }

    [System.IO.File]::WriteAllText($berkas, $Kode, (New-Object System.Text.UTF8Encoding($false)))

    $keluaran = & php $berkas @Argumen
    Remove-Item $berkas -Force -ErrorAction SilentlyContinue

    return $keluaran
}

function Ambil-Label {
    param(
        [string]$Html,
        [string]$Pola
    )

    return @([regex]::Matches($Html, $Pola) | ForEach-Object { $_.Groups[1].Value })
}

# 1. Siapkan kuis pilihan ganda dengan opsi teracak.
$kodeSiap = @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();

$guru = $k->query("SELECT g.id FROM guru g JOIN users u ON u.id = g.user_id WHERE u.username = 'guru1' LIMIT 1")->fetch_assoc();
$siswa = $k->query("SELECT s.id, s.kelas_id FROM siswa s JOIN users u ON u.id = s.user_id WHERE u.username = 'siswa1' LIMIT 1")->fetch_assoc();
$tahun = $k->query("SELECT id FROM tahun_ajaran WHERE is_active = 1 ORDER BY id ASC LIMIT 1")->fetch_assoc();

if (! $guru || ! $siswa || ! $tahun) {
    echo json_encode(['galat' => 'Data demo guru1/siswa1/tahun ajaran tidak lengkap.']);

    exit(0);
}

$pengampu = $k->query(
    'SELECT mapel_id, kelas_id FROM pengampu WHERE guru_id = ' . (int) $guru['id']
    . ' AND kelas_id = ' . (int) $siswa['kelas_id'] . ' ORDER BY id ASC LIMIT 1'
)->fetch_assoc();

if (! $pengampu) {
    echo json_encode(['galat' => 'guru1 tidak mengampu kelas siswa1.']);

    exit(0);
}

$judul = 'UJI-OPSI-TERACAK-' . strtoupper(bin2hex(random_bytes(4)));
$now   = date('Y-m-d H:i:s');

$stmt = $k->prepare(
    "INSERT INTO soal (mapel_id, kelas_id, materi_id, guru_id, jenis, pertanyaan, gambar, pembahasan, tingkat_kesukaran, bobot, is_demo, created_at, updated_at) "
    . "VALUES (?, ?, NULL, ?, 'pilihan_ganda', ?, '', 'Pembahasan uji opsi teracak.', 2, 1.00, 0, ?, ?)"
);
$pertanyaan = 'Soal uji opsi teracak: pilih jawaban yang benar.';
$mapelId    = (int) $pengampu['mapel_id'];
$kelasId    = (int) $pengampu['kelas_id'];
$guruId     = (int) $guru['id'];
$stmt->bind_param('iiisss', $mapelId, $kelasId, $guruId, $pertanyaan, $now, $now);
$stmt->execute();
$soalId = (int) $k->insert_id;
$stmt->close();

$opsi = [
    ['label' => 'A', 'isi' => 'Pilihan pertama', 'kunci' => 0],
    ['label' => 'B', 'isi' => 'Pilihan kedua', 'kunci' => 0],
    ['label' => 'C', 'isi' => 'Pilihan ketiga', 'kunci' => 1],
    ['label' => 'D', 'isi' => 'Pilihan keempat', 'kunci' => 0],
];

$urutan = 1;

foreach ($opsi as $data) {
    $stmt = $k->prepare(
        "INSERT INTO soal_opsi (soal_id, label, isi, is_kunci, urutan, created_at, updated_at, is_demo) "
        . "VALUES (?, ?, ?, ?, ?, ?, ?, 0)"
    );
    $kunci = (int) $data['kunci'];
    $stmt->bind_param('issiiss', $soalId, $data['label'], $data['isi'], $kunci, $urutan, $now, $now);
    $stmt->execute();
    $stmt->close();
    $urutan++;
}

$stmt = $k->prepare(
    "INSERT INTO kuis (judul, mapel_id, kelas_id, guru_id, jenis, pasangan_id, deskripsi, durasi_menit, acak_soal, jumlah_soal, batas_percobaan, skor_per_soal, tanggal_mulai, tanggal_selesai, status, created_at, updated_at, is_demo, tahun_ajaran_id, materi_id, acak_opsi, tampilkan_hasil) "
    . "VALUES (?, ?, ?, ?, 'latihan', NULL, 'Uji opsi teracak.', 0, 0, 1, 1, 1.00, NULL, NULL, 'dipublikasikan', ?, ?, 0, ?, NULL, 1, 'segera')"
);
$tahunId = (int) $tahun['id'];
$stmt->bind_param('siiissi', $judul, $mapelId, $kelasId, $guruId, $now, $now, $tahunId);
$stmt->execute();
$kuisId = (int) $k->insert_id;
$stmt->close();

$stmt = $k->prepare(
    "INSERT INTO kuis_soal (kuis_id, soal_id, urutan, skor, created_at, updated_at, is_demo) "
    . "VALUES (?, ?, 1, 1.00, ?, ?, 0)"
);
$stmt->bind_param('iiss', $kuisId, $soalId, $now, $now);
$stmt->execute();
$stmt->close();

$kunciId = 0;
$daftarOpsi = [];

$hasil = $k->query('SELECT id, label, is_kunci FROM soal_opsi WHERE soal_id = ' . $soalId . ' ORDER BY urutan ASC, id ASC');

while ($baris = $hasil->fetch_assoc()) {
    $daftarOpsi[] = ['id' => (int) $baris['id'], 'label' => $baris['label']];

    if ((int) $baris['is_kunci'] === 1) {
        $kunciId = (int) $baris['id'];
    }
}

echo json_encode([
    'kuis_id'      => $kuisId,
    'soal_id'      => $soalId,
    'kunci_id'     => $kunciId,
    'judul'        => $judul,
    'pertanyaan'   => $pertanyaan,
    'daftar_opsi'  => $daftarOpsi,
]);
'@

$kodeSiap = $kodeSiap.Replace('__AKAR__', ($akar -replace '\\', '/'))
$info     = (Jalankan-PhpSementara $kodeSiap) | ConvertFrom-Json

if ($null -eq $info -or $info.PSObject.Properties.Name -contains 'galat') {
    $pesan = if ($null -eq $info) { 'tidak ada keluaran' } else { $info.galat }
    Uji-Cek 'Data uji opsi teracak tersedia' $false $pesan
    Selesai-Uji
}

$labelAsli = @($info.daftar_opsi | ForEach-Object { $_.label })

Uji-Cek 'Kuis uji memiliki empat opsi' ($labelAsli.Count -eq 4) "jumlah: $($labelAsli.Count)"

# 2. Siswa memulai percobaan.
$siswaLogin = Masuk-Akun 'siswa1' @('siswa123', 'uji12345') 'siswa'
Uji-Cek 'Siswa berhasil masuk' ($null -ne $siswaLogin.Response -and $siswaLogin.Response.Status -in @(302, 303)) 'gagal masuk'

$tokenMulai = Ambil-Token-Baru $siswaLogin.Cookies
$mulai      = Invoke-Http 'POST' "$script:BaseUrl/siswa/kuis/mulai/$($info.kuis_id)" @{
    csrf_token_name = $tokenMulai
} $siswaLogin.Cookies

$percobaanId = 0

if ($mulai.Location -match '/siswa/kuis/kerjakan/(\d+)') {
    $percobaanId = [int] $matches[1]
}

Uji-Cek 'Siswa dapat memulai percobaan' ($mulai.Status -in @(302, 303) -and $percobaanId -gt 0) "(status $($mulai.Status), lokasi $($mulai.Location))"

if ($percobaanId -le 0) {
    Selesai-Uji
}

# 3. Halaman pengerjaan menampilkan opsi sesuai kode permutasi tersimpan.
$halamanKerja = Invoke-Http 'GET' "$script:BaseUrl/siswa/kuis/kerjakan/$percobaanId" $null $siswaLogin.Cookies
Uji-Cek 'Halaman pengerjaan dapat dibuka' ($halamanKerja.Status -eq 200) "(status $($halamanKerja.Status))"

$kodeKerja = ''

if ($halamanKerja.Html -match 'data-urutan-opsi="([^"]*)"') {
    $kodeKerja = $matches[1]
}

$urutanSoal = '1'

if ($halamanKerja.Html -match 'data-urutan="([^"]*)"') {
    $urutanSoal = $matches[1]
}

$labelKerja = Ambil-Label $halamanKerja.Html 'badge badge-light border mr-2">([A-D])</span>'

Uji-Cek 'Halaman pengerjaan menampilkan empat opsi' ($labelKerja.Count -eq 4) "jumlah: $($labelKerja.Count)"
Uji-Cek 'Kode permutasi opsi tersedia di halaman pengerjaan' ($kodeKerja -ne '' -and [int] $kodeKerja -ge 1) "kode: '$kodeKerja'"

$kodeSql = @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$stmt = $k->prepare('SELECT urutan_opsi FROM percobaan_jawaban WHERE percobaan_id = ? AND soal_id = ? LIMIT 1');
$percobaanId = (int) $argv[1];
$soalId      = (int) $argv[2];
$stmt->bind_param('ii', $percobaanId, $soalId);
$stmt->execute();
$baris = $stmt->get_result()->fetch_assoc();

echo $baris === null || $baris['urutan_opsi'] === null ? '' : (int) $baris['urutan_opsi'];
'@

$kodeSql = $kodeSql.Replace('__AKAR__', ($akar -replace '\\', '/'))
$kodeDb  = [string] (Jalankan-PhpSementara $kodeSql @([string] $percobaanId, [string] $info.soal_id))

Uji-Cek 'Kode permutasi tersimpan di basis data' ($kodeDb -ne '' -and [int] $kodeDb -ge 1) "kode: '$kodeDb'"
Uji-Cek 'Kode permutasi basis data sama dengan halaman pengerjaan' ($kodeDb -ne '' -and $kodeDb -eq $kodeKerja) "halaman: '$kodeKerja', basis data: '$kodeDb'"

# 4. Urutan halaman harus sesuai hasil pengurutan kode permutasi.
$kodeUrut = @'
require '__AKAR__/vendor/autoload.php';
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$kode   = $argv[1] === '' ? null : (int) $argv[1];
$soalId = (int) $argv[2];

$stmt = $k->prepare('SELECT id, label, isi, urutan FROM soal_opsi WHERE soal_id = ? ORDER BY urutan ASC, id ASC');
$stmt->bind_param('i', $soalId);
$stmt->execute();
$hasil = $stmt->get_result();
$opsi  = [];

while ($baris = $hasil->fetch_assoc()) {
    $opsi[] = $baris;
}

$urut = App\Services\PercobaanService::urutkanOpsi($opsi, $kode);

echo implode(',', array_map(static fn (array $baris): string => (string) $baris['label'], $urut));
'@

$kodeUrut       = $kodeUrut.Replace('__AKAR__', ($akar -replace '\\', '/'))
$urutanMenurut  = [string] (Jalankan-PhpSementara $kodeUrut @($kodeDb, [string] $info.soal_id))
$urutanHalaman  = $labelKerja -join ','

Uji-Cek 'Urutan halaman pengerjaan sesuai kode permutasi' ($urutanMenurut -eq $urutanHalaman) "diharapkan: '$urutanMenurut', halaman: '$urutanHalaman'"
Uji-Cek 'Urutan opsi adalah permutasi lengkap' ((($labelKerja | Sort-Object) -join ',') -eq 'A,B,C,D') (($labelKerja -join ','))

# 5. Autosave jawaban pilihan ganda.
$tokenJawab = Ambil-Token-Baru $siswaLogin.Cookies
$jawab      = Invoke-Http 'POST' "$script:BaseUrl/siswa/kuis/jawab/$percobaanId" @{
    soal_id         = $info.soal_id
    opsi_id         = $info.kunci_id
    durasi_detik    = '5'
    urutan_soal     = $urutanSoal
    urutan_opsi     = $kodeKerja
    csrf_token_name = $tokenJawab
} $siswaLogin.Cookies

$jawabanJson = $null

try {
    $jawabanJson = $jawab.Html | ConvertFrom-Json
} catch {
    $jawabanJson = $null
}

Uji-Cek 'Autosave jawaban berhasil' ($jawab.Status -eq 200 -and $null -ne $jawabanJson -and $jawabanJson.sukses -eq $true) "(status $($jawab.Status))"

$kodeDbSetelah = [string] (Jalankan-PhpSementara $kodeSql @([string] $percobaanId, [string] $info.soal_id))

Uji-Cek 'Autosave tidak mengubah kode permutasi' ($kodeDbSetelah -eq $kodeDb) "sebelum: '$kodeDb', sesudah: '$kodeDbSetelah'"

$halamanKerjaUlang = Invoke-Http 'GET' "$script:BaseUrl/siswa/kuis/kerjakan/$percobaanId" $null $siswaLogin.Cookies
$labelKerjaUlang   = Ambil-Label $halamanKerjaUlang.Html 'badge badge-light border mr-2">([A-D])</span>'
$urutanKerjaUlang  = $labelKerjaUlang -join ','

Uji-Cek 'Urutan opsi tetap setelah halaman dimuat ulang' ($urutanKerjaUlang -eq $urutanHalaman) "awal: '$urutanHalaman', ulang: '$urutanKerjaUlang'"

# 6. Selesaikan percobaan dan periksa halaman hasil.
$tokenSelesai = Ambil-Token-Baru $siswaLogin.Cookies
$selesai      = Invoke-Http 'POST' "$script:BaseUrl/siswa/kuis/selesai/$percobaanId" @{
    csrf_token_name = $tokenSelesai
} $siswaLogin.Cookies

Uji-Cek 'Siswa dapat mengumpulkan jawaban' ($selesai.Status -in @(302, 303)) "(status $($selesai.Status))"

$halamanHasil = Invoke-Http 'GET' "$script:BaseUrl/siswa/kuis/hasil/$percobaanId" $null $siswaLogin.Cookies
Uji-Cek 'Halaman hasil dapat dibuka (tampilkan_hasil=segera)' ($halamanHasil.Status -eq 200 -and $halamanHasil.Html -match 'Hasil Pengerjaanmu') "(status $($halamanHasil.Status))"

$labelHasil   = Ambil-Label $halamanHasil.Html 'font-weight-bold mr-2">([A-D])\.</span>'
$urutanHasil  = $labelHasil -join ','

Uji-Cek 'Halaman hasil menampilkan empat opsi' ($labelHasil.Count -eq 4) "jumlah: $($labelHasil.Count)"
Uji-Cek 'Urutan opsi halaman hasil sama dengan halaman pengerjaan' ($urutanHasil -eq $urutanHalaman) "kerja: '$urutanHalaman', hasil: '$urutanHasil'"

# 7. Pembersihan data uji.
$kodeBersih = @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$kuisId = (int) $argv[1];
$soalId = (int) $argv[2];

$k->query('DELETE pj FROM percobaan_jawaban pj JOIN percobaan p ON p.id = pj.percobaan_id WHERE p.kuis_id = ' . $kuisId);
$k->query('DELETE FROM percobaan WHERE kuis_id = ' . $kuisId);
$k->query('DELETE FROM kuis_soal WHERE kuis_id = ' . $kuisId);
$k->query('DELETE FROM kuis WHERE id = ' . $kuisId);
$k->query('DELETE FROM soal_opsi WHERE soal_id = ' . $soalId);
$k->query('DELETE FROM soal WHERE id = ' . $soalId);

echo 'ok';
'@

$kodeBersih = $kodeBersih.Replace('__AKAR__', ($akar -replace '\\', '/'))
Jalankan-PhpSementara $kodeBersih @([string] $info.kuis_id, [string] $info.soal_id) | Out-Null

Selesai-Uji
