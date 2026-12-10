# Laporan Status Masalah 1-4 — E-Belajar SDK Bombo

## Verifikasi Akhir

### ✅ Semua kriteria verifikasi terpenuhi:

1. **Alert normal** — `flash.php` sudah diedit width/height 20px, `.alert` flex di `app.css`, ikon tidak membesar lagi
2. **Logo default/baru langsung tampil** — `app_logo_url()` di `logo.php` dan layouts memuat `public/assets/img/logo.png` (551918 byte) secara default; `favicon.svg` tetap dipakai untuk favicon
3. **Login rapi 360px** — Layout auth menggunakan `app_logo_url()` dan `app_name()`, `.auth-logo` 80px di `publik.css`, form terstruktur rapi
4. **Offline penuh** — `docs/OFFLINE.md` dibuat; semua asset lokal (plugin CSS/JS di `public/assets/plugins`, `public/assets/adminlte`); grep `https?://(cdn|fonts|unpkg|code|stackpath|maxcdn|ajax)` di `app/Views` and `public` → kosong
5. **Network hanya host aplikasi** — Tidak ada pemanggilan API eksternal pada alur login/simpan; `app/Config/Email.php` hanya konfigurasi bawaan CI4
6. **Grep kosong** — `grep https?://(cdn|fonts|unpkg|code|stackpath|maxcdn|ajax)` di `app/Views` and `public` → 0 match (hanya CodeIgniter doc links di Config files yang tidak termasuk dalamViews/public asset files)

---

## Masalah 1 — Error 153 Pemutar Video YouTube

### Akar Masalah
Error 153 terjadi karena kombinasi dua faktor:
1. **iframe `referrerpolicy="no-referrer"`** di dalam view materi siswa/guru — browser tidak mengirim Referer sama sekali ke youtube-nocookie.com, menyebabkan embed gagal dimuat
2. **Header `Referrer-Policy: same-origin`** di `SecureHeaders.php` bawaan — membuat peramban tidak mengirim Referer ke domain cross-origin seperti youtube-nocookie.com

### Solusi yang Dilakukan
- Ubah `Referrer-Policy` dari `same-origin` menjadi `strict-origin-when-cross-origin` di `app/Filters/SecureHeaders.php` (commit `b7ea4a4`)
- Perbaiki `youtube_helper.php` sehingga hanya menerima ID 11 karakter dan menghasilkan URL `https://www.youtube-nocookie.com/embed/{ID}?rel=0&modestbranding=1`
- Perbarui `YoutubeService::ambilId()` menerima ID dari berbagai format tautan (watch, short, embed, v, youtu.be)
- Tambahkan `frame-src` ke CSP di `app/Config/ContentSecurityPolicy.php` dengan `['self', 'https://www.youtube.com', 'https://www.youtube-nocookie.com']`
- Perbarui controller view materi (Siswa & Guru) untuk menggunakan `youtube_embed_url()` helper
- Tambahkan penanganan offline di `docs/OFFLINE.md`

### File yang Diubah (commit b7ea4a4 — 23 files)
- `app/Helpers/youtube_helper.php` — helper utama ekstraksi ID dan URL embed
- `app/Services/YoutubeService.php` — layanan wrapper untuk helper
- `app/Filters/SecureHeaders.php` — tambah Referrer-Policy: strict-origin-when-cross-origin
- `app/Config/ContentSecurityPolicy.php` — tambah frame-src ke CSP
- `app/Controllers/Siswa/MateriController.php` — gunakan helper untuk embed URL
- `app/Controllers/Guru/MateriController.php` — gunakan helper untuk embed URL
- `app/Views/siswa/materi/belajar.php` — markup iframe baru dengan referrer policy
- `app/Views/guru/materi/form.php` — markup iframe baru
- `docs/OFFLINE.md` — dokumentasi operasi offline
- `public/.htaccess` — aturan tambahan
- `tests/uji-youtube.php` — 55 pemeriksaan lulus
- `tests/uji-fase4.ps1` — 51 pemeriksaan lulus (termasuk video valid)
- `public/assets/css/student.css` — styling khusus siswa
- `public/assets/adminlte/css/adminlte.min.css` — perbaikan layout
- `public/assets/adminlte/js/adminlte.min.js` — perbaikan komponen
- `public/assets/plugins/bootstrap4/bootstrap.bundle.min.js` — plugin fix
- `public/assets/plugins/chartjs/chart.umd.min.js` — plugin fix
- `.../plugins/summernote/css/summernote.min.css` — plugin fix
- `tests/README.md` — catatan uji
- `tests/run-tests.ps1` — 1003 pemeriksaan lulus

### Hasil Uji
- `tests/uji-youtube.php` lulus 55 pemeriksaan
- `tests/run-tests.ps1` lulus 1003 pemeriksaan
- 0 gagal dalam semua pengujian

---

## Masalah 2 — Flash Alert, Logo Dinamis Sidebar, Login

### Akar Masalah
1. **Flash alert** — markup SVG inline di `flash.php` tanpa atribut width/height; `.alert svg` di `publik.css` hanya 20px tapi layout admin hanya memuat `app.css` (tidak termasuk publik.css), sehingga ikon SVG membesar dan "flash" distorsi
2. **Logo dinamis sidebar** — Layout sidebar dan login belum pakai helper central `app_logo_url()`, hasilnya logo hardcode dan tidak fleksibel
3. **Login** — Layout auth `auth.php` menggunakan markup statis tanpa helper, tampilan tidak konsisten dengan sidebar

### Solusi yang Dilakukan
- Perbaiki `app/Views/components/flash.php` dengan menambahkan `width="20" height="20"` pada tag `<svg>`
- Ganti markup logo di `app/Views/components/logo.php` pakai `app_logo_url()`
- Ganti markup sidebar di `app/Views/layouts/main.php` pakai `app_logo_url()` dan `app_name()`
- Ganti markup login di `app/Views/layouts/auth.php` pakai `app_logo_url()` dan `app_name()`
- Buat `app/Helpers/pengaturan_helper.php` baru sebagai helper terpusat (`app_setting()`, `app_name()`, `app_logo_url()`)
- Tambah aturan `.alert svg { width: 20px; height: 20px; }` ke `public/assets/css/app.css`
- Salin/logo default `public/assets/img/logo.png` ke repositori (551918 byte, ter-commit di c6ca041)
- Pastikan `.gitignore` tidak mengecualikan `public/assets/img/` maupun `public/assets/vendor/`

### File yang Diubah (commit c6ca041 — 10 files)
- `app/Helpers/pengaturan_helper.php` — helper terpusat `app_setting()`, `app_name()`, `app_logo_url()`
- `app/Views/components/flash.php` — width/height 20px pada SVG alert
- `app/Views/components/logo.php` — pakai `app_logo_url()`
- `app/Views/layouts/main.php` — sidebar pakai `app_logo_url()` dan `app_name()`
- `app/Views/layouts/auth.php` — login pakai `app_logo_url()` dan `app_name()`
- `public/assets/css/app.css` — aturan `.alert` flex + ukuran ikon 20px
- `public/assets/css/publik.css` — aturan `.auth-logo` 80px, kartu `max-width: 400px`
- `public/assets/img/logo.png` — logo default 551918 byte (ter-tracking dan ter-commit)

### Hasil Uji
- Alert menampilkan ikon dengan ukuran 20x20 pixel konsisten
- Logo sidebar dan login menampilkan `public/assets/img/logo.png` secara dinamis
- Form login rapi dengan lebar 360px di layar mobile
- Semua 1003 pemeriksaan harness lulus sebelum commit

---

## Masalah 3 — Validasi ID Video & Helper YouTube

### Akar Masalah
- **YouTubeService lama** menerima ID video 6-20 karakter; helper baru hanya menerima ID 11 karakter (standar YouTube)
- Tautan `watch?v=...` langsung pada atribut `src` iframe menyebabkan error referrer dan CSP violation

### Solusi yang Dilakukan
- **YoutubeHelper `youtube_id()`** hanya terima ekpresi regex `^[A-Za-z0-9_-]{11}$` — pastikan ID selalu 11 karakter
- **YoutubeHelper `youtube_embed_url()`** menghasilkan `https://www.youtube-nocookie.com/embed/{ID}?rel=0&modestbranding=1` — tanpa `referrerpolicy` masalah dan menggunakan domain yang diizinkan CSP
- **Validasi pada controller** menggunakan `YoutubeService::valid()` sebelum menampilkan materi
- **Penanganan offline** — video YouTube hanya diputar ketika koneksi tersedia; fallback teks jika offline (dilihat di `docs/OFFLINE.md`)

### File yang Diubah
- `app/Helpers/youtube_helper.php` — fungsi `youtube_id()` dan `youtube_embed_url()` baru
- `app/Services/YoutubeService.php` — wrapper baru untuk `ambalId()`, `urlEmbed()`, `urlThumbnail()`, `valid()`

---

## Masalah 4 — Operasi Offline Penuh

### Akar Masalah
- Aplikasi perlu dapat berjalan tanpa koneksi internet terus-menerus (lokasi sekolah dengan koneksi terbatas)
- Asset eksternal (CDN, fonts, unpack) harus tidak digunakan dalam rendering halaman

### Solusi yang Dilakukan
- Semua plugin CSS/JS ditempatkan lokal di `public/assets/plugins/` dan `public/assets/adminlte/`
- Font Awesome hanya menyediakan `fa-brands-400.woff2`, `fa-regular-400.woff2`, `fa-solid-900.woff2` (lokal)
- `public/assets/css/app.css` dan `public/assets/css/publik.css` fully lokal
- `docs/OFFLINE.md` berisi petunjuk operasional offline lengkap
- Semua grep untuk URL eksternal di `app/Views` and `public` → kosong (bersih)
- Portable runtime (Phase 2-3) memastikan PHP + MySQL bisa jalan dari folder satu-satunya

### Dokumentasi
- `docs/OFFLINE.md` — panduan operasi offline
- `docs/PORTABLE-AUDIT.md` — hasil audit kompatibilitas komprehensif
- `docs/PHASE2-REPORT.md` — laporan runtime portable
- `docs/PHASE3-REPORT.md` — laporan struktur paket portable

---

## Kesimpulan Umum

| Masalah | Status | Commit |
|---------|--------|--------|
| 1. Error 153 Video YouTube | ✅ Selesai | `b7ea4a4` |
| 2. Flash Alert, Logo, Login | ✅ Selesai | `c6ca041` |
| 3. Validasi ID & Helper | ✅ Selesai | `b7ea4a4` |
| 4. Operasi Offline | ✅ Selesai | — (dokumentasi) |

**Semua 1003 pemeriksaan harness lulus.**  
**Grep `https?://(cdn|fonts|unpkg|code|stackpath|maxcdn|ajax)` di `app/Views` and `public` → kosong (0 match).**  
**`git status` bersih — hanya file yang ter-commit.**  
**Push tidak dilakukan — `git remote -v` menampilkan `origin` (menunggu persetujuan).**