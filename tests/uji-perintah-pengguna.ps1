<#
    Uji perintah CLI pengguna pada basis data uji.

    Cakupan:
    - `user:buat-admin` menolak kata sandi yang melanggar kebijakan.
    - `user:buat-admin` membuat akun bila kata sandi memenuhi kebijakan.
    - `user:reset-sandi` tidak mencetak kata sandi ke layar.
    - Kata sandi acak disimpan pada berkas sekali baca, bukan di layar/log.
    - Seluruh perintah berjalan pada basis data uji.

    WAJIB dijalankan melalui tests/run-tests.ps1 agar environment dan
    pembungkus PHP menunjuk ke basis data uji.

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\run-tests.ps1
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Perintah CLI Pengguna'

$akar = Split-Path -Parent $PSScriptRoot

if ([string]::IsNullOrWhiteSpace($env:E_BASE_URL) -or $env:E_BASE_URL -notlike '*8081*') {
    Write-Host 'PENGUJIAN DIHENTIKAN: jalankan melalui tests\run-tests.ps1 (environment basis data uji).' -ForegroundColor Red
    exit 3
}

$phpAktif = (Get-Command php -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1).Source

if ($phpAktif -notlike '*php.cmd') {
    Write-Host 'PENGUJIAN DIHENTIKAN: pembungkus PHP basis data uji tidak aktif.' -ForegroundColor Red
    exit 3
}

function Baca-JsonPhp {
    param([object[]]$Keluaran)

    try {
        return (($Keluaran | Out-String).Trim() | ConvertFrom-Json)
    } catch {
        return $null
    }
}

function Jalankan-Spark {
    param(
        [string]$Perintah,
        [string]$Masukan
    )

    $keluaran = ($Masukan | & php "$akar\spark" $Perintah 2>&1)
    $kode     = $LASTEXITCODE

    return [pscustomobject]@{
        Kode     = $kode
        Keluaran = ($keluaran | ForEach-Object { $_.ToString() })
    }
}

$folderKredensial = Join-Path $akar 'writable\kredensial'

try {
    # 1. Kata sandi lemah ditolak.
    $lemah = Jalankan-Spark 'user:buat-admin' @"
uji-admin-lemah
Admin Lemah
uji-admin-lemah@contoh.sch.id
admin123
admin123
"@

    $teksLemah = ($lemah.Keluaran -join "`n")

    Uji-Cek 'user:buat-admin menolak kata sandi umum' ($lemah.Kode -ne 0 -and $teksLemah -match 'umum|mudah ditebak')
    Uji-Cek 'Perintah menampilkan basis data uji yang dipakai' ($teksLemah -match 'ebelajar_sdk_bombo_test')

    $cariLemah = Baca-JsonPhp (& php "$PSScriptRoot\lib\uji-seeder-bantu.php" cari 'uji-admin-lemah' 2>&1)

    Uji-Cek 'Akun dengan kata sandi lemah tidak dibuat' ($null -ne $cariLemah -and [int]$cariLemah.ada -eq 0)

    # 2. Kata sandi kuat diterima.
    $kuat = Jalankan-Spark 'user:buat-admin' @"
uji-admin-uji
Admin Uji Perintah
uji-admin-uji@contoh.sch.id
UjiAdmin2026
UjiAdmin2026
"@

    $teksKuat = ($kuat.Keluaran -join "`n")
    $cariKuat = Baca-JsonPhp (& php "$PSScriptRoot\lib\uji-seeder-bantu.php" cari 'uji-admin-uji' 2>&1)

    Uji-Cek 'user:buat-admin menerima kata sandi yang memenuhi kebijakan' ($kuat.Kode -eq 0 -and $teksKuat -match 'berhasil dibuat')
    Uji-Cek 'Akun administrator uji tersimpan di basis data uji' ($null -ne $cariKuat -and [int]$cariKuat.ada -eq 1)

    # 3. Reset sandi eksplisit tidak mencetak sandi.
    $sandiEksplisit = 'GuruUji2026'
    $reset = Jalankan-Spark 'user:reset-sandi' @"
guru1
$sandiEksplisit
$sandiEksplisit
"@

    $teksReset = ($reset.Keluaran -join "`n")

    Uji-Cek 'user:reset-sandi berhasil untuk kata sandi eksplisit' ($reset.Kode -eq 0)
    Uji-Cek 'user:reset-sandi tidak mencetak kata sandi eksplisit' (-not $teksReset.Contains($sandiEksplisit))
    Uji-Cek 'user:reset-sandi menampilkan basis data uji yang dipakai' ($teksReset -match 'ebelajar_sdk_bombo_test')

    # 4. Reset sandi acak tidak mencetak sandi, hanya lokasi berkas.
    $resetAcak = Jalankan-Spark 'user:reset-sandi' @"
siswa2

"@

    $teksAcak = ($resetAcak.Keluaran -join "`n")
    $cocok    = [regex]::Match($teksAcak, '([A-Za-z]:\\[^\r\n]+\.txt)')
    $berkas   = if ($cocok.Success) { $cocok.Groups[1].Value.Trim() } else { '' }

    Uji-Cek 'user:reset-sandi acak berhasil' ($resetAcak.Kode -eq 0 -and $berkas -ne '' -and (Test-Path -LiteralPath $berkas))
    Uji-Cek 'Perintah menyatakan sandi tidak ditampilkan' ($teksAcak -match 'TIDAK ditampilkan')

    $sandiAcak = ''

    if ($berkas -ne '' -and (Test-Path -LiteralPath $berkas)) {
        $isi = Get-Content -LiteralPath $berkas -Raw

        if ($isi -match 'Kata sandi\s*:\s*(\S+)') {
            $sandiAcak = $matches[1]
        }
    }

    Uji-Cek 'Berkas sekali baca memuat kata sandi acak' ($sandiAcak -ne '')
    Uji-Cek 'Kata sandi acak tidak tercetak di layar' ($sandiAcak -ne '' -and -not $teksAcak.Contains($sandiAcak))

    # 5. Tidak ada kata sandi pada log aplikasi.
    $berkasLog = Get-ChildItem -Path (Join-Path $akar 'writable\logs') -Filter 'log-*.log' -File -ErrorAction SilentlyContinue
    $bocor     = $false

    foreach ($log in $berkasLog) {
        if (Select-String -LiteralPath $log.FullName -SimpleMatch -Pattern @($sandiEksplisit, $sandiAcak) -ErrorAction SilentlyContinue) {
            $bocor = $true
            break
        }
    }

    Uji-Cek 'Kata sandi tidak tercatat di log aplikasi' (-not $bocor)
} finally {
    & php "$PSScriptRoot\lib\hapus-akun-uji.php" 'uji-admin-%' | Out-Null
    & php "$PSScriptRoot\lib\reset-data-uji.php" | Out-Null

    if (Test-Path -LiteralPath $folderKredensial) {
        Get-ChildItem -LiteralPath $folderKredensial -Filter '*.txt' -File | Remove-Item -Force -ErrorAction SilentlyContinue
    }
}

Selesai-Uji
