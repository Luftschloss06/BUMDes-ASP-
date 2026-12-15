# BUMDes Desa Tirta

Sistem informasi manajemen Badan Usaha Milik Desa (BUMDes) berbasis **Laravel
12**, **PHP 8.2+**, dan **MySQL/MariaDB**. Aplikasi mencakup pengelolaan unit
usaha, pelanggan layanan air, tagihan, pembayaran, transaksi keuangan, jurnal,
laporan, audit log, serta registrasi BUMDes multi-tenant.

> Branch `main` memuat dokumen arsitektur dan kode sumber aplikasi Laravel.
> Branch `dev` dipakai untuk pengembangan.

## Status rilis

| Item | Nilai |
|---|---|
| Versi | `v1.1.4` |
| Status | Feature freeze; demo untuk pengujian SUS |
| Peran | `admin`, `pengelola`, `direktur`, `pemdes` |
| Aplikasi online | [desatirta.up.railway.app](https://desatirta.up.railway.app) |
| Kode sumber | [branch `main`](https://github.com/Luftschloss06/BUMDes-ASP-/tree/main) |
| Catatan rilis | [CHANGELOG.md](https://github.com/Luftschloss06/BUMDes-ASP-/blob/main/CHANGELOG.md) |
| Serah terima deploy | [HANDOVER.md](https://github.com/Luftschloss06/BUMDes-ASP-/blob/main/HANDOVER.md) |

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

## Struktur repositori

| Lokasi | Isi |
|---|---|
| `main` | Dokumen arsitektur dan kode sumber aplikasi Laravel |
| `dev` | Branch pengembangan aplikasi |
| Tag `v1.1.4` | Rilis aplikasi terbaru |

Dokumen arsitektur pada `main` tersusun dalam folder:

- `00_Vision`, `01_Business`, `02_Data`, `03_Application`
- `04_Technology`, `05_Opportunities`, `06_Governance`
- `07_Evidence`, `08_Source`, `09_Pitch`

Diagram arsitektur aplikasi tersedia di `03_Application/Arsitektur Monolith.png`
dan `03_Application/Pola MVC dan Service Layer.png`.

## Dokumentasi

- [Panduan deployment](https://github.com/Luftschloss06/BUMDes-ASP-/blob/main/DEPLOYMENT.md)
- [Checklist deploy singkat](https://github.com/Luftschloss06/BUMDes-ASP-/blob/main/deploy/README.md)
- [Serah terima ke tim jaringan/server](https://github.com/Luftschloss06/BUMDes-ASP-/blob/main/HANDOVER.md)
- [Skema dan impor database](https://github.com/Luftschloss06/BUMDes-ASP-/blob/main/database/mysql/README.md)

## Menjalankan di lokal

Jalankan dari branch `main`:

```bash
git clone --branch main https://github.com/Luftschloss06/BUMDes-ASP-.git
cd BUMDes-ASP-
composer install
cp .env.example .env
php artisan key:generate

# impor database demo (30 BUMDes + akun demo)
bash deploy/import-database.sh --with-demo

php artisan serve
```

Buka `http://127.0.0.1:8000`, lalu masuk memakai akun demo di atas.

## Teknologi

- **Framework:** Laravel 12
- **Bahasa:** PHP 8.2+
- **Database:** MySQL/MariaDB
- **Frontend:** Blade Template + CSS kustom
- **Autentikasi:** Laravel Auth dengan sistem role `admin`, `pengelola`,
  `direktur`, dan `pemdes`

## Keamanan

- Deployment Railway memakai data demo dan kata sandi demo; jangan dipakai
  untuk data warga sebenarnya.
- Jangan commit `.env` atau kredensial asli.
- Buat `APP_KEY` di server dengan `php artisan key:generate`.
- Aktifkan HTTPS dan HTTP Basic Auth (`BASIC_AUTH_USER`, `BASIC_AUTH_PASS`)
  bila aplikasi dipakai di luar lingkungan demo.
- Gunakan user MySQL terbatas, bukan `root`.
