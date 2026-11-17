<#
    Uji otomatis Fase 4.1: perbaikan validasi unik, overlay proses, dan
    teks konfirmasi.

    Cakupan:
    (a) Ubah record TANPA mengganti kolom unik  -> berhasil
    (b) Ubah record dengan nilai milik record LAIN -> ditolak (pesan unik)
    (c) Elemen overlay proses tersedia pada layout
    (d) Uji statis konsistensi teks konfirmasi (tests/uji-view-konfirmasi.php)

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\uji-fase41.ps1
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Fase 4.1 - Validasi Unik, Overlay, dan Konfirmasi'

$masuk   = Masuk-Akun 'admin' @('admin123', 'admin1234', 'uji12345') 'admin'
$cookies = $masuk.Cookies

Uji-Cek 'Login admin berhasil' ($null -ne $masuk.Response) '(gagal masuk)'

# ---------------------------------------------------------------------
# Fungsi bantu
# ---------------------------------------------------------------------

function Ambil-DataForm {
    <#
        Mengambil seluruh isian formulir dari halaman HTML (input, select,
        dan textarea) sehingga pengujian selalu memakai nilai yang sedang
        tersimpan pada basis data.
    #>
    param([string]$Html)

    $data = @{}

    foreach ($m in [regex]::Matches($Html, '<input\b[^>]*>')) {
        $tag = $m.Value

        if ($tag -match 'type="(checkbox|radio|file|submit|hidden)"') {
            continue
        }

        if ($tag -notmatch 'name="([^"]+)"') {
            continue
        }

        $nama  = $matches[1]
        $nilai = ''

        if ($tag -match 'value="([^"]*)"') {
            $nilai = $matches[1]
        }

        $data[$nama] = [System.Net.WebUtility]::HtmlDecode($nilai)
    }

    foreach ($m in [regex]::Matches($Html, '(?s)<select\b[^>]*name="([^"]+)"[^>]*>(.*?)</select>')) {
        $nama     = $m.Groups[1].Value
        $terpilih = ''

        foreach ($o in [regex]::Matches($m.Groups[2].Value, '(?s)<option\b[^>]*>')) {
            if ($o.Value -match 'selected') {
                if ($o.Value -match 'value="([^"]*)"') {
                    $terpilih = $matches[1]
                }

                break
            }
        }

        if ($terpilih -ne '') {
            $data[$nama] = [System.Net.WebUtility]::HtmlDecode($terpilih)
        }
    }

    foreach ($m in [regex]::Matches($Html, '(?s)<textarea\b[^>]*name="([^"]+)"[^>]*>(.*?)</textarea>')) {
        $data[$m.Groups[1].Value] = [System.Net.WebUtility]::HtmlDecode($m.Groups[2].Value)
    }

    return $data
}

function Ambil-IdEdit {
    param([string]$Html)

    $ids = [regex]::Matches($Html, 'ubah/(\d+)') | ForEach-Object { [int]$_.Groups[1].Value } | Select-Object -Unique

    return @($ids)
}

function Uji-ModulUnik {
    <#
        Menguji satu modul: (a) ubah tanpa mengubah kolom unik dan
        (b) ubah ke nilai milik record lain.
    #>
    param(
        [string]$Label,
        [string]$AlamatDaftar,
        [string]$AlamatUbah,
        [string]$KolomUnik,
        [string]$KunciLain = ''
    )

    $daftar = Invoke-Http 'GET' "$script:BaseUrl$AlamatDaftar" $null $cookies
    $ids    = Ambil-IdEdit $daftar.Html

    if ($ids.Count -lt 2) {
        Uji-Cek "$Label`: tersedia dua record untuk diuji" $false '(data tidak cukup)'

        return
    }

    $idA = $ids[0]
    $idB = $ids[1]

    $halamanA = Invoke-Http 'GET' "$script:BaseUrl$AlamatUbah/$idA" $null $cookies
    $halamanB = Invoke-Http 'GET' "$script:BaseUrl$AlamatUbah/$idB" $null $cookies

    $tokenA = Ambil-Token $halamanA.Html
    $tokenB = Ambil-Token $halamanB.Html
    $dataA  = Ambil-DataForm $halamanA.Html
    $dataB  = Ambil-DataForm $halamanB.Html

    # (a) Ubah tanpa mengubah kolom unik.
    $dataB['csrf_token_name'] = $tokenB
    $sukses = Invoke-Http 'POST' "$script:BaseUrl$AlamatUbah/$idB" $dataB $cookies
    Uji-Cek "$Label`: ubah tanpa mengubah kolom unik berhasil" (($sukses.Status -eq 302 -or $sukses.Status -eq 303) -and ($sukses.Location -like "*$AlamatDaftar*") -and ($sukses.Location -notlike '*ubah*')) "(status $($sukses.Status) lokasi $($sukses.Location))"

    # (b) Ubah dengan nilai milik record lain.
    $halamanB = Invoke-Http 'GET' "$script:BaseUrl$AlamatUbah/$idB" $null $cookies
    $tokenB   = Ambil-Token $halamanB.Html
    $dataB    = Ambil-DataForm $halamanB.Html
    $dataB['csrf_token_name'] = $tokenB

    if ($KunciLain -ne '') {
        $dataB[$KolomUnik] = $dataA[$KunciLain]
    } else {
        $dataB[$KolomUnik] = $dataA[$KolomUnik]
    }

    $gagal   = Invoke-Http 'POST' "$script:BaseUrl$AlamatUbah/$idB" $dataB $cookies
    $respons = if ($gagal.Location) { Invoke-Http 'GET' $gagal.Location $null $cookies } else { $gagal }

    $keterangan = "(post $($gagal.Status) -> $($gagal.Location); halaman $($respons.Status) -> $($respons.Location))"

    Uji-Cek "$Label`: ubah ke nilai milik record lain ditolak" (($respons.Html -like '*unik*') -and ($respons.Html -notlike '*berhasil diperbarui*')) $keterangan
}

# ---------------------------------------------------------------------
# 1. Validasi unik per modul
# ---------------------------------------------------------------------
Uji-ModulUnik 'Kelas' '/admin/kelas' '/admin/kelas/ubah' 'nama'
Uji-ModulUnik 'Mata pelajaran (kode)' '/admin/mata-pelajaran' '/admin/mata-pelajaran/ubah' 'kode'
Uji-ModulUnik 'Mata pelajaran (nama)' '/admin/mata-pelajaran' '/admin/mata-pelajaran/ubah' 'nama'
Uji-ModulUnik 'Guru (NIP)' '/admin/guru' '/admin/guru/ubah' 'nip'
Uji-ModulUnik 'Siswa (NISN)' '/admin/siswa' '/admin/siswa/ubah' 'nisn'
Uji-ModulUnik 'Akun pengguna (username)' '/admin/akun' '/admin/akun/ubah' 'username'

# Tahun ajaran: keunikan berupa pasangan (tahun, semester).
$daftar = Invoke-Http 'GET' "$script:BaseUrl/admin/tahun-ajaran" $null $cookies
$ids    = Ambil-IdEdit $daftar.Html

if ($ids.Count -ge 2) {
    $idA = $ids[0]
    $idB = $ids[1]

    $halamanA = Invoke-Http 'GET' "$script:BaseUrl/admin/tahun-ajaran/ubah/$idA" $null $cookies
    $halamanB = Invoke-Http 'GET' "$script:BaseUrl/admin/tahun-ajaran/ubah/$idB" $null $cookies

    $dataA = Ambil-DataForm $halamanA.Html
    $dataB = Ambil-DataForm $halamanB.Html

    $dataB['csrf_token_name'] = Ambil-Token $halamanB.Html
    $sukses = Invoke-Http 'POST' "$script:BaseUrl/admin/tahun-ajaran/ubah/$idB" $dataB $cookies
    Uji-Cek 'Tahun ajaran: ubah tanpa mengubah kombinasi unik berhasil' (($sukses.Status -eq 302 -or $sukses.Status -eq 303) -and ($sukses.Location -like '*admin/tahun-ajaran*') -and ($sukses.Location -notlike '*ubah*')) "(status $($sukses.Status) lokasi $($sukses.Location))"

    $halamanB = Invoke-Http 'GET' "$script:BaseUrl/admin/tahun-ajaran/ubah/$idB" $null $cookies
    $dataB    = Ambil-DataForm $halamanB.Html
    $dataB['csrf_token_name'] = Ambil-Token $halamanB.Html
    $dataB['tahun'] = $dataA['tahun']
    $dataB['semester'] = $dataA['semester']

    $gagal   = Invoke-Http 'POST' "$script:BaseUrl/admin/tahun-ajaran/ubah/$idB" $dataB $cookies
    $respons = if ($gagal.Location) { Invoke-Http 'GET' $gagal.Location $null $cookies } else { $gagal }

    Uji-Cek 'Tahun ajaran: ubah ke kombinasi milik record lain ditolak' (($respons.Html -like '*sudah digunakan*') -and ($respons.Html -notlike '*berhasil diperbarui*')) '(pesan duplikat tidak ditemukan)'

    # Kembalikan status aktif tahun ajaran agar data demo tetap dapat dimuat.
    $daftar = Invoke-Http 'GET' "$script:BaseUrl/admin/tahun-ajaran" $null $cookies
    $ids    = Ambil-IdEdit $daftar.Html

    if ($ids.Count -ge 1) {
        $halaman = Invoke-Http 'GET' "$script:BaseUrl/admin/tahun-ajaran/ubah/$($ids[0])" $null $cookies
        $data    = Ambil-DataForm $halaman.Html
        $data['csrf_token_name'] = Ambil-Token $halaman.Html
        $data['is_active']       = '1'
        Invoke-Http 'POST' "$script:BaseUrl/admin/tahun-ajaran/ubah/$($ids[0])" $data $cookies | Out-Null
    }
} else {
    Uji-Cek 'Tahun ajaran: tersedia dua record untuk diuji' $false '(data tidak cukup)'
}

# ---------------------------------------------------------------------
# 2. Overlay proses dan footer
# ---------------------------------------------------------------------
$halaman = Invoke-Http 'GET' "$script:BaseUrl/admin/dashboard" $null $cookies
Uji-Cek 'Elemen overlay proses tersedia pada layout' ($halaman.Html -like '*id="overlay-proses"*')
Uji-Cek 'Overlay memuat teks "Memproses..."' ($halaman.Html -like '*Memproses...*')
Uji-Cek 'Footer tidak lagi memuat teks "Fase 1 - Setup Proyek"' (-not ($halaman.Html -like '*Fase 1*Setup Proyek*'))
Uji-Cek 'Footer memuat versi aplikasi dan tahun' (($halaman.Html -like '*Versi 1.0*') -and ($halaman.Html -like ('*' + (Get-Date -Format 'yyyy') + '*')))

# ---------------------------------------------------------------------
# 3. Uji statis teks konfirmasi pada view
# ---------------------------------------------------------------------
$akar       = Split-Path -Parent $PSScriptRoot
$hasilStatis = & php "$akar\tests\uji-view-konfirmasi.php" 2>&1
Uji-Cek 'Uji statis konfirmasi view lulus' ($LASTEXITCODE -eq 0) ($hasilStatis -join ' ')

Selesai-Uji
