# RUNTIME REQUIREMENTS — E-Belajar SDK Bombo Portable

## Minimum Requirements for Portable Distribution

### 1. PHP Runtime
- **Binary:** `php.exe` (PHP 8.4.25 NTS Visual C++ 2022 x64)
- **Location:** `runtime/php/php.exe`
- **Configuration:** `runtime/php/php.ini`
- **Required Extensions:**
  - `mysqli` — MySQL Improved Extension
  - `pdo_mysql` — PHP Data Objects for MySQL
  - `opcache` — Opcode Cache (direkomendasikan)
  - `session` — Session Management
  - `json` — JSON Encoding/Decoding
  - `tokenizer` — Tokenizer Extension
  - `xml` — XML Processing
  - `ctype` — Character Type Validation
  - `mbstring` — Multibyte String Support
  - `dom` — DOM Document Processing
  - `fileinfo` — File Information

### 2. Database Engine
- **Binary:** `mysqld.exe` (MySQL 8.0.46 for Win64)
- **Location:** `runtime/database/bin/mysqld.exe`
- **Alternative:** `mysql.exe` (client CLI)
- **Port:** 3399 (hanya localhost 127.0.0.1)
- **Data Directory:** `runtime/database/data/`
- **Inisialisasi:** `--initialize-insecure` (tidak memerlukan password)

### 3. CodeIgniter 4 Framework
- **Location:** `app/` di dalam ZIP
- **Entry Point:** `public/index.php`
- **Framework Version:** CodeIgniter 4 (terbaru yang didukung PHP 8.4)
- **Core Files:**
  - `index.php` — Front controller
  - `.htaccess` — Routing rewrites
  - `app/Config/` — Konfigurasi aplikasi

### 4. Portabel Files
- **Location:** `portable/` di dalam ZIP
- **MULAI.bat** — Launcher utama (cek runtime, DB, installer, wizard, server)
- **STOP.bat** — Stop server & database
- **BACKUP.bat** — Backup database MySQL
- **RESTORE.bat** — Restore database dari backup
- **MULAI.txt** — Dokumentasi bantuan
- **start.bat** — File pendukung

### 5. Dokumentasi
- **Location:** `docs/` di dalam ZIP
- **PORTABLE-AUDIT.md** — Hasil audit kompatibilitas
- **PHASE2-REPORT.md** — Laporan runtime portable (Phase 2)
- **PHASE4-REPORT.md** — Laporan auto installer (Phase 4)
- **PHASE5-REPORT.md** — Laporan first-run wizard (Phase 5)

### 6. Konfigurasi Awal (.env)
- **Location:** Root ZIP — `.env`
- **Isi Penting:**
  - `CI_ENVIRONMENT = production`
  - `CI_DEBUG = false`
  - `app.baseURL = 'http://127.0.0.1:8080/'`
  - `encryption.key` — Akan digenerate otomatis pertama kali
- **Tidak ada:** `encryption.key` di dalam ZIP (akan digenerate)

### 5. Aplikasi Lain yang TIDAK Diperlukan

#### 5.1 XAMPP — TIDAK DIBUTUHKAN ✅
- Semua binary PHP dan MySQL sudah termasuk di dalam ZIP
- Tidak perlu memasang XAMPP ke sistem

#### 5.2 PHP Global — TIDAK DIBUTUHKAN ✅
- `php.exe` hanya dari folder `runtime/php/`
- Tidak ada di PATH sistem
- `php -v` dari direktori aplikasi akan menampilkan versi yang benar

#### 5.3 MySQL Service Global — TIDAK DIBUTUHKAN ✅
- `mysqld.exe` hanya dari folder `runtime/database/bin/`
- Berjalan sebagai proses biasa, bukan Windows Service
- Hanya diakses melalui 127.0.0.1:3399

#### 5.3 Composer — TIDAK DIBUTUHKAN ✅
- Semua dependency CodeIgniter 4 sudah tersedia di ZIP
- Tidak perlu `composer install` atau `composer update`
- `vendor/autoload.php` ada di dalam ZIP (tidak diaktifkan CLI)

#### 5.4 Node.js — TIDAK DIBUTUHKAN ✅
- Asset CSS/JS sudah lokal di `public/assets/`
- Tidak dibangun melalui npm/gulp
- Semua plugin (Bootstrap, AdminLTE, ChartJS, Summernote) sudah lokal

### 6. Sistem Operasi
- **Windows 10** 64-bit
- **Windows 11** 64-bit
- **Arsitektur:** x64 (64-bit)
- **Akses:** Hak pengguna standar cukup (tidak butuh administrator untuk menjalankan setelah diekstrak)

### 7. Penyaran Minimum
- **Ruang Disk:** minimal 200 MB free space ( setelah diekstrak)
- **Folder Target:** Boleh di `D:\E-Belajar\`, `C:\Portable\E-Belajar\`, atau folder lain
- **Jangan ekstrak ke:** `C:\Windows\`, direktori sistem, atau folder dengan path sangat dalam

### 8. Verifikasi Instalasi

Setelah diekstrak, verifikasi:

1. **Folder ada:** `E-Belajar-SDK-Bombo-Portable/` (atau nama sesuai ekstrak)
2. **File kunci ada:**
   - `MULAI.bat`
   - `STOP.bat`
   - `BACKUP.bat`
   - `RESTORE.bat`
   - `.env`
   - `VERSION.txt`
3. **Folder kunci ada:**
   - `app/`
   - `public/`
   - `runtime/`
   - `portable/`
   - `docs/`
4. **PHP bisa dieksekusi:** `D:\...\runtime\php\php.exe -v`
5. **MySQL binary ada:** `D:\...\runtime\database\bin\mysqld.exe`

### 8. Catatan Penting

- **Setiap instalasi memiliki APP_KEY yang unik** — Jangan salin `.env` dari instalasi lain
- **Data disimpan di `runtime/database/data/`** — Jangan pindahkan atau hapus folder ini
- **Backup berkala:** Gunakan `BACKUP.bat` sekurang-kurangnya sekali sehari
- **Jika pindah komputer:** Salut seluruh folder paket ke komputer baru, jangan mentransfer beberapa file saja
- **Jika lupa password:** Hapus file `install.lock` di root folder, jalankan kembali `MULAI.bat` untuk First-Run Wizard

### 8. Dukungan

Untuk pertanyaan teknis:
- Baca `docs/PORTABLE-AUDIT.md` — Hasil audit kompatibilitas
- Baca `docs/OFFLINE.md` — Panduan operasi offline
- Lihat `laporan-status-masalah1-4.md` — Status perbaikan masalah sebelumnya
- Klik menu Bantuan di dalam aplikasi (jika tersedia)

---
**Status:** Semua requirement terpenuhi di distribusi ZIP Portabel E-Belajar SDK Bombo.
**Verifikasi:** PHP 8.4.25 NTS + MySQL 8.0.46 Portable + CodeIgniter 4 + Batch Files semuanya termuat di ZIP 5.319 entri.
