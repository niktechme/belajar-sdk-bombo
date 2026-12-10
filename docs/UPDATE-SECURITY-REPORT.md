# UPDATE SECURITY REPORT — E-Belajar SDK Bombo
## Analisis Keamanan Sistem Pembaruan Portable

| Field | Nilai |
|---|---|
| Status | **DESIGN & AUDIT ONLY — BELUM ADA IMPLEMENTASI** |
| Lingkup | Paket update, `UPDATE.bat`, verifikasi, backup, migrasi, rollback |
| Baseline | `1.0.0`, ZIP Fase 10 `60187096…E2EAB` |
| Lingkungan | Windows 10/11 64-bit, offline, single-school |
| Perubahan source | **Tidak ada** |

> Laporan ini menilai **desain**. Tidak ada kontrol yang boleh dianggap aktif sampai `UPDATE.bat` diimplementasikan dan diuji. Semua status kontrol adalah **PROPOSED**.

---

## 1. Aset yang Dilindungi

| Aset | Lokasi | Dampak jika bocor/rusak |
|---|---|---|
| Database sekolah | `runtime/database/data/`, MySQL | Kehilangan data siswa/guru/nilai/absensi |
| Uploads | `public/uploads/**` | Kehilangan logo, foto, lampiran |
| Kunci enkripsi | `.env` `encryption.key` | Data terenkripsi/sesi masa depan tidak dapat dibuka |
| Kredensial DB | `.env` | Akses tidak sah ke database |
| Akun administrator | Tabel `users` (`password_hash`) | Pengambilalihan aplikasi |
| Pengaturan sekolah | Tabel `pengaturan` | Identitas/konfigurasi berubah |
| Backup | `backups/`, `writable/backups/` | Kebocoran data massal |
| Log | `writable/logs/` | Kebocoran path/data jika tidak disanitasi |
| Paket update | Media/USB | Eksekusi kode berbahaya jika tidak diverifikasi |

---

## 2. Batas Kepercayaan (Trust Boundary)

```
Pengembang (release key)
        │  menandatangani manifest
        ▼
Media fisik (USB) ──► Administrator ──► UPDATE.bat
        │                                  │
        │                                  ├─► verifikasi hash + signature
        │                                  ├─► staging (ekstrak)
        │                                  ├─► backup DB + source
        │                                  ├─► tulis file aplikasi
        │                                  └─► migrasi DB
        ▼
Komputer sekolah (Windows, offline)
```

**Poin kritis:**
- Media fisik **tidak dipercaya** sampai hash + signature valid.
- Administrator adalah manusia; UI harus mencegah salah klik.
- Updater berjalan dengan hak yang sama dengan admin sekolah; tidak boleh butuh elevasi.
- Database adalah aset paling berharga; migrasi adalah operasi paling berisiko.

---

## 3. Model Ancaman (Threat Model)

| # | Ancaman | Vektor | Dampak | Kontrol desain |
|---|---|---|---|---|
| T1 | Paket update palsu | USB ditukar/dimodifikasi | RCE, data theft | SHA-256 + Ed25519 signature; public key dibundel |
| T2 | Paket rusak saat transfer | USB korup | Update gagal | Hash per file + ZIP; tolak sebelum ekstrak |
| T3 | Zip Slip / path traversal | Entry `../../` atau absolute | Menulis di luar folder | Validasi path ketat; canonicalize; tolak `..`, drive, ADS |
| T4 | Zip bomb | Rasio kompresi ekstrem | Disk penuh/DoS | Batas ukuran total, jumlah entry, rasio; cek disk |
| T5 | Symlink/junction | Entry symlink | Menulis ke lokasi lain | Tolak symlink/reparse point; ekstrak ke staging |
| T6 | Downgrade attack | Paket versi lama | Mengeksploitasi bug lama | Tolak versi ≤ terpasang; `allowDowngrade` eksplisit |
| T7 | Replay paket lama | Paket sah dipakai ulang | Regresi | Version check + `history` + `packageHash` |
| T8 | Manifest dimodifikasi | Ubah daftar file/protectedPaths | Menimpa data | Signature atas manifest; manifest memuat hash payload |
| T9 | Path dilindungi ditulis | Manifest jahat | Data hilang | Hard-coded protected paths di updater, bukan hanya manifest |
| T10 | Migrasi destruktif tersembunyi | Migrasi `dropColumn` | Data hilang | Flag `destructive`, backup wajib, konfirmasi |
| T11 | Migrasi gagal parsial | DDL non-transaksional | Skema rusak | Backup DB + restore; larang auto-rollback migrasi |
| T12 | Update saat aplikasi hidup | File terkunci/inkonsisten | Korupsi | `STOP.bat` + verifikasi proses path-scoped |
| T13 | Dua updater bersamaan | Dua admin | Race condition | `updates/update.lock` |
| T14 | Disk penuh saat salin | Backup/staging besar | File setengah jadi | Cek ruang; rollback source |
| T15 | Kebocoran rahasia di log | Log verbose | Kredensial/DSN | Redaksi; larang dump isi `.env`/SQL |
| T16 | Backup tidak terlindungi | Folder terbaca web | Data massal | `.htaccess` deny; di luar document root |
| T17 | Supply chain vendor | Dependency berbahaya | RCE | `composer.lock` hash; review; vendor dibundel |
| T18 | Private key rilis bocor | Repo/USB | Paket palsu | Key di mesin rilis terpisah; rotasi; tidak di repo |
| T19 | Social engineering | "Update mendesak" | Admin menuruti | Prosedur verifikasi + dua orang |
| T20 | Antivirus memblokir | File dikarantina | Update gagal separuh | Deteksi error; rollback; panduan exclusion |

---

## 4. Kontrol Keamanan per Tahap

| Tahap | Kontrol wajib | Kontrol tambahan |
|---|---|---|
| 1. Deteksi instalasi | Cek `install.lock`, `.env`, `spark`, binary; tolak folder sumber | Cek `installId` konsisten |
| 2. Versi | Bandingkan SemVer; tolak downgrade | Catat `previousVersion` |
| 3. Validasi paket | SHA-256 ZIP; hash manifest; signature Ed25519; skema manifest | Public key pinning; expiry/`releaseDate` wajar |
| 3a. Validasi entry | Tolak `..`, absolute, `:`, reserved names, symlink, path panjang | Batas jumlah/ukuran/rasio |
| 4. Hentikan aplikasi | `STOP.bat`; verifikasi proses milik root ini | Lock file; cek port |
| 5. Backup DB | Dump > 0 byte; header valid; hash dicatat | Uji baca sebagian dump |
| 6. Backup source | Snapshot + `baseline.json` hash | Simpan juga `version.json`/`VERSION.txt` |
| 7. Ruang disk | ≥ 2× paket + dump + 10% | Cek izin tulis |
| 8. Pasang file | Staging → validasi hash → terapkan; protected paths hard-coded | Konflik config → `.update-new` |
| 9. Migrasi | `migrate --all`; status bersih; larang `refresh/rollback` | Flag `destructive` |
| 10. Validasi | `php -l`, `spark routes`, `migrate:status`, hitung baris kunci, HTTP 200 | Cek login admin |
| 11. `version.json` | Tulis atomik (temp → rename) | Hash file dicatat |
| 12. Log | Redaksi; append-only; lokasi terlindungi | Hash chain opsional |

---

## 5. Desain Kriptografi

### 5.1 Hash

- **SHA-256** untuk setiap file payload, manifest, dan ZIP.
- Hash lowercase hex, dibandingkan constant-time.
- `SHA256SUMS.txt` diserahkan terpisah dari ZIP bila memungkinkan.

### 5.2 Signature manifest

- Algoritma: **Ed25519** (PHP `sodium` tersedia — terverifikasi di `php -m`).
- Yang ditandatangani: **byte mentah `manifest.json`** (bukan hash saja), sehingga canonicalization tidak menjadi masalah.
- File: `manifest.sig` (64 byte, base64/hex).
- Public key:
  - Dibundel di aplikasi pada path tetap, mis. `app/Config/update-public.key` (dibuat saat implementasi).
  - Fingerprint dicetak di log/rilis agar admin dapat mencocokkan.
- Private key:
  - Hanya di mesin rilis, dilindungi passphrase.
  - Tidak pernah masuk repository/ZIP.
  - Rotasi: publikasikan key baru + rilis yang memuatnya; pertahankan key lama untuk verifikasi paket lama.

### 5.3 Urutan verifikasi

1. Baca `manifest.json` + `manifest.sig`.
2. Verifikasi signature dengan public key.
3. Bandingkan `manifest.package.sha256` dengan hash ZIP aktual.
4. Untuk setiap `payload.files[]`, hitung hash file di `payload/` dan bandingkan.
5. Tolak jika ada file payload yang tidak terdaftar, atau file terdaftar yang hilang.

### 5.4 Yang tidak dilakukan

- Tidak ada panggilan OCSP/CRL/online (offline).
- Tidak ada Authenticode pada `.bat`/`.exe` (di luar lingkup; bisa ditambah).
- Tidak ada enkripsi paket update (isi bukan rahasia; integritas yang dilindungi).

---

## 6. Validasi Path & Ekstraksi Aman

**Aturan keras (hard-coded di updater, bukan hanya manifest):**

1. Path wajib relatif; tidak diawali `/`, `\`, atau drive letter.
2. Tolak segmen `..`, `.` yang menyesatkan, dan `:` (ADS).
3. Tolak nama reserved Windows (`CON`, `PRN`, `AUX`, `NUL`, `COM1-9`, `LPT1-9`).
4. Tolak entry symlink/junction/reparse point.
5. Tolak path > 240 karakter (sisakan ruang untuk root).
6. Normalisasi `\` → `/`; bandingkan dengan prefix yang diizinkan.
7. Ekstrak ke `updates/staging/<versi>/` lebih dulu; jangan langsung ke root.
8. Setelah ekstrak, verifikasi hash setiap file sebelum menyalin.
9. Batas: jumlah entry (mis. ≤ 20.000), total ukuran (mis. ≤ 1 GB), rasio kompresi (mis. ≤ 100:1).

**Protected paths (tidak boleh ditulis, bahkan jika manifest memintanya):**

```
.env
install.lock
public/uploads/
writable/
backups/
updates/
runtime/database/data/
```

---

## 7. Perlindungan Rahasia

| Rahasia | Aturan |
|---|---|
| `encryption.key` | Tidak pernah dibaca isinya untuk log; tidak pernah diubah; hash `.env` dicatat |
| Sandi DB | Tidak pernah dicetak; hanya dipakai oleh tool MySQL |
| `password_hash` pengguna | Tidak pernah diekspor ke log/backup teks biasa |
| Isi dump SQL | Disimpan di `updates/backup-*` dengan `.htaccess` deny; tidak di-log |
| Private signing key | Tidak di repo/ZIP/sekolah |
| Log | Redaksi nilai `password`, `key`, `token`, DSN |

**Aturan backup:**
- Backup pra-update berada di `updates/backup-<versi>/` dengan `.htaccess` `Require all denied`.
- Backup juga disalin ke media eksternal oleh admin.
- Jangan mengirim dump melalui WhatsApp/email tanpa enkripsi.

---

## 8. Audit Logging

Setiap update mencatat:
- Waktu, operator (jika tersedia), versi asal/target.
- Hash ZIP + fingerprint signature.
- Daftar file diganti/ditambah/dihapus.
- Migrasi dijalankan.
- Hasil tiap tahap.
- Jalur rollback jika ada.

**Larangan log:**
- Sandi, token, isi `.env`, isi dump, data pribadi siswa.
- Path panjang yang membocorkan nama pengguna (opsional disamarkan).

**Integritas log (opsional):** `history.jsonl` dapat memakai hash chain (`prevHash`) agar manipulasi terdeteksi.

---

## 9. Supply Chain

| Risiko | Kontrol |
|---|---|
| Dependency berubah tanpa review | `composer.lock` hash dicatat di `version.json`; vendor dibundel |
| Paket vendor dimodifikasi | Hash per file di manifest; signature manifest |
| Build tidak reprodusibel | Catat `BUILD_ID`, versi PHP/Composer, hash ZIP |
| Alat build disusupi | Build di mesin terpisah; scan malware; review diff |
| Runtime PHP/MySQL palsu | Runtime pack terpisah + hash + `php -v`/`mysqld --version` |

Rekomendasi tambahan: hasilkan **SBOM** sederhana (`composer.lock` + daftar ekstensi) dan lampirkan di rilis.

---

## 10. Residual Risk (Setelah Desain Diterapkan)

| # | Risiko tersisa | Tingkat | Mitigasi |
|---|---|---|---|
| R1 | Admin dapat melewati prosedur (menyalin file manual) | Tinggi | Pelatihan; larangan tertulis; audit hash |
| R2 | Komputer dengan malware/physical access | Tinggi | Antivirus; kontrol fisik; backup eksternal |
| R3 | Private key rilis disusupi | Tinggi | Key terpisah, passphrase, rotasi, dua orang |
| R4 | Windows ACL longgar | Sedang | Folder pengguna; bukan `Program Files` |
| R5 | Antivirus mengarantina file | Sedang | Exclusion terdokumentasi; rollback |
| R6 | MySQL DDL parsial | Sedang | Backup + restore; migrasi kecil |
| R7 | Tidak ada code signing Authenticode | Sedang | Hash + signature manifest; pertimbangkan sertifikat |
| R8 | Log/dump tersalin ke cloud | Sedang | Larangan OneDrive; media terpisah |
| R9 | Paket lama masih beredar | Rendah | Version check + `history`; tarik paket lama |
| R10 | Public key di aplikasi bisa diganti malware | Rendah–Sedang | Integritas instalasi; backup; audit |

---

## 11. Kesenjangan Saat Ini (Audit Repository)

| # | Kesenjangan | Dampak | Prioritas |
|---|---|---|---|
| G1 | Tidak ada `UPDATE.bat`/updater | Tidak ada pembaruan | P0 (implementasi) |
| G2 | Tidak ada `version.json` | Tidak bisa bandingkan versi | P0 |
| G3 | Tidak ada signature/verifikasi | Paket palsu tidak terdeteksi | P0 |
| G4 | Tidak ada validasi path ZIP | Zip Slip | P0 |
| G5 | Footer versi hardcoded (`Versi 1.0`) | Salah informasi | P2 |
| G6 | Dua lokasi backup tanpa kebijakan terpadu | Kebingungan restore | P1 |
| G7 | `encryption.key` tidak dipakai kode | Rotasi tidak berdampak kini, tetapi berisiko nanti | P2 |
| G8 | Tidak ada lock update | Dua update bersamaan | P1 |
| G9 | Tidak ada health check pasca-update | Update "sukses" padahal rusak | P0 |
| G10 | Tidak ada audit log update | Sulit investigasi | P1 |

---

## 12. Rekomendasi Berprioritas

**P0 — wajib sebelum update pertama dikirim:**
1. Implementasikan `UPDATE.bat` + verifikasi hash/signature.
2. Implementasikan validasi path & ekstraksi aman.
3. Implementasikan backup DB + source sebelum perubahan.
4. Implementasikan health check pasca-update (login/DB/HTTP).
5. Tetapkan `version.json` + bootstrap v1.0.0.

**P1 — sebelum pilot diperluas:**
6. Lock update + audit log.
7. Kebijakan backup terpadu (pilih satu lokasi utama).
8. Uji rollback source + DB.
9. Dokumentasi exclusion antivirus & folder pendek.

**P2 — peningkatan:**
10. Versi dinamis di footer.
11. SBOM + hash `composer.lock`.
12. Pertimbangkan Authenticode.
13. Hash chain pada `history.jsonl`.

---

## 13. Kesesuaian dengan Ketentuan Fase 10/11

| Ketentuan | Status desain |
|---|---|
| Tidak mengubah APP_KEY | ✅ `.env` protected; tidak pernah ditulis |
| Tidak menimpa data sekolah | ✅ protected paths hard-coded |
| Offline penuh | ✅ tanpa jaringan |
| Tidak menghapus data tanpa strategi | ✅ backup + migrasi non-destruktif |
| Tidak `git push` | ✅ tidak ada perubahan git |
| Tidak mengubah paket Fase 10 | ✅ dokumen saja |

---

## 14. Kesimpulan

Desain ini memberikan pertahanan berlapis: **hash + signature** untuk integritas, **validasi path** untuk keselamatan ekstraksi, **protected paths** untuk data sekolah, **backup + restore** untuk pemulihan, dan **audit log** untuk akuntabilitas. Namun **belum satu pun kontrol diimplementasikan**. Paket update **tidak boleh** dirilis sampai P0 selesai dan `UPDATE-TEST-PLAN.md` dijalankan.

**Status: ANALISIS KEAMANAN SELESAI — IMPLEMENTASI & PENGUJIAN BELUM DILAKUKAN.**
