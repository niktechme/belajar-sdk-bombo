#requires -Version 5.1
<#
    Uji pasca-deploy E-Belajar SDK Bombo dengan HTTP nyata.

    Skrip ini memeriksa server yang SUDAH berjalan (Apache/Nginx + PHP),
    bukan server pengembangan PHP bawaan, karena aturan .htaccess hanya
    berlaku pada Apache.

    Pemeriksaan:
    1. Berkas/folder sensitif ditolak (403/404).
    2. Berkas .php di /uploads/ tidak dieksekusi.
    3. Header X-Content-Type-Options, X-Frame-Options, Referrer-Policy.
    4. Redirect HTTP ke HTTPS (bila BaseURL https).
    5. Cookie login memiliki Secure/HttpOnly/SameSite.
    6. Halaman 404 berbahasa Indonesia tanpa jejak stack.

    Pemakaian:
        powershell -ExecutionPolicy Bypass -File tools\uji-deploy.ps1 `
            -BaseURL https://sekolah.example.id

    Untuk uji lokal dengan server PHP bawaan (tanpa .htaccess), gunakan
    -LewatiProbe dan/atau -SiapkanProbeLokal. Pada server produksi
    (Apache), letakkan dua berkas probe di public/uploads/ lalu jalankan
    tanpa -SiapkanProbeLokal:
        uji-deploy-probe.php  -> <?php echo 'UJI_DEPLOY_PROBE_PHP'; ?>
        uji-deploy-probe.txt  -> UJI_DEPLOY_PROBE_TXT
    Skrip mengharapkan .php menghasilkan 403/404 dan .txt dapat dibaca.
#>

param(
    [Parameter(Mandatory = $true, Position = 0)]
    [string]$BaseURL,

    [string]$UploadProbePath = '',

    [switch]$SiapkanProbeLokal,

    [switch]$LewatiProbe,

    [switch]$AbaikanSertifikat,

    [string]$AkarProyek = ''
)

$ErrorActionPreference = 'Stop'

if ([string]::IsNullOrWhiteSpace($AkarProyek)) {
    $AkarProyek = Split-Path -Parent $PSScriptRoot
}

$BaseURL = $BaseURL.TrimEnd('/')
$script:JumlahCek = 0
$script:JumlahGagal = 0
$script:ProbeDibuat = @()

if ($AbaikanSertifikat) {
    # Hanya untuk server staging dengan sertifikat sementara.
    [System.Net.ServicePointManager]::ServerCertificateValidationCallback = { $true }
    [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.SecurityProtocolType]::Tls12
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
        $script:JumlahGagal++
    }

    $script:JumlahCek++
}

function Ambil-Respons {
    param(
        [string]$Url,
        [string]$Method = 'GET',
        [hashtable]$Body = $null,
        [System.Net.CookieContainer]$Cookies = $null
    )

    $permintaan = [System.Net.HttpWebRequest]::Create($Url)
    $permintaan.Method = $Method
    $permintaan.AllowAutoRedirect = $false
    $permintaan.UserAgent = 'uji-deploy E-Belajar SDK Bombo'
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

    if ($null -eq $respons) {
        return [pscustomobject]@{
            Status    = 0
            Location  = ''
            Headers   = @{}
            SetCookie = @()
            Body      = ''
            Galat     = 'tidak ada respons'
        }
    }

    $status  = [int]$respons.StatusCode
    $lokasi  = [string]$respons.Headers['Location']
    $headers = @{}

    foreach ($kunci in $respons.Headers.AllKeys) {
        $headers[$kunci] = [string]$respons.Headers[$kunci]
    }

    $cookie = @()

    try {
        $cookie = @($respons.Headers.GetValues('Set-Cookie'))
    } catch {
        $cookie = @()
    }

    $pembaca = New-Object System.IO.StreamReader($respons.GetResponseStream())
    $isi     = $pembaca.ReadToEnd()
    $pembaca.Close()
    $respons.Close()

    return [pscustomobject]@{
        Status    = $status
        Location  = $lokasi
        Headers   = $headers
        SetCookie = $cookie
        Body      = $isi
        Galat     = ''
    }
}

Write-Host ''
Write-Host ('=' * 70) -ForegroundColor Cyan
Write-Host 'UJI PASCA-DEPLOY E-BELAJAR SDK BOMBO' -ForegroundColor Cyan
Write-Host ('=' * 70) -ForegroundColor Cyan
Write-Host ("BaseURL        : {0}" -f $BaseURL)
Write-Host ("Proyek lokal   : {0}" -f $AkarProyek)
Write-Host ''

# ---------------------------------------------------------------------
# 1. Berkas dan folder sensitif harus ditolak.
# ---------------------------------------------------------------------
$jalurSensitif = @(
    '/.env',
    '/.env.example',
    '/composer.json',
    '/spark',
    '/app/Config/App.php',
    '/writable/logs/',
    '/backups/',
    '/tests/',
    '/docs/',
    '/vendor/autoload.php'
)

Write-Host '1. Berkas dan folder sensitif' -ForegroundColor Yellow

foreach ($jalur in $jalurSensitif) {
    $respons = Ambil-Respons -Url ($BaseURL + $jalur)
    Uji-Cek ("{0} ditolak (403/404)" -f $jalur) ($respons.Status -in @(403, 404)) ("status " + $respons.Status)
}

# ---------------------------------------------------------------------
# 2. Unggahan .php tidak dieksekusi.
# ---------------------------------------------------------------------
Write-Host ''
Write-Host '2. Eksekusi berkas di folder unggahan' -ForegroundColor Yellow

$uploads = "$BaseURL/uploads"

if ([string]::IsNullOrWhiteSpace($UploadProbePath)) {
    $probePhp = "$uploads/uji-deploy-probe.php"
} else {
    $probePhp = $UploadProbePath
}

$probeTxt = [System.IO.Path]::ChangeExtension($probePhp, '.txt')

if ($SiapkanProbeLokal) {
    $folderUploads = Join-Path $AkarProyek 'public\uploads'
    New-Item -ItemType Directory -Force -Path $folderUploads | Out-Null

    $berkasPhp = Join-Path $folderUploads 'uji-deploy-probe.php'
    $berkasTxt = Join-Path $folderUploads 'uji-deploy-probe.txt'

    Set-Content -LiteralPath $berkasPhp -Value "<?php echo 'UJI_DEPLOY_PROBE_PHP';" -Encoding ASCII
    Set-Content -LiteralPath $berkasTxt -Value 'UJI_DEPLOY_PROBE_TXT' -Encoding ASCII

    $script:ProbeDibuat = @($berkasPhp, $berkasTxt)
    Write-Host ("Probe lokal dibuat: {0}" -f $folderUploads) -ForegroundColor DarkYellow
}

if ($LewatiProbe) {
    Write-Host '[LEWAT] Pemeriksaan probe unggahan dilewati (-LewatiProbe).' -ForegroundColor DarkYellow
} else {
    $txt = Ambil-Respons -Url $probeTxt
    Uji-Cek 'Probe .txt di /uploads/ dapat diakses' ($txt.Status -eq 200 -and $txt.Body -match 'UJI_DEPLOY_PROBE_TXT') ("status " + $txt.Status + "; isi tidak sesuai")

    $php = Ambil-Respons -Url $probePhp
    $dieksekusi = ($php.Body -match 'UJI_DEPLOY_PROBE_PHP')
    $sumberTerbuka = ($php.Body -match '<\?php')

    Uji-Cek 'Berkas .php di /uploads/ ditolak dan tidak dieksekusi' (
        $php.Status -in @(403, 404) -and -not $dieksekusi -and -not $sumberTerbuka
    ) ("status " + $php.Status + "; dieksekusi=" + $dieksekusi + "; sumber terbuka=" + $sumberTerbuka)
}

# ---------------------------------------------------------------------
# 3. Header keamanan.
# ---------------------------------------------------------------------
Write-Host ''
Write-Host '3. Header keamanan' -ForegroundColor Yellow

$halamanLogin = Ambil-Respons -Url "$BaseURL/login" -Cookies (New-Object System.Net.CookieContainer)

Uji-Cek 'X-Content-Type-Options: nosniff' (
    $halamanLogin.Headers.ContainsKey('X-Content-Type-Options') -and
    $halamanLogin.Headers['X-Content-Type-Options'] -match '(?i)nosniff'
) ([string]$halamanLogin.Headers['X-Content-Type-Options'])

Uji-Cek 'X-Frame-Options tersedia' (
    $halamanLogin.Headers.ContainsKey('X-Frame-Options') -and
    -not [string]::IsNullOrWhiteSpace([string]$halamanLogin.Headers['X-Frame-Options'])
) ([string]$halamanLogin.Headers['X-Frame-Options'])

Uji-Cek 'Referrer-Policy tersedia' (
    $halamanLogin.Headers.ContainsKey('Referrer-Policy') -and
    -not [string]::IsNullOrWhiteSpace([string]$halamanLogin.Headers['Referrer-Policy'])
) ([string]$halamanLogin.Headers['Referrer-Policy'])

# ---------------------------------------------------------------------
# 4. Redirect HTTP ke HTTPS (hanya bila BaseURL https).
# ---------------------------------------------------------------------
Write-Host ''
Write-Host '4. Redirect HTTP ke HTTPS' -ForegroundColor Yellow

if ($BaseURL -match '^https://') {
    $uri     = [uri]$BaseURL
    $portHttp = if ($uri.Port -eq 443) { '' } else { ':' + $uri.Port }
    $httpUrl = 'http://' + $uri.Host + $portHttp + $uri.AbsolutePath
    $redirect = Ambil-Respons -Url $httpUrl

    Uji-Cek 'HTTP dialihkan ke HTTPS' (
        $redirect.Status -in @(301, 302, 307, 308) -and
        $redirect.Location -match '^https://'
    ) ("status " + $redirect.Status + " -> " + $redirect.Location)
} else {
    Write-Host '[LEWAT] BaseURL belum HTTPS; pemeriksaan redirect dilewati.' -ForegroundColor DarkYellow
}

# ---------------------------------------------------------------------
# 5. Cookie pada respons login.
# ---------------------------------------------------------------------
Write-Host ''
Write-Host '5. Cookie login' -ForegroundColor Yellow

$cookieJar = New-Object System.Net.CookieContainer
$login     = Ambil-Respons -Url "$BaseURL/login" -Cookies $cookieJar
$semuaCookie = @($login.SetCookie)

$token = ''

if ($login.Body -match 'name="csrf_token_name"\s+value="([^"]+)"') {
    $token = $matches[1]
}

if ($token -ne '') {
    $postLogin = Ambil-Respons -Url "$BaseURL/login" -Method 'POST' -Cookies $cookieJar -Body @{
        username        = 'uji-deploy-tidak-ada'
        password        = 'SandiUjiDeploy!2026'
        csrf_token_name = $token
    }
    $semuaCookie += @($postLogin.SetCookie)
}

$teksCookie = ($semuaCookie -join "`n")
$adaCookie  = -not [string]::IsNullOrWhiteSpace($teksCookie)

Uji-Cek 'Respons login mengirim cookie sesi/CSRF' $adaCookie 'tidak ada Set-Cookie'
Uji-Cek 'Cookie memakai HttpOnly' ($adaCookie -and $teksCookie -match '(?i)HttpOnly') $teksCookie
Uji-Cek 'Cookie memakai SameSite' ($adaCookie -and $teksCookie -match '(?i)SameSite=') $teksCookie

if ($BaseURL -match '^https://') {
    Uji-Cek 'Cookie memakai Secure pada HTTPS' ($adaCookie -and $teksCookie -match '(?i)(^|;)\s*Secure\s*(;|$)') $teksCookie
} else {
    Write-Host '[LEWAT] BaseURL belum HTTPS; atribut Secure tidak diwajibkan.' -ForegroundColor DarkYellow
}

# ---------------------------------------------------------------------
# 6. Halaman 404 Indonesia tanpa jejak stack.
# ---------------------------------------------------------------------
Write-Host ''
Write-Host '6. Halaman 404' -ForegroundColor Yellow

$acak = [guid]::NewGuid().ToString('N')
$tidakAda = Ambil-Respons -Url "$BaseURL/halaman-uji-deploy-$acak"

Uji-Cek 'Halaman tidak ditemukan menghasilkan status 404' ($tidakAda.Status -eq 404) ("status " + $tidakAda.Status)
Uji-Cek 'Halaman 404 berbahasa Indonesia' ($tidakAda.Body -match '(?i)Tidak Ditemukan') 'teks "Tidak Ditemukan" tidak ada'
Uji-Cek 'Halaman 404 tanpa jejak stack/framework' (
    $tidakAda.Body -notmatch '(?i)Stack trace|Whoops|Fatal error|Uncaught|vendor[/\\]|system[/\\]|CodeIgniter[/\\]'
) 'memuat jejak stack/framework'

# Bersihkan probe lokal bila dibuat oleh skrip ini.
foreach ($berkas in $script:ProbeDibuat) {
    Remove-Item -LiteralPath $berkas -Force -ErrorAction SilentlyContinue
}

Write-Host ''
Write-Host ('-' * 70) -ForegroundColor Cyan
Write-Host ("Total pemeriksaan: {0}, gagal: {1}" -f $script:JumlahCek, $script:JumlahGagal) -ForegroundColor Cyan

if ($script:JumlahGagal -gt 0) {
    Write-Host 'UJI DEPLOY GAGAL. Perbaiki temuan di atas sebelum go-live.' -ForegroundColor Red
    exit 1
}

Write-Host 'UJI DEPLOY LULUS.' -ForegroundColor Green
exit 0
