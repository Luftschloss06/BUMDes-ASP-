#!/usr/bin/env bash
# Diagnosa masalah sesi dan CSRF (HTTP 419 "Page Expired").
#
# Pemakaian, dari root proyek di server:
#   bash deploy/diagnose-session.sh
#
# Script ini hanya membaca konfigurasi dan berkas; tidak mengubah data.

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

echo "== Diagnosa sesi & CSRF =="
echo "Direktori: $APP_DIR"
echo

echo "-- Nilai konfigurasi aktif --"
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$rows = [
    "APP_ENV"                 => config("app.env"),
    "APP_DEBUG"               => config("app.debug") ? "true" : "false",
    "APP_URL"                 => config("app.url"),
    "SESSION_DRIVER"          => config("session.driver"),
    "SESSION_COOKIE"          => config("session.cookie"),
    "SESSION_DOMAIN"          => config("session.domain") ?: "(null)",
    "SESSION_SECURE_COOKIE"   => config("session.secure") ? "true" : "false",
    "SESSION_SAME_SITE"       => config("session.same_site"),
    "SESSION_LIFETIME"        => config("session.lifetime") . " menit",
];

foreach ($rows as $key => $value) {
    echo str_pad($key, 25) . ": " . $value . PHP_EOL;
}
'

echo
echo "-- Berkas & cache --"
if [ -f bootstrap/cache/config.php ]; then
    echo "  config cache            : ada (bootstrap/cache/config.php)"
    if [ .env -nt bootstrap/cache/config.php ]; then
        echo "  [PERINGATAN] .env lebih baru daripada config cache."
        echo "               Jalankan: php artisan config:cache"
    else
        echo "  [OK] config cache lebih baru daripada .env"
    fi
else
    echo "  config cache            : tidak ada (memakai .env langsung)"
fi

if [ -w storage/framework/sessions ]; then
    probe="storage/framework/sessions/.diagnose-$$"
    if ( : > "$probe" ) 2>/dev/null; then
        rm -f "$probe"
        echo "  [OK] storage/framework/sessions dapat ditulis"
    else
        echo "  [GAGAL] storage/framework/sessions tidak dapat ditulis"
    fi
else
    echo "  [GAGAL] storage/framework/sessions tidak dapat ditulis"
fi

echo
echo "-- Kecocokan domain & skema --"
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$url = (string) config("app.url");
$host = parse_url($url, PHP_URL_HOST) ?: "(tidak terbaca)";
$scheme = parse_url($url, PHP_URL_SCHEME) ?: "(tidak terbaca)";
$domain = config("session.domain");
$secure = (bool) config("session.secure");
$ok = true;

if ($domain && $domain !== "null") {
    $matches = ($domain === $host) || str_ends_with($host, "." . ltrim($domain, "."));
    if (! $matches) {
        $ok = false;
        echo "  [GAGAL] SESSION_DOMAIN ($domain) tidak cocok dengan host APP_URL ($host)." . PHP_EOL;
        echo "          Cookie sesi tidak akan dikirim browser, sehingga POST /login menjadi 419." . PHP_EOL;
    } else {
        echo "  [OK] SESSION_DOMAIN cocok dengan host APP_URL ($host)" . PHP_EOL;
    }
} else {
    echo "  [OK] SESSION_DOMAIN kosong; cookie berlaku untuk host yang sedang diakses" . PHP_EOL;
}

if ($scheme === "https" && ! $secure) {
    $ok = false;
    echo "  [PERINGATAN] APP_URL memakai HTTPS tetapi SESSION_SECURE_COOKIE=false." . PHP_EOL;
    echo "               Cookie tetap terkirim, tetapi kurang aman. Set true." . PHP_EOL;
} elseif ($scheme === "http" && $secure) {
    $ok = false;
    echo "  [GAGAL] APP_URL memakai HTTP tetapi SESSION_SECURE_COOKIE=true." . PHP_EOL;
    echo "          Browser membuang cookie secure di HTTP (kecuali localhost), sehingga login menjadi 419." . PHP_EOL;
} else {
    echo "  [OK] SESSION_SECURE_COOKIE sesuai skema APP_URL ($scheme)" . PHP_EOL;
}

exit($ok ? 0 : 1);
'

echo
echo "-- Saran perbaikan cepat --"
cat <<'SARAN'
  1. Pastikan Anda membuka domain yang sama dengan APP_URL
     (misalnya https://bumdes.domain.ac.id, bukan http://IP-server).
  2. Jika belum memakai HTTPS, set SESSION_SECURE_COOKIE=false.
     Jika sudah HTTPS, set SESSION_SECURE_COOKIE=true.
  3. Samakan SESSION_DOMAIN dengan host APP_URL, atau kosongkan
     (SESSION_DOMAIN=null) agar cookie mengikuti host yang diakses.
  4. Setelah mengubah .env, selalu jalankan:
         php artisan config:cache
  5. Hapus cookie lama untuk domain tersebut di browser, lalu muat ulang
     halaman login sebelum mencoba lagi.
  6. Jika memakai proxy/load balancer, pastikan dua request (GET lalu POST)
     dilayani aplikasi yang sama, atau gunakan session store bersama.
SARAN
