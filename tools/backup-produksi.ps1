<#
.SYNOPSIS
    Cadangan harian basis data E-Belajar SDK Bombo untuk server Windows/XAMPP.

.DESCRIPTION
    Skrip ini membuat dump basis data dengan mysqldump, mengompresnya menjadi
    .sql.gz, menyimpannya di luar document root, dan menghapus cadangan yang
    lebih lama dari masa retensi (bawaan 14 hari).

    Kredensial dibaca dari berkas .env proyek bila parameter -User/-Sandi
    tidak diisi. Dengan cara ini kata sandi tidak perlu ditulis pada baris
    perintah Task Scheduler.

    Hak user MySQL yang dibutuhkan:
        SELECT, LOCK TABLES, SHOW VIEW, TRIGGER, EVENT
    Opsi --no-tablespaces dipakai agar hak PROCESS tidak diperlukan.

.PARAMETER NamaDatabase
    Nama basis data. Bawaan: database.default.database pada .env.

.PARAMETER User
    User MySQL cadangan. Bawaan: database.default.username pada .env.

.PARAMETER Sandi
    Kata sandi user MySQL. Bawaan: database.default.password pada .env.

.PARAMETER FolderCadangan
    Folder penyimpanan di luar document root. Bawaan:
    C:\cadangan-ebelajar-sdk-bombo

.PARAMETER RetensiHari
    Masa simpan cadangan dalam hari. Bawaan: 14.

.PARAMETER BerkasEnv
    Berkas .env yang dibaca. Bawaan: .env pada akar proyek.

.PARAMETER Mysqldump
    Path mysqldump.exe. Bila kosong, skrip mencari pada PATH dan lokasi
    XAMPP/Laragon/MySQL yang umum.

.PARAMETER Uji
    Tampilkan rencana tanpa menjalankan mysqldump dan tanpa menghapus berkas.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File tools\backup-produksi.ps1

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File tools\backup-produksi.ps1 `
        -NamaDatabase ebelajar_sdk_bombo_test -User dbuser -Sandi dbuser `
        -FolderCadangan D:\cadangan-uji -RetensiHari 14

.NOTES
    Pemulihan (ke basis data uji, bukan basis data aplikasi):
        gzip -dc ebelajar_YYYYMMDD_HHMMSS.sql.gz | mysql -u <user> -p <db_uji>

    Pada Windows tanpa gzip, gunakan 7-Zip:
        7z x ebelajar_YYYYMMDD_HHMMSS.sql.gz -so | mysql -u <user> -p <db_uji>
#>
[CmdletBinding()]
param(
    [string]$NamaDatabase = '',
    [string]$User = '',
    [string]$Sandi = '',
    [string]$Hostname = '127.0.0.1',
    [int]$Port = 3306,
    [string]$FolderCadangan = 'C:\cadangan-ebelajar-sdk-bombo',
    [int]$RetensiHari = 14,
    [string]$BerkasEnv = '',
    [string]$Mysqldump = '',
    [switch]$Uji
)

$ErrorActionPreference = 'Stop'

$akar = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..')).TrimEnd('\')

function Catat {
    param([string]$Pesan)

    Write-Host ('[{0}] {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $Pesan)
}

function Baca-Env {
    param([string]$Jalur)

    $nilai = @{}

    if (-not (Test-Path -LiteralPath $Jalur)) {
        return $nilai
    }

    foreach ($baris in Get-Content -LiteralPath $Jalur) {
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

function Cari-Mysqldump {
    param([string]$Petunjuk)

    if (-not [string]::IsNullOrWhiteSpace($Petunjuk)) {
        if (Test-Path -LiteralPath $Petunjuk) {
            return (Resolve-Path -LiteralPath $Petunjuk).Path
        }

        throw "Berkas mysqldump tidak ditemukan: $Petunjuk"
    }

    $perintah = Get-Command mysqldump.exe -ErrorAction SilentlyContinue

    if ($null -ne $perintah) {
        return $perintah.Source
    }

    $kandidat = @(
        'C:\xampp\mysql\bin\mysqldump.exe',
        'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqldump.exe',
        'C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqldump.exe'
    )

    foreach ($jalur in $kandidat) {
        if (Test-Path -LiteralPath $jalur) {
            return $jalur
        }
    }

    foreach ($pola in @(
        'C:\laragon\bin\mysql\*\bin\mysqldump.exe',
        'C:\Program Files\MariaDB*\bin\mysqldump.exe'
    )) {
        $cocok = Get-ChildItem -Path $pola -ErrorAction SilentlyContinue | Select-Object -First 1

        if ($null -ne $cocok) {
            return $cocok.FullName
        }
    }

    throw 'mysqldump.exe tidak ditemukan. Isi parameter -Mysqldump dengan path lengkap.'
}

function Kompres-Gzip {
    param([string]$Sumber, [string]$Tujuan)

    $masuk  = [IO.File]::OpenRead($Sumber)
    $keluar = [IO.File]::Create($Tujuan)
    $gzip   = New-Object IO.Compression.GZipStream($keluar, [IO.Compression.CompressionLevel]::Optimal)

    try {
        $masuk.CopyTo($gzip)
    } finally {
        $gzip.Dispose()
        $keluar.Dispose()
        $masuk.Dispose()
    }
}

#---------------------------------------------------------------------
# Kredensial dan lokasi
#---------------------------------------------------------------------
if ([string]::IsNullOrWhiteSpace($BerkasEnv)) {
    $BerkasEnv = Join-Path $akar '.env'
}

$konfigurasi = Baca-Env -Jalur $BerkasEnv

if ([string]::IsNullOrWhiteSpace($NamaDatabase)) {
    $NamaDatabase = [string]$konfigurasi['database.default.database']
}

if ([string]::IsNullOrWhiteSpace($User)) {
    $User = [string]$konfigurasi['database.default.username']
}

if ([string]::IsNullOrWhiteSpace($Sandi)) {
    $Sandi = [string]$konfigurasi['database.default.password']
}

if ([string]::IsNullOrWhiteSpace($NamaDatabase)) {
    throw 'Nama basis data belum diisi dan tidak ditemukan pada .env.'
}

if ([string]::IsNullOrWhiteSpace($User)) {
    throw 'User MySQL belum diisi dan tidak ditemukan pada .env.'
}

if ($RetensiHari -lt 1) {
    throw 'RetensiHari minimal 1 hari.'
}

$dump = Cari-Mysqldump -Petunjuk $Mysqldump

$folderPenuh = [IO.Path]::GetFullPath($FolderCadangan).TrimEnd('\')
$akarPenuh   = $akar + '\'

$diDalamAkar = $folderPenuh.Equals($akar, [StringComparison]::OrdinalIgnoreCase) -or $folderPenuh.StartsWith($akarPenuh, [StringComparison]::OrdinalIgnoreCase)

if ($diDalamAkar) {
    throw "Folder cadangan ($FolderCadangan) berada di dalam folder aplikasi/document root. Pindahkan ke luar $akar."
}

Catat "Basis data      : $NamaDatabase"
Catat "Server          : $Hostname`:$Port"
Catat "User cadangan   : $User"
Catat "Folder cadangan : $folderPenuh"
Catat "Retensi         : $RetensiHari hari"
Catat "mysqldump       : $dump"

if ($Uji) {
    Catat 'Mode uji: tidak ada dump yang dibuat dan tidak ada berkas yang dihapus.'
    exit 0
}

New-Item -ItemType Directory -Force -Path $folderPenuh | Out-Null

$stempel = Get-Date -Format 'yyyyMMdd_HHmmss'
$nama    = "ebelajar_${NamaDatabase}_${stempel}.sql.gz"
$tujuan  = Join-Path $folderPenuh $nama
$sqlSementara = Join-Path $folderPenuh ("ebelajar_${NamaDatabase}_${stempel}.sql")
$galatSementara = Join-Path $env:TEMP ("ebelajar-backup-{0}.err" -f ([guid]::NewGuid().ToString('N')))
$berkasOpsi = Join-Path $env:TEMP ("ebelajar-backup-{0}.cnf" -f ([guid]::NewGuid().ToString('N')))

$sandiAman = $Sandi.Replace('\', '\\').Replace('"', '\"')

$isiOpsi = @(
    '[client]'
    "user=$User"
    "password=`"$sandiAman`""
    "host=$Hostname"
    "port=$Port"
    'default-character-set=utf8mb4'
) -join "`r`n"

[IO.File]::WriteAllText($berkasOpsi, $isiOpsi, [Text.Encoding]::ASCII)

try {
    $argumen = @(
        ('--defaults-extra-file="' + $berkasOpsi + '"'),
        '--single-transaction',
        '--quick',
        '--routines',
        '--triggers',
        '--events',
        '--no-tablespaces',
        '--default-character-set=utf8mb4',
        ('"' + $NamaDatabase + '"')
    ) -join ' '

    Catat "Mulai mencadangkan ke $tujuan"

    $mulai = New-Object System.Diagnostics.ProcessStartInfo
    $mulai.FileName = $dump
    $mulai.Arguments = $argumen
    $mulai.UseShellExecute = $false
    $mulai.RedirectStandardOutput = $true
    $mulai.RedirectStandardError = $true
    $mulai.CreateNoWindow = $true

    $proses = New-Object System.Diagnostics.Process
    $proses.StartInfo = $mulai

    [void]$proses.Start()

    $tugasGalat = $proses.StandardError.ReadToEndAsync()
    $aliran = [IO.File]::Create($sqlSementara)

    try {
        $proses.StandardOutput.BaseStream.CopyTo($aliran)
    } finally {
        $aliran.Dispose()
    }

    $proses.WaitForExit()
    $pesanGalat = $tugasGalat.Result

    if ($proses.ExitCode -ne 0) {
        throw "mysqldump gagal (kode $($proses.ExitCode)). $pesanGalat"
    }

    if (-not (Test-Path -LiteralPath $sqlSementara) -or (Get-Item -LiteralPath $sqlSementara).Length -eq 0) {
        throw 'Hasil mysqldump kosong.'
    }

    Kompres-Gzip -Sumber $sqlSementara -Tujuan $tujuan
    Remove-Item -LiteralPath $sqlSementara -Force

    $ukuran = (Get-Item -LiteralPath $tujuan).Length

    Catat ("Selesai: {0} ({1:N0} byte)" -f $tujuan, $ukuran)

    $batas = (Get-Date).AddDays(-$RetensiHari)
    $kedaluwarsa = Get-ChildItem -LiteralPath $folderPenuh -Filter 'ebelajar_*.sql.gz' -File |
        Where-Object { $_.LastWriteTime -lt $batas }

    foreach ($lama in $kedaluwarsa) {
        Remove-Item -LiteralPath $lama.FullName -Force
        Catat "Hapus cadangan kedaluwarsa: $($lama.FullName)"
    }

    Catat 'Selesai.'
    exit 0
} catch {
    if (Test-Path -LiteralPath $sqlSementara) {
        Remove-Item -LiteralPath $sqlSementara -Force -ErrorAction SilentlyContinue
    }

    if (Test-Path -LiteralPath $tujuan) {
        Remove-Item -LiteralPath $tujuan -Force -ErrorAction SilentlyContinue
    }

    Catat ("GAGAL: " + $_.Exception.Message)
    exit 1
} finally {
    Remove-Item -LiteralPath $berkasOpsi -Force -ErrorAction SilentlyContinue
    Remove-Item -LiteralPath $galatSementara -Force -ErrorAction SilentlyContinue
}
