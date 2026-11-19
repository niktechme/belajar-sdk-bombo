<#
    Menjalankan seluruh skrip uji otomatis aplikasi E-Belajar SDK Bombo.

    SELURUH pengujian hanya berjalan pada basis data uji terpisah
    (ebelajar_sdk_bombo_test) dan server uji http://127.0.0.1:8081.
    Skrip ini berhenti dengan pesan jelas bila lingkungan tidak sesuai,
    sehingga basis data aplikasi tidak pernah tersentuh.

    Prasyarat:
    - PHP tersedia pada PATH
    - MySQL/MariaDB berjalan dan kredensial pada .env.testing valid
    - .env.testing berisi CI_ENVIRONMENT = development,
      database.defaultGroup = tests, dan database.tests.database yang
      berakhiran _test

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\run-tests.ps1
#>

$ErrorActionPreference = 'Stop'

$akar      = Split-Path -Parent $PSScriptRoot
$berkasUji = Join-Path $akar '.env.testing'
$contohUji = Join-Path $akar '.env.testing.example'
$portUji   = 8081

function Hentikan-Pengujian {
    param([string]$Pesan)

    Write-Host ''
    Write-Host ('PENGUJIAN DIHENTIKAN: ' + $Pesan) -ForegroundColor Red
    Write-Host 'Tidak ada data aplikasi yang disentuh.' -ForegroundColor Red
    exit 3
}

function Baca-Env {
    param([string]$Berkas)

    $nilai = @{}

    if (-not (Test-Path -LiteralPath $Berkas)) {
        return $nilai
    }

    foreach ($baris in Get-Content -LiteralPath $Berkas) {
        $bersih = $baris.Trim()

        if ($bersih -eq '' -or $bersih.StartsWith('#') -or -not $bersih.Contains('=')) {
            continue
        }

        $posisi = $bersih.IndexOf('=')

        if ($posisi -le 0) {
            continue
        }

        $kunci = $bersih.Substring(0, $posisi).Trim()
        $isi   = $bersih.Substring($posisi + 1).Trim()

        if ($isi.Length -ge 2) {
            if (($isi.StartsWith("'") -and $isi.EndsWith("'")) -or ($isi.StartsWith('"') -and $isi.EndsWith('"'))) {
                $isi = $isi.Substring(1, $isi.Length - 2)
            }
        }

        $nilai[$kunci] = $isi
    }

    return $nilai
}

if (-not (Test-Path -LiteralPath $berkasUji)) {
    $pesanSalin = 'Salin contoh konfigurasi uji terlebih dahulu: Copy-Item .env.testing.example .env.testing'

    if (-not (Test-Path -LiteralPath $contohUji)) {
        $pesanSalin = 'Berkas .env.testing.example juga tidak ditemukan.'
    }

    Hentikan-Pengujian "berkas .env.testing tidak ditemukan pada $akar. $pesanSalin Lalu isi placeholder di dalamnya."
}

$konfigUji = Baca-Env -Berkas $berkasUji
$konfigApp = Baca-Env -Berkas (Join-Path $akar '.env')

$dbUji     = [string]$konfigUji['database.tests.database']
$dbApp     = [string]$konfigApp['database.default.database']
$lingkungan = [string]$konfigUji['CI_ENVIRONMENT']
$grupUji    = [string]$konfigUji['database.defaultGroup']

if ($lingkungan -notin @('development', 'testing')) {
    Hentikan-Pengujian "CI_ENVIRONMENT pada .env.testing harus 'development' atau 'testing', ditemukan '$lingkungan'."
}

if ($grupUji -ne 'tests') {
    Hentikan-Pengujian "database.defaultGroup pada .env.testing harus 'tests', ditemukan '$grupUji'."
}

if ([string]::IsNullOrWhiteSpace($dbUji) -or -not $dbUji.EndsWith('_test')) {
    Hentikan-Pengujian "database.tests.database harus berupa basis data uji berakhiran _test, ditemukan '$dbUji'."
}

if ($dbApp -ne '' -and $dbUji -eq $dbApp) {
    Hentikan-Pengujian "basis data uji sama dengan basis data aplikasi ('$dbApp')."
}

# Terapkan .env.testing sebagai environment variable proses. CodeIgniter
# tidak menimpa environment variable yang sudah ada, sehingga nilai uji
# selalu menang atas .env.
foreach ($kunci in $konfigUji.Keys) {
    [Environment]::SetEnvironmentVariable($kunci, [string]$konfigUji[$kunci], 'Process')
}

$env:CI_ENVIRONMENT = $lingkungan
$baseUrl = ([string]$konfigUji['app.baseURL']).TrimEnd('/')

if ([string]::IsNullOrWhiteSpace($baseUrl)) {
    Hentikan-Pengujian 'app.baseURL pada .env.testing belum diisi.'
}

$env:E_BASE_URL = $baseUrl

#---------------------------------------------------------------------
# Pembungkus PHP untuk pengujian
#---------------------------------------------------------------------
# DotEnv CodeIgniter mengisi $_ENV dari .env sehingga dapat menimpa
# environment variable proses. Pembungkus ini memasang auto_prepend_file
# yang menetapkan nilai .env.testing SEBELUM .env dimuat. Seluruh
# pemanggilan `php` (termasuk oleh skrip uji anak dan server uji) memakai
# pembungkus ini.
$phpAsli = (Get-Command php -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1).Source

if ([string]::IsNullOrWhiteSpace($phpAsli)) {
    Hentikan-Pengujian 'PHP tidak ditemukan pada PATH.'
}

$prependUji = Join-Path $PSScriptRoot 'lib\prepend-env-uji.php'
$folderBin  = Join-Path $akar 'writable\logs\bin-uji'

if (-not (Test-Path -LiteralPath $prependUji)) {
    Hentikan-Pengujian "berkas $prependUji tidak ditemukan."
}

New-Item -ItemType Directory -Force -Path $folderBin | Out-Null

$pembungkus = Join-Path $folderBin 'php.cmd'
$isiPembungkus = "@echo off`r`n`"$phpAsli`" -d auto_prepend_file=`"$prependUji`" %*`r`n"
Set-Content -LiteralPath $pembungkus -Value $isiPembungkus -Encoding ASCII

$env:PATH = $folderBin + ';' + $env:PATH

Write-Host ''
Write-Host ('=' * 70) -ForegroundColor Cyan
Write-Host 'LINGKUNGAN PENGUJIAN' -ForegroundColor Cyan
Write-Host ('=' * 70) -ForegroundColor Cyan
Write-Host ("Lingkungan      : {0}" -f $env:CI_ENVIRONMENT)
Write-Host ("Basis data uji  : {0}" -f $dbUji)
Write-Host ("Basis data app  : {0} (TIDAK DISENTUH)" -f $dbApp)
Write-Host ("Server uji      : {0}" -f $baseUrl)

#---------------------------------------------------------------------
# Siapkan basis data uji
#---------------------------------------------------------------------
Write-Host ''
Write-Host 'Menyiapkan basis data uji ...' -ForegroundColor Yellow

& php "$PSScriptRoot\lib\siapkan-db-uji.php"

if ($LASTEXITCODE -ne 0) {
    Hentikan-Pengujian 'basis data uji gagal disiapkan.'
}

$cekDb = & php "$PSScriptRoot\lib\cek-db-uji.php" 2>&1

if ($LASTEXITCODE -ne 0) {
    Hentikan-Pengujian ("pemeriksaan basis data uji gagal: " + ($cekDb -join ' '))
}

Write-Host ("Koneksi uji     : {0}" -f ($cekDb -join ' ')) -ForegroundColor Green

# Migrasi dijalankan pada lingkungan `testing` agar CodeIgniter tidak
# melewati migrasi yang memakai grup koneksi `tests` (perilaku kerangka
# pada lingkungan non-testing). Server uji tetap berjalan pada lingkungan
# `development` setelah variabel ini dihapus.
$env:E_UJI_ENVIRONMENT = 'testing'
& php "$akar\spark" migrate
$kodeMigrasi = $LASTEXITCODE
Remove-Item Env:\E_UJI_ENVIRONMENT -ErrorAction SilentlyContinue

if ($kodeMigrasi -ne 0) {
    Hentikan-Pengujian 'migrasi basis data uji gagal.'
}

& php "$akar\spark" db:seed ProduksiSeeder | Out-Null
& php "$akar\spark" db:seed DemoSeeder | Out-Null

if ($LASTEXITCODE -ne 0) {
    Hentikan-Pengujian 'seeder basis data uji gagal.'
}

#---------------------------------------------------------------------
# Jalankan server uji
#---------------------------------------------------------------------
$keluaranServer = Join-Path $akar 'writable\logs\server-uji.log'
$galatServer    = Join-Path $akar 'writable\logs\server-uji-error.log'

# Pastikan port uji tidak dipakai server lain (misalnya sisa pengujian
# sebelumnya). Hanya port uji yang dibersihkan.
$pemakaiPort = Get-NetTCPConnection -LocalPort $portUji -State Listen -ErrorAction SilentlyContinue

if ($null -ne $pemakaiPort) {
    foreach ($pemakai in $pemakaiPort) {
        Stop-Process -Id $pemakai.OwningProcess -Force -ErrorAction SilentlyContinue
    }

    Start-Sleep -Milliseconds 500
}

$routerUji = Join-Path $akar 'vendor\codeigniter4\framework\system\rewrite.php'
$publik    = Join-Path $akar 'public'

$server = Start-Process -FilePath 'cmd.exe' `
    -ArgumentList @('/c', $pembungkus, '-S', ('127.0.0.1:' + $portUji), '-t', $publik, $routerUji) `
    -WorkingDirectory $akar -PassThru -WindowStyle Hidden `
    -RedirectStandardOutput $keluaranServer -RedirectStandardError $galatServer

$siap     = $false
$informasi = $null

for ($i = 0; $i -lt 60; $i++) {
    Start-Sleep -Milliseconds 500

    if ($server.HasExited) {
        break
    }

    try {
        $respons = Invoke-WebRequest -Uri ($baseUrl + '/uji-lingkungan') -UseBasicParsing -TimeoutSec 3
        $informasi = $respons.Content | ConvertFrom-Json
        $siap = $true
        break
    } catch {
        # server belum siap
    }
}

if (-not $siap) {
    if (-not $server.HasExited) {
        Stop-Process -Id $server.Id -Force
    }

    $pesanServer = ''

    if (Test-Path -LiteralPath $galatServer) {
        $pesanServer = (Get-Content -LiteralPath $galatServer -Raw)
    }

    Hentikan-Pengujian ("server uji tidak dapat dijalankan pada $baseUrl. " + $pesanServer)
}

if ($informasi.lingkungan -ne $lingkungan -or $informasi.database -ne $dbUji) {
    Stop-Process -Id $server.Id -Force

    Hentikan-Pengujian ("server uji menunjuk ke lingkungan/database yang salah (lingkungan='" + $informasi.lingkungan + "', database='" + $informasi.database + "').")
}

Write-Host ("Server uji siap : {0} (database {1})" -f $baseUrl, $informasi.database) -ForegroundColor Green

$totalGagal = 0
$hasilSkrip = @()

try {
    $skrip = @(
        'uji-fase2.ps1',
        'uji-fase3.ps1',
        'uji-fase4.ps1',
        'uji-fase41.ps1',
        'uji-fase5.ps1',
        'uji-fase5cd.ps1',
        'uji-opsi-teracak.ps1',
        'uji-fase6.ps1',
        'uji-fase7.ps1',
        'uji-fase8.ps1',
        'uji-keamanan.ps1',
        'uji-kredensial.ps1',
        'uji-perintah-pengguna.ps1',
        'uji-impor-data-sekolah.ps1',
        'uji-seeder-siswa-dapodik.ps1',
        'uji-seeder-produksi.ps1',
        'uji-demo-bersihkan.ps1'
    )

    foreach ($nama in $skrip) {
        $alamat = Join-Path $PSScriptRoot $nama

        Write-Host ''
        Write-Host ('=' * 70) -ForegroundColor Yellow
        Write-Host ("Menjalankan {0}" -f $nama) -ForegroundColor Yellow
        Write-Host ('=' * 70) -ForegroundColor Yellow

        # Bersihkan cache (mengatur ulang pembatas percobaan login),
        # kembalikan data uji ke kondisi awal, dan pastikan data demo
        # tersedia secara utuh agar setiap skrip berdiri sendiri.
        & php "$akar\spark" cache:clear | Out-Null
        & php "$PSScriptRoot\lib\reset-data-uji.php" | Out-Null
        & php "$akar\spark" db:seed DemoSeeder | Out-Null

        $keluaran = @(& powershell -NoProfile -ExecutionPolicy Bypass -File $alamat 2>&1 | ForEach-Object {
            Write-Host $_
            $_
        })
        $kode = $LASTEXITCODE
        $teks = ($keluaran | Out-String)
        $cocok = [regex]::Match($teks, 'Total pemeriksaan:\s*(\d+),\s*gagal:\s*(\d+)')

        if ($cocok.Success) {
            $jumlahCek = [int] $cocok.Groups[1].Value
            $jumlahGagalSkrip = [int] $cocok.Groups[2].Value
        } else {
            $jumlahCek = 0
            $jumlahGagalSkrip = if ($kode -ne 0) { 1 } else { 0 }
        }

        $status = if ($teks -match '(?i)dilewati') {
            'Dilewati'
        } elseif ($kode -eq 0) {
            'Lulus'
        } else {
            'GAGAL'
        }

        $hasilSkrip += [pscustomobject]@{
            Nama        = $nama
            Pemeriksaan = $jumlahCek
            Gagal       = $jumlahGagalSkrip
            Status      = $status
        }

        if ($kode -ne 0) {
            $totalGagal++
        }

        & php "$akar\spark" cache:clear | Out-Null
        & php "$PSScriptRoot\lib\reset-data-uji.php" | Out-Null
    }

    # Uji tambahan: integritas aset, skema basis data, kebijakan sandi,
    # dan pemeriksaan tampilan berbasis peramban.
    $ujiTambahan = @(
        'uji-aset.php',
        'uji-skema.php',
        'uji-kebijakan-sandi.php',
        'uji-kredensial.php',
        'uji-konfigurasi-produksi.php',
        'uji-publik.php',
        'uji-kredensial-bersihkan.php',
        'uji-override-migrasi.php',
        'uji-teks-terlarang.php',
        'uji-youtube.php',
        'uji-browser.php'
    )

    foreach ($berkas in $ujiTambahan) {
        Write-Host ''
        Write-Host ('=' * 70) -ForegroundColor Yellow
        Write-Host ("Menjalankan {0}" -f $berkas) -ForegroundColor Yellow
        Write-Host ('=' * 70) -ForegroundColor Yellow

        $keluaran = @(& php (Join-Path $PSScriptRoot $berkas) 2>&1 | ForEach-Object {
            Write-Host $_
            $_
        })
        $kode = $LASTEXITCODE
        $teks = ($keluaran | Out-String)
        $cocok = [regex]::Match($teks, 'Total pemeriksaan:\s*(\d+),\s*gagal:\s*(\d+)')

        if ($cocok.Success) {
            $jumlahCek = [int] $cocok.Groups[1].Value
            $jumlahGagalSkrip = [int] $cocok.Groups[2].Value
        } else {
            $jumlahCek = 0
            $jumlahGagalSkrip = if ($kode -ne 0) { 1 } else { 0 }
        }

        $status = if ($teks -match '(?i)dilewati') {
            'Dilewati'
        } elseif ($kode -eq 0) {
            'Lulus'
        } else {
            'GAGAL'
        }

        $hasilSkrip += [pscustomobject]@{
            Nama        = $berkas
            Pemeriksaan = $jumlahCek
            Gagal       = $jumlahGagalSkrip
            Status      = $status
        }

        if ($kode -ne 0) {
            $totalGagal++
        }
    }

    # Tabel ringkasan disusun otomatis dari keluaran setiap skrip.
    Write-Host ''
    Write-Host ('=' * 70) -ForegroundColor Cyan
    Write-Host 'TABEL RINGKASAN PENGUJIAN' -ForegroundColor Cyan
    Write-Host ('=' * 70) -ForegroundColor Cyan
    Write-Host ($hasilSkrip | Format-Table -Property Nama, Pemeriksaan, Gagal, Status -AutoSize | Out-String)
    Write-Host ('-' * 70) -ForegroundColor Cyan

    $totalPemeriksaan = ($hasilSkrip | Measure-Object -Property Pemeriksaan -Sum).Sum
    $totalGagalCek    = ($hasilSkrip | Measure-Object -Property Gagal -Sum).Sum
    $totalLulus       = $totalPemeriksaan - $totalGagalCek

    Write-Host ("TOTAL: {0} skrip | {1} pemeriksaan | {2} gagal | {3} lulus" -f $hasilSkrip.Count, $totalPemeriksaan, $totalGagalCek, $totalLulus) -ForegroundColor Cyan
    Write-Host ('=' * 70) -ForegroundColor Cyan
} finally {
    if ($null -ne $server -and -not $server.HasExited) {
        Stop-Process -Id $server.Id -Force
        Write-Host ''
        Write-Host 'Server uji dihentikan.' -ForegroundColor Cyan
    }

    # Hentikan proses PHP yang masih mendengarkan pada port uji (anak proses
    # dari `php spark serve`).
    $sisaPort = Get-NetTCPConnection -LocalPort $portUji -State Listen -ErrorAction SilentlyContinue

    if ($null -ne $sisaPort) {
        foreach ($sisa in $sisaPort) {
            Stop-Process -Id $sisa.OwningProcess -Force -ErrorAction SilentlyContinue
        }
    }
}

Write-Host ''
Write-Host ('=' * 70) -ForegroundColor Yellow

if ($totalGagal -gt 0) {
    Write-Host ("{0} skrip uji gagal." -f $totalGagal) -ForegroundColor Red
    exit(1)
}

Write-Host 'Seluruh skrip uji lulus.' -ForegroundColor Green
exit(0)
