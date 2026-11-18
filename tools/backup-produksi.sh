#!/usr/bin/env bash
#
# Cadangan harian basis data E-Belajar SDK Bombo untuk server produksi.
#
# Karakteristik:
# - Dijalankan harian pukul 02.00 melalui cron.
# - Retensi 14 hari.
# - Disimpan DI LUAR document root (bawaan: /var/backups/ebelajar-sdk-bombo).
# - Enkripsi GPG opsional. Bila diaktifkan, kunci privat TIDAK boleh berada
#   di server yang sama dengan cadangan.
#
# PEMASANGAN (sekali):
#   install -m 700 tools/backup-produksi.sh /usr/local/sbin/backup-ebelajar.sh
#   install -d -m 700 -o root -g root /var/backups/ebelajar-sdk-bombo
#
# CRON (harian 02.00):
#   0 2 * * * /usr/bin/env bash /usr/local/sbin/backup-ebelajar.sh >> /var/log/ebelajar-backup.log 2>&1
#
# VARIABEL LINGKUNGAN:
#   DB_NAME          wajib, nama basis data
#   DB_USER          wajib, user MySQL dengan hak SELECT, LOCK TABLES,
#                    SHOW VIEW, TRIGGER, dan EVENT
#   DB_PASS          wajib, kata sandi user tersebut
#   DB_HOST          opsional, bawaan 127.0.0.1
#   BACKUP_DIR       opsional, bawaan /var/backups/ebelajar-sdk-bombo
#   RETENSI_HARI     opsional, bawaan 14
#   APP_ROOT         opsional, bawaan folder induk skrip ini (untuk cek docroot)
#   GPG_RECIPIENT    opsional, ID/kunci publik GPG untuk enkripsi
#
# Opsi --no-tablespaces dipakai agar user cadangan tidak memerlukan hak
# PROCESS. Tanpa opsi ini, mysqldump dapat gagal pada MySQL 8 dengan pesan
# "Access denied ... PROCESS".
#
# Contoh:
#   DB_NAME=ebelajar_sdk_bombo DB_USER=ebelajar_backup DB_PASS='...' \
#       tools/backup-produksi.sh
#
set -Eeuo pipefail

DB_NAME="${DB_NAME:-}"
DB_USER="${DB_USER:-}"
DB_PASS="${DB_PASS:-}"
DB_HOST="${DB_HOST:-127.0.0.1}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/ebelajar-sdk-bombo}"
RETENSI_HARI="${RETENSI_HARI:-14}"
APP_ROOT="${APP_ROOT:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
GPG_RECIPIENT="${GPG_RECIPIENT:-}"

catat() {
    printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"
}

gagal() {
    catat "GAGAL: $*" >&2
    exit 1
}

[ -n "$DB_NAME" ] || gagal 'DB_NAME belum diisi.'
[ -n "$DB_USER" ] || gagal 'DB_USER belum diisi.'
[ -n "$DB_PASS" ] || gagal 'DB_PASS belum diisi.'
command -v mysqldump >/dev/null 2>&1 || gagal 'mysqldump tidak ditemukan.'
command -v gzip >/dev/null 2>&1 || gagal 'gzip tidak ditemukan.'

# Pastikan folder cadangan berada di luar document root aplikasi.
DOCROOT="$(cd "$APP_ROOT" 2>/dev/null && pwd || true)"

if [ -n "$DOCROOT" ]; then
    case "$(cd "$(dirname "$BACKUP_DIR")" 2>/dev/null && pwd || echo "$BACKUP_DIR")" in
        "$DOCROOT"|"$DOCROOT"/*)
            gagal "BACKUP_DIR ($BACKUP_DIR) berada di dalam folder aplikasi/document root. Pindahkan ke luar $DOCROOT."
            ;;
    esac
fi

umask 077
mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"

stempel="$(date '+%Y%m%d_%H%M%S')"
nama="ebelajar_${DB_NAME}_${stempel}.sql.gz"
tujuan="${BACKUP_DIR}/${nama}"

# Kredensial tidak diletakkan pada argumen perintah (agar tidak terlihat di
# daftar proses). Berkas sementara berizin 600 dan dihapus saat keluar.
konfigurasi="$(mktemp)"
trap 'rm -f "$konfigurasi"' EXIT
chmod 600 "$konfigurasi"

{
    printf '[client]\n'
    printf 'user=%s\n' "$DB_USER"
    printf 'password=%s\n' "$DB_PASS"
    printf 'host=%s\n' "$DB_HOST"
    printf 'default-character-set=utf8mb4\n'
} > "$konfigurasi"

catat "Mulai mencadangkan basis data ${DB_NAME} ke ${tujuan}"

if mysqldump \
    --defaults-extra-file="$konfigurasi" \
    --single-transaction \
    --quick \
    --routines \
    --triggers \
    --events \
    --no-tablespaces \
    "$DB_NAME" 2>/tmp/ebelajar-backup-error.$$ | gzip -9 > "$tujuan"; then
    :
else
    rm -f "$tujuan"
    pesan="$(cat /tmp/ebelajar-backup-error.$$ 2>/dev/null || true)"
    rm -f /tmp/ebelajar-backup-error.$$
    gagal "mysqldump gagal. ${pesan}"
fi

rm -f /tmp/ebelajar-backup-error.$$

[ -s "$tujuan" ] || gagal "Berkas cadangan kosong: $tujuan"
chmod 600 "$tujuan"

if [ -n "$GPG_RECIPIENT" ]; then
    command -v gpg >/dev/null 2>&1 || gagal 'GPG_RECIPIENT diisi tetapi gpg tidak ditemukan.'

    catat "Mengenkripsi cadangan untuk penerima GPG ${GPG_RECIPIENT}"
    gpg --batch --yes --trust-model always \
        --recipient "$GPG_RECIPIENT" \
        --output "${tujuan}.gpg" "$tujuan"
    chmod 600 "${tujuan}.gpg"
    shred -u "$tujuan" 2>/dev/null || rm -f "$tujuan"
    tujuan="${tujuan}.gpg"
fi

# Retensi: hapus cadangan yang lebih lama dari RETENSI_HARI (bawaan 14).
find "$BACKUP_DIR" -maxdepth 1 -type f \
    \( -name 'ebelajar_*.sql.gz' -o -name 'ebelajar_*.sql.gz.gpg' \) \
    -mtime +"$RETENSI_HARI" -print -delete | while IFS= read -r lama; do
        catat "Hapus cadangan kedaluwarsa: $lama"
    done

catat "Selesai: ${tujuan} ($(du -h "$tujuan" | cut -f1))"
