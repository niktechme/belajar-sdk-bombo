<#
    Uji otomatis Fase 7: angket kelayakan (Modul G).

    Cakupan:
    - Uji model/service Fase 7 (uji-model-fase7.php).
    - Admin dapat membuka daftar, formulir, kelola aspek/butir, dan rekap.
    - Admin dapat membuat angket, menambah aspek dan butir, mengubah status,
      serta menghapus angket melalui HTTP.
    - Penilai dapat membuka daftar angket, mengisi formulir Likert, dan
      melihat hasil pengisian.
    - Pengisian ganda ditolak.
    - Rekap admin menampilkan responden, persentase, kategori, dan saran.
    - Ekspor Excel dan PDF tersedia.
    - Area admin dan penilai saling terkunci sesuai peran.
    - Data uji dibersihkan di akhir.

    Prasyarat: server pengembangan berjalan (php spark serve).

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\uji-fase7.ps1
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Fase 7 - Angket Kelayakan (Modul G)'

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

    $berkas = Join-Path $env:TEMP ('uji-fase7-' + [guid]::NewGuid().ToString('N') + '.php')

    if (-not $Kode.TrimStart().StartsWith('<?php')) {
        $Kode = "<?php`n" + $Kode
    }

    [System.IO.File]::WriteAllText($berkas, $Kode, (New-Object System.Text.UTF8Encoding($false)))

    $keluaran = & php $berkas @Argumen
    Remove-Item $berkas -Force -ErrorAction SilentlyContinue

    return $keluaran
}

# 1. Uji model dan service Fase 7.
$keluaranModel = & php "$PSScriptRoot\uji-model-fase7.php" 2>&1
$kodeModel     = $LASTEXITCODE

$barisTotal = $keluaranModel | Select-String -Pattern 'Total pemeriksaan: (\d+), gagal: (\d+)' | Select-Object -Last 1

if ($null -ne $barisTotal) {
    $jumlahPemeriksaan = [int] $barisTotal.Matches[0].Groups[1].Value
    $jumlahGagal      = [int] $barisTotal.Matches[0].Groups[2].Value
} else {
    $jumlahPemeriksaan = 0
    $jumlahGagal      = 1
}

Uji-Cek "Uji model Fase 7 lulus ($jumlahPemeriksaan pemeriksaan)" ($kodeModel -eq 0 -and $jumlahGagal -eq 0) "gagal: $jumlahGagal"

# 2. Siapkan data uji.
$kodeSiap = @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$prefix = 'UJI FASE 7 HTTP';

function bersihkanHttp($k, $prefix): void
{
    $daftar = $k->query("SELECT id FROM angket WHERE judul LIKE '{$prefix}%' OR kode LIKE 'UJI7-%'");

    while ($baris = $daftar->fetch_assoc()) {
        $id = (int) $baris['id'];
        $responden = $k->query("SELECT id FROM angket_responden WHERE angket_id = {$id}");

        while ($orang = $responden->fetch_assoc()) {
            $k->query('DELETE FROM angket_jawaban WHERE responden_id = ' . (int) $orang['id']);
        }

        $k->query("DELETE FROM angket_responden WHERE angket_id = {$id}");
        $k->query("DELETE FROM angket_item WHERE angket_id = {$id}");
        $k->query("DELETE FROM angket_aspek WHERE angket_id = {$id}");
        $k->query("DELETE FROM angket WHERE id = {$id}");
    }
}

bersihkanHttp($k, $prefix);

$judul = $prefix . ' Angket Ahli Materi';

$k->query(
    "INSERT INTO angket (kode, judul, deskripsi, kelompok_responden, status, is_demo, created_at, updated_at) "
    . "VALUES ('UJI7-HTTP', '{$judul}', 'Data uji HTTP Fase 7.', 'ahli_materi', 'aktif', 0, NOW(), NOW())"
);
$angketId = (int) $k->insert_id;

$aspekIds = [];

foreach ([['Aspek HTTP Satu', 'Aspek pertama pengujian.'], ['Aspek HTTP Dua', 'Aspek kedua pengujian.']] as $urutan => $data) {
    $nomor = $urutan + 1;
    $k->query(
        "INSERT INTO angket_aspek (angket_id, nama_aspek, deskripsi, urutan, is_demo, created_at, updated_at) "
        . "VALUES ({$angketId}, '{$data[0]}', '{$data[1]}', {$nomor}, 0, NOW(), NOW())"
    );
    $aspekIds[] = (int) $k->insert_id;
}

$itemIds = [];

foreach ([
    [$aspekIds[0], 'Butir HTTP Satu'],
    [$aspekIds[0], 'Butir HTTP Dua'],
    [$aspekIds[1], 'Butir HTTP Tiga'],
    [$aspekIds[1], 'Butir HTTP Empat'],
] as $urutan => $data) {
    $nomor = ($urutan % 2) + 1;
    $k->query(
        "INSERT INTO angket_item (angket_id, aspek_id, pertanyaan, skala_min, skala_max, bobot, urutan, is_demo, created_at, updated_at) "
        . "VALUES ({$angketId}, {$data[0]}, '{$data[1]}', 1, 5, 1, {$nomor}, 0, NOW(), NOW())"
    );
    $itemIds[] = (int) $k->insert_id;
}

echo json_encode([
    'angket_id' => $angketId,
    'aspek_ids' => $aspekIds,
    'item_ids'  => $itemIds,
    'judul'     => $judul,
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

$dataSiap = $null -ne $dataUji -and $null -ne $dataUji.angket_id

Uji-Cek 'Data uji Fase 7 berhasil dibuat' $dataSiap (($keluaranSiap | Out-String).Trim())

if (-not $dataSiap) {
    Selesai-Uji
}

$idAngket = [int] $dataUji.angket_id
$idItem   = @($dataUji.item_ids)

# 3. Halaman admin.
$masukAdmin = Masuk-Akun -Username 'admin' -Passwords @('admin123', 'admin1234', 'uji12345') -Area 'admin'
Uji-Cek 'Admin berhasil masuk' ($null -ne $masukAdmin.Response)

$halamanAdmin = Invoke-Http 'GET' "$script:BaseUrl/admin/angket" $null $masukAdmin.Cookies
Uji-Cek 'Halaman angket admin dapat dibuka' ($halamanAdmin.Status -eq 200) "(status $($halamanAdmin.Status))"
Uji-Cek 'Halaman memuat judul Angket Kelayakan' ($halamanAdmin.Html -like '*Angket Kelayakan*')
Uji-Cek 'Halaman memuat angket uji' ($halamanAdmin.Html -like "*$($dataUji.judul)*")
Uji-Cek 'Menu Angket Kelayakan tampil pada sidebar admin' ($halamanAdmin.Html -like '*admin/angket*')

$halamanKelola = Invoke-Http 'GET' "$script:BaseUrl/admin/angket/kelola/$idAngket" $null $masukAdmin.Cookies
Uji-Cek 'Halaman kelola angket dapat dibuka' ($halamanKelola.Status -eq 200) "(status $($halamanKelola.Status))"
Uji-Cek 'Halaman kelola memuat aspek uji' ($halamanKelola.Html -like '*Aspek HTTP Satu*' -and $halamanKelola.Html -like '*Aspek HTTP Dua*')
Uji-Cek 'Halaman kelola memuat butir uji' ($halamanKelola.Html -like '*Butir HTTP Satu*')
Uji-Cek 'Halaman kelola menyediakan form tambah butir' ($halamanKelola.Html -like '*Tambah Butir*')

$halamanRekapKosong = Invoke-Http 'GET' "$script:BaseUrl/admin/angket/rekap/$idAngket" $null $masukAdmin.Cookies
Uji-Cek 'Halaman rekap kosong dapat dibuka' ($halamanRekapKosong.Status -eq 200) "(status $($halamanRekapKosong.Status))"
Uji-Cek 'Rekap kosong memberi pesan belum ada responden' ($halamanRekapKosong.Html -like '*belum memiliki responden*')

# 4. CRUD admin melalui HTTP.
$token = Ambil-Token $halamanAdmin.Html
$buat = Invoke-Http 'POST' "$script:BaseUrl/admin/angket" @{
    kode               = 'UJI7-ADM'
    judul              = 'UJI FASE 7 HTTP Angket Admin'
    deskripsi          = 'Dibuat melalui pengujian HTTP.'
    kelompok_responden = 'ahli_media'
    status             = 'draft'
    csrf_token_name    = $token
} $masukAdmin.Cookies

Uji-Cek 'Admin dapat membuat angket baru' (($buat.Status -eq 302 -or $buat.Status -eq 303) -and $buat.Location -like '*admin/angket*') "(status $($buat.Status), lokasi $($buat.Location))"

$kodeAmbilId = @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$angket = $k->query("SELECT id FROM angket WHERE kode = 'UJI7-ADM'")->fetch_assoc();
$id = $angket ? (int) $angket['id'] : 0;
$aspek = $k->query("SELECT id FROM angket_aspek WHERE angket_id = {$id} ORDER BY id ASC LIMIT 1")->fetch_assoc();
$aspekId = $aspek ? (int) $aspek['id'] : 0;

echo json_encode(['angket_id' => $id, 'aspek_id' => $aspekId]);
'@

$kodeAmbilId = $kodeAmbilId.Replace('__AKAR__', ($akar -replace '\\', '/'))
$dataAdmin   = (Jalankan-PhpSementara -Kode $kodeAmbilId | Out-String).Trim() | ConvertFrom-Json
$idAdmin     = [int] $dataAdmin.angket_id

Uji-Cek 'Angket admin baru tersimpan di basis data' ($idAdmin -gt 0)

$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/angket/kelola/$idAdmin" $null $masukAdmin.Cookies).Html
$tambahAspek = Invoke-Http 'POST' "$script:BaseUrl/admin/angket/kelola/$idAdmin/aspek" @{
    nama_aspek     = 'Aspek Admin HTTP'
    deskripsi      = 'Aspek dari pengujian HTTP.'
    urutan         = '1'
    csrf_token_name = $token
} $masukAdmin.Cookies

Uji-Cek 'Admin dapat menambah aspek' (($tambahAspek.Status -eq 302 -or $tambahAspek.Status -eq 303)) "(status $($tambahAspek.Status))"

$dataAdmin = (Jalankan-PhpSementara -Kode $kodeAmbilId | Out-String).Trim() | ConvertFrom-Json
$idAspek   = [int] $dataAdmin.aspek_id

$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/angket/kelola/$idAdmin" $null $masukAdmin.Cookies).Html
$tambahButir = Invoke-Http 'POST' "$script:BaseUrl/admin/angket/kelola/$idAdmin/butir" @{
    aspek_id       = [string] $idAspek
    pertanyaan     = 'Butir Admin HTTP'
    skala_min      = '1'
    skala_max      = '5'
    bobot          = '1'
    urutan         = '1'
    csrf_token_name = $token
} $masukAdmin.Cookies

Uji-Cek 'Admin dapat menambah butir' (($tambahButir.Status -eq 302 -or $tambahButir.Status -eq 303)) "(status $($tambahButir.Status))"

$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/angket" $null $masukAdmin.Cookies).Html
$aktifkan = Invoke-Http 'POST' "$script:BaseUrl/admin/angket/status/$idAdmin" @{
    status          = 'aktif'
    csrf_token_name = $token
} $masukAdmin.Cookies

Uji-Cek 'Admin dapat mengaktifkan angket' (($aktifkan.Status -eq 302 -or $aktifkan.Status -eq 303)) "(status $($aktifkan.Status))"

$kodeCekAdmin = @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$id = __ID__;
$angket = $k->query("SELECT status FROM angket WHERE id = {$id}")->fetch_assoc();
$aspek = $k->query("SELECT COUNT(*) AS jml FROM angket_aspek WHERE angket_id = {$id}")->fetch_assoc();
$butir = $k->query("SELECT COUNT(*) AS jml FROM angket_item WHERE angket_id = {$id}")->fetch_assoc();

echo json_encode([
    'status' => $angket ? $angket['status'] : '',
    'aspek'  => (int) $aspek['jml'],
    'butir'  => (int) $butir['jml'],
]);
'@

$kodeCekAdmin = $kodeCekAdmin.Replace('__AKAR__', ($akar -replace '\\', '/')).Replace('__ID__', [string] $idAdmin)
$cekAdmin = (Jalankan-PhpSementara -Kode $kodeCekAdmin | Out-String).Trim() | ConvertFrom-Json

Uji-Cek 'Angket admin berstatus aktif' ($cekAdmin.status -eq 'aktif')
Uji-Cek 'Aspek dan butir admin tersimpan' ([int] $cekAdmin.aspek -eq 1 -and [int] $cekAdmin.butir -eq 1)

$token = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/admin/angket" $null $masukAdmin.Cookies).Html
$hapusAdmin = Invoke-Http 'POST' "$script:BaseUrl/admin/angket/hapus/$idAdmin" @{
    csrf_token_name = $token
} $masukAdmin.Cookies

Uji-Cek 'Admin dapat menghapus angket tanpa responden' (($hapusAdmin.Status -eq 302 -or $hapusAdmin.Status -eq 303)) "(status $($hapusAdmin.Status))"

$kodeCekHapus = @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$id = __ID__;
$angket = $k->query("SELECT COUNT(*) AS jml FROM angket WHERE id = {$id}")->fetch_assoc();
$aspek = $k->query("SELECT COUNT(*) AS jml FROM angket_aspek WHERE angket_id = {$id}")->fetch_assoc();
$butir = $k->query("SELECT COUNT(*) AS jml FROM angket_item WHERE angket_id = {$id}")->fetch_assoc();

echo json_encode([
    'angket' => (int) $angket['jml'],
    'aspek'  => (int) $aspek['jml'],
    'butir'  => (int) $butir['jml'],
]);
'@

$kodeCekHapus = $kodeCekHapus.Replace('__AKAR__', ($akar -replace '\\', '/')).Replace('__ID__', [string] $idAdmin)
$cekHapus = (Jalankan-PhpSementara -Kode $kodeCekHapus | Out-String).Trim() | ConvertFrom-Json

Uji-Cek 'Angket admin beserta strukturnya terhapus' ([int] $cekHapus.angket -eq 0 -and [int] $cekHapus.aspek -eq 0 -and [int] $cekHapus.butir -eq 0)

# 5. Area penilai: daftar dan formulir.
$masukPenilai = Masuk-Akun -Username 'penilai1' -Passwords @('penilai123', 'uji12345') -Area 'penilai'
Uji-Cek 'Penilai berhasil masuk' ($null -ne $masukPenilai.Response)

$halamanPenilai = Invoke-Http 'GET' "$script:BaseUrl/penilai/angket" $null $masukPenilai.Cookies
Uji-Cek 'Halaman angket penilai dapat dibuka' ($halamanPenilai.Status -eq 200) "(status $($halamanPenilai.Status))"
Uji-Cek 'Halaman penilai memuat angket uji' ($halamanPenilai.Html -like "*$($dataUji.judul)*")
Uji-Cek 'Halaman penilai memuat tombol isi angket' ($halamanPenilai.Html -like '*Isi Angket*')
Uji-Cek 'Halaman penilai memuat riwayat pengisian' ($halamanPenilai.Html -like '*Riwayat Pengisian*')
Uji-Cek 'Menu Angket Kelayakan tampil pada sidebar penilai' ($halamanPenilai.Html -like '*penilai/angket*')

$halamanIsi = Invoke-Http 'GET' "$script:BaseUrl/penilai/angket/isi/$idAngket" $null $masukPenilai.Cookies
Uji-Cek 'Formulir isi angket dapat dibuka' ($halamanIsi.Status -eq 200) "(status $($halamanIsi.Status))"
Uji-Cek 'Formulir memuat seluruh butir uji' ($halamanIsi.Html -like '*Butir HTTP Satu*' -and $halamanIsi.Html -like '*Butir HTTP Empat*')
Uji-Cek 'Formulir memuat skala Likert' ($halamanIsi.Html -like '*Sangat Tidak Setuju*' -and $halamanIsi.Html -like '*Sangat Setuju*')
Uji-Cek 'Formulir memuat kolom saran' ($halamanIsi.Html -like '*Saran dan Masukan*')

# 6. Isi angket.
$token = Ambil-Token $halamanIsi.Html
$body  = @{
    nama_responden  = 'Penilai Uji Fase 7'
    saran           = 'Masukan uji HTTP Fase 7.'
    is_anonim       = '1'
    csrf_token_name = $token
}

foreach ($item in $idItem) {
    $body["skor[$item]"] = '5'
}

$simpan = Invoke-Http 'POST' "$script:BaseUrl/penilai/angket/isi/$idAngket" $body $masukPenilai.Cookies
Uji-Cek 'Penilai dapat mengirim jawaban angket' (($simpan.Status -eq 302 -or $simpan.Status -eq 303) -and $simpan.Location -like "*/penilai/angket/hasil/$idAngket*") "(status $($simpan.Status), lokasi $($simpan.Location))"

$halamanHasil = Invoke-Http 'GET' "$script:BaseUrl/penilai/angket/hasil/$idAngket" $null $masukPenilai.Cookies
Uji-Cek 'Halaman hasil pengisian dapat dibuka' ($halamanHasil.Status -eq 200) "(status $($halamanHasil.Status))"
Uji-Cek 'Hasil menampilkan persentase 100' ($halamanHasil.Html -like '*100,00%*')
Uji-Cek 'Hasil menampilkan kategori Sangat Layak' ($halamanHasil.Html -like '*Sangat Layak*')
Uji-Cek 'Hasil menampilkan nama anonim' ($halamanHasil.Html -like '*Responden Anonim*')
Uji-Cek 'Hasil menampilkan saran' ($halamanHasil.Html -like '*Masukan uji HTTP Fase 7.*')
Uji-Cek 'Hasil menampilkan rincian aspek' ($halamanHasil.Html -like '*Aspek HTTP Satu*' -and $halamanHasil.Html -like '*Aspek HTTP Dua*')

$halamanIsiUlang = Invoke-Http 'GET' "$script:BaseUrl/penilai/angket/isi/$idAngket" $null $masukPenilai.Cookies
Uji-Cek 'Formulir yang sudah diisi dialihkan ke hasil' (($halamanIsiUlang.Status -eq 302 -or $halamanIsiUlang.Status -eq 303) -and $halamanIsiUlang.Location -like "*/penilai/angket/hasil/$idAngket*") "(status $($halamanIsiUlang.Status), lokasi $($halamanIsiUlang.Location))"

$halamanPenilaiSetelah = Invoke-Http 'GET' "$script:BaseUrl/penilai/angket" $null $masukPenilai.Cookies
Uji-Cek 'Daftar penilai menandai angket sudah diisi' ($halamanPenilaiSetelah.Html -like '*Sudah diisi*')

# 7. Rekap dan ekspor admin setelah pengisian.
$halamanRekap = Invoke-Http 'GET' "$script:BaseUrl/admin/angket/rekap/$idAngket" $null $masukAdmin.Cookies
Uji-Cek 'Halaman rekap kelayakan dapat dibuka' ($halamanRekap.Status -eq 200) "(status $($halamanRekap.Status))"
Uji-Cek 'Rekap memuat responden anonim' ($halamanRekap.Html -like '*Responden Anonim*')
Uji-Cek 'Rekap memuat persentase 100' ($halamanRekap.Html -like '*100,00%*')
Uji-Cek 'Rekap memuat kategori Sangat Layak' ($halamanRekap.Html -like '*Sangat Layak*')
Uji-Cek 'Rekap memuat tabel responden' ($halamanRekap.Html -like '*Rekap Responden*')
Uji-Cek 'Rekap memuat rekap aspek' ($halamanRekap.Html -like '*Persentase per Aspek*')
Uji-Cek 'Rekap memuat grafik aspek' ($halamanRekap.Html -like '*grafikAspekKelayakan*')
Uji-Cek 'Rekap memuat saran responden' ($halamanRekap.Html -like '*Masukan uji HTTP Fase 7.*')

$ekspor = Invoke-Http 'GET' "$script:BaseUrl/admin/angket/rekap/$idAngket/ekspor" $null $masukAdmin.Cookies
Uji-Cek 'Ekspor Excel rekap kelayakan' (($ekspor.Status -eq 200) -and ($ekspor.Type -like '*spreadsheet*')) "(status $($ekspor.Status), tipe $($ekspor.Type))"

$pdf = Invoke-Http 'GET' "$script:BaseUrl/admin/angket/rekap/$idAngket/pdf" $null $masukAdmin.Cookies
Uji-Cek 'Ekspor PDF rekap kelayakan' (($pdf.Status -eq 200) -and ($pdf.Type -like '*application/pdf*')) "(status $($pdf.Status), tipe $($pdf.Type))"

# 8. Pengisian ganda ditolak di sisi server.
$token = Ambil-Token $halamanIsi.Html
$bodyUlang = @{
    nama_responden  = 'Penilai Uji Fase 7'
    saran           = 'Percobaan kedua.'
    csrf_token_name = $token
}

foreach ($item in $idItem) {
    $bodyUlang["skor[$item]"] = '4'
}

$simpanUlang = Invoke-Http 'POST' "$Script:BaseUrl/penilai/angket/isi/$idAngket" $bodyUlang $masukPenilai.Cookies
Uji-Cek 'Pengisian ganda ditolak' (($simpanUlang.Status -eq 302 -or $simpanUlang.Status -eq 303)) "(status $($simpanUlang.Status))"

$kodeCekGanda = @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$id = __ID__;
$responden = $k->query("SELECT COUNT(*) AS jml FROM angket_responden WHERE angket_id = {$id}")->fetch_assoc();

echo json_encode(['responden' => (int) $responden['jml']]);
'@

$kodeCekGanda = $kodeCekGanda.Replace('__AKAR__', ($akar -replace '\\', '/')).Replace('__ID__', [string] $idAngket)
$cekGanda = (Jalankan-PhpSementara -Kode $kodeCekGanda | Out-String).Trim() | ConvertFrom-Json
Uji-Cek 'Hanya satu responden tersimpan' ([int] $cekGanda.responden -eq 1)

# 9. Pembatasan peran.
$adminKePenilai = Invoke-Http 'GET' "$script:BaseUrl/penilai/angket" $null $masukAdmin.Cookies
Uji-Cek 'Admin ditolak membuka area penilai (403)' ($adminKePenilai.Status -eq 403) "(status $($adminKePenilai.Status))"

$penilaiKeAdmin = Invoke-Http 'GET' "$script:BaseUrl/admin/angket" $null $masukPenilai.Cookies
Uji-Cek 'Penilai ditolak membuka area admin (403)' ($penilaiKeAdmin.Status -eq 403) "(status $($penilaiKeAdmin.Status))"

# 10. Bersihkan data uji.
$kodeBersih = @'
require '__AKAR__/tests/lib/koneksi.php';

$k = koneksiBasisData();
$prefix = 'UJI FASE 7 HTTP';

$daftar = $k->query("SELECT id FROM angket WHERE judul LIKE '{$prefix}%' OR kode LIKE 'UJI7-%'");

while ($baris = $daftar->fetch_assoc()) {
    $id = (int) $baris['id'];
    $responden = $k->query("SELECT id FROM angket_responden WHERE angket_id = {$id}");

    while ($orang = $responden->fetch_assoc()) {
        $k->query('DELETE FROM angket_jawaban WHERE responden_id = ' . (int) $orang['id']);
    }

    $k->query("DELETE FROM angket_responden WHERE angket_id = {$id}");
    $k->query("DELETE FROM angket_item WHERE angket_id = {$id}");
    $k->query("DELETE FROM angket_aspek WHERE angket_id = {$id}");
    $k->query("DELETE FROM angket WHERE id = {$id}");
}

$sisaAngket = $k->query("SELECT COUNT(*) AS jml FROM angket WHERE judul LIKE '{$prefix}%' OR kode LIKE 'UJI7-%'")->fetch_assoc();
$sisaJawaban = $k->query(
    "SELECT COUNT(*) AS jml FROM angket_jawaban j "
    . "LEFT JOIN angket_responden r ON r.id = j.responden_id "
    . "WHERE r.id IS NULL"
)->fetch_assoc();

echo json_encode([
    'angket'   => (int) $sisaAngket['jml'],
    'jawaban'  => (int) $sisaJawaban['jml'],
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

Uji-Cek 'Data uji Fase 7 dibersihkan' ($null -ne $sisa -and [int] $sisa.angket -eq 0) (($keluaranBersih | Out-String).Trim())

Selesai-Uji
