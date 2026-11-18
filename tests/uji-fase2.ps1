<#
    Uji otomatis Fase 2: autentikasi, filter role, filter ganti kata sandi,
    dan proteksi CSRF.

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\uji-fase2.ps1
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Fase 2 - Autentikasi, Filter Role, dan CSRF'

$cookies = New-Object System.Net.CookieContainer

# 1. Halaman login
$halaman = Invoke-Http 'GET' "$script:BaseUrl/login" $null $cookies
Uji-Cek 'GET /login -> 200' ($halaman.Status -eq 200) "(status $($halaman.Status))"
$token = Ambil-Token $halaman.Html
Uji-Cek 'Form login menyertakan token CSRF' ($null -ne $token)

# 2. POST login tanpa token CSRF harus ditolak
$tanpaToken = Invoke-Http 'POST' "$script:BaseUrl/login" @{ username = 'admin'; password = 'admin123' } $cookies
Uji-Cek 'POST /login tanpa token CSRF ditolak (403)' ($tanpaToken.Status -eq 403) "(status $($tanpaToken.Status))"

# 3. Login dengan kata sandi salah (memakai akun siswa agar kuota percobaan
#    login admin tidak terpakai oleh skrip uji)
$halaman  = Invoke-Http 'GET' "$script:BaseUrl/login" $null $cookies
$token    = Ambil-Token $halaman.Html
$gagal    = Invoke-Http 'POST' "$script:BaseUrl/login" @{ username = 'siswa1'; password = 'salah'; csrf_token_name = $token } $cookies
Uji-Cek 'Login dengan kata sandi salah ditolak' (($gagal.Status -eq 302 -or $gagal.Status -eq 303) -and ($gagal.Location -like '*login*')) "(status $($gagal.Status))"

# 4. Login admin (akun admin wajib mengganti kata sandi pada login pertama).
#    Kata sandi admin dipastikan kembali menjadi admin123 oleh skip runner.
$cookiesAdmin = New-Object System.Net.CookieContainer
$halaman      = Invoke-Http 'GET' "$script:BaseUrl/login" $null $cookiesAdmin
$token        = Ambil-Token $halaman.Html
$berhasil     = Invoke-Http 'POST' "$script:BaseUrl/login" @{ username = 'admin'; password = 'admin123'; csrf_token_name = $token } $cookiesAdmin

if ($berhasil.Location -like '*ganti-password*') {
    Uji-Cek 'Admin wajib mengganti kata sandi pada login pertama' $true

    # Area admin harus terkunci sebelum kata sandi diganti.
    $terkunci = Invoke-Http 'GET' "$script:BaseUrl/admin/kelas" $null $cookiesAdmin
    Uji-Cek 'Area admin terkunci sebelum ganti kata sandi' (($terkunci.Status -eq 302 -or $terkunci.Status -eq 303) -and ($terkunci.Location -like '*ganti-password*')) "(status $($terkunci.Status))"

    # Ganti kata sandi dengan kata sandi lama salah.
    $halaman = Invoke-Http 'GET' "$script:BaseUrl/ganti-password" $null $cookiesAdmin
    $token   = Ambil-Token $halaman.Html
    $salah   = Invoke-Http 'POST' "$script:BaseUrl/ganti-password" @{ password_lama = 'salah'; password_baru = 'UjiAdmin2026'; password_konfirmasi = 'UjiAdmin2026'; csrf_token_name = $token } $cookiesAdmin
    Uji-Cek 'Ganti kata sandi ditolak bila kata sandi lama salah' (($salah.Status -eq 302 -or $salah.Status -eq 303) -and ($salah.Location -like '*ganti-password*')) "(status $($salah.Status))"

    # Ganti kata sandi berhasil.
    $halaman = Invoke-Http 'GET' "$script:BaseUrl/ganti-password" $null $cookiesAdmin
    $token   = Ambil-Token $halaman.Html
    $ganti   = Invoke-Http 'POST' "$script:BaseUrl/ganti-password" @{ password_lama = 'admin123'; password_baru = 'UjiAdmin2026'; password_konfirmasi = 'UjiAdmin2026'; csrf_token_name = $token } $cookiesAdmin
    Uji-Cek 'Ganti kata sandi berhasil' (($ganti.Status -eq 302 -or $ganti.Status -eq 303) -and ($ganti.Location -like '*admin*')) "(lokasi $($ganti.Location))"
} else {
    Uji-Cek 'Login admin berhasil -> dasbor admin' (($berhasil.Status -eq 302 -or $berhasil.Status -eq 303) -and ($berhasil.Location -like '*admin*')) "(lokasi $($berhasil.Location))"
}

# 5. Dasbor admin
$dasbor = Invoke-Http 'GET' "$script:BaseUrl/admin/dashboard" $null $cookiesAdmin
Uji-Cek 'Dasbor admin dapat diakses' ($dasbor.Status -eq 200) "(status $($dasbor.Status))"
Uji-Cek 'Dasbor menampilkan nama pengguna' ($dasbor.Html -like '*Administrator SD Katolik Bombo*')
Uji-Cek 'Halaman memuat form logout ber-CSRF' ($dasbor.Html -match 'name="csrf_token_name"')

# 6. Filter role
$guru = Invoke-Http 'GET' "$script:BaseUrl/guru/dashboard" $null $cookiesAdmin
Uji-Cek 'Admin ditolak pada area guru (403)' ($guru.Status -eq 403) "(status $($guru.Status))"

# 7. Akses tanpa sesi
$tanpaSesi = Invoke-Http 'GET' "$script:BaseUrl/admin/dashboard" $null (New-Object System.Net.CookieContainer)
Uji-Cek 'Tanpa login -> dialihkan ke halaman masuk' (($tanpaSesi.Status -eq 302 -or $tanpaSesi.Status -eq 303) -and ($tanpaSesi.Location -like '*login*')) "(status $($tanpaSesi.Status))"

# 8. GET /logout tidak mengeluarkan pengguna
$getKeluar = Invoke-Http 'GET' "$script:BaseUrl/logout" $null $cookiesAdmin
Uji-Cek 'GET /logout tidak mengeluarkan pengguna' (($getKeluar.Status -eq 302 -or $getKeluar.Status -eq 303) -and ($getKeluar.Location -like '*login*')) "(status $($getKeluar.Status))"
$masih = Invoke-Http 'GET' "$script:BaseUrl/admin/dashboard" $null $cookiesAdmin
Uji-Cek 'Sesi masih aktif setelah GET /logout' ($masih.Status -eq 200) "(status $($masih.Status))"

# 9. POST /logout mengakhiri sesi
$token   = Ambil-Token $masih.Html
$keluar  = Invoke-Http 'POST' "$script:BaseUrl/logout" @{ csrf_token_name = $token } $cookiesAdmin
Uji-Cek 'POST /logout -> dialihkan ke halaman masuk' (($keluar.Status -eq 302 -or $keluar.Status -eq 303) -and ($keluar.Location -like '*login*')) "(status $($keluar.Status))"
$halamanKeluar = Invoke-Http 'GET' "$script:BaseUrl/login" $null $cookiesAdmin
Uji-Cek 'Halaman masuk menampilkan pesan keluar' ($halamanKeluar.Html -like '*telah keluar*')
$habis = Invoke-Http 'GET' "$script:BaseUrl/admin/dashboard" $null $cookiesAdmin
Uji-Cek 'Sesi berakhir setelah POST /logout' (($habis.Status -eq 302 -or $habis.Status -eq 303) -and ($habis.Location -like '*login*')) "(status $($habis.Status))"

# 10. Login siswa, guru, dan penilai
foreach ($akun in @(
    @{ Username = 'siswa1';   Password = 'siswa123';   Area = 'siswa' },
    @{ Username = 'guru1';    Password = 'guru123';    Area = 'guru' },
    @{ Username = 'penilai1'; Password = 'penilai123'; Area = 'penilai' }
)) {
    $cookiesAkun = New-Object System.Net.CookieContainer
    $halaman     = Invoke-Http 'GET' "$script:BaseUrl/login" $null $cookiesAkun
    $token       = Ambil-Token $halaman.Html
    $masuk       = Invoke-Http 'POST' "$script:BaseUrl/login" @{ username = $akun.Username; password = $akun.Password; csrf_token_name = $token } $cookiesAkun

    if ($masuk.Location -like '*ganti-password*') {
        $halaman = Invoke-Http 'GET' "$script:BaseUrl/ganti-password" $null $cookiesAkun
        $token   = Ambil-Token $halaman.Html
        $masuk   = Invoke-Http 'POST' "$script:BaseUrl/ganti-password" @{ password_lama = $akun.Password; password_baru = 'uji12345'; password_konfirmasi = 'uji12345'; csrf_token_name = $token } $cookiesAkun
    }

    Uji-Cek "Login $($akun.Username) berhasil" (($masuk.Status -eq 302 -or $masuk.Status -eq 303) -and ($masuk.Location -like "*$($akun.Area)*")) "(lokasi $($masuk.Location))"

    $dasbor = Invoke-Http 'GET' "$script:BaseUrl/$($akun.Area)/dashboard" $null $cookiesAkun
    Uji-Cek "Dasbor $($akun.Area) dapat diakses" ($dasbor.Status -eq 200) "(status $($dasbor.Status))"
}

# 11. Sesi harus sah menurut basis data, bukan hanya menurut isi sesi.
#     Sesi siswa dipakai sebagai contoh agar kuota login admin tidak terpakai.
$sesiSiswa = Masuk-Akun 'siswa1' @('siswa123', 'uji12345') 'siswa'
$sebelum   = Invoke-Http 'GET' "$script:BaseUrl/siswa/dashboard" $null $sesiSiswa.Cookies
Uji-Cek 'Sesi siswa berlaku sebelum data akun berubah' ($sebelum.Status -eq 200) "(status $($sebelum.Status))"

# Reset data uji menghasilkan `password_hash` baru, setara dengan
# `php spark migrate:refresh` + `db:seed` pada data akun.
& php "$PSScriptRoot\lib\reset-data-uji.php" | Out-Null
$sesudahReset = Invoke-Http 'GET' "$script:BaseUrl/siswa/dashboard" $null $sesiSiswa.Cookies
Uji-Cek 'Sesi lama ditolak setelah data akun di-seed ulang' ((($sesudahReset.Status -eq 302) -or ($sesudahReset.Status -eq 303)) -and ($sesudahReset.Location -like '*login*')) "(status $($sesudahReset.Status), lokasi $($sesudahReset.Location))"

$halamanSesi = Invoke-Http 'GET' "$script:BaseUrl/login" $null $sesiSiswa.Cookies
Uji-Cek 'Halaman masuk menampilkan pesan sesi berakhir' ($halamanSesi.Html -like '*Sesi Anda sudah berakhir*')

# Akun yang dinonaktifkan juga harus langsung kehilangan akses.
$sesiAktif = Masuk-Akun 'siswa1' @('siswa123') 'siswa'
$masihAktif = Invoke-Http 'GET' "$script:BaseUrl/siswa/dashboard" $null $sesiAktif.Cookies
Uji-Cek 'Siswa dapat masuk kembali setelah data uji direset' ($masihAktif.Status -eq 200) "(status $($masihAktif.Status))"

& php "$PSScriptRoot\lib\status-akun.php" siswa1 0 | Out-Null
$nonaktif = Invoke-Http 'GET' "$script:BaseUrl/siswa/dashboard" $null $sesiAktif.Cookies
Uji-Cek 'Sesi ditolak setelah akun dinonaktifkan' ((($nonaktif.Status -eq 302) -or ($nonaktif.Status -eq 303)) -and ($nonaktif.Location -like '*login*')) "(status $($nonaktif.Status), lokasi $($nonaktif.Location))"

# Kembalikan agar skrip uji berikutnya tetap dapat memakai akun demo.
& php "$PSScriptRoot\lib\reset-data-uji.php" | Out-Null

Selesai-Uji

