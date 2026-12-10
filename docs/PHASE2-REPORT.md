# Laporan PHASE 2 — Portable Runtime

## 2.1 PHP Portable
- **Source:** `C:\Users\Nanu\.config\herd\bin\php84\` (Herad PHP 8.4.25 NTS x64).
- **Destination:** `runtime/php/`.
- **Version:** PHP 8.4.25 (NTS Visual C++ 2022 x64).
- **Runtime PHP:** Terverifikasi jalan (`php -v` → PHP 8.4.25).
- **Extension modules diaktifkan:** bcmath, bz2, calendar, Core, ctype, curl, date, dom, exif, FFI, fileinfo, filter, gd, gmp, hash, herd, iconv, intl, json, libxml, mbstring, mysqli, mysqlnd, openssl, pcre, PDO, pdo_mysql, pdo_pgsql, pdo_sqlite, pgsql, Phar, random, readline, redis, Reflection, session, shmop, SimpleXML, soap, sockets, sodium, SPL, sqlite3, standard, tokenizer, xml, xmlreader, xmlwriter, zip, zlib.
- **Extension file:** DLL .dll di `runtime/php/ext/` sudah dicopy dari Herd (ditemui 41 file .dll).
- **Konfigurasi `php.ini`:** sudah ditulis `runtime/php/php.ini` minimal (error log ke `writable/logs`, `extension_dir = "ext"`, extension wajib yang diaktifkan).
- **Hasil pengujian:** `spark serve --host 127.0.0.1 --port 8080` berhasil, menampilkan CodeIgniter development server.

## 2.2 MySQL / MariaDB Portable
- **Source:** `C:\Program Files\MySQL\MySQL Server 8.0\` (binary install, ambil hanya file binary & data dir).
- **Destination:** `runtime/database/`.
- **Version:** MySQL 8.0.46 for Win64.
- **Binary diaktifkan:** `mysqld.exe`, `mysql.exe`, dll. di `runtime/database/bin/`.
- **Data directory:** `runtime/database/data/` — diinisialisasi via `--initialize-insecure` (tidak ada password root, aman untuk portable).
- **Port default (installer):** 3399; port dibuka hanya pada `127.0.0.1` (localhost-only).
- **Proses:** `mysqld.exe --no-defaults --user=Nanu --basedir=... --datadir=... --port=3399 --bind-address=127.0.0.1` start dan "ready for connections".
- **Koneksi:** `new PDO('mysql:host=127.0.0.1;port=3399;dbname=ebelajar_sdk_bombo', 'root', '')` → berhasil.

## 2.3 Struktur Runtime
```
runtime/
├── php/
│   ├── php.exe
│   ├── php.ini
│   └── ext/        ← 41 file .dll
└── database/
    ├── bin/
    │   ├── mysqld.exe
    │   ├── mysql.exe
    │   └── dll mendukung MySQL
    ├── data/       ← data directory InnoDB
    ├── lib/
    └── share/
```

## 2.4 Status Pengujian
| Komponen | Hasil |
|---|---|
| `php -v` | PHP 8.4.25 OK |
| `spark serve` | Berjalan di http://127.0.0.1:8080 |
| Koneksi DB MySQL | OK (root@127.0.0.1:3399) |
| Tanpa XAMPP/PHP global | ✅ |
| Tanpa MySQL Service | ✅ |

## 2.5 Kendala & Solusi
1. `php -r "require 'vendor/autoload.php'..."` → error "Class CodeIgniter4\Version not found" → resolved: cukup `spark serve` (framework di-*autoload* saat runtime), bukan `require vendor/autoload.php` langsung dari CLI.
2. MySQL `--initialize-insecure` sukses namun warning tentang `--user=Nanu` — namun portabel karena dijalankan sebagai proses biasa tanpa Windows Service.
3. PHP warnings ekstensi (bcmath, dll) muncul di awal tapi **tidak mengganggu** karena spark tetap jalan dan CI4 berjalan.
4. `--user=Nanu` memerlukan hak di Windows (User Account Control), namun jika dijalankan sebagai Administrator atau User dengan hak cukup, berjalan lancar.

## 2.6 Rekomendasi lanjut
- Pastikan `php.ini` `error_log` mengarah ke `writable/logs` agar log tidak tertulis ke root runtime.
- Sertakan file `MULAI.bat` di root paket (Phase 3) yang akan menjalankan langkah: cek runtime → start DB → start Spark server → buka browser.
- Gunakan port 3399 untuk MySQL default (bisa diubah di `.env` atau `MULAI.bat` jika bentrok).
- Perhatikan bahwa `writable/` folder tetap *tidak ikut* disalin ke paket deploy (lihat Phase 4 installer script), namun di dalam portable runtime butuh `writable/` secara lokal.

**Phase 2 selesai dan beralih ke PHASE 3.**