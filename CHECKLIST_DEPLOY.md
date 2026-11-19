# Checklist Deploy Produksi

Dokumen ini dipakai setelah aplikasi dipasang di server produksi
(Apache/Nginx + PHP + MySQL). Pengujian memakai **HTTP nyata** ke domain
final, bukan server pengembangan PHP bawaan.

## 1. Sebelum menjalankan

- [ ] Document root server diarahkan ke `public/`, bukan akar proyek.
- [ ] Apache: `AllowOverride All` aktif untuk folder `public/`.
- [ ] Modul Apache `mod_rewrite`, `mod_headers`, dan `mod_mime` aktif.
- [ ] `.env` produksi sudah diisi, `CI_ENVIRONMENT = production`, dan
      `CI_DEBUG = false`.
- [ ] HTTPS aktif **atau** `app.forceGlobalSecureRequests = false` dan
      `cookie.secure = false` bila HTTPS belum aktif.
- [ ] `.env` dicadangkan (`Copy-Item .env .env.sebelum-migrasi`), kredensial
      migrasi diubah sementara, lalu `php spark migrate --all`; setelah
      selesai `.env` dikembalikan dan hash SHA-256-nya diperiksa.
      **Jangan** memakai `env 'database.default.username=...' php spark
      migrate` — cara itu tidak terbukti dan diabaikan oleh CodeIgniter.
- [ ] `php spark db:seed ProduksiSeeder` dan `php spark user:buat-admin`
      sudah dijalankan.
- [ ] Folder `writable/` dapat ditulis oleh user web server.
- [ ] `composer install --no-dev --optimize-autoloader` selesai.

### Impor data guru dan rombel (setelah migrasi)

- [ ] `writable/import/` ada beserta `index.html`, dapat ditulis, dan **tidak
      berisi berkas CSV** di repositori/paket deploy. `guru.csv` dan
      `rombel.csv` disalin manual ke folder ini (keduanya diabaikan
      `.gitignore` dan `.deployignore`).
- [ ] Tahun ajaran aktif sudah benar sebelum impor rombel.
- [ ] Pratinjau sudah diperiksa: `php spark data-sekolah:impor --dry-run`.
      NIP/NUPTK tampil tersamar, ringkasan guru/rombel/akun sesuai, dan tidak
      ada perubahan tertulis.
- [ ] Impor dijalankan **dengan konfirmasi interaktif**:
      `php spark data-sekolah:impor`. Opsi `--ya` hanya untuk basis data uji
      berakhiran `_test`, bukan produksi.
- [ ] Ringkasan impor diperiksa (guru/rombel dibuat atau diperbarui, akun
      baru, wali terhubung) dan tidak ada galat rollback.
- [ ] Kartu login PDF di `writable/kredensial/` dicetak, dibagikan kepada
      guru, lalu **dihapus**. Terminal hanya menampilkan jalur berkas, bukan
      kata sandi; jangan menyalin isi PDF ke log atau pesan.
- [ ] Guru diminta mengganti kata sandi saat pertama masuk
      (`must_change_password = 1`).

### Impor data siswa (setelah guru dan rombel)

- [ ] Berkas Excel Dapodik disalin manual ke `writable/import/siswa.xlsx`
      (tidak masuk repositori maupun paket deploy).
- [ ] Kelas `1`, `2`, `3A`–`6A`, dan `3B`–`6B` sudah tersedia.
- [ ] `php spark db:seed SiswaDapodikSeeder` dijalankan dan ringkasannya
      diperiksa (dibuat, diperbarui, dilewati, akun baru).
- [ ] Ringkasan `NISN kosong` diperiksa. Siswa tanpa NISN tetap diimpor
      dengan NIPD sebagai username; lengkapi NISN di Excel lalu jalankan
      seeder ulang (idempoten; akun lama tidak berubah).
- [ ] Pembagian `Kelas 6` ke `6A`/`6B` diperiksa (paruh alfabetis, 23/23).
- [ ] Kartu login PDF di `writable/kredensial/` dicetak, dibagikan kepada
      siswa, lalu **dihapus**. Kata sandi tidak disalin ke log atau pesan.

## 2. Siapkan probe unggahan

Aturan `.htaccess` hanya berlaku di Apache. Untuk membuktikan berkas
`.php` di folder unggahan tidak dieksekusi, letakkan dua berkas berikut di
`public/uploads/` **sementara**:

```php
<!-- public/uploads/uji-deploy-probe.php -->
<?php echo 'UJI_DEPLOY_PROBE_PHP';
```

```text
public/uploads/uji-deploy-probe.txt
UJI_DEPLOY_PROBE_TXT
```

Jalankan pengujian, lalu **hapus kedua berkas probe** dari server. Jangan
membiarkannya di produksi.

## 3. Jalankan uji pasca-deploy

Windows:

```powershell
powershell -ExecutionPolicy Bypass -File tools\uji-deploy.ps1 `
  -BaseURL https://<domain-sekolah>
```

Linux/macOS:

```bash
tools/uji-deploy.sh https://<domain-sekolah>
```

Hasil yang diharapkan: setiap baris `[OK  ]` dan diakhiri
`Total pemeriksaan: N, gagal: 0`.

Skrip memeriksa:

| Pemeriksaan | Harapan |
|---|---|
| `/.env` | 403 atau 404 |
| `/.env.example` | 403 atau 404 |
| `/composer.json` | 403 atau 404 |
| `/spark` | 403 atau 404 |
| `/app/Config/App.php` | 403 atau 404 |
| `/writable/logs/` | 403 atau 404 |
| `/backups/` | 403 atau 404 |
| `/tests/` | 403 atau 404 |
| `/docs/` | 403 atau 404 |
| `/vendor/autoload.php` | 403 atau 404 |
| `/uploads/uji-deploy-probe.php` | 403/404, tidak ada `UJI_DEPLOY_PROBE_PHP`, tidak ada sumber `<?php` |
| `/uploads/uji-deploy-probe.txt` | 200 dan berisi `UJI_DEPLOY_PROBE_TXT` |
| Header `X-Content-Type-Options` | `nosniff` |
| Header `X-Frame-Options` | tersedia |
| Header `Referrer-Policy` | tersedia |
| HTTP ke HTTPS | 301/302/307/308 ke `https://` |
| Cookie login | `Secure` (pada HTTPS), `HttpOnly`, `SameSite` |
| Halaman 404 | status 404, teks Indonesia, tanpa stack/framework |

### Uji lokal (server PHP bawaan)

Server PHP bawaan (`php -S`) **tidak membaca `.htaccess`**, sehingga
pemeriksaan probe unggahan dan berkas sensitif tidak sah. Gunakan
Apache/Nginx nyata atau lewati probe secara eksplisit:

```powershell
powershell -ExecutionPolicy Bypass -File tools\uji-deploy.ps1 `
  -BaseURL http://127.0.0.1:8081 -LewatiProbe
```

## 4. Pemeriksaan manual

- [ ] Buka `https://<domain>/login`; halaman tampil dan tidak ada galat.
- [ ] Klik ikon mata pada kolom kata sandi: teks terlihat, `aria-pressed`
      berubah menjadi `true`, `aria-label` menjadi "Sembunyikan kata sandi".
- [ ] Klik lagi: teks kembali tersembunyi.
- [ ] Kirim formulir login: kata sandi kembali tersembunyi (tidak terlihat
      saat halaman berpindah).
- [ ] Masuk sebagai admin, guru, siswa, dan penilai; pastikan dashboard
      sesuai peran.
- [ ] Buka `https://<domain>/halaman-tidak-ada`; halaman 404 berbahasa
      Indonesia dan tidak menampilkan stack trace.
- [ ] Periksa `Set-Cookie` pada respons login memakai `HttpOnly` dan
      `SameSite`; pada HTTPS juga `Secure`.
- [ ] Pastikan `writable/kredensial/` tidak berisi berkas `.txt` maupun
      `.pdf` setelah penggunaan `user:reset-sandi` atau impor data sekolah.
- [ ] Pastikan jadwal `php spark kredensial:bersihkan` berjalan setiap
      5 menit (cron `*/5` atau `schtasks /SC MINUTE /MO 5`). Berkas
      `.txt` dan `.pdf` **tidak** terhapus otomatis tanpa jadwal ini.
- [ ] Jalankan `php spark log:bersihkan --hari=14` dan pastikan log lama
      terhapus.
- [ ] Landing page menampilkan identitas sekolah dari menu Pengaturan,
      memuat tombol **Masuk**, dan tahun footer sesuai tahun berjalan.
- [ ] Landing bebas istilah akademik dan teks pengisi.
- [ ] Judul halaman berpola `Halaman | E-Belajar SDK Bombo`; meta
      description, Open Graph, favicon, `lang="id"`, dan `theme-color`
      tersedia.
- [ ] Selama `app.baseURL` masih placeholder, `/sitemap.xml` menghasilkan
      404 dan tidak ada baris `Sitemap:` aktif di `robots.txt`. Setelah
      domain final diisi, keduanya diaktifkan dan diperiksa ulang.
- [ ] Halaman masuk memakai CSS/JS ringan (tanpa AdminLTE/jQuery),
      tombol **Masuk** nonaktif dan berubah menjadi **Memproses...** saat
      formulir dikirim.

## 5. Bila ada yang gagal

| Temuan | Tindakan |
|---|---|
| `/.env` atau `/composer.json` mengembalikan 200 | Document root masih di akar proyek. Arahkan ke `public/` dan pasang `.htaccess` akar sebagai lapisan kedua. |
| `/backups/` atau `/writable/logs/` mengembalikan 200 | Pastikan `.htaccess` folder tersebut ada dan `AllowOverride` aktif. |
| `.php` di `/uploads/` dieksekusi | Periksa `<FilesMatch>` pada `public/uploads/.htaccess`; pastikan `mod_authz_core` atau `mod_access_compat` aktif. |
| Header keamanan tidak ada | Aktifkan `mod_headers` dan pastikan `public/.htaccess` terbaca. |
| Redirect HTTPS tidak terjadi | Periksa VirtualHost port 80 dan aturan `Redirect permanent`. |
| Cookie tidak `Secure` pada HTTPS | Set `cookie.secure = true` **setelah** HTTPS aktif, lalu login ulang. |
| Login gagal setelah memaksa HTTPS | Jangan set `cookie.secure = true` selama HTTPS belum berfungsi. Kembalikan sementara ke `false`. |
| Halaman 404 menampilkan stack | Pastikan `CI_ENVIRONMENT = production` dan `CI_DEBUG = false`. |
| `data-sekolah:impor` menolak baris | Periksa NUPTK/NIP ganda, `jenis_kelamin` selain `L`/`P`, kolom wajib yang hilang, atau tahun ajaran aktif belum ditetapkan. Perbaiki CSV lalu ulangi `--dry-run`; seluruh perubahan impor yang gagal sudah di-rollback. |
| Impor rombel tidak menemukan wali | Pastikan nama wali pada `rombel.csv` sama dengan `nama_lengkap` di `guru.csv` tanpa gelar; wali yang tidak ditemukan dibiarkan kosong, bukan dibuat otomatis. |

## 6. Setelah pengujian

- [ ] Hapus `public/uploads/uji-deploy-probe.php` dan `.txt`.
- [ ] Pastikan tidak ada berkas uji atau dump di document root.
- [ ] Pastikan cadangan harian 02.00 berjalan (Linux: cron; Windows:
      `tools\backup-produksi.ps1` + `schtasks`) dan retensi 14 hari
      bekerja. Skrip `.sh` wajib diuji dulu di server Linux.
- [ ] Pastikan pemulihan cadangan sudah diuji ke basis data uji
      (bukan basis data aplikasi) dan jumlah tabelnya sama.
- [ ] Pastikan jadwal `kredensial:bersihkan` setiap 5 menit terpasang dan
      menghasilkan keluaran tanpa galat.
- [ ] Simpan hasil keluaran `uji-deploy` dan `tests\run-tests.ps1` bersama
      bukti pengujian.

Tanggal uji: ____________________

Diuji oleh: ____________________

Hasil: ____________________
