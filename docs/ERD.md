# ERD (Entity Relationship Diagram) â€” E-Belajar SDK Bombo

Dokumen ini merupakan rancangan basis data aplikasi **E-Belajar SDK Bombo**.
Seluruh tabel dibuat melalui migration CodeIgniter 4 pada Fase 2.

- **Revisi**: 3 (disetujui pengguna â€” revisi 1 & 2 pairing tes, revisi 3 rumus kelayakan,
  revisi 4 penghapusan duplikasi, revisi 5 settingan, revisi 6 Fase 5A bank soal & asesmen,
  revisi 7 penerapan Fase 5Bâ€“5D tanpa perubahan skema, revisi 8 Fase 6 efektivitas tanpa perubahan skema,
  revisi 9 Fase 7 angket kelayakan tanpa perubahan skema,
  revisi 10 Fase 8 dasbor akhir, pengaturan, dan cadangan tanpa perubahan skema)
- **DBMS**: MySQL 8.0 / MariaDB 10.4+ (InnoDB, `utf8mb4`, `utf8mb4_general_ci`)
- **Jumlah tabel**: **26 tabel** (revisi: `- kk_tp`, `- mapel_kkm` (digabung menjadi `mapel_kktp`),
  `- materi_aktivitas` (digabung ke `aktivitas_siswa`), `+ kategori_kelayakan`, `+ soal_kunci` (Fase 5A))
- **Konvensi penamaan**: `snake_case` jamak untuk tabel, `snake_case` tunggal untuk kolom
- **Kunci utama**: `id` bertipe `INT UNSIGNED AUTO_INCREMENT`
- **Waktu**: kolom `created_at` dan `updated_at` bertipe `DATETIME NULL`

---

## 1. Perubahan pada Revisi 3

| Revisi | Perubahan | Dampak |
|---|---|---|
| R1 | Penogradian pre-test/post-test memakai penghubung eksplisit | Kolom baru `kuis.pasangan_id` (FK mandiri ke `kuis.id`), diisi pada `post_test` menunjuk `pre_test` pasangannya. Aturan pemilihan nilai disimpan di `pengaturan.pilih_nilai_pre` & `pengaturan.pilih_nilai_post` |
| R2 | Rumus kelayakan angket diganti | Persentase = (total skor aktual / total skor ideal) x 100. Batas 5 kategori disimpan di tabel `kategori_kelayakan` (dapat diubah) |
| R3a | Tahun ajaran aktif | `pengaturan.aktif_tahun_ajaran_id` **dan** `pengaturan.aktif_semester` **dihapus**. Satu-satunya sumber: `tahun_ajaran.is_active = 1` (satu baris aktif) |
| R3b | Tabel `kk_tp` dihapus | Digabung dengan `mapel_kkm` menjadi tabel tunggal `mapel_kktp` (berisi KKTP + nilai ketuntasan) |
| R3c | Aktivitas digabung | Tabel `materi_aktivitas` dihapus; seluruh pencatatan (login, logout, materi, kuis) memakai tabel `aktivitas_siswa` |
| R3d | Kolom `user_id` redundan dihapus | Dihapus dari `percobaan` dan `aktivitas_siswa` (keduanya sudah memiliki `siswa_id`) |
| R4 | Keamanan | Filter `csrf` diaktifkan global pada `app/Config/Filters.php`; logout hanya melalui POST; password memakai `PASSWORD_DEFAULT` |
| R5 | Karakter non-Latin | Seluruh berkas sumber (app, docs, aset) diperiksa â€” **bersih**; kata asing yang tertinggal sudah dibersihkan |
| R6 | Wajib ganti kata sandi | Kolom baru `users.must_change_password` (migration terpisah `2026-01-02-000026_Add_Must_Change_Password_To_Users_Table.php`, migration lama tidak diubah). Akun hasil impor dan reset kata sandi ditandai 1 lalu diarahkan ke halaman ganti kata sandi |
| R7 | Pemisahan seeder | `ProduksiSeeder` (data wajib instalasi) dan `DemoSeeder` (data contoh, hanya pada lingkungan pengembangan). Perintah `php spark demo:bersihkan` menghapus seluruh data demo tanpa menyentuh data produksi |
| R8 | Penanda data demo | Kolom `is_demo` (TINYINT, default 0) ditambahkan pada seluruh tabel yang dapat diisi data contoh: `users`, `guru`, `siswa`, `pengampu`, `mapel_kktp`, `materi`, `materi_lampiran`, `soal`, `soal_opsi`, `kuis`, `kuis_soal`, `percobaan`, `percobaan_jawaban`, `aktivitas_siswa`, `angket`, `angket_aspek`, `angket_item`, `angket_responden`, `angket_jawaban`. `DemoSeeder` menandai seluruh baris yang dibuatnya dengan `is_demo = 1`, dan `demo:bersihkan` hanya menghapus baris bertanda tersebut. Data asli (impor dan data asli) memiliki `is_demo = 0` sehingga tidak pernah tersentuh |
| R9 | Akun guru tanpa NIP | Kolom baru `guru.nuptk`. Urutan nama pengguna akun guru: NIP â†’ NUPTK â†’ NIK â†’ kode otomatis (`guru001`). NIP, NUPTK, dan NIK seluruhnya boleh dikosongkan pada formulir maupun impor Excel |
| R10 | Paksa ganti kata sandi per peran | Empat kolom pada `pengaturan` (`wajib_ganti_sandi_admin` = 1, `wajib_ganti_sandi_guru` = 1, `wajib_ganti_sandi_siswa` = 0, `wajib_ganti_sandi_penilai` = 1). Nilai ini menjadi bawaan saat akun dibuat atau kata sandi diatur ulang. Kata sandi awal siswa dibuat 6 karakter huruf kecil + angka tanpa karakter yang mudah tertukar (0/O, 1/l/I) |
| R11 | Materi dan aktivitas belajar | Kolom baru `materi.urutan` (urutan tampilan pada kelas) dan tambahan jenis aktivitas `materi_dibaca` serta `materi_selesai` pada `aktivitas_siswa` |
| R12 | Bank soal & asesmen (Fase 5A) | Tabel yang ada diperluas, **tanpa tabel kembar**: `soal.jenis` menjadi ENUM 4 tipe + `soal.bobot`; `soal_opsi.urutan`; tabel baru `soal_kunci`; `kuis.tahun_ajaran_id` (NOT NULL, RESTRICT), `kuis.materi_id` (SET NULL), `kuis.acak_opsi`, `kuis.tampilkan_hasil`; `percobaan.status` + `percobaan.batas_waktu`; `percobaan_jawaban.urutan_soal`, `urutan_opsi`, `jawaban_teks`, `catatan_guru`, `dinilai_oleh`, `dinilai_pada`. Rincian aturan pada bagian 4 |
| R13 | Answers siswa tidak ikut terhapus (Fase 5A) | `percobaan_jawaban.soal_id` dan `kuis_soal.soal_id` diubah dari ON DELETE CASCADE menjadi **ON DELETE RESTRICT** (migrasi `2026-01-05-000036`). `percobaan_jawaban.opsi_id` memakai **ON DELETE SET NULL** sehingga jawaban tetap tersimpan ketika opsi dihapus |
| R14 | Penerapan bank soal, kuis, dan hasil (Fase 5Bâ€“5D) | **Tidak ada perubahan skema.** Seluruh kolom Fase 5A dipakai sesuai rancangan: `percobaan_jawaban.urutan_soal` menyimpan urutan soal per percobaan dan `urutan_opsi` menyimpan kode permutasi opsi `1..n!`; `kuis.tampilkan_hasil` mengatur kapan hasil dapat dibuka siswa; status `percobaan` mengikuti alur `berjalan` â†’ `selesai`/`habis_waktu` â†’ `menunggu_penilaian` â†’ `dinilai` |
| R15 | Laporan efektivitas (Fase 6) | **Tidak ada perubahan skema.** Rekap N-Gain dan ketuntasan dihitung real-time oleh `App\Services\EfektivitasService` dari `kuis` (pasangan pre/post), `percobaan`, `pengaturan`, dan `mapel_kktp`; tidak ada tabel cache |
| R16 | Angket kelayakan (Fase 7) | **Tidak ada perubahan skema.** Instrumen, aspek, butir, responden, dan jawaban memakai tabel Fase 2. Persentase gabungan, per aspek, dan per butir dihitung real-time oleh `App\Services\KelayakanService`; kategori diambil dari `kategori_kelayakan`; tidak ada tabel cache. Struktur angket dikunci setelah memiliki responden dan pengisian ganda dicegah melalui `angket_responden.user_id` + `angket_id` |
| R17 | Dasbor akhir, pengaturan, dan cadangan (Fase 8) | **Tidak ada perubahan skema.** Dasbor membaca tabel yang ada melalui `App\Services\DasborService` (tanpa tabel cache). Profil sekolah, logo, aturan nilai, dan kebijakan paksa ganti kata sandi memakai `pengaturan`; kategori memakai `kategori_kelayakan`. Cadangan SQL dibuat `App\Services\BackupService`, disimpan di `writable/backups` (di luar document root), dan dicatat pada `db_backup`. Pemulihan dilakukan manual, bukan dari antarmuka |

---

## 2. Daftar Tabel according Modul

### A. Master Data & Akun (Modul A)

#### 2.1 `users` â€” akun pengguna (semua role)

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| username | VARCHAR(50) | UNIQUE, NOT NULL |
| email | VARCHAR(100) | UNIQUE, NULL |
| password_hash | VARCHAR(255) | NOT NULL, hasil `password_hash($pw, PASSWORD_DEFAULT)` |
| nama_lengkap | VARCHAR(100) | NOT NULL |
| role | ENUM('admin','guru','siswa','penilai') | NOT NULL |
| is_active | TINYINT(1) | default 1 |
| must_change_password | TINYINT(1) | default 0 â€” bila 1, pengguna wajib mengganti kata sandi sebelum dapat memakai aplikasi (Fase 3) |
| last_login_at | DATETIME | NULL |
| last_login_ip | VARCHAR(45) | NULL |
| created_at / updated_at | DATETIME | NULL |

#### 2.2 `pengaturan` â€” profil sekolah & konfigurasi aplikasi (Modul I)

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK (id = 1 sebagai baris konfigurasi utama) |
| nama_sekolah | VARCHAR(150) | NOT NULL |
| npsn | VARCHAR(20) | NULL |
| alamat | TEXT | NULL |
| telepon | VARCHAR(30) | NULL |
| email | VARCHAR(100) | NULL |
| website | VARCHAR(150) | NULL |
| logo | VARCHAR(255) | NULL, path file logo |
| nama_kepala_sekolah | VARCHAR(100) | NULL |
| nip_kepala_sekolah | VARCHAR(30) | NULL |
| pilih_nilai_pre | ENUM('pertama','tertinggi') | default 'pertama' â€” cara memilih nilai pre-test (lihat Â§4.1) |
| pilih_nilai_post | ENUM('pertama','tertinggi') | default 'tertinggi' â€” cara memilih nilai post-test (lihat Â§4.1) |
| wajib_ganti_sandi_admin | TINYINT(1) | default 1 â€” akun admin wajib mengganti kata sandi |
| wajib_ganti_sandi_guru | TINYINT(1) | default 1 â€” akun guru wajib mengganti kata sandi |
| wajib_ganti_sandi_siswa | TINYINT(1) | default 0 â€” akun siswa tidak wajib mengganti kata sandi (dapat diaktifkan admin) |
| wajib_ganti_sandi_penilai | TINYINT(1) | default 1 â€” akun penilai wajib mengganti kata sandi |
| created_at / updated_at | DATETIME | NULL |

> **Tahun ajaran aktif**: ditentukan oleh `tahun_ajaran.is_active = 1` (maksimal satu baris).
> Tidak ada lagi kolom tahun ajaran/semester pada tabel ini.

#### 2.3 `tahun_ajaran`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| tahun | VARCHAR(20) | NOT NULL, contoh `2025/2026` |
| semester | TINYINT | NOT NULL, default 1 (1 = Ganjil, 2 = Genap) |
| is_active | TINYINT(1) | default 0 â€” penanda satu-satunya tahun ajaran aktif |
| created_at / updated_at | DATETIME | NULL |

Constraint: UNIQUE (`tahun`, `semester`)

#### 2.4 `kelas`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| nama | VARCHAR(20) | NOT NULL, UNIQUE (1â€“6) |
| tingkat | VARCHAR(20) | NULL, contoh "Kelas 1" |
| created_at / updated_at | DATETIME | NULL |

#### 2.5 `mata_pelajaran`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| kode | VARCHAR(20) | NOT NULL, UNIQUE, contoh `MAT` |
| nama | VARCHAR(100) | NOT NULL, UNIQUE |
| deskripsi | TEXT | NULL |
| created_at / updated_at | DATETIME | NULL |

#### 2.6 `guru`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| user_id | INT UNSIGNED | NULL, UNIQUE, FK â†’ `users.id` (ON DELETE SET NULL) |
| nip | VARCHAR(30) | NULL, UNIQUE |
| nuptk | VARCHAR(30) | NULL, UNIQUE |
| nik | VARCHAR(30) | NULL |
| nama_lengkap | VARCHAR(100) | NOT NULL |
| jenis_kelamin | ENUM('L','P') | NOT NULL |
| tempat_lahir | VARCHAR(50) | NULL |
| tanggal_lahir | DATE | NULL |
| alamat | TEXT | NULL |
| no_hp | VARCHAR(20) | NULL |
| email | VARCHAR(100) | NULL |
| foto | VARCHAR(255) | NULL |
| created_at / updated_at | DATETIME | NULL |

#### 2.7 `siswa`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| user_id | INT UNSIGNED | NULL, UNIQUE, FK â†’ `users.id` (ON DELETE SET NULL) |
| nisn | VARCHAR(20) | NOT NULL, UNIQUE |
| nis | VARCHAR(20) | NULL |
| nama_lengkap | VARCHAR(100) | NOT NULL |
| kelas_id | INT UNSIGNED | NOT NULL, FK â†’ `kelas.id` |
| jenis_kelamin | ENUM('L','P') | NOT NULL |
| tempat_lahir | VARCHAR(50) | NULL |
| tanggal_lahir | DATE | NULL |
| alamat | TEXT | NULL |
| no_hp | VARCHAR(20) | NULL |
| foto | VARCHAR(255) | NULL |
| created_at / updated_at | DATETIME | NULL |

#### 2.8 `pengampu` â€” guru pengampu mapel pada kelas & tahun ajaran

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| guru_id | INT UNSIGNED | NOT NULL, FK â†’ `guru.id` |
| mapel_id | INT UNSIGNED | NOT NULL, FK â†’ `mata_pelajaran.id` |
| kelas_id | INT UNSIGNED | NOT NULL, FK â†’ `kelas.id` |
| tahun_ajaran_id | INT UNSIGNED | NOT NULL, FK â†’ `tahun_ajaran.id` |
| created_at / updated_at | DATETIME | NULL |

Constraint: UNIQUE (`guru_id`, `mapel_id`, `kelas_id`, `tahun_ajaran_id`)

---

### B. Materi Pembelajaran (Modul B)

#### 2.9 `materi`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| mapel_id | INT UNSIGNED | NOT NULL, FK â†’ `mata_pelajaran.id` |
| kelas_id | INT UNSIGNED | NOT NULL, FK â†’ `kelas.id` |
| guru_id | INT UNSIGNED | NOT NULL, FK â†’ `guru.id` (pembuat) |
| judul | VARCHAR(200) | NOT NULL |
| tujuan_pembelajaran | TEXT | NULL |
| isi | LONGTEXT | NULL, HTML (Summernote) |
| gambar | VARCHAR(255) | NULL, gambar sampul |
| tautan_video | VARCHAR(255) | NULL, URL YouTube |
| durasi_menit | INT UNSIGNED | default 0, estimasi durasi belajar |
| urutan | INT UNSIGNED | default 0, urutan tampilan materi pada kelas |
| status | ENUM('draft','terbit') | default 'draft' |
| created_at / updated_at | DATETIME | NULL |

Index: (`mapel_id`, `kelas_id`), (`status`)

#### 2.10 `materi_lampiran` â€” lampiran berkas (PDF/gambar) pada materi

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| materi_id | INT UNSIGNED | NOT NULL, FK â†’ `materi.id` (ON DELETE CASCADE) |
| nama_file | VARCHAR(255) | NOT NULL, nama berkas asli |
| path | VARCHAR(255) | NOT NULL, lokasi penyimpanan |
| tipe | VARCHAR(50) | NULL, ekstensi/mime |
| ukuran | INT UNSIGNED | NOT NULL, ukuran berkas (byte) |
| created_at / updated_at | DATETIME | NULL |

---

### C. Bank Soal (Modul C)

#### 2.11 `soal`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| mapel_id | INT UNSIGNED | NOT NULL, FK â†’ `mata_pelajaran.id` |
| kelas_id | INT UNSIGNED | NULL, FK â†’ `kelas.id` |
| materi_id | INT UNSIGNED | NULL, FK â†’ `materi.id` (kaitan materi) |
| guru_id | INT UNSIGNED | NOT NULL, FK â†’ `guru.id` (pembuat) |
| jenis | ENUM('pilihan_ganda','benar_salah','isian','esai') | default 'pilihan_ganda'. Pilihan ganda: 4 opsi, 1 kunci. Benar/salah: 2 opsi, 1 kunci. Isian: tanpa opsi, kunci pada `soal_kunci`. Esai: tanpa opsi, dinilai guru |
| pertanyaan | TEXT | NOT NULL |
| gambar | VARCHAR(255) | NULL, gambar soal |
| pembahasan | TEXT | NULL |
| tingkat_kesukaran | TINYINT | default 2 (1 mudah, 2 sedang, 3 sulit) |
| bobot | DECIMAL(5,2) | default 1. Bobot/poin maksimal soal; menjadi nilai bawaan `kuis_soal.skor` saat soal ditambahkan ke kuis |
| created_at / updated_at | DATETIME | NULL |

Index: (`mapel_id`, `kelas_id`), (`materi_id`)

#### 2.12 `soal_opsi` â€” opsi jawaban + penanda kunci

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| soal_id | INT UNSIGNED | NOT NULL, FK â†’ `soal.id` (ON DELETE CASCADE) |
| label | ENUM('A','B','C','D') | NOT NULL |
| isi | TEXT | NOT NULL |
| is_kunci | TINYINT(1) | default 0 |
| urutan | INT UNSIGNED | default 1. Urutan tampil opsi pada soal. Urutan acak per percobaan disimpan pada `percobaan_jawaban.urutan_opsi` |

Constraint: UNIQUE (`soal_id`, `label`) â€” pilihan ganda maksimal 4 opsi (tepat 1 `is_kunci = 1`), benar/salah 2 opsi (tepat 1 `is_kunci = 1`), isian/esai tanpa opsi

#### 2.13 `soal_kunci` â€” kunci jawaban isian (satu atau beberapa kunci yang diterima)

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| soal_id | INT UNSIGNED | NOT NULL, FK â†’ `soal.id` (ON DELETE CASCADE) |
| kunci | VARCHAR(255) | NOT NULL. Disimpan dalam bentuk ternormalisasi (trim, huruf kecil, spasi ganda dirapatkan) |
| created_at / updated_at | DATETIME | NULL |

Constraint: UNIQUE (`soal_id`, `kunci`) â€” minimal satu kunci untuk soal bertipe `isian`

---

### D. Kuis / Pre-test / Post-test (Modul D)

#### 2.14 `kuis`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| judul | VARCHAR(200) | NOT NULL |
| mapel_id | INT UNSIGNED | NOT NULL, FK â†’ `mata_pelajaran.id` |
| kelas_id | INT UNSIGNED | NOT NULL, FK â†’ `kelas.id` |
| guru_id | INT UNSIGNED | NOT NULL, FK â†’ `guru.id` |
| jenis | ENUM('latihan','pre_test','post_test') | NOT NULL |
| pasangan_id | INT UNSIGNED | NULL, FK â†’ `kuis.id` (mandiri). **Diisi pada `post_test`** dan menunjuk ke `pre_test` pasangannya. Pada `pre_test`/`latihan` bernilai NULL |
| deskripsi | TEXT | NULL |
| durasi_menit | INT UNSIGNED | default 0 (0 = tanpa batas waktu) |
| acak_soal | TINYINT(1) | default 1 |
| jumlah_soal | INT UNSIGNED | default 0 (0 = seluruh soal) |
| batas_percobaan | INT UNSIGNED | default 1 |
| skor_per_soal | DECIMAL(5,2) | default 0. **Hanya nilai bawaan**, bukan penentu nilai. Skor yang berlaku ada pada `kuis_soal.skor` |
| tanggal_mulai | DATETIME | NULL |
| tanggal_selesai | DATETIME | NULL |
| status | ENUM('draft','dipublikasikan','selesai') | default 'draft' |
| tahun_ajaran_id | INT UNSIGNED | NOT NULL, FK â†’ `tahun_ajaran.id` (ON DELETE **RESTRICT**) |
| materi_id | INT UNSIGNED | NULL, FK â†’ `materi.id` (ON DELETE SET NULL) |
| acak_opsi | TINYINT(1) | default 0. 1 bila urutan opsi diacak pada setiap percobaan |
| tampilkan_hasil | ENUM('tidak','segera','setelah') | default 'setelah'. Kapan hasil asesmen ditampilkan ke siswa |
| created_at / updated_at | DATETIME | NULL |

Index: (`mapel_id`, `kelas_id`, `jenis`), (`status`), (`pasangan_id`), (`tahun_ajaran_id`), (`materi_id`)

Aturan pasang:
1. `post_test` **wajib** memiliki `pasangan_id` yang menunjuk kuis `pre_test` dengan mapel + kelas yang sama.
2. `pre_test` dan `latihan` **wajib** `pasangan_id = NULL`.
3. Jika `post_test` tidak memiliki pasangan, sistem mencarinya otomatis: kuis `pre_test` dengan mapel, kelas, dan tahun ajaran aktif yang sama.

#### 2.15 `kuis_soal` â€” komposisi soal kuis

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| kuis_id | INT UNSIGNED | NOT NULL, FK â†’ `kuis.id` (ON DELETE CASCADE) |
| soal_id | INT UNSIGNED | NOT NULL, FK â†’ `soal.id` |
| urutan | INT UNSIGNED | default 1 |
| skor | DECIMAL(5,2) | default 1. **Skor yang berlaku** untuk soal ini pada kuis ini (diambil dari `soal.bobot` saat soal ditambahkan ke kuis) |

Constraint: UNIQUE (`kuis_id`, `soal_id`)

#### 2.16 `percobaan` â€” satu sesi pengerjaan kuis oleh siswa

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| kuis_id | INT UNSIGNED | NOT NULL, FK â†’ `kuis.id` |
| siswa_id | INT UNSIGNED | NOT NULL, FK â†’ `siswa.id` |
| nomor_percobaan | INT UNSIGNED | NOT NULL, default 1 |
| started_at | DATETIME | NOT NULL |
| finished_at | DATETIME | NULL |
| durasi_detik | INT UNSIGNED | default 0 |
| jumlah_soal | INT UNSIGNED | default 0 |
| total_benar | INT UNSIGNED | default 0 |
| total_salah | INT UNSIGNED | default 0 |
| nilai | DECIMAL(5,2) | default 0 (0â€“100). Dihitung ulang setiap guru menilai esai |
| status | ENUM('berjalan','selesai','habis_waktu','menunggu_penilaian','dinilai') | default 'berjalan' |
| batas_waktu | DATETIME | NULL. Tenggat yang berlaku saat percobaan dimulai: waktu lebih awal antara (`started_at` + `kuis.durasi_menit`) dan `kuis.tanggal_selesai` |
| created_at / updated_at | DATETIME | NULL |

Constraint: UNIQUE (`kuis_id`, `siswa_id`, `nomor_percobaan`)

#### 2.17 `percobaan_jawaban` â€” jawaban tiap soal pada satu percobaan

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| percobaan_id | INT UNSIGNED | NOT NULL, FK â†’ `percobaan.id` (ON DELETE CASCADE) |
| soal_id | INT UNSIGNED | NOT NULL, FK â†’ `soal.id` |
| opsi_id | INT UNSIGNED | NULL, FK â†’ `soal_opsi.id`. **Acuan jawaban** (bukan huruf label) |
| jawaban_terpilih | CHAR(1) | NULL (Aâ€“D). Kolom warisan, tidak lagi dipakai sebagai acuan jawaban |
| is_benar | TINYINT(1) | default 0. Pada soal esai nilainya diisi setelah guru menilai |
| skor | DECIMAL(5,2) | default 0. Skor jawaban ini (otomatis maupun dari guru) |
| durasi_detik | INT UNSIGNED | default 0 |
| urutan_soal | INT UNSIGNED | default 0. Urutan soal pada percobaan ini (1..`jumlah_soal`), dibekukan saat lembar jawaban dibuat |
| urutan_opsi | INT UNSIGNED | NULL. **Kode permutasi** opsi pada percobaan ini (`1..n!`). `NULL` berarti opsi ditampilkan sesuai `soal_opsi.urutan`. Hanya diisi bila `kuis.acak_opsi = 1` |
| jawaban_teks | TEXT | NULL. Jawaban teks untuk soal isian dan esai |
| catatan_guru | TEXT | NULL. Catatan guru/wali kelas atas penilaian jawaban |
| dinilai_oleh | INT UNSIGNED | NULL, FK â†’ `users.id` (ON DELETE SET NULL) |
| dinilai_pada | DATETIME | NULL. Waktu jawaban dinilai |
| created_at / updated_at | DATETIME | NULL |

Constraint: UNIQUE (`percobaan_id`, `soal_id`)

---

### E. Aktivitas Siswa (Modul E)

#### 2.18 `aktivitas_siswa` â€” satu-satunya tabel pencatatan aktivitas

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| siswa_id | INT UNSIGNED | NULL, FK â†’ `siswa.id` (NULL untuk admin/guru/penilai) |
| jenis | ENUM('login','logout','materi','materi_dibaca','materi_selesai','kuis') | NOT NULL |
| ref_id | INT UNSIGNED | NULL, id acuan (`materi.id` untuk jenis 'materi', `kuis.id` untuk jenis 'kuis') |
| deskripsi | VARCHAR(255) | NULL |
| durasi_detik | INT UNSIGNED | NULL, lama belajar pada materi/kuis |
| ip_address | VARCHAR(45) | NULL |
| user_agent | VARCHAR(255) | NULL |
| created_at / updated_at | DATETIME | NULL |

Index: (`siswa_id`, `created_at`), (`jenis`)

Pembagian tanggung jawab (menggantikan tabel `materi_aktivitas` yang dihapus):

| Data | Tempat penyimpanan | Contoh |
|---|---|---|
| Aktivitas membuka materi | `aktivitas_siswa` jenis `materi`, `ref_id` = `materi.id`, `durasi_detik` = lama belajar | Siswa membuka Materi "Bilangan Pecahan" 12 menit |
| Aktivitas mengerjakan kuis | `aktivitas_siswa` jenis `kuis`, `ref_id` = `kuis.id`, `durasi_detik` = lama pengerjaan | Siswa mengerjakan Kuis "Pre-Test Matematika" 15 menit |
| Riwayat login/logout | `aktivitas_siswa` jenis `login`/`logout` | Siswa masuk aplikasi 08.00 WITA |
| Rekap per materi/kuis (statistik) | Dihitung real-time dari `aktivitas_siswa` (tidak ada tabel cache) | Total durasi belajar siswa per materi |

Tidak ada lagi kolom `user_id` pada tabel ini; identitas pengguna ditelusuri melalui `siswa_id`.

---

### F. Efektivitas Belajar (Modul F)

#### 2.19 `mapel_kktp` â€” KKTP + nilai ketuntasan (KKM) per mapel & kelas

Menggantikan tabel `kk_tp` dan `mapel_kkm` (duplikasi dihapus pada Revisi 2).

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| mapel_id | INT UNSIGNED | NOT NULL, FK â†’ `mata_pelajaran.id` |
| kelas_id | INT UNSIGNED | NOT NULL, FK â†’ `kelas.id` |
| tahun_ajaran_id | INT UNSIGNED | NOT NULL, FK â†’ `tahun_ajaran.id` |
| kode | VARCHAR(30) | NOT NULL, kode KKTP, contoh `KKTP-01` |
| deskripsi | TEXT | NOT NULL, rumusan KKTP |
| skor_maks | DECIMAL(5,2) | default 100, skor maksimum indikator |
| bobot | DECIMAL(5,2) | default 1, bobot indikator dalam perhitungan |
| nilai_kkm | DECIMAL(5,2) | default 75, batas ketuntasan (KKTP) untuk mapel & kelas ini |
| created_at / updated_at | DATETIME | NULL |

Constraint: UNIQUE (`mapel_id`, `kelas_id`, `tahun_ajaran_id`, `kode`)

> Ketuntasan siswa pada post-test dihitung terhadap `nilai_kkm` pada baris KKTP mapel/kelas
> yang sesuai (nilai minimal `nilai_kkm` antar KKTP digunakan bila tersedia).

#### 2.20 `kategori_kelayakan` â€” batas kategori kelayakan angket (dapat diubah)

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| nama | VARCHAR(50) | NOT NULL, contoh "Sangat Layak" |
| min_persentase | DECIMAL(5,2) | NOT NULL, batas bawah (inklusif) |
| max_persentase | DECIMAL(5,2) | NOT NULL, batas atas (inklusif) |
| keterangan | VARCHAR(150) | NULL, penjelasan singkat |
| created_at / updated_at | DATETIME | NULL |

Data awal (batas kategori kelayakan):

| Nama | Min % | Max % |
|---|---|---|
| Sangat Layak | 81 | 100 |
| Layak | 61 | 80 |
| Cukup Layak | 41 | 60 |
| Kurang Layak | 21 | 40 |
| Tidak Layak | 0 | 20 |

> Rekap efektivitas (pre-test vs post-test, N-Gain, kategori) **dihitung real-time**
> pada service `EfektivitasService` (Fase 6) melalui join `percobaan` + `kuis`,
> sehingga tidak ada tabel cache yang dapat menjadi tidak sinkron.

---

### G. Angket Kelayakan (Modul G)

#### 2.21 `angket`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| kode | VARCHAR(30) | NOT NULL, UNIQUE |
| judul | VARCHAR(200) | NOT NULL |
| deskripsi | TEXT | NULL |
| kelompok_responden | ENUM('ahli_materi','ahli_media','guru','siswa') | NOT NULL |
| status | ENUM('draft','aktif','selesai') | default 'draft' |
| created_at / updated_at | DATETIME | NULL |

#### 2.22 `angket_aspek`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| angket_id | INT UNSIGNED | NOT NULL, FK â†’ `angket.id` (ON DELETE CASCADE) |
| nama_aspek | VARCHAR(150) | NOT NULL |
| deskripsi | TEXT | NULL |
| urutan | INT UNSIGNED | default 1 |

#### 2.23 `angket_item` â€” butir pernyataan (skala Likert 1â€“5)

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| angket_id | INT UNSIGNED | NOT NULL, FK â†’ `angket.id` (ON DELETE CASCADE) |
| aspek_id | INT UNSIGNED | NOT NULL, FK â†’ `angket_aspek.id` (ON DELETE CASCADE) |
| pernyataan | TEXT | NOT NULL |
| skala_min | TINYINT | default 1 |
| skala_max | TINYINT | default 5 |
| bobot | DECIMAL(5,2) | default 1 |
| urutan | INT UNSIGNED | default 1 |

Index: (`aspek_id`, `urutan`)

#### 2.24 `angket_responden`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| angket_id | INT UNSIGNED | NOT NULL, FK â†’ `angket.id` |
| user_id | INT UNSIGNED | NULL, FK â†’ `users.id` |
| kelompok | ENUM('ahli_materi','ahli_media','guru','siswa') | NOT NULL |
| nama_responden | VARCHAR(150) | NULL |
| is_anonim | TINYINT(1) | default 0 |
| saran | TEXT | NULL, kolom saran/masukan responden |
| tanggal_mengisi | DATETIME | NULL |
| created_at / updated_at | DATETIME | NULL |

#### 2.25 `angket_jawaban`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| responden_id | INT UNSIGNED | NOT NULL, FK â†’ `angket_responden.id` (ON DELETE CASCADE) |
| item_id | INT UNSIGNED | NOT NULL, FK â†’ `angket_item.id` (ON DELETE CASCADE) |
| skor | TINYINT | NOT NULL (1â€“5) |
| created_at / updated_at | DATETIME | NULL |

Constraint: UNIQUE (`responden_id`, `item_id`)

---

### H. Utilitas (Modul I)

#### 2.26 `db_backup` â€” riwayat pencadangan basis data

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED AI | PK |
| nama_file | VARCHAR(255) | NOT NULL |
| path | VARCHAR(255) | NOT NULL |
| ukuran | INT UNSIGNED | default 0 |
| dibuat_oleh | INT UNSIGNED | NULL, FK â†’ `users.id` |
| created_at / updated_at | DATETIME | NULL |

Berkas cadangan disimpan di `writable/backups` (di luar document root). Kolom
`path` menyimpan path relatif (`writable/backups/<nama>.sql`). Pemulihan tidak
disediakan melalui antarmuka; berkas diimpor manual melalui phpMyAdmin atau CLI.

---

## 3. Relasi Antar Tabel (Ringkasan)

```
users â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”¬â”€â”€< guru (user_id, UNIQUE)
                   â”œâ”€â”€< siswa (user_id, UNIQUE)
                   â”œâ”€â”€< angket_responden (user_id)
                   â””â”€â”€< db_backup (dibuat_oleh)

tahun_ajaran â”€â”€â”¬â”€â”€< pengampu (tahun_ajaran_id)
               â”œâ”€â”€< mapel_kktp (tahun_ajaran_id)
               â”œâ”€â”€< kuis (tahun_ajaran_id, RESTRICT)
               â””â”€â”€ (tahun_ajaran.is_active = 1 â†’ satu-satunya penanda tahun ajaran aktif)

kelas â”€â”€â”¬â”€â”€< siswa (kelas_id)
        â”œâ”€â”€< pengampu (kelas_id)
        â”œâ”€â”€< materi (kelas_id)
        â”œâ”€â”€< soal (kelas_id)
        â”œâ”€â”€< kuis (kelas_id)
        â””â”€â”€< mapel_kktp (kelas_id)

mata_pelajaran â”€â”€â”¬â”€â”€< pengampu (mapel_id)
                 â”œâ”€â”€< materi (mapel_id)
                 â”œâ”€â”€< soal (mapel_id)
                 â”œâ”€â”€< kuis (mapel_id)
                 â””â”€â”€< mapel_kktp (mapel_id)

guru â”€â”€â”¬â”€â”€< pengampu (guru_id)
       â”œâ”€â”€< materi (guru_id)
       â”œâ”€â”€< soal (guru_id)
       â””â”€â”€< kuis (guru_id)

materi â”€â”€â”¬â”€â”€< materi_lampiran (materi_id, CASCADE)
          â”œâ”€â”€< soal (materi_id, opsional)
          â””â”€â”€< kuis (materi_id, opsional, SET NULL)

soal â”€â”€â”¬â”€â”€< soal_opsi (soal_id, CASCADE)
       â”œâ”€â”€< soal_kunci (soal_id, CASCADE)
       â”œâ”€â”€< kuis_soal (soal_id)
       â””â”€â”€< percobaan_jawaban (soal_id)

kuis â”€â”€â”¬â”€â”€< kuis_soal (kuis_id, CASCADE)
       â”œâ”€â”€< percobaan (kuis_id)
       â””â”€â”€< kuis (pasangan_id, mandiri: post_test â†’ pre_test)

percobaan â”€â”€< percobaan_jawaban (percobaan_id, CASCADE)

percobaan_jawaban â”€â”€< users (dinilai_oleh, SET NULL)

siswa â”€â”€â”¬â”€â”€< percobaan (siswa_id)
        â””â”€â”€< aktivitas_siswa (siswa_id)

angket â”€â”€â”¬â”€â”€< angket_aspek (angket_id, CASCADE)
          â”œâ”€â”€< angket_item (angket_id, CASCADE)
          â””â”€â”€< angket_responden (angket_id)

angket_aspek â”€â”€< angket_item (aspek_id, CASCADE)
angket_responden â”€â”€< angket_jawaban (responden_id, CASCADE)
angket_item â”€â”€< angket_jawaban (item_id, CASCADE)
```

---

## 4. Aturan Penilaian Asesmen (Fase 5) â€” Tipe Soal, Skor, dan Tenggat

Bagian ini merupakan rujukan tunggal untuk modul bank soal (Modul C), kuis,
pre-test, dan post-test (Modul D). Aturan yang sama dijelaskan pada
komentar migrasi `2026-01-05-000033` sampai `2026-01-05-000035` dan pada
`README.md`.

### 4.1 Tipe soal dan kunci jawaban

| Tipe soal | Jumlah opsi | Aturan kunci |
|---|---|---|
| `pilihan_ganda` | 4 (Aâ€“D) | Tepat satu opsi bertanda kunci |
| `benar_salah` | 2 | Tepat satu opsi bertanda kunci |
| `isian` | 0 | Minimal satu kunci pada tabel `soal_kunci` |
| `esai` | 0 | Tanpa kunci; dinilai guru dengan skor 0..`soal.bobot` |

- Kunci isian disimpan dalam bentuk **ternormalisasi**: trim, huruf kecil,
  dan spasi ganda dirapatkan sebelum disimpan maupun dibandingkan.
- Kunci dan opsi soal **tidak boleh diubah** apabila soal tersebut sudah dipakai
  pada kuis yang sudah memiliki percobaan siswa. Penjaga ini diimplementasikan
  pada level Model, bukan hanya di antarmuka.

### 4.2 Skor dan nilai akhir

1. **Skor yang berlaku** untuk sebuah soal pada sebuah kuis adalah
   `kuis_soal.skor`.
2. `kuis.skor_per_soal` **hanya nilai bawaan** â€” bukan penentu nilai.
   `soal.bobot` (poin maksimal soal) menjadi nilai bawaan `kuis_soal.skor`
   ketika soal ditambahkan ke sebuah kuis.
3. Skor setiap jawaban tersimpan pada `percobaan_jawaban.skor` (skor otomatis
   maupun skor esai dari guru). **Tidak ada** kolom `nilai_otomatis` maupun
   `nilai_esai` pada tabel `percobaan`.
4. Nilai akhir percobaan = **(poin diperoleh / total poin) Ã— 100**, dibulatkan
   2 desimal.
   - Poin diperoleh = jumlah `percobaan_jawaban.skor` pada percobaan tersebut.
   - Total poin = jumlah `kuis_soal.skor` untuk soal-soal pada kuis tersebut.
5. Nilai percobaan **dihitung ulang** setiap kali guru menilai esai.
6. Bila seorang siswa melakukan beberapa percobaan, nilai yang dipakai adalah
   **nilai tertinggi**.
7. `kuis.tahun_ajaran_id` **wajib** diisi (ON DELETE RESTRICT).

### 4.3 Tenggat percobaan

Tenggat percobaan adalah waktu yang **lebih awal** antara:

- `started_at` + `kuis.durasi_menit`, dan
- `kuis.tanggal_selesai`.

Tenggat yang berlaku saat percobaan dimulai disimpan pada
`percobaan.batas_waktu` sehingga tetap konsisten walaupun data kuis berubah
di kemudian hari.

### 4.4 Pencatatan jawaban

- Jawaban siswa mengacu ke `soal_opsi.id` (`opsi_id`), **bukan** huruf label
  yang tampil. Kolom `jawaban_terpilih` (huruf) hanya warisan.
- `percobaan_jawaban.urutan_soal` menyimpan urutan soal **per percobaan**
  (1..`jumlah_soal`). Baris jawaban dibuat sekali oleh
  `PercobaanService::siapkanLembarJawaban()`; pemuatan ulang halaman tidak
  mengubah urutan dan tidak menambah soal melebihi `kuis.jumlah_soal`.
- `percobaan_jawaban.urutan_opsi` menyimpan **kode permutasi** opsi (`1..n!`)
  yang dipilih acak saat baris jawaban dibuat. Kode ini dipetakan kembali oleh
  `PercobaanService::urutkanOpsi()` menjadi urutan tampil yang sama pada setiap
  pemuatan halaman. `NULL` berarti opsi mengikuti `soal_opsi.urutan`.
- Opsi yang diacak pada setiap percobaan (`kuis.acak_opsi = 1`) tetap memakai
  `soal_opsi.id` sebagai identitas; hanya posisi tampilnya yang diacak.

### 4.5 Penguncian data (Fase 5B)

- Soal terkunci apabila soal tersebut dipakai pada kuis yang **sudah memiliki
  percobaan siswa**.
- Dalam keadaan terkunci DILARANG: mengubah kunci jawaban, mengubah atau
  menghapus opsi, mengubah jenis soal, menghapus soal, serta mengubah atau
  menghapus komposisi soal pada kuis tersebut.
- Mengubah `soal.bobot` tetap diperbolehkan, tetapi **tidak** mengubah
  `kuis_soal.skor` yang sudah tersimpan.
- Penguncian ditegakkan pada level Model dan Service (bukan hanya antarmuka).
- Seluruh penulisan ke `soal`, `soal_opsi`, `soal_kunci`, dan `kuis_soal`
  dilakukan melalui `App\Services\SoalService`. Pengujian statis
  (`tests/uji-aturan-tulis.php`) memastikan hal tersebut tetap berlaku.

### 4.6 Aturan foreign key setelah Fase 5A

| Constraint | ON DELETE | Alasan |
|---|---|---|
| `kuis_tahun_ajaran_id_foreign` | RESTRICT | Riwayat asesmen tidak boleh hilang bersama tahun ajaran |
| `kuis_materi_id_foreign` | SET NULL | Menghapus materi tidak menghapus kuis |
| `kuis_soal_soal_id_foreign` | **RESTRICT** | Soal yang sudah dipakai pada kuis tidak ikut terhapus |
| `percobaan_jawaban_soal_id_foreign` | **RESTRICT** | Jawaban siswa tidak ikut terhapus |
| `percobaan_jawaban_opsi_id_foreign` | SET NULL | Jawaban tetap tersimpan tanpa rujukan opsi |
| `percobaan_jawaban_dinilai_oleh_foreign` | SET NULL | Riwayat penilaian tetap ada bila akun dihapus |

### 4.7 Status percobaan dan aturan tampil hasil (Fase 5D)

Status `percobaan.status` bergerak mengikuti alur berikut:

| Status | Kapan terjadi |
|---|---|
| `berjalan` | Percobaan dimulai dan masih dalam tenggat |
| `selesai` | Siswa menekan **Kumpulkan** sebelum tenggat |
| `habis_waktu` | Tenggat tercapai; jawaban terakhir tetap disimpan dan percobaan ditutup |
| `menunggu_penilaian` | Percobaan selesai/habis waktu dan masih memiliki jawaban esai yang belum dinilai |
| `dinilai` | Seluruh jawaban esai sudah dinilai guru |

`kuis.tampilkan_hasil` menentukan kapan siswa boleh membuka halaman hasil:

| Nilai | Arti |
|---|---|
| `tidak` | Hasil tidak pernah ditampilkan kepada siswa (guru tetap dapat melihat) |
| `segera` | Hasil tampil segera setelah percobaan selesai/habis waktu |
| `setelah` | Hasil tampil setelah kuis berstatus `selesai` **atau** melewati `kuis.tanggal_selesai` |

Nilai yang ditampilkan adalah nilai tertinggi dari seluruh percobaan siswa pada
kuis tersebut. Bila hasil belum boleh tampil, siswa diarahkan ke halaman
`siswa/kuis/tertutup` yang menjelaskan alasannya.

---

## 5. Perhitungan Efektivitas (Modul F) â€” Alur & Aturan Nilai

### 5.1 Menentukan pasangan pre-test & post-test

1. Sumber pasangan adalah kolom `kuis.pasangan_id` pada kuis `post_test` (menunjuk kuis `pre_test`).
2. Bila `pasangan_id` kosong, sistem mencari kuis `pre_test` dengan `mapel_id`, `kelas_id`, dan
   `tahun_ajaran` aktif yang sama.
3. Untuk masing-masing pasangan (pre-test, post-test) dan masing-masing siswa:
   - **Nilai pre-test** ditentukan oleh pengaturan `pengaturan.pilih_nilai_pre`:
     - `pertama` (default) â†’ memakai **percobaan pertama** (nomor percobaan terkecil).
     - `tertinggi` â†’ memakai percobaan dengan **nilai tertinggi**.
   - **Nilai post-test** ditentukan oleh pengaturan `pengaturan.pilih_nilai_post`:
     - `tertinggi` (default) â†’ memakai percobaan dengan **nilai tertinggi**.
     - `pertama` â†’ memakai percobaan pertama.
4. Perhitungan N-Gain:

```
g = (nilai_post âˆ’ nilai_pre) / (100 âˆ’ nilai_pre)
```

   Bila `nilai_pre = 100` maka `g = 0` (pembagian dengan nol dihindari).
5. Kategori N-Gain:

| Kategori | Rentang |
|---|---|
| Tinggi | g â‰¥ 0,7 |
| Sedang | 0,3 â‰¤ g < 0,7 |
| Rendah | g < 0,3 |

6. Ketuntasan: `nilai_post â‰¥ mapel_kktp.nilai_kkm` (KKTP untuk mapel & kelas yang sama).
7. Rekap ditampilkan per siswa pada pasangan pre-test/post-test terpilih, lengkap
   dengan grafik serta ekspor Excel/PDF. Filter mapel dan kelas memudahkan rekap
   per kelas maupun per mapel.
8. Penerapan pada aplikasi (Fase 6):
   - Perhitungan: `App\Services\EfektivitasService` (`rekap()`, `hitungGain()`,
     `kategoriGain()`).
   - Halaman: `admin/efektivitas` dan `guru/efektivitas` (guru dibatasi pada
     kuis miliknya).
   - Ekspor: `EksporService::eksporEfektivitas()` dan `EksporService::pdfDaftar()`.
   - Pengujian: `tests/uji-model-fase6.php` dan `tests/uji-fase6.ps1`.

> Batas kategori N-Gain dan nilai KKTP dapat diubah melalui `mapel_kktp` (nilai_kkm) serta
> diturunkan dari konfigurasi aplikasi; aturan pemilihan nilai pre/post diubah melalui
> `pengaturan` (Modul I, Fase 8) tanpa mengubah kode.

---

## 5. Perhitungan Kelayakan Angket (Modul G) â€” Rumus Revisi 2

### 6.1 Rumus utama

```
persentase = (total skor aktual / total skor ideal) x 100
```

- **Total skor aktual** = jumlah skor jawaban seluruh butir (skala Likert 1â€“5).
- **Total skor ideal** = jumlah `skala_max` seluruh butir pada angket (dihitung dari `angket_item`).
- Tidak ada pengurangan skor minimum; seluruh responden dibandingkan terhadap skor ideal.

### 6.2 Perhitungan per aspek

```
persentase aspek = (total skor aktual aspek / total skor ideal aspek) x 100
```

### 6.3 Kategori kelayakan (batas disimpan pada tabel `kategori_kelayakan`)

| Kategori | Rentang Persentase |
|---|---|
| Sangat Layak | 81 â€“ 100 |
| Layak | 61 â€“ 80 |
| Cukup Layak | 41 â€“ 60 |
| Kurang Layak | 21 â€“ 40 |
| Tidak Layak | 0 â€“ 20 |

Kategori ditentukan dengan mencari baris `kategori_kelayakan` yang memuat nilai persentase.
Batas kategori dapat diubah/ditambah melalui modul pengaturan (Fase 8).

### 6.4 Skor total angket

Skor total angket adalah rata-rata persentase seluruh aspek (dapat memperhitungkan `bobot`
butir bila diisi). Kolom saran/masukan setiap responden disimpan pada `angket_responden.saran`
dan diringkas pada laporan ekspor.

### 6.5 Penerapan pada aplikasi (Fase 7)

- Perhitungan: `App\Services\KelayakanService` (`rekap()`, `hitungPersentase()`,
  `kategori()`, `hasilResponden()`). Seluruh nilai dihitung real-time dari
  `angket_item.skala_max` dan `angket_jawaban.skor`; `bobot` belum dipakai dalam
  perhitungan.
- Persentase gabungan = `(jumlah skor aktual seluruh responden / (skor ideal Ã— jumlah
  responden)) Ã— 100`. Rata-rata persentase per responden ditampilkan terpisah.
- Kategori `null` (belum dinilai) selama angket belum memiliki responden.
- Halaman admin: `admin/angket` (daftar), `admin/angket/kelola/{id}` (aspek & butir),
  dan `admin/angket/rekap/{id}` (rekap + ekspor). Halaman penilai:
  `penilai/angket`, `penilai/angket/isi/{id}`, dan `penilai/angket/hasil/{id}`.
- Ekspor Excel: `EksporService::eksporKelayakan()` dengan dua sheet
  (`Rekap Kelayakan` dan `Rekap Aspek`); PDF memakai `EksporService::pdfDaftar()`.
- Pengujian: `tests/uji-model-fase7.php` dan `tests/uji-fase7.ps1`.

---

## 7. Indeks yang Diperlukan

| Tabel | Indeks |
|---|---|
| users | UNIQUE(username), UNIQUE(email) |
| siswa | UNIQUE(nisn), INDEX(kelas_id) |
| guru | UNIQUE(nip), UNIQUE(user_id) |
| pengampu | UNIQUE(guru_id, mapel_id, kelas_id, tahun_ajaran_id), INDEX(mapel_id, kelas_id) |
| materi | INDEX(mapel_id, kelas_id), INDEX(status) |
| soal | INDEX(mapel_id, kelas_id), INDEX(materi_id) |
| soal_opsi | UNIQUE(soal_id, label) |
| soal_kunci | UNIQUE(soal_id, kunci), INDEX(soal_id) |
| kuis | INDEX(mapel_id, kelas_id, jenis), INDEX(status), INDEX(pasangan_id), INDEX(tahun_ajaran_id), INDEX(materi_id) |
| kuis_soal | UNIQUE(kuis_id, soal_id) |
| percobaan | UNIQUE(kuis_id, siswa_id, nomor_percobaan), INDEX(siswa_id), INDEX(kuis_id) |
| percobaan_jawaban | UNIQUE(percobaan_id, soal_id), INDEX(dinilai_oleh) |
| aktivitas_siswa | INDEX(siswa_id, created_at), INDEX(jenis) |
| mapel_kktp | UNIQUE(mapel_id, kelas_id, tahun_ajaran_id, kode) |
| angket | UNIQUE(kode) |
| angket_item | INDEX(aspek_id, urutan) |
| angket_jawaban | UNIQUE(responden_id, item_id) |

---

## 8. Catatan Implementasi Migration (Fase 2)

- Seluruh 26 tabel telah dibuat dan terverifikasi melalui `php spark migrate`
  (36 migration pada `app/Database/Migrations`: 25 migration pembuatan tabel dan
  11 migration penambahan kolom, indeks, serta batasan).
- Tabel dibuat berurutan sesuai nomor di atas (foreign key hanya menuju tabel yang sudah ada).
- **Perluasan Fase 5A** (tabel yang sudah ada diperluas, tanpa tabel kembar) dilakukan melalui
  tiga migration baru: `2026-01-05-000033_Tambah_Tipe_Soal_Bobot_Dan_Tabel_Soal_Kunci`,
  `2026-01-05-000034_Tambah_Tahun_Ajaran_Dan_Materi_Ke_Kuis`, dan
  `2026-01-05-000035_Tambah_Urutan_Opsi_Dan_Penilaian_Ke_Percobaan`.
  Perbaikan kunci asing jawaban dilakukan oleh
  `2026-01-05-000036_Ubah_Foreign_Key_Jawaban_Ke_Restrict`.
  Keempatnya dibuat **idempoten** (aman dijalankan ulang) dan `down()`-nya tidak
  menghapus data tanpa peringatan.
- `kuis.pasangan_id` merupakan FK mandiri, ditambahkan pada migration tabel `kuis`.
- Tipe kolom dibuat eksplisit agar konsisten antara MySQL dan MariaDB.
- `ENUM` digunakan sesuai domain di atas agar validasi dasar dilakukan oleh basis data.
- **Seluruh tabel memiliki `created_at` dan `updated_at`** (diisi otomatis oleh Model CI4
  melalui `$useTimestamps = true`), termasuk tabel log/child seperti `aktivitas_siswa`,
  `percobaan_jawaban`, `angket_jawaban`, `angket_responden`, `materi_lampiran`, dan `db_backup`.
- **Kolom `is_demo`** terdapat pada seluruh tabel yang dapat berisi data contoh (lihat Revisi R8).
  Nilai `1` berarti data demo, `0` berarti data asli. Perintah `php spark demo:bersihkan`
  hanya menghapus baris `is_demo = 1`; data asli hasil impor guru/siswa maupun data asli
  tidak pernah ikut terhapus. Tabel murni produksi (pengaturan, tahun_ajaran, kategori_kelayakan,
  kelas, mata_pelajaran, db_backup) tidak memiliki kolom ini.
- Tabel `pengaturan` diisi **satu baris** konfigurasi awal melalui seeder, termasuk
  `pilih_nilai_pre = 'pertama'` dan `pilih_nilai_post = 'tertinggi'`.
- `kategori_kelayakan` diisi 5 baris sesuai tabel pada Â§5.3.
- Seeder awal membuat: 1 admin, 2 guru + profil, 1 penilai ahli materi, 1 penilai ahli media,
  4 siswa + profil, 6 kelas, 3 mata pelajaran, 4 data pengampu, 2 materi, 4 soal (16 opsi),
  3 kuis (latihan + pre-test + post-test berpasangan), 2 KKTP, 4 instrumen angket
  (8 aspek, 16 butir), serta 2 responden contoh beserta jawabannya.

---

## 9. Penerapan Dasbor Akhir, Pengaturan, dan Cadangan (Fase 8)

- **Dasbor akhir** (`App\Services\DasborService`) menghitung real-time:
  ringkasan jumlah data, aktivitas harian 14 hari, distribusi nilai percobaan
  final, komposisi akun per peran, ringkasan kelayakan angket, aktivitas siswa
  terbaru, dan informasi sistem. Tidak ada tabel cache.
- **Pengaturan** (`Admin\PengaturanController`) memakai satu baris `pengaturan`
  (`id = 1`) untuk profil sekolah, logo, `pilih_nilai_pre`, `pilih_nilai_post`,
  dan empat kolom `wajib_ganti_sandi_*`. Kategori kelayakan dikelola melalui
  `kategori_kelayakan` dengan validasi `min_persentase <= max_persentase`.
  Logo disimpan pada `public/uploads/pengaturan`.
- **Cadangan** (`App\Services\BackupService`) menyusun dump SQL dari
  `SHOW CREATE TABLE` dan `INSERT` seluruh tabel, menulisnya ke
  `writable/backups/<nama>.sql`, lalu mencatat nama, path, ukuran, dan pembuat
  pada `db_backup`. Nama berkas dibuat sistem; unduhan dan penghapusan hanya
  menyentuh folder cadangan (path traversal ditolak). Pemulihan dilakukan
  manual.
- **Halaman**: `admin/dashboard` (dasbor akhir), `admin/pengaturan`
  (tiga tab), dan `admin/backup` (daftar, buat, unduh, hapus). Menu dikelompokkan
  pada **Sistem**.
- **Pengujian**: `tests/uji-model-fase8.php` dan `tests/uji-fase8.ps1`.

