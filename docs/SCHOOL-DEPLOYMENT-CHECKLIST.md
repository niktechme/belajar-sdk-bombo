# SCHOOL DEPLOYMENT CHECKLIST — E-Belajar SDK Bombo
## Checklist Instalasi & Konfigurasi Awal Komputer Sekolah

> **Status:** FORMULIR KOSONG — belum diisi karena belum ada instalasi di sekolah.
> **Prasyarat teknis:** Gate development G1–G8 di `PHASE-10-PILOT-PLAN.md` §4 sudah LULUS pada paket final. Gate sekolah tetap harus diisi di komputer target.
> Cara isi: centang `[x]` jika lulus, tulis `N/A` jika tidak relevan, tulis `GAGAL` + keterangan jika gagal.

| Field | Isian |
|---|---|
| Nama sekolah | ........................................................... |
| Komputer target / label | ........................................................... |
| OS & arsitektur | Windows 10 / 11 — 64 bit |
| Tanggal instalasi | ........................................................... |
| Pelaksana | ........................................................... |
| Hash ZIP sesuai `SHA256SUMS.txt` | ........................................................... |

---

## A. Pra-Instalasi

| # | Pemeriksaan | Status | Keterangan |
|---|---|---|---|
| A1 | Komputer Windows 10/11 64-bit | [ ] | |
| A2 | Minimal 4 GB RAM (8 GB disarankan) | [ ] | |
| A3 | Ruang kosong minimal 2 GB | [ ] | |
| A4 | Tidak ada XAMPP/PHP global/MySQL service/Composer/Node.js yang aktif | [ ] | Cek `where php`, `where mysql`, Services |
| A5 | Port 8080 dan 3399 belum dipakai | [ ] | `netstat -ano | findstr ":8080 :3399"` |
| A6 | Antivirus tidak memblokir `php.exe`/`mysqld.exe` | [ ] | |
| A7 | Hak tulis pada folder tujuan ekstraksi | [ ] | Jangan ekstrak ke `C:\Windows\` atau `Program Files` |
| A8 | Sudah ada backup data (jika komputer pernah dipakai) | [ ] | |

---

## B. Verifikasi Paket

| # | Pemeriksaan | Status | Keterangan |
|---|---|---|---|
| B1 | File ZIP diterima lengkap | [ ] | `E-Belajar-SDK-Bombo-Portable.zip` |
| B2 | Ukuran ZIP sesuai catatan rilis | [ ] | |
| B3 | Hash SHA-256 cocok | [ ] | `Get-FileHash -Algorithm SHA256 <file>` vs `SHA256SUMS.txt` |
| B4 | ZIP dapat diekstrak tanpa error | [ ] | Klik kanan → Extract All |
| B5 | Folder hasil ekstraksi memuat `MULAI.bat`, `STOP.bat`, `BACKUP.bat`, `RESTORE.bat` **sebagai file** | [ ] | Bukan folder kosong |
| B6 | Folder `app/`, `public/`, `runtime/php/`, `runtime/database/`, `vendor/`, `portable/`, `docs/`, `writable/` ada | [ ] | |
| B7 | `runtime/php/php.exe` + `ext/*.dll` + `php.ini` ada | [ ] | |
| B8 | `runtime/database/bin/`, `lib/`, `share/` ada; **`data/` tidak ikut** | [ ] | DB baru dibuat di sekolah |
| B9 | `.env` tidak memuat `encryption.key` | [ ] | Kunci dibuat otomatis |
| B10 | Tidak ada `*.log`, `*.err`, `*.pid`, data sekolah lain, atau kunci privat di paket | [ ] | |

---

## C. Instalasi Aplikasi

| # | Langkah | Status | Keterangan |
|---|---|---|---|
| C1 | Ekstrak ke folder pendek, mis. `D:\E-Belajar\` | [ ] | |
| C2 | Klik kanan `MULAI.bat` → Run as administrator **jika diminta** | [ ] | Umumnya tidak perlu admin |
| C3 | Muncul jendela command prompt dengan pemeriksaan PHP | [ ] | |
| C4 | Versi PHP portable terdeteksi | [ ] | |
| C5 | MySQL portable terdeteksi dan siap | [ ] | Port 3399 |
| C6 | Jalankan migrasi & seeder pertama | [ ] | Hanya pada instalasi baru |
| C7 | APP_KEY/encryption key dihasilkan otomatis | [ ] | Unik untuk komputer ini |
| C8 | `install.lock` terbentuk | [ ] | |
| C9 | Server CodeIgniter aktif di `http://127.0.0.1:8080` | [ ] | |
| C10 | Browser terbuka otomatis ke alamat tersebut | [ ] | Jika tidak, buka manual |
| C11 | Halaman login tampil tanpa error | [ ] | |
| C12 | `STOP.bat` menghentikan `php.exe` dan `mysqld.exe` dengan aman | [ ] | Cek Task Manager |
| C13 | Jalankan `MULAI.bat` kedua kalinya → langsung ke server (tanpa wizard) | [ ] | |
| C14 | Data masih ada setelah restart | [ ] | |

---

## D. Konfigurasi Awal Sekolah

| # | Konfigurasi | Status | Nilai / Keterangan |
|---|---|---|---|
| D1 | Nama sekolah diisi | [ ] | ........................................ |
| D2 | Mode instalasi dipilih | [ ] | `[ ] Sekolah Sebenarnya` / `[ ] Demo` |
| D3 | Akun administrator dibuat | [ ] | Username: ............................. |
| D4 | Password admin minimal 6 karakter & disimpan aman | [ ] | Diserahkan tertutup kepada admin sekolah |
| D5 | Tahun ajaran / periode diisi | [ ] | ........................................ |
| D6 | Data guru & siswa diimpor (jika mode sebenarnya) | [ ] | Lihat `ADMINISTRATOR-SOP.md` |
| D7 | Kelas & rombel dibuat | [ ] | |
| D8 | Logo sekolah diunggah (opsional) | [ ] | |
| D9 | APP_KEY dicatat **hanya di sekolah**, tidak dikirim ke pihak lain | [ ] | |
| D10 | Pengaturan offline diverifikasi | [ ] | Lihat `ADMINISTRATOR-SOP.md` |

---

## E. Verifikasi Akhir Instalasi

| # | Pengujian singkat | Status |
|---|---|---|
| E1 | Login admin berhasil | [ ] |
| E2 | Menu utama tampil | [ ] |
| E3 | Tambah 1 data uji → tersimpan | [ ] |
| E4 | Edit data uji → tersimpan | [ ] |
| E5 | Hapus data uji dengan konfirmasi modal | [ ] |
| E6 | Tombol Batal tidak menghapus data | [ ] |
| E7 | Reset password modal muncul | [ ] |
| E8 | Tidak ada error JavaScript (F12 → Console) | [ ] |
| E9 | Tampil baik di 360 px dan desktop | [ ] |
| E10 | Internet diputus → aplikasi tetap berjalan | [ ] |
| E11 | Backup pertama berhasil | [ ] |
| E12 | Restore uji berhasil & data konsisten | [ ] |

---

## F. Tanda Tangan Instalasi

| Peran | Nama | Tanda tangan | Tanggal |
|---|---|---|---|
| Pelaksana instalasi | | | |
| Admin sekolah | | | |
| Saksi / guru | | | |

**Hasil akhir instalasi:** `[ ] LULUS` `[ ] GAGAL` — Keterangan: ..................................................
