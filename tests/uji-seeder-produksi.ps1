#requires -Version 5.1
<#
    Uji seeder produksi:
    1. ProduksiSeeder tidak membuat akun administrator bawaan.
    2. DatabaseSeeder pada lingkungan testing/produksi tidak memuat data demo.
    3. DemoSeeder tetap membuat akun demo (untuk pengembangan/pengujian).

    Skrip ini hanya berjalan pada basis data uji. Setelah selesai, data demo
    dikembalikan agar skrip uji berikutnya tetap dapat berjalan.
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

$akar = Split-Path -Parent $PSScriptRoot

function Baca-JsonPhp {
    param([string[]]$Keluaran)

    $teks = ($Keluaran -join '').Trim()

    if ($teks -eq '') {
        return $null
    }

    try {
        return $teks | ConvertFrom-Json
    } catch {
        return $null
    }
}

Mulai-Uji 'Uji Seeder Produksi'

# Hapus admin demo terlebih dahulu.
$hapus = Baca-JsonPhp (& php "$PSScriptRoot\lib\uji-seeder-bantu.php" hapus-admin 2>&1)

Uji-Cek 'Akun admin demo dapat dihapus dari basis data uji' ($null -ne $hapus -and [int]$hapus.terhapus -ge 0)

$sebelum = Baca-JsonPhp (& php "$PSScriptRoot\lib\uji-seeder-bantu.php" hitung-admin 2>&1)
Uji-Cek 'Tidak ada administrator sebelum seeder produksi' ($null -ne $sebelum -and [int]$sebelum.admin -eq 0) ("ditemukan " + $sebelum.admin)

# Jalankan seeder produksi.
& php "$akar\spark" db:seed ProduksiSeeder | Out-Null
$kodeSeeder = $LASTEXITCODE

Uji-Cek 'ProduksiSeeder berhasil dijalankan' ($kodeSeeder -eq 0) ("kode keluar " + $kodeSeeder)

$sesudah = Baca-JsonPhp (& php "$PSScriptRoot\lib\uji-seeder-bantu.php" hitung-admin 2>&1)

Uji-Cek 'ProduksiSeeder tidak membuat akun administrator bawaan' ($null -ne $sesudah -and [int]$sesudah.admin -eq 0) ("ditemukan " + $sesudah.admin)

# DatabaseSeeder pada lingkungan produksi tidak boleh memuat data demo.
# Kode produksi dijalankan pada basis data uji (grup koneksi `tests`)
# melalui E_UJI_ENVIRONMENT.
$sebelumDemo = Baca-JsonPhp (& php "$PSScriptRoot\lib\uji-seeder-bantu.php" hitung-demo 2>&1)

$env:E_UJI_ENVIRONMENT = 'production'
& php "$akar\spark" db:seed DatabaseSeeder | Out-Null
$kodeDatabase = $LASTEXITCODE
Remove-Item Env:E_UJI_ENVIRONMENT -ErrorAction SilentlyContinue

$sesudahDemo = Baca-JsonPhp (& php "$PSScriptRoot\lib\uji-seeder-bantu.php" hitung-demo 2>&1)

Uji-Cek 'DatabaseSeeder berhasil dijalankan' ($kodeDatabase -eq 0) ("kode keluar " + $kodeDatabase)
Uji-Cek 'DatabaseSeeder tidak menambah akun demo pada lingkungan produksi' ($null -ne $sebelumDemo -and $null -ne $sesudahDemo -and [int]$sebelumDemo.demo -eq [int]$sesudahDemo.demo) ("sebelum " + $sebelumDemo.demo + ", sesudah " + $sesudahDemo.demo)

# Kembalikan data demo untuk skrip berikutnya.
& php "$akar\spark" db:seed DemoSeeder | Out-Null
Uji-Cek 'DemoSeeder mengembalikan akun demo' ($LASTEXITCODE -eq 0)

$setelahPulih = Baca-JsonPhp (& php "$PSScriptRoot\lib\uji-seeder-bantu.php" hitung-admin 2>&1)

Uji-Cek 'Akun admin demo kembali tersedia' ($null -ne $setelahPulih -and [int]$setelahPulih.admin -eq 1) ("ditemukan " + $setelahPulih.admin)

Selesai-Uji
