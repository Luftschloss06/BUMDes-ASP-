# BUMDes Desa Tirta

Aplikasi pengelolaan BUMDes berbasis **Laravel 12**, **PHP 8.2+**, dan
**MySQL/MariaDB**. Mencakup pengelolaan unit usaha, pelanggan layanan air,
tagihan, pembayaran, transaksi keuangan, jurnal, laporan, audit log, dan
registrasi BUMDes multi-tenant.

## Status rilis

| Item | Nilai |
|---|---|
| Versi | `v1.1.4` |
| Status | Feature freeze; pemeliharaan bug dan UX untuk pengujian SUS |
| Peran | `admin`, `pengelola`, `direktur`, `pemdes` |
| Catatan rilis | [CHANGELOG.md](CHANGELOG.md) |
| Serah terima deploy | [HANDOVER.md](HANDOVER.md) |

## Dokumentasi

- [DEPLOYMENT.md](DEPLOYMENT.md) — panduan lengkap deploy produksi.
- [deploy/README.md](deploy/README.md) — checklist deploy singkat.
- [HANDOVER.md](HANDOVER.md) — serah terima ke tim jaringan/server.
- [database/mysql/README.md](database/mysql/README.md) — skema dan impor database.

## Menjalankan di lokal

```bash
composer install
cp .env.example .env
php artisan key:generate

# impor database demo (30 BUMDes + akun demo)
bash deploy/import-database.sh --with-demo

php artisan serve
```

Buka `http://127.0.0.1:8000`. Akun demo memakai password `rahasia123`,
misalnya `admin.platform1`, `pengelola.bd01`, `direktur.bd01`, `pemdes.bd01`.

## Uji otomatis

```bash
php artisan test
```

## Keamanan

- Jangan commit `.env` atau kredensial asli.
- Buat `APP_KEY` di server dengan `php artisan key:generate`.
- Aktifkan HTTPS dan HTTP Basic Auth (`BASIC_AUTH_USER`, `BASIC_AUTH_PASS`).
- Ganti password `admin.platform1` sebelum domain dibuka publik.
- Gunakan user MySQL terbatas, bukan `root`.

Detail ada di [DEPLOYMENT.md](DEPLOYMENT.md).
