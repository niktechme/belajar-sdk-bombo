# Audit Portabilitas — E-Belajar SDK Bombo

Dokumen hasil audit repository sebelum pembangunan aplikasi portable
(Phase 1 dari rencana *Transform E-Belajar SDK Bombo Menjadi Aplikasi Portable
Windows*).

---

## 1. Kondisi Repository Saat Ini

- Framework utama: **CodeIgniter 4** (`codeigniter4/framework`).
- Aplikasi: E-Belajar SDK Bombo (SD Katolik Bombo, Skripsi R&D Model ADDIE).
- Target distribusi: **Portable ZIP** untuk Windows 10/11 x64.
- Mode runtime: Production-ready.

### 1.1 Kondisi Git saat audit

- Branch: `main`.
- HEAD saat audit: `b7ea4a4 fix(siswa): perbaikan pemutar video YouTube (referrer policy, helper embed, validasi ID, penanganan offline)`.
- Working tree bersih.

---

## 2. Versi Dependency

### 2.1 Composer (`composer.json`)

| Package | Versi | Keterangan |
|---|---|---|
| `php` | `^8.2` | Runtime PHP minimum. |
| `codeigniter4/framework` | `^4.7` → terpasang **v4.7.6** | Framework. |
| `dompdf/dompdf` | `^3.1` → terpasang **v3.1.6** | Export PDF (ekspor laporan/efektivitas). |
| `ezyang/htmlpurifier` | `^4.19` → terpasang **v4.19.1** | Sanitasi HTML materi. |
| `phpoffice/phpspreadsheet` | `^5.11` → terpasang **v5.11.0** | Export Excel + import XLSX. |

### 2.2 Dev Dependency

| Package | Versi |
|---|---|
| `fakerphp/faker` | `^1.9` |
| `mikey179/vfsstream` | `^1.6` |
| `phpunit/phpunit` | `^10.5.16` |

### 2.3 Runtime PHP terpasang di lingkungan audit

- **PHP 8.4.25** (NTS Visual C++ 2022 x64) — `Zend Engine v4.4.25`.
- Cocok dengan `php: ^8.2`.

### 2.4 Persyaratan ekstensi PHP yang relevan

Dari `vendor/codeigniter4/framework/composer.json`:

- Wajib framework: `ext-intl`, `ext-mbstring`, `laminas/laminas-escaper`, `psr/log`.
- Untuk fitur aplikasi:
  - `ext-curl` (jika memakai `CURLRequest` — kebutuhan aplikasi belum tervalidasi lebih lanjut).
  - `ext-dom`, `ext-libxml`, `ext-simplexml` (untuk `TestResponse`, Dompdf).
  - `ext-gd` atau `ext-imagick` (Image library CI).
  - `ext-fileinfo`, `ext-zip` (file info, PhpSpreadsheet memakai ZipArchive).
  - `ext-mysqli`, `ext-pdo_mysql` (database MySQL).
  - `ext-openssl` (Encryption CI).
  - `ext-mbstring`, `ext-intl` (sudah wajib framework).
  - `ext-tokenizer`, `ext-xml`, `ext-json` (umum untuk berbagai komponen).

Pemeriksaan akhir harus memvalidasi kebutuhan aktual di runtime portable, bukan sekadar daftar bawaan.

---

## 3. Kondisi Database

- Driver: **MySQLi**.
- Database default: `ebelajar_sdk_bombo`.
- Host: `127.0.0.1`.
- Port: `3306`.
- Charset: `utf8mb4`.
- Collation: `utf8mb4_general_ci`.
- User: `dbuser` / `dbuser`.
- Group pengujian: `tests` → `ebelajar_sdk_bombo_test`.

### 3.1 Migrasi

- Total migrasi: **41 file** di `app/Database/Migrations`.
- Rentang penomoran: `2026-01-01-000001` … `2026-01-07-000040`.

Kelompok tabel yang dibuat:

- `users`, `tahun_ajaran`, `pengaturan`, `kelas`, `mata_pelajaran`, `guru`, `siswa`, `pengampu`, `materi`, `materi_lampiran`, `soal`, `soal_opsi`, `kuis`, `kuis_soal`, `percobaan`, `percobaan_jawaban`, `aktivitas_siswa`, `mapel_kktp`, `kategori_kelayakan`, `angket`, `angket_aspek`, `angket_item`, `angket_responden`, `angket_jawaban`, `db_backup`.

### 3.2 Migrasi tambahan

- `2026-01-02-000026_Add_Must_Change_Password_To_Users_Table.php`
- `2026-01-03-000027_Add_Is_Demo_To_Tables.php`
- `2026-01-03-000028_Add_Nuptk_To_Guru_Table.php`
- `2026-01-03-000029_Add_Wajib_Ganti_Sandi_To_Pengaturan_Table.php`
- `2026-01-03-000030_Add_Urutan_Ke_Tabel_Materi.php`
- `2026-01-03-000031_Tambah_Jenis_Aktivitas_Siswa.php`
- `2026-01-04-000032_Add_Uniq_Tahun_Semester_Ke_Tahun_Ajaran.php`
- `2026-01-05-000033_Tambah_Tipe_Soal_Bobot_Dan_Tabel_Soal_Kunci.php`
- `2026-01-05-000034_Tambah_Tahun_Ajaran_Dan_Materi_Ke_Kuis.php`
- `2026-01-05-000035_Tambah_Urutan_Opsi_Dan_Penilaian_Ke_Percobaan.php`
- `2026-01-05-000036_Ubah_Foreign_Key_Jawaban_Ke_Restrict.php`
- `2026-01-07-000037_Pastikan_Indeks_Urutan_Materi.php`
- `2026-01-07-000038_Tambah_Wali_Kelas_Ruangan_Kurikulum_Ke_Kelas.php`
- `2026-01-07-000039_Tambah_Jabatan_Dan_Unik_Nuptk_Ke_Guru.php`
- `2026-01-07-000040_Tambah_Data_Pribadi_Dan_Nisn_Opsi_Ke_Siswa.php`

### 3.3 Inkompatibilitas Database

- Tipe data yang muncul: `TINYINT`, `LONGTEXT` — semuanya standar MySQL/MariaDB.
- Tidak ada kolom `JSON`/`JSONB`/`LONGTEXT`-khusus MySQL 5.7+ yang berisiko.
- Tidak ada stored procedure, trigger, event, atau query MySQL sangat version-specific yang ditemukan pada audit cepat.
- **Catatan:** verifikasi penuh terhadap semua query di service/model masih disarankan sebelum final.

---

## 4. Kondisi Aplikasi dan Runtime Kebutuhan

### 4.1 Session, Cookie, Encryption

- Session driver: `CodeIgniter\Session\Handlers\FileHandler`.
- Session save path: `writable/session`.
- Cookie: `HttpOnly`, `SameSite=Lax`, secure `false` (sesuai kondisi HTTP lokal).
- Encryption: driver OpenSSL, cipher AES-256-CTR, key dari env.
- **Temuan penting:** `encryption.key` pada `.env` masih **kosong** (`encryption.key =`). Portable installer harus menjalankan `php spark key:generate` dan menyimpan hasilnya per instalasi.

### 4.2 Cache

- Handler default: `file` (`writable/cache`).

### 4.3 Email

- Konfigurasi `app/Config/Email.php` ada, tetapi **tidak ada penulisan kode aplikasi** yang memanggil `Email::send` / mailer pada audit ini.
- Email tidak wajib untuk mode offline/portable.

### 4.4 Upload

- Folder unggahan: `writable/uploads` (hanya `index.html` sekarang).
- Service: `App\Services\UnggahService`.

### 4.5 Export / Import

- Export: `App\Services\EksporService` memakai **Dompdf v3.1** (PDF) dan **PhpSpreadsheet v5.11** (XLSX).
- Import: `App\Services\ImporExcelService` memakai **PhpSpreadsheet** (`Xlsx` reader).
- Sanitasi: `App\Services\SanitasiHtmlService` memakai **HTMLPurifier**.

---

## 5. Potensi Incompatibility dan Risiko

1. **PHP 8.4 + CodeIgniter 4.7** — kompatibel (CI 4.7 mendukung PHP 8.2–8.4).
2. **Dompdf v3.1** — memerlukan PHP >= 8.1, memakai beberapa ekstensi (mbstring, tokenizer, etc.).
3. **PhpSpreadsheet v5** — memerlukan ekstensi yang disyaratkan serta `phpoffice` ecosystem.
4. **MariaDB portable** — sebaiknya kompatibel; tetap perlu verifikasi pada query sebenarnya.
5. **Database user** — saat ini `.env` memakai `dbuser`/`dbuser`; installer harus membuat user khusus dengan hak minimal dan database terpisah.
6. **Encryption key kosong** — installer harus menghasilkan key baru per instalasi.
7. **Folder `writable/`** — berisi artefak pengujian (session, debugbar, log) yang tidak boleh ikut paket produksi.
8. **Folder `storage/`** — tidak ada di root proyek (penggunaan `writable/` CI4).

---

## 6. Risiko Keamanan

- `.env` berisi kredensial database lokal (bisa dihapus sebelum distribusi).
- `encryption.key` kosong.
- Wajib memastikan:
  - Database hanya listen `127.0.0.1`.
  - Web server hanya listen `127.0.0.1` (atau port aplikasi) untuk mode default.
  - Folder database / writable tidak dapat diakses web.
  - Error detail dikunci pada distribusi.
  - Endpoint installer ditutup setelah instalasi.

---

## 7. Rekomendasi Arsitektur

- Portable runtime:
  - `runtime/php/` — PHP portable Windows x64 + ekstensi wajib + DLL.
  - `runtime/database/` — binary database portable + data directory internal.
- Web server: PHP built-in (`php spark serve --host 127.0.0.1`) atau server lokal.
- Struktur root: aplikasi CI4 + `public/` sebagai document root.
- Database: MariaDB/MySQL portable, localhost only, user aplikasi khusus.
- Auto installer: database, migration, seeder, encryption key, konfigurasi.
- Launcher: `MULAI.bat`, `STOP.bat`, `BACKUP.bat`, `RESTORE.bat`.
- Build: ZIP distribusi Windows x64.

---

## 8. Rencana Implementasi Bertahap

1. **Phase 2** — Portable runtime (PHP + ekstensi + DLL; MariaDB/MySQL portable).
2. **Phase 3** — Struktur paket portable.
3. **Phase 4** — Auto installer.
4. **Phase 5** — Auto seeder akademik.
5. **Phase 6** — First-run wizard.
6. **Phase 7** — Import data guru/siswa.
7. **Phase 8** — Launcher Windows.
8. **Phase 9** — Backup & restore.
9. **Phase 10** — Update & migrasi.
10. **Phase 11** — Keamanan.
11. **Phase 12** — Build distribusi ZIP.
12. **Phase 13** — Pengujian wajib di Windows bersih.
13. **Phase 14** — Dokumentasi.

---

## 9. Kesimpulan Phase 1

- Dependency utama sudah jelas: CI 4.7.6, PHP ^8.2, Dompdf 3.1, HTMLPurifier 4.19, PhpSpreadsheet 5.11.
- Tidak ada indikasi breaking change besar terhadap arsitektur portable.
- Langkah berikutnya: **Phase 2 — Portable Runtime** setelah audit ini disetujui.
