# E-Belajar SDK Bombo

Aplikasi Pembelajaran Berbasis Teknologi Digital untuk Meningkatkan Kualitas
Pembelajaran pada **SD Katolik Bombo** (Sumba Barat Daya, NTT).

Aplikasi ini dipakai oleh guru, siswa, dan pengelola sekolah untuk menyiapkan
materi, melaksanakan latihan, serta memantau perkembangan belajar.

---

## Teknologi

| Komponen | Versi / Keterangan |
|---|---|
| PHP | 8.2+ (diuji pada PHP 8.4) |
| CodeIgniter | 4.7.x |
| Basis data | MySQL 8 / MariaDB 10.4+ |
| Antarmuka | AdminLTE 3.2 (Bootstrap 4) — disalin lokal, tanpa build tool Node |
| Plugin | DataTables, SweetAlert2, Chart.js, Select2, Summernote |
| Sanitasi HTML | HTMLPurifier 4.19 (pencegahan XSS pada isi materi) |
| Ekspor laporan | PhpSpreadsheet (Excel) & dompdf (PDF) |

## Peran Pengguna

1. **Admin** — mengelola seluruh data master, akun, dan laporan.
2. **Guru** — mengelola materi, bank soal, kuis, serta melihat hasil siswa.
3. **Siswa** — belajar materi, mengerjakan latihan/pre-test/post-test, melihat nilai.
4. **Penilai** (Ahli Materi & Ahli Media) — mengisi angket validasi.

---

## Instalasi Cepat

```bash
# 1. Install dependensi
composer install

# 2. Siapkan konfigurasi
copy env .env            # Windows
cp env .env              # Linux/macOS
php spark key:generate

# 3. Sesuaikan kredensial basis data pada .env
#    database.default.hostname = 127.0.0.1
#    database.default.database = ebelajar_sdk_bombo
#    database.default.username = root
#    database.default.password =

# 4. Buat basis data, jalankan migration, dan isi data awal
php spark db:create ebelajar_sdk_bombo
php spark migrate
php spark db:seed DatabaseSeeder

# 5. Jalankan server pengembangan
php spark serve
```

Buka `http://localhost:8080/` pada browser.

> Catatan: CodeIgniter lebih mengutamakan variabel lingkungan sistem (OS environment)
> daripada nilai pada `.env`. Bila variabel `database.default.*` sudah diset pada
> sistem, nilainya yang digunakan.

> Untuk pembaruan skema gunakan `php spark migrate`. Perintah
> `php spark migrate:refresh` dan `php spark migrate:rollback` mengubah struktur
> basis data dan dapat menghapus data. Cadangkan basis data terlebih dahulu.
>
> Sesi login terikat pada `password_hash` akun. Setelah `migrate:refresh` +
> `db:seed`, seluruh pengguna otomatis keluar karena sidik jari sesi tidak lagi
> cocok dengan akun di basis data.

## Data Produksi dan Data Demo

| Jenis | Seeder | Isi |
|---|---|---|
| Produksi | `ProduksiSeeder` | Profil sekolah, tahun ajaran, kategori kelayakan, kelas 1–6, mata pelajaran |
| Demo | `DemoSeeder` | Akun administrator demo, guru, siswa, materi, soal, kuis, KKTP, pengampu, angket beserta responden contoh |

`ProduksiSeeder` **tidak membuat akun pengguna**. Setelah migrasi dan seeder,
akun administrator dibuat secara interaktif oleh pengelola server:

```bash
php spark migrate
php spark db:seed ProduksiSeeder
php spark user:buat-admin
```

Seluruh baris yang dibuat `DemoSeeder` ditandai `is_demo = 1`. Perintah berikut
hanya menghapus baris bertanda tersebut, sehingga data asli (hasil impor
guru/siswa dan data asli) tidak pernah tersentuh:

```bash
php spark demo:bersihkan --dry-run   # pratinjau jumlah baris, tanpa menghapus
php spark demo:bersihkan             # pratinjau + konfirmasi
php spark demo:bersihkan --force     # tanpa konfirmasi (setelah pratinjau)
```

## Impor Data Sekolah (Guru dan Rombel)

Data guru dan rombel dari Dapodik diimpor melalui perintah CLI. Berkas CSV
**tidak disimpan di repositori** dan tidak ikut paket deploy. Salin sendiri
berkas sumber ke `writable/import/`:

```text
writable/import/
├── guru.csv
└── rombel.csv
```

`guru.csv` minimal memuat kolom `no, nama_lengkap, gelar_belakang,
jenis_kelamin, nuptk, nip, status_kepegawaian, jabatan, wali_kelas_rombel`.
`rombel.csv` minimal memuat `no, nama_rombel, tingkat, jumlah_laki,
jumlah_perempuan, jumlah_total, wali_kelas, kurikulum, ruangan`. Semua nilai
dibaca sebagai teks sehingga NIP/NUPTK berawalan nol tetap utuh. Jumlah siswa
pada CSV hanya informasi dan **tidak** diimpor.

```bash
# Pratinjau: tidak menulis apa pun dan menyamarkan NIP/NUPTK
php spark data-sekolah:impor --dry-run

# Impor guru lalu rombel dalam satu transaksi (konfirmasi interaktif)
php spark data-sekolah:impor

# Hanya salah satu bagian, folder lain, dan pengampu wali (opsional)
php spark data-sekolah:impor --guru
php spark data-sekolah:impor --rombel --folder /path/ke/csv
php spark data-sekolah:impor --pengampu-wali
```

Ketentuan impor:

- Guru diimpor lebih dahulu, lalu rombel, dalam **satu transaksi**. Bila ada
  baris yang gagal disimpan, seluruh perubahan dibatalkan (rollback).
- Kunci guru adalah NUPTK bila tersedia; tanpa NUPTK dipakai nama tanpa gelar.
  Kunci rombel adalah nama kelas yang sudah dinormalkan: `3`/`3b` menjadi
  `3A`/`3B`, `4`/`4b` menjadi `4A`/`4B`, dan seterusnya; Kelas 1 dan 2 tetap.
- Kelas `3` s.d. `6` yang sudah ada diubah namanya menjadi `3A` s.d. `6A`
  dengan ID tetap; `3B` s.d. `6B` dibuat baru. Relasi siswa, kuis, dan
  pengampu tidak berubah karena rename mempertahankan ID kelas.
- Ruangan dinormalkan (`Ruang 3b` menjadi `Ruang 3B`), kurikulum disimpan,
  dan wali kelas dihubungkan melalui `kelas.wali_kelas_id`.
- Guru yang sudah memiliki akun **tidak** diganti nama pengguna maupun kata
  sandinya; hanya data guru yang dilengkapi. Guru baru mendapat akun dengan
  pola `kata1.kataakhir` (huruf kecil), kata sandi acak,
  `email = NULL`, dan `must_change_password = 1`.
- `--pengampu-wali` **tidak aktif secara bawaan**. Bila diaktifkan, wali kelas
  menjadi pengampu semua mata pelajaran di kelasnya pada tahun ajaran aktif.
  Impor ulang tidak menambah baris pengampu ganda.
- Impor ulang idempoten: guru, rombel, dan pengampu yang sudah ada tidak
  diduplikasi. Tahun ajaran aktif harus ditetapkan sebelum impor rombel.

Kartu login untuk guru baru ditulis sebagai PDF sementara di
`writable/kredensial/`. Terminal hanya mencetak **jalur** berkas, bukan kata
sandi. Cetak, bagikan, lalu hapus segera; `php spark kredensial:bersihkan`
(atau jadwal 5 menit) menghapus berkas `.txt` dan `.pdf` yang lebih lama dari
15 menit.

> Pada produksi, konfirmasi interaktif wajib dijawab. Opsi `--ya` hanya
> diterima bila nama basis data berakhiran `_test` (basis data uji).

## Impor Data Siswa (Dapodik)

Data siswa dari ekspor Excel Dapodik dimuat melalui seeder khusus. Berkas
**tidak disimpan di repositori** dan tidak ikut paket deploy. Salin sendiri
berkas sumber ke `writable/import/siswa.xlsx`, atau tunjuk jalur lain melalui
environment variable `SISWA_DAPODIK_XLSX`.

Prasyarat:

- Migration dan `ProduksiSeeder` sudah dijalankan.
- Kelas tujuan sudah tersedia. Setelah impor rombel, kelas bernama `1`, `2`,
  `3A`–`6A`, dan `3B`–`6B` harus ada. Bila ada kelas tujuan yang belum
  tersedia, seeder berhenti sebelum menulis apa pun.

```bash
php spark db:seed SiswaDapodikSeeder
```

Ketentuan impor siswa:

- Header boleh berada di baris mana pun dalam 15 baris pertama. Kolom
  dikenali dari namanya: `Nama`/`Nama Lengkap`, `NIPD`/`NIS`, `NISN`, `NIK`,
  `Agama`, `Nama Ayah`/`Ayah`, `Nama Ibu`/`Ibu`, `JK`/`Jenis Kelamin`,
  `Tempat Lahir`, `Tanggal Lahir`, `Alamat`, `Nomor HP`, dan `Kelas`.
- Semua nilai dibaca sebagai teks sehingga NIPD/NISN/NIK berawalan nol tetap
  utuh. NIK hanya disimpan bila tepat 16 digit.
- NISN unik bila diisi. Baris tanpa NISN **tetap diimpor** dengan NIPD sebagai
  identitas sementara: kolom `nisn` dibiarkan `NULL` dan ringkasan seeder
  menampilkan jumlahnya. Lengkapi NISN di berkas lalu jalankan seeder ulang.
- Kelas dinormalkan: `Kelas 3`/`3b` menjadi `3A`/`3B`, `Kelas 4`/`4b` menjadi
  `4A`/`4B`, dan seterusnya. Kelas 1 dan 2 tetap.
- Khusus `Kelas 6` tanpa sufiks, siswa dibagi merata secara alfabetis: paruh
  pertama ke `6A`, paruh kedua ke `6B`. Bila `6B` belum tersedia, semua masuk
  `6A`.
- NIK, agama, serta nama ayah dan ibu diimpor bila kolomnya tersedia.
- Impor ulang idempoten berdasarkan NISN (atau NIPD bila NISN kosong): data
  siswa dilengkapi, sedangkan akun yang sudah ada tidak diganti nama pengguna
  maupun kata sandinya.
- Akun siswa baru memakai NISN sebagai nama pengguna, atau NIPD bila NISN
  kosong, dengan kata sandi acak.
  Kata sandi hanya ditulis ke kartu login PDF sementara di
  `writable/kredensial/`; terminal hanya mencetak **jalur** berkas. Cetak,
  bagikan, lalu hapus; `php spark kredensial:bersihkan` menghapus berkas yang
  lebih lama dari 15 menit.

## Akun Demo (khusus development/testing)

`DemoSeeder` membuat akun contoh (administrator, guru, siswa, dan penilai)
hanya pada lingkungan development/testing. Kredensial bawaan tidak
dicantumkan pada dokumentasi ini dan **tidak boleh dipakai pada produksi**.
Gunakan `php spark user:reset-sandi` bila perlu mengatur ulang kata sandi
akun demo.

## Alur Kata Sandi (Keamanan)

1. **Pembuatan akun** (formulir atau impor Excel): `AkunService` membuat kata sandi
   acak di memori, menyimpannya **sebagai hash** (`PASSWORD_DEFAULT`) pada tabel
   `users`, dan mengembalikannya ke pemanggil. Kata sandi asli tidak pernah
   ditulis ke tabel mana pun dan tidak pernah ditulis ke berkas log.
2. **Penayangan**: kata sandi baru ditampilkan **satu kali** pada halaman
   kredensial khusus (token sesi berumur 15 menit). Halaman tersebut juga
   menyediakan **kartu login PDF** untuk dibagikan kepada pengguna.
3. **Reset kata sandi** oleh administrator: alur sama — hash baru disimpan dan
   kredensial ditampilkan satu kali pada halaman kredensial.
4. **Cetak daftar akun**: berkas PDF dan Excel daftar akun **tidak memuat kata sandi**
   sama sekali. Daftar hanya berisi nama pengguna, nama lengkap, peran, dan status.
5. **Kebijakan sandi**: staf (admin, guru, penilai) minimal 8 karakter, wajib
   memuat huruf dan angka, serta tidak boleh kata sandi umum. Siswa memakai kata
   sandi acak huruf kecil + angka yang mudah diketik.
6. **Wajib ganti kata sandi** mengikuti peran (pengaturan `wajib_ganti_sandi_*`):
   admin, guru, dan penilai wajib mengganti; siswa tidak wajib (dapat diaktifkan
   administrator melalui menu Pengaturan pada Fase 8).

## Modul yang Tersedia

| Fase | Modul | Status |
|---|---|---|
| 1 | Setup proyek, konfigurasi, layout AdminLTE, ERD | Selesai |
| 2 | Migration (25 tabel), seeder, autentikasi, filter role, dasbor | Selesai |
| 3 | **Modul A** — master data: tahun ajaran, kelas, mata pelajaran, guru, siswa, pengampu, KKTP/KKM, akun pengguna, impor Excel, ekspor & cetak daftar akun | Selesai |
| 4 | **Modul B & E** — materi pembelajaran (guru dan siswa) dan laporan aktivitas belajar | Selesai |
| 4.1 | Perbaikan: validasi unik saat ubah data, overlay proses, teks konfirmasi berbasis atribut, dan perbaikan pustaka DataTables (indikator "Memuat data..." yang menggantung) | Selesai |
| 5 | Modul C & D — bank soal, kuis, pre-test, post-test, pengerjaan, dan hasil | Selesai (5A–5D) |
| 6 | Modul F — efektivitas belajar (N-Gain, ketuntasan, ekspor) | Selesai |
| 7 | Modul G — angket kelayakan | Selesai |
| 8 | Modul H & I — dasbor akhir, pengaturan, backup | Selesai |
| 9 | Pengujian, hardening, panduan deploy | Menunggu |

## Aturan Penilaian Asesmen (Fase 5)

Aturan berikut menjadi rujukan bersama untuk bank soal, kuis, pre-test, dan
post-test. Aturan yang sama dijelaskan pada komentar migrasi
`2026-01-05-000033` s.d. `2026-01-05-000035` dan pada `docs/ERD.md` bagian 4.

### Tipe soal dan kunci jawaban

| Tipe soal | Jumlah opsi | Aturan kunci |
|---|---|---|
| `pilihan_ganda` | 4 (A–D) | Tepat satu opsi bertanda kunci |
| `benar_salah` | 2 | Tepat satu opsi bertanda kunci |
| `isian` | 0 | Minimal satu kunci pada tabel `soal_kunci` |
| `esai` | 0 | Tanpa kunci; dinilai guru dengan skor 0..`bobot` |

- Kunci isian dinormalisasi: **trim**, **huruf kecil**, dan **spasi ganda
  dirapatkan** sebelum disimpan maupun dibandingkan.
- Kunci dan opsi soal **tidak boleh diubah** bila soal tersebut sudah dipakai
  pada kuis yang sudah memiliki percobaan siswa. Penjaga ini berada di level
  Model (bukan hanya di antarmuka).

### Skor dan nilai akhir

1. **Skor yang berlaku** untuk sebuah soal pada sebuah kuis adalah
   `kuis_soal.skor`.
2. `kuis.skor_per_soal` **hanya nilai bawaan** — bukan penentu nilai.
   `soal.bobot` (poin maksimal soal) menjadi nilai bawaan `kuis_soal.skor`
   ketika soal ditambahkan ke sebuah kuis.
3. Skor setiap jawaban tersimpan pada `percobaan_jawaban.skor` (skor otomatis
   maupun skor esai dari guru). **Tidak ada** kolom `nilai_otomatis` maupun
   `nilai_esai` pada tabel `percobaan`.
4. Nilai akhir percobaan = **(poin diperoleh / total poin) × 100**, 2 desimal.
   - Poin diperoleh = jumlah `percobaan_jawaban.skor`.
   - Total poin = jumlah `kuis_soal.skor` untuk soal-soal pada kuis tersebut.
5. Nilai percobaan **dihitung ulang** setiap kali guru menilai esai.
6. Bila seorang siswa melakukan beberapa percobaan, nilai yang dipakai adalah
   **nilai tertinggi**.
7. `kuis.tahun_ajaran_id` **wajib** diisi (ON DELETE RESTRICT).

### Tenggat percobaan

Tenggat percobaan adalah waktu yang **lebih awal** antara
(`started_at` + `kuis.durasi_menit`) dan `kuis.tanggal_selesai`. Tenggat yang
berlaku saat percobaan dimulai disimpan pada `percobaan.batas_waktu` agar
tetap konsisten walaupun data kuis berubah.

### Pencatatan jawaban

- Jawaban siswa mengacu ke `soal_opsi.id` (`opsi_id`), **bukan** huruf label
  yang tampil.
- `percobaan_jawaban.urutan_soal` dan `percobaan_jawaban.urutan_opsi`
  menyimpan urutan soal dan opsi **per percobaan**, sehingga urutan tetap
  sama ketika halaman dimuat ulang atau dilanjutkan.

### Penerapan aturan (Fase 5B–5D)

| Ketentuan | Tempat penerapan |
|---|---|
| Validasi per tipe soal | `App\Models\SoalModel::validasiTipe()` |
| Normalisasi kunci dan jawaban isian | `App\Models\SoalKunciModel::normalisasi()` dan `setara()` |
| Seluruh penulisan bank soal | `App\Services\SoalService` (dijaga oleh `tests/uji-aturan-tulis.php`) |
| Kuncian soal yang sudah dipakai | `App\Models\SoalModel::terkunci()` dan `App\Services\SoalService` |
| Kuncian kuis dan komposisi soal | `App\Models\KuisModel::terkunci()` dan `App\Services\SoalService` |
| Tenggat percobaan | `App\Models\PercobaanModel::hitungBatasWaktu()` (zona waktu aplikasi, tanpa `NOW()` MySQL) |
| Mulai percobaan (atomik) | `App\Services\PercobaanService::mulaiPercobaan()` (transaksi + `SELECT ... FOR UPDATE`) |
| Lembar jawaban dan urutan soal/opsi | `App\Services\PercobaanService::siapkanLembarJawaban()` |
| Autosave jawaban | `App\Services\PercobaanService::simpanJawaban()` (upsert pada batasan UNIQUE) |
| Penutupan malas | `App\Services\PercobaanService::tutupPercobaanTerlambat()` dan perintah `php spark percobaan:tutup` |
| Penilaian esai | `App\Services\PercobaanService::nilaiJawabanEsai()` |
| Nilai akhir dan nilai tertinggi | `App\Services\PerhitunganNilaiService` dan `App\Models\PercobaanModel::nilaiTertinggi()` |

### Alur bank soal dan kuis (Fase 5C–5D)

- **Guru** mengelola bank soal pada menu *Bank Soal* dan kuis pada menu
  *Kuis & Asesmen*. Komposisi soal (`kuis_soal`) diatur pada halaman kuis,
  termasuk urutan dan skor tiap soal.
- Kuis hanya dapat dipublikasikan setelah memiliki soal dan aturan pasangan
  pre-test/post-test terpenuhi. Kuis yang sudah memiliki percobaan siswa
  terkunci: mapel, kelas, jenis, pasangan, dan komposisi soal tidak dapat
  diubah.
- **Siswa** membuka *Latihan & Ujian*, memilih kuis sesuai kelasnya, lalu
  mengerjakan dengan Autosave. Sisa waktu dihitung dari
  `percobaan.batas_waktu`; jawaban ditolak setelah waktu habis.
- Hasil siswa mengikuti `kuis.tampilkan_hasil`: `tidak` (tidak ditampilkan),
  `segera` (setelah percobaan selesai), atau `setelah` (setelah kuis
  berstatus `selesai` atau melewati `tanggal_selesai`).
- **Guru** menilai jawaban esai pada menu *Hasil Kuis*. Nilai percobaan
  dihitung ulang setiap kali penilaian disimpan, dan status percobaan berubah
  dari `menunggu_penilaian` menjadi `dinilai` setelah seluruh esai dinilai.

### Alur laporan efektivitas (Fase 6)

- **Admin** membuka menu *Laporan → Efektivitas Belajar*; **guru** membuka
  *Evaluasi → Efektivitas Belajar*. Guru hanya melihat kuis post-test miliknya,
  sedangkan admin melihat seluruh pasangan pre-test/post-test.
- Pasangan diambil dari `kuis.pasangan_id` pada post-test. Bila kosong, sistem
  mencari pre-test dengan mapel, kelas, dan tahun ajaran yang sama.
- Nilai pre-test dan post-test mengikuti pengaturan `pilih_nilai_pre` dan
  `pilih_nilai_post`. Hanya percobaan final (`selesai`, `habis_waktu`, `dinilai`)
  yang dihitung; percobaan `menunggu_penilaian` diabaikan.
- N-Gain dihitung dengan rumus `(post − pre) / (100 − pre)` dan dikategorikan
  Tinggi (≥ 0,7), Sedang (≥ 0,3), atau Rendah (< 0,3). Ketuntasan memakai
  `mapel_kktp.nilai_kkm` untuk mapel, kelas, dan tahun ajaran yang sama.
- Halaman menampilkan ringkasan rata-rata, grafik nilai dan sebaran kategori,
  tabel per siswa, serta ekspor **Excel** dan **PDF** sesuai filter.
- Perhitungan dilakukan `App\Services\EfektivitasService` secara real-time
  (tanpa tabel cache) dan diuji oleh `tests/uji-model-fase6.php`.

### Alur angket kelayakan (Fase 7)

- **Admin** membuka menu *Master Data → Angket Kelayakan* untuk mengelola
  instrumen, aspek, dan butir pernyataan. Angket baru berstatus `draft` dan
  hanya dapat diaktifkan setelah memiliki butir.
- Struktur angket (aspek dan butir) serta penghapusan angket **dikunci** setelah
  angket memiliki responden, agar persentase yang sudah dihitung tidak berubah.
- **Penilai** (ahli materi dan ahli media) membuka menu *Validasi → Angket
  Kelayakan*, mengisi skala Likert 1–5, menuliskan saran, dan dapat memilih
  anonim. Satu pengguna hanya dapat mengisi satu angket satu kali.
- Persentase kelayakan dihitung real-time oleh `App\Services\KelayakanService`
  dengan rumus `(total skor aktual / total skor ideal) × 100`. Skor ideal adalah
  jumlah `angket_item.skala_max`; kategori diambil dari tabel
  `kategori_kelayakan`.
- Rekap admin menampilkan persentase gabungan seluruh responden, rata-rata
  persentase per responden, rekap per aspek dan per butir, serta ekspor
  **Excel** (dua sheet: rekap responden dan rekap aspek) dan **PDF**.

### Alur dasbor akhir, pengaturan, dan cadangan (Fase 8)

- **Dasbor admin** menampilkan ringkasan jumlah siswa, guru, materi, kuis, soal,
  percobaan, dan akun; rata-rata serta nilai tertinggi; aktivitas belajar
  14 hari terakhir; distribusi nilai; komposisi pengguna; ringkasan kelayakan
  angket; aktivitas siswa terbaru; dan informasi sistem. Seluruh angka dihitung
  real-time oleh `App\Services\DasborService` tanpa tabel cache.
- **Pengaturan** (menu *Sistem → Pengaturan*) menyimpan profil sekolah beserta
  logo, aturan pemilihan nilai pre-test/post-test, kebijakan paksa ganti kata
  sandi per peran, dan CRUD batas `kategori_kelayakan`. Logo disimpan pada
  `public/uploads/pengaturan`; kategori divalidasi agar batas bawah tidak
  melebihi batas atas.
- **Cadangan basis data** (menu *Sistem → Cadangan Basis Data*) membuat berkas
  SQL dari seluruh tabel melalui `App\Services\BackupService`, menyimpannya di
  `writable/backups` (di luar document root), dan mencatatnya pada `db_backup`.
  Berkas dapat diunduh dan dihapus dari antarmuka. **Pemulihan tidak disediakan
  di antarmuka**; berkas `.sql` diimpor manual melalui phpMyAdmin atau CLI agar
  data aktif tidak terhapus tanpa sengaja.

## Pengujian Otomatis

Skrip uji otomatis berada pada folder `tests/` dan dapat dijalankan ulang dengan satu
perintah. Hasilnya dapat dipakai sebagai bukti pengujian.

Sebelum menjalankan pertama kali, salin contoh konfigurasi uji. Berkas
`.env.testing` tidak disimpan di repositori karena dapat berisi kredensial
basis data lokal:

```powershell
Copy-Item .env.testing.example .env.testing
# lalu isi placeholder <user_uji>, <sandi_uji>, dan <kunci_enkripsi_uji>
```

```bash
# Prasyarat: PHP, MySQL, dan .env.testing yang sudah diisi
powershell -ExecutionPolicy Bypass -File tests\run-tests.ps1
```

`tests/run-tests.ps1` hanya memakai basis data uji berakhiran `_test`,
menolak berjalan bila `database.defaultGroup` bukan `tests`, dan mencetak
tabel ringkasan otomatis (nama skrip, jumlah pemeriksaan, gagal, status,
serta total) di akhir proses.

| Skrip | Fase | Cakupan |
|---|---|---|
| `tests/uji-fase2.ps1` | 2 | Autentikasi, CSRF, filter role, sesi, logout |
| `tests/uji-fase3.ps1` | 3 | Master data (CRUD, validasi, impor, ekspor, FK) |
| `tests/uji-fase4.ps1` | 4 | Materi (pembatasan pengampu, filter kelas halaman ubah, navlink aktif, header dinamis, sanitasi XSS, video YouTube empat format, kotak video tidak valid, pesan offline), aktivitas belajar, pembuktian `demo:bersihkan` |
| `tests/uji-fase41.ps1` | 4.1 | Validasi unik saat ubah data, overlay proses, konfirmasi berbasis atribut |
| `tests/uji-view-konfirmasi.php` | 4.1 | Uji statis konsistensi teks konfirmasi pada seluruh view |
| `tests/uji-skema.php` | 5A | Uji skema: kolom, ENUM, dan aturan kunci asing hasil Fase 5A |
| `tests/uji-fase5.ps1` | 5B | Uji bank soal dan asesmen: penilaian tiap tipe soal, normalisasi isian, kuncian soal terkunci, batas percobaan, klik ganda, autosave setelah waktu habis, penutupan malas, nilai tertinggi |
| `tests/uji-model-fase5cd.php` | 5C–5D | Uji model/service: aturan kuis, tenggat dan sisa waktu, permutasi opsi, urutan soal/opsi permanen, penyembunyian kunci, validasi Autosave, kuncian kuis, penilaian esai, dan status kuis |
| `tests/uji-fase5cd.ps1` | 5C–5D | Uji HTTP: CRUD soal guru, komposisi dan publikasi kuis, pengerjaan siswa (mulai, Autosave, kumpulkan), aturan `tampilkan_hasil`, serta rekap dan rincian hasil guru |
| `tests/uji-model-fase6.php` | 6 | Uji model/service: rumus N-Gain, kategori, pemilihan nilai pre/post, pencarian pasangan, rekap per siswa, KKM, ringkasan, dan pembatasan guru |
| `tests/uji-fase6.ps1` | 6 | Uji HTTP: halaman efektivitas admin/guru, filter pasangan, tampilan N-Gain dan ketuntasan, grafik, serta ekspor Excel/PDF |
| `tests/uji-model-fase7.php` | 7 | Uji model/service: rumus kelayakan, pembagian nol, batas kategori, rekap responden/aspek/butir, hasil responden, validasi skor, penolakan angket tidak valid, dan pencegahan pengisian ganda |
| `tests/uji-fase7.ps1` | 7 | Uji HTTP: pengelolaan angket/aspek/butir admin, perubahan status, pengisian penilai, pengisian ganda, rekap, ekspor Excel/PDF, dan pembatasan peran |
| `tests/uji-model-fase8.php` | 8 | Uji model/service: ringkasan dasbor, grafik aktivitas, distribusi nilai, komposisi pengguna, ringkasan kelayakan, aktivitas terbaru, informasi sistem, pembuatan/pengunduhan/penghapusan cadangan, penolakan path traversal, aturan nilai, dan kategori kelayakan |
| `tests/uji-fase8.ps1` | 8 | Uji HTTP: dasbor akhir, menu Sistem, profil sekolah dan logo, aturan nilai serta kata sandi, CRUD kategori kelayakan, pembuatan/unduhan/penghapusan cadangan SQL, dan pembatasan peran |
| `tests/uji-publik.php` | C | Landing dan halaman masuk: identitas dari Pengaturan, kontak kondisional, meta/OG/favicon, CSS/JS ringan, serta gerbang sitemap |
| `tests/uji-kredensial-bersihkan.php` | C | Perintah `kredensial:bersihkan`: berkas `.txt`/`.pdf` kedaluwarsa dihapus, berkas baru/non-txt-pdf/subfolder dipertahankan, mode `--uji` tidak menghapus |
| `tests/uji-override-migrasi.php` | C | Override kredensial migrasi: `.env` sementara terbukti dipakai, `env VAR=...` terbukti diabaikan, `.env` dipulihkan dan hash diperiksa |
| `tests/uji-impor-data-sekolah.ps1` | 3 | Perintah `data-sekolah:impor`: pratinjau tanpa tulis dan masking, pembatalan, impor guru/rombel/akun/wali, rename kelas dan relasi, idempoten, `--guru`/`--rombel`, rollback, `--pengampu-wali`, migrasi 038/039, dan CSV sumber tidak ikut repo/deploy |
| `tests/uji-seeder-siswa-dapodik.ps1` | 3 | Seeder siswa Dapodik: header di baris ke-5, NIPD/NISN berawalan nol, NIK/agama/orang tua, pembagian 6A/6B, siswa tanpa NISN memakai NIPD, normalisasi kelas, baris tidak valid dilewati, akun siswa, kartu login PDF, idempoten, dan preflight kelas tujuan |
| `tests/uji-youtube.php` | 4 | Helper video YouTube: ekstraksi ID dari `watch?v=`, `youtu.be`, `shorts`, `embed`, `live`, `v`, dan parameter `&t=`/`&list=`, penolakan URL tidak valid, URL embed `youtube-nocookie.com`, atribut iframe, pesan offline, tautan `Buka di YouTube`, serta header dan CSP terkait |
| `tests/uji-browser.php` | C | Peramban headless: DataTables benar-benar terinisialisasi, toggle kata sandi, tombol Masuk nonaktif dan berubah menjadi "Memproses...", fokus ke kolom galat |

Rincian skrip tersedia pada `tests/README.md`.

## Halaman Publik dan Pemeliharaan

- **Landing page** dan **halaman masuk** memakai `public/assets/css/publik.css`
  dan `public/assets/js/publik.js` tanpa AdminLTE, Bootstrap, jQuery, atau
  FontAwesome. Identitas sekolah dibaca dari menu **Pengaturan**.
- **Logo resmi** dipakai setelah diunggah melalui Pengaturan. Selama belum ada,
  halaman publik memakai ikon sementara.
- **Sitemap** hanya aktif setelah `app.baseURL` bukan placeholder
  (`localhost`, `127.0.0.1`, `example.`, `<...>`).
- **Kredensial sementara** dibersihkan dengan
  `php spark kredensial:bersihkan` (jadwalkan setiap 5 menit). Berkas tidak
  terhapus otomatis tanpa jadwal.
- **Cadangan produksi**: `tools/backup-produksi.sh` (Linux/cron) dan
  `tools/backup-produksi.ps1` (Windows/Penjadwal Tugas). Skrip `.ps1` sudah
  diuji pada basis data uji; skrip `.sh` belum diuji pada mesin Windows.

Panduan lengkap: `docs/panduan-produksi.md` dan `docs/CHECKLIST_DEPLOY.md`.

## Menjalankan di XAMPP/Laragon

1. Salin folder proyek ke `C:\xampp\htdocs\ebelajar` (atau `C:\laragon\www\ebelajar`).
2. Arahkan document root web server ke folder `public` (opsional; bila tidak
   dimungkinkan, aplikasi tetap berjalan melalui `index.php` di URL).
3. Sesuaikan `app.baseURL` pada `.env`, contoh: `http://localhost/ebelajar/`.
4. Jalankan `php spark migrate` dan `php spark db:seed ProduksiSeeder` dari CLI.

## Dokumentasi

Semua dokumentasi disimpan di folder `docs/` (kecuali `README.md` ini di root
dan `tests/README.md`).

| Berkas | Isi |
|---|---|
| `docs/USER-MANUAL.md` | Panduan pengguna aplikasi portable |
| `docs/INSTALLATION-GUIDE.md` | Panduan instalasi paket portable Windows |
| `docs/ADMINISTRATOR-SOP.md` | SOP administrator |
| `docs/BACKUP-RESTORE-SOP.md` | SOP backup dan restore |
| `docs/RUNTIME-REQUIREMENTS.md` | Persyaratan runtime portable |
| `docs/OFFLINE.md` | Mode offline (jaringan lokal sekolah) |
| `docs/panduan-produksi.md` | Panduan persiapan produksi |
| `docs/CHECKLIST_DEPLOY.md` | Checklist deploy produksi |
| `docs/SCHOOL-DEPLOYMENT-CHECKLIST.md` | Checklist instalasi di sekolah |
| `docs/HANDOVER-CHECKLIST.md` | Checklist serah terima |
| `docs/USER-ACCEPTANCE-TEST.md` | Formulir uji penerimaan pengguna (UAT) |
| `docs/ISSUE-REPORT-TEMPLATE.md` | Template laporan masalah |
| `docs/ERD.md` | Rancangan basis data (26 tabel), relasi, indeks, penanda `is_demo`, aturan penilaian asesmen (Fase 5), rumus N-Gain & kelayakan |
| `docs/STRUKTUR-PROYEK.md` | Struktur folder, konvensi penamaan, daftar pustaka, dan daftar ukuran keamanan |
| `docs/UPDATE-SYSTEM-DESIGN.md` | Desain sistem pembaruan |
| `docs/UPDATE-PROTOCOL.md` | Protokol pembaruan paket |
| `docs/UPDATE-TEST-PLAN.md` | Rencana pengujian pembaruan |
| `docs/UPDATE-SECURITY-REPORT.md` | Laporan keamanan pembaruan |
| `docs/VERSIONING-STRATEGY.md` | Strategi versioning |
| `docs/WINDOWS-CLEAN-TEST-PLAN.md` | Rencana uji Windows bersih |
| `docs/PHASE-10-PILOT-PLAN.md` | Rencana pilot sekolah (Fase 10) |
| `docs/PHASE-8-AUDIT-REPORT.md` | Laporan audit portable runtime Fase 8 (historis) |
| `docs/PHASE-9-ACCEPTANCE-REPORT.md` | Laporan acceptance test Fase 9 (historis) |
| `docs/PHASE7-SUMMARY.md` | Ringkasan packaging Fase 7 (historis) |
| `docs/PHASE2-REPORT.md` | Laporan Fase 2: portable runtime |
| `docs/PHASE4-REPORT.md` | Laporan Fase 4: struktur paket portable |
| `docs/PHASE5-REPORT.md` | Laporan Fase 5: first-run wizard |
| `docs/PORTABLE-AUDIT.md` | Audit portabilitas |
| `docs/VERIFICATION-REPORT.md` | Laporan verifikasi komprehensif (historis) |
| `docs/FINAL-REPORT.md` | Ringkasan akhir perbaikan masalah |
| `docs/laporan-status-masalah1-4.md` | Laporan status perbaikan masalah 1–4 |
| `tests/README.md` | Penjelasan skrip uji otomatis |

## Lisensi

Dikembangkan untuk SD Katolik Bombo.
