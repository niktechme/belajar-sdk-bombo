# VERSIONING STRATEGY — E-Belajar SDK Bombo
## Strategi Versi Aplikasi, Skema, dan Paket

| Field | Nilai |
|---|---|
| Status | **DESIGN ONLY — BELUM DIIMPLEMENTASIKAN** |
| Versi aplikasi saat ini | `1.0.0` (`VERSION.txt`) |
| Versi framework | CodeIgniter `4.7.6` |
| Versi PHP/MySQL | `8.4.25` / `8.0.46` |
| Sumber versi saat ini | Hanya `VERSION.txt`; **belum ada `version.json`** |
| Perubahan source | **Tidak ada** |

---

## 1. Ringkasan

Strategi versi harus menjawab empat pertanyaan berbeda:

| Pertanyaan | Dijawab oleh |
|---|---|
| Fitur/rilis aplikasi apa ini? | **`APP_VERSION`** (SemVer) |
| Skema database kompatibel dengan versi apa? | **`SCHEMA_VERSION`** |
| Format paket update ini versi berapa? | **`MANIFEST_VERSION`** |
| Runtime PHP/MySQL apa yang didukung? | **`RUNTIME_VERSION`** |

Satu angka saja tidak cukup. Desain ini memisahkan keempatnya agar update tidak menebak.

---

## 2. Skema Versi Aplikasi (SemVer 2.0.0)

Format: **`MAJOR.MINOR.PATCH`** (contoh `1.0.0`, `1.2.3`).

| Komponen | Naik ketika | Contoh perubahan |
|---|---|---|
| **MAJOR** | Perubahan tidak kompatibel: struktur data berubah tanpa jalur migrasi otomatis, atau administrator wajib melakukan tindakan manual | `1.x` → `2.0.0` |
| **MINOR** | Fitur baru kompatibel, migrasi otomatis aman | `1.0.x` → `1.1.0` |
| **PATCH** | Perbaikan bug, UI/UX, keamanan tanpa perubahan skema wajib | `1.0.0` → `1.0.1` |

**Aturan tambahan proyek ini:**
- Setiap rilis yang menambah migrasi **wajib** menaikkan minimal PATCH; jika migrasi mengubah perilaku data, naikkan MINOR.
- Rilis yang menghapus kolom/tabel (fase contract) **wajib** MAJOR, kecuali telah melalui dua fase dan disetujui.
- Tidak boleh menerbitkan ulang nomor versi yang sama dengan isi berbeda. Jika salah rilis, terbitkan PATCH baru dan tarik paket lama.

Pre-release (opsional, untuk pilot internal):
`1.1.0-beta.1`, `1.1.0-rc.1`. Pre-release **tidak** dikirim ke sekolah tanpa persetujuan.

Build metadata (opsional, tidak memengaruhi perbandingan):
`1.0.1+build.20261201.abc1234`.

---

## 3. Identifier Versi Lain

### 3.1 `SCHEMA_VERSION` (integer)

- Menaikkan angka setiap ada migrasi baru yang mengubah skema/data.
- Disimpan di `version.json` dan `manifest.json`.
- Baseline saat ini: **1** (belum pernah dilacak; 40 migrasi sudah ada).
- Aturan: `SCHEMA_VERSION` baru = `SCHEMA_VERSION` lama + 1 per rilis yang membawa migrasi.
- Updater menolak paket jika `manifest.schemaVersion` melompat lebih dari +1 tanpa `minimumVersion` yang cocok (mencegah lompatan rilis yang tidak teruji).

### 3.2 `MANIFEST_VERSION` (integer)

- Versi **format** manifest, bukan versi aplikasi.
- Saat ini `1`.
- Dinaikkan hanya jika skema manifest berubah tidak kompatibel.
- Updater lama harus menolak manifest yang lebih tinggi dengan pesan jelas.

### 3.3 `BUILD_ID`

Format: `YYYYMMDDTHHMMSSZ-<shortsha>` (contoh `20261201T090000Z-abc1234`).
- Untuk telusur artefak, bukan untuk perbandingan versi.
- Dicatat di `version.json`, manifest, dan log rilis.

### 3.4 `RUNTIME_VERSION`

Mencakup:
- `php`: `8.4.25`
- `mysql`: `8.0.46`
- `codeigniter`: `4.7.6`
- `vendorLockHash`: SHA-256 dari `composer.lock`

Runtime berubah hanya lewat **runtime pack** terpisah; update aplikasi biasa tidak mengganti runtime.

---

## 4. Sumber Kebenaran Versi

| Lokasi | Peran | Aturan |
|---|---|---|
| `VERSION.txt` | Versi ringkas untuk manusia | Ditulis saat build; harus sama dengan `version.json` |
| `version.json` | Sumber utama mesin | Dibuat/diperbarui updater; tidak diedit manual |
| `manifest.json` | Versi target paket | Dibuat saat rilis |
| Footer UI (`Versi 1.0`) | Tampilan | **Gap:** masih hardcoded; rencana membaca `version.json` |
| `composer.lock` | Dependency | Hash dicatat di `version.json` |
| `migrations` (DB) | Status migrasi | Sumber kebenaran migrasi yang sudah jalan |

**Aturan konsistensi:** jika `VERSION.txt` ≠ `version.json.version`, updater berhenti dan meminta konfirmasi. Perbedaan tidak boleh diabaikan.

---

## 5. Matriks Kompatibilitas

`manifest.json` memuat:

```json
"requires": {
  "php": ">=8.2 <8.5",
  "mysql": ">=8.0 <8.1",
  "codeigniter": "^4.7"
},
"minimumVersion": "1.0.0",
"maximumVersion": "1.0.0",
"schemaVersion": 2
```

Aturan:
- `minimumVersion` = versi terendah yang **benar-benar diuji** untuk update langsung.
- `maximumVersion` = versi tertinggi yang diuji; `null` berarti semua versi di bawah target (tetap wajib uji).
- Update hanya boleh jika `installedVersion >= minimumVersion` **dan** `installedVersion <= maximumVersion`.
- Jika tidak cocok → arahkan ke rilis bertahap (mis. `1.0.0 → 1.0.5 → 1.1.0`), bukan memaksa.
- Runtime di luar rentang → tolak, minta runtime pack.

### 5.1 Contoh jalur update yang didukung

| Dari | Ke | Didukung langsung? | Catatan |
|---|---|---|---|
| `1.0.0` | `1.0.1` | Ya | Patch |
| `1.0.0` | `1.1.0` | Ya (jika diuji) | Minor |
| `1.0.1` | `1.1.0` | Ya | Patch → minor |
| `1.0.0` | `2.0.0` | **Tidak** | Wajib lewat `1.x` terakhir + backup penuh |
| `1.1.0` | `1.0.1` | **Tidak** (downgrade) | Hanya dengan prosedur khusus |
| `1.0.0` | `1.0.1` (paket palsu) | **Tidak** | Signature/hash gagal |

---

## 6. Penamaan Paket

| Jenis | Pola | Contoh |
|---|---|---|
| Full installer | `E-Belajar-SDK-Bombo-Portable-v<versi>.zip` | `E-Belajar-SDK-Bombo-Portable-v1.0.1.zip` |
| Update | `E-Belajar-Update-v<versi>.zip` | `E-Belajar-Update-v1.0.1.zip` |
| Runtime | `E-Belajar-Runtime-php<php>-mysql<mysql>.zip` | `E-Belajar-Runtime-php8.4.25-mysql8.0.46.zip` |
| Checksum | `SHA256SUMS.txt` | — |
| Signature | `manifest.sig` | — |
| Catatan | `release-notes.md` | — |

Aturan:
- Nama file **tidak** memuat tanggal rilis sebagai pembeda utama; versi adalah kunci.
- Jangan memakai spasi, karakter non-ASCII, atau `+` pada nama file distribusi.
- Setiap paket harus punya entri hash di `SHA256SUMS.txt` yang diserahkan terpisah dari ZIP.

---

## 7. Saluran Rilis (Channels)

| Channel | Audiens | Aturan |
|---|---|---|
| `internal` | Pengembang | Bebas, tanpa jaminan |
| `pilot` | 1 sekolah pilot | Wajib sign-off UAT |
| `stable` | Semua sekolah | Wajib lulus seluruh tes + signature |

- `channel` tercatat di manifest dan `version.json`.
- Sekolah `stable` tidak boleh menerima paket `pilot` tanpa persetujuan tertulis.
- Rollout bertahap: pilot → 1–2 sekolah → semua.

---

## 8. Kebijakan Downgrade

Default: **ditolak**.

Downgrade hanya boleh jika:
1. Ada instruksi tertulis dari pengembang.
2. Backup DB pra-downgrade tersedia dan diverifikasi.
3. Full installer versi lama tersedia.
4. `manifest.allowDowngrade = true` dan `targetVersion < installedVersion`.
5. Admin mengetik konfirmasi eksplisit (bukan `y` biasa).

Downgrade tidak boleh mengandalkan `down()` migrasi. Jalur aman: restore dump DB dari versi lama + pasang source versi lama.

---

## 9. Versi Skema Database

### 9.1 Baseline

- 40 migrasi aplikasi sudah ada, nama berurutan `2026-01-01-000001` … `2026-01-07-000040`.
- Tabel `migrations` mencatat migrasi yang sudah dijalankan.
- `SCHEMA_VERSION` baseline ditetapkan **1** saat `version.json` pertama dibuat.

### 9.2 Aturan migrasi & versi

1. Nama migrasi **tidak boleh diubah** setelah dirilis.
2. Migrasi baru memakai timestamp setelah migrasi terakhir.
3. Satu rilis boleh membawa >1 migrasi, tetapi `SCHEMA_VERSION` naik **satu** per rilis.
4. Migrasi destruktif wajib `destructive: true` + backup + persetujuan.
5. `schemaVersion` di `version.json` harus sama dengan `manifest.schemaVersion` setelah update sukses.
6. Jika `migrate:status` menunjukkan pending setelah update → update **gagal validasi**.

### 9.3 Contoh evolusi

| Rilis | Migrasi baru | SCHEMA_VERSION | Jenis |
|---|---|---|---|
| `1.0.0` | 40 (baseline) | 1 | Baseline |
| `1.0.1` | 1 (additive) | 2 | Patch |
| `1.1.0` | 2 (additive) | 3 | Minor |
| `1.2.0` | 1 (backfill) | 4 | Minor |
| `2.0.0` | 1 (contract/drop) | 5 | Major |

---

## 10. Versi Runtime

- Runtime **tidak** ikut setiap update aplikasi.
- Runtime pack diverifikasi dengan `php -v`, `php -m`, `mysqld --version`, dan smoke test.
- Update runtime wajib:
  1. Backup database + source.
  2. Hentikan semua proses.
  3. Ganti folder runtime secara utuh (bukan mencampur DLL).
  4. Jalankan `php -m` dan pastikan modul wajib ada (`mysqli`, `pdo_mysql`, `mbstring`, `intl`, `openssl`, `sodium`, `zip`).
  5. Jalankan migrasi & smoke test.
- Jika runtime gagal, kembalikan folder runtime dari backup.
- `php.ini` diperlakukan sebagai file *managed* (lihat `UPDATE-SYSTEM-DESIGN.md` §7.2).

---

## 11. Depresiasi

- Fitur/konfigurasi yang akan dihapus diumumkan minimal **satu MINOR** sebelumnya.
- Kolom database yang akan dihapus: fase expand → dual-write → contract (MAJOR).
- Setelah depresiasi, dokumentasi dan release notes wajib menyebut penggantinya.
- Jangan menghapus migrasi lama dari repository; biarkan sejarah tetap utuh.

---

## 12. Checklist Rilis

- [ ] Tentukan jenis rilis (PATCH/MINOR/MAJOR).
- [ ] Naikkan `VERSION.txt` + `version.json` + `VERSION` di manifest.
- [ ] Tambah migrasi (jika ada) + naikkan `SCHEMA_VERSION`.
- [ ] Perbarui `release-notes.md`.
- [ ] Pastikan `composer.lock` konsisten; catat hash.
- [ ] Bangun paket dengan `.NET ZipFile`.
- [ ] Hitung SHA-256; tulis `SHA256SUMS.txt`.
- [ ] Tanda tangani manifest.
- [ ] Uji di development + salinan data.
- [ ] Uji rollback.
- [ ] Perbarui dokumentasi versi.
- [ ] Serahkan ke verifikator.
- [ ] Catat di berita acara.

---

## 13. Contoh Peta Jalan

| Versi | Tema | Dampak data | Catatan |
|---|---|---|---|
| `1.0.0` | Baseline pilot | — | ZIP Fase 10 |
| `1.0.1` | Perbaikan bug/UI | Tidak ada migrasi | Patch pertama |
| `1.0.2` | Perbaikan keamanan | Mungkin 1 migrasi additive | Bisa `mandatory` |
| `1.1.0` | Fitur baru | 1–2 migrasi additive | Minor |
| `1.1.1` | Hotfix | Tidak ada | Patch |
| `2.0.0` | Perubahan struktur | Migrasi contract | Wajib backup penuh + prosedur khusus |

---

## 14. Keputusan Terbuka

| # | Pertanyaan | Rekomendasi |
|---|---|---|
| V1 | Apakah `SCHEMA_VERSION` baseline 1 atau 40? | **1** (satu rilis baseline), bukan jumlah migrasi |
| V2 | Apakah footer harus menampilkan versi dinamis? | Ya, baca `version.json` (perubahan kode terpisah) |
| V3 | Apakah pre-release dikirim ke sekolah? | Tidak, kecuali pilot tertulis |
| V4 | Apakah runtime ikut update aplikasi? | Tidak; runtime pack terpisah |
| V5 | Apakah `VERSION.txt` dipertahankan? | Ya, untuk kompatibilitas manusia/alat lama |

**Status: STRATEGI VERSI SELESAI — IMPLEMENTASI BELUM DIMULAI.**
