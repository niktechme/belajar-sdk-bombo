<#
    Membuat paket deploy produksi E-Belajar SDK Bombo.

    Hanya berkas yang diperlukan server yang disalin:
      app/, public/ (tanpa isi unggahan), vendor/, spark,
      composer.json, composer.lock

    Folder writable/ dibuat kosong beserta berkas penjaganya. Log, cache,
    sesi, debugbar, cadangan, kredensial sementara, dan unggahan lama TIDAK
    ikut disalin.

    Pemakaian:
        powershell -ExecutionPolicy Bypass -File tools\buat-paket-deploy.ps1 `
            -Tujuan D:\deploy\ebelajar

    Setelah paket dibuat, jalankan di server:
        composer install --no-dev --optimize-autoloader
        php spark key:generate
        php spark migrate --all
        php spark db:seed ProduksiSeeder
        php spark user:buat-admin
#>

param(
    [Parameter(Mandatory = $true)]
    [string]$Tujuan,

    [string]$Sumber = ''
)

$ErrorActionPreference = 'Stop'

if ([string]::IsNullOrWhiteSpace($Sumber)) {
    $Sumber = Split-Path -Parent $PSScriptRoot
}

$Sumber = (Resolve-Path -LiteralPath $Sumber).Path
$Tujuan = [System.IO.Path]::GetFullPath($Tujuan)

if ($Tujuan -eq $Sumber) {
    throw 'Folder tujuan tidak boleh sama dengan folder sumber.'
}

if (Test-Path -LiteralPath $Tujuan) {
    throw "Folder tujuan sudah ada: $Tujuan. Pilih folder baru atau kosongkan lebih dahulu."
}

New-Item -ItemType Directory -Force -Path $Tujuan | Out-Null

function Salin-Folder {
    param([string]$Nama, [string[]]$Kecuali = @())

    $asal  = Join-Path $Sumber $Nama
    $tuju  = Join-Path $Tujuan $Nama

    if (-not (Test-Path -LiteralPath $asal)) {
        Write-Host "Lewati (tidak ada): $Nama" -ForegroundColor DarkYellow
        return
    }

    $argumen = @($asal, $tuju, '/E', '/NFL', '/NDL', '/NJH', '/NJS', '/NP', '/R:1', '/W:1')

    foreach ($item in $Kecuali) {
        $argumen += '/XD'
        $argumen += (Join-Path $asal $item)
    }

    & robocopy @argumen | Out-Null
    $kode = $LASTEXITCODE

    if ($kode -ge 8) {
        throw "robocopy gagal untuk $Nama (kode $kode)."
    }

    Write-Host ("Disalin: {0}" -f $Nama) -ForegroundColor Green
}

# Folder aplikasi dan pustaka.
Salin-Folder 'app'
Salin-Folder 'vendor'
Salin-Folder 'public' -Kecuali @('uploads')

# Berkas tunggal di akar.
foreach ($berkas in @('spark', 'composer.json', 'composer.lock')) {
    $asal = Join-Path $Sumber $berkas

    if (Test-Path -LiteralPath $asal) {
        Copy-Item -LiteralPath $asal -Destination (Join-Path $Tujuan $berkas) -Force
        Write-Host ("Disalin: {0}" -f $berkas) -ForegroundColor Green
    }
}

# Struktur writable kosong.
$folderWritable = @('cache', 'logs', 'session', 'debugbar', 'uploads', 'backups', 'kredensial')

New-Item -ItemType Directory -Force -Path (Join-Path $Tujuan 'writable') | Out-Null

foreach ($folder in $folderWritable) {
    $jalur = Join-Path $Tujuan "writable\$folder"
    New-Item -ItemType Directory -Force -Path $jalur | Out-Null

    $index = Join-Path $jalur 'index.html'
    Set-Content -LiteralPath $index -Value '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title></title></head><body></body></html>' -Encoding UTF8
}

# Folder sensitif tidak boleh disajikan web.
foreach ($folder in @('logs', 'backups', 'kredensial')) {
    $htaccess = Join-Path $Tujuan "writable\$folder\.htaccess"
    Set-Content -LiteralPath $htaccess -Value "Require all denied`r`nOptions -Indexes" -Encoding ASCII
}

# Unggahan: hanya penjaga folder, bukan berkas pengguna lama.
$uploadsTujuan = Join-Path $Tujuan 'public\uploads'
New-Item -ItemType Directory -Force -Path $uploadsTujuan | Out-Null

foreach ($berkas in @('.htaccess', 'index.html')) {
    $asal = Join-Path $Sumber "public\uploads\$berkas"

    if (Test-Path -LiteralPath $asal) {
        Copy-Item -LiteralPath $asal -Destination (Join-Path $uploadsTujuan $berkas) -Force
    }
}

Write-Host ''
Write-Host ("Paket deploy siap di: {0}" -f $Tujuan) -ForegroundColor Cyan
Write-Host 'Langkah berikutnya di server:' -ForegroundColor Cyan
Write-Host '  composer install --no-dev --optimize-autoloader'
Write-Host '  php spark key:generate'
Write-Host '  php spark migrate --all'
Write-Host '  php spark db:seed ProduksiSeeder'
Write-Host '  php spark user:buat-admin'
