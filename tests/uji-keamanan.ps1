#requires -Version 5.1
<#
    Uji keamanan dasar Kelompok A:
    1. Halaman masuk tidak memuat akun/kata sandi percobaan.
    2. Halaman landing tidak memuat teks penelitian (ADDIE/skripsi) atau akun percobaan.
    3. Pembatas percobaan masuk (rate limit) bekerja.
    4. Halaman kredensial tidak dapat diakses tanpa masuk sebagai administrator.

    Skrip ini hanya berjalan pada lingkungan uji (server dan basis data uji
    diatur oleh tests/run-tests.ps1).
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Uji Keamanan Kelompok A'

# 1. Halaman masuk bersih dari kredensial percobaan.
$login = Invoke-Http 'GET' "$script:BaseUrl/login" $null (New-Object System.Net.CookieContainer)

Uji-Cek 'Halaman masuk dapat dibuka' ($login.Status -eq 200) ("status " + $login.Status)
Uji-Cek 'Halaman masuk tidak memuat kata "percobaan"' (-not ($login.Html -match '(?i)percobaan'))
Uji-Cek 'Halaman masuk tidak memuat admin123' (-not ($login.Html -match 'admin123'))
Uji-Cek 'Halaman masuk tidak memuat guru123' (-not ($login.Html -match 'guru123'))
Uji-Cek 'Halaman masuk tidak memuat siswa123' (-not ($login.Html -match 'siswa123'))
Uji-Cek 'Halaman masuk tidak memuat penilai123' (-not ($login.Html -match 'penilai123'))

# 1b. Tombol tampil/sembunyi kata sandi pada halaman masuk.
Uji-Cek 'Halaman masuk memuat tombol tampil/sembunyi kata sandi' ($login.Html -match 'data-toggle-sandi') ('ada=' + ($login.Html -match 'data-toggle-sandi'))
Uji-Cek 'Tombol sandi memiliki aria-label "Tampilkan kata sandi"' ($login.Html -match 'aria-label="Tampilkan kata sandi"')
Uji-Cek 'Tombol sandi memiliki aria-pressed="false"' ($login.Html -match 'aria-pressed="false"')
Uji-Cek 'Tombol sandi bertipe button (bukan submit)' ($login.Html -match '<button[^>]*type="button"[^>]*data-toggle-sandi|<button[^>]*data-toggle-sandi[^>]*type="button"')

if ($login.Html -match '<input[^>]*id="password"[^>]*>') {
    $inputSandi = $matches[0]

    Uji-Cek 'Input kata sandi tetap type="password" saat halaman dimuat' ($inputSandi -match 'type="password"') $inputSandi
    Uji-Cek 'Input kata sandi memakai autocomplete="current-password"' ($inputSandi -match 'autocomplete="current-password"') $inputSandi
    Uji-Cek 'Input kata sandi tidak memiliki atribut value berisi sandi' (-not ($inputSandi -match 'value="[^"]+"')) $inputSandi
} else {
    Uji-Cek 'Input kata sandi ditemukan pada halaman masuk' $false
}

Uji-Cek 'Halaman masuk tidak memuat bocoran sandi pada atribut value' (-not ($login.Html -match '(?i)type="password"[^>]*value="[^"]+"'))

# 1c. Aset pendukung toggle dimuat.
$jsApp  = Invoke-Http 'GET' "$script:BaseUrl/assets/js/app.js" $null (New-Object System.Net.CookieContainer)
$cssApp = Invoke-Http 'GET' "$script:BaseUrl/assets/css/app.css" $null (New-Object System.Net.CookieContainer)

Uji-Cek 'app.js memuat penanganan data-toggle-sandi' ($jsApp.Status -eq 200 -and $jsApp.Html -match 'data-toggle-sandi')
Uji-Cek 'app.css memuat kelas toggle-sandi minimal 44px' ($cssApp.Status -eq 200 -and $cssApp.Html -match '(?s)\.toggle-sandi.*?min-width:\s*44px')

# 2. Landing page bersih dari teks penelitian dan akun percobaan.
$landing = Invoke-Http 'GET' "$script:BaseUrl/" $null (New-Object System.Net.CookieContainer)

Uji-Cek 'Landing page dapat dibuka' ($landing.Status -eq 200) ("status " + $landing.Status)
Uji-Cek 'Landing page tidak memuat "ADDIE"' (-not ($landing.Html -match '(?i)ADDIE'))
Uji-Cek 'Landing page tidak memuat "skripsi"' (-not ($landing.Html -match '(?i)skripsi'))
Uji-Cek 'Landing page tidak memuat "percobaan"' (-not ($landing.Html -match '(?i)percobaan'))
Uji-Cek 'Landing page memuat penjelasan untuk sekolah' ($landing.Html -match '(?i)Mendukung Kegiatan Belajar Mengajar')

# 3. Pembatas percobaan masuk.
# Penghitung pembatas disimpan pada cache. Cache dibersihkan lebih dahulu
# agar hitungan dimulai dari nol dan pemeriksaan tidak bergantung pada sisa
# pengujian sebelumnya (pembatas juga kedaluwarsa setelah satu menit).
$akarProyek = Split-Path $PSScriptRoot -Parent
$spark      = Join-Path $akarProyek 'spark'

if ((Get-Command php -ErrorAction SilentlyContinue) -and (Test-Path -LiteralPath $spark)) {
    & php $spark cache:clear 2>&1 | Out-Null
}

$cookies       = New-Object System.Net.CookieContainer
$terdeteksi    = $false
$percobaanKe   = 0

for ($i = 1; $i -le 15; $i++) {
    $halaman = Invoke-Http 'GET' "$script:BaseUrl/login" $null $cookies
    $token   = Ambil-Token $halaman.Html

    Invoke-Http 'POST' "$script:BaseUrl/login" @{
        username        = 'uji-bruteforce'
        password        = 'salah123'
        csrf_token_name = $token
    } $cookies | Out-Null

    $setelah     = Invoke-Http 'GET' "$script:BaseUrl/login" $null $cookies
    $percobaanKe = $i

    if ($setelah.Html -match '(?i)Terlalu banyak percobaan') {
        $terdeteksi = $true
        break
    }
}

Uji-Cek 'Pembatas percobaan masuk aktif setelah 10 kegagalan' ($terdeteksi -and $percobaanKe -ge 10) ("tidak terdeteksi setelah {0} percobaan" -f $percobaanKe)

# 4. Halaman kredensial dilindungi filter admin.
$kredensial = Invoke-Http 'GET' "$script:BaseUrl/admin/kredensial/token-uji" $null (New-Object System.Net.CookieContainer)

Uji-Cek 'Halaman kredensial menolak pengguna yang belum masuk' ($kredensial.Status -eq 302 -and $kredensial.Location -like '*login*') ("status " + $kredensial.Status + ", lokasi " + $kredensial.Location)

Selesai-Uji
