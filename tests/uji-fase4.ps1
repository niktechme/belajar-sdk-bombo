<#
    Uji otomatis Fase 4: Modul B (materi pembelajaran) dan Modul E (aktivitas).

    Cakupan:
    - Pembatasan materi pada mapel-kelas yang diampu (diperiksa di server)
    - Sanitasi HTML pada isi materi (pencegahan XSS)
    - Validasi tautan video YouTube dan penggunaan youtube-nocookie.com
    - Unggah gambar melalui endpoint terpisah
    - Halaman belajar siswa (hanya materi terbit pada kelasnya)
    - Penandaan sudah dibaca, selesai belajar, dan heartbeat durasi
    - Laporan aktivitas guru dan admin beserta ekspor Excel
    - Perintah demo:bersihkan hanya menghapus data demo

    Prasyarat: server pengembangan berjalan (php spark serve) dan data demo
    sudah dimuat (php spark db:seed DemoSeeder).

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\uji-fase4.ps1
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Fase 4 - Materi Pembelajaran dan Aktivitas Belajar'

$akar    = Split-Path -Parent $PSScriptRoot
$php     = 'php'
$kunci   = 'csrf_token_name'

# 1. Masuk sebagai guru1 (akun demo)
$masukGuru = Masuk-Akun 'guru1' @('guru123', 'guru1234', 'uji12345') 'guru'
$cookiesGuru = $masukGuru.Cookies
Uji-Cek 'Login guru berhasil' ($null -ne $masukGuru.Response) '(gagal masuk)'

# 2. Halaman materi guru
$respons = Invoke-Http 'GET' "$script:BaseUrl/guru/materi" $null $cookiesGuru
Uji-Cek 'Halaman materi guru dapat diakses' ($respons.Status -eq 200) "(status $($respons.Status))"
Uji-Cek 'Materi demo tampil pada daftar guru' ($respons.Html -like '*Mengenal Bilangan Bulat*')
Uji-Cek 'Navlink Materi Pembelajaran aktif pada daftar materi' ($respons.Html -like '*<a href="/guru/materi" class="nav-link active">*')
Uji-Cek 'Menu Dasbor tidak aktif pada halaman materi' ($respons.Html -notlike '*<a href="/guru" class="nav-link active">*')
Uji-Cek 'Teks header guru dinamis menjadi Dasbor' ($respons.Html -like '*<span class="d-none d-md-inline ml-1">Dasbor</span>*')

# 2b. Halaman ubah materi: pilihan kelas dan navlink tetap benar
$tautanUbah = $null

if ($respons.Html -match 'href="(/guru/materi/ubah/\d+)"') {
    $tautanUbah = $matches[1]
}

Uji-Cek 'Tautan ubah materi tersedia pada daftar' ($null -ne $tautanUbah)

if ($null -ne $tautanUbah) {
    $ubah = Invoke-Http 'GET' "$script:BaseUrl$tautanUbah" $null $cookiesGuru
    Uji-Cek 'Halaman ubah materi dapat diakses' ($ubah.Status -eq 200) "(status $($ubah.Status))"
    Uji-Cek 'Navlink Materi Pembelajaran tetap aktif pada halaman ubah' ($ubah.Html -like '*<a href="/guru/materi" class="nav-link active">*')
    Uji-Cek 'Pilihan kelas pada halaman ubah memiliki penanda mapel' ($ubah.Html -match 'id="kelas_id"[\s\S]*?data-mapel="\d+"')
    Uji-Cek 'Pilihan kelas terpilih pada halaman ubah' ($ubah.Html -match 'data-mapel="\d+"\s+selected')
    Uji-Cek 'Penyaring kelas membandingkan nilai sebagai teks' ($ubah.Html.Contains('String($(this).attr(''data-mapel'')'))
}

# 3. Materi pada mapel-kelas yang TIDAK diampu harus ditolak (pemeriksaan server)
$halaman = Invoke-Http 'GET' "$script:BaseUrl/guru/materi/tambah" $null $cookiesGuru
$token   = Ambil-Token $halaman.Html
$ditolak = Invoke-Http 'POST' "$script:BaseUrl/guru/materi" @{
    mapel_id            = '3'
    kelas_id            = '3'
    judul               = 'Materi Uji Ditolak'
    tujuan_pembelajaran = 'Uji pembatasan server'
    isi                 = '<p>Isi</p>'
    tautan_video        = ''
    durasi_menit        = '10'
    urutan              = '1'
    status              = 'draft'
    csrf_token_name     = $token
} $cookiesGuru
Uji-Cek 'Materi pada mapel-kelas yang tidak diampu ditolak' (($ditolak.Status -eq 302 -or $ditolak.Status -eq 303) -and ($ditolak.Location -like '*materi/tambah*')) "(lokasi $($ditolak.Location))"

# 4. Tautan video bukan YouTube harus ditolak
$halaman  = Invoke-Http 'GET' "$script:BaseUrl/guru/materi/tambah" $null $cookiesGuru
$token    = Ambil-Token $halaman.Html
$videoSalah = Invoke-Http 'POST' "$script:BaseUrl/guru/materi" @{
    mapel_id            = '1'
    kelas_id            = '1'
    judul               = 'Materi Video Salah'
    tujuan_pembelajaran = 'Uji validasi tautan'
    isi                 = '<p>Isi</p>'
    tautan_video        = 'https://example.com/video'
    durasi_menit        = '10'
    urutan              = '1'
    status              = 'draft'
    csrf_token_name     = $token
} $cookiesGuru
Uji-Cek 'Tautan video bukan YouTube ditolak' (($videoSalah.Status -eq 302 -or $videoSalah.Status -eq 303) -and ($videoSalah.Location -like '*materi/tambah*')) "(lokasi $($videoSalah.Location))"

# 5. Simpan materi dengan isi berbahaya (XSS) dan video YouTube yang sah
$halaman = Invoke-Http 'GET' "$script:BaseUrl/guru/materi/tambah" $null $cookiesGuru
$token   = Ambil-Token $halaman.Html
$isiBerbahaya = '<p>Contoh materi</p><script>alert("xss")</script><img src="x" onerror="alert(1)"><a href="javascript:alert(2)">tautan</a>'

$simpan = Invoke-Http 'POST' "$script:BaseUrl/guru/materi" @{
    mapel_id            = '1'
    kelas_id            = '1'
    judul               = 'Materi Uji Sanitasi'
    tujuan_pembelajaran = 'Uji sanitasi HTML pada server'
    isi                 = $isiBerbahaya
    tautan_video        = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
    durasi_menit        = '15'
    urutan              = '3'
    status              = 'terbit'
    csrf_token_name     = $token
} $cookiesGuru
Uji-Cek 'Materi baru disimpan (termasuk yang berisi HTML berbahaya)' (($simpan.Status -eq 302 -or $simpan.Status -eq 303) -and ($simpan.Location -like '*guru/materi*') -and ($simpan.Location -notlike '*tambah*')) "(lokasi $($simpan.Location))"

$respons = Invoke-Http 'GET' "$script:BaseUrl/guru/materi" $null $cookiesGuru
Uji-Cek 'Materi uji tampil pada daftar guru' ($respons.Html -like '*Materi Uji Sanitasi*')

# 6. Unggah gambar melalui endpoint terpisah (1x1 PNG)
$png = [Convert]::FromBase64String('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
$berkasGambar = Join-Path $env:TEMP 'uji-gambar.png'
[System.IO.File]::WriteAllBytes($berkasGambar, $png)

$tanpaToken = Invoke-Http 'POST' "$script:BaseUrl/guru/unggah-gambar" @{} $cookiesGuru
Uji-Cek 'Endpoint unggah gambar terlindungi CSRF (403)' ($tanpaToken.Status -eq 403) "(status $($tanpaToken.Status))"

$token  = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/guru/materi" $null $cookiesGuru).Html
$unggah = Invoke-Http 'POST' "$script:BaseUrl/guru/unggah-gambar" @{ csrf_token_name = $token } $cookiesGuru
Uji-Cek 'Endpoint unggah gambar menolak berkas kosong (400)' ($unggah.Status -eq 400) "(status $($unggah.Status))"

# 7. Masuk sebagai siswa1
$masukSiswa = Masuk-Akun 'siswa1' @('siswa123', 'uji12345') 'siswa'
$cookiesSiswa = $masukSiswa.Cookies
Uji-Cek 'Login siswa berhasil' ($null -ne $masukSiswa.Response) '(gagal masuk)'

# 8. Daftar materi siswa
$respons = Invoke-Http 'GET' "$script:BaseUrl/siswa/materi" $null $cookiesSiswa
Uji-Cek 'Daftar materi siswa dapat diakses' ($respons.Status -eq 200) "(status $($respons.Status))"
Uji-Cek 'Materi terbit tampil untuk siswa' ($respons.Html -like '*Materi Uji Sanitasi*')
Uji-Cek 'Navlink Materi Belajar aktif pada daftar materi siswa' ($respons.Html -like '*<a href="/siswa/materi" class="nav-link active">*')
Uji-Cek 'Teks header siswa dinamis menjadi Beranda Belajar' ($respons.Html -like '*<span class="d-none d-md-inline ml-1">Beranda Belajar</span>*')

# 9. Halaman belajar: sanitasi HTML dan video youtube-nocookie
# Pilih kartu "Materi Uji Sanitasi" (tautan video valid), bukan materi demo
# yang memakai tautan contoh tidak valid.
$materiId = 0

if ($respons.Html -match 'Materi Uji Sanitasi[\s\S]*?siswa/materi/belajar/(\d+)') {
    $materiId = [int]$matches[1]
}

Uji-Cek 'Kartu materi uji sanitasi ditemukan' ($materiId -gt 0)

$belajar = Invoke-Http 'GET' "$script:BaseUrl/siswa/materi/belajar/$materiId" $null $cookiesSiswa
Uji-Cek 'Halaman belajar materi dapat diakses' ($belajar.Status -eq 200) "(status $($belajar.Status))"
Uji-Cek 'Isi materi sudah disanitasi (tanpa <script>)' ($belajar.Html -notmatch '<script>alert\(')
Uji-Cek 'Atribut onerror dibuang oleh sanitasi' ($belajar.Html -notmatch 'onerror=')
Uji-Cek 'Video ditampilkan melalui youtube-nocookie.com' ($belajar.Html -like '*youtube-nocookie.com/embed/*')
Uji-Cek 'Video memakai URL embed, bukan watch?v= pada iframe' ($belajar.Html -like '*data-src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ*')
Uji-Cek 'Iframe video memakai referrerpolicy strict-origin-when-cross-origin' ($belajar.Html -like '*referrerpolicy="strict-origin-when-cross-origin"*')
Uji-Cek 'Iframe video mengizinkan web-share' ($belajar.Html -like '*web-share*')
Uji-Cek 'Iframe video memakai loading lazy' ($belajar.Html -like '*loading="lazy"*')
Uji-Cek 'Tersedia tautan Buka di YouTube dengan noopener noreferrer' ($belajar.Html -match 'Buka di YouTube[\s\S]*?rel="noopener noreferrer"')
Uji-Cek 'Pesan video memerlukan koneksi internet tersedia' ($belajar.Html -like '*Video memerlukan koneksi internet*')
Uji-Cek 'Iframe dimuat hanya saat online (navigator.onLine)' ($belajar.Html -like '*navigator.onLine*')

# Materi demo memakai tautan contoh yang tidak valid. Halaman harus
# menampilkan kotak "Video belum tersedia" tanpa iframe YouTube.
$materiDemoId = 0

if ($respons.Html -match 'Mengenal Bilangan Bulat[\s\S]*?siswa/materi/belajar/(\d+)') {
    $materiDemoId = [int]$matches[1]
}

Uji-Cek 'Kartu materi demo ditemukan' ($materiDemoId -gt 0)

if ($materiDemoId -gt 0) {
    $belajarDemo = Invoke-Http 'GET' "$script:BaseUrl/siswa/materi/belajar/$materiDemoId" $null $cookiesSiswa
    Uji-Cek 'Materi dengan tautan video tidak valid menampilkan Video belum tersedia' ($belajarDemo.Html -like '*Video belum tersedia*')
    Uji-Cek 'Materi dengan tautan video tidak valid tidak memuat iframe YouTube' ($belajarDemo.Html -notlike '*youtube-nocookie.com/embed/example*')
}

# 10. Tandai sudah dibaca, heartbeat durasi, dan selesai belajar
$token = Ambil-Token $belajar.Html
$dibaca = Invoke-Http 'POST' "$script:BaseUrl/siswa/materi/dibaca/$materiId" @{ csrf_token_name = $token } $cookiesSiswa
Uji-Cek 'Tandai materi sudah dibaca' (($dibaca.Status -eq 302 -or $dibaca.Status -eq 303) -and ($dibaca.Location -like '*belajar*')) "(lokasi $($dibaca.Location))"

$token     = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/siswa/materi/belajar/$materiId" $null $cookiesSiswa).Html
$heartbeat = Invoke-Http 'POST' "$script:BaseUrl/siswa/materi/heartbeat" @{ materi_id = "$materiId"; durasi = '125'; csrf_token_name = $token } $cookiesSiswa
Uji-Cek 'Heartbeat durasi belajar tercatat' (($heartbeat.Status -eq 200) -and ($heartbeat.Html -like '*sukses*')) "(status $($heartbeat.Status))"

$token  = Ambil-Token (Invoke-Http 'GET' "$script:BaseUrl/siswa/materi/belajar/$materiId" $null $cookiesSiswa).Html
$selesai = Invoke-Http 'POST' "$script:BaseUrl/siswa/materi/selesai/$materiId" @{ csrf_token_name = $token } $cookiesSiswa
Uji-Cek 'Tandai materi selesai belajar' (($selesai.Status -eq 302 -or $selesai.Status -eq 303) -and ($selesai.Location -like '*siswa/materi*')) "(lokasi $($selesai.Location))"

$daftarMateri = Invoke-Http 'GET' "$script:BaseUrl/siswa/materi" $null $cookiesSiswa
Uji-Cek 'Kartu materi menampilkan status selesai' ($daftarMateri.Html -match '<i class="fas fa-check-circle mr-1"></i>Selesai')
Uji-Cek 'Tombol kartu selesai berubah menjadi Belajar Lagi' ($daftarMateri.Html -match 'Belajar Lagi')
Uji-Cek 'Progres materi bertambah setelah selesai' ($daftarMateri.Html -match 'menyelesaikan <strong>[1-9]')

# 11. Laporan aktivitas guru dan admin
$respons = Invoke-Http 'GET' "$script:BaseUrl/guru/aktivitas" $null $cookiesGuru
Uji-Cek 'Laporan aktivitas guru dapat diakses' ($respons.Status -eq 200) "(status $($respons.Status))"
Uji-Cek 'Laporan aktivitas menampilkan data siswa' ($respons.Html -like '*Maria Bella*')

$ekspor = Invoke-Http 'GET' "$script:BaseUrl/guru/aktivitas/ekspor" $null $cookiesGuru
Uji-Cek 'Ekspor laporan aktivitas (Excel)' (($ekspor.Status -eq 200) -and ($ekspor.Type -like '*spreadsheet*')) "(status $($ekspor.Status) tipe $($ekspor.Type))"

# 12. Admin
$masukAdmin = Masuk-Akun 'admin' @('admin123', 'admin1234', 'uji12345') 'admin'
$cookiesAdmin = $masukAdmin.Cookies

$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/aktivitas" $null $cookiesAdmin
Uji-Cek 'Laporan aktivitas admin dapat diakses' ($respons.Status -eq 200) "(status $($respons.Status))"

# 13. Bukti: demo:bersihkan hanya menghapus data demo
& $php "$akar\tests\lib\data-asli.php" buat | Out-Null
$hasil = (& $php "$akar\tests\lib\data-asli.php" cek) | ConvertFrom-Json
Uji-Cek 'Data asli dibuat sebelum demo:bersihkan' (($hasil.siswa_asli -eq 1) -and ($hasil.percobaan_asli -eq 1) -and ($hasil.aktivitas_asli -eq 1)) "(siswa $($hasil.siswa_asli), percobaan $($hasil.percobaan_asli), aktivitas $($hasil.aktivitas_asli))"

& $php "$akar\spark" demo:bersihkan ya | Out-Null
$hasil = (& $php "$akar\tests\lib\data-asli.php" cek) | ConvertFrom-Json
Uji-Cek 'Data asli (siswa, percobaan, aktivitas) tetap utuh setelah demo:bersihkan' (($hasil.siswa_asli -eq 1) -and ($hasil.percobaan_asli -eq 1) -and ($hasil.aktivitas_asli -eq 1)) "(siswa $($hasil.siswa_asli), percobaan $($hasil.percobaan_asli), aktivitas $($hasil.aktivitas_asli))"
Uji-Cek 'Data demo (siswa demo) terhapus oleh demo:bersihkan' ($hasil.siswa_demo -eq 0) "(sisa $($hasil.siswa_demo))"

# 14. Muat ulang data demo agar skrip dapat dijalankan berulang
& $php "$akar\spark" db:seed DemoSeeder | Out-Null

Selesai-Uji
