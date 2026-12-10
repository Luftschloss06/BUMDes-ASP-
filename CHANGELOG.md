# Changelog

Semua perubahan penting pada aplikasi BUMDes Desa Tirta. Format mengikuti
[Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan
[Semantic Versioning](https://semver.org/lang/id/).

## [1.0.7] - 2026-12-10

### Dihapus

- Menu **Unit Usaha BUMDes** tidak lagi ditampilkan untuk role Pemdes karena
  modul tersebut tidak termasuk dalam use case Pemdes.

## [1.0.6] - 2026-12-10

### Ditambahkan

- Pemdes dapat melihat daftar transaksi keuangan, detail transaksi, kuitansi,
  dan lampiran dalam mode baca saja.
- Pemdes dapat mengakses modul Ekspor Laporan (pratinjau dan unduh).

### Diubah

- Nama penanda tangan "Disiapkan Oleh" pada ekspor laporan tetap memakai
  nama pengelola BUMDes ketika laporan diunduh oleh pemdes.

## [1.0.5] - 2026-12-10

Penambahan akses baca untuk Direktur BUMDes.

### Diubah

- Direktur kini dapat mengakses modul **Daftar Tunggakan**, **Ekspor Laporan**,
  **Laporan Transaksi Rinci**, dan **Detail Transaksi** dalam mode baca saja
  (tanpa kirim WA, segel, tambah, koreksi, atau void).

## [1.0.4] - 2026-12-10

Perbaikan pengalaman login setelah logout dan penyederhanaan alur admin.

### Diubah

- Admin tidak lagi memiliki halaman dashboard. Setelah login, admin langsung
  diarahkan ke halaman **Registrasi BUMDes** sesuai use case (login, logout,
  dan registrasi BUMDes).
- Menu sidebar admin disederhanakan menjadi Registrasi BUMDes dan Logout.

### Diperbaiki

- Halaman dinamis dikirim dengan `Cache-Control: no-store` sehingga browser
  tidak lagi menampilkan form login lama setelah logout.
- Form login otomatis dimuat ulang bila dipulihkan dari bfcache (tombol Back),
  sehingga token CSRF yang dikirim selalu yang terbaru.
- Token CSRF kedaluwarsa diarahkan ke halaman login baru dengan pesan
  "Sesi Anda berakhir", bukan halaman `419 Page Expired`.
- Request AJAX yang token CSRF-nya kedaluwarsa menerima JSON `419` dengan
  pesan yang jelas.

## [1.0.3] - 2026-12-09

Rilis persiapan deploy dan pengamanan akses.

### Ditambahkan

- HTTP Basic Auth opsional untuk seluruh halaman dinamis
  (`BASIC_AUTH_USER`, `BASIC_AUTH_PASS`), gagal tertutup bila konfigurasi
  setengah jadi.
- `deploy/preflight.sh` — 34 pemeriksaan lingkungan, konfigurasi, sesi, dan
  keamanan akun sebelum deploy.
- `deploy/import-database.sh` — impor SQL otomatis dengan substitusi nama
  database, mode `--with-demo` dan `--production`.
- `deploy/set-admin-password.sh` — ganti password `admin.platform1` memakai
  `Hash::make`, minimal 12 karakter.
- `deploy/send-test-mail.sh` — kirim satu email uji untuk memverifikasi SMTP.
- `deploy/diagnose-session.sh` — diagnosa penyebab `419 Page Expired`.
- `deploy/create-app-user.sql` — user MySQL terbatas untuk aplikasi.
- `deploy/crontab.example` — contoh jadwal backup harian.
- `.env.production.example` — template konfigurasi produksi.
- `DEPLOYMENT.md` dan `deploy/README.md` — runbook deploy lengkap.

### Diubah

- Rate limit login memakai kunci **username + IP** agar responden SUS di
  jaringan/NAT yang sama tidak saling mengunci.
- Timezone dapat diatur melalui `APP_TIMEZONE`.
- `preflight.sh` memeriksa kecocokan `SESSION_DOMAIN` dengan `APP_URL`,
  kesesuaian `SESSION_SECURE_COOKIE`, dan izin tulis direktori sesi.
- Script backup/restore memakai `DEFAULTS_FILE` dan menolak konfigurasi
  yang tidak aman.

### Diperbaiki

- `route:cache` dapat digunakan (closure pada route `/akun` dihapus).
- Guard preflight tidak lagi menampilkan status admin "OK" palsu saat
  database gagal terhubung.

## [1.0.2] - 2026-12-09

### Diubah

- Panduan deployment: `route:cache` dapat digunakan pada rilis ini.

## [1.0.1] - 2026-12-08

### Ditambahkan

- Registrasi BUMDes membuat akun `pengelola`, `direktur`, dan `pemdes`
  sekaligus menyalin 32 akun standar.
- Email kredensial registrasi berisi ringkasan BUMDes dan daftar akun.
- Panduan deployment awal.

## [1.0.0] - 2026-12-08

Rilis pertama untuk pengujian SUS (F01–F05 Must, F06/F07/F10 Should).

### Ditambahkan

- Login multi-peran: admin platform, pengelola, direktur, dan pemerintah desa.
- Dashboard terpisah untuk setiap peran.
- Registrasi BUMDes beserta akun pengelola, direktur, pemdes, dan COA standar.
- Isolasi data antar-BUMDes (multi-tenant).
- Manajemen akun dan peran.
- Unit usaha, data master, template layanan, dan data pelanggan layanan.
- Input pemakaian, penerbitan tagihan, pembayaran, daftar tunggakan,
  ekspor tunggakan, dan segel.
- Transaksi keuangan, koreksi, pembatalan, kuitansi, dan lampiran.
- Daftar akun keuangan dan jurnal otomatis.
- Audit log dengan verifikasi rantai dan ekspor.
- Laporan transaksi rinci, laba rugi, ekspor laporan, dan unduhan MUSDES.
- Profil BUMDes dan cetak kop.

### Diperbaiki

- Dashboard, laporan, dan tagihan dibatasi pada BUMDes aktif (tenant scoping).

---

## Catatan

- Rilis `v1.0.x` ditujukan untuk **pengujian SUS dengan data demo**, bukan
  produksi dengan data warga nyata.
- Daftar batasan dan item yang ditunda ada di [HANDOVER.md](HANDOVER.md).
