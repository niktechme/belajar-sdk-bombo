# PHASE 10 — SCHOOL PILOT DEPLOYMENT & OPERATIONAL VALIDATION
## E-Belajar SDK Bombo — Rencana Pilot Sekolah

| Field | Nilai |
|---|---|
| Proyek | E-Belajar SDK Bombo (Portable Windows) |
| Fase | 10 — School Pilot Deployment & Operational Validation |
| Tanggal disusun | 2026-11-20 |
| Status dokumen | **RENCANA / BELUM DIEKSEKUSI DI SEKOLAH** |
| Status pilot sekolah | **NOT TESTED — belum ada pengujian di komputer sekolah** |
| Versi paket | 1.0.0 (`VERSION.txt`) |

---

## 1. Tujuan

Mempersiapkan distribusi dan pengujian operasional di lingkungan sekolah, dengan dokumentasi, prosedur operasional, dan bukti pengujian yang dapat dipertanggungjawabkan.

**Ruang lingkup (10 item):**
1. Finalisasi paket distribusi
2. Verifikasi SHA-256 ZIP
3. Checklist instalasi komputer sekolah
4. Checklist konfigurasi awal sekolah
5. Panduan administrator
6. SOP backup dan restore
7. SOP penggunaan aplikasi offline
8. Formulir laporan masalah
9. Checklist serah terima aplikasi
10. Berita acara pengujian dan penerimaan

---

## 2. Pemisahan Hasil Pengujian (WAJIB)

Dokumen ini sengaja memisahkan dua kategori bukti. Keduanya **tidak boleh digabung** dalam satu klaim keberhasilan.

| Kategori | Sumber | Status saat ini | Dapat dipakai untuk persetujuan pilot? |
|---|---|---|---|
| **Development — Fase 1–9 (ZIP lama)** | `VERIFICATION-REPORT.md`, `PHASE-8-AUDIT-REPORT.md`, `PHASE-9-ACCEPTANCE-REPORT.md` | **SUPERSEDED** — ZIP lama P0-broken (§3.2) | **TIDAK** |
| **Development — paket final Fase 10** | Ekstraksi bersih, uji first-run/HTTP/STOP/backup/restore (§3.4) | **PASS** — hanya di komputer pengembang | **TIDAK** — bukti teknis internal, bukan pilot |
| **Pengujian komputer sekolah** | Pilot di sekolah, komputer target bersih | **NOT TESTED / BELUM DILAKUKAN** | Ya, setelah benar-benar dijalankan dan ditandatangani |

> **Peringatan:** Status "RELEASE APPROVED" pada Fase 9 adalah klaim development lama yang sudah superseded, **bukan** pengujian sekolah. Status tersebut **tidak** dapat dipakai sebagai bukti pilot sekolah.

---

## 3. Status Paket Distribusi (Audit Fase 10)

### 3.1 Verifikasi integritas file — LULUS

| Item | Hasil |
|---|---|
| File | `E-Belajar-SDK-Bombo-Portable.zip` |
| Ukuran | 212.185.433 byte |
| Jumlah entri | 5.319 entri |
| Metode pembuatan | `System.IO.Compression.ZipFile.CreateFromDirectory` (PowerShell/.NET) dari staging `D:\temp\stage-final` |
| Hash SHA-256 (`Get-FileHash -Algorithm SHA256`) | `60187096CA96D5E5E1583BD41CCE8CDCA578CB028F7B42AA4954A9CEBB534165` |
| Isi `SHA256SUMS.txt` | Sesuai (format standar `<hash>  <nama file>`) |
| Kesimpulan | **Integritas bit file ZIP LULUS** (file tidak berubah/rusak) |

Catatan: integritas hash hanya membuktikan file tidak berubah. **Hash tidak membuktikan isi paket benar atau aplikasi dapat dijalankan.**

### 3.2 Audit isi paket awal — GAGAL (P0), SUDAH DIPERBAIKI

Pemeriksaan terhadap **ZIP lama (34 entri)** menunjukkan paket **tidak layak didistribusikan**:

| # | Temuan | Bukti | Dampak |
|---|---|---|---|
| P0-1 | Tidak ada `vendor/` (dependency Composer) | 0 entri `vendor/` di ZIP | CodeIgniter tidak dapat boot |
| P0-2 | Runtime PHP tidak lengkap | Hanya `runtime/php/php.exe` (183.296 byte); tidak ada `php8*.dll`, 37 file `ext/*.dll`, `php.ini`, `libcrypto-3-x64.dll`, `icu*.dll` (91 MB di sumber) | `php.exe` tidak dapat berjalan |
| P0-3 | Runtime MySQL tidak lengkap | Hanya `runtime/database/bin/mysqld.exe`; tidak ada `lib/`, `share/`, `etc/`, `data/` (745,7 MB di sumber) | `mysqld.exe` tidak dapat berjalan |
| P0-4 | File `.bat` di `portable/` adalah direktori kosong | Entri `portable/MULAI.bat/`, `STOP.bat/`, `BACKUP.bat/`, `RESTORE.bat/` (0 byte, berakhir `/`) | Launcher tidak tersedia |
| P0-5 | `.env` tidak berisi konfigurasi aplikasi | Isi hanya 29 byte: `# ENCRYPTION` + `encryption.key =` | Tidak ada `baseURL`, DB, environment |
| P0-6 | Launcher `MULAI.bat` cacat | `set "ROOT_DIR=%~dp0.."` naik ke induk folder ekstraksi; `goto :EOF` pada baris 138 menghentikan skrip sebelum server start; browser dibuka di baris 204 **setelah** `spark serve` selesai (blokir) | Aplikasi tidak pernah tersedia di browser |
| P0-7 | Tidak ada struktur `writable/`, penuhnya `app/Views`, `app/Controllers`, `app/Models`, aset `public/` | ZIP hanya memuat 7 file `app/Config/` + 2 seeder | Halaman aplikasi tidak ada |

**Keputusan awal:** paket tidak difinalisasi sampai P0-1 … P0-7 diperbaiki. **Tindak lanjut:** perbaikan telah disetujui dan dijalankan (lihat §3.4).

### 3.4 Perbaikan dan hasil uji development pasca-rebuild (AKTUAL)

Paket dibangun ulang dari staging lengkap di luar direktori sumber, lalu diuji. ZIP lama disimpan sebagai cadangan di `D:\temp\phase10-backup\E-Belajar-SDK-Bombo-Portable.zip.orig`.

| Item | Hasil |
|---|---|
| Metode build | `System.IO.Compression.ZipFile.CreateFromDirectory` ✅ |
| Entri ZIP | 5.319 (app 299, public 44, runtime 366, portable 5, docs 9, vendor 4.566, writable 9) ✅ |
| Berkas wajib | `MULAI.bat`, `STOP.bat`, `BACKUP.bat`, `RESTORE.bat`, versi `portable/*.bat` sebagai **file**, `php.ini`, `mysqldump.exe`, `mysql.exe`, `vendor/autoload.php` — semuanya ada ✅ |
| Pengecualian | tidak ada `.git`, `*.log`, `*.err`, `*.pid`, `*.dblwr`, private key, atau `runtime/database/data/` berisi data ✅ |
| PHP dengan PATH bersih | `php.exe -n -v` → PHP 8.4.25, exit 0 ✅ |
| Instalasi pertama dari ekstraksi | DB baru dibuat (`--initialize-insecure`), kunci enkripsi dihasilkan, 40+ migrasi, seeder, admin dibuat ✅ |
| Server & browser | port 8080 terdeteksi siap, browser dibuka otomatis; `Invoke-WebRequest http://127.0.0.1:8080/` → **HTTP 200**, judul halaman `Beranda — E-Belajar SDK Bombo` ✅ |
| STOP.bat | server & MySQL berhenti, tidak ada proses `php.exe`/`mysqld.exe` tersisa dari folder instalasi ✅ |
| Restart kedua | instalasi kedua di folder berbeda berhasil; APP_KEY berbeda (A `e470af6d…`, B `1706affa…`) ✅ |
| Backup | `BACKUP.bat` menghasilkan SQL 50.917 byte dengan header dump MySQL 8.0.46 ✅ |
| Restore | `RESTORE.bat` berhasil, tabel dapat diakses, `users` = 1, `pengaturan` = 1 ✅ |

**Batasan pengujian:** semua hasil di atas adalah **development**, bukan pengujian komputer sekolah. UI/modal, resolusi 360 px, skenario keamanan lanjutan, dan stabilitas offline jangka panjang **belum diuji ulang** pada paket baru ini.

**Sinkronisasi pohon sumber:** launcher yang sudah diperbaiki (`MULAI.bat`, `STOP.bat`, `BACKUP.bat`, `RESTORE.bat`) dan `runtime/php/php.ini` telah disalin kembali ke direktori sumber dan ke `portable/` sebagai file, sehingga rebuild berikut dari sumber menghasilkan paket yang sama. Cadangan sebelum sinkronisasi: `D:\temp\phase10-backup\src-pre-sync\`. **Staging `D:\temp\stage-final` adalah sumber kebenaran untuk ZIP final ini**; hash ZIP tidak berubah setelah sinkronisasi.

### 3.5 Bukti empiris kegagalan ZIP lama (sebelum rebuild)

Pengujian langsung pada hasil ekstraksi **ZIP lama** di `D:\temp\extract-test2`:

| Perintah | Hasil |
|---|---|
| `D:\temp\extract-test2\runtime\php\php.exe -n -v` dengan `PATH` normal mesin development | `PHP 8.4.25 (cli) ...` — **LULUS**, tetapi hanya karena DLL dipenuhi dari `PATH` sistem development |
| Perintah yang sama dengan `PATH=C:\Windows\System32;C:\Windows` dan working directory `D:\temp\extract-test2` | **GAGAL**, exit code `-1073741515` = `0xC0000135` (`STATUS_DLL_NOT_FOUND`) |

Isi `D:\temp\extract-test2\runtime\php\` hanya 1 file (`php.exe`, 183.296 byte). Ini membuktikan paket **tidak dapat berjalan pada komputer sekolah bersih** yang tidak memiliki PHP/DLL di `PATH`. Klaim "PHP portable berjalan dari ZIP" pada Fase 7–9 tidak dapat dipertahankan.

Pemeriksaan `D:\temp\extract-test2\portable\` juga mengonfirmasi `MULAI.bat`, `STOP.bat`, `BACKUP.bat`, `RESTORE.bat` masih berupa **direktori**, bukan file eksekutabel.

### 3.3 Temuan keamanan terkait paket

- Sources MySQL `data/` mengandung `ca-key.pem`, `client-key.pem`, `private_key.pem`, `server-key.pem` dan `auto.cnf` — **rahasia instalasi pengembang**. Folder ini **tidak boleh** ikut dikirim; paket harus menginisialisasi DB baru di komputer sekolah (`--initialize-insecure`).
- `.env` di paket **tidak boleh** berisi `encryption.key`. Kunci harus dihasilkan otomatis di setiap instalasi.
- APP_KEY instalasi yang sudah berjalan **tidak boleh diubah**.

---

## 4. Gate Sebelum Pilot (No-Go Criteria)

**Gate development: SELESAI — semua item di bawah terverifikasi (lihat §3.4).**
**Gate sekolah: BELUM — komputer target bersih belum tersedia; pilot tetap `NOT TESTED`.**

| # | Syarat gate | Status development | Bukti |
|---|---|---|---|
| G1 | ZIP dibangun ulang dari pohon sumber lengkap dengan `System.IO.Compression.ZipFile` | ✅ LULUS | 5.319 entri, metode build terverifikasi (§3.4) |
| G2 | `vendor/`, `runtime/php/` lengkap, `runtime/database/{bin,lib,share,etc}` lengkap | ✅ LULUS | 4.566 file vendor; 37 DLL ekstensi; 67 file bin DB |
| G3 | `portable/MULAI.bat`, `STOP.bat`, `BACKUP.bat`, `RESTORE.bat` berupa **file** | ✅ LULUS | 5 file di `portable/` |
| G4 | `MULAI.bat` tidak lagi memakai `ROOT_DIR=%~dp0..`, `goto :EOF` prematur, browser setelah `spark serve` | ✅ LULUS | Launcher diperbaiki; server siap → browser → STOP |
| G5 | Ekstraksi → `MULAI.bat` → browser → `STOP.bat` teruji dengan PATH bersih | ✅ LULUS | PHP 8.4.25 jalan; HTTP 200; tidak ada proses tersisa |
| G6 | Backup/restore teruji dengan data uji | ✅ LULUS | SQL 50.917 byte; restore → `users`=1, `pengaturan`=1 |
| G7 | APP_KEY unik per instalasi terverifikasi | ✅ LULUS | A `e470af6d…` ≠ B `1706affa…` |
| G8 | Hash ZIP baru dihitung dan dicatat ulang | ✅ LULUS | `SHA256SUMS.txt` cocok dengan `Get-FileHash` |

> Catatan: item G1–G8 adalah **prasyarat teknis development**, bukan pengganti pengujian sekolah. Gate sekolah baru selesai setelah `SCHOOL-DEPLOYMENT-CHECKLIST.md` dan `USER-ACCEPTANCE-TEST.md` diisi di komputer sekolah.

### 4.1 Prosedur perbaikan paket (SUDAH DIJALANKAN)

1. Siapkan folder staging **di luar** direktori sumber, mis. `D:\temp\stage-final`.
2. Salin: `app/`, `public/`, `vendor/`, `writable/` (struktur kosong + `index.html`), `runtime/php/` (lengkap), `runtime/database/{bin,etc,include,lib,share,docs}` (lengkap, **tanpa `data/`**), `portable/*.bat` sebagai **file**, `docs/` (termasuk `docs/USER-MANUAL.md`, `docs/INSTALLATION-GUIDE.md`, `docs/RUNTIME-REQUIREMENTS.md`), `spark`, `composer.json`, `composer.lock`, `.env.example`, `MULAI.bat`, `STOP.bat`, `BACKUP.bat`, `RESTORE.bat`, `VERSION.txt`.
3. Perbaiki `MULAI.bat`: `ROOT_DIR=%~dp0`, hilangkan/geser `goto :EOF`, jalankan browser **sebelum** `spark serve` (atau gunakan `start /B` + polling port), dan pastikan `key:generate` dijalankan sebelum migrasi.
4. Kecualikan: `.git/`, `tests/`, `tools/`, `builds/`, `backups/`, `*.log`, `*.err`, `*.pid`, `.env` produksi, `runtime/database/data/`, kredensial, data sekolah nyata.
5. Buat ZIP dengan PowerShell:
   ```powershell
   Add-Type -AssemblyName System.IO.Compression.FileSystem
   [System.IO.Compression.ZipFile]::CreateFromDirectory(
       'D:\temp\stage-final',
       'D:\JOKS\AR\e-belajar-sdk-bombo\E-Belajar-SDK-Bombo-Portable.zip',
       [System.IO.Compression.CompressionLevel]::Optimal,
       $false)
   ```
6. Hitung ulang: `Get-FileHash -Algorithm SHA256 ...` → tulis ke `SHA256SUMS.txt`.
7. Ekstrak ke folder baru dan jalankan seluruh checklist di `SCHOOL-DEPLOYMENT-CHECKLIST.md`.
8. Perbarui laporan Fase 7–9 agar tidak lagi mengklaim pengujian yang belum terjadi.

---

## 5. Rencana Eksekusi Pilot di Sekolah

| Tahap | Aktivitas | Bukti | Status |
|---|---|---|---|
| 0 | Gate teknis §4 (G1–G8) terpenuhi di development | ZIP baru + hash + log uji development (`release-A.log`, `release-B.log`, `backup-test.log`, `restore-test2.log`) | **COMPLETED (development)** |
| 1 | Koordinasi sekolah: tentukan komputer target, admin, jadwal | Nota dinas / email | NOT TESTED |
| 2 | Serah paket ZIP + `SHA256SUMS.txt` + 7 dokumen Fase 10 | Tanda terima | NOT TESTED |
| 3 | Instalasi komputer sekolah | `SCHOOL-DEPLOYMENT-CHECKLIST.md` | NOT TESTED |
| 4 | Konfigurasi awal sekolah + APP_KEY unik | `SCHOOL-DEPLOYMENT-CHECKLIST.md` | NOT TESTED |
| 5 | UAT oleh guru/admin sekolah | `USER-ACCEPTANCE-TEST.md` | NOT TESTED |
| 6 | Uji backup/restore di sekolah | `BACKUP-RESTORE-SOP.md` | NOT TESTED |
| 7 | Pengoperasian offline 3–5 hari kerja | Log harian + `ISSUE-REPORT-TEMPLATE.md` | NOT TESTED |
| 8 | Serah terima & berita acara | `HANDOVER-CHECKLIST.md` | NOT TESTED |

---

## 6. Kriteria Keberhasilan Pilot (direncanakan)

Pilot dinyatakan **BERHASIL** hanya jika:

- Seluruh checklist instalasi dan konfigurasi awal berhasil di komputer sekolah.
- Aplikasi terbuka di browser tanpa XAMPP/PHP/MySQL/Composer/Node.js terinstasi manual.
- Semua skenario wajib di `USER-ACCEPTANCE-TEST.md` berstatus **PASS** di sekolah.
- Backup dan restore berhasil dengan data uji sekolah, data konsisten setelah restore.
- Aplikasi tetap berfungsi tanpa koneksi internet.
- APP_KEY unik dan kredensial tidak ikut tersalin antar komputer.
- Tidak ada temuan **P0/P1** yang belum selesai.
- Berita acara ditandatangani kedua belah pihak.

---

## 7. Ketentuan yang Dipatuhi

| Ketentuan | Pemenuhan |
|---|---|
| Tidak menambahkan fitur baru | ✅ Tidak ada fitur baru dalam Fase 10 |
| Tidak mengubah database tanpa alasan teknis | ✅ Tidak ada perubahan DB; DB data tidak disentuh |
| Tidak mengubah APP_KEY instalasi berjalan | ✅ Tidak ada perubahan `.env`/kunci |
| Tidak `git push` | ✅ Tidak dilakukan (remote `origin` ada, tetapi tidak di-push) |
| Pertahankan fungsi offline | ✅ Dokumen SOP offline disiapkan |
| Tidak mengklaim pilot berhasil sebelum dilaksanakan | ✅ Pilot ditandai **NOT TESTED** |
| Pisahkan hasil development dan sekolah | ✅ Lihat §2 |

---

## 8. Deliverables Fase 10

| File | Status |
|---|---|
| `PHASE-10-PILOT-PLAN.md` | ✅ Dibuat (dokumen ini) |
| `SCHOOL-DEPLOYMENT-CHECKLIST.md` | ✅ Dibuat |
| `ADMINISTRATOR-SOP.md` | ✅ Dibuat |
| `BACKUP-RESTORE-SOP.md` | ✅ Dibuat |
| `USER-ACCEPTANCE-TEST.md` | ✅ Dibuat |
| `ISSUE-REPORT-TEMPLATE.md` | ✅ Dibuat |
| `HANDOVER-CHECKLIST.md` | ✅ Dibuat |

---

## 9. Kesimpulan

Temuan **P0** pada ZIP lama sudah diperbaiki dan diverifikasi ulang. Paket final (`60187096…E2EAB`, 212.185.433 byte, 5.319 entri) **LULUS uji development**: ekstraksi bersih, first-run DB + kunci + migrasi + admin, HTTP 200, STOP tanpa proses tersisa, APP_KEY unik per instalasi, backup/restore berhasil.

Dokumentasi pilot siap dipakai, dan paket **layak diserahkan untuk pilot**. Namun **pengujian di komputer sekolah belum dilakukan** — seluruh 55 skenario UAT masih `NOT TESTED`. UI/modal, resolusi 360 px, security lanjutan, dan offline jangka panjang juga belum diuji ulang pada paket rebuild ini.

**Status Fase 10: DEVELOPMENT PASS — SCHOOL PILOT NOT TESTED.** Pilot dapat dimulai setelah komputer Windows 10/11 bersih tersedia; keberhasilan baru dapat diklaim setelah `HANDOVER-CHECKLIST.md` ditandatangani.

