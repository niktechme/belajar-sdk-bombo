# UPDATE TEST PLAN — E-Belajar SDK Bombo
## Rencana Pengujian Sistem Pembaruan Portable

| Field | Nilai |
|---|---|
| Status | **DESIGN ONLY — BELUM ADA SATU PUN KASUS YANG DIEKSEKUSI** |
| Baseline aplikasi | `1.0.0` (`VERSION.txt`) |
| Baseline paket | ZIP Fase 10, SHA-256 `60187096CA96D5E5E1583BD41CCE8CDCA578CB028F7B42AA4954A9CEBB534165` |
| Stack acuan | CodeIgniter `4.7.6`, PHP `8.4.25`, MySQL `8.0.46` |
| Port acuan | Aplikasi `8080`, MySQL `3399` |
| Database acuan | `ebelajar_sdk_bombo` |
| Migrasi acuan | 40 migrasi, 26 tabel aplikasi |
| Jenis fase | **DESIGN & AUDIT ONLY** — tidak ada perubahan source code/database |
| Prasyarat eksekusi | `UPDATE.bat`, `version.json`, manifest, dan signature tooling sudah diimplementasikan |

> **PENTING:** Seluruh kasus di bawah berstatus `NOT EXECUTED`. Dokumen ini tidak boleh dibaca sebagai bukti bahwa sistem update sudah bekerja. Eksekusi dilarang sampai artefak yang diuji benar-benar ada dan fase implementasi disetujui.

---

## 1. Tujuan Pengujian

Membuktikan bahwa:

1. Sekolah dapat memperbarui aplikasi dari `1.0.0` ke versi berikutnya **tanpa instalasi ulang**.
2. Seluruh data sekolah (database, uploads, `.env`, `encryption.key`, `install.lock`, akun administrator) **tidak berubah** kecuali oleh migrasi yang sah.
3. Paket yang rusak, palsu, tidak kompatibel, atau berbahaya **ditolak sebelum** menyentuh instalasi.
4. Jika terjadi kegagalan di tahap mana pun, sistem berhenti aman dan dapat dipulihkan.
5. Migrasi berjalan **berurutan, sekali saja, setelah backup**.
6. Update berjalan **offline penuh**.

---

## 2. Status & Legenda

| Status | Arti |
|---|---|
| `NOT EXECUTED` | Belum dijalankan (kondisi saat ini untuk semua kasus) |
| `BLOCKED` | Tidak dapat dijalankan karena artefak/prasyarat belum ada |
| `PASS` | Hasil sesuai harapan |
| `FAIL` | Hasil menyimpang; wajib diperbaiki sebelum rilis |
| `N/A` | Tidak berlaku untuk lingkungan uji tertentu |

**Tingkat keparahan defek:**

| Tingkat | Definisi | Tindakan |
|---|---|---|
| **P0 / Blocker** | Kehilangan data, aplikasi tidak bisa start, paket palsu diterima | Hentikan rilis; perbaiki sebelum apa pun |
| **P1 / Kritis** | Rollback gagal, migrasi ganda, backup tidak valid | Wajib diperbaiki sebelum pilot |
| **P2 / Mayor** | Pesan salah, log tidak lengkap, UI membingungkan | Perbaiki sebelum stable |
| **P3 / Minor** | Kosmetik, tata bahasa, urutan tampilan | Boleh ditunda |

---

## 3. Lingkungan Uji yang Dibutuhkan

| ID | Lingkungan | Spesifikasi | Dipakai untuk |
|---|---|---|---|
| ENV-1 | Mesin development | Windows 10/11, folder repo, data uji | Uji fungsional, migrasi, rollback |
| ENV-2 | VM bersih (snapshot) | Windows 10/11 bersih, tanpa PHP/MySQL global, tanpa Composer | Uji instalasi `1.0.0` → update |
| ENV-3 | Salinan instalasi sekolah | Data nyata/anonymized, folder `D:\E-Belajar\` | Uji data preservation |
| ENV-4 | Mesin offline | Tanpa jaringan sama sekali | Uji offline penuh |
| ENV-5 | Mesin sekolah pilot | Komputer sekolah sesungguhnya | UAT |

**Aturan lingkungan:**
- Folder instalasi **pendek dan lokal** (bukan `Program Files`, bukan OneDrive/Dropbox aktif).
- Tidak ada `php.exe`/`mysqld.exe` global yang memakai port `8080`/`3399`.
- Snapshot VM diambil **sebelum** setiap siklus uji agar dapat diulang.
- Setiap eksekusi memakai **salinan** ZIP Fase 10; ZIP asli tidak dimodifikasi.

---

## 4. Data Uji & Baseline yang Direkam

Sebelum update, rekam baseline (disimpan di luar folder instalasi):

| Item | Cara merekam | Contoh |
|---|---|---|
| Versi terpasang | Baca `VERSION.txt` / `version.json` | `1.0.0` |
| Hash `.env` | `Get-FileHash -Algorithm SHA256 .env` | `<hash>` |
| Hash `install.lock` | idem | `<hash>` |
| Jumlah baris tabel kunci | Query `COUNT(*)` | lihat di bawah |
| Hash file uploads | Hash seluruh `public/uploads/**` | `<hash>` |
| Daftar migrasi terpasang | `spark migrate:status` | 40 migrasi |
| Daftar tabel | `SHOW TABLES` | 26 tabel + `migrations` |
| Akun admin | `SELECT id, username, role FROM users` | 1 baris |
| Pengaturan sekolah | `SELECT nama_sekolah, npsn FROM pengaturan` | 1 baris |

**Tabel kunci untuk hitung baris:**

`users`, `pengaturan`, `tahun_ajaran`, `kelas`, `mata_pelajaran`, `guru`, `siswa`, `pengampu`, `materi`, `materi_lampiran`, `soal`, `soal_opsi`, `soal_kunci`, `kuis`, `kuis_soal`, `percobaan`, `percobaan_jawaban`, `aktivitas_siswa`, `mapel_kktp`, `kategori_kelayakan`, `angket`, `angket_aspek`, `angket_item`, `angket_responden`, `angket_jawaban`, `db_backup`.

**Data uji minimum yang harus ada:**
- ≥ 1 tahun ajaran, ≥ 1 kelas, ≥ 1 mata pelajaran.
- ≥ 3 guru, ≥ 10 siswa.
- ≥ 1 materi dengan lampiran file, ≥ 1 soal per tipe, ≥ 1 kuis dengan percobaan siswa.
- ≥ 1 nilai/aktivitas siswa.
- Logo sekolah di `public/uploads/pengaturan/`.
- Foto profil di `public/uploads/profil/`.
- Lampiran di `public/uploads/materi/` dan `public/uploads/soal/`.
- 1 akun admin aktif yang diketahui sandinya.

---

## 5. Matriks Kasus Uji

### A. Preflight & Deteksi Instalasi

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| PF-01 | Instalasi valid terdeteksi | Jalankan `UPDATE.bat` di instalasi `1.0.0` | Tahap 1 lolos; versi `1.0.0` terbaca | `NOT EXECUTED` |
| PF-02 | Folder bukan instalasi | Jalankan di folder kosong | Ditolak dengan pesan jelas; tidak ada file ditulis | `NOT EXECUTED` |
| PF-03 | `install.lock` hilang | Hapus sementara `install.lock` | Ditolak; minta instalasi ulang/pemulihan | `NOT EXECUTED` |
| PF-04 | `.env` hilang | Hapus sementara `.env` | Ditolak; tidak menebak konfigurasi | `NOT EXECUTED` |
| PF-05 | Binary PHP hilang | Rename `runtime/php/php.exe` | Ditolak sebelum perubahan apa pun | `NOT EXECUTED` |
| PF-06 | Binary MySQL hilang | Rename `runtime/database/bin/mysqld.exe` | Ditolak sebelum backup | `NOT EXECUTED` |
| PF-07 | `spark` hilang | Rename `spark` | Ditolak | `NOT EXECUTED` |
| PF-08 | Folder sumber developer | Jalankan di repo dev (ada `.git/`) | Ditolak atau minta konfirmasi khusus | `NOT EXECUTED` |
| PF-09 | Path mengandung spasi/karakter khusus | Instalasi di `D:\E Belajar (Test)\` | Berjalan benar; path ter-quote | `NOT EXECUTED` |
| PF-10 | Path sangat panjang | Instalasi di path ~200 karakter | Ditolak dengan pesan, atau berjalan tanpa error path | `NOT EXECUTED` |

### B. Integritas & Keamanan Paket

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| PK-01 | Paket sah | ZIP resmi + hash cocok | Lolos verifikasi | `NOT EXECUTED` |
| PK-02 | ZIP dimodifikasi 1 byte | Ubah byte di tengah ZIP | Hash gagal; ditolak sebelum ekstrak | `NOT EXECUTED` |
| PK-03 | ZIP terpotong | Potong 10% akhir file | Ditolak; tidak ada ekstrak | `NOT EXECUTED` |
| PK-04 | `manifest.json` diubah | Ubah `version` di manifest | Signature gagal; ditolak | `NOT EXECUTED` |
| PK-05 | `manifest.sig` hilang | Hapus signature | Ditolak | `NOT EXECUTED` |
| PK-06 | `manifest.sig` salah | Ganti isi signature | Ditolak | `NOT EXECUTED` |
| PK-07 | Hash payload tidak cocok | Ubah satu file di `payload/` | Ditolak; sebut file bermasalah | `NOT EXECUTED` |
| PK-08 | File ekstra di payload | Tambah file tak terdaftar | Ditolak | `NOT EXECUTED` |
| PK-09 | File terdaftar hilang | Hapus file dari payload | Ditolak | `NOT EXECUTED` |
| PK-10 | Zip Slip `../` | Entry `../../evil.txt` | Ditolak; tidak ada file di luar root | `NOT EXECUTED` |
| PK-11 | Path absolut | Entry `C:\Windows\evil.txt` | Ditolak | `NOT EXECUTED` |
| PK-12 | ADS `file.txt:evil` | Entry dengan `:` | Ditolak | `NOT EXECUTED` |
| PK-13 | Nama reserved Windows | Entry `CON`, `NUL` | Ditolak | `NOT EXECUTED` |
| PK-14 | Symlink/junction | Entry symlink | Ditolak | `NOT EXECUTED` |
| PK-15 | Zip bomb | ZIP rasio ekstrem | Ditolak karena batas ukuran/rasio | `NOT EXECUTED` |
| PK-16 | Terlalu banyak entry | > 20.000 entry | Ditolak | `NOT EXECUTED` |
| PK-17 | `protectedPaths` dilanggar manifest | Manifest meminta tulis `.env` | Payload menolak; `.env` tidak berubah | `NOT EXECUTED` |
| PK-18 | Manifest versi format lebih tinggi | `manifestVersion` = 99 | Ditolak dengan pesan kompatibilitas | `NOT EXECUTED` |
| PK-19 | JSON rusak | Manifest bukan JSON valid | Ditolak | `NOT EXECUTED` |
| PK-20 | ZIP sah tetapi bukan paket update | ZIP installer penuh | Ditolak karena `packageType` salah | `NOT EXECUTED` |

### C. Versi & Kompatibilitas

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| VR-01 | Upgrade patch `1.0.0 → 1.0.1` | Paket patch | Diterima | `NOT EXECUTED` |
| VR-02 | Upgrade minor `1.0.0 → 1.1.0` | Paket minor | Diterima (jika diuji) | `NOT EXECUTED` |
| VR-03 | Versi sama `1.0.0 → 1.0.0` | Paket sama | Ditolak | `NOT EXECUTED` |
| VR-04 | Downgrade `1.0.1 → 1.0.0` | Paket lama | Ditolak | `NOT EXECUTED` |
| VR-05 | Downgrade dengan flag | `allowDowngrade=true` + konfirmasi eksplisit | Hanya lanjut dengan konfirmasi kuat | `NOT EXECUTED` |
| VR-06 | Di bawah `minimumVersion` | Instalasi `1.0.0`, minimum `1.0.5` | Ditolak; arahkan jalur bertahap | `NOT EXECUTED` |
| VR-07 | Di atas `maximumVersion` | Instalasi `1.2.0`, maksimum `1.0.0` | Ditolak | `NOT EXECUTED` |
| VR-08 | `VERSION.txt` ≠ `version.json` | Ubah salah satu | Berhenti; minta konfirmasi/perbaikan | `NOT EXECUTED` |
| VR-09 | PHP di luar rentang | Runtime `8.1` (simulasi) | Ditolak | `NOT EXECUTED` |
| VR-10 | MySQL di luar rentang | Runtime `5.7` (simulasi) | Ditolak | `NOT EXECUTED` |
| VR-11 | `schemaVersion` melompat > +1 | Manifest `schemaVersion` = 9 | Ditolak | `NOT EXECUTED` |
| VR-12 | Channel tidak cocok | Instalasi `stable`, paket `pilot` | Ditolak/dikonfirmasi | `NOT EXECUTED` |

### D. Penghentian Aplikasi & Backup

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| BK-01 | Aplikasi berjalan | `MULAI.bat` aktif, lalu `UPDATE.bat` | `STOP.bat` dijalankan; proses milik root berhenti | `NOT EXECUTED` |
| BK-02 | Proses PHP di luar root | Ada `php.exe` dari folder lain | Tidak dibunuh; update tetap aman | `NOT EXECUTED` |
| BK-03 | MySQL belum jalan | Matikan MySQL | Updater menyalakan MySQL atau berhenti dengan pesan | `NOT EXECUTED` |
| BK-04 | Port 3399 dipakai proses lain | Jalankan MySQL lain di 3399 | Ditolak; tidak mencampur database | `NOT EXECUTED` |
| BK-05 | Dump DB sukses | Update normal | File `updates/backup-1.0.0/db-*.sql` > 0 byte, header valid | `NOT EXECUTED` |
| BK-06 | Dump DB gagal | Buat disk penuh / cabut izin | Update dibatalkan sebelum file diubah | `NOT EXECUTED` |
| BK-07 | Dump 0 byte | Simulasi `mysqldump` gagal | Ditolak | `NOT EXECUTED` |
| BK-08 | Snapshot source sukses | Update normal | `updates/backup-1.0.0/source/` lengkap | `NOT EXECUTED` |
| BK-09 | `baseline.json` ditulis | Update normal | Hash file terkelola tercatat | `NOT EXECUTED` |
| BK-10 | Backup uploads tidak ikut dihapus | Setelah update | `public/uploads/**` utuh | `NOT EXECUTED` |
| BK-11 | Lock ganda | Dua `UPDATE.bat` bersamaan | Yang kedua ditolak oleh `update.lock` | `NOT EXECUTED` |
| BK-12 | Lock basi | `update.lock` > 2 jam | Boleh dihapus dengan konfirmasi; tidak otomatis | `NOT EXECUTED` |

### E. Jalur Sukses (Happy Path)

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| HP-01 | Update patch tanpa migrasi | `1.0.0 → 1.0.1` | 12 tahap sukses; versi baru | `NOT EXECUTED` |
| HP-02 | Update patch dengan 1 migrasi | Paket + 1 migrasi additive | Migrasi jalan sekali; versi baru | `NOT EXECUTED` |
| HP-03 | Update minor dengan 2 migrasi | Paket + 2 migrasi | Keduanya berurutan; sukses | `NOT EXECUTED` |
| HP-04 | Update berurutan | `1.0.0 → 1.0.1 → 1.0.2` | Keduanya sukses; tidak ada duplikasi | `NOT EXECUTED` |
| HP-05 | Update ulang paket yang sama | Jalankan paket `1.0.1` dua kali | Kedua ditolak (versi sama) | `NOT EXECUTED` |
| HP-06 | File baru ditambahkan | Paket berisi file baru | File ada setelah update | `NOT EXECUTED` |
| HP-07 | File dihapus oleh manifest | `payload.remove` | File terhapus; file lain utuh | `NOT EXECUTED` |
| HP-08 | File diganti | Controller diubah | Isi baru aktif | `NOT EXECUTED` |
| HP-09 | Launcher diperbarui | `MULAI.bat` versi baru | Launcher baru dipakai | `NOT EXECUTED` |
| HP-10 | `version.json` bootstrap | Update pertama dari `1.0.0` | `version.json` dibuat dengan `installId` | `NOT EXECUTED` |
| HP-11 | Riwayat update | Setelah dua update | `history` berisi dua entri | `NOT EXECUTED` |
| HP-12 | Log update | Setelah update | `writable/logs/update-*.log` lengkap | `NOT EXECUTED` |

### F. Migrasi Database

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| MG-01 | Migrasi berurutan | Paket dengan 2 migrasi | Dijalankan sesuai urutan timestamp | `NOT EXECUTED` |
| MG-02 | Migrasi tidak dobel | Jalankan update, lalu cek status | Tidak ada migrasi dijalankan ulang | `NOT EXECUTED` |
| MG-03 | Status bersih | `spark migrate:status` setelah update | Tidak ada pending | `NOT EXECUTED` |
| MG-04 | Migrasi gagal di tengah | Migrasi sengaja error | Update gagal; DB direstorasi | `NOT EXECUTED` |
| MG-05 | Migrasi `modifyColumn` | Migrasi mirip `000031`/`000033`/`000040` | Data lama tidak terpotong; backup tersedia | `NOT EXECUTED` |
| MG-06 | Migrasi `dropForeignKey` | Migrasi mirip `000034`/`000035`/`000036` | FK baru valid; tidak ada orphan | `NOT EXECUTED` |
| MG-07 | Migrasi destruktif ditandai | `destructive: true` | Konfirmasi tambahan + backup ganda | `NOT EXECUTED` |
| MG-08 | Migrasi destruktif tanpa flag | Manifest berbohong | Updater menolak/memperingatkan | `NOT EXECUTED` |
| MG-09 | Seeder lookup | `seeds[]` idempoten | Tidak ada duplikasi baris | `NOT EXECUTED` |
| MG-10 | Seeder produksi terlarang | Manifest meminta `ProduksiSeeder` | Ditolak | `NOT EXECUTED` |
| MG-11 | Backup sebelum migrasi | Urutan tahap | Dump dibuat **sebelum** `migrate --all` | `NOT EXECUTED` |
| MG-12 | Migrasi saat data kosong | DB uji kosong (kecuali admin) | Sukses | `NOT EXECUTED` |
| MG-13 | Migrasi saat data besar | 10.000+ baris | Selesai tanpa timeout; data utuh | `NOT EXECUTED` |
| MG-14 | `migrate:refresh` tidak dipanggil | Audit log perintah | Tidak ada `refresh`/`rollback` otomatis | `NOT EXECUTED` |

### G. Validasi Pasc-Update

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| VL-01 | `php -l` file kritis | Setelah pasang file | Tidak ada syntax error | `NOT EXECUTED` |
| VL-02 | `spark routes` | Setelah update | Daftar route tampil tanpa fatal | `NOT EXECUTED` |
| VL-03 | Tabel inti ada | Query `SHOW TABLES` | 26 tabel + `migrations` ada | `NOT EXECUTED` |
| VL-04 | Jumlah baris kunci | Bandingkan baseline | Sama (kecuali perubahan sah) | `NOT EXECUTED` |
| VL-05 | HTTP 200 | `MULAI.bat` + buka browser | Halaman login tampil | `NOT EXECUTED` |
| VL-06 | Login admin lama | Login akun lama | Berhasil | `NOT EXECUTED` |
| VL-07 | Logo sekolah | Buka halaman | Logo tampil dari uploads | `NOT EXECUTED` |
| VL-08 | Foto profil | Buka profil | Foto tampil | `NOT EXECUTED` |
| VL-09 | Lampiran materi/soal | Buka materi/soal | File dapat diunduh | `NOT EXECUTED` |
| VL-10 | Versi di UI | Footer/`version.json` | Sesuai target | `NOT EXECUTED` |
| VL-11 | Validasi gagal → rollback | Rusak 1 file kritis | Rollback source + restore DB | `NOT EXECUTED` |
| VL-12 | Aplikasi gagal start | Hentikan service internal | Terdeteksi; rollback dijalankan | `NOT EXECUTED` |

### H. Rollback & Pemulihan

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| RB-01 | Rollback source sebelum migrasi | Gagal di tahap 8 | Source kembali; DB tidak berubah | `NOT EXECUTED` |
| RB-02 | Rollback source setelah migrasi | Gagal di tahap 10 | Source + DB kembali ke `1.0.0` | `NOT EXECUTED` |
| RB-03 | Restore DB dari dump | Migrasi gagal | `COUNT(*)` sama dengan baseline | `NOT EXECUTED` |
| RB-04 | Restore DB + source | Aplikasi tidak start | Login berhasil setelah rollback | `NOT EXECUTED` |
| RB-05 | Rollback tidak menghapus uploads | Setelah rollback | `public/uploads/**` utuh | `NOT EXECUTED` |
| RB-06 | Rollback tidak mengubah `.env` | Hash `.env` sebelum/sesudah | Identik | `NOT EXECUTED` |
| RB-07 | Rollback tidak menghapus backup | Setelah rollback | Backup masih ada | `NOT EXECUTED` |
| RB-08 | Rollback berulang | Rollback dua kali | Idempoten/tidak merusak | `NOT EXECUTED` |
| RB-09 | Full restore | Kasus terburuk | Installer lama + `RESTORE.bat` berhasil | `NOT EXECUTED` |
| RB-10 | Disk penuh saat rollback | Simulasi | Berhenti dengan pesan; tidak merusak sisa data | `NOT EXECUTED` |
| RB-11 | Rollback tanpa `migrate:rollback` | Audit perintah | Tidak mengandalkan `down()` | `NOT EXECUTED` |

### I. Proteksi Data (Wajib)

| ID | Aset | Pemeriksaan | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| DP-01 | Database sekolah | Hash dump / jumlah baris | Utuh | `NOT EXECUTED` |
| DP-02 | Data siswa | `COUNT(*)` + sampel | Utuh | `NOT EXECUTED` |
| DP-03 | Data guru | idem | Utuh | `NOT EXECUTED` |
| DP-04 | Nilai | idem | Utuh | `NOT EXECUTED` |
| DP-05 | Absensi/aktivitas | idem | Utuh | `NOT EXECUTED` |
| DP-06 | Pengaturan sekolah | `nama_sekolah`, `npsn` | Utuh | `NOT EXECUTED` |
| DP-07 | Uploads | Hash seluruh file | Utuh | `NOT EXECUTED` |
| DP-08 | `encryption.key` | Hash `.env` | Utuh | `NOT EXECUTED` |
| DP-09 | Konfigurasi instalasi | Hash `.env` | Utuh | `NOT EXECUTED` |
| DP-10 | Identitas administrator | `users` | Akun & `password_hash` utuh | `NOT EXECUTED` |
| DP-11 | `install.lock` | Hash/keberadaan | Utuh | `NOT EXECUTED` |
| DP-12 | Backup lama | Daftar file | Tidak terhapus | `NOT EXECUTED` |
| DP-13 | Database data dir | `runtime/database/data/` | Tidak ditulis payload | `NOT EXECUTED` |
| DP-14 | `writable/` isi | Log/sesi/import | Tidak dihapus | `NOT EXECUTED` |

### J. Keamanan Adversarial

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| SC-01 | Paket palsu tanpa signature | ZIP buatan sendiri | Ditolak | `NOT EXECUTED` |
| SC-02 | Public key diganti | Ganti public key di aplikasi | Verifikasi gagal (kecuali update resmi) | `NOT EXECUTED` |
| SC-03 | Replay paket lama | Jalankan paket `1.0.1` di `1.0.1` | Ditolak | `NOT EXECUTED` |
| SC-04 | Manifest meminta tulis `.env` | Path di `protectedPaths` | Ditolak | `NOT EXECUTED` |
| SC-05 | Manifest meminta hapus uploads | `payload.remove` ke uploads | Ditolak | `NOT EXECUTED` |
| SC-06 | Entry menimpa `runtime/database/data` | Zip Slip ke data dir | Ditolak | `NOT EXECUTED` |
| SC-07 | Log tidak membocorkan rahasia | Periksa log | Tidak ada sandi/DSN/`encryption.key` | `NOT EXECUTED` |
| SC-08 | Dump tidak dapat diakses web | Request ke `updates/` | 403/404 | `NOT EXECUTED` |
| SC-09 | Dump tidak di `public/` | Cek lokasi | Di luar document root | `NOT EXECUTED` |
| SC-10 | Antivirus mengarantina file | Simulasi | Terdeteksi; rollback; pesan jelas | `NOT EXECUTED` |
| SC-11 | Private key tidak ada di ZIP | Scan isi ZIP | Tidak ditemukan | `NOT EXECUTED` |
| SC-12 | Tidak ada data sekolah di ZIP | Scan isi ZIP | Tidak ditemukan | `NOT EXECUTED` |

### K. Multi-Instalasi & Konflik Proses

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| MI-01 | Dua instalasi di satu PC | Update instalasi A | Instalasi B tidak tersentuh | `NOT EXECUTED` |
| MI-02 | Port 8080 dipakai instalasi lain | Jalankan B | Ditolak/dihentikan dengan pesan | `NOT EXECUTED` |
| MI-03 | Port 3399 dipakai MySQL lain | Simulasi | Ditolak; tidak mencampur DB | `NOT EXECUTED` |
| MI-04 | `STOP.bat` path-scoped | Dua instalasi berjalan | Hanya proses root A berhenti | `NOT EXECUTED` |
| MI-05 | Update dari folder jaringan | Jalankan dari share | Ditolak atau diperingatkan | `NOT EXECUTED` |
| MI-06 | Update dari USB | Jalankan dari USB | Diperbolehkan hanya jika instalasi lokal | `NOT EXECUTED` |

### L. Offline & Media

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| OF-01 | Tanpa internet | Cabut jaringan | Update tetap berjalan | `NOT EXECUTED` |
| OF-02 | Tanpa DNS | Putus DNS | Tidak ada error jaringan | `NOT EXECUTED` |
| OF-03 | Media FAT32 | ZIP di FAT32 | Tetap valid (tidak butuh > 4 GB) | `NOT EXECUTED` |
| OF-04 | Media rusak | USB korup | Hash gagal; ditolak | `NOT EXECUTED` |
| OF-05 | Hash diserahkan terpisah | Bandingkan manual | Cocok | `NOT EXECUTED` |
| OF-06 | Tidak ada panggilan jaringan | Monitor | Tidak ada koneksi keluar | `NOT EXECUTED` |

### M. Disk, Izin, dan Lingkungan

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| DS-01 | Disk cukup | Update normal | Lolos cek ruang | `NOT EXECUTED` |
| DS-02 | Disk kurang | Batasi disk | Ditolak sebelum ekstrak | `NOT EXECUTED` |
| DS-03 | Izin tulis dicabut | Read-only folder | Ditolak dengan pesan | `NOT EXECUTED` |
| DS-04 | Folder di `Program Files` | Instalasi di sana | Diperingatkan/ditolak | `NOT EXECUTED` |
| DS-05 | OneDrive aktif | Folder tersinkron | Diperingatkan | `NOT EXECUTED` |
| DS-06 | Path > 240 karakter | Path panjang | Ditolak/ditangani | `NOT EXECUTED` |
| DS-07 | Nama pengguna non-ASCII | `C:\Users\Ñ...` | Berjalan benar | `NOT EXECUTED` |
| DS-08 | Antivirus aktif | Windows Defender aktif | Update berhasil atau pesan jelas | `NOT EXECUTED` |

### N. Logging & Audit

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| LG-01 | Log dibuat | Update sukses | `update-*.log` ada | `NOT EXECUTED` |
| LG-02 | Log kegagalan | Update gagal | Log memuat tahap & error | `NOT EXECUTED` |
| LG-03 | `history.jsonl` | Update sukses | Satu baris per update | `NOT EXECUTED` |
| LG-04 | Redaksi rahasia | Periksa log | Tidak ada sandi/DSN/key | `NOT EXECUTED` |
| LG-05 | Log tidak dihapus saat rollback | Rollback | Log tetap ada | `NOT EXECUTED` |
| LG-06 | Timestamp & versi | Periksa log | Benar dan konsisten | `NOT EXECUTED` |
| LG-07 | Append-only | Update berulang | Riwayat tidak tertimpa | `NOT EXECUTED` |

### O. UAT Sekolah

| ID | Kasus | Langkah | Hasil yang diharapkan | Status |
|---|---|---|---|---|
| UA-01 | Admin mengikuti SOP | Tanpa bantuan pengembang | Selesai sesuai `UPDATE-PROTOCOL.md` §4 | `NOT EXECUTED` |
| UA-02 | Admin memverifikasi hash | Manual PowerShell | Cocok | `NOT EXECUTED` |
| UA-03 | Admin memahami konfirmasi | Baca prompt | Tidak salah klik | `NOT EXECUTED` |
| UA-04 | Waktu update | Ukur durasi | Dalam batas wajar (mis. < 15 menit) | `NOT EXECUTED` |
| UA-05 | Data terasa utuh | Cek menu utama | Semua data terlihat | `NOT EXECUTED` |
| UA-06 | Tidak perlu instalasi ulang | Cek folder | Instalasi lama tetap dipakai | `NOT EXECUTED` |
| UA-07 | Pelaporan masalah | Isi template | Jelas & dapat ditindaklanjuti | `NOT EXECUTED` |
| UA-08 | Update kedua | Ulangi | Sama suksesnya | `NOT EXECUTED` |

---

## 6. Matriks Ringkasan per Area

| Area | Jumlah kasus | Lulus | Gagal | Belum |
|---|---:|---:|---:|---:|
| A. Preflight | 10 | 0 | 0 | 10 |
| B. Integritas paket | 20 | 0 | 0 | 20 |
| C. Versi | 12 | 0 | 0 | 12 |
| D. Stop & backup | 12 | 0 | 0 | 12 |
| E. Happy path | 12 | 0 | 0 | 12 |
| F. Migrasi | 14 | 0 | 0 | 14 |
| G. Validasi | 12 | 0 | 0 | 12 |
| H. Rollback | 11 | 0 | 0 | 11 |
| I. Proteksi data | 14 | 0 | 0 | 14 |
| J. Keamanan | 12 | 0 | 0 | 12 |
| K. Multi-instalasi | 6 | 0 | 0 | 6 |
| L. Offline | 6 | 0 | 0 | 6 |
| M. Disk/izin | 8 | 0 | 0 | 8 |
| N. Logging | 7 | 0 | 0 | 7 |
| O. UAT | 8 | 0 | 0 | 8 |
| **Total** | **164** | **0** | **0** | **164** |

---

## 7. Kriteria Keluar (Exit Criteria)

Update **tidak boleh** dirilis ke sekolah kecuali:

| Gate | Kriteria | Status saat ini |
|---|---|---|
| G1 | Semua kasus **P0** lulus | ❌ `NOT EXECUTED` |
| G2 | Semua kasus proteksi data (DP-01..DP-14) lulus | ❌ `NOT EXECUTED` |
| G3 | Rollback source + DB terbukti (RB-01..RB-11) | ❌ `NOT EXECUTED` |
| G4 | Paket palsu/rusak ditolak (PK-01..PK-20, SC-01..SC-12) | ❌ `NOT EXECUTED` |
| G5 | Migrasi tidak dobel (MG-01..MG-14) | ❌ `NOT EXECUTED` |
| G6 | Offline penuh (OF-01..OF-06) | ❌ `NOT EXECUTED` |
| G7 | UAT sekolah lulus (UA-01..UA-08) | ❌ `NOT EXECUTED` |
| G8 | Tidak ada defek P0/P1 terbuka | ❌ `NOT EXECUTED` |

**Status keseluruhan: BLOCKED — artefak yang diuji belum diimplementasikan.**

---

## 8. Pemetaan ke Kriteria Keberhasilan Fase 11

| Kriteria (dari desain) | Kasus uji terkait |
|---|---|
| K1. Update tanpa instalasi ulang | HP-01..HP-12, UA-06 |
| K2. Database & data utuh | DP-01..DP-06, VL-04 |
| K3. Uploads utuh | DP-07, VL-07..VL-09 |
| K4. `.env` & key tidak berubah | DP-08, DP-09, RB-06 |
| K5. Administrator tetap login | VL-06, DP-10, UA-05 |
| K6. Migrasi tidak dobel | MG-01..MG-14 |
| K7. Rollback berhasil | RB-01..RB-11 |
| K8. Paket palsu ditolak | PK-01..PK-20, SC-01..SC-12 |
| K9. Offline penuh | OF-01..OF-06 |
| K10. Tidak ada perubahan tak terkendali | LG-01..LG-07, audit git |

---

## 9. Template Catatan Eksekusi

Setiap kasus yang dijalankan wajib mengisi:

| Field | Isi |
|---|---|
| ID kasus | mis. `PK-10` |
| Tanggal/waktu | `YYYY-MM-DD HH:MM` |
| Lingkungan | `ENV-1` … `ENV-5` |
| Versi asal → target | `1.0.0 → 1.0.1` |
| Operator | Nama |
| Perintah | Perintah persis |
| Hasil aktual | Ringkasan |
| Status | `PASS`/`FAIL`/`BLOCKED` |
| Bukti | Path log/screenshot |
| Defek (jika gagal) | ID + tingkat |

**Lokasi bukti yang disarankan:**
- `updates/uji/<tanggal>/` untuk log & screenshot.
- Salinan `baseline.json` & hash sebelum/sesudah.
- Rekaman layar untuk kasus rollback.

---

## 10. Urutan Eksekusi yang Disarankan

Setelah implementasi tersedia:

1. **Tahap 0 — Sanity:** PF-01..PF-10, PK-01..PK-20 (tanpa menyentuh data nyata).
2. **Tahap 1 — Happy path di ENV-1:** HP-01..HP-12, MG-01..MG-14, VL-01..VL-12.
3. **Tahap 2 — Proteksi data di ENV-3:** DP-01..DP-14.
4. **Tahap 3 — Kegagalan & rollback:** BK-05..BK-12, RB-01..RB-11.
5. **Tahap 4 — Keamanan adversarial:** SC-01..SC-12, PK-10..PK-17.
6. **Tahap 5 — Lingkungan:** MI-01..MI-06, OF-01..OF-06, DS-01..DS-08.
7. **Tahap 6 — VM bersih:** ulangi HP + RB di ENV-2.
8. **Tahap 7 — UAT sekolah:** UA-01..UA-08 di ENV-5.

**Aturan:** jangan lanjut ke tahap berikutnya jika ada defek P0/P1 terbuka.

---

## 11. Risiko Pengujian

| # | Risiko | Mitigasi |
|---|---|---|
| R1 | Data uji tidak mewakili data sekolah | Gunakan salinan/anonymized data nyata di ENV-3 |
| R2 | Uji hanya di mesin developer | Wajib ENV-2 (VM bersih) + ENV-5 (sekolah) |
| R3 | Paket uji berbeda dari paket rilis | Uji **ZIP final** yang akan dikirim, bukan build lokal |
| R4 | Rollback diuji tanpa data cukup | Isi data uji sebelum setiap uji rollback |
| R5 | Antivirus mengubah hasil | Catat status antivirus & exclusion |
| R6 | Uji migrasi merusak data uji | Snapshot VM sebelum setiap siklus |
| R7 | Tidak ada bukti eksekusi | Wajib log + screenshot per kasus |

---

## 12. Kesimpulan

- Rencana ini mencakup **164 kasus** di 15 area, termasuk jalur sukses, kegagalan, keamanan, migrasi, rollback, dan UAT.
- **Tidak ada kasus yang sudah dijalankan.** Semua `NOT EXECUTED`.
- Eksekusi **terblokir** karena `UPDATE.bat`, `version.json`, manifest, dan signature tooling belum diimplementasikan.
- Fase 11 tetap **DESIGN & AUDIT ONLY**; tidak ada source code, database, `APP_KEY`, atau paket Fase 10 yang diubah.

**Status: RENCANA UJI SELESAI — EKSEKUSI BELUM DIMULAI (BLOCKED).**
