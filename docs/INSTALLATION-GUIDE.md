# Panduan Instalasi E-Belajar SDK Bombo Portable

## Tujuan
Panduan ini menjelaskan cara menginstal E-Belajar SDK Bombo Portable dari nol ke dalam kondisi yang sepenuhnya fungsional untuk penggunaan sehari-hari. Panduan ini ditujukan bagi operator sekolah atau teknisi yang tidak memiliki pengalaman luas dengan server PHP/MySQL.

## Prasyarat Sistem
Sebelum memulai, pastikan komputer memenuhi kriteria berikut:

- **Sistem Operasi:** Windows 10 atau Windows 11 64-bit
- **Akses:** Hak administrator untuk menginstall aplikasi di folder Program Files atau direktori khusus
- **Koneksi Internet:** Diperlukan hanya untuk pembeluan pertama (mendownload kunci enkripsi dan data seeder minimal). Setelah terinstal, dapat digunakan secara offline.
- **Antivirus:** Pastikan antivirus tidak memblokir file `mysqld.exe` dan `php.exe` karena ini adalah binary portable yang sah.

## Langkah-Langkah Instalasi

### Langkah 1: Mendownload dan Mengekstrak Paket
1. Dapatkan file `E-Belajar-SDK-Bombo-Portable.zip` dari sumber resmi.
2. Klik kanan pada file ZIP dan pilih **Ekstrak Semua...**
3. Tentukan **lokasi tujuan** ekstraksi. Direkomendasikan:
   - `D:\E-Belajar-SDK-Bombo\`
   - `C:\Portable\Aplikasi\`
   - Jangan ekstrak ke `C:\Windows\` atau direktori sistem
4. Setelah diekstrak, folder akan bernama `E-Belajar-SDK-Bombo-Portable/` (atau nama sesuai nama folder saat-ekstrak).

### Langkah 2: Verifikasi Isi Paket
Sebelum menjalankan, verifikasi bahwa folder tujuan berisi file-file berikut:

- `MULAI.bat` — Launcher utama
- `STOP.bat` — Penghentikan aplikasi
- `BACKUP.bat` — Backup database
- `RESTORE.bat` — Restore database
- `runtime/php/php.exe` — Binary PHP
- `runtime/database/bin/mysqld.exe` — Binary MySQL
- `public/assets/img/logo.png` — Logo aplikasi
- `docs/` — Folder dokumentasi
- `.env` — Berisi konfigurasi dasar (tanpa kunci enkripsi)

### Langkah 3: Menjalankan Instalasi Pertama Kali
1. Double-klik **MULAI.bat** untuk memulai proses instalasi
2. Akan muncul jendela command prompt hitam dengan teks "E-Belajar SDK Bombo Portable Launcher"
3. Proses instalasi akan berlangkah-langkah berikut:

**Fase A: Pemeriksaan Runtime**
- Memeriksa keberadaan `runtime/php/php.exe`
- Memverifikasi versi PHP (harus PHP 8.4.25 atau kompatibel)
- Memeriksa keberadaan `runtime/database/bin/mysqld.exe`
- Menyiapkan direktori `writable/` yang diperlukan (logs, cache, session, uploads, backups, kredensial)

**Fase B: Memulai Database**
- Menjalankan MySQL Portable jika belum berjalan
- Menunggu hingga database siap menerima koneksi (mungkin butuh 5-10 detik)
- Status akan ditampilkan: "MySQL siap menerima koneksi"

**Fase C: Migrasi & Seeder**
- Menjalankan migrasi database otomatis (membuat semua tabel yang diperlukan)
- Menjalankan seeder data produksi (data pengaturan, tahun ajaran, kelas, rombel, pengguna)
- Menghasilkan kunci enkripsi aplikasi dan menyimpannya ke `.env`
- Menjalankan pembuatan akun administrator pertama (interaktif)

**Fase D: First-Run Wizard**
Jika instalasi pertama kali, akan muncul pertanyaan:

1. **Nama Sekolah** — Masukkan nama lengkap sekolah (wajib)
   - Contoh: `SD Katolik Bombo` atau `SMP Negeri 1 Sumba`

2. **Pilih Mode:**
   - Tekan `1` untuk **Mode Sekolah Sebenarnya**
     * Akan meminta username/email administrator
     * Akan meminta password administrator (minimal 6 karakter)
     * Konfirmasi password
   - Tekan `2` untuk **Mode Demo**
     * Aplikasi langsung siap digunakan dengan data contoh
     * Tidak membuat akun administrator sebenarnya

3. Setelah mode dipilih dan administrator dibuat, wizard akan menyimpan tanda instalasi dan meluncurkan aplikasi.

**Fase E: Menjalankan Server**
- Server CodeIgnir development akan dimulai di `http://127.0.0.1:8080`
- Browser akan terbuka otomatis ke alamat tersebut
- Jika browser tidak terbuka, buka manually dan kunjungi `http://127.0.0.1:8080`

### Langkah 4: Login Pertama
Setelah aplikasi berjalan, lakukan login:

- **Username/Email:** Yang telah dibuat di First-Run Wizard
- **Password:** Yang telah dibuat/diinputkan di First-Run Wizard
- Jika mode demo: gunakan akun demo yang telah disediakan (lihat USER-MANUAL.md untuk detail)

### Langkah 5: Selesai dan Awal Penggunaan
Aplikasi E-Belajar SDK Bombo sekarang siap digunakan.

- Akses melalui browser di `http://127.0.0.1:8080`
- Navigasikan menggunakan menu samping kiri
- Mulai memasukkan data sekolah, guru, siswa, kelas, dan rombel melalui antarmuka atau impor CSV
- Lakukan backup database berkala menggunakan **BACKUP.bat**

## Konfigurasi Awal setelah Instalasi

Setelah instalasi berhasil, Anda bisa mengedit konfigurasi melalui file `.env` di root folder:

### Menyesuaikan URL Aplikasi
Buka file `.env` dan ubah:
```
app.baseURL = 'http://127.0.0.1:8080/'
```
Jika ingin mengakses dari komputer lain di jaringan LAN, ganti dengan IP komputer tersebut:
```
app.baseURL = 'http://192.168.1.10:8080/'
```

### Menyesuaikan Port Database
Jika port 3399 sudah digunakan oleh aplikasi lain:
1. Buka `MULAI.bat` dengan editor teks
2. Ubah `set "DB_PORT=3399"` menjadi port lain (seperti `3306`, `33060`, dst)
3. Simpan dan jalankan kembali MULAI.bat

### Menambahkan Data Guru/Siswa baru
Gunakan fitur impor CSV atau masukkan manual melalui antarmuka aplikasi.

## Cadangan dan Pemulihan Data

### Membuat Cadangan (Backup)
1. Pastikan aplikasi berjalan (minimal database MySQL aktif)
2. Klik **BACKUP.bat** di folder aplikasi
3. Tunggu pesan "Sukses" yang menampilkan lokasi file backup
4. File cadangan akan disimpan di `backups/ebelajar_backup-YYYYMMDD_HHMMSS.sql`
5. **Saran:** Simpan file cadangan ke drive eksternal atau cloud storage

### Memulihkan Data (Restore)
1. Pastikan aplikasi dihentikan (jalankan `STOP.bat` atau tutup command prompt)
2. Klik **RESTORE.bat** di folder aplikasi
3. Masukkan nama file backup yang ingin dipulihsa (lihat daftar di layar)
4. Konfirmasi proses restore
5. Tunggu pesan sukses dan verifikasi koneksi database

### Ketika Gagal Backup/Restore
- Pastikan tidak ada proses lain yang mengakses file database
- Pastikan file backup tidak rusak (ukuran file > 0 byte)
- Cek ruang disk yang cukup di drive tujuan backup

## Menghentikan Aplikasi Secara resmi
1. Klik **STOP.bat** di folder aplikasi
2. Tunggu pesan "Sukses" penutup server dan database
3. Tutup jendela command prompt
4. Verify di Task Manager bahwa proses `php.exe` dan `mysqld.exe` sudah tidak berjalan

## Troubleshooting

### Masalah: MULAI.bat tidak bisa dijalankan
- Pastikan Anda mengekstrak ZIP dengan benar (tidak ada file kotak kuning)
- Pastikan Anda klik kanan → "Run" atau double-klik langsung
- Cek di Explorer apakah file bericon bat atau terlihat kotak putih

### Masalah: "PHP binary tidak ditemukan"
- Verifikasi folder `runtime/php/` ada di dalam folder aplikasi
- Pastikan tidak ada huruf besar/kecil acak di path folder

### Masalah: Database tidak bisa terkoneksi
- Cek di Task Manager bahwa proses `mysqld.exe` berjalan
- Pastikan port 3399 tidak digunakan oleh aplikasi lain
- Coba jalankan `STOP.bat` terlebih dahulu, lalu jalankan kembali `MULAI.bat`

### Masalah: Browser tidak bisa membuka `http://127.0.0.1:8080`
- Pastikan jendela command prompt MULAI.bat masih terbuka (belum tertutup)
- Cek koneksi internet (meskipun seharusnya offline setelah diinstal)
- Coba akses dari browser lain atau me-reload halaman

### Masalah: Lupa password administrator
1. Hapus file `install.lock` di root folder aplikasi
2. Jalankan kembali **MULAI.bat**
3. Akan muncul First-RunWizard untuk membuat administrator baru
4. Atau hubungi pengembang untuk mereset password melalui database

## Catatan Penting

1. **Jangan menghapus folder `runtime/`** — Ini berisi PHP dan MySQL portabel yang wajib untuk aplikasi berjalan
2. **Jangan mengubah nilai `encryption.key` di `.env`** kecuali Anda telah dibuat kunci baru melalui `php spark key:generate`
3. **Data akan hilang jika folder `runtime/database/data/` dihapus** — Folder ini berisi seluruh basis data aplikasi
4. **Setiap instalasi memiliki kunci enkripsi yang unik** — Jangan salin `.env` dari instalasi lain
5. **Aplikasi dirancang untuk satu sekolah** — Tidak dirancang untuk multi-tenant atau shared hosting

## Bantuan Lanjut
Untuk pertanyaan yang tidak tercover panduan ini:
1. Baca `docs/OFFLINE.md` untuk panduan operasi offline
2. Baca `docs/PORTABLE-AUDIT.md` untuk kompatibilitas detail
3. Lihat `laporan-status-masalah1-4.md` untuk status perbaikan masalah sebelumnya
4. Klik menu **Bantuan** di dalam aplikasi (jika tersedia)

---
Terima kasih telah menggunakan E-Belajar SDK Bombo Portable.