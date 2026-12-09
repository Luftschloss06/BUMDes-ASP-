#!/usr/bin/env bash
# =====================================================================
# DESA TIRTA APP - Pemulihan database dari hasil backup_mysql.sh (NF10: RTO 1 hari)
#
# Pemakaian:  ./restore_mysql.sh <berkas .sql.gz> [nama_database_tujuan]
#   Contoh uji pemulihan : ./restore_mysql.sh /var/backups/desa_tirta/daily/desa_tirta_20261201_010000.sql.gz
#                          (tujuan bawaan: desa_tirta_restore, TIDAK menyentuh database produksi)
#   Pemulihan sungguhan  : I_KNOW=YES ./restore_mysql.sh <berkas> desa_tirta
#                          (database tujuan dihapus dan dibuat ulang)
# Langkah: cek checksum -> buat database tujuan -> muat dump -> bandingkan jumlah baris dengan manifest
#          -> hitung stored procedure, trigger, dan view.
# Variabel: DEFAULTS_FILE (berkas opsi MySQL), PROD_DB (nama database produksi, bawaan desa_tirta)
# =====================================================================
set -euo pipefail

FILE="${1:-}"; TARGET="${2:-desa_tirta_restore}"
PROD_DB="${PROD_DB:-desa_tirta}"
DEFAULTS_FILE="${DEFAULTS_FILE:-}"
MYSQL="${MYSQL:-$(command -v mysql || command -v mariadb || true)}"
log() { printf '%s  %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"; }
fail() { log "GAGAL: $*"; exit 1; }

[ -n "$FILE" ] && [ -f "$FILE" ] || fail "pakai: $0 <berkas .sql.gz> [database_tujuan]"
[ -n "$MYSQL" ] || fail "klien mysql tidak ditemukan"
OPT=(); [ -n "$DEFAULTS_FILE" ] && OPT=(--defaults-extra-file="$DEFAULTS_FILE")

# pengaman: menimpa database produksi harus disengaja
if [ "$TARGET" = "$PROD_DB" ] && [ "${I_KNOW:-}" != "YES" ]; then
  fail "tujuan adalah database produksi ($PROD_DB). Ulangi dengan I_KNOW=YES bila memang ingin menimpa."
fi

DIR="$(dirname "$FILE")"; NAME="$(basename "$FILE")"
if [ -f "$FILE.sha256" ]; then
  ( cd "$DIR" && sha256sum -c "$NAME.sha256" >/dev/null ) || fail "checksum tidak cocok: berkas rusak atau berubah"
  log "Checksum SHA-256 cocok"
else
  log "PERINGATAN: berkas .sha256 tidak ada, checksum dilewati"
fi
gzip -t "$FILE" || fail "gzip -t gagal"

log "Membuat ulang database ${TARGET}"
"$MYSQL" "${OPT[@]}" -e "DROP DATABASE IF EXISTS \`${TARGET}\`; CREATE DATABASE \`${TARGET}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
log "Memuat dump (bisa beberapa menit pada data besar)"
gzip -dc "$FILE" | "$MYSQL" "${OPT[@]}" --default-character-set=utf8mb4 "$TARGET"

# bukti pemulihan lengkap: jumlah baris tiap tabel harus sama dengan saat backup
MANIFEST="${FILE%.sql.gz}.counts.tsv"
if [ -f "$MANIFEST" ]; then
  BEDA=0
  while IFS=$'\t' read -r t n; do
    t="${t%$'\r'}"; n="${n%$'\r'}"
    m="$("$MYSQL" "${OPT[@]}" -N -e "SELECT COUNT(*) FROM \`${TARGET}\`.\`${t}\`" | tr -d '\r')"
    if [ "$m" != "$n" ]; then log "BEDA  $t: backup=$n pulih=$m"; BEDA=$((BEDA+1)); fi
  done < "$MANIFEST"
  [ "$BEDA" -eq 0 ] && log "Jumlah baris seluruh $(wc -l < "$MANIFEST") tabel SAMA dengan manifest backup" || fail "$BEDA tabel berbeda dari manifest"
else
  log "PERINGATAN: manifest .counts.tsv tidak ada, pembandingan baris dilewati"
fi
R="$("$MYSQL" "${OPT[@]}" -N -e "SELECT (SELECT COUNT(*) FROM information_schema.routines WHERE routine_schema='${TARGET}'), (SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema='${TARGET}'), (SELECT COUNT(*) FROM information_schema.views WHERE table_schema='${TARGET}')")"
log "Objek terpulihkan (stored procedure, trigger, view): $(echo "$R" | tr '\t' ', ')"
log "Pemulihan ke ${TARGET} selesai"
