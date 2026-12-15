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
| Aplikasi online | [desatirta.up.railway.app](https://desatirta.up.railway.app) |
| Catatan rilis | [CHANGELOG.md](CHANGELOG.md) |
| Serah terima deploy | [HANDOVER.md](HANDOVER.md) |

## Akses aplikasi

Deployment yang sudah diterapkan:

**[desatirta.up.railway.app](https://desatirta.up.railway.app)**

Deployment ini memakai data demo untuk pengujian SUS, bukan data warga
sebenarnya.

## Akun demo dan peran

Semua akun memakai kata sandi **`rahasia123`**.

| Peran | Username | Halaman setelah masuk | Kegunaan utama |
|---|---|---|---|
| Admin | `admin.platform1` | Registrasi BUMDes | Mendaftarkan BUMDes baru serta mengelola akun dan peran |
| Pengelola | `pengelola.bd01` | Dashboard Pengelola | Mencatat transaksi, tagihan, pembayaran, unit usaha, data master, serta akun Direktur/Pemdes |
| Direktur | `direktur.bd01` | Dashboard Direktur BUMDes | Melihat ringkasan kinerja, laporan, tunggakan, dan transaksi (baca saja) |
| Pemdes | `pemdes.bd01` | Dashboard Pengawasan Pemerintah Desa | Memantau keuangan desa, transaksi (baca saja), ekspor laporan, dan MUSDES |

### Cara masuk

1. Buka **[desatirta.up.railway.app](https://desatirta.up.railway.app)**.
2. Pilih role yang sesuai pada pilihan **Wewenang Akses Terverifikasi**
   (Admin, Pengelola, Direktur, atau Pemdes).
3. Masukkan username dari tabel di atas.
4. Masukkan kata sandi **`rahasia123`**.
5. Klik **Masuk**.
6. Untuk berpindah role, klik **Logout**, lalu ulangi langkah 2–5 memakai akun
   role lain.

Role harus sama dengan akun yang dipakai. Jika tidak cocok, aplikasi
menampilkan pesan "NIK/akun, kata sandi, atau wewenang tidak cocok."

## Registrasi BUMDes baru

Registrasi BUMDes baru dari akun admin otomatis membuat tiga akun pengguna,
32 akun keuangan standar, dan satu unit Air Bersih aktif beserta 4 kategori
pelanggan dan 8 tarif standar. Admin yang menambah akun Direktur/Pemdes lewat
**Pengaturan Akun & Peran** wajib memilih BUMDes tujuan.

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

Buka `http://127.0.0.1:8000`, lalu masuk memakai akun demo pada bagian
[Akun demo dan peran](#akun-demo-dan-peran).

## Uji otomatis

```bash
php artisan test
```

## Keamanan

- Jangan commit `.env` atau kredensial asli.
- Buat `APP_KEY` di server dengan `php artisan key:generate`.
- Aktifkan HTTPS dan HTTP Basic Auth (`BASIC_AUTH_USER`, `BASIC_AUTH_PASS`).
- Ganti kata sandi akun demo sebelum dipakai dengan data nyata; deployment
  Railway ini hanya untuk demo/SUS.
- Gunakan user MySQL terbatas, bukan `root`.

Detail ada di [DEPLOYMENT.md](DEPLOYMENT.md).
