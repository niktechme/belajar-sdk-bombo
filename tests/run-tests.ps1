<#
    Menjalankan seluruh skrip uji otomatis aplikasi E-Belajar SDK Bombo.

    Prasyarat:
    - Server pengembangan berjalan (php spark serve) pada http://127.0.0.1:8080
    - Basis data sudah tersedia dan sudah dimigrasi (php spark migrate)

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\run-tests.ps1
#>

$ErrorActionPreference = 'Continue'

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
    'uji-fase8.ps1'
)

$totalGagal = 0

foreach ($nama in $skrip) {
    $alamat = Join-Path $PSScriptRoot $nama

    Write-Host ''
    Write-Host ('=' * 70) -ForegroundColor Yellow
    Write-Host ("Menjalankan {0}" -f $nama) -ForegroundColor Yellow
    Write-Host ('=' * 70) -ForegroundColor Yellow

    # Bersihkan cache (mengatur ulang pembatas percobaan login), kembalikan
    # data uji ke kondisi awal, dan pastikan data demo tersedia secara utuh
    # agar setiap skrip berdiri sendiri.
    & php "$PSScriptRoot\..\spark" cache:clear | Out-Null
    & php "$PSScriptRoot\lib\reset-data-uji.php" | Out-Null
    & php "$PSScriptRoot\..\spark" db:seed DemoSeeder | Out-Null

    & powershell -NoProfile -ExecutionPolicy Bypass -File $alamat

    if ($LASTEXITCODE -ne 0) {
        $totalGagal++
    }

    # Kembalikan data uji dan bersihkan cache setelah skrip selesai agar
    # aplikasi tetap dapat digunakan (kata sandi admin kembali admin123).
    & php "$PSScriptRoot\..\spark" cache:clear | Out-Null
    & php "$PSScriptRoot\lib\reset-data-uji.php" | Out-Null
}

# Uji tambahan: integritas aset, skema basis data, dan pemeriksaan tampilan
# berbasis peramban.
Write-Host ''
Write-Host ('=' * 70) -ForegroundColor Yellow
Write-Host 'Menjalankan uji-aset.php' -ForegroundColor Yellow
Write-Host ('=' * 70) -ForegroundColor Yellow

& php "$PSScriptRoot\uji-aset.php"

if ($LASTEXITCODE -ne 0) {
    $totalGagal++
}

Write-Host ''
Write-Host ('=' * 70) -ForegroundColor Yellow
Write-Host 'Menjalankan uji-skema.php' -ForegroundColor Yellow
Write-Host ('=' * 70) -ForegroundColor Yellow

& php "$PSScriptRoot\uji-skema.php"

if ($LASTEXITCODE -ne 0) {
    $totalGagal++
}

Write-Host ''
Write-Host ('=' * 70) -ForegroundColor Yellow
Write-Host 'Menjalankan uji-browser.php' -ForegroundColor Yellow
Write-Host ('=' * 70) -ForegroundColor Yellow

& php "$PSScriptRoot\uji-browser.php"

if ($LASTEXITCODE -ne 0) {
    $totalGagal++
}

Write-Host ''
Write-Host ('=' * 70) -ForegroundColor Yellow

if ($totalGagal -gt 0) {
    Write-Host ("{0} skrip uji gagal." -f $totalGagal) -ForegroundColor Red
    exit(1)
}

Write-Host 'Seluruh skrip uji lulus.' -ForegroundColor Green
exit(0)
