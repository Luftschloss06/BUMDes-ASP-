#!/usr/bin/env bash
# Ganti password akun admin platform SETELAH import database.
#
# Pemakaian:
#   ADMIN_PASSWORD='PasswordKuatAnda' bash deploy/set-admin-password.sh
#   bash deploy/set-admin-password.sh          # membuat password acak
#
# Script ini mengubah kolom password_hash memakai Hash Laravel, sehingga
# password lama (termasuk rahasia123 dari 06_akun_uji_login.sql) tidak berlaku.
#
# Jalankan di server, dari root proyek, setelah database diimpor dan .env benar.

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

ADMIN_USER="${ADMIN_USER:-admin.platform1}"
GENERATED="no"

if [ -z "${ADMIN_PASSWORD:-}" ]; then
    # 24 karakter hex dari CSPRNG, aman untuk disalin dan tanpa karakter shell.
    ADMIN_PASSWORD="$(php -r 'echo bin2hex(random_bytes(12));')"
    GENERATED="yes"
fi

if [ "${#ADMIN_PASSWORD}" -lt 12 ]; then
    echo "Password terlalu pendek (minimal 12 karakter)." >&2
    exit 1
fi

ADMIN_USER="$ADMIN_USER" ADMIN_PASSWORD="$ADMIN_PASSWORD" php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = Illuminate\Support\Facades\DB::table("pengguna")
    ->where("username", getenv("ADMIN_USER"))
    ->first();

if (! $user) {
    fwrite(STDERR, "Akun admin tidak ditemukan: " . getenv("ADMIN_USER") . PHP_EOL);
    exit(1);
}

Illuminate\Support\Facades\DB::table("pengguna")
    ->where("username", getenv("ADMIN_USER"))
    ->update([
        "password_hash" => Illuminate\Support\Facades\Hash::make(getenv("ADMIN_PASSWORD")),
    ]);

fwrite(STDOUT, "Password akun " . getenv("ADMIN_USER") . " berhasil diperbarui." . PHP_EOL);
'

if [ "$GENERATED" = "yes" ]; then
    echo
    echo "Password admin baru (hanya ditampilkan sekali, simpan di tempat aman):"
    echo "  $ADMIN_PASSWORD"
    echo
    echo "Jangan menaruh password ini di git, chat publik, atau dokumen yang dibagikan."
fi
