# ISSUE REPORT TEMPLATE — E-Belajar SDK Bombo
## Formulir Laporan Masalah (Pilot Sekolah)

> Salin template ini untuk setiap masalah. KIRIM ke pengembang beserta lampiran log/screenshot.
> Jangan menulis data pribadi siswa secara tidak perlu pada laporan.

---

## Formulir Laporan

| Field | Isian |
|---|---|
| **ID Laporan** | ISSUE-YYYYMMDD-NN (mis. ISSUE-20261120-01) |
| **Tanggal dilaporkan** | ................................................ |
| **Pelapor** | ................................................ |
| **Sekolah** | ................................................ |
| **Komputer / label** | ................................................ |
| **OS** | Windows 10 / 11 — 64 bit / build: ................ |
| **Versi aplikasi** | 1.0.0 (`VERSION.txt`) |
| **Hash ZIP yang dipakai** | ................................................ |
| **Halaman / modul** | ................................................ |
| **Nama tombol / fitur** | ................................................ |
| **Severity** | `[ ] P0 Kritis` `[ ] P1 Tinggi` `[ ] P2 Sedang` `[ ] P3 Rendah` |
| **Status** | `[ ] OPEN` `[ ] IN PROGRESS` `[ ] FIXED` `[ ] VERIFIED` `[ ] CLOSED` `[ ] CANNOT REPRODUCE` |

### 1. Perilaku Aktual
Jelaskan apa yang terjadi secara spesifik (termasuk pesan error lengkap):

```
..........................................................................
..........................................................................
```

### 2. Perilaku yang Diharapkan
```
..........................................................................
..........................................................................
```

### 3. Langkah Reproduksi
1. .....................................................................
2. .....................................................................
3. .....................................................................
4. .....................................................................

### 4. Lingkungan
| Item | Nilai |
|---|---|
| Browser & versi | ................................................ |
| Resolusi layar | ................................................ |
| Koneksi internet | `[ ] Aktif` `[ ] Putus` |
| Sudah pernah restart aplikasi? | `[ ] Ya` `[ ] Tidak` |
| APP_KEY diubah? | `[ ] Tidak` `[ ] Ya (jelaskan: ..........................)` |

### 5. Lampiran
- [ ] Screenshot error
- [ ] Log command prompt `MULAI.bat`
- [ ] Log browser (F12 → Console)
- [ ] File `writable/logs/................................`
- [ ] File SQL backup (jika terkait data)

### 6. Penanganan (diisi pengembang)

| Field | Isian |
|---|---|
| Akar masalah | ........................................................ |
| File yang diperbaiki | ........................................................ |
| Versi perbaikan | ........................................................ |
| Tanggal selesai | ........................................................ |
| Cara verifikasi | ........................................................ |

### 7. Verifikasi Pelapor

| Field | Isian |
|---|---|
| Sudah diuji ulang? | `[ ] Ya` `[ ] Tidak` |
| Hasil uji ulang | `[ ] PASS` `[ ] FAIL` |
| Nama & tanda tangan | ........................................................ |
| Tanggal | ........................................................ |

---

## Panduan Severity

| Level | Definisi | Contoh | Tindakan |
|---|---|---|---|
| **P0 — Kritis** | Aplikasi tidak bisa dipakai / data hilang / kredensial bocor | Tidak bisa login, DB corrupt, port 8080 tidak merespons | Hentikan pemakaian, eskalasi segera |
| **P1 — Tinggi** | Fitur utama gagal tapi aplikasi masih bisa dipakai | Modal Reset Password/Hapus tidak muncul; backup/restore gagal | Lapor ≤ 1×24 jam |
| **P2 — Sedang** | Gangguan tampilan/UX, ada workaround | Modal kurang rapi di 360 px | Lapor terjadwal |
| **P3 — Rendah** | Pertanyaan, saran, typo | Perkataan di panduan kurang jelas | Dicatat |

---

## Contoh Pengisian (ilustrasi — bukan hasil uji nyata)

```
ID Laporan      : ISSUE-20261120-01
Tanggal         : 2026-11-20
Pelapor         : Admin Sekolah Contoh
Severity        : P1
Halaman/modul   : Manajemen Users
Nama tombol     : Reset Password
Perilaku aktual : Tombol diklik tetapi modal tidak muncul; tidak ada pesan error.
Diharapkan      : Modal reset password muncul dan menampilkan nama user terpilih.
Reproduksi      : 1. Login sebagai admin
                  2. Buka menu Users
                  3. Klik tombol Reset Password pada baris guru
Langkah 4       : Amati tidak ada modal.
Lampiran        : screenshot-users.png, console-browser.txt
```

> Contoh di atas **hanya format**, bukan temuan yang sudah diverifikasi di sekolah.
