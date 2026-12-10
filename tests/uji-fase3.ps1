<#
    Uji otomatis Fase 3: Modul A (master data).

    Cakupan: halaman master data, tambah/ubah/hapus, validasi model,
    penanganan foreign key, impor Excel, ekspor, daftar akun per kelas,
    atur ulang kata sandi, dan endpoint token CSRF.

    Prasyarat: akun admin sudah mengganti kata sandi menjadi admin1234
    (atau jalankan skrip uji-fase2 terlebih dahulu).

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\uji-fase3.ps1
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Fase 3 - Modul A (Master Data)'

$cookies = New-Object System.Net.CookieContainer

# 1. Masuk sebagai admin
$masuk   = Masuk-Akun 'admin' @('admin123', 'admin1234', 'uji12345') 'admin'
$cookies = $masuk.Cookies
Uji-Cek 'Login admin berhasil' ($null -ne $masuk.Response) '(gagal masuk)'

# 2. Halaman master data dapat diakses
foreach ($halamanUji in @(
    @{ Alamat = "$script:BaseUrl/admin/dashboard";       Nama = 'Dasbor admin' },
    @{ Alamat = "$script:BaseUrl/admin/tahun-ajaran";    Nama = 'Tahun ajaran' },
    @{ Alamat = "$script:BaseUrl/admin/kelas";           Nama = 'Kelas' },
    @{ Alamat = "$script:BaseUrl/admin/mata-pelajaran";   Nama = 'Mata pelajaran' },
    @{ Alamat = "$script:BaseUrl/admin/guru";            Nama = 'Guru' },
    @{ Alamat = "$script:BaseUrl/admin/siswa";           Nama = 'Siswa' },
    @{ Alamat = "$script:BaseUrl/admin/pengampu";        Nama = 'Pengampu' },
    @{ Alamat = "$script:BaseUrl/admin/kktp";            Nama = 'KKTP' },
    @{ Alamat = "$script:BaseUrl/admin/akun";            Nama = 'Akun pengguna' }
)) {
    $respons = Invoke-Http 'GET' $halamanUji.Alamat $null $cookies
    Uji-Cek "Halaman $($halamanUji.Nama) dapat diakses" ($respons.Status -eq 200) "(status $($respons.Status))"
}

# 2b. Kolom pengampu pada mata pelajaran menampilkan nama guru, bukan angka
$mapel = Invoke-Http 'GET' "$script:BaseUrl/admin/mata-pelajaran" $null $cookies
Uji-Cek 'Header kolom pengampu dan materi jelas' (($mapel.Html -like '*<th>Guru Pengampu</th>*') -and ($mapel.Html -like '*<th>Jumlah Materi</th>*'))
Uji-Cek 'Kolom pengampu menampilkan nama guru' ($mapel.Html -match 'badge badge-light border mb-1">[^<]+</span>')
Uji-Cek 'Header lama Pengampu tanpa keterangan tidak dipakai' ($mapel.Html -notlike '*<th>Pengampu</th>*')

$pengampu = Invoke-Http 'GET' "$script:BaseUrl/admin/pengampu" $null $cookies
Uji-Cek 'Kolom kelas pengampu diawali kata Kelas' ($pengampu.Html -match '<td>Kelas\s+[^<]+</td>')

# 3. Sidebar memuat menu Master Data
$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/kelas" $null $cookies
Uji-Cek 'Sidebar menampilkan menu Master Data' (($respons.Html -like '*Master Data*') -and ($respons.Html -like '*Data Siswa*'))

# 4. Tambah kelas
$halaman = Invoke-Http 'GET' "$script:BaseUrl/admin/kelas/tambah" $null $cookies
$token   = Ambil-Token $halaman.Html
$simpan  = Invoke-Http 'POST' "$script:BaseUrl/admin/kelas" @{ nama = '99'; tingkat = 'Kelas Uji'; csrf_token_name = $token } $cookies
Uji-Cek 'Simpan kelas baru' (($simpan.Status -eq 302 -or $simpan.Status -eq 303) -and ($simpan.Location -like '*admin/kelas*')) "(lokasi $($simpan.Location))"

$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/kelas" $null $cookies
Uji-Cek 'Kelas baru tampil pada daftar' ($respons.Html -like '*Kelas Uji*')

# 5. Validasi nama kelas ganda ditolak
$halaman = Invoke-Http 'GET' "$script:BaseUrl/admin/kelas/tambah" $null $cookies
$token   = Ambil-Token $halaman.Html
$ganda   = Invoke-Http 'POST' "$script:BaseUrl/admin/kelas" @{ nama = '99'; tingkat = 'Kelas Uji'; csrf_token_name = $token } $cookies
Uji-Cek 'Validasi menolak nama kelas ganda' (($ganda.Status -eq 302 -or $ganda.Status -eq 303) -and ($ganda.Location -like '*kelas/tambah*')) "(lokasi $($ganda.Location))"

# 6. Hapus kelas uji (tidak dipakai data lain)
$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/kelas" $null $cookies
$baris   = ($respons.Html -split '<tr>') | Where-Object { $_ -like '*Kelas Uji*' } | Select-Object -First 1

if ($baris -and ($baris -match 'admin/kelas/hapus/(\d+)') -and ($baris -match 'csrf_token_name" value="([^"]+)"')) {
    $baris -match 'admin/kelas/hapus/(\d+)' | Out-Null
    $idKelas = $matches[1]
    $baris -match 'csrf_token_name" value="([^"]+)"' | Out-Null
    $token   = $matches[1]

    $hapus = Invoke-Http 'POST' "$script:BaseUrl/admin/kelas/hapus/$idKelas" @{ csrf_token_name = $token } $cookies
    Uji-Cek 'Hapus kelas yang tidak dipakai berhasil' (($hapus.Status -eq 302 -or $hapus.Status -eq 303)) "(status $($hapus.Status))"
} else {
    Uji-Cek 'Hapus kelas yang tidak dipakai berhasil' $false '(form hapus tidak ditemukan)'
}

# 7. Kelas yang masih dipakai tidak dapat dihapus
$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/kelas" $null $cookies
$baris   = ($respons.Html -split '<tr>') | Where-Object { $_ -like '*Kelas 1*' } | Select-Object -First 1

if ($baris -and ($baris -match 'admin/kelas/hapus/1') -and ($baris -match 'csrf_token_name" value="([^"]+)"')) {
    $baris -match 'csrf_token_name" value="([^"]+)"' | Out-Null
    $token = $matches[1]

    Invoke-Http 'POST' "$script:BaseUrl/admin/kelas/hapus/1" @{ csrf_token_name = $token } $cookies | Out-Null
    $respons = Invoke-Http 'GET' "$script:BaseUrl/admin/kelas" $null $cookies
    Uji-Cek 'Kelas yang masih dipakai tidak dapat dihapus' ($respons.Html -like '*tidak dapat dihapus*') '(pesan foreign key tidak ditemukan)'
} else {
    Uji-Cek 'Kelas yang masih dipakai tidak dapat dihapus' $false '(form hapus kelas 1 tidak ditemukan)'
}

# 8. Simpan data siswa, pengampu, dan KKTP (validasi model)
$halaman = Invoke-Http 'GET' "$script:BaseUrl/admin/siswa/tambah" $null $cookies
$token   = Ambil-Token $halaman.Html
$simpan  = Invoke-Http 'POST' "$script:BaseUrl/admin/siswa" @{ nisn = '0099999111'; nis = 'S-911'; nama_lengkap = 'Siswa Uji Validasi'; kelas_id = '1'; jenis_kelamin = 'L'; tempat_lahir = 'Bombo'; tanggal_lahir = '2015-01-01'; alamat = 'Bombo'; no_hp = ''; buat_akun = '1'; csrf_token_name = $token } $cookies
Uji-Cek 'Simpan data siswa baru (validasi model)' (($simpan.Status -eq 302 -or $simpan.Status -eq 303) -and ($simpan.Location -like '*admin/kredensial*')) "(status $($simpan.Status), lokasi $($simpan.Location))"

$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/siswa" $null $cookies
Uji-Cek 'Siswa baru tampil pada daftar' ($respons.Html -like '*Siswa Uji Validasi*')

$halaman = Invoke-Http 'GET' "$script:BaseUrl/admin/pengampu/tambah" $null $cookies
$token   = Ambil-Token $halaman.Html
$simpan  = Invoke-Http 'POST' "$script:BaseUrl/admin/pengampu" @{ guru_id = '1'; mapel_id = '1'; kelas_id = '3'; tahun_ajaran_id = '1'; csrf_token_name = $token } $cookies
Uji-Cek 'Simpan data pengampu' (($simpan.Status -eq 302 -or $simpan.Status -eq 303) -and ($simpan.Location -like '*admin/pengampu*')) "(status $($simpan.Status))"

$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/pengampu?kelas=3&mapel=1" $null $cookies
Uji-Cek 'Filter pengampu berdasarkan kelas dan mapel' (($respons.Status -eq 200) -and ($respons.Html -like '*198704122011011002*'))

$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/pengampu?kelas=999999" $null $cookies
Uji-Cek 'Filter pengampu kelas tak dikenal menghasilkan keadaan kosong' (-not ($respons.Html -like '*198704122011011002*'))

$halaman = Invoke-Http 'GET' "$script:BaseUrl/admin/kktp/tambah" $null $cookies
$token   = Ambil-Token $halaman.Html
$simpan  = Invoke-Http 'POST' "$script:BaseUrl/admin/kktp" @{ mapel_id = '1'; kelas_id = '3'; tahun_ajaran_id = '1'; kode = 'KKTP-UJI'; deskripsi = 'Rumusan uji coba'; skor_maks = '100'; bobot = '1'; nilai_kkm = '75'; csrf_token_name = $token } $cookies
Uji-Cek 'Simpan KKTP dan nilai ketuntasan' (($simpan.Status -eq 302 -or $simpan.Status -eq 303) -and ($simpan.Location -like '*admin/kktp*')) "(status $($simpan.Status))"

# 9. Templat dan ekspor
foreach ($berkas in @(
    @{ Alamat = "$script:BaseUrl/admin/guru/templat";  Nama = 'templat Excel guru' },
    @{ Alamat = "$script:BaseUrl/admin/siswa/templat"; Nama = 'templat Excel siswa' },
    @{ Alamat = "$script:BaseUrl/admin/siswa/ekspor";  Nama = 'ekspor daftar siswa' }
)) {
    $respons = Invoke-Http 'GET' $berkas.Alamat $null $cookies
    Uji-Cek "Unduh $($berkas.Nama)" (($respons.Status -eq 200) -and ($respons.Type -like '*spreadsheet*')) "(status $($respons.Status) tipe $($respons.Type))"
}

# 10. Daftar akun per kelas
$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/akun/daftar-kelas" $null $cookies
Uji-Cek 'Halaman daftar akun per kelas' ($respons.Status -eq 200) "(status $($respons.Status))"

$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/akun/daftar-kelas/1" $null $cookies
Uji-Cek 'Tampilkan daftar akun kelas 1' ($respons.Status -eq 200) "(status $($respons.Status))"

$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/akun/daftar-kelas/1?format=pdf" $null $cookies
Uji-Cek 'Unduh daftar akun kelas 1 (PDF)' (($respons.Status -eq 200) -and ($respons.Type -like '*pdf*')) "(status $($respons.Status) tipe $($respons.Type))"

$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/akun/daftar-kelas/1?format=excel" $null $cookies
Uji-Cek 'Unduh daftar akun kelas 1 (Excel)' (($respons.Status -eq 200) -and ($respons.Type -like '*spreadsheet*')) "(status $($respons.Status) tipe $($respons.Type))"

# 10b. Hapus akun siswa berdasarkan kelas (akun uji dari langkah 8: NISN 0099999111, kelas 1)
Uji-Cek 'Daftar akun kelas memuat kontrol hapus akun' ($respons.Html -like '*Hapus Terpilih*' -and $respons.Html -like '*Hapus Semua Akun Kelas*')

$barisAkunUji = ($respons.Html -split '<tr>') | Where-Object { $_ -like '*0099999111*' } | Select-Object -First 1

if ($barisAkunUji -and ($barisAkunUji -match 'name="akun_id\[\]" value="(\d+)"')) {
    $barisAkunUji -match 'name="akun_id\[\]" value="(\d+)"' | Out-Null
    $idAkunUji = $matches[1]
    $token     = Ambil-Token $respons.Html

    $hapus = Invoke-Http 'POST' "$script:BaseUrl/admin/akun/daftar-kelas/1/hapus" @{ aksi = 'terpilih'; 'akun_id[]' = $idAkunUji; csrf_token_name = $token } $cookies
    Uji-Cek 'Hapus akun terpilih berdasarkan kelas' (($hapus.Status -eq 302 -or $hapus.Status -eq 303)) "(status $($hapus.Status))"

    $respons = Invoke-Http 'GET' "$script:BaseUrl/admin/akun/daftar-kelas/1" $null $cookies
    Uji-Cek 'Akun uji terhapus dari daftar akun kelas' (-not ($respons.Html -like '*0099999111*'))

    $responsSiswa = Invoke-Http 'GET' "$script:BaseUrl/admin/siswa" $null $cookies
    Uji-Cek 'Data siswa uji tetap ada setelah akunnya dihapus' ($responsSiswa.Html -like '*Siswa Uji Validasi*')

    $responsFilter = Invoke-Http 'GET' "$script:BaseUrl/admin/siswa?akun=belum" $null $cookies
    Uji-Cek 'Filter status akun belum punya akun memuat siswa uji' ($responsFilter.Html -like '*Siswa Uji Validasi*')

    $responsFilterKelas = Invoke-Http 'GET' "$script:BaseUrl/admin/akun/tambah-siswa?kelas=1" $null $cookies
    Uji-Cek 'Filter kelas pada tambah akun siswa memuat siswa uji' ($responsFilterKelas.Html -like '*0099999111*')

    $responsFilterLain = Invoke-Http 'GET' "$script:BaseUrl/admin/akun/tambah-siswa?kelas=999999" $null $cookies
    Uji-Cek 'Filter kelas lain pada tambah akun siswa tidak memuat siswa uji' (-not ($responsFilterLain.Html -like '*0099999111*'))
} else {
    Uji-Cek 'Hapus akun terpilih berdasarkan kelas' $false '(baris akun uji tidak ditemukan pada daftar kelas)'
}

# 10c. Tambah akun siswa/guru dari data master
$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/akun/tambah-siswa" $null $cookies
Uji-Cek 'Halaman tambah akun siswa dari master' (($respons.Status -eq 200) -and ($respons.Html -like '*Tambah Akun Siswa dari Data Master*'))

$tokenTamper = Ambil-Token $respons.Html
$tamper = Invoke-Http 'POST' "$script:BaseUrl/admin/akun/tambah-siswa" @{ 'siswa_id[]' = '999999999'; csrf_token_name = $tokenTamper } $cookies
Uji-Cek 'ID master fiktif ditolak' (($tamper.Status -eq 302 -or $tamper.Status -eq 303) -and ($tamper.Location -like '*akun/tambah-siswa*')) "(status $($tamper.Status), lokasi $($tamper.Location))"

$barisMasterSiswa = ($respons.Html -split '<tr>') | Where-Object { $_ -like '*0099999111*' } | Select-Object -First 1

if ($barisMasterSiswa -and ($barisMasterSiswa -match 'name="siswa_id\[\]" value="(\d+)"')) {
    $barisMasterSiswa -match 'name="siswa_id\[\]" value="(\d+)"' | Out-Null
    $idMasterSiswa = $matches[1]
    $tokenBuat     = Ambil-Token $respons.Html

    $buat = Invoke-Http 'POST' "$script:BaseUrl/admin/akun/tambah-siswa" @{ 'siswa_id[]' = $idMasterSiswa; csrf_token_name = $tokenBuat } $cookies
    Uji-Cek 'Buat akun siswa dari master diarahkan ke kredensial' (($buat.Status -eq 302 -or $buat.Status -eq 303) -and ($buat.Location -like '*kredensial*')) "(status $($buat.Status), lokasi $($buat.Location))"

    $respons = Invoke-Http 'GET' "$script:BaseUrl/admin/akun/daftar-kelas/1" $null $cookies
    Uji-Cek 'Akun siswa uji kembali tampil pada daftar kelas' ($respons.Html -like '*0099999111*')
} else {
    Uji-Cek 'Buat akun siswa dari master diarahkan ke kredensial' $false '(siswa uji tanpa akun tidak ditemukan pada halaman tambah akun siswa)'
}

$respons = Invoke-Http 'GET' "$script:BaseUrl/admin/akun/tambah-guru" $null $cookies
Uji-Cek 'Halaman tambah akun guru dari master' (($respons.Status -eq 200) -and ($respons.Html -like '*Tambah Akun Guru dari Data Master*'))

# 11. Endpoint token CSRF untuk AJAX
$respons = Invoke-Http 'GET' "$script:BaseUrl/csrf-token" $null $cookies
Uji-Cek 'Endpoint token CSRF tersedia' (($respons.Status -eq 200) -and ($respons.Html -like '*csrf_hash*')) "(status $($respons.Status))"

Selesai-Uji
