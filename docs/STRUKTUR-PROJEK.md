# Struktur Proyek — E-Belajar SDK Bombo

Dokumen ini menjelaskan struktur folder proyek, tanggung jawab tiap folder, serta
konvensi penamaan yang digunakan sepanjang pengembangan (Fase 1 s.d. Fase 9).

```
e-belajar-sdk-bombo/
├── app/
│   ├── Config/                  # Konfigurasi aplikasi (App, Database, Routes, Filters, dll.)
│   ├── Controllers/             # Controller per peran
│   │   ├── Admin/               # Modul Admin (master data, laporan, pengaturan)
│   │   ├── Guru/                # Modul Guru (materi, soal, kuis, hasil belajar)
│   │   ├── Siswa/               # Modul Siswa (belajar, latihan, pre-test, post-test)
│   │   ├── Penilai/             # Modul Penilai (angket validasi)
│   │   ├── Auth/                # Controller autentikasi bersama (login/logout)
│   │   ├── BaseController.php   # Controller dasar (session, helper, renderer)
│   │   └── HomeController.php   # Halaman publik
│   ├── Database/
│   │   ├── Migrations/          # Migrationbasis data (Fase 2)
│   │   └── Seeds/               # Seeder data awal & data contoh (Fase 2)
│   ├── Filters/                 # Filter autentikasi & hak akses per role (Fase 2)
│   ├── Helpers/                 # Helper kustom (auth, menu)
│   ├── Language/id/             # Pesan validasi/error Bahasa Indonesia
│   ├── Libraries/               # Library khusus (layanan ekspor, dll.)
│   ├── Models/                  # Model basis data (allowedFields, validasi, relasi)
│   ├── Services/                # Logika bisnis bersama (N-Gain, kelayakan, ekspor)
│   ├── Validation/              # Rules validasi khusus
│   └── Views/
│       ├── layouts/             # Layout: main (AdminLTE), public, auth
│       ├── components/          # Komponen view yang dapat dipakai ulang
│       ├── admin/  guru/  siswa/  penilai/   # View per area
│       ├── auth/                # Halaman masuk
│       └── errors/              # Halaman error
├── docs/                        # Dokumentasi proyek (ERD, struktur, panduan)
├── public/                      # Document root web
│   ├── .htaccess                # Rewrite URL (opsional; index.php tetap dapat dipakai)
│   ├── index.php                # Entry point
│   ├── assets/
│   │   ├── adminlte/            # AdminLTE 3.2 (CSS & JS) — disalin lokal
│   │   ├── plugins/             # Plugin: DataTables, SweetAlert2, Chart.js, Select2, Summernote
│   │   ├── css/                 # Kustomisasi tampilan aplikasi (app.css, student.css)
│   │   └── js/                  # Helper JavaScript aplikasi (app.js)
│   └── uploads/                 # Berkas unggahan (materi, soal, profil, angket)
├── tests/                       # Pengujian otomatis (PHPUnit)
├── writable/                    # Cache, session, log (harus writable)
├── .env                         # Konfigurasi lokal (tidak di-commit)
├── env                          # Contoh konfigurasi
├── composer.json                # Dependensi aplikasi
└── spark                        # CLI CodeIgniter
```

---

## Konvensi Penamaan

| Jenis | Aturan | Contoh |
|---|---|---|
| Controller | PascalCase + suffix `Controller` | `MateriController.php` |
| Model | PascalCase (biasanya bentuk jamak) | `MateriModel.php`, `SoalModel.php` |
| Migration | Urutan kronologis + nama tabel | `2026-01-01-00001_Create_Users_Table.php` |
| Seeder | PascalCase | `DatabaseSeeder.php`, `MasterDataSeeder.php` |
| View | huruf kecil + garis bawah | `materi/index.php`, `siswa/dashboard.php` |
| Route group | huruf kecil per area | `admin`, `guru`, `siswa`, `penilai` |
| Helper | snake_case + suffix `_helper` | `menu_helper.php` |
| Service | PascalCase + suffix `Service` | `EfektivitasService.php` |

---

## Aturan Separator URL

- Prefix area sesuai peran: `/admin`, `/guru`, `/siswa`, `/penilai`.
- Rute autentikasi berada di luar prefix area: `/login`, `/logout`, `/ganti-password`.
- Seluruh rute area dilindungi filter `auth` + filter `role` (Fase 2).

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
| DataTables (+BS4, Responsive, Buttons) | 2.3.8 / 2.3.0 / 2.4.3 | `public/assets/plugins/datatables` |
| SweetAlert2 | 11.10.1 | `public/assets/plugins/sweetalert2` |
| Chart.js | 4.4.1 | `public/assets/plugins/chartjs` |
| Select2 | 4.1.0-rc.0 | `public/assets/plugins/select2` |
| Summernote | 0.8.20 | `public/assets/plugins/summernote` |
| JSZip (ekspor Excel DataTables) | 3.10.1 | `public/assets/plugins/jszip` |

Pustaka PHP (ekspor laporan):

| Pustaka | Versi | Kegunaan |
|---|---|---|
| PhpSpreadsheet | ^1.29 | Ekspor laporan ke format Excel (.xlsx) — Fase 6 & 7 |
| dompdf | ^3.1 | Ekspor laporan ke format PDF — Fase 6 & 7 |

---

## Struktur Tampilan

| Berkas | Fungsi |
|---|---|
| `app/Views/layouts/main.php` | Layout utama AdminLTE untuk seluruh halaman setelah masuk |
| `app/Views/layouts/public.php` | Layout halaman publik (landing page) |
| `app/Views/layouts/auth.php` | Layout halaman autentikasi (login, ganti password) |
| `app/Views/components/sidebar.php` | Sidebar dinamis mengikuti peran pengguna |
| `app/Views/components/flash.php` | Pesan sukses/gagal dari session |
| `app/Views/components/empty_state.php` | Tampilan saat data kosong |

Pola view menggunakan mekanisme `extend`/`section` milik CodeIgniter:

```php
<?= $this->extend('layouts/main') ?>
<?= $this->section('title', 'Judul Halaman') ?>
<?= $this->section('content') ?>
   ... isi halaman ...
<?= $this->endSection() ?>
```
