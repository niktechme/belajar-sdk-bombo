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

Cadangan produksi disimpan **di luar document root**:

```text
/var/backups/ebelajar-sdk-bombo/
```

Aturan yang dipakai (lihat `tools/backup-produksi.sh`):

1. Dijalankan **harian pukul 02.00** melalui cron.
2. **Retensi 14 hari**; berkas lebih lama dihapus otomatis.
3. Folder `0700`, berkas `0600`, dan tidak berada di bawah `public/`.
4. Enkripsi GPG **opsional**. Bila diaktifkan, kunci privat tidak boleh
   berada di server yang sama dengan cadangan.
5. Pemulihan selalu diuji ke basis data uji, bukan basis data aplikasi.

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
DB_PASS='<sandi_cadangan>' \
BACKUP_DIR=/var/backups/ebelajar-sdk-bombo \
RETENSI_HARI=14 \
/usr/local/sbin/backup-ebelajar.sh
```

### Enkripsi dan penyimpanan kunci

Aktifkan enkripsi dengan menambahkan `GPG_RECIPIENT` (ID kunci publik):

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

### Langkah pemulihan

```bash
# Cadangan tidak terenkripsi
gunzip -c /var/backups/ebelajar-sdk-bombo/ebelajar_YYYYMMDD_HHMMSS.sql.gz \
  | mysql -u <user_migrasi> -p <nama_database_uji>

# Cadangan terenkripsi
gpg --decrypt /var/backups/ebelajar-sdk-bombo/ebelajar_YYYYMMDD_HHMMSS.sql.gz.gpg \
  | gunzip \
  | mysql -u <user_migrasi> -p <nama_database_uji>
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

1. Simpan `.env` produksi yang memakai `ebelajar_app`.
2. Sementara ubah kredensial `.env` menjadi `ebelajar_migrate`, atau
   jalankan perintah dengan environment variable sementara:

   ```bash
   env 'database.default.username=ebelajar_migrate' \
       'database.default.password=<sandi_kuat_migrasi>' \
       php spark migrate --all
   ```

3. Setelah migrasi selesai, **kembalikan `.env` ke `ebelajar_app`**.
4. Kunci akun migrasi agar tidak dapat dipakai login sehari-hari:

   ```sql
   ALTER USER 'ebelajar_migrate'@'localhost' ACCOUNT LOCK;
   ```

5. Buka kunci hanya selama migrasi berikutnya:

   ```sql
   ALTER USER 'ebelajar_migrate'@'localhost' ACCOUNT UNLOCK;
   ```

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

## B10. robots.txt dan noindex

- `public/robots.txt` memblokir area internal dan mengizinkan landing.
- `app/Views/layouts/public.php` tidak lagi memakai `noindex`, sehingga
  landing boleh diindeks.
- `app/Views/layouts/main.php`, `layouts/auth.php`, dan halaman error tetap
  `noindex, nofollow`.

Aktifkan baris `Sitemap:` di `robots.txt` setelah domain final diketahui.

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
boleh dicetak ke layar atau log. Berkas ini **tidak boleh menetap**:

- `php spark log:bersihkan` menghapus berkas `.txt` yang lebih lama dari
  **15 menit**.
- Perintah `user:buat-admin` dan `user:reset-sandi` juga membersihkan
  berkas kedaluwarsa saat dijalankan.
- Setelah nilai dipindahkan ke pengelola kata sandi, hapus berkas
  **segera**; jangan menunggu 15 menit.
- Pada Windows, izin `0600` tidak berlaku di NTFS. Batasi akses folder
  `writable/kredensial` kepada akun layanan saja dan hapus berkas segera
  setelah dibaca.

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
9. `php spark log:bersihkan --hari=14 --uji` berjalan dan menghapus
   kredensial sementara yang kedaluwarsa.
10. `php spark user:buat-admin` menolak kata sandi lemah.
11. Cadangan harian 02.00 berjalan dan retensi 14 hari bekerja.
12. Pemulihan cadangan diuji ke basis data uji, bukan basis data aplikasi.
