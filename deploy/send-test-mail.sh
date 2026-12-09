#!/usr/bin/env bash
# Kirim satu email uji memakai konfigurasi MAIL_* di .env.
#
# Pemakaian:
#   bash deploy/send-test-mail.sh alamat-penerima@contoh.com
#
# Jalankan di server setelah MAIL_MAILER=smtp dan kredensial SMTP diisi.
# Jika berhasil, periksa kotak masuk (termasuk folder spam) penerima.

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

TO="${1:-}"
if [ -z "$TO" ]; then
    echo "Pemakaian: bash deploy/send-test-mail.sh alamat-penerima@contoh.com" >&2
    exit 2
fi

MAIL_TO="$TO" php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$to = getenv("MAIL_TO");

Illuminate\Support\Facades\Mail::raw(
    "Ini email uji dari aplikasi BUMDes Desa Tirta.\n\n"
    . "Jika Anda menerima email ini, konfigurasi SMTP berhasil.\n"
    . "Waktu server: " . now()->toDateTimeString() . "\n",
    function ($message) use ($to) {
        $message->to($to)->subject("Uji SMTP BUMDes Desa Tirta");
    }
);

echo "Email uji terkirim ke " . $to . PHP_EOL;
'
