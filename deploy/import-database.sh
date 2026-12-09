#!/usr/bin/env bash
# Impor skema resmi BUMDes Desa Tirta.
#
# PEMAKAIAN:
#   bash deploy/import-database.sh --with-demo
#   bash deploy/import-database.sh --production
#
# PERINGATAN:
#   - 01_ddl_mysql.sql menjalankan DROP DATABASE IF EXISTS desa_tirta.
#   - Script ini menolak berjalan tanpa konfirmasi.
#   - Untuk nama database berprefix (cPanel), gunakan DEPLOYMENT.md.

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SQL_DIR="$APP_DIR/database/mysql"

DB_NAME="${DB_NAME:-desa_tirta}"
DB_USER="${DB_USER:-root}"
DB_PASSWORD="${DB_PASSWORD:-}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"

MODE=""
ASSUME_YES="no"

for arg in "$@"; do
    case "$arg" in
        --with-demo) MODE="demo" ;;
        --production) MODE="production" ;;
        --yes|-y) ASSUME_YES="yes" ;;
        *) echo "Argumen tidak dikenal: $arg"; exit 2 ;;
    esac
done

if [ -z "$MODE" ]; then
    echo "Pilih mode: --with-demo (30 BUMDes dummy + akun demo) atau --production."
    exit 2
fi

if [ "$MODE" = "demo" ]; then
    echo "Mode: DEMO/SUS (02 data dummy + 06 akun demo rahasia123)."
else
    echo "Mode: PRODUCTION (tanpa data dummy; pastikan seed awal sudah disiapkan)."
fi

echo "Database : $DB_NAME @ $DB_HOST:$DB_PORT"
echo "User     : $DB_USER"
echo
echo "PERINGATAN: 01_ddl_mysql.sql akan MENGHAPUS database $DB_NAME jika ada."
if [ "$ASSUME_YES" != "yes" ]; then
    read -r -p "Ketik nama database untuk melanjutkan: " konfirmasi
    if [ "$konfirmasi" != "$DB_NAME" ]; then
        echo "Dibatalkan."
        exit 1
    fi
fi

MYSQL=(mysql --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" --default-character-set=utf8mb4)
if [ -n "$DB_PASSWORD" ]; then
    export MYSQL_PWD="$DB_PASSWORD"
fi

run_sql() {
    local file="$1"
    echo "  -> $file"
    # Berkas SQL resmi memakai nama database desa_tirta. Ganti bila DB_NAME
    # berbeda (misalnya nama berprefix di shared hosting/cPanel).
    sed "s/desa_tirta/${DB_NAME}/g" "$SQL_DIR/$file" | "${MYSQL[@]}"
}

echo
echo "Mengimpor skema..."
run_sql "01_ddl_mysql.sql"

if [ "$MODE" = "demo" ]; then
    run_sql "02_data_dummy.sql"
fi

run_sql "03_trigger_keamanan.sql"
run_sql "05_view_laporan.sql"

if [ "$MODE" = "demo" ]; then
    run_sql "06_akun_uji_login.sql"
fi

run_sql "07_stored_procedure.sql"
run_sql "09_kompatibilitas_view.sql"

echo
echo "Verifikasi objek database:"
"${MYSQL[@]}" -e "
SELECT COUNT(*) AS jumlah_bumdes FROM ${DB_NAME}.bumdes;
SELECT COUNT(*) AS jumlah_view FROM information_schema.VIEWS WHERE TABLE_SCHEMA='${DB_NAME}';
SELECT COUNT(*) AS jumlah_procedure FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA='${DB_NAME}' AND ROUTINE_TYPE='PROCEDURE';
SELECT COUNT(*) AS jumlah_trigger FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA='${DB_NAME}';
"

if [ "$MODE" = "production" ]; then
    echo
    echo "PERINGATAN: mode production belum mengisi peran/BUMDes/akun awal."
    echo "Siapkan seed awal sebelum aplikasi dipakai."
fi

echo
echo "Selesai. Jangan jalankan php artisan migrate pada database ini."
