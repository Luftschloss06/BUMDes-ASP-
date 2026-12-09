#!/usr/bin/env bash
# =====================================================================
# DESA TIRTA APP - Backup harian database MySQL (NF10: backup harian, RPO 24 jam)
#
# Hasil: <BACKUP_DIR>/daily/desa_tirta_<tanggal_jam>.sql.gz  + .sha256 + .counts.tsv
#  - mysqldump --single-transaction: salinan konsisten TANPA mengunci tabel (InnoDB)
#  - ikut menyimpan stored procedure, trigger, dan event (--routines --triggers --events)
#  - diverifikasi: gzip -t, checksum SHA-256, dan jumlah baris per tabel (manifest)
#  - rotasi: simpan N hari harian + M minggu mingguan; salinan ke penyimpanan terpisah (opsional)
#
# Kata sandi TIDAK ditulis di skrip. Simpan di berkas opsi (izin 600), mis. ~/.desa_tirta.cnf:
#     [client]
#     user=backup_user
#     password=KATA_SANDI
# Akun backup cukup SELECT, LOCK TABLES, SHOW VIEW, TRIGGER, EVENT, dan akses mysql.proc
# (MySQL 8: GRANT SELECT, SHOW VIEW, TRIGGER, EVENT, PROCESS ON *.* ; GRANT SHOW_ROUTINE ON *.*).
#
# Pemakaian:  ./backup_mysql.sh
# Cron harian pukul 01.00:  0 1 * * * /opt/desa_tirta/backup_mysql.sh >> /var/log/desa_tirta_backup.log 2>&1
# Variabel yang bisa diubah (environment): DB_NAME, DEFAULTS_FILE, BACKUP_DIR, BACKUP_REMOTE_DIR,
#   KEEP_DAILY, KEEP_WEEKLY, MYSQLDUMP, MYSQL
# =====================================================================
set -euo pipefail

DB_NAME="${DB_NAME:-desa_tirta}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/desa_tirta}"
DEFAULTS_FILE="${DEFAULTS_FILE:-}"             # kosong = pakai ~/.my.cnf atau autentikasi bawaan
BACKUP_REMOTE_DIR="${BACKUP_REMOTE_DIR:-}"     # folder penyimpanan terpisah (mis. disk/NAS yang di-mount)
KEEP_DAILY="${KEEP_DAILY:-14}"
KEEP_WEEKLY="${KEEP_WEEKLY:-8}"
MYSQLDUMP="${MYSQLDUMP:-$(command -v mysqldump || command -v mariadb-dump || true)}"
MYSQL="${MYSQL:-$(command -v mysql || command -v mariadb || true)}"

log() { printf '%s  %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"; }
fail() { log "GAGAL: $*"; exit 1; }

[ -n "$MYSQLDUMP" ] && [ -n "$MYSQL" ] || fail "mysqldump/mysql tidak ditemukan"
OPT=(); [ -n "$DEFAULTS_FILE" ] && OPT=(--defaults-extra-file="$DEFAULTS_FILE")

umask 077
mkdir -p "$BACKUP_DIR/daily" "$BACKUP_DIR/weekly"
STAMP="$(date '+%Y%m%d_%H%M%S')"
BASE="$BACKUP_DIR/daily/${DB_NAME}_${STAMP}"
TMP="${BASE}.sql.gz.partial"

log "Mulai backup ${DB_NAME}"
# 1) dump + kompres. 'pipefail' membuat kegagalan mysqldump terdeteksi walau gzip sukses.
"$MYSQLDUMP" "${OPT[@]}" --single-transaction --quick --routines --triggers --events \
  --default-character-set=utf8mb4 "$DB_NAME" | gzip -9 > "$TMP" || { rm -f "$TMP"; fail "mysqldump gagal"; }

# 2) verifikasi berkas dan catat checksum
gzip -t "$TMP" || { rm -f "$TMP"; fail "berkas hasil backup rusak (gzip -t)"; }
mv "$TMP" "${BASE}.sql.gz"
( cd "$(dirname "$BASE")" && sha256sum "$(basename "$BASE").sql.gz" > "$(basename "$BASE").sql.gz.sha256" )

# 3) manifest jumlah baris per tabel, dipakai restore_mysql.sh untuk membuktikan pemulihan lengkap
TABLES="$("$MYSQL" "${OPT[@]}" -N -e "SELECT table_name FROM information_schema.tables WHERE table_schema='${DB_NAME}' AND table_type='BASE TABLE' ORDER BY table_name" | tr -d '\r')"
: > "${BASE}.counts.tsv"
for t in $TABLES; do
  n="$("$MYSQL" "${OPT[@]}" -N -e "SELECT COUNT(*) FROM \`${DB_NAME}\`.\`${t}\`" | tr -d '\r')"
  printf '%s\t%s\n' "$t" "$n" >> "${BASE}.counts.tsv"
done
UKURAN="$(du -h "${BASE}.sql.gz" | cut -f1)"
log "Backup selesai: $(basename "${BASE}.sql.gz") (${UKURAN}, $(echo "$TABLES" | wc -w) tabel)"

# 4) salinan mingguan (hari Minggu)
if [ "$(date +%u)" = "7" ]; then
  cp "${BASE}.sql.gz" "${BASE}.sql.gz.sha256" "${BASE}.counts.tsv" "$BACKUP_DIR/weekly/"
  log "Salinan mingguan dibuat"
fi

# 5) salinan ke penyimpanan terpisah (NF10)
if [ -n "$BACKUP_REMOTE_DIR" ]; then
  mkdir -p "$BACKUP_REMOTE_DIR" && cp "${BASE}.sql.gz" "${BASE}.sql.gz.sha256" "${BASE}.counts.tsv" "$BACKUP_REMOTE_DIR/" \
    && log "Disalin ke penyimpanan terpisah: $BACKUP_REMOTE_DIR" || fail "gagal menyalin ke $BACKUP_REMOTE_DIR"
else
  log "PERINGATAN: BACKUP_REMOTE_DIR belum diatur, backup baru tersimpan di server yang sama"
fi

# 6) rotasi
find "$BACKUP_DIR/daily"  -name "${DB_NAME}_*" -type f -mtime +"$KEEP_DAILY" -delete
find "$BACKUP_DIR/weekly" -name "${DB_NAME}_*" -type f -mtime +"$((KEEP_WEEKLY * 7))" -delete
log "Rotasi selesai (harian ${KEEP_DAILY} hari, mingguan ${KEEP_WEEKLY} minggu)"
