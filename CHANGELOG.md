# Changelog

Semua perubahan penting pada aplikasi BUMDes Desa Tirta. Format mengikuti
[Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan
[Semantic Versioning](https://semver.org/lang/id/).

## [1.1.4] - 2026-12-15

Perbaikan registrasi BUMDes, kompatibilitas collation database, ekspor Excel,
navigasi antarmuka, konsistensi data master dengan unit usaha, akses pengelola
ke akun Direktur/Pemdes, filter ekspor transaksi, validasi nama unit usaha,
serta penyiapan unit awal untuk BUMDes baru.

### Ditambahkan

- Pemeriksaan ketersediaan username admin BUMDes secara langsung saat diketik
  pada form registrasi.
- Perintah `php artisan db:perbaiki-kecamatan` dan
  `php artisan db:perbaiki-collation` untuk menyiapkan database lama tanpa
  menghapus data, serta `railway.toml` yang menjalankannya otomatis sebelum
  deploy di Railway.
- Penulis berkas Excel `.xlsx` bawaan (`XlsxWriter`) dan penanganan otomatis
  error collation 1267 pada layanan transaksi, tagihan, dan pembayaran.
- Pencarian kontekstual pada topbar: mengetik lalu Enter akan memakai kolom
  pencarian halaman yang sedang dibuka (transaksi, pelanggan, tagihan,
  tunggakan, jurnal, audit log, data master, unit usaha, dan daftar akun).
  Search bar disembunyikan pada halaman yang tidak memiliki pencarian.
- Dropdown notifikasi pada lonceng topbar berisi data nyata: tagihan
  menunggak dan koreksi/pembatalan transaksi terbaru, dengan status baca yang
  disimpan di database dan diperbarui otomatis tanpa memuat ulang halaman.
- Perintah `php artisan db:perbaiki-notifikasi` dan pre-deploy Railway untuk
  menambahkan kolom status baca notifikasi pada database lama.

### Diubah

- ID Sistem dan schema pada pratinjau registrasi mengikuti kode BUMDes
  berikutnya yang akan dipakai (mis. `#BD33`), bukan angka statis.

### Diperbaiki

- **Pendaftaran unit usaha:** nama unit baru tidak lagi selalu ditolak sebagai
  "sudah terdaftar". Validasi duplikat kini berjalan benar di browser dan di
  server, dengan batas minimal 4 karakter dan maksimal 120 karakter.
- **BUMDes baru:** registrasi BUMDes otomatis membuat satu unit Air Bersih
  aktif beserta 4 kategori pelanggan dan 8 tarif standar, sehingga seluruh
  fitur pengelola, pencatatan meter, penerbitan tagihan, dan pembayaran dapat
  langsung dipakai untuk demo. BUMDes lama yang belum punya unit atau belum
  punya kategori/tarif dilengkapi lewat `php artisan db:buat-unit-awal` (juga
  dijalankan saat pre-deploy Railway).
- **Catat Meter & Tagihan:** bila unit belum memiliki pelanggan aktif, halaman
  mengarahkan ke Pelanggan Layanan dengan pesan yang jelas, bukan 404.
- **Akun oleh admin:** admin wajib memilih BUMDes saat membuat atau mengubah
  akun pengelola/direktur/pemdes; batas kapasitas akun dihitung per BUMDes.
- **BUG-01:** Pengelola kini dapat membuka **Pengaturan Akun & Peran** dan
  mengelola akun Direktur serta Pemerintah Desa pada BUMDes-nya. Akun dari
  BUMDes lain, akun Pengelola, dan akun Admin tetap tidak dapat diubah (403).
- **BUG-03:** Ekspor transaksi Excel/PDF kini mengikuti filter halaman
  (periode, unit usaha, pencarian, jenis arus, dan status). Berkas hasil ekspor
  juga mencantumkan periode dan unit yang dipilih.
- Placeholder pencarian tunggakan diperjelas menjadi kode pelanggan (`PLG-...`),
  bukan `CUST-...`.
- Form registrasi BUMDes dibuka kosong, tidak lagi terisi data contoh, sehingga
  admin dapat mendaftarkan BUMDes lain dengan bersih.
- Isian yang sudah diketik tetap dipertahankan saat validasi gagal (kecuali kata
  sandi), dan badge username menampilkan **Tersedia**, **Sudah dipakai**, atau
  **Format tidak valid** sesuai data sebenarnya.
- Isian **Kecamatan** pada registrasi BUMDes kini benar-benar tersimpan, dan
  field Kecamatan pada halaman Profil BUMDes dapat diubah serta disimpan.
- Penyimpanan transaksi pada MySQL 8/Railway tidak lagi gagal karena perbedaan
  collation (`utf8mb4_0900_ai_ci` vs `utf8mb4_unicode_ci`).
- Ekspor **Laporan Laba Rugi** kini menghasilkan berkas Excel (`.xlsx`) yang
  langsung bertabel: kolom terpisah, judul tebal, baris seksi, nominal berupa
  angka dengan format ribuan, dan total yang bisa dihitung ulang di Excel.
- Ekspor lain ikut memakai format Excel bertabel yang sama: transaksi keuangan,
  daftar tunggakan, laporan transaksi rinci, daftar akun, jurnal otomatis,
  audit log, akun & peran, bundel MUSDES, buku induk pelanggan, serta pusat
  ekspor laporan.
- Nama wilayah pada laporan tidak lagi berulang ("Desa Desa ...").
- Pencatatan meter/tagihan dan transaksi keuangan tidak lagi gagal karena
  perbedaan collation. Bila error 1267 terdeteksi, aplikasi otomatis membangun
  ulang view dan stored procedure dengan collation eksplisit, lalu mengulang
  penyimpanan sekali tanpa kehilangan data.
- Tautan navigasi diperbaiki: **Catat Meter Air** dan **Audit Log** pada
  dashboard pengelola, **Ringkasan Transaksi Sah** pada dashboard pemdes,
  **Ekspor & Musdes** pada dashboard direktur, serta breadcrumb "Beranda" pada
  halaman transaksi, unit usaha, profil BUMDes, template layanan, dan tagihan.
- Role Admin Platform kini tidak lagi melihat tombol aksi tulis yang pasti
  ditolak (tambah transaksi dan pengelolaan akun); Daftar Akun tampil sebagai
  **Baca saja** untuk admin.
- Tombol yang sebelumnya hanya memunculkan notifikasi kini terhubung ke alur
  nyata: **Catat Meteran Manual**, **Edit Data**, **Jadwal Catat Meter**,
  **Rincian Sambungan**, **Cetak Kuitansi** tagihan lunas, dan **Unduh Pedoman
  SOP**.
- Daftar unit pada **Data Master** sekarang mengikuti tabel `unit_usaha` milik
  BUMDes (bukan daftar tetap), sehingga sama dengan halaman **Unit Usaha
  BUMDes**. Kode otomatis pelanggan/produk/layanan, tautan SOP, dan ekspor Buku
  Induk ikut menyesuaikan unit yang dipilih.
- Filter **Unit Usaha** pada **Audit Log** kini berisi seluruh unit usaha
  BUMDes yang terdaftar, bukan hanya "Semua Unit Usaha". Penyaringan memakai ID
  unit dari `audit_logs`, dan pintasan unit Air Bersih mengikuti unit yang
  benar-benar ada.

## [1.1.3] - 2026-12-12

### Diperbaiki

- Transaksi yang gagal disimpan kini menampilkan alasan kegagalan pada form,
  tidak lagi gagal secara senyap dengan pengguna tetap berada di halaman form.
- Pesan sukses penyimpanan transaksi menyebutkan nomor transaksi dan memastikan
  transaksi sudah masuk ke daftar.
- Jumlah **Daftar Transaksi** pada dashboard pengelola memakai total seluruh
  transaksi, bukan hanya volume bulan berjalan, sehingga ikut bertambah untuk
  transaksi bertanggal lama.
- Label ringkasan **Total Pemasukan/Pengeluaran (Okt)** tidak lagi memakai bulan
  yang di-hard-code.

## [1.1.2] - 2026-12-11

### Diubah

- Istilah teknis pada teks antarmuka (mis. kode UC-xx, COA, double-entry,
  generate, basis data, dan audit trail) disederhanakan menjadi bahasa yang
  lebih mudah dipahami pengguna pada berbagai halaman.
- Label fitur **Audit Log** tetap dipertahankan.

## [1.1.1] - 2026-12-11

### Diperbaiki

- Filter pada halaman daftar, audit, dan ekspor kini menandai pilihan yang
  sedang aktif.
- Teks "T.A. … Semester I" di halaman login dihapus.
- Tombol **Filter Lanjutan** pada Audit Log menampilkan status buka/tutup
  dengan jelas.

## [1.1.0] - 2026-12-10

### Diubah

- Menu **Jurnal Otomatis** tidak lagi ditampilkan untuk role Direktur.
- Menu **Audit Log** tidak lagi ditampilkan untuk role Pemdes.

## [1.0.9] - 2026-12-10

### Ditambahkan

- Alur lupa kata sandi mandiri: verifikasi username dan email, lalu pengaturan
  kata sandi baru.
- Halaman lupa sandi dan reset sandi, tautan dari halaman login, serta
  pembatasan percobaan (throttle).
- Pengujian fitur reset kata sandi.

## [1.0.8] - 2026-12-10

### Diubah

- Penamaan fitur dan judul halaman diseragamkan, serta kode use case (UC-xx)
  dihapus dari teks antarmuka.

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
