<#
    Pustaka bantu pengujian otomatis aplikasi E-Belajar SDK Bombo.

    Menyediakan fungsi HTTP sederhana (PowerShell 5.1+) yang:
    - tidak mengikuti redirect otomatis (AllowAutoRedirect = false)
    - menyimpan cookie dalam CookieContainer
    - mengambil token CSRF dari halaman
    - menguji respons (status, lokasi redirect, isi)
#>

# Alamat dasar harus sama dengan app.baseURL agar cookie sesi terkirim
# saat mengikuti redirect (alamat redirect berasal dari aplikasi).
$script:BaseUrl = if ($env:E_BASE_URL) { $env:E_BASE_URL } else { 'http://localhost:8080' }

function Ambil-Token {
    param([string]$Html)

    if ($Html -match 'name="csrf_token_name"\s+value="([^"]+)"') {
        return $matches[1]
    }

    return $null
}

function Invoke-Http {
    param(
        [string]$Method = 'GET',
        [string]$Url,
        [hashtable]$Body = $null,
        [System.Net.CookieContainer]$Cookies = $null
    )

    $permintaan = [System.Net.HttpWebRequest]::Create($Url)
    $permintaan.Method = $Method
    $permintaan.AllowAutoRedirect = $false
    $permintaan.UserAgent = 'Mozilla/5.0 (uji otomatis E-Belajar SDK Bombo)'
    $permintaan.Timeout = 30000

    if ($null -ne $Cookies) {
        $permintaan.CookieContainer = $Cookies
    }

    if ($null -ne $Body) {
        $pasangan = @()

        foreach ($kunci in $Body.Keys) {
            $pasangan += ('{0}={1}' -f [uri]::EscapeDataString($kunci), [uri]::EscapeDataString([string]$Body[$kunci]))
        }

        $data = [System.Text.Encoding]::UTF8.GetBytes(($pasangan -join '&'))
        $permintaan.ContentType = 'application/x-www-form-urlencoded'
        $permintaan.ContentLength = $data.Length
        $aliran = $permintaan.GetRequestStream()
        $aliran.Write($data, 0, $data.Length)
        $aliran.Close()
    }

    try {
        $respons = $permintaan.GetResponse()
    } catch [System.Net.WebException] {
        $respons = $_.Exception.Response
    }

    $status   = [int]$respons.StatusCode
    $lokasi   = $respons.Headers['Location']
    $tipe     = $respons.Headers['Content-Type']
    $pembaca  = New-Object System.IO.StreamReader($respons.GetResponseStream())
    $isi      = $pembaca.ReadToEnd()
    $pembaca.Close()
    $respons.Close()

    return [pscustomobject]@{
        Status   = $status
        Location = $lokasi
        Type     = $tipe
        Html     = $isi
    }
}

function Uji-Cek {
    param(
        [string]$Nama,
        [bool]$Kondisi,
        [string]$Keterangan = ''
    )

    if ($Kondisi) {
        Write-Host ("[OK  ] {0}" -f $Nama) -ForegroundColor Green
    } else {
        Write-Host ("[GAGAL] {0} {1}" -f $Nama, $Keterangan) -ForegroundColor Red
        $script:TotalGagal++
    }

    $script:TotalCek++
}

function Mulai-Uji {
    param([string]$Judul)

    $script:TotalCek   = 0
    $script:TotalGagal = 0

    Write-Host ''
    Write-Host ("=== {0} ===" -f $Judul) -ForegroundColor Cyan
}

function Selesai-Uji {
    Write-Host ''
    Write-Host ("Total pemeriksaan: {0}, gagal: {1}" -f $script:TotalCek, $script:TotalGagal) -ForegroundColor Cyan

    if ($script:TotalGagal -gt 0) {
        exit(1)
    }

    exit(0)
}

function Masuk-Akun {
    <#
        Mencoba masuk dengan beberapa kata sandi (akun demo dapat berubah
        setelah pengujian sebelumnya mengganti kata sandinya).

        Mengembalikan objek berisi Cookies dan Respons.
    #>
    param(
        [string]$Username,
        [string[]]$Passwords = @('admin123'),
        [string]$Area = ''
    )

    foreach ($sandi in $Passwords) {
        $cookies = New-Object System.Net.CookieContainer
        $halaman = Invoke-Http 'GET' "$script:BaseUrl/login" $null $cookies
        $token   = Ambil-Token $halaman.Html

        if ($null -eq $token) {
            continue
        }

        $respons = Invoke-Http 'POST' "$script:BaseUrl/login" @{ username = $Username; password = $sandi; csrf_token_name = $token } $cookies

        if ($respons.Location -like '*ganti-password*') {
            $halaman = Invoke-Http 'GET' "$script:BaseUrl/ganti-password" $null $cookies
            $token   = Ambil-Token $halaman.Html
            $respons = Invoke-Http 'POST' "$script:BaseUrl/ganti-password" @{
                password_lama     = $sandi
                password_baru     = 'uji12345'
                password_konfirmasi = 'uji12345'
                csrf_token_name   = $token
            } $cookies
        }

        $berhasil = ($respons.Status -eq 302 -or $respons.Status -eq 303)

        if ($Area -ne '') {
            $berhasil = $berhasil -and ($respons.Location -like "*$Area*")
        }

        if ($berhasil) {
            return [pscustomobject]@{ Cookies = $cookies; Response = $respons; Password = $sandi }
        }
    }

    return [pscustomobject]@{ Cookies = New-Object System.Net.CookieContainer; Response = $null; Password = '' }
}
