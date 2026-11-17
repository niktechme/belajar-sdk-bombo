<#
    Uji otomatis Fase 5 (LANGKAH 5B): bank soal, asesmen, dan aturan penilaian.

    Cakupan:
    - Penilaian tiap tipe soal (pilihan ganda, benar/salah, isian, esai).
    - Normalisasi kunci dan jawaban isian.
    - Kuncian soal yang sudah dipakai pada kuis yang memiliki percobaan.
    - Batas percobaan dan klik ganda saat memulai percobaan.
    - Autosave yang ditolak setelah waktu pengerjaan habis.
    - Penutupan malas (percobaan yang lewat batas waktu).
    - Nilai tertinggi dari beberapa percobaan.
    - Aturan penulisan bank soal (seluruhnya lewat SoalService).
    - Skema basis data hasil Fase 5A.
    - Perintah pelinterop `php spark percobaan:tutup`.

    Prasyarat: server pengembangan berjalan (php spark serve).

    Cara menjalankan:
        powershell -ExecutionPolicy Bypass -File tests\uji-fase5.ps1
#>

. "$PSScriptRoot\lib\helper-uji.ps1"

Mulai-Uji 'Fase 5 - Bank Soal, Asesmen, dan Aturan Penilaian'

$akar = Split-Path -Parent $PSScriptRoot

# 1. Uji model dan service (penilaian tiap tipe soal, normalisasi isian,
#    kuncian soal terkunci, batas percobaan, klik ganda, Autosave setelah
#    waktu habis, penutupan malas, dan nilai tertinggi).
$keluaranModel = & php "$PSScriptRoot\uji-model-fase5.php" 2>&1
$kodeModel     = $LASTEXITCODE

$barisTotal = $keluaranModel | Select-String -Pattern 'Total pemeriksaan: (\d+), gagal: (\d+)' | Select-Object -Last 1

if ($null -ne $barisTotal) {
    $jumlahPemeriksaan = [int] $barisTotal.Matches[0].Groups[1].Value
    $jumlahGagal      = [int] $barisTotal.Matches[0].Groups[2].Value
} else {
    $jumlahPemeriksaan = 0
    $jumlahGagal      = 1
}

Uji-Cek "Uji model Fase 5 lulus ($jumlahPemeriksaan pemeriksaan)" ($kodeModel -eq 0 -and $jumlahGagal -eq 0) "gagal: $jumlahGagal"

# 2. Seluruh penulisan bank soal harus melewati SoalService.
$keluaranTulis = & php "$PSScriptRoot\uji-aturan-tulis.php" 2>&1

Uji-Cek 'Seluruh penulisan bank soal melewati App\Services\SoalService' ($LASTEXITCODE -eq 0) ($keluaranTulis | Out-String).Trim()

# 3. Skema basis data Fase 5A (kolom, ENUM, dan aturan kunci asing).
$keluaranSkema = & php "$PSScriptRoot\uji-skema.php" 2>&1

Uji-Cek 'Skema basis data Fase 5 sesuai ketentuan' ($LASTEXITCODE -eq 0) ($keluaranSkema | Out-String).Trim()

# 4. Perintah pelengkap untuk menutup percobaan yang lewat waktu.
$keluaranTutup = & php "$akar\spark" percobaan:tutup 2>&1
$kodeTutup     = $LASTEXITCODE

Uji-Cek 'Perintah php spark percobaan:tutup berjalan' ($kodeTutup -eq 0) (($keluaranTutup | Out-String).Trim())

Uji-Cek 'Perintah percobaan:tutup tidak menemukan galat' (-not (($keluaranTutup | Out-String) -match 'Fatal error|Exception')) (($keluaranTutup | Out-String).Trim())

# 5. Aplikasi tetap berfungsi setelah perubahan model (asap sisi siswa).
$cookiesSiswa = New-Object System.Net.CookieContainer
$masuk        = Masuk-Akun 'siswa1' @('siswa123', 'uji12345') 'siswa'
$dashboard    = Invoke-Http 'GET' "$script:BaseUrl/siswa" $null $masuk.Cookies

Uji-Cek 'Halaman siswa tetap dapat diakses' ($dashboard.Status -eq 200) "(status $($dashboard.Status))"

# 6. Skema dan data bank soal tetap utuh setelah seluruh pengujian.
$jumlahSoal = & php -r "require '$akar/tests/lib/koneksi.php'; `$k = koneksiBasisData(); `$h = `$k->query('SELECT COUNT(*) AS j FROM soal'); echo `$h->fetch_assoc()['j'];"

Uji-Cek 'Data bank soal tetap tersedia setelah pengujian' ([int] $jumlahSoal -gt 0) "jumlah soal: $jumlahSoal"

Selesai-Uji
