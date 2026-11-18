#!/usr/bin/env bash
#
# Uji pasca-deploy E-Belajar SDK Bombo dengan HTTP nyata (padanan
# tools/uji-deploy.ps1 untuk server Linux/macOS).
#
# Skrip ini memeriksa server produksi yang sudah berjalan (Apache/Nginx +
# PHP), bukan server pengembangan PHP bawaan, karena aturan .htaccess hanya
# berlaku pada Apache.
#
# Pemakaian:
#   tools/uji-deploy.sh https://sekolah.example.id
#
# Opsi lingkungan:
#   LEWATI_PROBE=1       lewati pemeriksaan berkas .php di /uploads/
#   PROBE_PHP=<url>      URL probe .php (bawaan: <BaseURL>/uploads/uji-deploy-probe.php)
#   SIAPKAN_PROBE=1      buat probe lokal di public/uploads/ (uji lokal)
#   ABAIKAN_SERTIFIKAT=1 jangan verifikasi sertifikat TLS (staging saja)
#
# Probe di server produksi:
#   public/uploads/uji-deploy-probe.php -> <?php echo 'UJI_DEPLOY_PROBE_PHP'; ?>
#   public/uploads/uji-deploy-probe.txt -> UJI_DEPLOY_PROBE_TXT
# Skrip mengharapkan .php menghasilkan 403/404 dan .txt dapat dibaca.
#
set -Eeuo pipefail

BASE_URL="${1:-}"
LEWATI_PROBE="${LEWATI_PROBE:-0}"
PROBE_PHP="${PROBE_PHP:-}"
SIAPKAN_PROBE="${SIAPKAN_PROBE:-0}"
ABAIKAN_SERTIFIKAT="${ABAIKAN_SERTIFIKAT:-0}"
AKAR_PROYEK="${AKAR_PROYEK:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"

[ -n "$BASE_URL" ] || {
    printf 'Pemakaian: %s <BaseURL> [--lewati-probe]\n' "$0" >&2
    exit 2
}

BASE_URL="${BASE_URL%/}"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

JUMLAH_CEK=0
JUMLAH_GAGAL=0
PROBE_DIBUAT=()

catat() {
    if [ "$1" = "ok" ]; then
        printf '[OK  ] %s\n' "$2"
    else
        printf '[GAGAL] %s %s\n' "$2" "${3:-}"
        JUMLAH_GAGAL=$((JUMLAH_GAGAL + 1))
    fi

    JUMLAH_CEK=$((JUMLAH_CEK + 1))
}

# Mengambil respons: $1 metode, $2 URL, $3 berkas body, $4 cookie jar (opsional).
# Menulis status HTTP ke stdout.
ambil() {
    local metode="$1" url="$2" body="$3" jar="${4:-}" token="${5:-}"
    local args=(-sS --max-time 30 -X "$metode" -o "$body" -w '%{http_code}')

    if [ "$ABAIKAN_SERTIFIKAT" = "1" ]; then
        args+=(-k)
    fi

    if [ -n "$jar" ]; then
        args+=(-b "$jar" -c "$jar")
    fi

    if [ -n "$token" ]; then
        args+=(-H "Content-Type: application/x-www-form-urlencoded" --data "$token")
    fi

    curl "${args[@]}" "$url" || true
}

curl_headers() {
    local url="$1" headers="$2" body="$3" args=(-sS --max-time 30 -D "$headers" -o "$body" -w '%{http_code}')

    if [ "$ABAIKAN_SERTIFIKAT" = "1" ]; then
        args+=(-k)
    fi

    curl "${args[@]}" "$url" || true
}

printf '\n%s\n' "======================================================================"
printf 'UJI PASCA-DEPLOY E-BELAJAR SDK BOMBO\n'
printf '%s\n' "======================================================================"
printf 'BaseURL        : %s\n\n' "$BASE_URL"

# ---------------------------------------------------------------------
# 1. Berkas dan folder sensitif.
# ---------------------------------------------------------------------
printf '1. Berkas dan folder sensitif\n'

for jalur in '/.env' '/.env.example' '/composer.json' '/spark' \
             '/app/Config/App.php' '/writable/logs/' '/backups/' \
             '/tests/' '/docs/' '/vendor/autoload.php'; do
    status="$(ambil GET "${BASE_URL}${jalur}" "$TMP/body")"

    if [ "$status" = "403" ] || [ "$status" = "404" ]; then
        catat ok "${jalur} ditolak (403/404)"
    else
        catat gagal "${jalur} ditolak (403/404)" "status ${status}"
    fi
done

# ---------------------------------------------------------------------
# 2. Unggahan .php tidak dieksekusi.
# ---------------------------------------------------------------------
printf '\n2. Eksekusi berkas di folder unggahan\n'

if [ -n "$PROBE_PHP" ]; then
    probe_php="$PROBE_PHP"
else
    probe_php="${BASE_URL}/uploads/uji-deploy-probe.php"
fi

probe_txt="${probe_php%.*}.txt"

if [ "$SIAPKAN_PROBE" = "1" ]; then
    mkdir -p "$AKAR_PROYEK/public/uploads"
    printf '%s' "<?php echo 'UJI_DEPLOY_PROBE_PHP';" > "$AKAR_PROYEK/public/uploads/uji-deploy-probe.php"
    printf '%s' 'UJI_DEPLOY_PROBE_TXT' > "$AKAR_PROYEK/public/uploads/uji-deploy-probe.txt"
    PROBE_DIBUAT+=("$AKAR_PROYEK/public/uploads/uji-deploy-probe.php" "$AKAR_PROYEK/public/uploads/uji-deploy-probe.txt")
fi

if [ "$LEWATI_PROBE" = "1" ]; then
    printf '[LEWAT] Pemeriksaan probe unggahan dilewati (LEWATI_PROBE=1).\n'
else
    status_txt="$(ambil GET "$probe_txt" "$TMP/txt")"
    isi_txt="$(cat "$TMP/txt" 2>/dev/null || true)"

    if [ "$status_txt" = "200" ] && printf '%s' "$isi_txt" | grep -q 'UJI_DEPLOY_PROBE_TXT'; then
        catat ok 'Probe .txt di /uploads/ dapat diakses'
    else
        catat gagal 'Probe .txt di /uploads/ dapat diakses' "status ${status_txt}"
    fi

    status_php="$(ambil GET "$probe_php" "$TMP/php")"
    isi_php="$(cat "$TMP/php" 2>/dev/null || true)"

    if { [ "$status_php" = "403" ] || [ "$status_php" = "404" ]; } \
        && ! printf '%s' "$isi_php" | grep -q 'UJI_DEPLOY_PROBE_PHP' \
        && ! printf '%s' "$isi_php" | grep -q '<\?php'; then
        catat ok 'Berkas .php di /uploads/ ditolak dan tidak dieksekusi'
    else
        catat gagal 'Berkas .php di /uploads/ ditolak dan tidak dieksekusi' "status ${status_php}"
    fi
fi

# ---------------------------------------------------------------------
# 3. Header keamanan.
# ---------------------------------------------------------------------
printf '\n3. Header keamanan\n'
status_login="$(curl_headers "${BASE_URL}/login" "$TMP/h" "$TMP/b")"

if grep -qi '^X-Content-Type-Options:[[:space:]]*nosniff' "$TMP/h"; then
    catat ok 'X-Content-Type-Options: nosniff'
else
    catat gagal 'X-Content-Type-Options: nosniff' "status ${status_login}"
fi

if grep -qi '^X-Frame-Options:[[:space:]]*[^[:space:]]' "$TMP/h"; then
    catat ok 'X-Frame-Options tersedia'
else
    catat gagal 'X-Frame-Options tersedia' "status ${status_login}"
fi

if grep -qi '^Referrer-Policy:[[:space:]]*[^[:space:]]' "$TMP/h"; then
    catat ok 'Referrer-Policy tersedia'
else
    catat gagal 'Referrer-Policy tersedia' "status ${status_login}"
fi

# ---------------------------------------------------------------------
# 4. Redirect HTTP ke HTTPS.
# ---------------------------------------------------------------------
printf '\n4. Redirect HTTP ke HTTPS\n'

if [[ "$BASE_URL" == https://* ]]; then
    host_path="${BASE_URL#https://}"
    http_url="http://${host_path}"
    hasil="$(curl -sS --max-time 30 -o /dev/null -w '%{http_code} %{redirect_url}' "$http_url" || true)"
    kode="${hasil%% *}"
    tujuan="${hasil#* }"

    if { [ "$kode" = "301" ] || [ "$kode" = "302" ] || [ "$kode" = "307" ] || [ "$kode" = "308" ]; } \
        && [[ "$tujuan" == https://* ]]; then
        catat ok 'HTTP dialihkan ke HTTPS'
    else
        catat gagal 'HTTP dialihkan ke HTTPS' "status ${kode} -> ${tujuan}"
    fi
else
    printf '[LEWAT] BaseURL belum HTTPS; pemeriksaan redirect dilewati.\n'
fi

# ---------------------------------------------------------------------
# 5. Cookie login.
# ---------------------------------------------------------------------
printf '\n5. Cookie login\n'
jar="$TMP/cookies"
: > "$jar"
status_login="$(curl_headers "${BASE_URL}/login" "$TMP/h" "$TMP/b")"
cp "$TMP/h" "$TMP/set-cookie"

token="$(sed -n 's/.*name="csrf_token_name"[[:space:]]*value="\([^"]*\)".*/\1/p' "$TMP/b" | head -n 1)"

if [ -n "$token" ]; then
    curl -sS --max-time 30 -o "$TMP/b2" -D "$TMP/h2" -b "$jar" -c "$jar" \
        -H 'Content-Type: application/x-www-form-urlencoded' \
        --data-urlencode 'username=uji-deploy-tidak-ada' \
        --data-urlencode 'password=SandiUjiDeploy!2026' \
        --data-urlencode "csrf_token_name=${token}" \
        "${BASE_URL}/login" >/dev/null 2>&1 || true

    grep -i '^Set-Cookie:' "$TMP/h2" >> "$TMP/set-cookie" 2>/dev/null || true
fi

if grep -qi '^Set-Cookie:[[:space:]]*[^[:space:]]' "$TMP/set-cookie"; then
    catat ok 'Respons login mengirim cookie sesi/CSRF'
else
    catat gagal 'Respons login mengirim cookie sesi/CSRF' 'tidak ada Set-Cookie'
fi

if grep -qi '^Set-Cookie:.*HttpOnly' "$TMP/set-cookie"; then
    catat ok 'Cookie memakai HttpOnly'
else
    catat gagal 'Cookie memakai HttpOnly'
fi

if grep -qi '^Set-Cookie:.*SameSite=' "$TMP/set-cookie"; then
    catat ok 'Cookie memakai SameSite'
else
    catat gagal 'Cookie memakai SameSite'
fi

if [[ "$BASE_URL" == https://* ]]; then
    if grep -qi '^Set-Cookie:.*Secure' "$TMP/set-cookie"; then
        catat ok 'Cookie memakai Secure pada HTTPS'
    else
        catat gagal 'Cookie memakai Secure pada HTTPS'
    fi
else
    printf '[LEWAT] BaseURL belum HTTPS; atribut Secure tidak diwajibkan.\n'
fi

# ---------------------------------------------------------------------
# 6. Halaman 404.
# ---------------------------------------------------------------------
printf '\n6. Halaman 404\n'
acak="$(date +%s)-$$"
status_404="$(ambil GET "${BASE_URL}/halaman-uji-deploy-${acak}" "$TMP/404")"

if [ "$status_404" = "404" ]; then
    catat ok 'Halaman tidak ditemukan menghasilkan status 404'
else
    catat gagal 'Halaman tidak ditemukan menghasilkan status 404' "status ${status_404}"
fi

if grep -qi 'Tidak Ditemukan' "$TMP/404"; then
    catat ok 'Halaman 404 berbahasa Indonesia'
else
    catat gagal 'Halaman 404 berbahasa Indonesia'
fi

if grep -Eqi 'Stack trace|Whoops|Fatal error|Uncaught|vendor[/\\]|system[/\\]|CodeIgniter[/\\]' "$TMP/404"; then
    catat gagal 'Halaman 404 tanpa jejak stack/framework'
else
    catat ok 'Halaman 404 tanpa jejak stack/framework'
fi

for berkas in "${PROBE_DIBUAT[@]:-}"; do
    [ -n "$berkas" ] && rm -f "$berkas"
done

printf '\n%s\n' '----------------------------------------------------------------------'
printf 'Total pemeriksaan: %d, gagal: %d\n' "$JUMLAH_CEK" "$JUMLAH_GAGAL"

if [ "$JUMLAH_GAGAL" -gt 0 ]; then
    printf 'UJI DEPLOY GAGAL. Perbaiki temuan di atas sebelum go-live.\n' >&2
    exit 1
fi

printf 'UJI DEPLOY LULUS.\n'
