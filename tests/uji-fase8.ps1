<#
    Uji otomatis Fase 8: dasbor akhir, pengaturan, dan cadangan basis data
    (Modul H & I).

    Cakupan:
    - Uji model/service Fase 8 (uji-model-fase8.php).
    - Dasbor admin menampilkan statistik, grafik, aktivitas terbaru, informasi
      sistem, dan status Fase 8.
    - Halaman pengaturan menampilkan profil sekolah, aturan nilai, dan
      kategori kelayakan; menu Sistem tersedia pada sidebar.
    - Validasi dan penyimpanan profil sekolah (nilai dikembalikan di akhir).
    - Validasi dan penyimpanan aturan nilai serta kebijakan kata sandi.
    - CRUD kategori kelayakan, termasuk penolakan batas bawah > batas atas.
    - Pembuatan, pengunduhan, dan penghapusan cadangan basis data.
    - Area admin tetap terkunci bagi guru.
    - Data uji dibersihkan di akhir.

    Prasyarat: server pengembangan berjalan (php spark serve).

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\uji-fase8.ps1
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Fase 8 - Dasbor Akhir, Pengaturan, dan Cadangan (Modul H & I)'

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

    $berkas = Join-Path $env:TEMP ('uji-fase8-' + [guid]::NewGuid().ToString('N') + '.php')

    if (-not $Kode.TrimStart().StartsWith('<?php')) {
        $Kode = "<?php`n" + $Kode
    }

    [System.IO.File]::WriteAllText($berkas, $Kode, (New-Object System.Text.UTF8Encoding($false)))

    $keluaran = & php $berkas @Argumen
    Remove-Item $berkas -Force -ErrorAction SilentlyContinue

    return $keluaran
}

function Ambil-DataPhp {
    param([string]$Kode)

    $Kode = $Kode.Replace('__AKAR__', ($akar -replace '\\', '/'))

    return (Jalankan-PhpSementara -Kode $Kode | Out-String).Trim() | ConvertFrom-Json
}

# 1. Uji model dan service Fase 8.
$keluaranModel = & php "$PSScriptRoot\uji-model-fase8.php" 2>&1
$kodeModel     = $LASTEXITCODE

$barisTotal = $keluaranModel | Select-String -Pattern 'Total pemeriksaan: (\d+), gagal: (\d+)' | Select-Object -Last 1

if ($null -ne $barisTotal) {
    $jumlahPemeriksaan = [int] $barisTotal.Matches[0].Groups[1].Value
    $jumlahGagal      = [int] $barisTotal.Matches[0].Groups[2].Value
} else {
    $jumlahPemeriksaan = 0
    $jumlahGagal      = 1
}

Uji-Cek "Uji model Fase 8 lulus ($jumlahPemeriksaan pemeriksaan)" ($kodeModel -eq 0 -and $jumlahGagal -eq 0) "gagal: $jumlahGagal"

# 2. Bersihkan sisa data uji dan simpan nilai pengaturan asli.
$dataAwal = Ambil-DataPhp @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$k->query("DELETE FROM kategori_kelayakan WHERE nama LIKE 'UJI8%'");

$cadangan = $k->query("SELECT path FROM db_backup WHERE nama_file LIKE 'uji8-%'");

while ($baris = $cadangan->fetch_assoc()) {
    $berkas = '__AKAR__/writable/backups/' . basename((string) $baris['path']);

    if (is_file($berkas)) {
        @unlink($berkas);
    }
}

$k->query("DELETE FROM db_backup WHERE nama_file LIKE 'uji8-%'");

$pengaturan = $k->query('SELECT * FROM pengaturan WHERE id = 1')->fetch_assoc();

echo json_encode([
    'pengaturan' => $pengaturan,
    'kategori'   => (int) $k->query("SELECT COUNT(*) AS jml FROM kategori_kelayakan WHERE nama LIKE 'UJI8%'")->fetch_assoc()['jml'],
]);
'@

$asli = $dataAwal.pengaturan

Uji-Cek 'Nilai pengaturan asli berhasil dibaca' ($null -ne $asli -and $asli.nama_sekolah -ne '')
Uji-Cek 'Sisa kategori uji Fase 8 sudah bersih' ([int] $dataAwal.kategori -eq 0)

# 3. Masuk sebagai administrator.
$masukAdmin = Masuk-Akun -Username 'admin' -Passwords @('admin123', 'admin1234', 'uji12345') -Area 'admin'
Uji-Cek 'Admin berhasil masuk' ($null -ne $masukAdmin.Response)

# 4. Dasbor akhir (Modul H).
$dasbor = Invoke-Http 'GET' "$script:BaseUrl/admin/dashboard" $null $masukAdmin.Cookies

Uji-Cek 'Dasbor admin dapat dibuka' ($dasbor.Status -eq 200) "(status $($dasbor.Status))"
Uji-Cek 'Dasbor memuat grafik aktivitas belajar' ($dasbor.Html -like '*Aktivitas Belajar 14 Hari Terakhir*')
Uji-Cek 'Dasbor memuat kanvas aktivitas' ($dasbor.Html -like '*grafikAktivitas*')
Uji-Cek 'Dasbor memuat komposisi pengguna' ($dasbor.Html -like '*Komposisi Pengguna*' -and $dasbor.Html -like '*grafikPengguna*')
Uji-Cek 'Dasbor memuat distribusi nilai' ($dasbor.Html -like '*Distribusi Nilai Percobaan*' -and $dasbor.Html -like '*grafikNilai*')
Uji-Cek 'Dasbor memuat ringkasan kelayakan' ($dasbor.Html -like '*Ringkasan Kelayakan Angket*')
Uji-Cek 'Dasbor memuat aktivitas siswa terbaru' ($dasbor.Html -like '*Aktivitas Siswa Terbaru*')
Uji-Cek 'Dasbor memuat informasi sistem' ($dasbor.Html -like '*Informasi Sistem*' -and $dasbor.Html -like '*Versi CodeIgniter*')
Uji-Cek 'Dasbor menandai Fase 8 selesai' ($dasbor.Html -like '*Fase 8 selesai*')
Uji-Cek 'Dasbor memuat rata-rata nilai' ($dasbor.Html -like '*Rata-rata Nilai*')

# 5. Halaman pengaturan dan menu.
$pengaturan = Invoke-Http 'GET' "$script:BaseUrl/admin/pengaturan" $null $masukAdmin.Cookies

Uji-Cek 'Halaman pengaturan dapat dibuka' ($pengaturan.Status -eq 200) "(status $($pengaturan.Status))"
Uji-Cek 'Halaman pengaturan memuat tab profil sekolah' ($pengaturan.Html -like '*Profil Sekolah*')
Uji-Cek 'Halaman pengaturan memuat tab nilai dan kata sandi' ($pengaturan.Html -like '*Nilai &amp; Kata Sandi*' -or $pengaturan.Html -like '*Nilai & Kata Sandi*')
Uji-Cek 'Halaman pengaturan memuat tab kategori kelayakan' ($pengaturan.Html -like '*Kategori Kelayakan*')
Uji-Cek 'Halaman pengaturan menampilkan nama sekolah' ($pengaturan.Html -like "*$($asli.nama_sekolah)*")
Uji-Cek 'Menu Pengaturan tampil pada sidebar admin' ($pengaturan.Html -like '*admin/pengaturan*')
Uji-Cek 'Menu Cadangan Basis Data tampil pada sidebar admin' ($pengaturan.Html -like '*admin/backup*')

# 6. Profil sekolah: validasi nama wajib dan penyimpanan.
$token = Ambil-Token $pengaturan.Html

$profilKosong = Invoke-Http 'POST' "$script:BaseUrl/admin/pengaturan/profil" @{
    nama_sekolah        = ''
    npsn                = [string] $asli.npsn
    alamat              = [string] $asli.alamat
    telepon             = [string] $asli.telepon
    email               = [string] $asli.email
    website             = [string] $asli.website
    nama_kepala_sekolah = [string] $asli.nama_kepala_sekolah
    nip_kepala_sekolah  = [string] $asli.nip_kepala_sekolah
    csrf_token_name     = $token
} $masukAdmin.Cookies

Uji-Cek 'Profil tanpa nama sekolah ditolak' (($profilKosong.Status -eq 302 -or $profilKosong.Status -eq 303) -and $profilKosong.Location -like '*admin/pengaturan*') "(status $($profilKosong.Status), lokasi $($profilKosong.Location))"

$cekNama = Ambil-DataPhp @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$b = $k->query('SELECT nama_sekolah FROM pengaturan WHERE id = 1')->fetch_assoc();

echo json_encode(['nama' => $b ? $b['nama_sekolah'] : '']);
'@

Uji-Cek 'Nama sekolah tidak berubah setelah validasi gagal' ($cekNama.nama -eq $asli.nama_sekolah)

$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/pengaturan" $null $masukAdmin.Cookies).Html

$profilSimpan = Invoke-Http 'POST' "$script:BaseUrl/admin/pengaturan/profil" @{
    nama_sekolah        = [string] $asli.nama_sekolah
    npsn                = [string] $asli.npsn
    alamat              = [string] $asli.alamat
    telepon             = [string] $asli.telepon
    email               = [string] $asli.email
    website             = 'https://uji8.example.sch.id'
    nama_kepala_sekolah = [string] $asli.nama_kepala_sekolah
    nip_kepala_sekolah  = [string] $asli.nip_kepala_sekolah
    csrf_token_name     = $token
} $masukAdmin.Cookies

Uji-Cek 'Profil sekolah berhasil disimpan' (($profilSimpan.Status -eq 302 -or $profilSimpan.Status -eq 303) -and $profilSimpan.Location -like '*admin/pengaturan*') "(status $($profilSimpan.Status))"

$cekProfil = Ambil-DataPhp @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$b = $k->query('SELECT website, nama_sekolah FROM pengaturan WHERE id = 1')->fetch_assoc();

echo json_encode(['website' => $b ? $b['website'] : '', 'nama' => $b ? $b['nama_sekolah'] : '']);
'@

Uji-Cek 'Website baru tersimpan di basis data' ($cekProfil.website -eq 'https://uji8.example.sch.id')

# Kembalikan profil asli.
$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/pengaturan" $null $masukAdmin.Cookies).Html

$profilKembali = Invoke-Http 'POST' "$script:BaseUrl/admin/pengaturan/profil" @{
    nama_sekolah        = [string] $asli.nama_sekolah
    npsn                = [string] $asli.npsn
    alamat              = [string] $asli.alamat
    telepon             = [string] $asli.telepon
    email               = [string] $asli.email
    website             = [string] $asli.website
    nama_kepala_sekolah = [string] $asli.nama_kepala_sekolah
    nip_kepala_sekolah  = [string] $asli.nip_kepala_sekolah
    csrf_token_name     = $token
} $masukAdmin.Cookies

Uji-Cek 'Profil sekolah dapat dikembalikan' (($profilKembali.Status -eq 302 -or $profilKembali.Status -eq 303)) "(status $($profilKembali.Status))"

# 7. Aturan nilai dan kebijakan kata sandi.
$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/pengaturan" $null $masukAdmin.Cookies).Html

$nilaiSalah = Invoke-Http 'POST' "$script:BaseUrl/admin/pengaturan/nilai" @{
    pilih_nilai_pre                 = 'sembarang'
    pilih_nilai_post                = 'tertinggi'
    wajib_ganti_sandi_admin         = [string] $asli.wajib_ganti_sandi_admin
    wajib_ganti_sandi_guru          = [string] $asli.wajib_ganti_sandi_guru
    wajib_ganti_sandi_siswa         = [string] $asli.wajib_ganti_sandi_siswa
    wajib_ganti_sandi_penilai       = [string] $asli.wajib_ganti_sandi_penilai
    csrf_token_name                 = $token
} $masukAdmin.Cookies

Uji-Cek 'Aturan nilai tidak valid ditolak' (($nilaiSalah.Status -eq 302 -or $nilaiSalah.Status -eq 303) -and $nilaiSalah.Location -like '*admin/pengaturan*') "(status $($nilaiSalah.Status))"

$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/pengaturan" $null $masukAdmin.Cookies).Html

$nilaiSimpan = Invoke-Http 'POST' "$script:BaseUrl/admin/pengaturan/nilai" @{
    pilih_nilai_pre                 = 'tertinggi'
    pilih_nilai_post                = 'pertama'
    wajib_ganti_sandi_admin         = '0'
    wajib_ganti_sandi_guru          = '0'
    wajib_ganti_sandi_siswa         = '1'
    wajib_ganti_sandi_penilai       = '0'
    csrf_token_name                 = $token
} $masukAdmin.Cookies

Uji-Cek 'Aturan nilai berhasil disimpan' (($nilaiSimpan.Status -eq 302 -or $nilaiSimpan.Status -eq 303)) "(status $($nilaiSimpan.Status))"

$cekAturan = Ambil-DataPhp @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$b = $k->query('SELECT pilih_nilai_pre, pilih_nilai_post, wajib_ganti_sandi_admin, wajib_ganti_sandi_guru, wajib_ganti_sandi_siswa, wajib_ganti_sandi_penilai FROM pengaturan WHERE id = 1')->fetch_assoc();

echo json_encode($b);
'@

Uji-Cek 'Nilai pre-test tersimpan sebagai tertinggi' ($cekAturan.pilih_nilai_pre -eq 'tertinggi')
Uji-Cek 'Nilai post-test tersimpan sebagai pertama' ($cekAturan.pilih_nilai_post -eq 'pertama')
Uji-Cek 'Kebijakan kata sandi admin tersimpan' ([int] $cekAturan.wajib_ganti_sandi_admin -eq 0)
Uji-Cek 'Kebijakan kata sandi siswa tersimpan' ([int] $cekAturan.wajib_ganti_sandi_siswa -eq 1)

# Kembalikan aturan asli.
$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/pengaturan" $null $masukAdmin.Cookies).Html

$nilaiKembali = Invoke-Http 'POST' "$script:BaseUrl/admin/pengaturan/nilai" @{
    pilih_nilai_pre                 = [string] $asli.pilih_nilai_pre
    pilih_nilai_post                = [string] $asli.pilih_nilai_post
    wajib_ganti_sandi_admin         = [string] $asli.wajib_ganti_sandi_admin
    wajib_ganti_sandi_guru          = [string] $asli.wajib_ganti_sandi_guru
    wajib_ganti_sandi_siswa         = [string] $asli.wajib_ganti_sandi_siswa
    wajib_ganti_sandi_penilai       = [string] $asli.wajib_ganti_sandi_penilai
    csrf_token_name                 = $token
} $masukAdmin.Cookies

Uji-Cek 'Aturan nilai dapat dikembalikan' (($nilaiKembali.Status -eq 302 -or $nilaiKembali.Status -eq 303)) "(status $($nilaiKembali.Status))"

# 8. CRUD kategori kelayakan.
$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/pengaturan" $null $masukAdmin.Cookies).Html

$kategoriSalah = Invoke-Http 'POST' "$script:BaseUrl/admin/pengaturan/kategori" @{
    nama            = 'UJI8 Salah Rentang'
    min_persentase  = '90'
    max_persentase  = '80'
    keterangan      = 'Batas bawah lebih besar daripada batas atas.'
    csrf_token_name = $token
} $masukAdmin.Cookies

Uji-Cek 'Kategori dengan rentang terbalik ditolak' (($kategoriSalah.Status -eq 302 -or $kategoriSalah.Status -eq 303) -and $kategoriSalah.Location -like '*admin/pengaturan*') "(status $($kategoriSalah.Status))"

$cekKategoriSalah = Ambil-DataPhp @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$b = $k->query("SELECT COUNT(*) AS jml FROM kategori_kelayakan WHERE nama = 'UJI8 Salah Rentang'")->fetch_assoc();

echo json_encode(['jml' => (int) $b['jml']]);
'@

Uji-Cek 'Kategori rentang terbalik tidak tersimpan' ([int] $cekKategoriSalah.jml -eq 0)

$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/pengaturan" $null $masukAdmin.Cookies).Html

$kategoriSimpan = Invoke-Http 'POST' "$script:BaseUrl/admin/pengaturan/kategori" @{
    nama            = 'UJI8 Layak HTTP'
    min_persentase  = '81'
    max_persentase  = '90'
    keterangan      = 'Kategori dibuat oleh pengujian HTTP Fase 8.'
    csrf_token_name = $token
} $masukAdmin.Cookies

Uji-Cek 'Kategori kelayakan berhasil ditambahkan' (($kategoriSimpan.Status -eq 302 -or $kategoriSimpan.Status -eq 303)) "(status $($kategoriSimpan.Status))"

$dataKategori = Ambil-DataPhp @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$b = $k->query("SELECT id, nama, min_persentase, max_persentase FROM kategori_kelayakan WHERE nama = 'UJI8 Layak HTTP'")->fetch_assoc();

echo json_encode([
    'id'   => $b ? (int) $b['id'] : 0,
    'nama' => $b ? $b['nama'] : '',
    'min'  => $b ? (float) $b['min_persentase'] : 0,
    'max'  => $b ? (float) $b['max_persentase'] : 0,
]);
'@

$idKategori = [int] $dataKategori.id

Uji-Cek 'Kategori baru tersimpan di basis data' ($idKategori -gt 0)
Uji-Cek 'Rentang kategori baru tersimpan benar' ([double] $dataKategori.min -eq 81 -and [double] $dataKategori.max -eq 90)

$halamanKategori = Invoke-Http 'GET' "$script:BaseUrl/admin/pengaturan" $null $masukAdmin.Cookies
Uji-Cek 'Kategori baru tampil pada halaman pengaturan' ($halamanKategori.Html -like '*UJI8 Layak HTTP*')

$token = Ambil-Token $halamanKategori.Html

$kategoriUbah = Invoke-Http 'POST' "$script:BaseUrl/admin/pengaturan/kategori/ubah/$idKategori" @{
    nama            = 'UJI8 Layak HTTP Ubah'
    min_persentase  = '82'
    max_persentase  = '91'
    keterangan      = 'Kategori diubah oleh pengujian HTTP Fase 8.'
    csrf_token_name = $token
} $masukAdmin.Cookies

Uji-Cek 'Kategori kelayakan berhasil diubah' (($kategoriUbah.Status -eq 302 -or $kategoriUbah.Status -eq 303)) "(status $($kategoriUbah.Status))"

$kodeCekKategoriUbah = @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$id = __ID__;
$b = $k->query("SELECT nama, min_persentase, max_persentase FROM kategori_kelayakan WHERE id = {$id}")->fetch_assoc();

echo json_encode([
    'nama' => $b ? $b['nama'] : '',
    'min'  => $b ? (float) $b['min_persentase'] : 0,
    'max'  => $b ? (float) $b['max_persentase'] : 0,
]);
'@

$kodeCekKategoriUbah = $kodeCekKategoriUbah.Replace('__AKAR__', ($akar -replace '\\', '/')).Replace('__ID__', [string] $idKategori)
$hasilKategoriUbah   = (Jalankan-PhpSementara -Kode $kodeCekKategoriUbah | Out-String).Trim() | ConvertFrom-Json

Uji-Cek 'Perubahan nama kategori tersimpan' ($hasilKategoriUbah.nama -eq 'UJI8 Layak HTTP Ubah')
Uji-Cek 'Perubahan rentang kategori tersimpan' ([double] $hasilKategoriUbah.min -eq 82 -and [double] $hasilKategoriUbah.max -eq 91)

$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/pengaturan" $null $masukAdmin.Cookies).Html

$kategoriHapus = Invoke-Http 'POST' "$script:BaseUrl/admin/pengaturan/kategori/hapus/$idKategori" @{
    csrf_token_name = $token
} $masukAdmin.Cookies

Uji-Cek 'Kategori kelayakan berhasil dihapus' (($kategoriHapus.Status -eq 302 -or $kategoriHapus.Status -eq 303)) "(status $($kategoriHapus.Status))"

$cekKategoriHapus = Ambil-DataPhp @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$b = $k->query("SELECT COUNT(*) AS jml FROM kategori_kelayakan WHERE nama LIKE 'UJI8%'")->fetch_assoc();

echo json_encode(['jml' => (int) $b['jml']]);
'@

Uji-Cek 'Kategori uji sudah terhapus dari basis data' ([int] $cekKategoriHapus.jml -eq 0)

# 9. Cadangan basis data.
$halamanBackup = Invoke-Http 'GET' "$script:BaseUrl/admin/backup" $null $masukAdmin.Cookies

Uji-Cek 'Halaman cadangan dapat dibuka' ($halamanBackup.Status -eq 200) "(status $($halamanBackup.Status))"
Uji-Cek 'Halaman cadangan memuat judul' ($halamanBackup.Html -like '*Cadangan Basis Data*')
Uji-Cek 'Halaman cadangan menyediakan tombol buat' ($halamanBackup.Html -like '*Buat Cadangan Sekarang*')
Uji-Cek 'Halaman cadangan menjelaskan pemulihan manual' ($halamanBackup.Html -like '*dilakukan secara manual*')

$token = Ambil-Token $halamanBackup.Html

$buatBackup = Invoke-Http 'POST' "$script:BaseUrl/admin/backup" @{
    awalan          = 'uji8-http'
    csrf_token_name = $token
} $masukAdmin.Cookies

Uji-Cek 'Cadangan baru berhasil dibuat' (($buatBackup.Status -eq 302 -or $buatBackup.Status -eq 303) -and $buatBackup.Location -like '*admin/backup*') "(status $($buatBackup.Status))"

$dataBackup = Ambil-DataPhp @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$b = $k->query("SELECT id, nama_file, path, ukuran FROM db_backup WHERE nama_file LIKE 'uji8-http-%' ORDER BY id DESC LIMIT 1")->fetch_assoc();
$id = $b ? (int) $b['id'] : 0;
$path = $b ? (string) $b['path'] : '';
$berkas = '__AKAR__/writable/backups/' . basename($path);

echo json_encode([
    'id'        => $id,
    'nama'      => $b ? $b['nama_file'] : '',
    'ukuran'    => $b ? (int) $b['ukuran'] : 0,
    'ada_berkas' => $path !== '' && is_file($berkas),
]);
'@

$idBackup = [int] $dataBackup.id

Uji-Cek 'Cadangan tercatat di basis data' ($idBackup -gt 0)
Uji-Cek 'Berkas cadangan tersedia di writable/backups' ([bool] $dataBackup.ada_berkas)
Uji-Cek 'Ukuran cadangan lebih dari nol' ([int] $dataBackup.ukuran -gt 0)

$halamanBackupBaru = Invoke-Http 'GET' "$script:BaseUrl/admin/backup" $null $masukAdmin.Cookies
Uji-Cek 'Cadangan baru tampil pada daftar' ($halamanBackupBaru.Html -like "*$($dataBackup.nama)*")

$unduh = Invoke-Http 'GET' "$script:BaseUrl/admin/backup/unduh/$idBackup" $null $masukAdmin.Cookies

Uji-Cek 'Cadangan dapat diunduh' ($unduh.Status -eq 200) "(status $($unduh.Status))"
Uji-Cek 'Unduhan bertipe SQL' ($unduh.Type -like '*application/sql*') "(tipe $($unduh.Type))"
Uji-Cek 'Isi unduhan memuat CREATE TABLE' ($unduh.Html -like '*CREATE TABLE*')
Uji-Cek 'Isi unduhan memuat INSERT INTO' ($unduh.Html -like '*INSERT INTO*')
Uji-Cek 'Isi unduhan memuat tabel users' ($unduh.Html -like '*CREATE TABLE*users*')

$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/backup" $null $masukAdmin.Cookies).Html

$hapusBackup = Invoke-Http 'POST' "$script:BaseUrl/admin/backup/hapus/$idBackup" @{
    csrf_token_name = $token
} $masukAdmin.Cookies

Uji-Cek 'Cadangan berhasil dihapus' (($hapusBackup.Status -eq 302 -or $hapusBackup.Status -eq 303)) "(status $($hapusBackup.Status))"

$cekBackupHapus = Ambil-DataPhp @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$b = $k->query("SELECT COUNT(*) AS jml FROM db_backup WHERE nama_file LIKE 'uji8-http-%'")->fetch_assoc();
$cadangan = $k->query("SELECT path FROM db_backup WHERE nama_file LIKE 'uji8-%'");
$adaBerkas = false;

while ($baris = $cadangan->fetch_assoc()) {
    $berkas = '__AKAR__/writable/backups/' . basename((string) $baris['path']);

    if (is_file($berkas)) {
        $adaBerkas = true;
    }
}

echo json_encode(['jml' => (int) $b['jml'], 'ada_berkas' => $adaBerkas]);
'@

Uji-Cek 'Catatan cadangan uji sudah terhapus' ([int] $cekBackupHapus.jml -eq 0)
Uji-Cek 'Berkas cadangan uji sudah terhapus' (-not [bool] $cekBackupHapus.ada_berkas)

# 10. Area admin tetap terkunci bagi guru.
$masukGuru = Masuk-Akun -Username 'guru1' -Passwords @('guru123', 'uji12345') -Area 'guru'
Uji-Cek 'Guru berhasil masuk' ($null -ne $masukGuru.Response)

$guruKePengaturan = Invoke-Http 'GET' "$script:BaseUrl/admin/pengaturan" $null $masukGuru.Cookies
$guruKeBackup     = Invoke-Http 'GET' "$script:BaseUrl/admin/backup" $null $masukGuru.Cookies

Uji-Cek 'Guru ditolak membuka halaman pengaturan (403)' ($guruKePengaturan.Status -eq 403) "(status $($guruKePengaturan.Status))"
Uji-Cek 'Guru ditolak membuka halaman cadangan (403)' ($guruKeBackup.Status -eq 403) "(status $($guruKeBackup.Status))"

# 11. Bersihkan data uji Fase 8.
$bersih = Ambil-DataPhp @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$k->query("DELETE FROM kategori_kelayakan WHERE nama LIKE 'UJI8%'");

$cadangan = $k->query("SELECT path FROM db_backup WHERE nama_file LIKE 'uji8-%'");

while ($baris = $cadangan->fetch_assoc()) {
    $berkas = '__AKAR__/writable/backups/' . basename((string) $baris['path']);

    if (is_file($berkas)) {
        @unlink($berkas);
    }
}

$k->query("DELETE FROM db_backup WHERE nama_file LIKE 'uji8-%'");

$kategori = $k->query("SELECT COUNT(*) AS jml FROM kategori_kelayakan WHERE nama LIKE 'UJI8%'")->fetch_assoc();
$backup   = $k->query("SELECT COUNT(*) AS jml FROM db_backup WHERE nama_file LIKE 'uji8-%'")->fetch_assoc();
$profil   = $k->query('SELECT website, nama_sekolah FROM pengaturan WHERE id = 1')->fetch_assoc();

echo json_encode([
    'kategori' => (int) $kategori['jml'],
    'backup'   => (int) $backup['jml'],
    'website'  => $profil ? $profil['website'] : '',
    'nama'     => $profil ? $profil['nama_sekolah'] : '',
]);
'@

Uji-Cek 'Data uji kategori bersih' ([int] $bersih.kategori -eq 0)
Uji-Cek 'Data uji cadangan bersih' ([int] $bersih.backup -eq 0)
Uji-Cek 'Profil sekolah kembali seperti semula' ($bersih.nama -eq $asli.nama_sekolah -and [string] $bersih.website -eq [string] $asli.website)

Selesai-Uji
