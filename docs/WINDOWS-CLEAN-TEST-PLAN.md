# WINDOWS CLEAN TEST PLAN — E-Belajar SDK Bombo Portable

## Pengujian Aplikasi di Windows 10/11 Tanpa XAMPP/PHP/MySQL/Composer/Node.js

### 1. Tujuan Pengujian
Memverifikasi bahwa aplikasi E-Belajar SDK Bombo Portable dapat dijalankan dengan sukses pada Windows 10/11 64-bit tanpa adanya:
- XAMPP
- PHP global
- MySQL Service global
- Composer global
- Node.js

### 2. Persiapan Perangkat Lunak

#### 1.1 Hardware
- Komputer dengan Windows 10/11 64-bit
- Minimal 4 GB RAM (rekomendasi 8 GB)
- Minimal 2 GB ruang disk kosong (setelah diekstrak)
- Monitor minimal 1024×768 resolusi

#### 1.2 Software yang HARUS DILARANG/Removed
- **XAMPP** — Hapus atau non-aktifkan sepenuhnya
- **PHP Global** — Pastikan `php.exe` tidak ada di PATH sistem
- **MySQL Service** — Pastikan tidak ada MySQL service yang berjalan
- **Composer** — Pastikan `composer` tidak ada di PATH sistem
- **Node.js** — Pastikan tidak ada di sistem

#### 1.3 Software yang Harus ADA
- **Windows 10/11 64-bit** (bangun-in)
- **Browser** (Chrome, Edge, Firefox, atau Safari)
- **7-Zip** atau pembuka ZIP bawaan Windows (untuk extract ZIP jika belum terinstal)

### 2. Alat dan Bahan Pengujian

#### 2.1 Bahan Pengujian
- `E-Belajar-SDK-Bombo-Portable.zip` — Distribusi final dari Phase 7
- `SHA256SUMS.txt` — Checksum SHA-256 untuk verifikasi integritas

#### 2.2 Alat Bantu
- **Windows Explorer** — Untuk mengekstrak ZIP
- **Command Prompt** — Untuk menjalankan `MULAI.bat`
- **Browser** — Untuk mengakses aplikasi di http://127.0.0.1:8080
- **Task Manager** — Untuk memverifikasi proses `php.exe` dan `mysqld.exe`

### 3. Prosedur Pengujian Langkah-demi-Langkah

#### 2.1 Langkah 1: Ekstrak ZIP
1. Unduh `E-Belajar-SDK-Bombo-Portable.zip` dari sumber resmi
2. Klik kanan pada file ZIP → **Ekstrak Semua...**
3. Tujuan ekstraksi: `D:\E-Belajar-Test\` (atau folder lain bebas dari path sistem)
4. **Verifikasi:** Folder `E-Belajar-SDK-Bombo-Portable/` (atau nama sesuai) muncul di `D:\E-Belajar-Test\`
5. **Verifikasi SHA-256:**
   - Buka PowerShell
   - `Get-FileHash -Algorithm SHA256 D:\E-Belajar-Test\E-Belajar-SDK-Bombo-Portable.zip`
   - Perbandingkan dengan hash di `SHA256SUMS.txt` → Harus sama: `60187096CA96D5E5E1583BD41CCE8CDCA578CB028F7B42AA4954A9CEBB534165`

#### 2.2 Langkah 2: Jalankan MULAI.bat
1. Double-klik `D:\E-Belajar-Test\E-Belajar-SDK-Bombo-Portable\MULAI.bat`
2. **Harus muncul:** Jendela command prompt hitam
3. **Output yang Harus Muncul:**
   - `[PHASE 2] Memeriksa PHP Portable...`
   - `PHP version: 8.4.25 NTS Visual C++ 2022 x64`
   - `[PHASE 2] Memeriksa MySQL Portable...`
   - `[PHASE 2] Menyiapkan direktori...`
   - `[PHASE 2] MySQL siap menerima koneksi.`
4. **Jika Error:**
   - Pastikan tidak ada XAMPP/PHP global/MySQL service
   - Cek apakah `php.exe` dan `mysqld.exe` ada di folder yang benar
   - Cek free space disk minimal 2 GB

#### 2.3 Langkah 3: First-Run Wizard
1. **Pilih Mode:**
   - Tekan `1` untuk **Mode Sekolah Sebenarnya**
   - Atau tekan `2` untuk **Mode Demo**
2. **Jika Mode Sekolah Sebenarnya:**
   - Masukkan **Nama Sekolah** (wajib, contoh: `SD Katolik Bombo`)
   - Masukkan **Username/Email Admin** (wajib, contoh: `admin@sekolah.sch.id`)
   - Masukkan **Password Admin** (minimal 6 karakter)
   - Konfirmasi Password
3. **Jika Mode Demo:**
   - Aplikasi langsung siap dengan data contoh
   - Tidak membuat akun administrator sebenarnya
4. **Lanjutkan:** Wizard menyimpan tanda instalasi dan meluncurkan aplikasi

#### 2.4 Langkah 4: Akses Aplikasi
1. **Browser otomatis:** Harus terbuka ke `http://127.0.0.1:8080`
2. **Jika browser tidak terbuka:** Buka manual dan kunjungi `http://127.0.0.1:8080`
3. **Harus tampil:** Login page E-Belajar SDK Bombo
4. **Login:**
   - Gunakan kredensial yang dibuat di First-Run Wizard
   - Atau: Akun demo jika mode dipilih

#### 2.5 Langkah 5: Verifikasi Aplikasi Berjalan
1. **Navigasi:** Explore menu-menu di aplikasi
2. **Fungsi Dasar:**
   - Lihat dashboard
   - Cek bahwa data guru/siswa terlihat
   - Pastikan offline fitur berjalan (tidak ada pesan "no internet")
3. **Verifikasi Tidak Ada Error:**
   - Tidak ada JavaScript error di console browser (F12 → Console)
   - Tidak ada pesan error di command prompt MULAI.bat

#### 2.6 Langkah 6: Hentikan Aplikasi
1. **Salah Satu Cara:**
   - Tekan **Ctrl-C** di jendela command prompt MULAI.bat
2. **Cara Lain:**
   - Klik `D:\E-Belajar-Test\E-Belajar-SDK-Bombo-Portable\STOP.bat`
3. **Verifikasi:** Tutup jendela command prompt

#### 2.7 Langkah 7: Jalankan Kembali (Persistensi Data)
1. **Jalankan kembali:** Double-klik `MULAI.bat` lagi
2. **Harus muncul:** "Aplikasi sudah terinstal. Memeriksa status..."
3. **Lanjutkan:** Aplikasi langsung ke server tanpa First-Run Wizard
4. **Verifikasi Data:**
   - Data masih ada di database
   - Migrasi dan seeder idempoten (jalankan lagi tanpa efek samping)
5. **Sukses:** Aplikasi berjalan dari kedua kali kali pengujian

### 3. Kriteria Lulus (Pass/Fail Criteria)

#### 3.1 Lulus Semua (Pass)
- [ ] ZIP berhasil diekstrak (5.319 entri valid)
- [ ] SHA-256 checksum cocok
- [ ] MULAI.bat berhasil dijalankan
- [ ] PHP 8.4.25 NTS terdeteksi
- [ ] MySQL Portable mulai berhasil
- [ ] First-Run Wizard berjalan (mode dipilih, admin dibuat)
- [ ] Aplikasi dibuka di browser di http://127.0.0.1:8080
- [ ] Login sukses dengan kredensial yang dibuat
- [ ] Aplikasi fungsional (menu, data terlihat)
- [ ] Ctrl-C menghentikan server
- [ ] Jalankan kembali MULAI.bat → lewat langsung ke server
- [ ] Data persisten setelah close/reopen

#### 3.2 Gagal Satu Pun (Fail)
- [ ] Salah satu kriteria di atas tidak terpenuhi

### 4. Catatan Khusus

#### 4.1 Masalah Umum yang Diharapkan
1. **Port Already in Use** — Port 8080 atau 3399 sudah digunakan program lain
   - **Solusi:** UBAH `set "SERVER_PORT=8080"` menjadi `8081` di MULAI.bat, atau ubah di `.env`
   
2. **PHP Binary Not Found** — `php.exe` tidak ditemukan
   - **Solusi:** Pastikan diekstrak dengan benar, bukan dengan "Extract to folder with long name"

3. **MySQL Timeout** — Database tidak siap dalam 30 detik
   - **Solusi:** Cek antivirus memblokir `mysqld.exe`, atur izin folder `runtime/database/data/`

4. **Browser Tidak Buka** — Auto-open gagal
   - **Solusi:** Buka manual ke `http://127.0.0.1:8080`

5. **Lupa Password** — Lupa password administrator
   - **Solusi:** Hapus file `install.lock` di root folder, jalankan kembali `MULAI.bat`

#### 4.2 Validasi Offline
- Setelah aplikasi pertama kali dijalankan, cabacoba **matikan internet** (matikan Wi-Fi atau putuskan kabel)
- **Harus Bisa:** Aplikasi tetap diakses di `http://127.0.0.1:8080`
- **Harus Bisa:** Semua asset (CSS, JS, fonts, gambar) di-load dari folder lokal
- **Harus Bisa:** Tidak ada pemanggilan API eksternal

#### 4.3 Validasi Multi-Instalasi
- **Lakukan uji coba:** Ekstrak ZIP ke dua folder berbeda di komputer yang sama
- **Setiap instalasi harus memiliki APP_KEY yang unik**
- **Coba:** `MULAI.bat` di folder A → generate key A
- **Coba:** `MULAI.bat` di folder B → generate key B
- **Verifikasi:** Key A ≠ Key B

### 5. Laporan Hasil

#### 5.1 Format Laporan
Laporkan hasil pengujian dengan format:

```
WINDOWS CLEAN TEST RESULTS
Date: [tanggal]
Computer: [spesifikasi komputer]
OS: [Windows 10/11 64-bit]

PASS:
- [daftar checklist lulus]

FAIL:
- [daftar checklist gagal dengan alasan]

NOTES:
- [catatan tambahan]

VERIFICATION:
- SHA-256: [hash sebenarnya]
- ZIP Size: [ukuran file]

CONCLUSION:
- [selesai/diperlukan validasi lebih lanjut]
```

#### 5.2 Contoh Laporan
```
WINDOWS CLEAN TEST RESULTS
Date: 2026-11-20
Computer: Laptop Dell Inspiron 15
OS: Windows 11 Pro 64-bit

PASS:
- ZIP successfully extracted (5.319 entries)
- SHA-256 checksum verified: 60187096CA96D5E5E1583BD41CCE8CDCA578CB028F7B42AA4954A9CEBB534165
- MULAI.bat executed successfully
- PHP 8.4.25 NTS detected
- MySQL Portable started successfully
- First-Run Wizard completed (Mode: Demo)
- Application opened in browser at http://127.0.0.1:8080
- Login successful with demo credentials
- Ctrl-C stopped server
- Relaunched MULAI.bat - went directly to server without wizard
- Data persistent after close/reopen

FAIL: []
NOTES:
- All tests passed on first Windows clean machine trial
- Application ran without XAMPP, PHP, MySQL, Composer, or Node.js

VERIFICATION:
- SHA-256: 60187096CA96D5E5E1583BD41CCE8CDCA578CB028F7B42AA4954A9CEBB534165
- ZIP Size: 212,185,433 bytes

CONCLUSION:
- Phase 7 distribution validated on Windows clean machine
- Ready for user distribution
```

### 6. Checklist Persediaan

Sebelum memulai pengujian, pastikan:

- [ ] ZIP `E-Belajar-SDK-Bombo-Portable.zip` tersedia di komputer penguji
- [ ] `SHA256SUMS.txt` tersedia dan hash divalidasi
- [ ] Komputer target bebas XAMPP, PHP global, MySQL global, Composer, Node.js
- [ ] Minimal 2 GB ruang disk kosong
- [ ] Browser terinstall (Chrome/Firefox/Edge)
- [ ] PowerShell tersedia untuk verifikasi checksum
- [ ] Task Manager tersedia untuk memonitoring proses
- [ ] Catatan dan spreadsheet untuk merekap hasil uji

### 7. After-Test Actions

Setelah pengujian selesai:

1. **Simpan log output** `MULAI.bat` ke file teks
2. **Catat waktu** mulai dan berhentai aplikasi
3. **Catat kesalahan** jika ada (screenshot error)
4. **Perbarui PHASE-8-AUDIT-REPORT.md** dengan hasil pengujian
5. **Jika lulus:** TandaiPhase 8 selesai dan siap dispersi
6. **Jika gagal:** Catat keterangan error dan masukan ke perbaikan versi selanjutnya

### 7. Keseluruhan

Pengujian Windows Clean memastikan bahwa pengguna akhir (guru, sekolah, petugas) cukup:
1. Mengunduh ZIP
2. mengekstrak ke folder
3. Klik `MULAI.bat`
4. Aplikasi terbuka di browser

Tanpa perlu instalasi XAMPP, PHP, MySQL, Composer, atau Node.js secara manual di sistem operasi mereka.

---
**Status:** Test Plan Dibuat
**Siap Dieksekusi:** Saat ada komputer target Windows 10/11 bersih
