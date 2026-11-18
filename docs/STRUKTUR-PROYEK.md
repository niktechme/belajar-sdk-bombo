# Struktur Proyek â€” E-Belajar SDK Bombo

Dokumen ini menjelaskan struktur folder proyek, tanggung jawab tiap folder, serta
konvensi penamaan yang digunakan sepanjang pengembangan (Fase 1 s.d. Fase 9).

```
e-belajar-sdk-bombo/
â”œâ”€â”€ app/
â”‚   â”œâ”€â”€ Commands/               # Perintah CLI kustom (demo:bersihkan, percobaan:tutup)
â”‚   â”œâ”€â”€ Config/                  # Konfigurasi aplikasi (App, Database, Routes, Filters, dll.)
â”‚   â”œâ”€â”€ Controllers/             # Controller per peran
â”‚   â”‚   â”œâ”€â”€ Admin/               # Modul A (master data), aktivitas, efektivitas, angket,
â”‚   â”‚   â”‚                        # dasbor akhir, pengaturan, dan cadangan basis data
â”‚   â”‚   â”œâ”€â”€ Guru/                # Materi, bank soal, kuis & asesmen, hasil, efektivitas
â”‚   â”‚   â”œâ”€â”€ Siswa/               # Belajar materi, latihan & ujian, hasil kuis, dasbor
â”‚   â”‚   â”œâ”€â”€ Penilai/             # Modul Penilai (angket kelayakan ahli materi & media)
â”‚   â”‚   â”œâ”€â”€ Auth/                # Controller autentikasi (masuk, keluar, ganti sandi)
â”‚   â”‚   â”œâ”€â”€ BaseController.php   # Controller dasar (session, helper, renderer)
â”‚   â”‚   â””â”€â”€ HomeController.php   # Halaman publik
â”‚   â”œâ”€â”€ Database/
â”‚   â”‚   â”œâ”€â”€ Migrations/          # 36 migration basis data (Fase 2, 3, 4, dan 5A)
â”‚   â”‚   â””â”€â”€ Seeds/               # Seeder produksi, seeder demo, dan seeder utama
â”‚   â”œâ”€â”€ Filters/                 # AuthFilter, RoleFilter, MustChangePasswordFilter
â”‚   â”œâ”€â”€ Helpers/                 # Helper kustom (auth, menu)
â”‚   â”œâ”€â”€ Language/id/             # Pesan validasi Bahasa Indonesia
â”‚   â”œâ”€â”€ Libraries/               # Library khusus (layanan ekspor, dll.)
â”‚   â”œâ”€â”€ Models/                  # 26 model basis data (allowedFields, rules, relasi)
â”‚   â”œâ”€â”€ Services/                # Logika bisnis (aktivitas, akun, impor, ekspor,
â”‚   â”‚                            # unggah, pengampu, sanitasi HTML, YouTube,
â”‚   â”‚                            # soal, percobaan/penilaian, efektivitas, kelayakan,
â”‚   â”‚                            # dasbor, dan cadangan basis data)
â”‚   â”œâ”€â”€ Validation/Rules/        # Aturan validasi kustom (ExistsRule)
â”‚   â””â”€â”€ Views/
â”‚       â”œâ”€â”€ layouts/             # Layout: main (AdminLTE), public, auth
â”‚       â”œâ”€â”€ components/          # Komponen view yang dapat dipakai ulang
â”‚       â”œâ”€â”€ admin/               # Modul A: tahun_ajaran, kelas, mata_pelajaran,
â”‚       â”‚                        # guru, siswa, pengampu, kktp, akun, aktivitas,
â”‚       â”‚                        # efektivitas, angket (daftar, form, kelola, rekap),
â”‚       â”‚                        # pengaturan, backup, dan dasbor akhir
â”‚       â”œâ”€â”€ guru/                # materi, soal, kuis, hasil, efektivitas, aktivitas
â”‚       â”‚                        # (soal/, kuis/, hasil/, efektivitas/) + dasbor
â”‚       â”œâ”€â”€ siswa/               # materi, kuis (latihan & ujian), hasil, dasbor
â”‚       â”œâ”€â”€ penilai/             # dasbor dan angket/ (daftar, isi, hasil)
â”‚       â”œâ”€â”€ auth/                # Halaman masuk dan ganti kata sandi
â”‚       â””â”€â”€ errors/http/         # Halaman error (403 akses ditolak)
â”œâ”€â”€ docs/                        # Dokumentasi proyek (ERD, struktur, panduan)
â”œâ”€â”€ tests/                       # Pengujian otomatis (PowerShell) sebagai bukti pengujian
â”‚   â”œâ”€â”€ run-tests.ps1            # Menjalankan seluruh skrip uji dengan satu perintah
â”‚   â”œâ”€â”€ uji-fase2.ps1            # Autentikasi, filter role, CSRF
â”‚   â”œâ”€â”€ uji-fase3.ps1            # Modul A (master data)
â”‚   â”œâ”€â”€ uji-fase4.ps1            # Modul B & E (materi dan aktivitas)
â”‚   â”œâ”€â”€ uji-fase41.ps1           # Validasi unik, overlay proses, konfirmasi
â”‚   â”œâ”€â”€ uji-fase5.ps1            # Fase 5B (aturan tulis, skema, model)
â”‚   â”œâ”€â”€ uji-fase5cd.ps1          # Fase 5Câ€“5D (bank soal, kuis, hasil)
â”‚   â”œâ”€â”€ uji-fase6.ps1            # Fase 6 (efektivitas, N-Gain, ekspor)
â”‚   â”œâ”€â”€ uji-fase7.ps1            # Fase 7 (angket kelayakan, pengisian penilai)
â”‚   â”œâ”€â”€ uji-fase8.ps1            # Fase 8 (dasbor akhir, pengaturan, cadangan)
â”‚   â”œâ”€â”€ uji-model-fase5.php      # Uji model & service penilaian
â”‚   â”œâ”€â”€ uji-model-fase5cd.php    # Uji model & service kuis dan pengerjaan
â”‚   â”œâ”€â”€ uji-model-fase6.php      # Uji model & service efektivitas/N-Gain
â”‚   â”œâ”€â”€ uji-model-fase7.php      # Uji model & service kelayakan angket
â”‚   â”œâ”€â”€ uji-model-fase8.php      # Uji model & service dasbor dan cadangan
â”‚   â”œâ”€â”€ uji-aturan-tulis.php     # Penulisan tabel soal wajib lewat SoalService
â”‚   â”œâ”€â”€ uji-skema.php            # Skema basis data Fase 5A
â”‚   â”œâ”€â”€ uji-aset.php             # Integritas aset CSS/JS/font
â”‚   â”œâ”€â”€ uji-browser.php          # Uji tampilan peramban headless
â”‚   â”œâ”€â”€ uji-view-konfirmasi.php  # Uji statis teks konfirmasi view
â”‚   â””â”€â”€ lib/                     # Pembantu: helper-uji.ps1, koneksi.php, data-asli.php
â”œâ”€â”€ tools/                       # Skrip bantu pemeriksaan (mis. aturan validasi)
â”œâ”€â”€ public/                      # Document root web
â”‚   â”œâ”€â”€ .htaccess                # Rewrite URL (opsional; index.php tetap dapat dipakai)
â”‚   â”œâ”€â”€ index.php                # Entry point
â”‚   â”œâ”€â”€ assets/
â”‚   â”‚   â”œâ”€â”€ adminlte/            # AdminLTE 3.2 (CSS & JS) â€” disalin lokal
â”‚   â”‚   â”œâ”€â”€ plugins/             # Plugin: DataTables, SweetAlert2, Chart.js, Select2, Summernote
â”‚   â”‚   â”œâ”€â”€ css/                 # Kustomisasi tampilan aplikasi (app.css, student.css)
â”‚   â”‚   â””â”€â”€ js/                  # Helper JavaScript aplikasi (app.js)
â”‚   â””â”€â”€ uploads/                 # Berkas unggahan (profil, materi, soal, angket, pengaturan)
â”œâ”€â”€ writable/                    # Cache, session, log, dan backups/ (harus writable)
â”œâ”€â”€ .env                         # Konfigurasi lokal (tidak di-commit)
â”œâ”€â”€ env                          # Contoh konfigurasi
â”œâ”€â”€ composer.json                # Dependensi aplikasi
â””â”€â”€ spark                        # CLI CodeIgniter
```

---

## Konvensi Penamaan

| Jenis | Aturan | Contoh |
|---|---|---|
| Controller | PascalCase + suffix `Controller` | `MateriController.php` |
| Model | PascalCase (biasanya bentuk jamak) | `MateriModel.php`, `SoalModel.php` |
| Migration | Urutan kronologis + nama tabel | `2026-01-01-000009_Create_Materi_Table.php` |
| Seeder | PascalCase | `DatabaseSeeder.php`, `ProduksiSeeder.php`, `DemoSeeder.php` |
| Command | PascalCase | `DemoBersihkan.php` (perintah `demo:bersihkan`) |
| View | huruf kecil + garis bawah | `admin/siswa/index.php` |
| Route group | huruf kecil per area | `admin`, `guru`, `siswa`, `penilai` |
| Helper | snake_case + suffix `_helper` | `menu_helper.php` |
| Service | PascalCase + suffix `Service` | `ImporExcelService.php` |

---

## Aturan Separator URL

- Prefix area sesuai peran: `/admin`, `/guru`, `/siswa`, `/penilai`.
- Rute autentikasi berada di luar prefix area: `/login` (GET/POST), `/logout` (POST),
  `/ganti-password` (GET/POST), `/csrf-token` (GET, untuk AJAX).
- Seluruh rute area dilindungi filter `auth` + `role` + `wajibganti`.

---

## Data Produksi dan Data Demo

| Jenis | Isi | Seeder | Cara menghapus |
|---|---|---|---|
| Data produksi | Pengaturan sekolah, tahun ajaran, kategori kelayakan, kelas 1â€“6, mata pelajaran, akun administrator | `ProduksiSeeder` | Tidak dihapus oleh perintah demo |
| Data demo | Guru, siswa, materi, soal, kuis, KKTP, pengampu, angket beserta responden contoh | `DemoSeeder` | `php spark demo:bersihkan` |

`DatabaseSeeder` memanggil `ProduksiSeeder` selalu dan `DemoSeeder` hanya pada
lingkungan pengembangan (`ENVIRONMENT = development`), sehingga instalasi pada
hosting sekolah tetap bersih dari data contoh.

---

## Lokasi Aset

Seluruh pustaka pihak ketiga disalin ke `public/assets` sehingga aplikasi:

1. Tidak memerlukan Node.js atau proses build front-end.
2. Tetap berjalan pada hosting shared tanpa akses ke luar jaringan.
3. Beban pada jaringan sekolah (NTT) diminimalkan.

| Pustaka | Versi | Lokasi |
|---|---|---|
| AdminLTE | 3.2.0 | `public/assets/adminlte` |
| jQuery | 3.7.1 | `public/assets/plugins/jquery` |
| Bootstrap Bundle (JS) | 4.6.2 | `public/assets/plugins/bootstrap4` |
| Font Awesome Free | 5.15.4 | `public/assets/plugins/fontawesome` |
| DataTables (core + BS4) | 2.3.8 | `public/assets/plugins/datatables` |
| SweetAlert2 | 11.10.1 | `public/assets/plugins/sweetalert2` |
| Chart.js | 4.4.1 | `public/assets/plugins/chartjs` |
| Select2 | 4.1.0-rc.0 | `public/assets/plugins/select2` |
| Summernote | 0.8.20 | `public/assets/plugins/summernote` |

> **Catatan DataTables:** hanya pustaka inti (core) dan gaya Bootstrap 4 yang dipakai,
> dan keduanya **wajib satu versi** (2.3.8). Ekstensi *Responsive* dan *Buttons*
> sengaja tidak dipasang karena versi yang tersedia tidak kompatibel dengan core
> 2.3.8 (mengakses API internal yang sudah dihapus) sehingga menyebabkan galat
> JavaScript dan indikator "Memuat data..." yang menggantung. Fungsi ekspor/filter
> pada aplikasi memakai tautan sisi server, bukan tombol DataTables. Versi pustaka
> diperiksa otomatis oleh `tests/uji-aset.php`.

Pustaka PHP (ekspor laporan):

| Pustaka | Versi | Kegunaan |
|---|---|---|
| PhpSpreadsheet | ^5.11 | Ekspor laporan ke format Excel (.xlsx) â€” Fase 6 & 7 |
| dompdf | ^3.1 | Ekspor laporan ke format PDF â€” Fase 6 & 7 |

---

## Struktur Tampilan

| Berkas | Fungsi |
|---|---|
| `app/Views/layouts/main.php` | Layout utama AdminLTE untuk seluruh halaman setelah masuk |
| `app/Views/layouts/public.php` | Layout halaman publik (landing page) |
| `app/Views/layouts/auth.php` | Layout halaman autentikasi (login, ganti kata sandi) |
| `app/Views/components/sidebar.php` | Sidebar dinamis mengikuti peran pengguna |
| `app/Views/components/flash.php` | Pesan sukses/gagal dari session |
| `app/Views/components/empty_state.php` | Tampilan saat data kosong |

Pola view menggunakan mekanisme `extend`/`section` milik CodeIgniter:

```php
<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>
Judul Halaman
<?= $this->endSection() ?>
<?= $this->section('content') ?>
   ... isi halaman ...
<?= $this->endSection() ?>
```

---

## Keamanan yang Telah Diterapkan

| Aspek | Penerapan |
|---|---|
| CSRF | Filter `csrf` diaktifkan global pada `app/Config/Filters.php` (bagian `$globals['before']`). Setiap form POST wajib menyertakan token (`csrf_field()`). Token diuji otomatis: POST tanpa token menghasilkan **403**. |
| Token CSRF untuk AJAX | Meta tag `csrf-token-name`, `csrf-token`, dan `base-url` pada layout utama. `eBelajar.ajax()` pada `public/assets/js/app.js` selalu menyertakan token dan memperbarui token lalu mengulang permintaan bila ditolak (403). Endpoint `/csrf-token` menyediakan token terbaru. |
| Kata sandi | Disimpan sebagai hash `password_hash($password, PASSWORD_DEFAULT)` dan diverifikasi dengan `password_verify()`. Kata sandi asli tidak pernah disimpan. |
| Wajib ganti kata sandi | Kolom `users.must_change_password`. Filter `wajibganti` mengarahkan pengguna ke halaman ganti kata sandi sampai flag dilepas. Berlaku untuk akun administrator awal, hasil impor, dan hasil reset kata sandi. |
| Sesi | `session()->regenerate(true)` dijalankan setiap kali login berhasil (mitigasi session fixation). Sesi dimusnahkan saat logout. |
| Logout | Hanya dapat dilakukan melalui metode **POST** (form pada layout). GET /logout diarahkan ke halaman masuk tanpa mengakhiri sesi. |
| Otorisasi | Filter `AuthFilter` (harus login), `RoleFilter` (harus sesuai peran â†’ 403), dan `MustChangePasswordFilter` dipasang pada grup rute `/admin`, `/guru`, `/siswa`, `/penilai`. |
| Brute force | Pembatasan percobaan login maksimal 5 kali per menit per kombinasi nama pengguna dan alamat IP (Throttler). |
| Unggahan | Validasi tipe (JPG/PNG/WEBP) dan ukuran (maksimal 2 MB untuk foto, 5 MB untuk lampiran) pada `UnggahService`, nama berkas acak, folder terpisah (profil dan materi), serta `.htaccess` yang menolak eksekusi skrip di `public/uploads`. |
| Isi materi (XSS) | Isi HTML dari editor Summernote **selalu dibersihkan di server** dengan HTMLPurifier sebelum disimpan (`SanitasiHtmlService`). Tag di luar daftar putih, atribut peristiwa (`onclick`, `onerror`), dan alamat `javascript:` dibuang. |
| Video | Hanya tautan YouTube yang diterima. ID video diambil dan video ditampilkan melalui `youtube-nocookie.com` (`YoutubeService`). |
| Data demo | Kolom `is_demo` menandai seluruh data contoh. `php spark demo:bersihkan` hanya menghapus baris `is_demo = 1` sehingga data asli (impor dan data asli) tidak pernah tersentuh. |
| Unggahan Excel | Nilai sel bertipe teks ditulis eksplisit sebagai teks (`DataType::TYPE_STRING`) dan diberi awalan tanda kutip bila diawali `=`, `+`, `-`, atau `@`, sehingga tidak pernah dieksekusi sebagai formula. |
| Validasi unik saat ubah data | Aturan `is_unique` pada seluruh model dibangun memakai **id record yang sedang diubah** (contoh: `is_unique[kelas.nama,id,{$abaikan}]`), bukan placeholder `{id}` yang tidak terisi. Dengan demikian ubah data tanpa mengganti kolom unik berhasil, sedangkan nilai milik record lain tetap ditolak. |
| Overlay proses | Overlay `#overlay-proses` hanya ditampilkan pada formulir POST yang benar-benar memproses data, dan selalu ditutup pada semua jalur: halaman selesai dimuat, permintaan AJAX selesai/gagal, halaman dipulihkan dari bfcache (`pageshow` + `persisted`), dan pengaman waktu 15 detik dengan pesan galat jelas. |
| Teks konfirmasi | Konfirmasi berbasis atribut (`data-konfirmasi-judul`, `data-konfirmasi-teks`, `data-konfirmasi-tombol`, `data-konfirmasi-ikon`, `data-konfirmasi-warna`). Kata "akan dihapus" dan tombol "Ya, Hapus" hanya dipakai untuk aksi hapus sungguhan (`data-aksi="hapus"`). |
| Keluaran | Seluruh data dinamis di-escape dengan `esc()` pada view. |
| Basis data | Seluruh query memakai Model/Query Builder tanpa SQL mentah dari input pengguna. |

