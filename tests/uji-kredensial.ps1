<#
    Uji keamanan halaman kredensial sekali tampil.

    Cakupan:
    - Halaman menampilkan kata sandi satu kali.
    - Refresh setelah tampil tidak menampilkan ulang.
    - Sesi lain tidak dapat membuka token milik sesi pertama.
    - Peran non-admin ditolak.
    - Kata sandi tidak pernah masuk berkas log aplikasi.

    Prasyarat: server uji berjalan (dijalankan oleh tests/run-tests.ps1).

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\uji-kredensial.ps1
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Keamanan Halaman Kredensial'

$akar = Split-Path -Parent $PSScriptRoot

# Akun uji dibuat melalui formulir admin, lalu dihapus kembali di akhir.
$namaPengguna = 'uji-kred-' + ([guid]::NewGuid().ToString('N').Substring(0, 8))
$sandiUji     = 'UjiKredensial2026'
$sandiUji2    = 'UjiKredensial2027'

function Hapus-AkunUji {
    & php "$PSScriptRoot\lib\hapus-akun-uji.php" 'uji-kred-%' | Out-Null
}

try {
    # 1. Masuk sebagai administrator (sekaligus melewati ganti sandi wajib).
    $admin = Masuk-Akun -Username 'admin' -Passwords @('admin123') -Area 'admin'

    Uji-Cek 'Administrator berhasil masuk' ($null -ne $admin.Response -and ($admin.Response.Status -eq 302 -or $admin.Response.Status -eq 303))

    # 2. Buat akun baru dengan kata sandi yang diketahui.
    $form  = Invoke-Http 'GET' "$script:BaseUrl/admin/akun/tambah" $null $admin.Cookies
    $token = Ambil-Token $form.Html

    Uji-Cek 'Formulir tambah akun dapat dibuka' ($form.Status -eq 200 -and $null -ne $token)

    $simpan = Invoke-Http 'POST' "$script:BaseUrl/admin/akun" @{
        username     = $namaPengguna
        email        = $namaPengguna + '@contoh.sch.id'
        nama_lengkap = 'Penilai Kredensial Uji'
        role         = 'penilai'
        is_active    = '1'
        password     = $sandiUji
        csrf_token_name = $token
    } $admin.Cookies

    $lokasiKredensial = [string]$simpan.Location
    $tokenKredensial  = if ($lokasiKredensial -match '/kredensial/([0-9a-f]{32})') { $matches[1] } else { '' }

    Uji-Cek 'Akun baru diarahkan ke halaman kredensial' (($simpan.Status -eq 302 -or $simpan.Status -eq 303) -and $tokenKredensial -ne '') "(status $($simpan.Status), lokasi $lokasiKredensial)"

    # 3. Tampilan pertama memuat kata sandi.
    $tampil = Invoke-Http 'GET' "$script:BaseUrl/admin/kredensial/$tokenKredensial" $null $admin.Cookies

    Uji-Cek 'Halaman kredensial dapat dibuka' ($tampil.Status -eq 200)
    Uji-Cek 'Halaman kredensial menampilkan nama pengguna' ($tampil.Html -like "*$namaPengguna*")
    Uji-Cek 'Halaman kredensial menampilkan kata sandi satu kali' ($tampil.Html -like "*$sandiUji*")

    # 4. Refresh tidak boleh menampilkan ulang.
    $ulang = Invoke-Http 'GET' "$script:BaseUrl/admin/kredensial/$tokenKredensial" $null $admin.Cookies

    Uji-Cek 'Refresh diarahkan keluar dari halaman kredensial' (($ulang.Status -eq 302 -or $ulang.Status -eq 303) -and $ulang.Location -like '*admin/akun*') "(status $($ulang.Status), lokasi $($ulang.Location))"
    Uji-Cek 'Refresh tidak menampilkan kata sandi' (-not ($ulang.Html -like "*$sandiUji*"))

    # 5. Sesi lain tidak dapat membuka token yang sama.
    $sesiLain = New-Object System.Net.CookieContainer
    $halaman  = Invoke-Http 'GET' "$script:BaseUrl/login" $null $sesiLain
    $tokenCsrf = Ambil-Token $halaman.Html
    $masukLain = Invoke-Http 'POST' "$script:BaseUrl/login" @{ username = 'admin'; password = 'uji12345'; csrf_token_name = $tokenCsrf } $sesiLain

    Uji-Cek 'Sesi administrator kedua berhasil masuk' (($masukLain.Status -eq 302 -or $masukLain.Status -eq 303) -and $masukLain.Location -like '*admin*') "(status $($masukLain.Status), lokasi $($masukLain.Location))"

    # Buat token baru pada sesi pertama untuk diuji dari sesi kedua.
    $form2  = Invoke-Http 'GET' "$script:BaseUrl/admin/akun/tambah" $null $admin.Cookies
    $token2 = Ambil-Token $form2.Html
    $nama2  = 'uji-kred-' + ([guid]::NewGuid().ToString('N').Substring(0, 8))

    $simpan2 = Invoke-Http 'POST' "$script:BaseUrl/admin/akun" @{
        username     = $nama2
        email        = $nama2 + '@contoh.sch.id'
        nama_lengkap = 'Penilai Kredensial Uji 2'
        role         = 'penilai'
        is_active    = '1'
        password     = $sandiUji2
        csrf_token_name = $token2
    } $admin.Cookies

    $tokenKedua = if ([string]$simpan2.Location -match '/kredensial/([0-9a-f]{32})') { $matches[1] } else { '' }
    $lintasSesi = Invoke-Http 'GET' "$script:BaseUrl/admin/kredensial/$tokenKedua" $null $sesiLain

    Uji-Cek 'Token sesi lain ditolak' (($lintasSesi.Status -eq 302 -or $lintasSesi.Status -eq 303) -and $lintasSesi.Location -like '*admin/akun*') "(status $($lintasSesi.Status), lokasi $($lintasSesi.Location))"
    Uji-Cek 'Token sesi lain tidak membocorkan kata sandi' (-not ($lintasSesi.Html -like "*$sandiUji2*"))

    # Token asli masih dapat dibuka oleh sesi pemiliknya.
    $pemilik = Invoke-Http 'GET' "$script:BaseUrl/admin/kredensial/$tokenKedua" $null $admin.Cookies
    Uji-Cek 'Sesi pemilik tetap dapat membuka tokennya' ($pemilik.Status -eq 200 -and $pemilik.Html -like "*$sandiUji2*")

    # 6. Peran non-admin ditolak.
    $guru = Masuk-Akun -Username 'guru1' -Passwords @('guru123') -Area 'guru'
    $aksesGuru = Invoke-Http 'GET' "$script:BaseUrl/admin/kredensial/$tokenKredensial" $null $guru.Cookies

    Uji-Cek 'Guru ditolak membuka halaman kredensial admin (403)' ($aksesGuru.Status -eq 403) "(status $($aksesGuru.Status), lokasi $($aksesGuru.Location))"
    Uji-Cek 'Halaman guru tidak memuat kata sandi' (-not ($aksesGuru.Html -like "*$sandiUji*"))

    # 7. Kata sandi tidak boleh muncul di log aplikasi.
    $berkasLog = Get-ChildItem -Path (Join-Path $akar 'writable\logs') -Filter 'log-*.log' -File -ErrorAction SilentlyContinue
    $bocor     = $false

    foreach ($berkas in $berkasLog) {
        if (Select-String -LiteralPath $berkas.FullName -SimpleMatch -Pattern @($sandiUji, $sandiUji2)) {
            $bocor = $true
            break
        }
    }

    Uji-Cek 'Kata sandi uji tidak tercatat di log aplikasi' (-not $bocor)
} finally {
    Hapus-AkunUji
}

Selesai-Uji
