# Panduan Persiapan Produksi

Dokumen ini merangkum langkah Kelompok B (B1–B13) untuk E-Belajar SDK
Bombo. Nilai yang belum diketahui (domain, jenis server, dan lokasi
cadangan) ditandai `<...>` dan harus diisi sebelum go-live.

## Ringkasan

| Kode | Topik | Status |
|---|---|---|
| B1 | Environment produksi | Templat `.env.example` |
| B2 | HTTPS, `baseURL`, CSP report-only | Templat + konfigurasi CSP |
| B3 | Document root dan `.htaccess` akar | Berkas dibuat |
| B4 | Cadangan di luar document root | Menunggu persetujuan lokasi |
| B5 | User MySQL hak minimal | Contoh SQL di dokumen ini |
| B6 | Kunci enkripsi | Langkah `key:generate` |
| B7 | Contoh env tanpa rahasia | `.env.example` dan `env` |
| B8 | Cookie dan sesi | Templat `.env.example` |
| B9 | Halaman error Indonesia | 400, 404, 500 |
| B10 | robots.txt dan `noindex` | Selesai |
| B11 | Rotasi log dan debugbar | Perintah `log:bersihkan` |
| B12 | Pengecualian deploy dan `--no-dev` | `.deployignore` + skrip paket |
| B13 | Unggahan dan `nosniff` | Apache + contoh Nginx |

## B1. Environment produksi

1. Salin `.env.example` menjadi `.env` di server.
2. Isi seluruh placeholder.
3. Pastikan:

```dotenv
CI_ENVIRONMENT = production
CI_DEBUG = false
```

`app/Config/Boot/production.php` sudah menetapkan `display_errors=0` dan
`CI_DEBUG=false`, sehingga halaman galat rinci dan debugbar tidak tampil.

Periksa setelah deploy:

```bash
php spark env
```

## B2. HTTPS, baseURL, dan CSP

HTTPS **sangat disarankan** untuk produksi, tetapi aplikasi tetap dapat
dipakai tanpa HTTPS selama `forceGlobalSecureRequests` dan `cookie.secure`
keduanya `false`.

### Bila HTTPS sudah aktif

```dotenv
app.baseURL = 'https://<domain-sekolah>/'
app.indexPage = ''
app.forceGlobalSecureRequests = true
app.CSPEnabled = true

cookie.secure = true
```

### Bila HTTPS belum aktif

```dotenv
app.baseURL = 'http://<alamat-server>/'
app.forceGlobalSecureRequests = false
cookie.secure = false
```

> **Peringatan:** jangan set `cookie.secure = true` atau
> `forceGlobalSecureRequests = true` selama HTTPS belum berjalan. Cookie
> `Secure` tidak dikirim melalui HTTP, sehingga sesi hilang setelah
> formulir login dikirim dan pengguna **tidak dapat masuk**. Setelah HTTPS
> aktif dan diuji, ubah kedua nilai tersebut bersamaan.

CSP berjalan dalam mode **report-only**
(`app/Config/ContentSecurityPolicy.php`, `$reportOnly = true`). Pelanggaran
dicatat di konsol peramban tanpa memblokir aset. Setelah seluruh sumber
daya dipetakan dan laporan bersih, nilai tersebut dapat diubah menjadi
`false`.

Apache (contoh redirect HTTPS):

```apache
<VirtualHost *:80>
    ServerName <domain-sekolah>
    Redirect permanent / https://<domain-sekolah>/
</VirtualHost>

<VirtualHost *:443>
    ServerName <domain-sekolah>
    DocumentRoot "/var/www/ebelajar/public"

    SSLEngine on
    SSLCertificateFile      /etc/letsencrypt/live/<domain>/fullchain.pem
    SSLCertificateKeyFile   /etc/letsencrypt/live/<domain>/privkey.pem

    <Directory "/var/www/ebelajar/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

## B3. Document root

Arahkan document root ke folder `public/`, bukan ke akar proyek. Dengan
demikian `.env`, `app/`, `vendor/`, `tests/`, `backups/`, dan `writable/`
tidak dapat diakses melalui web.

Bila hosting tidak mengizinkan perubahan document root, berkas `.htaccess`
di akar proyek menolak berkas dan folder sensitif. Ini hanya lapisan
kedua; mengubah document root tetap wajib.

Contoh Nginx:

```nginx
server {
    listen 443 ssl;
    server_name <domain-sekolah>;
    root /var/www/ebelajar/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
```

## B4. Cadangan

### Development

Dump pengembangan `ebelajar_sdk_bombo_20261112_231820.sql` **tidak**
disimpan di dalam repositori. Berkas tersebut dipindahkan ke:

```text
D:\JOKS\AR\cadangan-ebelajar-sdk-bombo\
```

Lokasi itu hanya untuk development. Jangan menyalin dump development ke
basis data atau folder produksi.

### Produksi

Cadangan produksi disimpan **di luar document root**. Ada dua skrip:

| Skrip | Sistem | Status pengujian |
|---|---|---|
| `tools/backup-produksi.sh` | Linux/macOS (cron) | **Belum diuji** pada mesin ini |
| `tools/backup-produksi.ps1` | Windows/XAMPP (Penjadwal Tugas) | **Diuji** pada basis data uji |

Aturan yang dipakai kedua skrip:

1. Dijalankan **harian pukul 02.00**.
2. **Retensi 14 hari**. Berkas yang lebih lama dihapus **oleh skrip saat
   eksekusi berikutnya**, bukan oleh sistem secara otomatis.
3. Hasil dump dikompresi menjadi `.sql.gz`.
4. Folder cadangan berada **di luar** folder aplikasi/document root dan
   tidak dapat diakses melalui web.
5. Pemulihan selalu diuji ke basis data uji, bukan basis data aplikasi.

#### Hak user MySQL untuk cadangan

User cadangan tidak boleh memakai `root`. Berikan hak minimum berikut:

```sql
CREATE USER 'ebelajar_backup'@'localhost' IDENTIFIED BY '<sandi_kuat_backup>';
GRANT SELECT, LOCK TABLES, SHOW VIEW, TRIGGER, EVENT
  ON ebelajar_sdk_bombo.* TO 'ebelajar_backup'@'localhost';
FLUSH PRIVILEGES;
```

`mysqldump` **wajib** dijalankan dengan `--no-tablespaces`. Tanpa opsi itu,
MySQL 8 dapat meminta hak `PROCESS` dan gagal dengan pesan
`Access denied ... PROCESS`. Kedua skrip sudah memakai opsi tersebut.

#### Windows/XAMPP: `tools/backup-produksi.ps1`

Jalankan manual (kredensial dibaca dari `.env` bila parameter tidak diisi):

```powershell
powershell -ExecutionPolicy Bypass -File tools\backup-produksi.ps1 `
  -NamaDatabase ebelajar_sdk_bombo `
  -User ebelajar_backup `
  -Sandi '<sandi_kuat_backup>' `
  -FolderCadangan D:\cadangan-ebelajar-sdk-bombo `
  -RetensiHari 14
```

Daftarkan tugas harian 02.00 (jalankan Command Prompt sebagai Administrator):

```bat
schtasks /Create /TN "Cadangan E-Belajar SDK Bombo" ^
  /TR "powershell -NoProfile -ExecutionPolicy Bypass -File D:\deploy\ebelajar\tools\backup-produksi.ps1" ^
  /SC DAILY /ST 02:00 /RU SYSTEM /RL HIGHEST /F
```

Sesuaikan path proyek dan akun `/RU` dengan akun layanan server. Periksa
tugas dengan:

```bat
schtasks /Query /TN "Cadangan E-Belajar SDK Bombo" /V /FO LIST
```

`-FolderCadangan` **wajib** berada di luar folder proyek. Skrip menolak
folder yang berada di dalam akar proyek.

Bukti pengujian pada mesin ini (basis data uji, bukan basis data aplikasi):

```text
Perintah : tools\backup-produksi.ps1 -NamaDatabase ebelajar_sdk_bombo_test
           -User dbuser -Sandi dbuser -FolderCadangan <folder-di-luar-proyek>
Hasil    : ebelajar_ebelajar_sdk_bombo_test_20261118_105759.sql.gz
Ukuran   : 12.385 byte
Pulih ke : ebelajar_sdk_bombo_restore_test
Tabel    : 27 tabel (sama dengan sumber)
```

#### Linux/macOS: `tools/backup-produksi.sh`

Pemasangan skrip (sekali):

```bash
install -m 700 tools/backup-produksi.sh /usr/local/sbin/backup-ebelajar.sh
install -d -m 700 -o root -g root /var/backups/ebelajar-sdk-bombo
```

Contoh cron:

```cron
0 2 * * * /usr/bin/env bash /usr/local/sbin/backup-ebelajar.sh >> /var/log/ebelajar-backup.log 2>&1
```

Jalankan dengan variabel lingkungan berikut (jangan menaruh sandi pada
baris perintah):

```bash
DB_NAME=ebelajar_sdk_bombo \
DB_USER=ebelajar_backup \
DB_PASS='<sandi_kuat_backup>' \
BACKUP_DIR=/var/backups/ebelajar-sdk-bombo \
RETENSI_HARI=14 \
/usr/local/sbin/backup-ebelajar.sh
```

> Skrip `.sh` **belum diuji** pada mesin Windows ini. Uji pada server
> Linux sebelum dipakai, lalu catat hasilnya di `CHECKLIST_DEPLOY.md`.

### Enkripsi dan penyimpanan kunci

Aktifkan enkripsi dengan menambahkan `GPG_RECIPIENT` (ID kunci publik)
pada skrip `.sh`:

```bash
GPG_RECIPIENT='<id-kunci-publik>' ... /usr/local/sbin/backup-ebelajar.sh
```

- Kunci **publik** boleh berada di server untuk enkripsi.
- Kunci **privat** dan passphrase-nya disimpan **di luar server**, misalnya
  pada pengelola kata sandi organisasi atau media penyimpanan terenkripsi
  yang terkunci. Jangan menyimpannya di `/var/backups`, folder aplikasi,
  atau mesin yang sama.
- Bila kunci privat hilang, cadangan terenkripsi **tidak dapat dipulihkan**.
  Buat salinan kunci privat di dua lokasi aman dan uji dekripsi secara
  berkala.
- Skrip `.ps1` belum menyediakan enkripsi GPG. Untuk Windows, lindungi
  folder cadangan dengan izin NTFS dan/atau enkripsi BitLocker.

### Langkah pemulihan

Linux/macOS:

```bash
# Cadangan tidak terenkripsi
gunzip -c /var/backups/ebelajar-sdk-bombo/ebelajar_YYYYMMDD_HHMMSS.sql.gz \
  | mysql -u <user_migrasi> -p <nama_database_uji>

# Cadangan terenkripsi
gpg --decrypt /var/backups/ebelajar-sdk-bombo/ebelajar_YYYYMMDD_HHMMSS.sql.gz.gpg \
  | gunzip \
  | mysql -u <user_migrasi> -p <nama_database_uji>
```

Windows (Git Bash menyediakan `gzip`):

```bash
gzip -dc D:/cadangan-ebelajar-sdk-bombo/ebelajar_YYYYMMDD_HHMMSS.sql.gz \
  | "/c/Program Files/MySQL/MySQL Server 8.0/bin/mysql.exe" \
      -h 127.0.0.1 -u <user_migrasi> -p <nama_database_uji>
```

Bila `gzip` tidak tersedia, gunakan 7-Zip:

```bat
7z x D:\cadangan-ebelajar-sdk-bombo\ebelajar_YYYYMMDD_HHMMSS.sql.gz -so ^
  | "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" ^
      -h 127.0.0.1 -u <user_migrasi> -p <nama_database_uji>
```

Setelah pemulihan, periksa jumlah tabel dan jalankan aplikasi pada
lingkungan uji sebelum menyentuh basis data produksi. Jangan memulihkan
langsung ke basis data aplikasi yang sedang dipakai tanpa persetujuan.

## B5. Dua user MySQL: aplikasi dan migrasi

Produksi memakai **dua user MySQL terpisah**. Jangan memakai `root` dan
jangan memberi hak DDL kepada user yang dipakai web server.

| User | Hak | Dipakai oleh | Kapan |
|---|---|---|---|
| `ebelajar_app` | `SELECT`, `INSERT`, `UPDATE`, `DELETE` | Aplikasi web (`.env`) | Selalu |
| `ebelajar_migrate` | DML + `CREATE`, `ALTER`, `INDEX`, `DROP`, `REFERENCES` | `php spark migrate` | Hanya saat deploy/migrasi |

```sql
CREATE DATABASE IF NOT EXISTS ebelajar_sdk_bombo
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

-- 1. User aplikasi: hanya DML. Tidak boleh mengubah struktur tabel.
CREATE USER 'ebelajar_app'@'localhost' IDENTIFIED BY '<sandi_kuat_app>';
GRANT SELECT, INSERT, UPDATE, DELETE
  ON ebelajar_sdk_bombo.* TO 'ebelajar_app'@'localhost';

-- 2. User migrasi: DDL, hanya untuk php spark migrate.
CREATE USER 'ebelajar_migrate'@'localhost' IDENTIFIED BY '<sandi_kuat_migrasi>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
  ON ebelajar_sdk_bombo.* TO 'ebelajar_migrate'@'localhost';

FLUSH PRIVILEGES;
```

### Urutan migrasi

1. Cadangkan `.env` produksi yang memakai `ebelajar_app`:

   ```powershell
   Copy-Item .env .env.sebelum-migrasi
   ```

2. Ubah sementara kredensial `.env` menjadi `ebelajar_migrate`:

   ```dotenv
   database.default.username = ebelajar_migrate
   database.default.password = <sandi_kuat_migrasi>
   ```

   Jangan menambahkan `database.defaultGroup = tests` di produksi.

3. Jalankan migrasi:

   ```powershell
   php spark migrate --all
   ```

4. Kembalikan `.env` persis seperti semula, lalu periksa hash-nya:

   ```powershell
   Move-Item -Force .env.sebelum-migrasi .env
   Get-FileHash .env -Algorithm SHA256
   ```

5. Kunci akun migrasi agar tidak dapat dipakai login sehari-hari:

   ```sql
   ALTER USER 'ebelajar_migrate'@'localhost' ACCOUNT LOCK;
   ```

6. Buka kunci hanya selama migrasi berikutnya:

   ```sql
   ALTER USER 'ebelajar_migrate'@'localhost' ACCOUNT UNLOCK;
   ```

> **Penting — cara `env VAR=...` TIDAK terbukti.** Perintah
> `env 'database.default.username=ebelajar_migrate' php spark migrate`
> **tidak** mengubah koneksi pada pengujian Windows/PHP 8.4. CodeIgniter
> memuat ulang `.env` melalui DotEnv, sedangkan PHP tidak memasukkan nama
> environment variable bertitik (`database.default.username`) ke `$_ENV`.
> Akibatnya nilai `.env` tetap menang. Jangan memakai cara itu. Cara yang
> terbukti adalah mengubah `.env` sementara seperti langkah 1–4 di atas.
> Uji otomatisnya: `php tests/uji-override-migrasi.php` (mengubah `.env`
> sementara, menjalankan migrasi pada basis data uji, lalu memulihkan
> `.env` dan memeriksa hash SHA-256).

Langkah `.env` sementara di atas diuji pada Windows/PHP 8.4 dengan basis
data uji. Pada server Linux, langkahnya sama, tetapi **uji ulang** sebelum
dipakai pada produksi dan catat hasilnya di `CHECKLIST_DEPLOY.md`.

User aplikasi tidak boleh memiliki `CREATE`, `ALTER`, `INDEX`, atau `DROP`.
Dengan pemisahan ini, kebocoran kredensial web tidak langsung memberi
penyerang kemampuan mengubah struktur atau menghapus tabel.

## B6. Kunci enkripsi

Di server, setelah `.env` berisi kredensial basis data:

```bash
php spark key:generate
```

Perintah ini mengisi `encryption.key` pada `.env`. Jangan menyalin kunci
antar-server dan jangan meng-commit `.env`.

## B7. Contoh environment

- `.env.example` — templat produksi tanpa rahasia.
- `env` — templat bawaan CodeIgniter yang kini berisi konten yang sama.

Keduanya tidak boleh berisi sandi nyata.

## B8. Cookie dan sesi

Nilai pada `.env.example` mengikuti status HTTPS:

```dotenv
# HTTPS belum aktif (login tetap bisa)
app.forceGlobalSecureRequests = false
cookie.secure = false

# Setelah HTTPS aktif dan diuji, ubah keduanya menjadi true:
# app.forceGlobalSecureRequests = true
# cookie.secure = true

cookie.httponly = true
cookie.samesite = Lax
session.expiration = 7200
session.matchIP = false
session.timeToUpdate = 300
session.regenerateDestroy = true
```

> **Jangan set `cookie.secure = true` tanpa HTTPS.** Cookie `Secure` tidak
> dikirim melalui HTTP, sehingga sesi hilang setelah formulir login dikirim
> dan pengguna tidak dapat masuk. Bila terjadi, periksa `.env`: untuk HTTP
> set `cookie.secure = false` dan `forceGlobalSecureRequests = false`.

`SameSite=Strict` dapat dipertimbangkan bila tidak mengganggu alur
navigasi dari tautan luar.

## B9. Halaman error

Halaman 400, 404, dan 500 sudah berbahasa Indonesia dan menyediakan
tombol **Kembali ke Beranda**:

- `app/Views/errors/html/error_400.php`
- `app/Views/errors/html/error_404.php`
- `app/Views/errors/html/production.php` (500)

Pesan rinci hanya ditampilkan di luar produksi.

## B10. robots.txt, sitemap, dan noindex

- `public/robots.txt` memblokir area internal dan mengizinkan landing.
- `app/Views/layouts/public.php` tidak lagi memakai `noindex`, sehingga
  landing boleh diindeks.
- `app/Views/layouts/main.php`, `layouts/auth.php`, dan halaman error tetap
  `noindex, nofollow`.

Sitemap **sengaja belum aktif** selama `app.baseURL` masih berupa
placeholder. Pemeriksaan dilakukan oleh `App\Libraries\AlamatPublik`:
nilai yang mengandung `localhost`, `127.0.0.1`, `[::1]`, `example.`,
`<`, atau `domain-sekolah` dianggap belum final.

- Selama placeholder: rute `/sitemap.xml` tidak didaftarkan sehingga
  menghasilkan 404, dan `robots.txt` **tidak** memuat baris `Sitemap:`
  yang aktif.
- Setelah domain final diisi pada `.env` (`app.baseURL = 'https://.../'`):
  rute sitemap aktif dan baris berikut boleh diaktifkan pada
  `public/robots.txt`:

  ```text
  Sitemap: https://<domain-sekolah>/sitemap.xml
  ```

Uji otomatis: `php tests/uji-publik.php` memeriksa kedua keadaan sesuai
nilai `app.baseURL` yang sedang dipakai.

## B11. Rotasi log dan debugbar

Debugbar mati otomatis di produksi karena `CI_DEBUG=false`. Log dibatasi
dengan `logger.threshold = 4`.

Bersihkan log dan debugbar lama secara berkala:

```bash
php spark log:bersihkan --hari=14
```

Contoh cron harian:

```cron
30 2 * * * cd /var/www/ebelajar && php spark log:bersihkan --hari=14
```

Windows Task Scheduler:

```powershell
powershell -NoProfile -Command "cd D:\deploy\ebelajar; php spark log:bersihkan --hari=14"
```

Gunakan `--uji` untuk melihat berkas yang akan dihapus tanpa menghapus.

### Kredensial sementara

`php spark user:reset-sandi` menyimpan kata sandi acak pada
`writable/kredensial/*.txt` (di luar document root) karena nilai tidak
boleh dicetak ke layar atau log.

Perintah khusus untuk membersihkannya:

```bash
php spark kredensial:bersihkan
```

Perintah ini **hanya** menghapus `writable/kredensial/*.txt` yang lebih
lama dari **15 menit**. Log, cache, dan berkas lain tidak disentuh. Berkas
`.txt` di subfolder juga tidak disentuh karena pemindaian hanya satu
tingkat.

> **Berkas TIDAK terhapus otomatis.** Tidak ada penghapusan latar
> belakang. Tanpa jadwal, berkas `.txt` berisi kata sandi akan tetap ada.
> Penghapusan hanya terjadi saat perintah dijalankan, atau saat
> `user:buat-admin` / `user:reset-sandi` dijalankan.

Jadwalkan setiap **5 menit**.

Linux/macOS (cron):

```cron
*/5 * * * * cd /var/www/ebelajar && php spark kredensial:bersihkan >> /var/log/ebelajar-kredensial.log 2>&1
```

Windows (Command Prompt sebagai Administrator):

```bat
schtasks /Create /TN "Bersihkan Kredensial E-Belajar" ^
  /TR "powershell -NoProfile -Command \"cd D:\deploy\ebelajar; php spark kredensial:bersihkan\"" ^
  /SC MINUTE /MO 5 /RU SYSTEM /RL HIGHEST /F
```

Periksa tugas:

```bat
schtasks /Query /TN "Bersihkan Kredensial E-Belajar" /V /FO LIST
```

Gunakan `--uji` untuk melihat berkas yang akan dihapus tanpa menghapus:

```bash
php spark kredensial:bersihkan --uji
```

`php spark log:bersihkan --hari=14` juga memanggil pembersih yang sama,
tetapi jadwal 5 menit tetap diperlukan agar berkas tidak menunggu sampai
rotasi log harian.

- Setelah nilai dipindahkan ke pengelola kata sandi, hapus berkas
  **segera**; jangan menunggu jadwal berikutnya.
- Pada Windows, izin `0600` tidak berlaku di NTFS. Batasi akses folder
  `writable/kredensial` kepada akun layanan saja dan hapus berkas segera
  setelah dibaca.

Bukti pengujian: `php tests/uji-kredensial-bersihkan.php` (10 pemeriksaan)
memastikan berkas lama terhapus, berkas baru dan non-txt dipertahankan,
subfolder tidak disentuh, dan `--uji` tidak menghapus apa pun.

## B12. Paket deploy

`.deployignore` memuat daftar pengecualian. Untuk membuat paket bersih:

```powershell
powershell -ExecutionPolicy Bypass -File tools\buat-paket-deploy.ps1 `
  -Tujuan D:\deploy\ebelajar
```

Skrip menyalin `app/`, `public/`, `vendor/`, `spark`, `composer.json`, dan
`composer.lock`, lalu membuat `writable/` kosong. `tests/`, `tools/`,
`docs/`, `builds`, `.env*`, log, cache, sesi, debugbar, cadangan,
kredensial sementara, dan unggahan lama tidak ikut.

Di server:

```bash
composer install --no-dev --optimize-autoloader
php spark key:generate
php spark migrate --all
php spark db:seed ProduksiSeeder
php spark user:buat-admin
```

Alternatif `rsync`:

```bash
rsync -av --exclude-from=.deployignore ./ user@server:/var/www/ebelajar/
```

## B13. Unggahan dan header keamanan

`public/uploads/.htaccess` menolak eksekusi skrip melalui `<FilesMatch>`
(berlaku juga pada PHP-FPM/CGI), mematikan mesin PHP pada Apache `mod_php`
di dalam `<IfModule mod_php.c>`, `<IfModule mod_php7.c>`, dan
`<IfModule mod_php8.c>`, serta melepas handler MIME di dalam
`<IfModule mod_mime.c>`. Semua direktif `Header` berada di dalam
`<IfModule mod_headers.c>`. `public/.htaccess` menambahkan header keamanan
untuk aset statis.

Padanan Nginx:

```nginx
location /uploads/ {
    add_header X-Content-Type-Options "nosniff" always;
    location ~ \.(php|phtml|php[0-9]|phar|cgi|pl|py|sh)$ {
        deny all;
    }
}

add_header X-Content-Type-Options "nosniff" always;
add_header X-Frame-Options "SAMEORIGIN" always;
add_header Referrer-Policy "same-origin" always;
# Aktifkan setelah HTTPS stabil:
# add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
```

## Pemeriksaan akhir

Jalankan uji pasca-deploy dengan HTTP nyata:

```bash
tools/uji-deploy.sh https://<domain-sekolah>
# atau di Windows:
powershell -ExecutionPolicy Bypass -File tools\uji-deploy.ps1 -BaseURL https://<domain-sekolah>
```

Rincian dan daftar periksa manual ada di `CHECKLIST_DEPLOY.md`.
Pemeriksaan minimum:

1. `php spark env` menampilkan `production`.
2. `https://<domain>/login` dapat dibuka dan sesi bertahan.
3. `https://<domain>/.env`, `/composer.json`, `/spark`,
   `/app/Config/App.php`, `/writable/logs/`, `/backups/`, `/tests/`,
   `/docs/`, dan `/vendor/autoload.php` menghasilkan 403/404.
4. Berkas `.php` di `/uploads/` tidak dieksekusi.
5. Halaman 404 dan 500 berbahasa Indonesia tanpa jejak stack.
6. Header `X-Content-Type-Options`, `X-Frame-Options`, dan
   `Referrer-Policy` tersedia.
7. Cookie login memakai `Secure` (pada HTTPS), `HttpOnly`, dan `SameSite`.
8. HTTP dialihkan ke HTTPS.
9. `php spark kredensial:bersihkan --uji` berjalan, dan jadwal 5 menit
   terpasang (cron atau Penjadwal Tugas Windows).
10. `php spark user:buat-admin` menolak kata sandi lemah.
11. Cadangan harian 02.00 berjalan (Linux: cron, Windows: `schtasks`) dan
    retensi 14 hari bekerja.
12. Pemulihan cadangan diuji ke basis data uji, bukan basis data aplikasi.
13. Landing dan halaman masuk memakai CSS/JS ringan, meta judul berpola,
    dan sitemap hanya aktif setelah `app.baseURL` final.
