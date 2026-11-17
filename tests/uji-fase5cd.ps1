<#
    Uji otomatis Fase 5C/5D: bank soal, kuis guru, pengerjaan siswa, dan hasil.

    Cakupan:
    - Uji model/service Fase 5C/5D (uji-model-fase5cd.php).
    - Aturan penulisan bank soal tetap melewati SoalService.
    - Halaman bank soal, kuis, dan hasil milik guru dapat dibuka.
    - Guru dapat membuat soal pilihan ganda, membuat kuis, menyusun soal,
      dan mempublikasikan kuis.
    - Siswa dapat melihat kuis, memulai percobaan, menyimpan jawaban
      (Autosave), dan mengumpulkan jawaban.
    - Aturan tampilkan_hasil: hasil tertutup sebelum kuis ditutup dan
      terbuka setelah kuis berstatus selesai.
    - Guru dapat membuka rekap hasil dan rincian percobaan siswa.

    Prasyarat: server pengembangan berjalan (php spark serve).

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\uji-fase5cd.ps1
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Fase 5C/5D - Bank Soal, Kuis, Pengerjaan, dan Hasil'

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

    $berkas = Join-Path $env:TEMP ('uji-fase5cd-' + [guid]::NewGuid().ToString('N') + '.php')

    if (-not $Kode.TrimStart().StartsWith('<?php')) {
        $Kode = "<?php`n" + $Kode
    }

    [System.IO.File]::WriteAllText($berkas, $Kode, (New-Object System.Text.UTF8Encoding($false)))

    $keluaran = & php $berkas @Argumen
    Remove-Item $berkas -Force -ErrorAction SilentlyContinue

    return $keluaran
}

# 1. Uji model dan service Fase 5C/5D.
$keluaranModel = & php "$PSScriptRoot\uji-model-fase5cd.php" 2>&1
$kodeModel     = $LASTEXITCODE

$barisTotal = $keluaranModel | Select-String -Pattern 'Total pemeriksaan: (\d+), gagal: (\d+)' | Select-Object -Last 1

if ($null -ne $barisTotal) {
    $jumlahPemeriksaan = [int] $barisTotal.Matches[0].Groups[1].Value
    $jumlahGagal      = [int] $barisTotal.Matches[0].Groups[2].Value
} else {
    $jumlahPemeriksaan = 0
    $jumlahGagal      = 1
}

Uji-Cek "Uji model Fase 5C/5D lulus ($jumlahPemeriksaan pemeriksaan)" ($kodeModel -eq 0 -and $jumlahGagal -eq 0) "gagal: $jumlahGagal"

# 2. Penulisan bank soal tetap melalui SoalService.
$keluaranTulis = & php "$PSScriptRoot\uji-aturan-tulis.php" 2>&1

Uji-Cek 'Seluruh penulisan bank soal melewati App\Services\SoalService' ($LASTEXITCODE -eq 0) (($keluaranTulis | Out-String).Trim())

# 3. Data dasar untuk alur HTTP.
$kodeInfo = @'
require '__AKAR__/tests/lib/koneksi.php';

$koneksi = koneksiBasisData();
$guru = $koneksi->query("SELECT g.id FROM guru g JOIN users u ON u.id = g.user_id WHERE u.username = 'guru1' LIMIT 1")->fetch_assoc();
$siswa = $koneksi->query("SELECT s.id, s.kelas_id FROM siswa s JOIN users u ON u.id = s.user_id WHERE u.username = 'siswa1' LIMIT 1")->fetch_assoc();
$tahun = $koneksi->query("SELECT id FROM tahun_ajaran WHERE is_active = 1 ORDER BY id ASC LIMIT 1")->fetch_assoc();

if (! $guru || ! $siswa || ! $tahun) {
    echo json_encode(['galat' => 'Data demo guru1/siswa1 tidak lengkap.']);

    exit(0);
}

$pengampu = $koneksi->query(
    'SELECT mapel_id, kelas_id FROM pengampu WHERE guru_id = ' . (int) $guru['id']
    . ' AND kelas_id = ' . (int) $siswa['kelas_id'] . ' ORDER BY id ASC LIMIT 1'
)->fetch_assoc();

if (! $pengampu) {
    echo json_encode(['galat' => 'guru1 tidak mengampu kelas siswa1.']);

    exit(0);
}

echo json_encode([
    'guru_id'   => (int) $guru['id'],
    'siswa_id'  => (int) $siswa['id'],
    'kelas_id'  => (int) $pengampu['kelas_id'],
    'mapel_id'  => (int) $pengampu['mapel_id'],
    'tahun_id'  => (int) $tahun['id'],
]);
'@

$kodeInfo = $kodeInfo.Replace('__AKAR__', ($akar -replace '\\', '/'))
$info     = (Jalankan-PhpSementara $kodeInfo) | ConvertFrom-Json

if ($null -eq $info -or $info.PSObject.Properties.Name -contains 'galat') {
    $pesanInfo = if ($null -eq $info) { 'tidak ada keluaran' } else { $info.galat }
    Uji-Cek 'Data dasar guru1/siswa1 tersedia' $false $pesanInfo

    Selesai-Uji
}

# 4. Guru membuka halaman bank soal, kuis, dan hasil.
$guruLogin = Masuk-Akun 'guru1' @('guru123', 'uji12345') 'guru'
Uji-Cek 'Guru berhasil masuk' ($null -ne $guruLogin.Response -and $guruLogin.Response.Status -in @(302, 303)) 'gagal masuk'

$halamanSoal = Invoke-Http 'GET' "$script:BaseUrl/guru/soal" $null $guruLogin.Cookies
Uji-Cek 'Halaman bank soal dapat dibuka' ($halamanSoal.Status -eq 200) "(status $($halamanSoal.Status))"
Uji-Cek 'Halaman bank soal memuat judul Bank Soal' ($halamanSoal.Html -match 'Bank Soal')

$halamanSoalFilter = Invoke-Http 'GET' "$script:BaseUrl/guru/soal?jenis=pilihan_ganda" $null $guruLogin.Cookies
Uji-Cek 'Filter bank soal menyediakan tombol reset' ($halamanSoalFilter.Status -eq 200 -and $halamanSoalFilter.Html -match 'Reset Filter')
Uji-Cek 'Nomor tabel bank soal dihitung ulang oleh DataTables' ($halamanSoal.Html -match 'drawCallback')
Uji-Cek 'Aksi bank soal memakai label teks' (($halamanSoal.Html -match '> Ubah') -and ($halamanSoal.Html -match '> Hapus'))

$formSoal = Invoke-Http 'GET' "$script:BaseUrl/guru/soal/tambah" $null $guruLogin.Cookies
Uji-Cek 'Formulir tambah soal dapat dibuka' ($formSoal.Status -eq 200 -and $formSoal.Html -match 'Simpan Soal') "(status $($formSoal.Status))"

$blokTingkat    = [regex]::Match($formSoal.Html, '(?s)<select[^>]*id="tingkat_kesukaran"[^>]*>(.*?)</select>').Groups[1].Value
$terpilihTingkat = [regex]::Matches($blokTingkat, 'selected').Count
Uji-Cek 'Tingkat kesukaran default hanya satu pilihan' ($terpilihTingkat -eq 1 -and $blokTingkat -match '<option value="1"\s+selected') "(jumlah terpilih: $terpilihTingkat)"
Uji-Cek 'Formulir menyediakan tombol Simpan & Tambah Lagi' ($formSoal.Html -match 'Simpan &amp; Tambah Lagi')
Uji-Cek 'Formulir menyediakan penghitung karakter' (($formSoal.Html -match 'id="hitungPertanyaan"') -and ($formSoal.Html -match 'id="hitungPembahasan"'))
Uji-Cek 'Kunci isian dapat ditambah dinamis' ($formSoal.Html -match 'id="tambahKunci"')

$blokKelas   = [regex]::Match($formSoal.Html, '(?s)<select[^>]*id="kelas_id"[^>]*>(.*?)</select>').Groups[1].Value
$nilaiKelas  = @([regex]::Matches($blokKelas, '<option value="(\d+)"') | ForEach-Object { $_.Groups[1].Value })
$duplikatKelas = @($nilaiKelas | Group-Object | Where-Object { $_.Count -gt 1 })
Uji-Cek 'Pilihan kelas pada formulir tidak duplikat' ($duplikatKelas.Count -eq 0) (($duplikatKelas | ForEach-Object { $_.Name }) -join ', ')

$halamanKuis = Invoke-Http 'GET' "$script:BaseUrl/guru/kuis" $null $guruLogin.Cookies
Uji-Cek 'Halaman kuis guru dapat dibuka' ($halamanKuis.Status -eq 200) "(status $($halamanKuis.Status))"
Uji-Cek 'Tombol aksi kuis tersusun dua baris rapi' (($halamanKuis.Html -match 'justify-content-center align-items-center mt-1') -and ($halamanKuis.Html -notmatch 'input-group input-group-sm d-inline-flex'))
Uji-Cek 'Petunjuk pengisian nilai tampil pada daftar kuis' ($halamanKuis.Html -match 'Soal pilihan ganda, benar/salah, dan isian singkat dinilai otomatis')

$halamanHasil = Invoke-Http 'GET' "$script:BaseUrl/guru/hasil" $null $guruLogin.Cookies
Uji-Cek 'Halaman hasil kuis guru dapat dibuka' ($halamanHasil.Status -eq 200) "(status $($halamanHasil.Status))"

# 5. Guru membuat soal pilihan ganda.
$penanda   = 'UJI 5CD HTTP ' + [guid]::NewGuid().ToString('N').Substring(0, 8).ToUpper()
$teksSoal  = 'Soal ' + $penanda + ' berapakah 1 + 1?'
$tokenSoal = Ambil-Token $formSoal.Html

$simpanSoal = Invoke-Http 'POST' "$script:BaseUrl/guru/soal" @{
    mapel_id          = $info.mapel_id
    kelas_id          = $info.kelas_id
    materi_id         = ''
    jenis             = 'pilihan_ganda'
    tingkat_kesukaran = '2'
    bobot             = '10'
    pertanyaan        = $teksSoal
    pembahasan        = 'Pembahasan uji HTTP Fase 5CD.'
    kunci_opsi        = 'B'
    'opsi[A]'         = 'Satu'
    'opsi[B]'         = 'Dua'
    'opsi[C]'         = 'Tiga'
    'opsi[D]'         = 'Empat'
    csrf_token_name   = $tokenSoal
} $guruLogin.Cookies

Uji-Cek 'Guru dapat menyimpan soal baru' ($simpanSoal.Status -in @(302, 303) -and $simpanSoal.Location -match '/guru/soal$') "(status $($simpanSoal.Status), lokasi $($simpanSoal.Location))"

$kodeSoal = @'
require '__AKAR__/tests/lib/koneksi.php';

$koneksi = koneksiBasisData();
$stmt = $koneksi->prepare('SELECT id FROM soal WHERE pertanyaan = ? ORDER BY id DESC LIMIT 1');
$stmt->bind_param('s', $argv[1]);
$stmt->execute();
$hasil = $stmt->get_result()->fetch_assoc();

echo $hasil ? (int) $hasil['id'] : 0;
'@

$kodeSoal = $kodeSoal.Replace('__AKAR__', ($akar -replace '\\', '/'))
$soalId   = [int] (Jalankan-PhpSementara $kodeSoal @($teksSoal))

Uji-Cek 'Soal baru tersimpan di bank soal' ($soalId -gt 0) "id soal: $soalId"

# 5b. Alur "Simpan & Tambah Lagi" mempertahankan pilihan awal.
$formSoalLagi  = Invoke-Http 'GET' "$script:BaseUrl/guru/soal/tambah" $null $guruLogin.Cookies
$tokenSoalLagi = Ambil-Token $formSoalLagi.Html
$teksSoalLagi  = 'Soal ' + $penanda + ' lanjutan: berapakah 2 + 2?'

$simpanLagi = Invoke-Http 'POST' "$script:BaseUrl/guru/soal" @{
    mapel_id          = $info.mapel_id
    kelas_id          = $info.kelas_id
    materi_id         = ''
    jenis             = 'pilihan_ganda'
    tingkat_kesukaran = '2'
    bobot             = '10'
    pertanyaan        = $teksSoalLagi
    pembahasan        = 'Pembahasan uji simpan dan tambah lagi.'
    kunci_opsi        = 'A'
    'opsi[A]'         = 'Empat'
    'opsi[B]'         = 'Lima'
    'opsi[C]'         = 'Enam'
    'opsi[D]'         = 'Tujuh'
    aksi              = 'simpan_tambah'
    csrf_token_name   = $tokenSoalLagi
} $guruLogin.Cookies

Uji-Cek 'Simpan & Tambah Lagi kembali ke formulir baru' (
    $simpanLagi.Status -in @(302, 303) -and
    $simpanLagi.Location -match '/guru/soal/tambah\?' -and
    $simpanLagi.Location -match 'jenis=pilihan_ganda'
) "(status $($simpanLagi.Status), lokasi $($simpanLagi.Location))"

$urlLagi     = if ($simpanLagi.Location -match '^https?://') { $simpanLagi.Location } else { $script:BaseUrl + $simpanLagi.Location }
$halamanLagi = Invoke-Http 'GET' $urlLagi $null $guruLogin.Cookies
$polaMapel   = '<option value="' + [regex]::Escape([string] $info.mapel_id) + '"\s+selected'
$polaKelas   = '<option value="' + [regex]::Escape([string] $info.kelas_id) + '"\s+selected'

Uji-Cek 'Formulir lanjutan mempertahankan mapel dan kelas' (
    $halamanLagi.Status -eq 200 -and
    $halamanLagi.Html -match $polaMapel -and
    $halamanLagi.Html -match $polaKelas
) "(status $($halamanLagi.Status))"

$soalIdLagi = [int] (Jalankan-PhpSementara $kodeSoal @($teksSoalLagi))
Uji-Cek 'Soal lanjutan tersimpan di bank soal' ($soalIdLagi -gt 0) "id soal: $soalIdLagi"

# 6. Guru membuat kuis, menyusun soal, dan mempublikasikannya.
$formKuis = Invoke-Http 'GET' "$script:BaseUrl/guru/kuis/tambah" $null $guruLogin.Cookies
Uji-Cek 'Formulir tambah kuis dapat dibuka' ($formKuis.Status -eq 200 -and $formKuis.Html -match 'Simpan Kuis') "(status $($formKuis.Status))"

$judulKuis = 'Kuis ' + $penanda
$tokenKuis = Ambil-Token $formKuis.Html

$simpanKuis = Invoke-Http 'POST' "$script:BaseUrl/guru/kuis" @{
    judul             = $judulKuis
    mapel_id          = $info.mapel_id
    kelas_id          = $info.kelas_id
    tahun_ajaran_id   = $info.tahun_id
    jenis             = 'latihan'
    pasangan_id       = ''
    materi_id         = ''
    deskripsi         = 'Kuis uji HTTP Fase 5CD.'
    durasi_menit      = '30'
    jumlah_soal       = '0'
    batas_percobaan   = '1'
    skor_per_soal     = '0'
    tanggal_mulai     = ''
    tanggal_selesai   = ''
    tampilkan_hasil   = 'segera'
    status            = 'draft'
    csrf_token_name   = $tokenKuis
} $guruLogin.Cookies

$kuisId = 0

if ($simpanKuis.Location -match '/guru/kuis/soal/(\d+)') {
    $kuisId = [int] $matches[1]
}

Uji-Cek 'Guru dapat menyimpan kuis baru' ($simpanKuis.Status -in @(302, 303) -and $kuisId -gt 0) "(status $($simpanKuis.Status), lokasi $($simpanKuis.Location))"

$halamanKomposisi = Invoke-Http 'GET' "$script:BaseUrl/guru/kuis/soal/$kuisId" $null $guruLogin.Cookies
Uji-Cek 'Halaman komposisi soal dapat dibuka' ($halamanKomposisi.Status -eq 200) "(status $($halamanKomposisi.Status))"

$tokenKomposisi = Ambil-Token $halamanKomposisi.Html
$tambahSoal     = Invoke-Http 'POST' "$script:BaseUrl/guru/kuis/soal/$kuisId/tambah" @{
    soal_id         = $soalId
    csrf_token_name = $tokenKomposisi
} $guruLogin.Cookies

Uji-Cek 'Guru dapat menambahkan soal ke kuis' ($tambahSoal.Status -in @(302, 303)) "(status $($tambahSoal.Status))"

$komposisiBaru = Invoke-Http 'GET' "$script:BaseUrl/guru/kuis/soal/$kuisId" $null $guruLogin.Cookies
Uji-Cek 'Soal tampil pada komposisi kuis' ($komposisiBaru.Html -match [regex]::Escape($teksSoal))

$tokenPublikasi = Ambil-Token-Baru $guruLogin.Cookies
$publikasi      = Invoke-Http 'POST' "$script:BaseUrl/guru/kuis/status/$kuisId" @{
    status          = 'dipublikasikan'
    csrf_token_name = $tokenPublikasi
} $guruLogin.Cookies

Uji-Cek 'Guru dapat mempublikasikan kuis' ($publikasi.Status -in @(302, 303) -and $publikasi.Location -match '/guru/kuis$') "(status $($publikasi.Status), lokasi $($publikasi.Location))"

# 7. Siswa melihat dan mengerjakan kuis.
$siswaLogin = Masuk-Akun 'siswa1' @('siswa123', 'uji12345') 'siswa'
Uji-Cek 'Siswa berhasil masuk' ($null -ne $siswaLogin.Response -and $siswaLogin.Response.Status -in @(302, 303)) 'gagal masuk'

$daftarSiswa = Invoke-Http 'GET' "$script:BaseUrl/siswa/kuis" $null $siswaLogin.Cookies
Uji-Cek 'Daftar kuis siswa dapat dibuka' ($daftarSiswa.Status -eq 200) "(status $($daftarSiswa.Status))"
Uji-Cek 'Kuis baru tampil pada daftar siswa' ($daftarSiswa.Html -match [regex]::Escape($judulKuis))

$daftarFilter = Invoke-Http 'GET' "$script:BaseUrl/siswa/kuis?jenis=latihan" $null $siswaLogin.Cookies
Uji-Cek 'Filter jenis latihan berfungsi' ($daftarFilter.Status -eq 200 -and $daftarFilter.Html -match 'Menampilkan:')

$detailKuis = Invoke-Http 'GET' "$script:BaseUrl/siswa/kuis/detail/$kuisId" $null $siswaLogin.Cookies
Uji-Cek 'Detail kuis siswa dapat dibuka' ($detailKuis.Status -eq 200 -and $detailKuis.Html -match 'Mulai Mengerjakan') "(status $($detailKuis.Status))"

$tokenMulai = Ambil-Token-Baru $siswaLogin.Cookies
$mulaiKuis  = Invoke-Http 'POST' "$script:BaseUrl/siswa/kuis/mulai/$kuisId" @{
    csrf_token_name = $tokenMulai
} $siswaLogin.Cookies

$percobaanId = 0

if ($mulaiKuis.Location -match '/siswa/kuis/kerjakan/(\d+)') {
    $percobaanId = [int] $matches[1]
}

Uji-Cek 'Siswa dapat memulai percobaan' ($mulaiKuis.Status -in @(302, 303) -and $percobaanId -gt 0) "(status $($mulaiKuis.Status), lokasi $($mulaiKuis.Location))"

$halamanKerja = Invoke-Http 'GET' "$script:BaseUrl/siswa/kuis/kerjakan/$percobaanId" $null $siswaLogin.Cookies
Uji-Cek 'Halaman pengerjaan dapat dibuka' ($halamanKerja.Status -eq 200) "(status $($halamanKerja.Status))"
Uji-Cek 'Soal tampil pada halaman pengerjaan' ($halamanKerja.Html -match [regex]::Escape($teksSoal))
Uji-Cek 'Tombol kumpulkan jawaban tersedia' ($halamanKerja.Html -match 'Kumpulkan Jawaban')
Uji-Cek 'Autosave sebelum kumpul dijalankan berurutan' ($halamanKerja.Html -match 'daftarSoal\.reduce')
Uji-Cek 'Token CSRF disegarkan sebelum form jawaban dikirim' (($halamanKerja.Html -match 'perbaruiToken\(\)') -and ($halamanKerja.Html -match 'kirimFormSelesai\(\)'))
Uji-Cek 'Bilah alat kuis punya kelas lengket sendiri' ($halamanKerja.Html -match 'quiz-toolbar')
Uji-Cek 'Navigasi soal tampil sebelum soal di layar kecil' ($halamanKerja.Html -match 'order-1 order-lg-2')
Uji-Cek 'Radio jawaban tetap dapat dijangkau keyboard' (($halamanKerja.Html -match 'sr-only pilihan') -and ($halamanKerja.Html -notmatch 'd-none pilihan'))
Uji-Cek 'Legenda navigasi memakai penanda warna' (($halamanKerja.Html -match 'quiz-legend-swatch') -and ($halamanKerja.Html -notmatch 'badge-outline-secondary'))
Uji-Cek 'Konfirmasi kumpulkan menyebut soal yang belum dijawab' ($halamanKerja.Html -match 'soal yang belum dijawab')
Uji-Cek 'Peringatan tinggalkan halaman hanya saat belum tersimpan' ($halamanKerja.Html -match 'adaPerubahanBelumTersimpan')
Uji-Cek 'Teks status awal tidak janggal' (($halamanKerja.Html -match 'Belum ada jawaban tersimpan') -and ($halamanKerja.Html -notmatch 'Belum ada perubahan'))
Uji-Cek 'Progres jawaban punya aria-valuenow' ($halamanKerja.Html -match 'aria-valuenow')

$kodeOpsi = @'
require '__AKAR__/tests/lib/koneksi.php';

$koneksi = koneksiBasisData();
$stmt = $koneksi->prepare('SELECT id FROM soal_opsi WHERE soal_id = ? AND is_kunci = 1 LIMIT 1');
$stmt->bind_param('i', $argv[1]);
$stmt->execute();
$hasil = $stmt->get_result()->fetch_assoc();

echo $hasil ? (int) $hasil['id'] : 0;
'@

$kodeOpsi = $kodeOpsi.Replace('__AKAR__', ($akar -replace '\\', '/'))
$opsiId   = [int] (Jalankan-PhpSementara $kodeOpsi @([string] $soalId))

$tokenJawab = Ambil-Token-Baru $siswaLogin.Cookies
$jawab      = Invoke-Http 'POST' "$script:BaseUrl/siswa/kuis/jawab/$percobaanId" @{
    soal_id         = $soalId
    opsi_id         = $opsiId
    durasi_detik    = '5'
    urutan_soal     = '1'
    urutan_opsi     = ''
    csrf_token_name = $tokenJawab
} $siswaLogin.Cookies

$jawabanJson = $null

try {
    $jawabanJson = $jawab.Html | ConvertFrom-Json
} catch {
    $jawabanJson = $null
}

Uji-Cek 'Autosave jawaban berhasil' ($jawab.Status -eq 200 -and $null -ne $jawabanJson -and $jawabanJson.sukses -eq $true) "(status $($jawab.Status))"
Uji-Cek 'Autosave mengembalikan token CSRF baru' ($null -ne $jawabanJson -and -not [string]::IsNullOrWhiteSpace($jawabanJson.csrf_hash))

$tokenSelesai = Ambil-Token-Baru $siswaLogin.Cookies
$selesaiKuis  = Invoke-Http 'POST' "$script:BaseUrl/siswa/kuis/selesai/$percobaanId" @{
    csrf_token_name = $tokenSelesai
} $siswaLogin.Cookies

Uji-Cek 'Siswa dapat mengumpulkan jawaban' ($selesaiKuis.Status -in @(302, 303) -and $selesaiKuis.Location -match "/siswa/kuis/hasil/$percobaanId") "(status $($selesaiKuis.Status), lokasi $($selesaiKuis.Location))"

$hasilSiswa = Invoke-Http 'GET' "$script:BaseUrl/siswa/kuis/hasil/$percobaanId" $null $siswaLogin.Cookies
Uji-Cek 'Hasil langsung tampil (tampilkan_hasil=segera)' ($hasilSiswa.Status -eq 200 -and $hasilSiswa.Html -match 'Hasil Pengerjaanmu') "(status $($hasilSiswa.Status))"
Uji-Cek 'Rincian jawaban siswa tampil' ($hasilSiswa.Html -match 'Rincian Jawaban' -and $hasilSiswa.Html -match [regex]::Escape($teksSoal))

# 8. Aturan tampilkan_hasil=setelah.
$kodeAturan = @'
require '__AKAR__/tests/lib/koneksi.php';

$koneksi = koneksiBasisData();
$koneksi->query("UPDATE kuis SET tampilkan_hasil = 'setelah', status = 'dipublikasikan' WHERE id = " . (int) $argv[1]);
echo 'ok';
'@

$kodeAturan = $kodeAturan.Replace('__AKAR__', ($akar -replace '\\', '/'))
Jalankan-PhpSementara $kodeAturan @([string] $kuisId) | Out-Null

$hasilTertutup = Invoke-Http 'GET' "$script:BaseUrl/siswa/kuis/hasil/$percobaanId" $null $siswaLogin.Cookies
Uji-Cek 'Hasil tertutup sebelum kuis ditutup (tampilkan_hasil=setelah)' ($hasilTertutup.Status -eq 200 -and $hasilTertutup.Html -match 'Hasil Belum Dapat Ditampilkan')

$tokenTutup = Ambil-Token-Baru $guruLogin.Cookies
$tutupKuis  = Invoke-Http 'POST' "$script:BaseUrl/guru/kuis/status/$kuisId" @{
    status          = 'selesai'
    csrf_token_name = $tokenTutup
} $guruLogin.Cookies

Uji-Cek 'Guru dapat menutup kuis' ($tutupKuis.Status -in @(302, 303)) "(status $($tutupKuis.Status))"

$hasilSetelah = Invoke-Http 'GET' "$script:BaseUrl/siswa/kuis/hasil/$percobaanId" $null $siswaLogin.Cookies
Uji-Cek 'Hasil tampil setelah kuis ditutup' ($hasilSetelah.Status -eq 200 -and $hasilSetelah.Html -match 'Hasil Pengerjaanmu')

$kodeSembunyi = @'
require '__AKAR__/tests/lib/koneksi.php';

$koneksi = koneksiBasisData();
$koneksi->query("UPDATE kuis SET tampilkan_hasil = 'tidak' WHERE id = " . (int) $argv[1]);
echo 'ok';
'@

$kodeSembunyi = $kodeSembunyi.Replace('__AKAR__', ($akar -replace '\\', '/'))
Jalankan-PhpSementara $kodeSembunyi @([string] $kuisId) | Out-Null

$hasilDisembunyikan = Invoke-Http 'GET' "$script:BaseUrl/siswa/kuis/hasil/$percobaanId" $null $siswaLogin.Cookies
Uji-Cek 'Hasil tidak ditampilkan (tampilkan_hasil=tidak)' ($hasilDisembunyikan.Status -eq 200 -and $hasilDisembunyikan.Html -match 'Hasil Belum Dapat Ditampilkan')

# 9. Guru membuka rekap dan rincian hasil.
$rekapKuis = Invoke-Http 'GET' "$script:BaseUrl/guru/hasil/kuis/$kuisId" $null $guruLogin.Cookies
Uji-Cek 'Rekap percobaan kuis dapat dibuka' ($rekapKuis.Status -eq 200 -and $rekapKuis.Html -match 'Daftar Percobaan Siswa') "(status $($rekapKuis.Status))"
Uji-Cek 'Rekap kuis tanpa esai memakai petunjuk penilaian otomatis' (
    $rekapKuis.Html -match 'Seluruh soal pada kuis ini dinilai otomatis' -and
    $rekapKuis.Html -notmatch 'Cara mengisi nilai'
)
Uji-Cek 'Judul kolom percobaan tidak terpotong' ($rekapKuis.Html -match '>Percobaan</th>' -and $rekapKuis.Html -notmatch '>Ke-</th>')

$rincianPercobaan = Invoke-Http 'GET' "$script:BaseUrl/guru/hasil/percobaan/$percobaanId" $null $guruLogin.Cookies
Uji-Cek 'Rincian percobaan siswa dapat dibuka' ($rincianPercobaan.Status -eq 200 -and $rincianPercobaan.Html -match 'Rincian Percobaan') "(status $($rincianPercobaan.Status))"
Uji-Cek 'Pembahasan tersedia pada rincian guru' ($rincianPercobaan.Html -match 'Pembahasan uji HTTP Fase 5CD')

# 10. Pembersihan data uji.
$kodeBersih = @'
require '__AKAR__/tests/lib/koneksi.php';

$koneksi = koneksiBasisData();
$kuisId = (int) $argv[1];
$soalIds = array_map('intval', array_slice($argv, 2));
$soalIds = array_values(array_unique(array_filter($soalIds)));
$daftarSoal = $soalIds === [] ? '0' : implode(',', $soalIds);

$koneksi->query('DELETE pj FROM percobaan_jawaban pj JOIN percobaan p ON p.id = pj.percobaan_id WHERE p.kuis_id = ' . $kuisId);
$koneksi->query('DELETE FROM percobaan WHERE kuis_id = ' . $kuisId);
$koneksi->query('DELETE FROM kuis_soal WHERE kuis_id = ' . $kuisId);
$koneksi->query('DELETE FROM kuis WHERE id = ' . $kuisId);
$koneksi->query('DELETE FROM soal_kunci WHERE soal_id IN (' . $daftarSoal . ')');
$koneksi->query('DELETE FROM soal_opsi WHERE soal_id IN (' . $daftarSoal . ')');
$koneksi->query('DELETE FROM soal WHERE id IN (' . $daftarSoal . ')');

echo 'ok';
'@

$kodeBersih = $kodeBersih.Replace('__AKAR__', ($akar -replace '\\', '/'))
Jalankan-PhpSementara $kodeBersih @([string] $kuisId, [string] $soalId, [string] $soalIdLagi) | Out-Null

Selesai-Uji
