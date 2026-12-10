# BACKUP & RESTORE SOP — E-Belajar SDK Bombo
## Standar Operasional Prosedur Backup dan Restore Database

**Status:** Prosedur siap pakai. **Uji backup/restore di komputer sekolah: NOT TESTED.**
**File terkait:** `BACKUP.bat`, `RESTORE.bat`, folder `backups/`, folder `writable/backups/`.

---

## 1. Prinsip Backup

- Backup **wajib** dilakukan sebelum: perubahan besar data, import massal, update aplikasi, atau pemindahan komputer.
- Backup harian disarankan untuk sekolah yang aktif memakai aplikasi.
- Simpan minimal **3 salinan terakhir** di lokasi berbeda (folder lokal + flashdisk/eksternal).
- Jangan menyimpan backup di folder yang sama dengan `runtime/database/data/`.
- Jangan mengirim backup berisi data siswa melalui email/WhatsApp tanpa kebutuhan dan perlindungan.

---

## 2. Prosedur Backup (BACKUP.bat)

1. Tutup aplikasi (`STOP.bat`) — **disarankan** agar konsisten. Jika tidak bisa, pastikan tidak ada transaksi yang sedang berjalan.
2. Buka folder instalasi.
3. Klik ganda **`BACKUP.bat`**.
4. Tunggu hingga muncul notifikasi selesai.
5. Periksa file hasil di folder `backups/` dengan pola `ebelajar_backup-YYYYMMDD_HHMMSS.sql`.
6. Pastikan ukuran file > 0 byte dan isi dimulai dengan pernyataan SQL (struktur tabel).
7. Salin file backup ke media eksternal.
8. Isi tabel log di §5.

**Jika backup gagal:**
- Periksa pesan error pada jendela `BACKUP.bat`.
- Pastikan MySQL portable aktif atau dapat diakses di port yang dikonfigurasi.
- Pastikan folder `backups/` dapat ditulis.
- Laporkan dengan `ISSUE-REPORT-TEMPLATE.md` (P1).

---

## 3. Prosedur Restore (RESTORE.bat)

> **PERINGATAN:** Restore akan ** menimpa** database saat ini. Lakukan backup dulu sebelum restore.

1. Tutup aplikasi (`STOP.bat`).
2. Pastikan file backup yang akan dipakai tersedia dan ukurannya > 0.
3. Klik ganda **`RESTORE.bat`**.
4. Pilih file backup dari daftar yang ditampilkan.
5. Baca konfirmasi dengan saksama, lalu ketik Ya / tekan tombol Konfirmasi.
6. Tunggu proses selesai. Jangan mematikan komputer.
7. Jalankan `MULAI.bat` kembali.
8. Verifikasi data (lihat §4).

**Jika restore gagal:**
- Jangan menghapus file backup.
- Catat pesan error lengkap.
- Laporkan sebagai **P0** jika data tidak bisa dikembalikan.

---

## 4. Verifikasi Konsistensi Setelah Restore

| # | Pemeriksaan | Status | Keterangan |
|---|---|---|---|
| V1 | Aplikasi bisa dibuka & login berhasil | [ ] | |
| V2 | Jumlah user sesuai backup | [ ] | |
| V3 | Jumlah guru sesuai backup | [ ] | |
| V4 | Jumlah siswa sesuai backup | [ ] | |
| V5 | Kelas & rombel masih terhubung | [ ] | |
| V6 | Relasi data (guru↔kelas, siswa↔rombel) utuh | [ ] | |
| V7 | pengaturan sekolah & tahun ajaran sesuai | [ ] | |
| V8 | Tidak ada data ganda / orphan | [ ] | |
| V9 | APP_KEY tidak berubah | [ ] | Restore DB **tidak boleh** mengubah kunci enkripsi |
| V10 | Tidak ada error di log | [ ] | |

**Catatan penting:** restore database **tidak boleh** mengubah `encryption.key`/APP_KEY. Jika kunci berubah, session dan data terenkripsi bisa rusak.

---

## 5. Log Backup & Restore

| Tanggal | Jenis (Backup/Restore) | Nama file | Ukuran | Hasil | Pelaksana | Keterangan |
|---|---|---|---|---|---|---|
| | | | | | | |
| | | | | | | |
| | | | | | | |

---

## 6. Jadwal yang Disarankan

| Frekuensi | Aktivitas | Penanggung jawab |
|---|---|---|
| Setiap hari aktif | Backup harian | Admin sekolah |
| Sebelum import massal | Backup + catat jumlah data sebelum | Admin sekolah |
| Sebelum update aplikasi | Backup penuh + salin `.env` (tersimpan aman) | Admin + pengembang |
| Mingguan | Uji restore ke komputer uji terpisah | Admin sekolah |
| Bulanan | Salin backup ke media eksternal & uji readability | Admin sekolah |

---

## 7. Status Pengujian

| Lingkungan | Backup | Restore | Konsistensi | Keterangan |
|---|---|---|---|---|
| Development — Fase 1–9 (ZIP lama) | Klaim lulus | Klaim lulus | Klaim lulus | **Superseded**: ZIP lama cacat (Fase 10 §3.2), tidak dipakai sebagai bukti rilis |
| Development — paket final Fase 10 | **PASS** | **PASS** | **PASS** | Diuji dari ekstraksi bersih: dump 50.917 byte; restore sukses; `users`=1, `pengaturan`=1 (Fase 10 §3.4) |
| Komputer sekolah (Fase 10) | **NOT TESTED** | **NOT TESTED** | **NOT TESTED** | Harus diisi setelah pilot |

---

## 8. Tanda Tangan

| Peran | Nama | Tanda tangan | Tanggal |
|---|---|---|---|
| Pelaksana backup/restore | | | |
| Admin sekolah | | | |
