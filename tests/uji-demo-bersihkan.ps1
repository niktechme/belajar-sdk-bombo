#requires -Version 5.1
<#
    Uji perintah demo:bersihkan --dry-run:
    1. Menampilkan pratinjau jumlah data demo.
    2. Tidak menghapus data apa pun.

    Skrip ini hanya berjalan pada basis data uji.
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

$akar = Split-Path -Parent $PSScriptRoot

function Baca-JsonDemo {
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

Mulai-Uji 'Uji demo:bersihkan --dry-run'

$sebelum = Baca-JsonDemo (& php "$PSScriptRoot\lib\uji-seeder-bantu.php" hitung-demo 2>&1)

Uji-Cek 'Jumlah akun demo terbaca' ($null -ne $sebelum -and [int]$sebelum.demo -gt 0) ("jumlah " + $sebelum.demo)

$keluaran = (& php "$akar\spark" demo:bersihkan --dry-run 2>&1) -join "`n"
$kode     = $LASTEXITCODE

Uji-Cek 'Perintah pratinjau berhasil dijalankan' ($kode -eq 0) ("kode keluar " + $kode)
Uji-Cek 'Keluaran memuat PRATINJAU' ($keluaran -match '(?i)PRATINJAU')
Uji-Cek 'Keluaran menyatakan tidak ada data yang dihapus' ($keluaran -match '(?i)tidak ada data yang dihapus')

$sesudah = Baca-JsonDemo (& php "$PSScriptRoot\lib\uji-seeder-bantu.php" hitung-demo 2>&1)

Uji-Cek 'Jumlah akun demo tidak berubah setelah pratinjau' ($null -ne $sesudah -and [int]$sebelum.demo -eq [int]$sesudah.demo) ("sebelum " + $sebelum.demo + ", sesudah " + $sesudah.demo)

Selesai-Uji
