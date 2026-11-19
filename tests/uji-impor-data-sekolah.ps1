#requires -Version 5.1
<#
    Uji perintah `data-sekolah:impor`.

    Skrip ini hanya penerus: seluruh pemeriksaan berada di
    uji-impor-data-sekolah.php dan hanya berjalan pada basis data uji.

    WAJIB dijalankan melalui tests/run-tests.ps1 agar environment dan
    pembungkus PHP menunjuk ke basis data uji.

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\run-tests.ps1
#>

$akar = Split-Path -Parent $PSScriptRoot

if ([string]::IsNullOrWhiteSpace($env:E_BASE_URL) -or $env:E_BASE_URL -notlike '*8081*') {
    Write-Host 'PENGUJIAN DIHENTIKAN: jalankan melalui tests\run-tests.ps1 (environment basis data uji).' -ForegroundColor Red
    exit 3
}

# Perintah anak (spark) harus memakai lingkungan pengembangan pada basis data
# uji; nilai ini hanya dipakai oleh harness saat migrasi.
Remove-Item Env:E_UJI_ENVIRONMENT -ErrorAction SilentlyContinue

& php (Join-Path $PSScriptRoot 'uji-impor-data-sekolah.php')
exit $LASTEXITCODE
