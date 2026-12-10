# ADMINISTRATOR SOP — E-Belajar SDK Bombo (Portable Windows)
## Standar Operasional Prosedur Administrator Sekolah

**Berlaku untuk:** Administrator sekolah / operator aplikasi.
**Prinsip:** aplikasi berjalan lokal (localhost), offline, tanpa XAMPP/MySQL global.
**Status dokumen:** Siap dipakai setelah paket dinyatakan layak (lihat `PHASE-10-PILOT-PLAN.md`).

---

## 1. Peran & Tanggung Jawab

| Peran | Tugas utama |
|---|---|
| Administrator aplikasi | Menghidupkan/mematikan aplikasi, mengelola akun & data, backup, memantau error |
| Guru | Menggunakan fitur pembelajaran, mengelola materi/soal sesuai hak akses |
| Siswa | Mengakses materi dan mengerjakan tugas sesuai hak akses |
| Pengembang | Hanya menangani laporan masalah eskalasi (P0/P1) |

**Aturan penting:**
- Jangan membagikan password admin.
- Jangan menyalin file `.env` atau `install.lock` antar komputer.
- Jangan mengubah `encryption.key` / APP_KEY pada instalasi yang sudah berjalan.
- Jangan menjalankan aplikasi dari folder yang ter-sinkron cloud (OneDrive/Dropbox) saat aktif.

---

## 2. SOP Menjalankan Aplikasi (Harian)

1. Buka folder instalasi, mis. `D:\E-Belajar\`.
2. Klik ganda **`MULAI.bat`**.
3. Tunggu hingga muncul keterangan PHP dan MySQL siap.
4. Browser akan terbuka di `http://127.0.0.1:8080`. Jika tidak, buka manual.
5. Login dengan akun admin/guru/siswa.
6. Setelah selesai, tutup aplikasi melalui **`STOP.bat`** atau Ctrl-C pada jendela command prompt.

**Jika port bentrok** (8080/3399 dipakai program lain):
- Ubah `set "SERVER_PORT=8080"` dan/atau `set "DB_PORT=3399"` pada `MULAI.bat`, lalu sesuaikan `app.baseURL` di `.env`.
- Pastikan `.env` dan `MULAI.bat` konsisten.

**Jika browser tidak terbuka otomatis:** buka manual ke alamat `http://127.0.0.1:<SERVER_PORT>`.

---

## 3. SOP Menghentikan Aplikasi

1. Tutup browser (opsional).
2. Jalankan **`STOP.bat`** ATAU tekan `Ctrl+C` di jendela `MULAI.bat`.
3. Verifikasi di Task Manager: tidak ada proses `php.exe` / `mysqld.exe` dari folder instalasi ini.
4. Jangan mematikan komputer saat MySQL sedang menulis data.

---

## 4. SOP Pengelolaan Akun & Hak Akses

| Aktivitas | Langkah |
|---|---|
| Tambah akun guru/siswa | Menu Users → Tambah → isi data → simpan. Gunakan username unik. |
| Ubah peran | Menu Users → Edit → pilih role (admin/guru/siswa) → simpan. |
| Nonaktifkan akun | Menu Users → Edit → ubah status menjadi nonaktif (jangan hapus jika ada riwayat terkait). |
| Reset password | Menu Users → tombol **Reset Password** → modal muncul → isi password baru → konfirmasi. |
| Hapus akun | Menu Users → tombol **Hapus** → modal konfirmasi → periksa nama → klik Konfirmasi. |

**Catatan verifikasi modal:** tombol Reset Password dan Hapus **harus** memunculkan modal. Jika tidak muncul, laporkan dengan `ISSUE-REPORT-TEMPLATE.md` (severity P1) — jangan menghapus data lewat cara lain.

**Aturan hak akses:** jangan mengubah aturan bisnis/role. Admin tidak boleh menghapus akun yang masih menjadi relasi data penting tanpa konfirmasi.

---

## 5. SOP Pengelolaan Data (Guru, Siswa, Kelas, Rombel)

1. Buka menu terkait (Guru / Siswa / Kelas / Rombel).
2. **Tambah:** klik Tambah → isi form → validasi perhatikan field wajib → Simpan.
3. **Edit:** klik Edit pada baris data → ubah → Simpan.
4. **Detail:** klik Detail untuk melihat tanpa mengubah.
5. **Hapus:** klik Hapus → baca info data pada modal → Konfirmasi. Tombol **Batal** membatalkan.
6. Setiap perubahan harus muncul notifikasi berhasil/gagal.

**Validasi yang dijaga:** NIP/NISN unik, field wajib tidak kosong, format email benar, kelas/rombel harus ada.

---

## 6. SOP Import CSV

1. Siapkan file CSV UTF-8 dengan header sesuai format (lihat `USER-MANUAL.md`).
2. Menu Import → pilih file → jalankan import.
3. Catat laporan: jumlah baris **berhasil**, **dilewati/gagal**, dan alasannya.
4. Periksa duplikat (NIP/NISN). Import dirancang idempoten → menjalankan ulang tidak membuat data ganda.
5. Simpan laporan import sebagai lampiran berita acara.

**Dilarang:** mengimpor data asli/sensitif ke komputer uji; membagikan CSV berisi data pribadi tanpa kebutuhan.

---

## 7. SOP Penggunaan Offline

1. Pastikan seluruh aset (CSS/JS/font/gambar) berasal dari folder instalasi — tidak ada CDN.
2. Putuskan koneksi internet (Wi-Fi/kabel).
3. Jalankan `MULAI.bat` → buka `http://127.0.0.1:8080` → login.
4. Uji: navigasi menu, buka materi, submit form, lihat gambar/logo.
5. Jika ada permintaan internet, laporkan sebagai temuan **P1**.

Aplikasi tidak memerlukan internet untuk beroperasi. Yang dibutuhkan hanyalah browser lokal.

---

## 8. SOP Keamanan

| Topik | Aturan |
|---|---|
| APP_KEY / encryption key | Dibuat otomatis saat instalasi pertama. Unik per komputer. **Jangan disalin/ubah.** |
| Kredensial database | Tidak pernah ditampilkan di layar. Root DB lokal tanpa password hanya untuk akses 127.0.0.1. |
| Password admin | Minimal 6 karakter, simpan tertutup, ganti jika diketahui orang lain. |
| CSRF | Jangan menonaktifkan proteksi CSRF. Form yang ditolak (403) bukan bug. |
| Akses | Server hanya terikat pada `127.0.0.1`; jangan diubah ke `0.0.0.0` tanpa persetujuan. |
| File upload | Hanya format yang diizinkan. Tolak `.exe`/`.php` yang disamarkan. |
| Backup | Simpan di media terpisah; batasi akses fisik. |

---

## 9. SOP Monitoring & Log

- Jika aplikasi error, lihat jendela command prompt `MULAI.bat` dan `writable/logs/`.
- Jangan menghapus log sebelum masalah didokumentasikan dengan `ISSUE-REPORT-TEMPLATE.md`.
- Pantau ruang disk (`runtime/database/data/` dan `writable/`) secara berkala.
- Laporkan segala error JavaScript dari browser (F12 → Console).

---

## 10. Eskalasi

| Severity | Contoh | Tindakan |
|---|---|---|
| P0 | Aplikasi tidak bisa dibuka sama sekali, data hilang | Hentikan penggunaan, lapor pengembang segera |
| P1 | Modal tidak muncul, login gagal, backup/restore gagal | Lapor dalam 1×24 jam |
| P2 | Tampilan kurang rapi di resolusi tertentu | Lapor terjadwal |
| P3 | Pertanyaan prosedur | Konsultasi admin/pengembang |

Gunakan `ISSUE-REPORT-TEMPLATE.md` untuk semua laporan.

---

## 11. Ringkasan Harian (opsional)

| Tanggal | Buka aplikasi | Tutup aplikasi | Backup | Masalah |
|---|---|---|---|---|
| | [ ] | [ ] | [ ] | |
