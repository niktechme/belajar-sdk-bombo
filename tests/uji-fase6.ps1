<#
    Uji otomatis Fase 6: laporan efektivitas belajar (N-Gain).

    Cakupan:
    - Uji model/service Fase 6 (uji-model-fase6.php).
    - Halaman laporan efektivitas dapat dibuka admin dan guru.
    - Rekap menampilkan siswa, nilai pre-test/post-test, N-Gain, kategori,
      dan ketuntasan.
    - Filter pasangan pre-test/post-test berfungsi.
    - Ekspor Excel dan PDF tersedia.
    - Guru hanya melihat kuis miliknya.
    - Data uji dibersihkan di akhir.

    Prasyarat: server pengembangan berjalan (php spark serve).

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\uji-fase6.ps1
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Fase 6 - Laporan Efektivitas Belajar (N-Gain)'

$akar = Split-Path -Parent $PSScriptRoot

function Jalankan-PhpSementara {
    <#
        Menjalankan kode PHP dari berkas sementara agar tanda kutip di dalam
        kode tidak diubah oleh PowerShell.
    #>
    param(
        [string]$Kode,
        [string[]]$Argumen = @()
    )

    $berkas = Join-Path $env:TEMP ('uji-fase6-' + [guid]::NewGuid().ToString('N') + '.php')

    if (-not $Kode.TrimStart().StartsWith('<?php')) {
        $Kode = "<?php`n" + $Kode
    }

    [System.IO.File]::WriteAllText($berkas, $Kode, (New-Object System.Text.UTF8Encoding($false)))

    $keluaran = & php $berkas @Argumen
    Remove-Item $berkas -Force -ErrorAction SilentlyContinue

    return $keluaran
}

# 1. Uji model dan service Fase 6.
$keluaranModel = & php "$PSScriptRoot\uji-model-fase6.php" 2>&1
$kodeModel     = $LASTEXITCODE

$barisTotal = $keluaranModel | Select-String -Pattern 'Total pemeriksaan: (\d+), gagal: (\d+)' | Select-Object -Last 1

if ($null -ne $barisTotal) {
    $jumlahPemeriksaan = [int] $barisTotal.Matches[0].Groups[1].Value
    $jumlahGagal      = [int] $barisTotal.Matches[0].Groups[2].Value
} else {
    $jumlahPemeriksaan = 0
    $jumlahGagal      = 1
}

Uji-Cek "Uji model Fase 6 lulus ($jumlahPemeriksaan pemeriksaan)" ($kodeModel -eq 0 -and $jumlahGagal -eq 0) "gagal: $jumlahGagal"

# 2. Siapkan data uji.
$kodeSiap = @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$prefix = 'UJI FASE 6 HTTP';

function bersihkanHttp($k, $prefix): void
{
    $kuis = $k->query("SELECT id FROM kuis WHERE judul LIKE '{$prefix}%'");

    while ($baris = $kuis->fetch_assoc()) {
        $id = (int) $baris['id'];
        $percobaan = $k->query("SELECT id FROM percobaan WHERE kuis_id = {$id}");

        while ($p = $percobaan->fetch_assoc()) {
            $k->query('DELETE FROM percobaan_jawaban WHERE percobaan_id = ' . (int) $p['id']);
        }

        $k->query("DELETE FROM percobaan WHERE kuis_id = {$id}");
        $k->query("DELETE FROM kuis_soal WHERE kuis_id = {$id}");
        $k->query("DELETE FROM kuis WHERE id = {$id}");
    }

    $k->query("DELETE FROM siswa WHERE nama_lengkap LIKE 'Siswa Uji Fase 6 HTTP%'");
}

bersihkanHttp($k, $prefix);

$guru = $k->query(
    "SELECT g.id AS guru_id, p.mapel_id, p.kelas_id, t.id AS tahun_id
     FROM guru g
     JOIN users u ON u.id = g.user_id
     JOIN pengampu p ON p.guru_id = g.id
     JOIN tahun_ajaran t ON t.is_active = 1
     WHERE u.username = 'guru1'
     ORDER BY p.id ASC LIMIT 1"
)->fetch_assoc();

if (! $guru) {
    echo json_encode(['galat' => 'Data pengampu guru1 tidak tersedia.']);

    exit(0);
}

$token = strtoupper(substr(md5((string) microtime(true)), 0, 6));
$judulPre  = $prefix . ' ' . $token . ' Pre-Test';
$judulPost = $prefix . ' ' . $token . ' Post-Test';

$kolom = 'judul, mapel_id, kelas_id, guru_id, jenis, pasangan_id, deskripsi, durasi_menit, '
    . 'acak_soal, jumlah_soal, batas_percobaan, skor_per_soal, tanggal_mulai, tanggal_selesai, '
    . 'status, tahun_ajaran_id, materi_id, acak_opsi, tampilkan_hasil, is_demo, created_at, updated_at';

$nilaiDasar = "{$guru['mapel_id']}, {$guru['kelas_id']}, {$guru['guru_id']}";

$k->query(
    "INSERT INTO kuis ({$kolom}) VALUES ('{$judulPre}', {$nilaiDasar}, 'pre_test', NULL, "
    . "'Data uji Fase 6', 30, 0, 0, 3, 1, NULL, NULL, 'dipublikasikan', {$guru['tahun_id']}, "
    . "NULL, 0, 'setelah', 0, NOW(), NOW())"
);
$preId = (int) $k->insert_id;

$k->query(
    "INSERT INTO kuis ({$kolom}) VALUES ('{$judulPost}', {$nilaiDasar}, 'post_test', {$preId}, "
    . "'Data uji Fase 6', 30, 0, 0, 3, 1, NULL, NULL, 'dipublikasikan', {$guru['tahun_id']}, "
    . "NULL, 0, 'setelah', 0, NOW(), NOW())"
);
$postId = (int) $k->insert_id;

$nisnDasar = '9' . substr(md5($token), 0, 8);
$siswaIds  = [];

foreach (['A', 'B'] as $indeks => $huruf) {
    $nisn = $nisnDasar . $indeks;
    $k->query(
        "INSERT INTO siswa (user_id, nisn, nis, nama_lengkap, kelas_id, jenis_kelamin, is_demo, created_at, updated_at) "
        . "VALUES (NULL, '{$nisn}', 'UJI6-{$huruf}', 'Siswa Uji Fase 6 HTTP {$huruf}', {$guru['kelas_id']}, "
        . "'L', 0, NOW(), NOW())"
    );
    $siswaIds[$huruf] = (int) $k->insert_id;
}

function tambahPercobaan($k, int $kuisId, int $siswaId, int $nomor, float $nilai): void
{
    $k->query(
        "INSERT INTO percobaan (kuis_id, siswa_id, nomor_percobaan, started_at, finished_at, durasi_detik, "
        . "jumlah_soal, total_benar, total_salah, nilai, status, batas_waktu, is_demo, created_at, updated_at) "
        . "VALUES ({$kuisId}, {$siswaId}, {$nomor}, NOW(), NOW(), 60, 1, 0, 0, {$nilai}, 'selesai', NULL, 0, NOW(), NOW())"
    );
}

// A: pre 40 -> post 80 (N-Gain 0,6667 Sedang).
tambahPercobaan($k, $preId, $siswaIds['A'], 1, 40);
tambahPercobaan($k, $postId, $siswaIds['A'], 1, 80);

// B: pre 60 -> post 60 (N-Gain 0 Rendah).
tambahPercobaan($k, $preId, $siswaIds['B'], 1, 60);
tambahPercobaan($k, $postId, $siswaIds['B'], 1, 60);

echo json_encode([
    'pre_id'  => $preId,
    'post_id' => $postId,
    'siswa_a' => 'Siswa Uji Fase 6 HTTP A',
    'siswa_b' => 'Siswa Uji Fase 6 HTTP B',
]);
'@

$kodeSiap = $kodeSiap.Replace('__AKAR__', ($akar -replace '\\', '/'))
$keluaranSiap = Jalankan-PhpSementara -Kode $kodeSiap
$dataUji      = $null

try {
    $dataUji = ($keluaranSiap | Out-String).Trim() | ConvertFrom-Json
} catch {
    $dataUji = $null
}

$dataSiap = $null -ne $dataUji -and $null -ne $dataUji.post_id

Uji-Cek 'Data uji Fase 6 berhasil dibuat' $dataSiap (($keluaranSiap | Out-String).Trim())

if (-not $dataSiap) {
    Selesai-Uji
}

$idPost = [int] $dataUji.post_id

# 3. Halaman admin.
$masukAdmin = Masuk-Akun -Username 'admin' -Passwords @('admin123', 'admin1234', 'uji12345') -Area 'admin'
Uji-Cek 'Admin berhasil masuk' ($null -ne $masukAdmin.Response)

$halamanAdmin = Invoke-Http 'GET' "$script:BaseUrl/admin/efektivitas?post_test_id=$idPost" $null $masukAdmin.Cookies
Uji-Cek 'Halaman efektivitas admin dapat dibuka' ($halamanAdmin.Status -eq 200) "(status $($halamanAdmin.Status))"
Uji-Cek 'Halaman memuat judul Efektivitas Belajar' ($halamanAdmin.Html -like '*Efektivitas Belajar*')
Uji-Cek 'Halaman memuat nama siswa uji' ($halamanAdmin.Html -like "*$($dataUji.siswa_a)*" -and $halamanAdmin.Html -like "*$($dataUji.siswa_b)*")
Uji-Cek 'Halaman memuat kolom N-Gain' ($halamanAdmin.Html -like '*N-Gain*')
Uji-Cek 'Halaman memuat kategori Sedang' ($halamanAdmin.Html -like '*Sedang*')
Uji-Cek 'Halaman memuat grafik efektivitas' ($halamanAdmin.Html -like '*grafikNilaiEfektivitas*')
Uji-Cek 'Menu Efektivitas Belajar tampil pada sidebar admin' ($halamanAdmin.Html -like '*admin/efektivitas*')

$halamanAdminTanpaFilter = Invoke-Http 'GET' "$script:BaseUrl/admin/efektivitas" $null $masukAdmin.Cookies
Uji-Cek 'Halaman admin tanpa filter tetap dapat dibuka' ($halamanAdminTanpaFilter.Status -eq 200)
Uji-Cek 'Ringkasan rata-rata pre-test tampil' ($halamanAdminTanpaFilter.Html -like '*Rata-rata Pre-Test*')

$eksporAdmin = Invoke-Http 'GET' "$script:BaseUrl/admin/efektivitas/ekspor?post_test_id=$idPost" $null $masukAdmin.Cookies
Uji-Cek 'Ekspor Excel efektivitas admin' (($eksporAdmin.Status -eq 200) -and ($eksporAdmin.Type -like '*spreadsheet*')) "(status $($eksporAdmin.Status), tipe $($eksporAdmin.Type))"

$pdfAdmin = Invoke-Http 'GET' "$script:BaseUrl/admin/efektivitas/pdf?post_test_id=$idPost" $null $masukAdmin.Cookies
Uji-Cek 'Ekspor PDF efektivitas admin' (($pdfAdmin.Status -eq 200) -and ($pdfAdmin.Type -like '*application/pdf*')) "(status $($pdfAdmin.Status), tipe $($pdfAdmin.Type))"

# 4. Halaman guru.
$masukGuru = Masuk-Akun -Username 'guru1' -Passwords @('guru123', 'uji12345') -Area 'guru'
Uji-Cek 'Guru berhasil masuk' ($null -ne $masukGuru.Response)

$halamanGuru = Invoke-Http 'GET' "$script:BaseUrl/guru/efektivitas?post_test_id=$idPost" $null $masukGuru.Cookies
Uji-Cek 'Halaman efektivitas guru dapat dibuka' ($halamanGuru.Status -eq 200) "(status $($halamanGuru.Status))"
Uji-Cek 'Halaman guru memuat nama siswa uji' ($halamanGuru.Html -like "*$($dataUji.siswa_a)*")
Uji-Cek 'Halaman guru memuat N-Gain' ($halamanGuru.Html -like '*N-Gain*')
Uji-Cek 'Menu Efektivitas Belajar tampil pada sidebar guru' ($halamanGuru.Html -like '*guru/efektivitas*')

$eksporGuru = Invoke-Http 'GET' "$script:BaseUrl/guru/efektivitas/ekspor?post_test_id=$idPost" $null $masukGuru.Cookies
Uji-Cek 'Ekspor Excel efektivitas guru' (($eksporGuru.Status -eq 200) -and ($eksporGuru.Type -like '*spreadsheet*')) "(status $($eksporGuru.Status), tipe $($eksporGuru.Type))"

$pdfGuru = Invoke-Http 'GET' "$script:BaseUrl/guru/efektivitas/pdf?post_test_id=$idPost" $null $masukGuru.Cookies
Uji-Cek 'Ekspor PDF efektivitas guru' (($pdfGuru.Status -eq 200) -and ($pdfGuru.Type -like '*application/pdf*')) "(status $($pdfGuru.Status), tipe $($pdfGuru.Type))"

# 5. Bersihkan data uji.
$kodeBersih = @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$prefix = 'UJI FASE 6 HTTP';

$kuis = $k->query("SELECT id FROM kuis WHERE judul LIKE '{$prefix}%'");

while ($baris = $kuis->fetch_assoc()) {
    $id = (int) $baris['id'];
    $percobaan = $k->query("SELECT id FROM percobaan WHERE kuis_id = {$id}");

    while ($p = $percobaan->fetch_assoc()) {
        $k->query('DELETE FROM percobaan_jawaban WHERE percobaan_id = ' . (int) $p['id']);
    }

    $k->query("DELETE FROM percobaan WHERE kuis_id = {$id}");
    $k->query("DELETE FROM kuis_soal WHERE kuis_id = {$id}");
    $k->query("DELETE FROM kuis WHERE id = {$id}");
}

$k->query("DELETE FROM siswa WHERE nama_lengkap LIKE 'Siswa Uji Fase 6 HTTP%'");

$sisaKuis = $k->query("SELECT COUNT(*) AS jml FROM kuis WHERE judul LIKE '{$prefix}%'")->fetch_assoc();
$sisaSiswa = $k->query("SELECT COUNT(*) AS jml FROM siswa WHERE nama_lengkap LIKE 'Siswa Uji Fase 6 HTTP%'")->fetch_assoc();

echo json_encode([
    'kuis'  => (int) $sisaKuis['jml'],
    'siswa' => (int) $sisaSiswa['jml'],
]);
'@

$kodeBersih = $kodeBersih.Replace('__AKAR__', ($akar -replace '\\', '/'))
$keluaranBersih = Jalankan-PhpSementara -Kode $kodeBersih
$sisa = $null

try {
    $sisa = ($keluaranBersih | Out-String).Trim() | ConvertFrom-Json
} catch {
    $sisa = $null
}

Uji-Cek 'Data uji Fase 6 dibersihkan' ($null -ne $sisa -and [int] $sisa.kuis -eq 0 -and [int] $sisa.siswa -eq 0)

Selesai-Uji
