# USER ACCEPTANCE TEST (UAT) — E-Belajar SDK Bombo
## Formulir UAT Pilot Sekolah

| Field | Isian |
|---|---|
| Sekolah | ........................................................ |
| Komputer uji | ........................................................ |
| OS | Windows 10 / 11 — 64 bit |
| Tanggal UAT | ........................................................ |
| Penguji | ........................................................ |
| Versi aplikasi | 1.0.0 (`VERSION.txt`) |
| Hash ZIP | `60187096CA96D5E5E1583BD41CCE8CDCA578CB028F7B42AA4954A9CEBB534165` (paket final Fase 10, terverifikasi `Get-FileHash`) |

---

## Penting — Status Awal

**Seluruh hasil di bawah adalah `NOT TESTED` untuk lingkungan sekolah.**
Kolom "Development" **bukan bukti pilot sekolah**. Isi kolom "Sekolah" hanya setelah pengujian benar-benar dilakukan.

Rincian kolom Development:
- **R1–R7 (Portable Runtime)** — `PASS (dev)` = benar-benar diuji pada paket final Fase 10 (lihat `PHASE-10-PILOT-PLAN.md` §3.4).
- **Skenario lain** — `Klaim lama` = klaim historis Fase 7–9 yang dibuat sebelum ZIP diperbaiki; **belum diverifikasi ulang** pada paket final dan tidak boleh dipakai sebagai bukti rilis.

**Legenda status:** `PASS` · `FAIL` · `BLOCKED` · `NOT TESTED`

---

## 1. Portable Runtime

| # | Skenario | Development | Sekolah | Bukti / Catatan |
|---|---|---|---|---|
| R1 | Ekstrak ZIP ke folder baru tanpa error | PASS (dev) | NOT TESTED | 5.317 file diekstrak di `D:\temp\release-test-A` |
| R2 | `MULAI.bat` mendeteksi PHP portable | PASS (dev) | NOT TESTED | PHP 8.4.25 terdeteksi |
| R3 | MySQL portable berjalan | PASS (dev) | NOT TESTED | `--initialize-insecure` + ping sukses di port 3399 |
| R4 | Berjalan tanpa XAMPP/PHP/MySQL/Composer/Node.js global | PASS (dev) | NOT TESTED | `php.exe -n -v` sukses dengan PATH hanya `C:\Windows\System32;C:\Windows` |
| R5 | Browser terbuka otomatis | PASS (dev) | NOT TESTED | Log: `[5/7] Server siap. Membuka browser...` |
| R6 | `STOP.bat` menghentikan proses dengan aman | PASS (dev) | NOT TESTED | Tidak ada proses `php.exe`/`mysqld.exe` dari folder instalasi |
| R7 | Jalankan ulang → data persisten | PASS (dev) | NOT TESTED | Restart A → `Invoke-WebRequest` HTTP 200; instalasi B APP_KEY berbeda |

## 2. UI & Functional Regression

| # | Skenario | Development | Sekolah | Bukti / Catatan |
|---|---|---|---|---|
| U1 | Tombol **Reset Password** membuka modal | Klaim lama | NOT TESTED | |
| U2 | Modal menampilkan informasi user yang benar | Klaim lama | NOT TESTED | |
| U3 | Form reset + validasi input berfungsi | Klaim lama | NOT TESTED | |
| U4 | Notifikasi berhasil/gagal muncul | Klaim lama | NOT TESTED | |
| U5 | Modal tutup via × dan Batal | Klaim lama | NOT TESTED | |
| U6 | Tombol **Hapus** membuka modal konfirmasi | Klaim lama | NOT TESTED | |
| U7 | Info data yang dihapus benar | Klaim lama | NOT TESTED | |
| U8 | **Batal** tidak menghapus data | Klaim lama | NOT TESTED | |
| U9 | **Konfirmasi** menghapus & data diperbarui | Klaim lama | NOT TESTED | |
| U10 | CSRF & otorisasi tetap aktif saat hapus | Klaim lama | NOT TESTED | |
| U11 | Modal Tambah/Edit/Detail berfungsi | Klaim lama | NOT TESTED | |
| U12 | Modal Import/Export berfungsi | Klaim lama | NOT TESTED | |
| U13 | Klik mouse & navigasi keyboard | Klaim lama | NOT TESTED | |
| U14 | Buka/tutup modal berulang kali | Klaim lama | NOT TESTED | |
| U15 | Resolusi 360 px | Klaim lama | NOT TESTED | |
| U16 | Resolusi desktop | Klaim lama | NOT TESTED | |
| U17 | Tidak ada error JavaScript (F12 → Console) | Klaim lama | NOT TESTED | |
| U18 | Berfungsi tanpa internet | Klaim lama | NOT TESTED | |

## 3. Database & Data Integrity

| # | Skenario | Development | Sekolah | Bukti / Catatan |
|---|---|---|---|---|
| D1 | Instalasi pertama (wizard) | Klaim lama | NOT TESTED | |
| D2 | Login administrator | Klaim lama | NOT TESTED | |
| D3 | CRUD data guru/siswa/kelas/rombel | Klaim lama | NOT TESTED | |
| D4 | Relasi antar tabel | Klaim lama | NOT TESTED | |
| D5 | Validasi form | Klaim lama | NOT TESTED | |
| D6 | Backup database | Klaim lama | NOT TESTED | |
| D7 | Restore database | Klaim lama | NOT TESTED | |
| D8 | Konsistensi setelah restore | Klaim lama | NOT TESTED | |

## 4. Import CSV

| # | Skenario | Development | Sekolah | Bukti / Catatan |
|---|---|---|---|---|
| C1 | CSV valid | Klaim lama | NOT TESTED | |
| C2 | CSV kosong | Klaim lama | NOT TESTED | |
| C3 | Kolom wajib hilang | Klaim lama | NOT TESTED | |
| C4 | CSV duplikat | Klaim lama | NOT TESTED | |
| C5 | Karakter khusus / UTF-8 | Klaim lama | NOT TESTED | |
| C6 | Jumlah data besar | Klaim lama | NOT TESTED | |
| C7 | Laporan baris berhasil & gagal | Klaim lama | NOT TESTED | |

## 5. Security

| # | Skenario | Development | Sekolah | Bukti / Catatan |
|---|---|---|---|---|
| S1 | CSRF (form tanpa token ditolak) | Klaim lama | NOT TESTED | |
| S2 | Authentication | Klaim lama | NOT TESTED | |
| S3 | Authorization / role | Klaim lama | NOT TESTED | |
| S4 | Session | Klaim lama | NOT TESTED | |
| S5 | Password reset | Klaim lama | NOT TESTED | |
| S6 | SQL injection protection | Klaim lama | NOT TESTED | |
| S7 | File upload validation | Klaim lama | NOT TESTED | |
| S8 | Kredensial DB tidak tampil | Klaim lama | NOT TESTED | |
| S9 | Localhost binding | Klaim lama | NOT TESTED | |
| S10 | APP_KEY unik per instalasi | Klaim lama | NOT TESTED | |

## 6. Multi-Installation

| # | Skenario | Development | Sekolah | Bukti / Catatan |
|---|---|---|---|---|
| M1 | Ekstrak ke dua folder berbeda | Klaim lama | NOT TESTED | |
| M2 | APP_KEY berbeda | Klaim lama | NOT TESTED | |
| M3 | Database terisolasi | Klaim lama | NOT TESTED | |
| M4 | Folder data tidak tercampur | Klaim lama | NOT TESTED | |
| M5 | Kedua instalasi tidak saling merusak | Klaim lama | NOT TESTED | |

---

## 7. Ringkasan Hasil UAT Sekolah

| Kategori | PASS | FAIL | BLOCKED | NOT TESTED |
|---|---|---|---|---|
| Portable Runtime | 0 | 0 | 0 | 7 |
| UI & Functional | 0 | 0 | 0 | 18 |
| Database & Integrity | 0 | 0 | 0 | 8 |
| Import CSV | 0 | 0 | 0 | 7 |
| Security | 0 | 0 | 0 | 10 |
| Multi-Installation | 0 | 0 | 0 | 5 |
| **TOTAL** | **0** | **0** | **0** | **55** |

> Belum ada satu pun skenario yang benar-benar diuji di komputer sekolah. Ini bukan hasil gagal, melainkan **belum dijalankan**.

---

## 8. Kesimpulan & Tanda Tangan

**Kesimpulan UAT:** `[ ] DITERIMA` `[ ] DITOLAK` `[ ] BELUM DAPAT DIPUTUSKAN (pilot belum dijalankan)`

| Peran | Nama | Tanda tangan | Tanggal |
|---|---|---|---|
| Penguji sekolah (guru) | | | |
| Administrator sekolah | | | |
| Perwakilan pengembang | | | |

**Catatan tambahan:** ..............................................................................

