# UPDATE PROTOCOL — E-Belajar SDK Bombo
## Protokol Operasional Pembaruan Aplikasi Portable

| Field | Nilai |
|---|---|
| Status | **DESIGN ONLY — PROSEDUR BELUM DIUJI** |
| Baseline | `1.0.0` (ZIP Fase 10, SHA-256 `60187096…E2EAB`) |
| Berlaku untuk | Windows 10/11 64-bit, instalasi portable |
| Prasyarat | `UPDATE.bat` dan format paket §4 `UPDATE-SYSTEM-DESIGN.md` sudah diimplementasikan |
| Perubahan source | **Tidak ada** dalam fase ini |

> Protokol ini adalah prosedur yang **akan** dipakai setelah `UPDATE.bat` diimplementasikan. Saat ini belum ada `UPDATE.bat`; jangan menjalankan langkah di bawah sebagai instruksi produksi.

---

## 1. Peran & Tanggung Jawab

| Peran | Tanggung jawab |
|---|---|
| **Release Manager** (pengembang) | Menyusun paket update, manifest, signature, release notes, dan menguji di development |
| **Verifikator** (pengembang/QA) | Memeriksa hash, signature, isi paket, dan hasil uji sebelum diserahkan |
| **Administrator Sekolah** | Menerima paket, memverifikasi hash, menjalankan `UPDATE.bat`, memverifikasi hasil, menyimpan bukti |
| **Operator cadangan** | Menemani admin, menyimpan backup di media terpisah, menandatangani log |

**Aturan pemisahan tugas:** pembuat paket tidak boleh menjadi satu-satunya verifikator. Minimal dua orang menandatangani serah terima update.

---

## 2. Prasyarat Sebelum Update

### 2.1 Untuk pengembang (release)

- [ ] Semua tes update lulus di development (lihat `UPDATE-TEST-PLAN.md`).
- [ ] `VERSION.txt` dan `version.json` target sudah dinaikkan.
- [ ] Migrasi baru sudah diuji di salinan database.
- [ ] Tidak ada kredensial/data sekolah nyata di paket.
- [ ] `manifest.json`, `SHA256SUMS.txt`, `manifest.sig` dihasilkan.
- [ ] `release-notes.md` ditulis dalam bahasa sekolah.
- [ ] Paket diuji ekstrak + verifikasi di folder bersih.
- [ ] Hash ZIP dicatat di berita acara.

### 2.2 Untuk sekolah (penerima)

- [ ] Aplikasi sedang **tidak digunakan** (luar jam belajar).
- [ ] Sudah ada backup terbaru (minimal `BACKUP.bat` sukses).
- [ ] Ruang disk kosong ≥ 3× ukuran paket update.
- [ ] Folder instalasi pendek dan lokal, mis. `D:\E-Belajar\` (bukan OneDrive).
- [ ] Tidak ada `php.exe`/`mysqld.exe` dari instalasi lain yang mengganggu port.
- [ ] Antivirus tidak memblokir folder instalasi (kecuali sementara).
- [ ] Media paket update + `SHA256SUMS.txt` diterima utuh.
- [ ] Admin tahu versi saat ini (dari `version.json` atau `VERSION.txt`).

---

## 3. Protokol A — Pengembang Merilis Update

### A1. Siapkan pohon sumber

1. Pastikan branch bersih dan versi lama tercatat.
2. Naikkan versi:
   - `VERSION.txt` → versi baru (mis. `1.0.1`).
   - `version.json` template rilis (tanpa `installId` sekolah).
3. Tambahkan migrasi baru dengan nama timestamp berurutan.
4. Perbarui dokumentasi dan `release-notes.md`.

### A2. Bangun payload

1. Salin hanya path aplikasi ke staging baru **di luar** folder sumber:
   `app/`, `vendor/`, `public/` (tanpa `uploads/`), `spark`, `composer.json`, `composer.lock`, launcher, `VERSION.txt`, `docs/`.
2. Jangan salin: `.env`, `install.lock`, `runtime/database/data/`, `public/uploads/`, `writable/`, `backups/`, `updates/`, `tests/`, `tools/`, log.
3. Hitung hash setiap file payload → `payload.files[].sha256`.

### A3. Tulis manifest

1. Isi `manifest.json` sesuai skema §4.3 `UPDATE-SYSTEM-DESIGN.md`.
2. Daftarkan migrasi baru + hash + `destructive`.
3. Isi `minimumVersion`/`maximumVersion` dengan rentang yang benar-benar diuji.
4. Tentukan `mandatory` (true hanya untuk perbaikan keamanan kritis).

### A4. Tanda tangani

1. Buat `SHA256SUMS.txt` untuk seluruh isi paket.
2. Tanda tangani `manifest.json` dengan private key rilis → `manifest.sig` (Ed25519).
3. Verifikasi signature dengan public key yang akan dibundel di aplikasi.
4. **Private key tidak pernah** masuk repository, ZIP, atau komputer sekolah.

### A5. Kemas ZIP

Gunakan Windows bawaan (konsisten dengan Fase 10):

```powershell
Add-Type -AssemblyName System.IO.Compression.FileSystem
$out = 'D:\rilis\E-Belajar-Update-v1.0.1.zip'
if (Test-Path $out) { Remove-Item $out -Force }
[System.IO.Compression.ZipFile]::CreateFromDirectory(
    'D:\rilis\stage-update-1.0.1', $out,
    [System.IO.Compression.CompressionLevel]::Optimal, $false)
Get-FileHash -Algorithm SHA256 $out
```

Catat ukuran dan hash ke `SHA256SUMS.txt` rilis.

### A6. Uji di development

Wajib lulus minimal:
- Verifikasi hash + signature.
- Update di salinan instalasi `1.0.0` dengan data uji.
- Migrasi berjalan sekali; `migrate:status` bersih.
- Uploads, `.env`, admin, dan data uji utuh.
- Simulasi paket rusak/palsu ditolak.
- Rollback source & restore DB berhasil.

### A7. Serahkan

1. Salin ZIP + `SHA256SUMS.txt` + `release-notes.md` ke media.
2. Catat hash di berita acara.
3. Jelaskan langkah ke admin sekolah (gunakan §4).

---

## 4. Protokol B — Administrator Sekolah Melakukan Update

### B1. Terima & verifikasi (sebelum menyentuh aplikasi)

1. Salin ZIP ke folder instalasi, mis. `D:\E-Belajar\updates\incoming\`.
2. Buka PowerShell di folder tersebut.
3. Hitung hash:
   ```powershell
   Get-FileHash -Algorithm SHA256 .\E-Belajar-Update-v1.0.1.zip
   ```
4. Bandingkan **persis** dengan hash di `SHA256SUMS.txt`/berita acara.
5. Jika berbeda → **STOP**, jangan ekstrak, lapor ke pengembang.
6. (Setelah `UPDATE.bat` tersedia) verifikasi signature akan dilakukan otomatis.

### B2. Persiapkan

1. Tutup aplikasi: jalankan `STOP.bat`.
2. Pastikan Task Manager tidak menampilkan `php.exe`/`mysqld.exe` dari folder ini.
3. Jalankan `BACKUP.bat` dan pastikan file SQL > 0 byte.
4. Salin file backup ke flashdisk/media eksternal.
5. Catat versi saat ini (`version.json` → `version`, atau `VERSION.txt`).

### B3. Jalankan updater

1. Klik ganda `UPDATE.bat` (atau jalankan dari Command Prompt).
2. Baca setiap tahap; jangan menutup jendela.
3. Saat diminta konfirmasi, ketik `y` hanya jika:
   - versi target benar,
   - rentang versi cocok,
   - backup sukses,
   - tidak ada peringatan paket tidak sah.
4. Jika muncul `ERROR` atau `ROLLBACK`, **jangan memaksa**; ikuti §6.
5. Setelah selesai, catat ringkasan versi baru dan lokasi log.

### B4. Verifikasi pasc-update (wajib)

| # | Pemeriksaan | Cara | Lulus jika |
|---|---|---|---|
| V1 | Versi baru | `version.json` / footer | Sesuai target |
| V2 | Aplikasi start | `MULAI.bat` | Browser terbuka, HTTP 200 |
| V3 | Login admin lama | Login | Berhasil, tanpa reset |
| V4 | Data siswa/guru | Menu data | Jumlah sama dengan sebelum |
| V5 | Nilai & absensi/aktivitas | Menu terkait | Data historis terlihat |
| V6 | Pengaturan sekolah | Menu pengaturan | Nama sekolah, tahun ajaran, logo benar |
| V7 | Uploads | Buka logo/foto/lampiran | Tampil, tidak 404 |
| V8 | Migrasi | `php spark migrate:status` | Tidak ada pending |
| V9 | Backup baru | `BACKUP.bat` | File > 0 byte |
| V10 | Log | `writable/logs/update-*.log` | Tidak ada error fatal |

### B5. Setelah stabil

1. Jalankan `STOP.bat`.
2. Simpan backup pra-update minimal 7 hari.
3. Salin `updates/history.jsonl` dan log ke arsip sekolah.
4. Isi `ISSUE-REPORT-TEMPLATE.md` bila ada keanehan.
5. Jangan hapus `updates/backup-<versi-lama>/` sebelum yakin.

---

## 5. Output Konsol yang Diharapkan

Contoh (desain, belum nyata):

```
============================================================
  E-BELAJAR SDK BOMBO - UPDATE
============================================================
[1/12] Memeriksa instalasi ................ OK (1.0.0)
[2/12] Memeriksa versi paket .............. OK (1.0.0 -> 1.0.1)
[3/12] Memvalidasi paket .................. OK (hash + signature)
[4/12] Menghentikan aplikasi .............. OK
[5/12] Mencadangkan database .............. OK (updates/backup-1.0.0/db-...sql)
[6/12] Mencadangkan source code ........... OK (updates/backup-1.0.0/source)
[7/12] Memeriksa ruang penyimpanan ........ OK (2.1 GB tersedia)
[8/12] Memasang file aplikasi ............. OK (128 file)
[9/12] Menjalankan migrasi ................ OK (1 migrasi)
[10/12] Memvalidasi hasil ................. OK
[11/12] Memperbarui version.json .......... OK (1.0.1)
[12/12] Mencatat log ...................... OK
============================================================
UPDATE BERHASIL: 1.0.0 -> 1.0.1
Jalankan MULAI.bat untuk membuka aplikasi.
============================================================
```

Jika gagal:

```
[8/12] Memasang file aplikasi ............. GAGAL (akses ditolak)
Memulai rollback source code...
Rollback source .......................... OK
Database TIDAK diubah (migrasi belum dijalankan).
Status: UPDATE DIBATALKAN. Data sekolah aman.
```

---

## 6. Penanganan Kegagalan

### 6.1 Tabel diagnosis

| Tahap | Gejala | Tindakan aman |
|---|---|---|
| 1 | `install.lock`/`.env` tidak ditemukan | Pastikan folder benar; jangan lanjut |
| 2 | Versi target ≤ versi terpasang | Tolak; gunakan full installer hanya dengan instruksi khusus |
| 3 | Hash/signature tidak cocok | Hapus paket; minta ulang; jangan ekstrak |
| 4 | `php.exe`/`mysqld.exe` masih hidup | Tutup manual; ulangi `STOP.bat`; jangan paksa update |
| 5 | Backup DB gagal/0 byte | Batalkan; perbaiki MySQL/disk; coba lagi |
| 6 | Backup source gagal | Batalkan; cek izin/disk |
| 7 | Disk < kebutuhan | Kosongkan log/cache/backup lama yang sudah diarsipkan; ulangi |
| 8 | Gagal salin file | Rollback source otomatis; cek antivirus/izin |
| 9 | Migrasi gagal | **Restore DB** dari dump + rollback source; jangan `migrate:rollback` |
| 10 | Validasi gagal | Restore DB + rollback source |
| 11 | Gagal tulis `version.json` | Rollback source; DB mungkin sudah termigrasi → restore DB |
| 12 | Log gagal ditulis | Tetap laporkan; jangan hapus bukti |

### 6.2 Prinsip saat gagal

1. **Hentikan**, jangan mengulang tanpa membersihkan staging.
2. **Jangan** menghapus backup.
3. **Jangan** menjalankan `migrate:refresh`/`migrate:rollback` sebagai tebakan.
4. **Jangan** menimpa `.env`/uploads.
5. Catat pesan error lengkap + screenshot.
6. Laporkan dengan `ISSUE-REPORT-TEMPLATE.md` (P0 jika data tidak bisa diakses).

---

## 7. Prosedur Rollback

### 7.1 Rollback source (tanpa perubahan skema)

```bat
call STOP.bat

rem Hapus file baru yang ditambahkan update (daftar dari manifest)
rem ...

rem Salin balik snapshot
robocopy "updates\backup-1.0.0\source" "." /E /NFL /NDL /NJH /NJS /NP

rem Kembalikan version.json + VERSION.txt dari snapshot (sudah termasuk)
"%ROOT%\runtime\php\php.exe" -c "%ROOT%\runtime\php\php.ini" "%ROOT%\spark" routes
call MULAI.bat
```

### 7.2 Rollback database + source

```bat
call STOP.bat

"%ROOT%\runtime\database\bin\mysql.exe" --no-defaults ^
  -h 127.0.0.1 -P 3399 -u root --default-character-set=utf8mb4 ^
  < "updates\backup-1.0.0\db-20261201-103000.sql"

robocopy "updates\backup-1.0.0\source" "." /E /NFL /NDL /NJH /NJS /NP
call MULAI.bat
```

### 7.3 Verifikasi setelah rollback

- Login admin berhasil.
- Jumlah baris tabel kunci kembali seperti baseline.
- Uploads & logo tampil.
- `.env` hash tidak berubah.
- `migrate:status` sesuai versi lama.
- Tidak ada proses menggantung.

### 7.4 Full restore (jika rollback gagal)

1. Ekstrak full installer versi lama ke folder baru.
2. Salin `.env` lama **hanya** jika folder baru; jangan campur dua instalasi.
3. Restore dump pra-update dengan `RESTORE.bat`.
4. Salin `public/uploads/` dari instalasi lama.
5. Verifikasi, lalu ganti folder lama setelah stabil.

---

## 8. Log & Bukti

### 8.1 Lokasi

| Bukti | Lokasi |
|---|---|
| Log teks update | `writable/logs/update-YYYYMMDD-HHMMSS.log` |
| Riwayat mesin | `updates/history.jsonl` |
| Dump DB pra-update | `updates/backup-<versi>/db-*.sql` |
| Snapshot source | `updates/backup-<versi>/source/` |
| Baseline hash | `updates/backup-<versi>/baseline.json` |
| Log migrasi | output `spark migrate --all` di log update |

### 8.2 Isi log (tanpa rahasia)

- Versi asal/target, hash paket, waktu, operator.
- Setiap tahap + hasil.
- Daftar file diganti/ditambah/dihapus.
- Migrasi dijalankan.
- Perintah rollback (jika ada).
- **Tidak boleh**: sandi, isi `.env`, isi dump, data pribadi siswa.

### 8.3 Retensi

- Log & history: minimal 1 tahun ajaran.
- Backup pra-update: minimal 7 hari setelah stabil, lalu arsip eksternal.
- Jangan menghapus bukti saat ada insiden terbuka.

---

## 9. Do / Don't

| Lakukan | Jangan |
|---|---|
| Verifikasi hash sebelum ekstrak | Mengekstrak paket tanpa verifikasi |
| Backup DB + source sebelum update | Update saat jam belajar |
| Baca konfirmasi versi | Menekan `y` tanpa membaca |
| Simpan backup di media terpisah | Menyimpan backup hanya di folder instalasi |
| Gunakan `UPDATE.bat` resmi | Menyalin file manual dari ZIP |
| Rollback dengan prosedur §7 | `migrate:refresh`/`migrate:rollback` asal-asalan |
| Catat log & tanda tangan | Menghapus log setelah update |

---

## 10. Template Pengumuman Rilis

```
Yth. Administrator Sekolah,

Tersedia pembaruan E-Belajar SDK Bombo:
  Versi       : 1.0.1
  Dari versi  : 1.0.0
  Jenis       : [ ] Wajib  [x] Opsional
  Ukuran      : ....... MB
  SHA-256     : ........................................

Isi pembaruan:
  - ................................................
  - ................................................

Langkah:
  1. Backup database (BACKUP.bat).
  2. Verifikasi hash paket.
  3. Jalankan UPDATE.bat.
  4. Verifikasi login, data, dan uploads.
  5. Laporkan jika ada kendala.

Pembaruan ini TIDAK menghapus data sekolah.
```

---

## 11. Contoh Baseline 1.0.0 → 1.0.1

| Item | Nilai |
|---|---|
| Versi asal | `1.0.0` |
| Versi target | `1.0.1` |
| Paket | `E-Belajar-Update-v1.0.1.zip` |
| Migrasi baru | 1 (contoh) |
| Backup DB | `updates/backup-1.0.0/db-YYYYMMDD-HHMMSS.sql` |
| Backup source | `updates/backup-1.0.0/source/` |
| Rollback | source + DB (jika migrasi sudah jalan) |

**Status protokol: DESAIN — BELUM ADA `UPDATE.bat`, BELUM DIUJI.**
