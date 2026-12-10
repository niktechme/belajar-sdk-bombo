# HANDOVER CHECKLIST — E-Belajar SDK Bombo
## Checklist Serah Terima & Berita Acara Pengujian/Penerimaan

> **Status:** FORMULIR KOSONG — pilot sekolah **belum dilakukan**.
> Jangan menandatangani berita acara penerimaan sebelum UAT di sekolah benar-benar lulus.

---

## 1. Identitas Serah Terima

| Field | Isian |
|---|---|
| Nama sekolah | ........................................................ |
| Alamat / kontak | ........................................................ |
| Komputer target / label | ........................................................ |
| Tanggal serah terima | ........................................................ |
| Pihak penyerah (pengembang) | ........................................................ |
| Pihak penerima (sekolah) | ........................................................ |
| Versi aplikasi | 1.0.0 (`VERSION.txt`) |
| Hash ZIP | `60187096CA96D5E5E1583BD41CCE8CDCA578CB028F7B42AA4954A9CEBB534165` (verifikasi ulang di sekolah) |

---

## 2. Checklist Serah Terima File

| # | Item | Format | Diserahkan | Diterima | Keterangan |
|---|---|---|---|---|---|
| F1 | Paket aplikasi ZIP | `E-Belajar-SDK-Bombo-Portable.zip` | [ ] | [ ] | |
| F2 | Checksum | `SHA256SUMS.txt` | [ ] | [ ] | |
| F3 | Rencana pilot | `PHASE-10-PILOT-PLAN.md` | [ ] | [ ] | |
| F4 | Checklist instalasi sekolah | `SCHOOL-DEPLOYMENT-CHECKLIST.md` | [ ] | [ ] | |
| F5 | SOP administrator | `ADMINISTRATOR-SOP.md` | [ ] | [ ] | |
| F6 | SOP backup/restore | `BACKUP-RESTORE-SOP.md` | [ ] | [ ] | |
| F7 | Formulir UAT | `USER-ACCEPTANCE-TEST.md` | [ ] | [ ] | |
| F8 | Template laporan masalah | `ISSUE-REPORT-TEMPLATE.md` | [ ] | [ ] | |
| F9 | Panduan pengguna | `USER-MANUAL.md` | [ ] | [ ] | |
| F10 | Panduan instalasi | `INSTALLATION-GUIDE.md` | [ ] | [ ] | |
| F11 | Requirement runtime | `RUNTIME-REQUIREMENTS.md` | [ ] | [ ] | |
| F12 | Checklist ini | `HANDOVER-CHECKLIST.md` | [ ] | [ ] | |

---

## 3. Checklist Serah Terima Konfigurasi & Data

| # | Item | Status | Keterangan |
|---|---|---|---|
| K1 | Aplikasi terinstal di komputer sekolah | [ ] | |
| K2 | APP_KEY / encryption key unik untuk sekolah ini | [ ] | Jangan disalin dari komputer lain |
| K3 | Kunci enkripsi **tidak** dikirim/dicatat di dokumen publik | [ ] | |
| K4 | Akun administrator dibuat & kata sandi diserahkan tertutup | [ ] | |
| K5 | Nama sekolah & tahun ajaran sesuai | [ ] | |
| K6 | Data guru/siswa/kelas/rombel sesuai yang disetujui | [ ] | |
| K7 | Tidak ada data pribadi/kredensial development ikut terkirim | [ ] | |
| K8 | Backup awal dibuat & disimpan di media terpisah | [ ] | |
| K9 | Lokasi folder instalasi dicatat | [ ] | ........................................ |
| K10 | Port yang dipakai dicatat (default 8080 / 3399) | [ ] | |

---

## 4. Checklist Bukti Pengujian

| # | Bukti | Status | Keterangan |
|---|---|---|---|
| T1 | Verifikasi hash ZIP | [ ] | Sesuai `SHA256SUMS.txt` |
| T2 | Checklist instalasi sekolah diisi lengkap | [ ] | `SCHOOL-DEPLOYMENT-CHECKLIST.md` |
| T3 | UAT sekolah diisi & seluruh skenario wajib PASS | [ ] | `USER-ACCEPTANCE-TEST.md` |
| T4 | Uji backup/restore di sekolah | [ ] | `BACKUP-RESTORE-SOP.md` |
| T5 | Uji offline (tanpa internet) | [ ] | |
| T6 | Uji multi-instalasi (jika lebih dari 1 komputer) | [ ] | |
| T7 | Tidak ada temuan P0/P1 yang belum selesai | [ ] | Lihat `ISSUE-REPORT-TEMPLATE.md` |
| T8 | Log error disimpan sebagai lampiran | [ ] | |

---

## 5. Berita Acara Pengujian dan Penerimaan

**Nomor:** BA-............./............/........

Pada hari ini, .............................. tanggal .............................., kami yang bertanda tangan di bawah ini:

**Pihak Penyerah (Pengembang):**
Nama: .............................................. Jabatan: ....................................

**Pihak Penerima (Sekolah):**
Nama: .............................................. Jabatan: ....................................

Bersama ini menyatakan bahwa telah dilakukan:

1. Serah terima paket aplikasi **E-Belajar SDK Bombo** versi ..................
2. Pengujian instalasi dan konfigurasi pada komputer sekolah.
3. Pengujian fungsional, backup/restore, keamanan, dan mode offline.
4. Pemeriksaan terhadap dokumen prosedur operasional.

**Hasil pengujian:**

| Aspek | Hasil |
|---|---|
| Instalasi & konfigurasi awal | `[ ] LULUS` `[ ] TIDAK LULUS` |
| UAT fungsional | `[ ] LULUS` `[ ] TIDAK LULUS` |
| Backup & restore | `[ ] LULUS` `[ ] TIDAK LULUS` |
| Mode offline | `[ ] LULUS` `[ ] TIDAK LULUS` |
| Keamanan (CSRF, auth, APP_KEY unik, localhost) | `[ ] LULUS` `[ ] TIDAK LULUS` |
| Temuan P0/P1 belum selesai | `[ ] TIDAK ADA` `[ ] ADA: ........................................` |

**Keputusan penerimaan:**
`[ ] DITERIMA` — aplikasi siap dipakai operasional di sekolah.
`[ ] DITERIMA BERSYARAT` — dengan syarat: ........................................................
`[ ] DITOLAK` — alasan: ..............................................................................
`[ ] BELUM DAPAT DIPUTUSKAN` — pilot belum dilaksanakan (UAT sekolah belum diisi).

Demikian berita acara ini dibuat untuk dipergunakan sebagaimana mestinya.

| | Penyerah | Penerima |
|---|---|---|
| Nama | ........................................ | ........................................ |
| Tanda tangan | ........................................ | ........................................ |
| Tanggal | ........................................ | ........................................ |

**Saksi (guru/operator):**
Nama: .................................... Tanda tangan: ....................................

---

## 6. Lampiran Berita Acara

| # | Lampiran | Ada |
|---|---|---|
| L1 | `SCHOOL-DEPLOYMENT-CHECKLIST.md` terisi | [ ] |
| L2 | `USER-ACCEPTANCE-TEST.md` terisi | [ ] |
| L3 | Log backup/restore | [ ] |
| L4 | Screenshot kondisi aplikasi | [ ] |
| L5 | Daftar laporan masalah & status | [ ] |
| L6 | Foto kondisi komputer/sekolah (opsional) | [ ] |

---

## 7. Catatan Penting

- Berita acara ini **kosong** dan belum ditandatangani.
- Pilot sekolah **belum dilaksanakan**, sehingga tidak ada klaim penerimaan.
- Temuan **P0** pada ZIP lama sudah diperbaiki; paket final lolos uji development (lihat `PHASE-10-PILOT-PLAN.md` §3.4). Serah terima fisik paket boleh dilakukan, tetapi **penerimaan operasional baru dapat ditandatangani setelah UAT sekolah benar-benar dilaksanakan**.
- Tidak ada `git push` yang dilakukan.
