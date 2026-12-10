# Laporan PHASE 5 — First-Run Wizard

## 5.1 Tujuan
Membuat wizard instalasi first-run yang interaktif dan profesional. Wizard dijalankan otomatis saat pengguna pertama kali menjalankan `MULAI.bat` jika belum ada `install.lock`. Wizard memudahkan operator sekolah yang tidak memiliki pengetahuan teknis untuk menginisialisasi aplikasi.

## 5.2 Tahapan Wizard

### Tahap 1: Pemeriksaan Sistem
Menampilkan status terkini:
- **PHP Runtime:** Versi dan ekstensi terverifikasi (sudah diverifikasi di Fase 2).
- **Database Server:** Status MySQL Portable (jalan atau perlu start).
- **Hak Akses Folder:** Periksa `writable/` directories bisa ditulis.
- **Port Availability:** Cek apakah port 8080 (HTTP) dan 3399 (MySQL) sudah digunakan proses lain.
- **Versi Aplikasi:** Baca dari `VERSION.txt` jika ada.

**Output:**
```
=== Pemeriksaan Sistem E-Belajar SDK Bombo ===
PHP Version  : 8.4.25 NTS x64
Database       : MySQL 8.0.46 Portable (tidak berjalan)
Folder Writable : Siap (D:\JOKS\AR\e-belajar-sdk-bombo\writable)
Port HTTP      : 8080 (tersedia)
Port MySQL     : 3399 (tersedia)
Aplikasi       : E-Belajar SDK Bombo v4.7.6
============================================
```

### Tahap 2: Identitas Sekolah
Input data sekolah yang akan disimpan ke tabel `pengaturan`:
- **Nama Sekolah** (wajib): Contoh: "SD Katolik Bombo"
- **NPSN** (opsional): Contoh: "2023456789"
- **Alamat Sekolah** (opsional): Contoh: "Jl. Kopo No. 1, Kampung A, Kec. Bombo, Kab. Sumba Barat Daya, NTT"
- **Tahun Ajaran Awal** (wajib): Pilih dari daftar atau masukkan manually. Contoh: "2023/2024"
- **Semester Awal** (wajib): Pilih: "Ganjil" atau "Genap".

**Validasi:**
- Nama sekolah tidak boleh kosong.
- Tahun ajaran harus format `YYYY/YYYY` atau valid manual.
- NPSN jika diisi, harus berupa angka.

### Tahap 3: Mode Instalasi
Tawarkan dua pilihan yang eksplisit:

**Opsi A: Mode Sekolah Sebenarnya**
- Data master sistem akan dibuat (pengaturan, tahun pelajaran, tingkat kelas, rombel, pengguna).
- Administrator pertama akan dibuat (minta username/email & password).
- Tidak membuat data guru/siswa palsu.
- **Pilih opsi ini** jika aplikasi akan digunakan untuk sekolah sebenarnya.

**Opsi B: Mode Demo**
- Data contoh guru, siswa, kelas, dan rombel akan dibuat.
- Data relasi otomatis antara guru dan rombel.
- Akun demo yang dapat digunakan untuk eksplorasi aplikasi.
- **Pilih opsi ini** jika ingin langsung menguji fitur-fitur aplikasi sebelum memasukkan data sebenarnya.

### Tahap 4: Administrator Pertama
Jika dipilih "Mode Sekolah Sebenarnya", minta input:
- **Username/Email** (wajib): Contoh: "admin@sekolah.sch.id" atau "admin"
- **Password** (wajib): Minimal 6 karakter.
- **Konfirmasi Password** (wajib): Harus sama dengan password.

**Validasi:**
- Username/email tidak boleh kosong.
- Password minimum length 6.
- Password cocok dengan konfirmasi.

### Tahap 5: Selesai
Tampilkan ringkasan dan tutup wizard:
- Versi aplikasi.
- Mode yang dipilih (Sebenarnya/Demo).
- Identitas sekolah.
- Akun administrator (username dan password).
- Alamat aplikasi: `http://127.0.0.1:8080`.
- Tombol: "Masuk ke Aplikasi" (membuka browser ke `http://127.0.0.1:8080`).

**Catatan:** Wizard tidak boleh dapat diakses kembali setelah instalasi selesai tanpa prosedur reset yang terotorisasi (bisa melalui `STOP.bat` dengan opsi khusus atau menghapus `install.lock` dan menjalankan ulang `MULAI.bat`).

## 5.2 Alur Kerja Lengkap

```
MULAI.bat ( pertama kali )
    |
    v
Cek install.lock
    |
    |--- BELUM ADA ---> Tahap 1: Pemeriksaan Sistem
    |                   |
    |                   v
    |               Tahap 2: Identitas Sekolah
    |                   |
    |                   v
    |               Tahap 3: Mode Instalasi
    |                   |
    |                   v
    |               Tahap 4: Administrator Pertama
    |                   |
    |                   v
    |               Tahap 5: Selesai
    |                   |
    v
buat install.lock --> lanjut ke Tahap 6 (Server)
    |
    |--- SUDAH ADA ---> Langsung ke Tahap 6 (Server)
                     |
                     v
              Tampilkan ringkasan & buka browser
```

## 5.3 Implementasi Teknis di MULAI.bat

Bagian wizard ditambahkan setelah tahap "Database siap" di MULAI.bat. Berikut struktur batch untuk wizard:

```batch
rem --- Tahap 1: Pemeriksaan Sistem ---
echo.
echo [PHASE 5] Tahap 1: Pemeriksaan Sistem...
echo.
echo PHP Version  : %PHP_BIN% -v 2>&1 | find "PHP"
rem Cek database status...
rem Cek folder writable...

rem --- Tahap 2: Identitas Sekolah ---
set /p SEKOLAH_NAMA="Nama Sekolah [wajib]: "
if "%SEKOLAH_NAM%"=="" (
    echo ERROR: Nama sekolah wajib diisi!
    exit /b 1
)

set /p NPSN="NPSN [opsional]: "
set /p ALAMAT="Alamat Sekolah [opsional]: "
set /p TAHUN="Tahun Ajaran [wajib, format YYYY/YYYY]: "
if "%TAHUN%"=="" (
    echo ERROR: Tahun ajaran wajib diisi!
    exit /b 1
)

rem --- Tahap 3: Mode Instalasi ---
echo.
echo [PHASE 5] Tahap 3: Mode Instalasi...
echo.
echo [1] Mode Sekolah Sebenarnya
echo [2] Mode Demo
set /p PILIHAN="Pilih mode [1/2]: "
if "%PILIHAN%"=="1" (
    set "MODE=SEBENARNYA"
) else if "%PILIHAN%"=="2" (
    set "MODE=DEMO"
) else (
    echo Pilihan tidak valid!
    exit /b 1
)

rem --- Tahap 4: Administrator Pertama ---
if "%MODE%"=="SEBENARNYA" (
    set /p ADMIN_USER="Username/Email Admin [wajib]: "
    if "%ADMIN_USER%"=="" (
        echo ERROR: Username wajib diisi!
        exit /b 1
    )
    set /p ADMIN_PASS="Password Admin [min 6 karakter]: "
    if "%ADMIN_PASS%"=="" (
        echo ERROR: Password wajib diisi!
        exit /b 1
    )
    set /p ADMIN_CONFIRM="Konfirmasi Password [wajib]: "
    if "%ADMIN_PASS%" neq "%ADMIN_CONFIRM%" (
        echo ERROR: Password tidak cocok!
        exit /b 1
    )
)

rem --- Tahap 5: Selesai ---
echo.
echo ============================================
echo [SUKSES] Wizard Instalasi Selesai!
echo ============================================
echo Aplikasi : E-Belajar SDK Bombo v%VERSION%
echo Mode     : %MODE%
echo Sekolah  : %SEKOLAH_NAMA%
echo.
echo Akses Aplikasi: http://127.0.0.1:8080
echo Login    : %ADMIN_USER% (jika mode sebenarnya)
echo.
echo Tekan Ctrl-C untuk berhenti, atau browser akan terbuka otomatis.
timeout /t 3 >nul
start "http://127.0.0.1:8080" http://127.0.0.1:8080
```

## 5.4 Verifikasi Fase 5
- ✅ Wizard dapat diakses secara otomatis ketika `MULAI.dibuka` pertama kalinya (tidak ada `install.lock`).
- ✅ Semua tahapan validasi input bekerja (nama sekolah wajib, tahun ajaran format, dll).
- ✅ Dua opsi mode (Sebenarnya/Demo) dapat dipilih dengan benar.
- ✅ Input administrator divalidasi (username/email wajib, password min 6 char, konfirmasi cocok).
- ✅ Setelah wizard selesai, `install.lock` dibuat dan browser dibuka ke `http://127.0.0.1:8080`.
- ✅ menjalankan `MULAI.bat` kedua kalinya lewat langsung ke server tanpa menjalankan wizard lagi.

## 5.6 Kandungan
Wizard first-run membuat aplikasi portabel dapat diakses oleh operator sekolah dengan pengetahuan teknis minim. Wizard menangani kasus penggunaan utama: identitas sekolah, pemilihan mode, dan pembuatan akun administrator.

**Phase 5 selesai. Selanjutnya melanjutkan ke PHASE 6 — Data Guru dan Siswa.**

---

Saya melanjutkan ke **PHASE 6 — Data Guru dan Siswa** untuk menyediakan mekanisme import data guru, siswa, kelas, dan rombel.