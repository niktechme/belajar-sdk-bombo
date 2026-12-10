# UPDATE SYSTEM DESIGN — E-Belajar SDK Bombo
## Sistem Pembaruan Portable & Manajemen Versi

| Field | Nilai |
|---|---|
| Proyek | E-Belajar SDK Bombo (Portable Windows) |
| Fase | 11 — Portable Update & Version Management System |
| Tanggal | 2026-11-20 |
| Status | **DESIGN & AUDIT ONLY — BELUM DIIMPLEMENTASIKAN, BELUM DIUJI** |
| Baseline aplikasi | `1.0.0` (`VERSION.txt`) |
| Baseline paket | ZIP Fase 10, SHA-256 `60187096CA96D5E5E1583BD41CCE8CDCA578CB028F7B42AA4954A9CEBB534165` |
| Perubahan source code | **Tidak ada** — hanya dokumen desain |
| Perubahan database | **Tidak ada** |

> Dokumen ini merancang sistem, bukan mengaktifkannya. `UPDATE.bat`, `version.json`, manifest, dan signature **belum ada** di repository. Semua status implementasi di dokumen ini adalah **PROPOSED / NOT IMPLEMENTED / NOT TESTED**.

---

## 1. Tujuan & Ruang Lingkup

Memungkinkan sekolah menerima fitur baru, perbaikan bug, dan peningkatan UI/UX **tanpa instalasi ulang** dan **tanpa kehilangan data**, sementara pengembang dapat merilis paket update yang dapat diverifikasi dan dipulihkan.

**Dalam ruang lingkup desain:**
- Pemisahan tegas antara *application payload* dan *school persistent data*.
- Format paket update, manifest, checksum, signature, release notes.
- Alur `UPDATE.bat` 12 tahap, backup, migrasi, validasi, log.
- Strategi rollback source code dan pemulihan database.
- Strategi versi (SemVer), kompatibilitas, dan anti-downgrade.
- Ancaman keamanan dan kontrolnya.
- Rencana pengujian menyeluruh.

**Di luar ruang lingkup (saat ini):**
- Implementasi kode `UPDATE.bat`, `tools/update-*.ps1`, `version.json`.
- Update melalui internet / server pusat (sekolah offline).
- Auto-update tanpa persetujuan administrator.
- Update runtime PHP/MySQL otomatis (dirancang sebagai komponen opsional, bukan default).

---

## 2. Audit Arsitektur Aktual

### 2.1 Stack terverifikasi

| Komponen | Versi / Lokasi | Bukti audit |
|---|---|---|
| Aplikasi | `1.0.0` | `VERSION.txt` = `1.0.0` |
| Framework | CodeIgniter `4.7.6` | `vendor/codeigniter4/framework/system/CodeIgniter.php` (`CI_VERSION`) |
| PHP portable | `8.4.25` NTS | `runtime/php/php.exe -v` |
| MySQL portable | `8.0.46` | `runtime/database/bin/mysqld.exe` |
| Modul PHP | 42 modul; `sodium`, `zip`, `openssl`, `mysqli`, `pdo_mysql`, `mbstring`, `intl` tersedia | `php -m` dengan `runtime/php/php.ini` |
| Database | `ebelajar_sdk_bombo`, port `3399`, user `root` tanpa sandi (portable) | `.env`, `MULAI.bat`, `BACKUP.bat` |
| Server aplikasi | `127.0.0.1:8080` | `MULAI.bat` |
| Migrasi | **40 file** migrasi aplikasi | `app/Database/Migrations/*.php` (tanpa `.gitkeep`) |
| Tabel aplikasi | **26 tabel** | lihat §2.4 |
| Upload pengguna | **`public/uploads/`** (`angket`, `materi`, `pengaturan`, `profil`, `soal`) | `UnggahService.php` (`FCPATH . 'uploads/'`) |
| Backup CLI | `backups/*.sql` | `BACKUP.bat` |
| Backup aplikasi | `writable/backups/*.sql` + tabel `db_backup` | `BackupService.php` |
| Kunci enkripsi | `encryption.key` di `.env` | `MULAI.bat` → `spark key:generate` |
| Penanda instalasi | `install.lock` (isi `install`) | `MULAI.bat` baris 103–122 |
| Versi terpasang | **tidak ada `version.json`** | audit akar repo |

### 2.2 Peta komponen dan sifatnya

| Path | Isi | Sifat saat update | Alasan |
|---|---|---|---|
| `app/` | Controller, model, view, config, migration, seeder, command | **REPLACE** | Kode aplikasi |
| `vendor/` | Dependency Composer (4.566 file) | **REPLACE** | Offline; sekolah tidak punya Composer |
| `public/` kecuali `uploads/` | `index.php`, aset, favicon, `.htaccess` | **REPLACE** | Aset & front controller |
| `public/uploads/` | Logo sekolah, foto profil, lampiran materi/soal/angket | **PRESERVE** | Data sekolah |
| `writable/` | Cache, log, sesi, debugbar, import, kredensial, backups | **PRESERVE** (isi) | Data operasional |
| `writable/backups/` | Backup buatan aplikasi | **PRESERVE** | Bukti & data |
| `backups/` | Backup buatan `BACKUP.bat` | **PRESERVE** | Bukti & data |
| `runtime/php/` | Binary + DLL + `php.ini` | **REPLACE (opsional)** | Runtime; hanya saat update runtime |
| `runtime/php/php.ini` | Konfigurasi runtime | **MANAGED** | Bisa disesuaikan admin |
| `runtime/database/{bin,lib,share,etc,include,docs}` | Binary MySQL | **REPLACE (opsional)** | Runtime; hanya saat update runtime |
| `runtime/database/data/` | Data MySQL (`ibdata1`, tabel, redo, kunci TLS) | **NEVER TOUCH** | Database sekolah |
| `.env` | `baseURL`, DB, `encryption.key`, cookie/session | **NEVER OVERWRITE** | Rahasia & identitas instalasi |
| `install.lock` | Penanda instalasi selesai | **PRESERVE** | Mencegah wizard ulang |
| `VERSION.txt` | Versi aplikasi | **REPLACE/UPDATE** | Dikelola updater |
| `version.json` | Metadata versi & instalasi | **CREATE/UPDATE** | Dikelola updater (belum ada) |
| `MULAI.bat`, `STOP.bat`, `BACKUP.bat`, `RESTORE.bat`, `UPDATE.bat` | Launcher & utilitas | **REPLACE** | Kode operasional |
| `docs/`, `README`, panduan | Dokumentasi | **REPLACE** | Dokumentasi rilis |
| `spark`, `composer.json`, `composer.lock` | CLI & dependency lock | **REPLACE** | Konsistensi autoload |
| `updates/` (baru) | Paket masuk, staging, backup, journal | **NEW, PRESERVE** | Area kerja updater |
| `tests/`, `tools/` | Pengujian & alat pengembang | **EXCLUDE** dari paket update | Tidak untuk sekolah |

### 2.3 Titik kritis yang ditemukan audit

| # | Temuan | Dampak pada desain |
|---|---|---|
| A1 | Upload pengguna berada di `public/uploads/`, **bukan** `writable/uploads/` | Paket update wajib mengecualikan `public/uploads/**`; jika tidak, logo/foto/lampiran sekolah hilang |
| A2 | `writable/uploads/` ada tetapi hanya berisi `index.html` | Jangan salah mengira ini lokasi upload aktif |
| A3 | Dua sistem backup (`backups/` dan `writable/backups/`) | Updater harus memilih satu lokasi backup pra-update yang eksplisit dan mencatatnya |
| A4 | Tidak ada `version.json` dan tidak ada kode versi dinamis | Perlu *bootstrap* versi saat update pertama; footer `Versi 1.0` masih hardcoded |
| A5 | `install.lock` hanya berisi teks `install` | Tidak bisa menyimpan versi; metadata versi harus di `version.json` |
| A6 | Tidak ada kode updater/verifikasi signature | Seluruh alur `UPDATE.bat` adalah desain baru |
| A7 | `encryption.key` ada tetapi **tidak dipakai** oleh kode aplikasi saat ini | Tetap wajib dipertahankan; rotasi dilarang karena dapat merusak kompatibilitas masa depan/sesi |
| A8 | Migrasi memakai `modifyColumn`/`dropForeignKey` di `up()` | Perlu klasifikasi berisiko dan backup wajib |
| A9 | Banyak migrasi memiliki `down()` non-kosong, tetapi rollback otomatis bukan jaminan | Pemulihan utama = restore backup DB, bukan `migrate:rollback` |
| A10 | MySQL DDL tidak transaksional | Migrasi gagal di tengah dapat meninggalkan skema parsial; wajib restore DB |
| A11 | `MULAI.bat` hanya menjalankan migrasi saat `install.lock` **tidak ada** | Update harus menjalankan migrasi sendiri; tidak boleh mengandalkan `MULAI.bat` |
| A12 | `BACKUP.bat` mengasumsikan MySQL sudah berjalan | `UPDATE.bat` harus menyalakan MySQL lebih dulu |
| A13 | `.env` di paket sengaja tanpa `encryption.key` (diisi saat instalasi) | Paket update tidak boleh membawa `.env` |
| A14 | Runtime PHP memuat 11 ekstensi via `php.ini`; sisanya compiled-in | Update runtime harus memverifikasi `php -m` sebelum mengganti |
| A15 | Tidak ada code signing pada `.bat`/`.exe` | Kontrol keamanan utama ada pada hash + signature manifest, bukan Authenticode |

### 2.4 Inventaris data persisten (wajib dipertahankan)

**Tabel database aplikasi (26):**
`users`, `pengaturan`, `tahun_ajaran`, `kelas`, `mata_pelajaran`, `guru`, `siswa`, `pengampu`, `materi`, `materi_lampiran`, `soal`, `soal_opsi`, `soal_kunci`, `kuis`, `kuis_soal`, `percobaan`, `percobaan_jawaban`, `aktivitas_siswa`, `mapel_kktp`, `kategori_kelayakan`, `angket`, `angket_aspek`, `angket_item`, `angket_responden`, `angket_jawaban`, `db_backup`.

**Tabel infrastruktur:** `migrations` (status migrasi CodeIgniter).

**Data non-database:**
- `public/uploads/pengaturan/` — logo sekolah.
- `public/uploads/profil/` — foto pengguna.
- `public/uploads/materi/`, `soal/`, `angket/` — lampiran.
- `writable/import/` — CSV impor sementara (bukan sumber kebenaran).
- `writable/kredensial/` — kredensial sekali-baca (harus dibersihkan, bukan diarsipkan).
- `backups/` dan `writable/backups/` — cadangan.
- `.env` — konfigurasi + `encryption.key`.
- `install.lock` — status instalasi.
- Identitas administrator = baris di tabel `users` (bukan file).

---

## 3. Prinsip Desain

1. **Data sekolah tidak pernah ditimpa oleh paket update.** Allowlist tulis hanya untuk path aplikasi.
2. **Backup sebelum perubahan.** Tidak ada migrasi/penimpaan tanpa backup DB + snapshot source yang terverifikasi.
3. **Verifikasi sebelum eksekusi.** Hash, manifest, signature, versi, kompatibilitas, ruang disk, dan proses berjalan diperiksa sebelum satu file pun diubah.
4. **Atomic-ish & dapat dipulihkan.** Ekstrak ke staging, validasi, baru terapkan; simpan journal dan baseline hash.
5. **Offline penuh.** Tidak ada panggilan jaringan; signature memakai kunci publik yang dibundel.
6. **Least privilege.** Update berjalan sebagai pengguna biasa yang punya akses tulis ke folder instalasi; tidak butuh Administrator.
7. **Idempoten & anti-double-run.** `migrations` CI mencegah migrasi ganda; lock mencegah dua updater bersamaan.
8. **Gagal aman.** Jika ragu, hentikan dan pertahankan kondisi lama; jangan menebak.

---

## 4. Arsitektur Paket Update

### 4.1 Jenis paket

| Jenis | Nama contoh | Isi | Kapan dipakai |
|---|---|---|---|
| Full installer | `E-Belajar-SDK-Bombo-Portable-v1.0.1.zip` | Seluruh aplikasi + runtime | Instalasi baru / pemulihan total |
| Update paket | `E-Belajar-Update-v1.0.1.zip` | Payload berubah + manifest + migrasi | Update instalasi yang sudah ada |
| Runtime pack (opsional) | `E-Belajar-Runtime-php8.4.25-mysql8.0.46.zip` | `runtime/php`, `runtime/database` | Hanya jika runtime berubah |

### 4.2 Struktur ZIP update

```
E-Belajar-Update-v1.0.1.zip
├── manifest.json            # metadata, daftar file, migrasi, aturan
├── SHA256SUMS.txt           # hash setiap file payload + manifest
├── manifest.sig             # Ed25519 detached signature atas manifest.json
├── release-notes.md         # catatan rilis untuk sekolah
├── payload/
│   ├── app/...
│   ├── vendor/...
│   ├── public/...           # TANPA public/uploads
│   ├── spark
│   ├── composer.json
│   ├── composer.lock
│   ├── VERSION.txt
│   ├── MULAI.bat ...
│   └── docs/...
└── tools/
    └── verify.ps1           # opsional, verifikasi mandiri
```

**Dilarang ada di ZIP update:**
`.env`, `install.lock`, `runtime/database/data/**`, `public/uploads/**`, `writable/**`, `backups/**`, `updates/**`, `tests/**`, `tools/**` (kecuali `verify.ps1`), `*.log`, `*.err`, `*.pid`, private key, data sekolah nyata.

### 4.3 Skema `manifest.json`

```json
{
  "manifestVersion": 1,
  "packageType": "update",
  "app": "e-belajar-sdk-bombo",
  "version": "1.0.1",
  "previousVersion": "1.0.0",
  "minimumVersion": "1.0.0",
  "maximumVersion": "1.0.0",
  "channel": "stable",
  "releaseDate": "2026-12-01",
  "mandatory": false,
  "schemaVersion": 2,
  "requires": {
    "php": ">=8.2 <8.5",
    "mysql": ">=8.0 <8.1",
    "codeigniter": "^4.7"
  },
  "package": {
    "sha256": "<hash ZIP>",
    "size": 12345678
  },
  "payload": {
    "root": "payload/",
    "files": [
      { "path": "app/Controllers/Admin/SiswaController.php", "sha256": "...", "size": 12345, "mode": "replace" },
      { "path": "app/Database/Migrations/2026-12-01-000041_Add_X.php", "sha256": "...", "size": 2345, "mode": "add" }
    ],
    "remove": []
  },
  "migrations": [
    { "name": "2026-12-01-000041_Add_X", "sha256": "...", "destructive": false }
  ],
  "seeds": [],
  "protectedPaths": [
    ".env",
    "install.lock",
    "public/uploads/",
    "writable/",
    "backups/",
    "runtime/database/data/"
  ],
  "restartRequired": true,
  "rollback": {
    "source": "snapshot",
    "database": "restore-backup",
    "automatic": true
  },
  "notes": "Perbaikan bug dan peningkatan UI."
}
```

### 4.4 Aturan manifest

- `version` wajib SemVer valid dan **lebih tinggi** dari versi terpasang (kecuali flag `allowDowngrade` eksplisit, default ditolak).
- `minimumVersion`/`maximumVersion` menentukan rentang instalasi asal yang didukung.
- `payload.files[].path` wajib path relatif, tanpa `..`, tanpa drive letter, tanpa `:` (ADS), tanpa nama reserved Windows.
- `payload.remove` hanya boleh berisi path aplikasi; tidak boleh menyentuh `protectedPaths`.
- `migrations[].destructive = true` memaksa konfirmasi tambahan dan backup ganda.
- `seeds` default kosong. Seeder **tidak boleh** menyentuh data pengguna; hanya lookup idempoten.
- Semua hash lowercase hex SHA-256.

---

## 5. Identitas Versi: `version.json`

Dibuat pertama kali oleh `UPDATE.bat` (bootstrap) dan diperbarui setiap update.

```json
{
  "app": "e-belajar-sdk-bombo",
  "version": "1.0.1",
  "previousVersion": "1.0.0",
  "buildId": "20261201T090000Z-abc1234",
  "schemaVersion": 2,
  "installedAt": "2026-11-20T10:00:00+08:00",
  "updatedAt": "2026-12-01T10:30:00+08:00",
  "installId": "b7f3c2d1-4e5a-4f6b-9c8d-0a1b2c3d4e5f",
  "packageHash": "60187096...",
  "database": { "name": "ebelajar_sdk_bombo", "port": 3399 },
  "runtime": { "php": "8.4.25", "mysql": "8.0.46" },
  "history": [
    { "from": "1.0.0", "to": "1.0.1", "at": "2026-12-01T10:30:00+08:00", "result": "success" }
  ]
}
```

**Aturan:**
- `installId` acak (UUID v4), dibuat sekali, tidak pernah disalin antar instalasi.
- `version.json` **bukan** pengganti `install.lock`; keduanya dipertahankan.
- Jika `version.json` hilang tetapi `install.lock` ada, updater melakukan *adoption*: anggap versi terpasang `1.0.0` hanya jika hash baseline cocok; jika tidak, minta konfirmasi manual.
- `version.json` tidak boleh memuat `encryption.key`, sandi DB, atau data pribadi.

---

## 6. Desain `UPDATE.bat`

`UPDATE.bat` adalah *orchestrator* tipis; logika berat memakai PowerShell/.NET yang tersedia di Windows 10/11 dan PHP portable. Tidak ada dependency eksternal.

### 6.1 Tahapan (memetakan 12 langkah diminta)

| # | Tahap | Aksi | Gagal → |
|---|---|---|---|
| 0 | Preflight | Cek `%~dp0`, `runtime/php/php.exe`, `runtime/database/bin/mysqld.exe`, `spark`, `app/`, `.env`, `install.lock` | Stop, pesan |
| 1 | Deteksi instalasi | Baca `version.json`; jika tidak ada, adopsi baseline; baca `VERSION.txt`; pastikan bukan folder sumber developer | Stop |
| 2 | Baca versi | Bandingkan versi terpasang dengan `manifest.version`; tolak downgrade | Stop |
| 3 | Validasi paket | Hash ZIP vs `SHA256SUMS.txt`/manifest; verifikasi `manifest.sig` (Ed25519); validasi skema; cek `protectedPaths`; cek setiap hash payload | Stop, hapus staging |
| 4 | Pastikan berhenti | Panggil `STOP.bat`; verifikasi tidak ada `php.exe`/`mysqld.exe` dari root ini; buat `updates/update.lock` | Stop |
| 5 | Backup database | Nyalakan MySQL bila perlu; `mysqldump --single-transaction --routines --events --triggers --databases` ke `updates/backup-<from>/db-<timestamp>.sql`; verifikasi > 0 byte dan header dump | Stop |
| 6 | Backup source | Snapshot `app/`, `vendor/`, `public/` (tanpa uploads), `spark`, `composer.*`, launcher, `VERSION.txt`, `version.json`, `runtime/php/php.ini` ke `updates/backup-<from>/source/`; tulis `baseline.json` (hash semua file yang akan diganti/dihapus) | Stop |
| 7 | Cek ruang disk | Butuh ≥ `2 × ukuran ZIP + ukuran dump + 10%`; cek juga panjang path & izin tulis | Stop |
| 8 | Pasang file | Ekstrak ke `updates/staging/<versi>/`; validasi ulang hash; terapkan `payload.files` + `payload.remove`; hormati `protectedPaths`; konflik config → simpan `.update-new`, jangan timpa | Rollback source |
| 9 | Migrasi | `php spark migrate --all` (hanya pending); verifikasi `migrate:status` bersih; jangan pernah `migrate:refresh`/`migrate:rollback` otomatis | Rollback source + restore DB |
| 10 | Validasi hasil | `php -l` file kritis; `spark routes`; `migrate:status`; cek tabel inti ada; hitung baris data kunci; jalankan smoke test HTTP `127.0.0.1:8080` (opsional) | Rollback source + restore DB |
| 11 | Perbarui `version.json` | Tulis versi baru, `previousVersion`, `history`, `packageHash`, `updatedAt` | Rollback source |
| 12 | Catat log | Tulis `writable/logs/update-<timestamp>.log` + `updates/history.jsonl`; hapus `update.lock`; tampilkan ringkasan | — |

### 6.2 Aturan eksekusi

- **Tidak ada** `composer install`, `db:seed` produksi, `key:generate`, atau perubahan `.env`.
- **Tidak ada** penulisan ke `public/uploads/`, `writable/`, `backups/`, `runtime/database/data/`.
- Semua perintah PHP memakai binary portable: `"%ROOT%\runtime\php\php.exe" -c "%ROOT%\runtime\php\php.ini" "%ROOT%\spark" ...`.
- Semua perintah MySQL memakai binary portable dan port dari `.env`.
- Jika `STOP.bat` gagal menghentikan proses, update **tidak boleh** dilanjutkan.
- `updates/update.lock` berisi PID, waktu, versi target; lock basi (> 2 jam) boleh dihapus manual dengan konfirmasi.

### 6.3 Struktur folder kerja

```
updates/
├── incoming/                 # ZIP yang diterima
├── staging/                  # hasil ekstrak sementara
├── backup-1.0.0/
│   ├── db-20261201-103000.sql
│   ├── source/               # snapshot file aplikasi
│   └── baseline.json
├── history.jsonl             # log mesin
├── update.lock
└── .htaccess                 # Require all denied
```

`updates/` wajib ditambahkan ke `.gitignore`/`.deployignore` dan tidak boleh ikut paket berikutnya.

---

## 7. Proteksi Data

### 7.1 Matriks "tidak pernah ditimpa"

| Aset | Lokasi | Aturan |
|---|---|---|
| Database sekolah | `runtime/database/data/` + MySQL | Tidak pernah ditulis oleh payload; hanya migrasi terverifikasi |
| Data siswa/guru/nilai/absensi | Tabel DB | Hanya migrasi; tidak ada seeder data pengguna |
| Pengaturan sekolah | Tabel `pengaturan` | Tidak disentuh |
| Uploads | `public/uploads/**` | Dikecualikan total dari payload & penghapusan |
| Encryption key | `.env` `encryption.key` | Tidak pernah diubah/dirotasi |
| Konfigurasi instalasi | `.env` | Tidak pernah ditimpa; hanya boleh *append* kunci baru dengan konfirmasi |
| Identitas administrator | Tabel `users` | Tidak dihapus/diubah oleh update |
| Backup | `backups/`, `writable/backups/` | Tidak dihapus |
| Riwayat update | `updates/history.jsonl` | Append-only |
| Sertifikat MySQL | `runtime/database/data/*.pem` | Ikut data dir; tidak disentuh |

### 7.2 Konflik file konfigurasi

| File | Jika hash = baseline rilis | Jika diubah admin |
|---|---|---|
| `.env` | Tidak pernah diganti | Tidak pernah diganti |
| `runtime/php/php.ini` | Boleh diganti | Simpan sebagai `php.ini.update-new`; pertahankan yang aktif; catat warning |
| `.htaccess` (root/public) | Boleh diganti | Simpan `.update-new`; pertahankan |
| `MULAI.bat` dkk. | Boleh diganti | Simpan `.update-new`; pertahankan; minta admin meninjau |
| `version.json` | Diganti oleh updater | Diperlakukan sebagai milik updater |

### 7.3 Bootstrap v1.0.0

Karena baseline belum punya `version.json`, update pertama:
1. Hitung hash file terkelola dan bandingkan dengan `baseline.json` yang dikirim di paket update.
2. Jika cocok → anggap `1.0.0` dan lanjut.
3. Jika ada perbedaan pada file aplikasi → tampilkan daftar; minta konfirmasi; backup tetap dibuat.
4. Jika `.env`/uploads/data berbeda → **normal**, bukan konflik.

---

## 8. Kebijakan Migrasi Database

### 8.1 Prinsip

- Migrasi dijalankan **berurutan** sesuai nama timestamp CI (`YYYY-MM-DD-HHMMSS_`).
- Status dibaca dari tabel `migrations`; `spark migrate --all` hanya menjalankan yang **pending** → tidak ada eksekusi ganda.
- **Backup wajib** sebelum migrasi; tidak ada pengecualian.
- Tidak ada `migrate:refresh`, `migrate:rollback`, atau `db:seed` otomatis saat update.
- Migrasi baru harus *additive* bila memungkinkan (expand → migrate data → contract pada rilis berikutnya).

### 8.2 Klasifikasi migrasi aktual (audit)

**Berisiko struktural / potensi data-loss bila salah (di `up()`):**

| Migrasi | Operasi di `up()` | Risiko | Strategi |
|---|---|---|---|
| `2026-01-03-000031_Tambah_Jenis_Aktivitas_Siswa` | `modifyColumn` | Perubahan enum/tipe dapat memotong nilai lama | Backup + validasi nilai sebelum/sesudah |
| `2026-01-05-000033_Tambah_Tipe_Soal_Bobot_Dan_Tabel_Soal_Kunci` | `modifyColumn` + `addColumn` + update data | Perubahan enum `jenis` | Backup + cek nilai unik |
| `2026-01-05-000034_Tambah_Tahun_Ajaran_Dan_Materi_Ke_Kuis` | `dropForeignKey` + `modifyColumn` + isi data | FK dilepas sementara; kolom jadi NOT NULL | Backup + pastikan backfill berhasil |
| `2026-01-05-000035_Tambah_Urutan_Opsi_Dan_Penilaian_Ke_Percobaan` | `dropForeignKey` + `modifyColumn` | Perubahan tipe & FK | Backup + validasi |
| `2026-01-05-000036_Ubah_Foreign_Key_Jawaban_Ke_Restrict` | `dropForeignKey` + `addForeignKey` | Gagal jika ada orphan | Backup + cek orphan sebelum update |
| `2026-01-07-000040_Tambah_Data_Pribadi_Dan_Nisn_Opsi_Ke_Siswa` | `modifyColumn` (`nisn`) + `addColumn` | Perubahan panjang/tipe | Backup + cek duplikat/panjang |

> Catatan: `dropTable`/`dropColumn` yang ditemukan berada di `down()` (rollback), bukan `up()`. Meski demikian, `down()` **tidak** dijadikan jalur pemulihan utama karena DDL MySQL tidak transaksional dan `down()` dapat menghapus data.

### 8.3 Aturan migrasi untuk rilis update

1. Setiap migrasi baru wajib punya `down()` yang aman atau `down()` yang secara eksplisit menolak (mis. `throw`).
2. Migrasi destruktif (`dropColumn`, `dropTable`, `modifyColumn` yang menyempitkan) wajib ditandai `"destructive": true` di manifest.
3. Migrasi destruktif tidak boleh digabung dengan rilis fitur biasa; gunakan dua fase:
   - Fase A: tambah kolom baru, isi data, aplikasi menulis ke keduanya.
   - Fase B (rilis berikutnya): hapus kolom lama setelah verifikasi.
4. Migrasi data besar harus *chunked* dan idempoten.
5. Tidak boleh mengubah nama migrasi yang sudah dirilis (merusak urutan/status).
6. `schemaVersion` di `version.json` dinaikkan setiap ada migrasi baru.

### 8.4 Seed policy

- `ProduksiSeeder`, `DemoSeeder`, `DemoAdminSeeder`, `GuruSiswaSeeder`, `ImportSeeder` **tidak boleh** dijalankan saat update.
- Hanya `seeds[]` eksplisit di manifest untuk tabel lookup (mis. `kategori_kelayakan`) dengan pola *insert if not exists*.
- Seeder tidak boleh menghapus/menimpa baris pengguna.

---

## 9. Rollback & Pemulihan

### 9.1 Dua sumbu pemulihan

| Sumbu | Yang dipulihkan | Kapan |
|---|---|---|
| **Source rollback** | `app/`, `vendor/`, `public/` (tanpa uploads), `spark`, launcher, `VERSION.txt`, `version.json` | Gagal sebelum/sesudah migrasi tanpa perubahan skema, atau migrasi belum dijalankan |
| **Database restore** | Database dari dump pra-update | Migrasi gagal/parsial, data tidak konsisten, atau source rollback tidak kompatibel dengan skema baru |

### 9.2 Matriks keputusan

| Kondisi gagal | Source rollback | DB restore | Catatan |
|---|---|---|---|
| Validasi paket gagal | Tidak perlu | Tidak perlu | Belum ada perubahan |
| Backup DB gagal | Tidak perlu | Tidak perlu | Update dibatalkan |
| Gagal menyalin file (tahap 8) | **Ya** | Tidak | Belum ada migrasi |
| Migrasi gagal sebelum DDL pertama | **Ya** | Tidak | Skema belum berubah |
| Migrasi gagal di tengah DDL | **Ya** | **Ya** | DDL MySQL tidak transaksional |
| Migrasi sukses, validasi aplikasi gagal | **Ya** | **Ya** | Kembali ke pasangan versi+skema lama |
| Aplikasi tidak mau start setelah update | **Ya** | **Ya** | Urutan: stop → restore DB → rollback source → start |
| Database korup | **Ya** | **Ya** | Restore dump; jika dump gagal, gunakan snapshot data dir (jika ada) |
| Disk penuh saat menyalin | **Ya** | Tidak | Hapus staging lebih dulu |

### 9.3 Prosedur ringkas

**Source rollback:**
1. `STOP.bat`.
2. Hapus/rename file yang ditambahkan update (berdasarkan `manifest.payload.files` mode `add`).
3. Salin balik dari `updates/backup-<from>/source/`.
4. Kembalikan `version.json` dan `VERSION.txt` lama.
5. Jalankan `php -l` + `spark routes`; start `MULAI.bat`; verifikasi HTTP 200.

**Database restore:**
1. `STOP.bat` (aplikasi berhenti; MySQL boleh tetap jalan).
2. `mysql.exe --default-character-set=utf8mb4 -u root -h 127.0.0.1 -P 3399 < dump.sql`.
3. Verifikasi jumlah baris tabel kunci vs `baseline.json`.
4. Rollback source ke versi yang cocok.
5. Start + smoke test.

**Full restore (worst case):** gunakan full installer versi lama + `RESTORE.bat` dengan dump pra-update. Ini bukan rollback otomatis; merupakan prosedur manual terdokumentasi.

### 9.4 Yang tidak boleh dilakukan saat rollback

- Tidak menjalankan `spark migrate:rollback` sebagai satu-satunya pemulihan.
- Tidak menghapus `public/uploads/`, `.env`, `install.lock`, atau `encryption.key`.
- Tidak menimpa database dengan data dari paket update.
- Tidak menghapus backup sebelum update dinyatakan stabil minimal 7 hari.

---

## 10. Non-Goals & Asumsi

**Non-goals:**
- Update otomatis dari internet.
- Multi-tenant / update terpusat banyak sekolah sekaligus.
- Migrasi database dua arah tanpa backup.
- Hot-swap saat aplikasi berjalan.
- Code signing Authenticode untuk `.exe`/`.bat` (bisa ditambah nanti).

**Asumsi:**
- Komputer sekolah Windows 10/11 64-bit, folder instalasi lokal (bukan OneDrive/Dropbox saat aktif).
- Administrator sekolah dapat menjalankan `.bat` dan memahami konfirmasi.
- Paket update dibawa via media fisik (USB) dan diverifikasi manual.
- Tidak ada Composer/Node.js/PHP global di komputer sekolah.
- Port 8080/3399 tidak berubah antar versi; jika berubah, itu perubahan konfigurasi terpisah.

---

## 11. Kriteria Keberhasilan (desain → implementasi)

| # | Kriteria | Cara membuktikan |
|---|---|---|
| K1 | Sekolah dapat update tanpa instalasi ulang | Uji 1.0.0 → 1.0.1 di komputer bersih |
| K2 | Database, siswa, guru, nilai, absensi, pengaturan utuh | Bandingkan jumlah & checksum baris sebelum/sesudah |
| K3 | Uploads (logo/foto/lampiran) utuh | Hash file `public/uploads/**` sebelum/sesudah |
| K4 | `.env` dan `encryption.key` tidak berubah | Hash `.env` sama |
| K5 | Administrator tetap bisa login | Uji login akun lama |
| K6 | Migrasi tidak berjalan dua kali | `migrate:status` bersih; tidak ada duplikasi |
| K7 | Rollback berhasil saat update gagal | Simulasi kegagalan tahap 8/9/10 |
| K8 | Paket palsu/rusak ditolak | Uji hash/signature/path traversal |
| K9 | Offline penuh | Putus internet; update tetap berjalan |
| K10 | Tidak ada `git push`/perubahan tak terkendali | Audit git status |

---

## 12. Ringkasan Keputusan

1. Update memakai ZIP terpisah + `manifest.json` + `SHA256SUMS.txt` + `manifest.sig`.
2. `public/uploads/`, `.env`, `runtime/database/data/`, `writable/`, `backups/`, `install.lock` adalah **protected paths** yang tidak pernah ditulis payload.
3. `version.json` menjadi sumber versi; `install.lock` tetap dipertahankan.
4. Migrasi hanya via `php spark migrate --all` setelah backup; tanpa seeder produksi.
5. Rollback = kombinasi snapshot source + restore dump DB; `migrate:rollback` bukan jalur utama.
6. Verifikasi memakai SHA-256 + Ed25519 (sodium) dan validasi path ketat.
7. Semua langkah gagal harus berhenti aman, bukan melanjutkan.

**Status: DESAIN SELESAI — IMPLEMENTASI BELUM DIMULAI.**
