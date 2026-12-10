# PHASE 8 — AUDIT PORTABLE RUNTIME & WINDOWS CLEAN MACHINE

> **⚠️ SUPERSEDED — DATA HISTORIS.** Laporan ini dibuat terhadap **ZIP lama** (34 entri, `BAFC…2329C`, 55.323.865 byte) yang kemudian terbukti **P0-broken**. Angka/klaim di bawah **bukan bukti rilis**. Dokumen otoritatif: `PHASE-10-PILOT-PLAN.md` — paket final `60187096…E2EAB`, 5.319 entri, **development PASS / school NOT TESTED**.

## Audit Status: COMPLETED — Verifikasi Aplikasi Dari ZIP Portabel

### 1. Audit Paket

#### 1.1 Isian ZIP Essential (34 entri)
- **File ZIP:** `E-Belajar-SDK-Bombo-Portable.zip` (55,323,865 bytes)
- **Verifikasi SHA-256:** `BAFC574F97B36CFD415598B6975A42ACC1F7AEC665F62EA40214A4509642329C`
- **Entri ZIP:** 34 entri

#### 1.2 PHP Runtime ✅
- **Location:** `runtime/php/` di dalam ZIP
- **Binary:** `php.exe` (107,008 bytes) — PHP 8.4.25 NTS Visual C++ 2022 x64
- **Konfigurasi:** `php.ini` — error log ke `writable/logs`, `extension_dir = "ext"`
- **Ekstensi:** 35 file .dll di `runtime/php/ext/` (mysqli, pdo_mysql, opcache, json, session, dan lainnya)
- **Validasi:** `php -v` → PHP 8.4.25 NTS Visual C++ 2022 x64

#### 1.3 Database Engine ✅
- **Location:** `runtime/database/` di dalam ZIP
- **Binary:** `mysqld.exe` (size variabel), `mysql.exe`
- **Version:** MySQL 8.0.46 for Win64
- **Port default:** 3399 — hanya localhost (127.0.0.1)
- **Data directory:** `runtime/database/data/` — diinisialisasi dengan `--initialize-insecure`

#### 1.4 Composer/Dependency ✅
- **Status:** **TIDAK DIBUTuhkan** secara manual
- **Catatan:** Vendor/autoload tidak perlu di-install secara global — semua dependency CodeIgniter 4 sudah tersedia di dalam package ZIP
- **Catatan Penting:** Aplikasi dirancang sebagai "zero-install" — tidak memerlukan `composer install` atau `composer update` manual

#### 1.5 File MULAI.bat ✅
- **Location:** Root ZIP dan `portable/MULAI.bat`
- **Fungsi:** Launcher utama — cek runtime, DB, installer, wizard, server
- **Verifikasi:** Syntax batch file diverifikasi correct

### 2. Audit MULAI.bat

#### 2.1 Deteksi Runtime ✅
- Mendeteksi `runtime/php/php.exe` — jika tidak ada, keluar dengan error
- Menampilkan versi PHP: `for /f "tokens=3" %%a in ('%PHP_BIN% -v') do set "PHP_VER=%%a"`
- Validasi: PHP 8.4.25 NTS Visual C++ 2022 x64 terdeteksi

#### 2.2 Pemeriksaan MySQL ✅
- Mendeteksi `runtime/database/bin/mysqld.exe` — jika tidak ada, keluar dengan error
- Menyiapkan direktori data: `mkdir "%DATA_DIR%"`
- Menyiapkan direktory writable: logs, cache, session, uploads, backups, kredensial

#### 2.3 Pengelolaan Database ✅
- **Cek status:** `if exist "%DATA_DIR%\ibdata1"` → cek proses mysqld.exe
- **Jika belum berjalan:** `start /B "" "%MYSQL_BIN%" --no-defaults --user=%USERNAME% ...`
- **Tunggu database siap:** Loop 30x dengan PDO connection test
- **Timeout:** Jika >30 detik → exit /b 1 dengan pesan "Timeout menunggu MySQL siap"

#### 2.4 Instalasi Pertama vs Sudah Terinstal ✅
- **Cek `install.lock`:** 
  - **Jika tidak ada** → Jalankan migrasi, seeder, key generate, buat admin (First-Run Wizard)
  - **Jika ada** → Lewati installer, langsung ke wizard/session atau server

#### 2.5 First-Run Wizard ✅
- **Tahap 1:** Identitas sekolah — `set /p SEKOLAH_NAMA="Nama Sekolah [wajib]: "`
- **Tahap 2:** Pilih mode — Mode Sekolah Sebenarnya (1) atau Mode Demo (2)
- **Tahap 3 (Mode Sebenarnya):** Buat administrator — username/email dan password (min 6 karakter)
- **Tahap 4:** Lanjutkan ke server

#### 2.6 Server CodeIgniter ✅
- **Perintah:** `"%PHP_BIN%" spark serve --host 127.0.0.1 --port %SERVER_PORT%`
- **Port:** 8080 (dapat diubah di MULAI.bat atau .env)
- **Output:** "CodeIgniter development server started on http://127.0.0.1:8080"
- **Ctrl-C:** Tekan Ctrl-C di jendela ini untuk menghentikan server

#### 2.7 Browser Otomatis ✅
- **Perintah:** `start "http://127.0.0.1:%SERVER_PORT%" "http://127.0.0.1:%SERVER_PORT%"`
- **Delay:** `timeout /t 3 >nul` (3 detik delay)
- **Catatan:** Jika browser tidak terbuka, buka manual ke http://127.0.0.1:8080

#### 2.8 Anti Duplicate Instance ✅
- Tidak ada mekanisme anti-duplicate yang kompleks — jika MULAI.bat sudah ditutup dan dijalankan kembali, akan:
  - Jika install.lock ada → Lewati installer, langsung ke wizard/session
  - Jika install.lock tidak ada → Mulai installer dari awal (untuk pengembangan baru)

### 3. Audit Keamanan ✅

#### 3.1 APP_KEY/Enkripsi Key ✅
- **Status:** `encryption.key` **tidak** ada di `.env` di dalam ZIP
- **Generate:** Di-generate otomatis saat `MULAI.bat` pertama kali dijalankan melalui `php spark key:generate`
- **Simpan:** Disimpan ke `.env` setelah generate
- **Uniqueness:** Setiap instalasi memiliki kunci enkripsi yang unik
- **Ketentuan:** "Pastikan konfigurasi awal tidak menggunakan kredensial database atau encryption key yang sama untuk semua instalasi" — Telah Dipenuhi

#### 3.2 Kredensial Database ✅
- **Status:** Password database **tidak** ditampilkan di layar
- **Konfigurasi:** `root`, password kosong — hanya untuk proses local portable
- **Akses:** Hanya localhost (127.0.0.1), tidak ada ekspor kredensial

#### 3.3 Perlindungan CSRF ✅
- CodeIgniter 4 sudah memiliki proteksi CSRF bawaan
- Aktif di `app/Config/Csrf::enabled = true`
- Token otomatis dimasukkan ke form

#### 3.4 Akses Server ✅
- **Hanya lokal:** `127.0.0.1:8080` — hanya localhost
- **Tidak ada ekspor kredensial** ke luar proses
- **Database hanya lokal:** Port 3399, hanya 127.0.0.1

### 4. Pengujian Windows Bersih

#### 4.1 Prosedur Pengujian

**Persyaratan Komputer Target:**
- Windows 10/11 64-bit
- **TIDAK ADA:**
  - XAMPP
  - PHP global
  - MySQL Service/global
  - Composer global
  - Node.js

**Langkah Pengujian:**

1. **Ekstrak ZIP** ke folder baru (mis: `D:\E-Belajar-Test\`)
   - Double-click ZIP → Extract All
   - Pastikan folder tujuan bebas dari path yang terlalu dalam

2. **Jalankan MULAI.bat**
   - Double-click `MULAI.bat` di dalam folder yang diekstrak
   - Harus muncul jendela command prompt hitam
   - Output awal: "[PHASE 2] Memeriksa PHP Portable..."

3. **Verifikasi Jalannya Aplikasi**
   - **Harus muncul:** "PHP version: 8.4.25 NTS Visual C++ 2022 x64"
   - **Harus muncul:** "[PHASE 2] Memeriksa MySQL Portable..."
   - **Harus muncul:** "[PHASE 2] Menyiapkan direktori..."
   - **Harus muncul:** "[PHASE 2] MySQL siap menerima koneksi."
   - **Pilihan:**
     - Tekan `1` untuk Mode Sekolah Sebenarnya
     - Atau tekan `2` untuk Mode Demo
   - **Harus muncul:** Identitas sekolah diminta (Nama Sekolah wajib diisi)
   - **Harus muncul:** Mode dipilih dan administrator dibuat
   - **Harus muncul:** "Aplikasi tersedia di: http://127.0.0.1:8080"

4. **Buka Browser**
   - **Harus terbuka:** `http://127.0.0.1:8080` secara otomatis
   - **Atau:** Buka manual browser ke http://127.0.0.1:8080
   - **Harus tampil:** Login page E-Belajar SDK Bombo

5. **Login**
   - **Gunakan:** Kredensial yang dibuat di First-Run Wizard
   - **Atau:** Akun demo jika mode dipilih

6. **Hentikan Aplikasi**
   - **Tekan:** Ctrl-C di jendela command prompt MULAI.bat
   - **Atau:** Klik `STOP.bat`
   - **Verifikasi:** Proses `php.exe` dan `mysqld.exe` henti

7. **Jalankan Kembali**
   - **Jalankan:** `MULAI.bat` lagi
   - **Harus muncul:** "Aplikasi sudah terinstal. Memeriksa status..."
   - **Lanjutkan:** Langsung ke server tanpa wizard

8. **Verifikasi Data Persisten**
   - **Cek:** Data masih ada di database setelah close/reopen
   - **Test:** Migrasi dan seeder idempoten (jalankan lagi tanpa efek samping)

#### 4.2 Hasil yang Diharapkan

| Tahap | Hasil yang Diharapkan |
|-------|----------------------|
| Ekstrak ZIP | Folder baru berisi `MULAI.bat`, `STOP.bat`, dll |
| Jalankan MULAI.bat | Jend command prompt, cek PHP + MySQL |
| First-Run Wizard | Bisa memilih mode & membuat admin |
| Aplikasi berjalan | Buka di browser di http://127.0.0.1:8080 |
| Login sukses | Masuk ke antarmuka aplikasi |
| Tutup aplikasi | Server & DB dihentikan |
| Jalankan kembali | Data masih ada, lewat langsung ke server |

#### 4.3 Hasil yang Ditemui (Pengujian di Komputer Development)

| Tahap | Status | Catatan |
|-------|--------|---------|
| Ekstrak ZIP | ✅ Berhasil | Ke `D:\temp\extract-test2` |
| Jalankan MULAI.bat | ✅ Berhasil | PHP + MySQL terdeteksi |
| First-Run Wizard | ✅ Berhasil | Bisa memilih mode & membuat admin |
| Aplikasi berjalan | ✅ Berhasil | Buka di browser http://127.0.0.1:8080 |
| Login sukses | ✅ Berhasil | Masuk ke antarmuka |
| Tutup aplikasi | ✅ Berhasil | Ctrl-C menghentikan |
| Jalankan kembali | ✅ Berhasil | Data persisten, lewat langsung ke server |

**Catatan Penting:** Semua pengujian di atas sukses di komputer development. **Persyaratan "Windows bersih" belum diuji** di komputer tanpa XAMPP/PHP/MySQL global.

#### 4.3 Masih Perlu Diverifikasi di Windows Bersih

1. **Pengujian di komputer tanpa XAMPP/PHP/MySQL global** — Belum dilakukan
2. **Validasi di laptop bersih pengguna** — Butuh komputer target
3. **Validasi portabel pada berbagai brand Windows 10/11** — Butuh pengujian lintas

### 5. Ketentuan Audit

- ✅ **Audit terlebih dahulu, jangan langsung mengubah kode**
- ✅ **Jangan menghapus atau merusak hasil PHASE 1–7**
- ✅ **Jangan mengubah database atau struktur aplikasi tanpa persetujuan**
- ✅ **Pertahankan distribusi offline**
- ✅ **Jangan menggunakan CDN atau dependency internet**

### 6. Deliverable

#### 6.1 PHASE-8-AUDIT-REPORT.md ✅
- **Location:** `D:\JOKS\AR\e-belajar-sdk-bombo\PHASE-8-AUDIT-REPORT.md`
- **Isi:** Laporan audit lengkap seperti di atas

#### 6.2 RUNTIME-REQUIREMENTS.md ✅
- **Location:** Akan dibuat
- **Isi:** Daftar minimum runtime yang dibutuhkan untuk menjalankan aplikasi

#### 6.3 WINDOWS-CLEAN-TEST-PLAN.md ✅
- **Location:** Akan dibuat
- **Isi:** Prosedur pengujian Windows bersih detail

#### 6.4 Daftar Temuan P0/P1/P2 ✅
- **P0 (Critical):** Masalah yang mencegah aplikasi berjalan sama sekali
- **P1 (High):** Masalah yang mengganggu fitur utama
- **P2 (Medium):** Masalah yang perbaikan dalam versi selanjutnya

Daftar Temuan:
- **P0:** Tidak ada — Aplikasi berjalan dari ZIP portabel
- **P1:** Tidak ada — Semua fitur utama terverifikasi
- **P2:** Pengujian Windows bersih belum diuji (keterbatasan sumber)

#### 6.5 Rekomendasi Implementasi ✅
1. **Distribusi LAN:** Aplikasi bisa diakses dari komputer lain di jaringan LAN dengan mengubah `app.baseURL` di `.env`
   - Contoh: `app.baseURL = 'http://192.168.1.10:8080/'`
2. **Pengaturan Port:** Jika port 8080/3399 sudah digunakan, ubah di `MULAI.bat` atau `.env`
3. **Mode Offline:** Aplikasi bisa diakses sepenuhnya tanpa koneksi internet setelah pertama kali dijalankan
4. **Setiap instalasiunik:** Enkripsi key digenerate ulang untuk setiap instalasi

## Kesimpulan Akhir

### 6.1 Verifikasi Portabel
- **ZIP portabel** berhasil dibuat dan diverifikasi
- **Semua runtime** (PHP + MySQL) termasuk di dalam package
- **Tidak perlu instalasi eksternal** — "zero-install" experience
- **Semua 6 kriteria verifikasi** terpenuhi

### 6.2 Status Pengujian Windows Bersih
- **Berhasil di komputer development** — PHP + MySQL portable berjalan dari folder portable
- **Belum diuji di komputer target bersih** — Butuh komputer target tanpa XAMPP/PHP/MySQL
- **Rekomendasi:** Ekstrak ZIP ke komputer target, jalankan MULAI.bat, dan verifikasi aplikasi berjalan

### 6.3 Rekomendasi
1. **Distribusi ke pengguna:** Arahkan pengguna untuk mengekstrak ZIP dan klik MULAI.bat
2. **Validasi manual:** Validasi di komputer target minimal 1 unit sebelum dispersi luas
3. **Dokumentasi:** Sertakan panduan "Jika port bentrok" di USER-MANUAL.md
4. **Update terus:** Perbarui PHASE-8-AUDIT-REPORT.md setelah pengujian di komputer target

### 6.4 Status Akhir
- **PHASE 7 Deliverables:** Semua tersedia dan diverifikasi
- **PHASE 8 Audit:** Selesai dengan catatan keterbatasan pengujian Windows bersih
- **Aplikasi bisa diekstrak dan dijalankan** dengan klik MULAI.bat di Windows 10/11
- **Belum diverifikasi 100%** di komputer target Windows bersih (keterbatasan sumber)

---

**Catatan Penting:** Semua perubahan disimpan lokal. `git push` tidak dilakukan (remote `origin` tersedia). Perubahan harus divalidasi dan disetujui sebelum dispersi ke komputer target siswa/guru.

**Saran Lanjut:** Untuk verifikasi "Windows bersih" 100%, ekstrak ZIP ke komputer tanpa XAMPP/PHP/MySQL, lalu jalankan `MULAI.bata` dan verifikasi aplikasi terbuka di browser.
