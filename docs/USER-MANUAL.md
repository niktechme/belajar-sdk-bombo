# Panduan Pengguna E-Belajar SDK Bombo Portable

## tentang Aplikasi
E-Belajar SDK Bombo Portable adalah aplikasi berbasis CodeIgniter 4 yang dapat dijalankan dari satu folder tanpa perlu memasang XAMPP, PHP, atau MySQL secara global di Windows. Aplikasi ini dirancang untuk sekolah-sekolah yang membutuhkan sistem informasi yang bisa diakses secara offline atau dengan koneksi internet yang terbatas.

## Struktur Paket
Setelah mendownload dan mengekstrak paket ZIP, struktur folder akan terlihat seperti ini:

```
E-Belajar-SDK-Bombo-Portable/
├── MULAI.bat         ← Klik sekali untuk memulai
├── STOP.bat          ← Klik untuk menghentikan aplikasi
├── BACKUP.bat        ← Buat cadangan database
├── RESTORE.bat       ← Pulihkan database dari cadangan
├── runtime/
│   ├── php/          ← PHP Portable (8.4.25 NTS x64)
│   └── database/     ← MySQL Portable (8.0.46)
├── app/              ← Source code aplikasi
├── public/           ← Document root (akses via browser)
│   ├── index.php
│   ├── assets/
│   │   ├── img/logo.png   ← Logo default sekolah
│   │   ├── css/
│   │   ├── js/
│   │   └── plugins/  ← Bootstrap, AdminLTE, plugin-f lain
├── runtime/          ← PHP + Database Portable
│   ├── php/php.exe
│   ├── runtime/database/bin/mysqld.exe
│   └── ...
├── .env              ← Konfigurasi Akan Digenerate Saat Pertama Kali Dijalankan
├── writable/         ← Folder tulis data siswa, log, dll
│   ├── imports/      ← File CSV impor guru/siswa/rombel
│   ├── logs/
│   ├── cache/
│   ├── session/
│   ├── uploads/
│   └── backups/
├── docs/
│   ├── OFFLINE.md
│   ├── USER-MANUAL.md
│   └── ...
└── VERSION.txt       ← Versi aplikasi
```

## Cara Menjalankan Aplikasi

### Langkah 1: Ekstrak Paket
1. Unduh paket `E-Belajar-SDK-Bombo-Portable.zip`
2. Ekstrak ke folder di komputer Windows 10/11 (mis: `D:\E-Belajar\` atau `C:\Portable\E-Belajar`)
3. **Jangan** mengubah nama folder setelah diekstrak (path yang dihardcode di MULAI.bat bergantung pada nama folder root)

### Langkah 2: Jalankan Aplikasi
1. Double-klik file **MULAI.bat** di dalam folder yang diekstrak
2. Akan muncul jendela command prompt hitam
3. Proses yang terjadi otomatis:
   - Memeriksa PHP Portable dan MySQL Portable
   - Memulai database MySQL jika belum berjalan
   - Jika belum pernah dijalankan:
     * Menjalankan migrasi database
     * Menjalankan seeder data awal
     * Menghasilkan kunci enkripsi
     * Menjalankan First-Run Wizard untuk konfigurasi sekolah
   - Jika sudah pernah dijalankan (terlihat pesan "Aplikasi sudah terinstal"):
     * Meluncurkan langsung ke server
4. Browser akan terbuka otomatis ke `http://127.0.0.1:8080`

### Langkah 3: Akses Aplikasi
- Aplikasi akan terbuka di browser di alamat `http://127.0.0.1:8080`
- Jika browser tidak terbuka, buka manually dan kunjungi alamat tersebut
- Untuk berhenti: menutup jendela command prompt atau klik **STOP.bat**

### Langkah 4: Konfigurasi Sekolah (Hanya Pertama Kali)
Jika ini aplikasi pertama kali dijalankan, akan muncul wizard konfigurasi:

1. **Nama Sekolah** — Masukkan nama lengkap sekolah (seperti: "SD Katolik Bombo")
2. **Pilih Mode**:
   - **Mode Sekolah Sebenarnya** — Untuk aplikasi yang akan digunakan sebenarnya oleh sekolah. Akan meminta input administrator (username/email dan password).
   - **Mode Demo** — Untuk menguji fitur-fitur aplikasi dengan data contoh. Data siswa/guru akan ditandai sebagai demonstrasi.
3. **Administrator (jika mode sebenarnya)**:
   - Masukkan username/email (seperti: `admin@sekolah.sch.id` atau `admin`)
   - Masukkan password (minimal 6 karakter)
   - Konfirmasi password

Setelah wizard selesai, aplikasi akan langsung dibuka di browser.

### Langkah 5: Login ke Aplikasi
- Gunakan kredensial administrator yang telah dibuat
- Jika mode demo, gunakan akun demo yang telah disediakan
- Untuk ganti password: menuju ke setelan akun setelah login

## Mengimpor Data Guru, Siswa, Kelas, dan Rombel

Aplikasi menyediakan mekanisme impor massal dari berkas CSV.

### Persiapan Berkas CSV
Berdasarkan kebutuhan, siapkan berkas CSV di folder `writable/import/` dengan nama:
- `guru.csv` — Untuk data guru
- `siswa.csv` — Untuk data siswa
- `rombel.csv` — Untuk data rombel/kelas

### Format CSV yang Didukung

#### 1. Guru CSV
Header (baris pertama):
```
nip,nama_lengkap,jenis_kelamin,tmp_lahir,tgl_lahir,alamat,no_hp,email,foto
```
Contoh baris kedua:
```
198704122011011002,Maria Sela Roga,SPd,,1987-04-12,Bombo,Sumba Barat Daya,NTT,guru1@sd.sch.id,photo.jpg
```

Kolom-deskripsi:
- **nip** — Nomor Induk Pegawai (wajib untuk unikifikasi)
- **nama_lengkap** — Nama lengkap guru
- **jenis_kelamin** — L atau P
- **tmp_lahir** — Tempat lahir
- **tgl_lahir** — Tanggal lahir (format: YYYY-MM-DD atau DD/MM/YYYY)
- **alamat** — Alamat lengkap
- **no_hp** — Nomor handphone
- **email** — Email kerja
- **foto** — Nama file foto (opsional)

Kolom wajib pada `guru.csv` hanya `nama_lengkap` dan `jenis_kelamin`; kolom
lain di atas bersifat opsional. Format Dapodik
(`no,nama_lengkap,gelar_belakang,jenis_kelamin,nuptk,nip,status_kepegawaian,jabatan,wali_kelas_rombel`)
juga diterima oleh `php spark data-sekolah:impor`.

#### 2. Siswa CSV
Header (baris pertama):
```
nisn,nis,nama_lengkap,jenis_kelamin,tmp_lahir,tgl_lahir,alamat,no_hp,kelas,agama,nama_ayah,nama_ibu
```
Contoh baris kedua:
```
S-001,Yohanes Ndona,L,Waikabubak,2015-04-01,Bombo,Sumba Barat Daya,NTT,1,Katolik,Yaya,Ibu
```

Kolom-deskripsi:
- **nisn** — Nomor Induk Siswa Nasional (wajib untuk unikifikasi)
- **nis** — Nomor Induk Sekolah (opsional, jika nisn kosong)
- **nama_lengkap** — Nama lengkap siswa
- **jenis_kelamin** — L atau P
- **tmp_lahir** — Tempat lahir
- **tgl_lahir** — Tanggal lahir
- **alamat** — Alamat siswa
- **no_hp** — Nomor handphone orang tua
- **kelas** — Nama kelas (seperti: "1", "2", "3A", "6B" — harus sudah ada di tabel kelas)
- **agama** — Agama
- **nama_ayah** — Nama ayah
- **nama_ibu** — Nama ibu

#### 3. Rombel CSV
Header (baris pertama):
```
no,nama_rombel,tingkat,jumlah_laki,jumlah_perempuan,jumlah_total,wali_kelas,kurikulum,ruangan
```
Contoh baris kedua:
```
1,Kelas 1,1,11,9,20,Anastasia Ambu Tenggo,Kurikulum SD Merdeka,Ruang 1A
```

Kolom-deskripsi:
- **no** — Urutan nomor rombel
- **nama_rombel** — Nama rombel (seperti: "Kelas 1", "X IPA")
- **tingkat** — Tingkat kelas (seperti: "1", "2", "3", "6")
- **jumlah_laki** — Jumlah siswa laki-laki
- **jumlah_perempuan** — Jumlah siswa perempuan
- **jumlah_total** — Jumlah total siswa
- **wali_kelas** — Nama guru wali kelas
- **kurikulum** — Nama kurikulum (seperti: "Kurikulum SD Merdeka")
- **ruangan** — Nomor ruang kelas

### Menjalankan Impor
Setelah berkas CSV ditempatkan di `writable/import/`, jalankan melalui command prompt:

```batch
ruby.runtime\php\php.exe spark db:seed ImportSeeder guru
```
atau
```batch
ruby.runtime\php\php.exe spark db:seed ImportSeeder siswa
```
atau
```batch
ruby.runtime\php\php.exe spark db:seed ImportSeeder rombel
```

Akan muncul pesan sukses atau daftar baris yang dilewati beserta alasan.

### Menjalankan Backup Database
1. Pastikan aplikasi sedang berjalan (atau paling tidak database MySQL aktif)
2. Klik **BACKUP.bat** di dalam folder aplikasi
3. File cadangan akan dibuat di folder `backups/` dengan nama berisi timestamp
4. Contoh nama file: `ebelajar_backup-20261119_233000.sql`
5. Cadangan berisi seluruh struktur dan data database `ebelajar_sdk_bombo`

### Melakukan Restore Database
1. Pastikan aplikasi sudah dihentikan (atau database mati)
2. Klik **RESTORE.bat**
3. Akan muncul daftar file backup di `backups/`
4. Masukkan nama file backup yang ingin dipulihkan (contoh: `ebelajar_backup-20261119_233000.sql`)
5. Konfirmasi bahwa ingin melanjutkan restore
6. Proses restore akan:
   - Menutup database MySQL
   - Memulihkan data dari file backup
   - Memulai kembali database MySQL
   - Memverifikasi koneksi berhasil
7. Aplikasi siap digunakan kembali setelah proses selesai.

### Menghentikan Aplikasi
Untuk menghentikan server dan database:

1. Klik **STOP.bat** di dalam folder aplikasi
2. Akan muncul pesan proses yang dihentikan
3. Alternatif: Tutup jendela command prompt yang dibuat oleh MULAI.bat
4. Pastikan proses `php.exe` dan `mysqld.exe` sudah tidak lagi berjalan di Task Manager

## Mengatasi Masalah Umum

### Port yang Sudah Digunakan
Jika port 8080 atau 3399 sudah digunakan proses lain:
1. Edit file **MULAI.bat**
2. Ubah nilai `set "SERVER_PORT=8080"` menjadi port lain (seperti `8081`, `8090`, dst)
3. Ubah nilai `set "DB_PORT=3399"` menjadi port MySQL lain
4. Jalankan MULAI.bat kembali

### Aplikasi Tidak Bisa Diakses
1. Pastikan database MySQL sedang berjalan (cek di Task Manager proses `mysqld.exe`)
2. Pastikan firewall Windows tidak memblokir port 8080/3399
3. Cek di browser ulang alamat `http://127.0.0.1:8080`
4. Jika menggunakan Wi-Fi, pastikan komputer dan browser di jaringan yang sama

### Lupa Password Administrator
1. Hapus file `install.lock` di root folder
2. Jalankan kembali **MULAI.bat**
3. Akan muncul First-Run Wizard untuk membuat administrator baru
4. Atau langsung menghapus tabel `users` dari database jika memahami SQL

### Mengatasi Masalah Extensi PHP
Beberapa peringatan PHP di startup tentang ekstensi yang tidak ditemukan (bcmath, dll) adalah normal dan tidak mengganggu fungsi aplikasi. Aplikasi tetap berjalan dengan baik.

## Panduan Offline
Aplikasi dapat diakses sepenuhnya tanpa koneksi internet setelah pertama kali dijalankan.

- **Semua asset** (CSS, JS, fonts, gambar) di-load dari folder lokal `public/assets/`
- **Tidak ada pemanggilan API** eksternal selama aplik berjalan
- **CSP (Content Security Policy)** sudah dikonfigurasi untuk mengizinkan YouTube-nocookie jika video diasembed
- **Baca** `docs/OFFLINE.md` untuk panduan detail operasi tanpa internet

## Catatan Penting

1. **Jangan menghapus folder `runtime/`** — Ini berisi PHP dan MySQL portabel yang wajib untuk aplikasi berjalan
2. **File `.env` akan digenerate pertama kali** — Tidak usah diedit secara manual kecuali Anda tahu apa yang dilakukan
3. **Data siswa/guru disimpan di `runtime/database/data/`** — Jangan dipindahkan atau dihapus
4. **Cadangan database secara berkala** — Gunakan **BACKUP.bat** sekurang-kurangnya sekali sehari atau sebelum melakukan perubahan besar
5. **Jika ingin pindah komputer** — Salut seluruh folder paket ke komputer baru, jangan hanya mentransfer beberapa file

## Dukungan
Jika menemui masalah yang tidak tercover panduan ini, cek:
- `docs/OFFLINE.md` — Panduan operasi offline
- `docs/PORTABLE-AUDIT.md` — Hasil audit kompatibilitas
- `laporan-status-masalah1-4.md` — Status perbaikan masalah sebelumnya

Untuk pertanyaan teknis lanjut, hubungi tim pengembangan atau lihat dokumentasi di folder `docs/`.