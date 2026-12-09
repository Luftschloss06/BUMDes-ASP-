#!/usr/bin/env bash
# Pemeriksaan awal sebelum deploy BUMDes Desa Tirta.
# Jalankan dari root proyek: bash deploy/preflight.sh

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

ok=0
fail=0
warn=0

warn() {
    echo "  [PERINGATAN] $1"
    warn=$((warn + 1))
}

check() {
    local label="$1"
    shift
    if "$@" >/dev/null 2>&1; then
        echo "  [OK]   $label"
        ok=$((ok + 1))
    else
        echo "  [GAGAL] $label"
        fail=$((fail + 1))
    fi
}

has_ext() {
    php -m | grep -qi "^$1$"
}

db_ok() {
    # Tidak memakai `artisan db:show` karena sebagian MariaDB/XAMPP tidak
    # menyediakan performance_schema.session_status.
    php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        Illuminate\Support\Facades\DB::connection()->select("select 1");
    '
}

demo_admin() {
    php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $hash = Illuminate\Support\Facades\DB::table("pengguna")
            ->where("username", "admin.platform1")
            ->value("password_hash");
        exit($hash && Illuminate\Support\Facades\Hash::check("rahasia123", $hash) ? 0 : 1);
    '
}

echo "== Preflight BUMDes Desa Tirta =="
echo "Direktori: $APP_DIR"
echo

echo "-- PHP & ekstensi --"
check "PHP >= 8.2" php -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);'
for ext in pdo_mysql mbstring openssl ctype json fileinfo tokenizer xml bcmath curl; do
    check "ekstensi $ext" has_ext "$ext"
done

echo
echo "-- Berkas & konfigurasi --"
check ".env tersedia" test -f .env
check "vendor/ tersedia" test -d vendor
check "APP_KEY terisi" bash -c 'grep -Eq "^APP_KEY=base64:.+" .env'
check "APP_ENV=production" bash -c 'grep -Eq "^APP_ENV=production$" .env'
check "APP_DEBUG=false" bash -c 'grep -Eq "^APP_DEBUG=false$" .env'
check "APP_URL bukan localhost" bash -c '! grep -Eq "^APP_URL=https?://(localhost|127\\.0\\.0\\.1)" .env'
check "SESSION_DRIVER=file" bash -c 'grep -Eq "^SESSION_DRIVER=file$" .env'
check "CACHE_STORE=file" bash -c 'grep -Eq "^CACHE_STORE=file$" .env'
check "MAIL_MAILER bukan log" bash -c '! grep -Eq "^MAIL_MAILER=log$" .env'
check "APP_TIMEZONE terisi" bash -c 'grep -Eq "^APP_TIMEZONE=Asia/Jakarta$" .env'
check "BASIC_AUTH_USER terisi" bash -c 'grep -Eq "^BASIC_AUTH_USER=.+" .env'
check "BASIC_AUTH_PASS terisi" bash -c 'grep -Eq "^BASIC_AUTH_PASS=.+" .env'
check "BASIC_AUTH_PASS bukan placeholder" bash -c '! grep -Eqi "^BASIC_AUTH_PASS=(ganti|change|password|rahasia123)" .env'
check "BASIC_AUTH_PASS >= 12 karakter" bash -c 'v=$(grep -E "^BASIC_AUTH_PASS=" .env | head -n1 | cut -d= -f2- | tr -d "\042\047"); [ ${#v} -ge 12 ]'

echo
echo "-- Sesi & cookie --"
app_url=$(grep -E '^APP_URL=' .env | head -n1 | cut -d= -f2- | tr -d "\042\047" || true)
app_scheme=$(printf '%s' "$app_url" | sed -E 's#^([A-Za-z][A-Za-z0-9+.-]*)://.*#\1#')
app_host=$(printf '%s' "$app_url" | sed -E 's#^[A-Za-z][A-Za-z0-9+.-]*://##; s#/.*$##; s#:[0-9]+$##')
session_domain=$(grep -E '^SESSION_DOMAIN=' .env | head -n1 | cut -d= -f2- | tr -d "\042\047" || true)
session_secure=$(grep -E '^SESSION_SECURE_COOKIE=' .env | head -n1 | cut -d= -f2- | tr -d "\042\047" || true)

check "SESSION_DOMAIN cocok dengan APP_URL" bash -c '
    if [ -z "$1" ] || [ "$1" = "null" ] || [ "$1" = "$2" ]; then
        exit 0
    fi
    case "$2" in
        *".$1") exit 0 ;;
    esac
    exit 1
' _ "$session_domain" "$app_host"
if [ "$app_scheme" = "https" ]; then
    check "SESSION_SECURE_COOKIE=true untuk HTTPS" test "$session_secure" = "true"
else
    check "SESSION_SECURE_COOKIE tidak true untuk HTTP" test "$session_secure" != "true"
fi
check "storage/framework/sessions/ dapat ditulis" test -w storage/framework/sessions

echo
echo "-- Direktori tulis --"
check "storage/ dapat ditulis" test -w storage
check "storage/logs/ dapat ditulis" test -w storage/logs
check "storage/framework/ dapat ditulis" test -w storage/framework
check "bootstrap/cache/ dapat ditulis" test -w bootstrap/cache
check "public/storage tersedia" test -e public/storage

echo
echo "-- Koneksi database --"
if db_ok >/dev/null 2>&1; then
    echo "  [OK]   koneksi database"
    ok=$((ok + 1))
    DB_OK="yes"
else
    echo "  [GAGAL] koneksi database"
    fail=$((fail + 1))
    DB_OK="no"
fi

echo
echo "-- Keamanan akun --"
if [ "$DB_OK" != "yes" ]; then
    warn "password admin tidak diperiksa karena database tidak terhubung"
elif demo_admin >/dev/null 2>&1; then
    warn "admin.platform1 masih memakai password demo rahasia123"
    warn "jalankan: ADMIN_PASSWORD='...' bash deploy/set-admin-password.sh"
else
    echo "  [OK]   password admin bukan password demo"
fi

echo
echo "-- Ringkasan --"
echo "  Lulus       : $ok"
echo "  Gagal       : $fail"
echo "  Peringatan  : $warn"
echo

if [ "$fail" -gt 0 ]; then
    echo "Perbaiki item [GAGAL] sebelum melanjutkan deploy."
    exit 1
fi

echo "Preflight lulus. Lanjutkan dengan import database dan cache produksi."
