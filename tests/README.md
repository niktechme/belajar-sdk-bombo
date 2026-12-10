# Pengujian Otomatis Aplikasi

Skrip uji otomatis menggunakan **PowerShell** (tersedia bawaan pada Windows 10/11)
dan menguji aplikasi yang sedang berjalan melalui HTTP. Hasil pengujian ini
dapat dipakai sebagai bukti pengujian.

## Prasyarat

1. Server pengembangan berjalan:

   ```bash
   php spark serve
   ```

2. Basis data sudah siap:

   ```bash
   php spark migrate
   php spark db:seed DatabaseSeeder
   ```

3. Alamat server dapat diubah melalui variabel lingkungan `E_BASE_URL`
   (bawaan `http://127.0.0.1:8080`).

## Menjalankan

```bash
# Seluruh skrip
powershell -ExecutionPolicy Bypass -File tests\run-tests.ps1

# Skrip tertentu
powershell -ExecutionPolicy Bypass -File tests\uji-fase2.ps1
powershell -ExecutionPolicy Bypass -File tests\uji-fase3.ps1
powershell -ExecutionPolicy Bypass -File tests\uji-fase4.ps1
powershell -ExecutionPolicy Bypass -File tests\uji-fase6.ps1
powershell -ExecutionPolicy Bypass -File tests\uji-fase7.ps1
powershell -ExecutionPolicy Bypass -File tests\uji-fase8.ps1
```

## Daftar Skrip

| Berkas | Fase | Cakupan Uji |
|---|---|---|
| `uji-fase2.ps1` | 2 | Halaman masuk, token CSRF, penolakan POST tanpa token, login gagal/berhasil, filter role (403), sesi dan logout POST, login siswa/guru/penilai |
| `uji-fase3.ps1` | 3 | Sembilan halaman master data, sidebar Master Data, tambah/ubah/hapus kelas, validasi model, penolakan hapus ber-relasi, impor dan ekspor Excel, daftar akun per kelas (PDF/Excel), endpoint token CSRF |
| `uji-fase4.ps1` | 4 | Pembatasan mapel-kelas di server, filter kelas pada halaman ubah materi, navlink sidebar aktif, teks header dinamis sesuai peran, sanitasi HTML (XSS), validasi tautan YouTube, unggah gambar, halaman belajar siswa, tandai dibaca, heartbeat durasi, laporan aktivitas guru/admin, ekspor Excel, pembuktian `demo:bersihkan` hanya menghapus data demo |
| `uji-fase41.ps1` | 4.1 | Validasi unik saat ubah data (6 modul: ubah tanpa mengubah kolom unik berhasil, ubah ke nilai milik record lain ditolak), keberadaan overlay proses, footer aplikasi, dan uji statis konfirmasi view |
| `uji-view-konfirmasi.php` | 4.1 | Uji statis atas seluruh view: setiap konfirmasi memiliki judul/teks sendiri atau ditandai `data-aksi="hapus"`, teks "dihapus"/"Ya, Hapus" hanya pada aksi hapus, dan tautan Lihat/Detail tanpa konfirmasi |
| `uji-aset.php` | 4.1 | Uji statis integritas aset: seluruh berkas JS/CSS yang dirujuk layout ada dan berukuran wajar (menangkap berkas gagal diunduh), CSS dasar DataTables dimuat, versi pustaka DataTables seragam, dan **setiap font yang dirujuk CSS editor (Summernote) tersedia serta dapat diunduh (HTTP 200, ukuran > 0)** |
| `uji-browser.php` | 4.1/C | Uji tampilan berbasis peramban headless (Edge/Chrome): tidak ada galat JavaScript, DataTables benar-benar terinisialisasi (`.dataTables_wrapper`/`.dt-container`), font ikon editor termuat, toggle kata sandi, serta tombol Masuk nonaktif dan berubah menjadi "Memproses..." saat formulir dikirim. Dilewati bila peramban tidak tersedia |
| `uji-skema.php` | 5A | Uji skema basis data Fase 5: keberadaan tabel dan kolom baru (tipe, aturan NULL, nilai bawaan), daftar ENUM (tipe soal, status percobaan, aturan penampilkan hasil), **aturan kunci asing** (RESTRICT/SET NULL/CASCADE sesuai ketentuan), batasan UNIQUE, dan jumlah migrasi Fase 5A |
| `uji-fase5.ps1` | 5B | Uji Fase 5: menjalankan uji model, uji aturan tulis, uji skema, perintah `percobaan:tutup`, serta memastikan halaman siswa tetap berfungsi |
| `uji-model-fase5.php` | 5B | Uji model dan service: **penilaian tiap tipe soal** (pilihan ganda, benar/salah, isian, esai), **normalisasi isian** (trim, huruf kecil, spasi ganda, koma dan titik desimal), **kuncian soal terkunci** (kunci, opsi, jenis, hapus soal, komposisi kuis_soal, dan bobot yang tidak mengubah `kuis_soal.skor`), **batas percobaan**, **klik ganda mulai percobaan**, **autosave ditolak setelah waktu habis**, **penutupan malas**, status menunggu_penilaian, penilaian esai, **nilai tertinggi**, dan validasi pasangan pre-test/post-test |
| `uji-aturan-tulis.php` | 5B | Uji statis aturan penulisan: **seluruh penulisan ke `soal`, `soal_opsi`, `soal_kunci`, dan `kuis_soal` harus melewati `App\Services\SoalService`**. Uji gagal bila terdapat query builder, model, atau query mentah yang menulis ke tabel-tabel tersebut di luar service |
| `uji-fase5cd.ps1` | 5C–5D | Uji HTTP alur lengkap: guru membuat soal dan kuis, menyusun soal, mempublikasikan kuis; siswa melihat, memulai, Autosave, dan mengumpulkan jawaban; aturan `tampilkan_hasil` (`segera`, `setelah`, `tidak`); guru membuka rekap dan rincian hasil. Data uji dibersihkan di akhir |
| `uji-model-fase5cd.php` | 5C–5D | Uji model dan service: aturan kuis (durasi/jumlah soal 0, skor, tanggal), tenggat dan sisa waktu, permutasi opsi, urutan soal/opsi permanen pada `percobaan_jawaban`, penyembunyian kunci saat mengerjakan, validasi Autosave, kuncian kuis, penilaian esai, serta penolakan kuis draft/selesai/di luar jadwal |
| `uji-model-fase6.php` | 6 | Uji model dan service: rumus N-Gain, kategori Tinggi/Sedang/Rendah, pemilihan nilai pre-test/post-test sesuai pengaturan, pencarian pasangan eksplisit dan otomatis, rekap per siswa (nilai, N-Gain, KKM, ketuntasan), ringkasan rata-rata dan distribusi, serta pembatasan data per guru |
| `uji-fase6.ps1` | 6 | Uji HTTP: halaman efektivitas admin dan guru, filter pasangan pre-test/post-test, tampilan nama siswa, N-Gain, kategori, ketuntasan, grafik, serta ekspor Excel dan PDF. Data uji dibersihkan di akhir |
| `uji-model-fase7.php` | 7 | Uji model dan service: rumus kelayakan `(aktual / ideal) × 100`, pembagian nol, batas kategori Sangat Layak s.d. Tidak Layak, rekap responden/aspek/butir, hasil satu responden, validasi kelengkapan dan rentang skor, penolakan angket draf/kelompok non-penilai, pencegahan pengisian ganda, serta daftar dan riwayat penilai; pemeriksaan instrumen AM-01 s.d. AM-04 untuk keempat kelompok responden dan interpretasi dinamis kelompok pada seluruh kategori kelayakan |
| `uji-fase7.ps1` | 7 | Uji HTTP: halaman dan menu angket admin, formulir dan pengelolaan aspek/butir, perubahan status, penghapusan angket tanpa responden, pengisian angket oleh penilai, pengisian ganda, rekap persentase/kategori/saran, ekspor Excel dan PDF, serta pembatasan peran admin/penilai. Data uji dibersihkan di akhir |
| `uji-model-fase8.php` | 8 | Uji model dan service: ringkasan dasbor, grafik aktivitas 14 hari, distribusi nilai, komposisi pengguna, ringkasan kelayakan, aktivitas terbaru, informasi sistem, dump SQL, pembuatan/pendaftaran/pengunduhan/penghapusan cadangan, penolakan path traversal, aturan nilai, kebijakan kata sandi, dan penentuan kategori kelayakan |
| `uji-fase8.ps1` | 8 | Uji HTTP: dasbor akhir (grafik, aktivitas terbaru, informasi sistem, status Fase 8), menu Sistem, profil sekolah beserta validasi, aturan nilai dan kata sandi, CRUD kategori kelayakan, pembuatan/unduhan/penghapusan cadangan SQL, serta pembatasan peran admin. Nilai pengaturan asli dikembalikan dan data uji dibersihkan di akhir |
| `uji-publik.php` | C | Uji HTTP landing dan halaman masuk: identitas sekolah dari Pengaturan, kontak kondisional, meta/OG/favicon/theme-color, CSS/JS ringan tanpa AdminLTE/jQuery, gerbang sitemap, serta kebebasan istilah akademik dan teks pengisi |
| `uji-kredensial-bersihkan.php` | C | Uji perintah `kredensial:bersihkan`: berkas `.txt`/`.pdf` lebih lama dari 15 menit dihapus, berkas baru/non-txt-pdf/subfolder dipertahankan, dan `--uji` tidak menghapus |
| `uji-impor-data-sekolah.ps1` | 3 | Uji perintah `data-sekolah:impor` (pelaksana: `uji-impor-data-sekolah.php`): pratinjau tanpa menulis dan masking NIP/NUPTK, pembatalan konfirmasi, impor guru/rombel/akun/wali, rename kelas dan relasi siswa/kuis, idempoten, `--guru`/`--rombel`, rollback, `--pengampu-wali`, migrasi 038/039 naik-turun, serta CSV sumber tidak ikut repo/deploy |
| `uji-seeder-siswa-dapodik.ps1` | 3 | Uji `SiswaDapodikSeeder` (pelaksana: `uji-seeder-siswa-dapodik.php`): header Dapodik di baris ke-5, NIPD/NISN berawalan nol, NIK/agama/nama orang tua, pembagian `Kelas 6` ke `6A`/`6B`, normalisasi kelas `3b`, siswa tanpa NISN memakai NIPD, baris kelas asing/JK salah/tanggal salah/NISN ganda dilewati, akun siswa, kartu login PDF, idempoten, dan preflight kelas tujuan belum ada |
| `uji-override-migrasi.php` | C | Uji override kredensial migrasi: `.env` sementara dengan kredensial salah ditolak, kredensial benar berhasil, `env VAR=...` terbukti diabaikan, dan `.env` dipulihkan dengan hash SHA-256 yang sama |
| `uji-konfigurasi-produksi.php` | B/C | Uji statis konfigurasi produksi: `.env.example`, CSP report-only, `.htaccess`, robots.txt, halaman error, layout publik/auth ringan, backup `.sh`/`.ps1`, perintah kredensial, dan gerbang sitemap |
| `uji-teks-terlarang.php` | A | Satu pemeriksaan per kata terlarang (bukan per berkas), dengan jumlah berkas dipindai dicetak terpisah |
| `uji-youtube.php` | 4 | Uji helper video YouTube: ekstraksi ID 11 karakter dari `watch?v=`, `youtu.be`, `shorts`, `embed`, `live`, `v`, tautan `&t=`/`&list=`/`?si=`, penolakan host/ID tidak valid, URL embed `youtube-nocookie.com`, markup iframe (referrerpolicy, allow, allowfullscreen, loading, judul), kotak `Video belum tersedia`, tautan `Buka di YouTube`, pemuatan hanya saat online, serta header `Referrer-Policy` dan CSP `frame-src` |

Halaman yang diperiksa `uji-browser.php` berada pada `app/Views/smoke_test.php` dan hanya
terdaftar pada lingkungan pengembangan (`ENVIRONMENT = development` melalui rute
`/uji-halaman`), sehingga tidak tersedia pada hosting sekolah.

## Berkas Bantu

| Berkas | Kegunaan |
|---|---|
| `lib/helper-uji.ps1` | Fungsi HTTP, pengambilan token CSRF, pembacaan isian formulir, dan pelaporan hasil |
| `lib/koneksi.php` | Koneksi basis data untuk skrip pembantu (membaca variabel lingkungan atau `.env`) |
| `lib/bootstrap-ci.php` | Bootstrap CodeIgniter untuk skrip uji yang memakai Model, Service, dan validasi (menggantikan penggunaan mysqli biasa) |
| `lib/data-asli.php` | Membuat dan memeriksa data "asli" (bukan demo) untuk pembuktian `demo:bersihkan` |
| `lib/reset-data-uji.php` | Mengembalikan data uji (kata sandi akun, status wajib ganti sandi, tahun ajaran) ke kondisi awal sebelum setiap skrip dijalankan, serta membersihkan kategori `UJI8%` dan cadangan `uji8-%` |
| `lib/bersihkan-impor-uji.php` | Mengembalikan kelas hasil impor ke `1`–`6`, menghapus guru/akun/pengampu/siswa/kuis sintetis `Uji*` (termasuk siswa `UJI7%` dan siswa tanpa NISN NIPD `9004`), dan menghapus kartu login PDF sisa uji |
| `fixtures/impor-sekolah/guru.csv`, `rombel.csv` | CSV **sintetis** untuk uji impor; tidak berisi data sekolah asli dan tidak dipakai aplikasi |
| `lib/reset-admin.php` | Mengembalikan kata sandi akun administrator ke `admin123` |

## Catatan

- Setiap skrip dijalankan setelah `php spark cache:clear` dan
  `php tests/lib/reset-data-uji.php`, sehingga hasil uji tidak bergantung pada
  skrip yang dijalankan sebelumnya.
- Skrip `uji-fase2.ps1` dan `uji-fase3.ps1` mengubah kata sandi akun
  `admin` menjadi `admin1234`. Skrip runner mengembalikan kata sandi tersebut
  ke `admin123` sebelum skrip berikutnya dijalankan.
- Skrip `uji-fase4.ps1` menghapus seluruh data demo pada langkah terakhir,
  kemudian memuat ulang data demo (`php spark db:seed DemoSeeder`) agar skrip
  dapat dijalankan berulang.
- Data uji yang dibuat skrip ditandai `is_demo = 0` (data asli) sehingga
  tidak terhapus oleh `php spark demo:bersihkan`.
- Alamat dasar pengujian mengikuti `app.baseURL` (bawaan
  `http://localhost:8080`) agar cookie sesi terkirim saat mengikuti redirect.
  Bawaan dapat diubah melalui variabel lingkungan `E_BASE_URL`.
- `uji-impor-data-sekolah.ps1` wajib dijalankan melalui `run-tests.ps1`
  karena memakai pembungkus PHP dan `E_BASE_URL` lingkungan uji. Uji ini
  membuat PDF sementara di `writable/kredensial/` dan menghapusnya di akhir.
- CSV uji impor bersifat sintetis. Jangan mengganti isinya dengan data
  sekolah asli; data asli hanya boleh berada di `writable/import/` pada
  server dan tidak disimpan di repositori.
- `uji-seeder-siswa-dapodik.php` membuat Excel **sintetis** di
  `writable/import/` saat dijalankan dan menunjuknya melalui environment
  variable `SISWA_DAPODIK_XLSX`. Berkas itu, siswa `UJI7%`, siswa tanpa NISN
  (NIPD `9004`), akun, dan kartu login PDF langsung dihapus di akhir. Jangan
  mengganti berkas sintetis dengan data siswa asli.
