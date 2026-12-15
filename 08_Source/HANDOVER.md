# Serah Terima Deploy - BUMDes Desa Tirta v1.1.4

Dokumen ini merangkum status pekerjaan programmer dan hal-hal yang harus
dilakukan tim jaringan/server sebelum aplikasi dibuka untuk pengujian SUS.

## 1. Status pekerjaan programmer

| Item | Status | Keterangan |
|---|---|---|
| Fitur Must (F01–F05) | Selesai | Sesuai pesan tag rilis `v1.0.0`; repo tidak memuat dokumen PRD, lampirkan matriks fitur dari laporan |
| Bug prioritas UAT | Selesai untuk prioritas | Bug prioritas diperbaiki pada `v1.0.4`–`v1.1.4`, termasuk BUG-01 (akses pengelola ke akun Direktur/Pemdes) dan BUG-03 (filter ekspor transaksi); bug non-prioritas/known issues ada di bagian 6 |
| Feature freeze | Selesai | Tag `p15-feature-freeze` menunjuk rilis `v1.0.7`; perbaikan setelah freeze dirilis sebagai `v1.0.8`–`v1.1.4` tanpa perubahan arsitektur |
| Rilis v1.0 bertag | Selesai | Tag `v1.0.0`–`v1.1.4` sudah di-push (16 tag, termasuk `p15-feature-freeze`) |
| Change log | Selesai | `CHANGELOG.md` memuat seluruh rilis `1.0.0`–`1.1.4` |

### Yang masih harus dilakukan sebelum serah terima

- [x] Push `dev` dan tag `v1.0.3` ke GitHub.
- [x] Pindahkan tag `p15-feature-freeze` ke commit rilis `v1.0.7`.
- [x] Push commit dan tag `v1.0.4` (perbaikan session login + fitur admin),
      `v1.0.5` (akses direktur BUMDes), `v1.0.6` (akses Pemdes), dan
      `v1.0.7` (perbaikan menu Pemdes).
- [x] Push rilis perbaikan setelah freeze: `v1.0.8`–`v1.1.4`.
- [ ] Jadikan rilis sebagai branch default (`main`), atau beri tahu tim
      jaringan untuk memakai tag `v1.1.4`, bukan `main`.
- [ ] Lampirkan daftar bug non-prioritas/known issues yang masih terbuka.
- [ ] Lampirkan matriks F01–F05 (bukti fitur Must selesai).
- [ ] Hapus folder lokal ` KEEP_DAILY=14` (artefak uji backup) bila menyerahkan
      salinan folder, bukan clone git.

## 2. Yang diserahkan

- Repo: `https://github.com/Luftschloss06/BUMDes-ASP-`
- Branch rilis: `dev` (setelah di-push)
- Tag rilis: `v1.1.4` (titik freeze: `v1.0.7` / `p15-feature-freeze`)
- Deployment demo/SUS: `https://desatirta.up.railway.app`
- Konfigurasi Railway: `railway.toml` (menjalankan perbaikan kolom kecamatan
  dan collation stored procedure sebelum deploy)
- Panduan deploy: `DEPLOYMENT.md`
- Checklist singkat: `deploy/README.md`
- Template konfigurasi: `.env.production.example`
- Script: `deploy/preflight.sh`, `deploy/import-database.sh`,
  `deploy/create-app-user.sql`, `deploy/set-admin-password.sh`,
  `deploy/send-test-mail.sh`, `deploy/diagnose-session.sh`
- Backup/restore: `database/mysql/backup_mysql.sh`,
  `database/mysql/restore_mysql.sh`
- Skema dan data: `database/mysql/*.sql`

> **Penting:** jangan menyerahkan salinan `.env` lokal, `storage/logs`, atau
> dump database lokal. Deploy memakai impor SQL bersih dari `database/mysql/`.

## 3. Kebutuhan server

| Komponen | Kebutuhan |
|---|---|
| PHP | 8.2 atau lebih baru, PHP-FPM |
| Ekstensi | `pdo_mysql`, `mbstring`, `openssl`, `ctype`, `json`, `fileinfo`, `tokenizer`, `xml`, `bcmath`, `curl`, `zip` |
| Database | MySQL 8 / MariaDB 10.4+ |
| Web server | Apache/Nginx, document root ke `public/` |
| Composer | Composer 2 |
| HTTPS | Wajib (Basic Auth mengirim kredensial setiap request) |
| Cron | Backup harian dan rotasi |
| Penyimpanan | `storage/` dan `bootstrap/cache/` dapat ditulis user web server |

## 4. Yang harus diisi tim jaringan

| Variabel | Contoh | Catatan |
|---|---|---|
| `APP_KEY` | dibuat server | `php artisan key:generate`, jangan salin dari lokal |
| `APP_URL` | `https://bumdes.domain.ac.id` | Harus sama dengan domain yang dibuka |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | Jangan pernah `local`/`true` |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | `desa_tirta` / `desa_tirta_app` | Bukan `root` |
| `SESSION_DOMAIN` | `bumdes.domain.ac.id` atau `null` | Harus cocok dengan `APP_URL` |
| `SESSION_SECURE_COOKIE` | `true` setelah HTTPS | `false` hanya untuk uji HTTP |
| `BASIC_AUTH_USER` / `BASIC_AUTH_PASS` | kredensial gate | Minimal 12 karakter, dibagikan ke responden SUS |
| `MAIL_*` | SMTP kampus/provider | Harus diuji dengan `deploy/send-test-mail.sh` |
| `BACKUP_REMOTE_DIR` | disk/NAS terpisah | Kosong = backup hanya di server yang sama |

Setelah mengubah `.env`: `php artisan config:cache`.

> **Ekstensi `zip`:** diperlukan agar ekspor laporan menghasilkan berkas
> `.xlsx` bertabel. Bila ekstensi tidak tersedia, aplikasi otomatis memakai
> CSV sebagai cadangan.

## 5. Urutan deploy

1. Clone repo dan checkout tag `v1.1.4`.
2. `composer install --no-dev --optimize-autoloader`
3. `cp .env.production.example .env`, isi semua nilai, lalu
   `php artisan key:generate`.
4. `bash deploy/preflight.sh` — harus **34 lulus, 0 gagal**.
5. `bash deploy/import-database.sh --with-demo`
6. Buat user MySQL terbatas dari `deploy/create-app-user.sql`.
7. `ADMIN_PASSWORD='...' bash deploy/set-admin-password.sh`
8. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
9. Atur permission `storage/` dan `bootstrap/cache/`.
10. Pasang cron backup dari `deploy/crontab.example`.
11. Uji `bash deploy/send-test-mail.sh email@tujuan`.
12. Jalankan pemeriksaan setelah deploy (bagian 7).

> **Deploy Railway:** `railway.toml` menjalankan
> `php artisan db:perbaiki-kecamatan --force --soft`,
> `php artisan db:perbaiki-notifikasi --force`,
> `php artisan db:perbaiki-collation --force --soft`, dan
> `php artisan db:buat-unit-awal --force --soft` sebagai pre-deploy, lalu
> container baru menerima trafik. Keempat perintah tidak menghapus data. Pada
> database MySQL 8 dengan default `utf8mb4_0900_ai_ci`, ini mencegah error 1267
> saat menyimpan transaksi, meter, atau pembayaran. `db:buat-unit-awal`
> melengkapi BUMDes yang belum memiliki unit usaha dengan satu unit Air Bersih
> aktif, serta membuat 4 kategori pelanggan dan 8 tarif standar pada unit Air
> Bersih yang belum memilikinya.

## 6. Masalah yang diketahui (known issues)

1. **Akun demo memakai password `rahasia123`.** Hanya layak untuk SUS, bukan
   produksi dengan data warga nyata.
2. **Database berisi data dummy** 30 BUMDes. Jangan gunakan untuk data riil
   tanpa proses onboarding yang bersih.
3. **Bug prioritas SUS sudah diperbaiki pada `v1.0.4`–`v1.1.4`.** Revisi
   `v1.1.4` tanggal 14 Desember 2026 juga memperbaiki BUG-01 (pengelola dapat
   mengelola akun Direktur/Pemdes) dan BUG-03 (ekspor transaksi mengikuti
   filter). Revisi 15 Desember 2026 menambahkan unit Air Bersih awal untuk
   BUMDes baru, memperbaiki validasi nama unit usaha, dan mengikat akun yang
   dibuat admin ke BUMDes yang dipilih. Bug non-prioritas dan known issues pada
   bagian ini tetap terbuka; lampirkan daftarnya dalam laporan.
4. **Notifikasi WhatsApp masih simulasi.** Aksi "kirim WhatsApp" membuat
   antrean simulasi, belum terhubung ke gateway nyata.
5. **Basic Auth hanya melindungi halaman dinamis.** Berkas statis di `public/`
   tetap dilayani web server. Tambahkan Basic Auth di Nginx/Apache bila aset
   juga harus tertutup.
6. **Session memakai driver `file`.** Cocok untuk satu server. Bila memakai
   lebih dari satu server/load balancer, gunakan session store bersama.
7. **Pengiriman email nyata belum diuji** karena kredensial SMTP belum ada.
   Driver `log` hanya menulis ke `storage/logs/laravel.log`.
8. **Backup off-site opsional.** Tanpa `BACKUP_REMOTE_DIR`, backup hanya ada
   di server yang sama.
9. **Branch `main` masih prototype lama.** Tim jaringan harus memakai tag
   `v1.1.4`, bukan `main`, sampai branch default diperbarui.
10. **Tidak ada CI/CD.** Deploy masih manual mengikuti `DEPLOYMENT.md`.
11. **Reset kata sandi mandiri memverifikasi username + email terdaftar.**
    Email akun BUMDes dibuat otomatis dan berpola, sehingga untuk produksi
    sebaiknya diganti dengan OTP email/SMTP nyata atau persetujuan Admin
    Platform.
12. **Beberapa tombol masih berupa penanda (belum berfungsi):** Buka Segel
    Meter, Peta Zonasi, Panduan Keamanan, serta Ubah Skema/Histori Tarif pada
    Template Layanan. Tombol yang sudah terhubung: Catat Meteran Manual, Edit
    Data, Jadwal Catat Meter, Rincian Sambungan, Cetak Kuitansi, dan Unduh
    Pedoman SOP.
13. **Admin Platform bersifat baca saja untuk data operasional.** Akun admin
    tidak terikat pada satu BUMDes, sehingga tombol tambah transaksi dan
    pengelolaan akun BUMDes disembunyikan. Daftar Akun menampilkan "Baca saja".
14. **Fork Railway harus disinkronkan lebih dulu.** Deployment memakai branch
    `dev`; bila memakai fork, jalankan **Sync fork** sebelum redeploy agar
    perbaikan terbaru ikut terpasang.

## 7. Kriteria penerimaan setelah deploy

- [ ] `bash deploy/preflight.sh` lulus tanpa kegagalan.
- [ ] `https://domain/login` tanpa kredensial gate → `401`; dengan kredensial
      → `200`.
- [ ] Login `admin.platform1`, `pengelola.bd01`, `direktur.bd01`,
      `pemdes.bd01` berhasil.
- [ ] "Lupa kata sandi?" membuka verifikasi username + email, sandi baru
      tersimpan, dan login memakai sandi baru berhasil.
- [ ] Dashboard, transaksi, jurnal, laba rugi, dan ekspor **Excel (.xlsx)**
      terbuka.
- [ ] Login `pengelola.bd01`, buka **Pengaturan Akun & Peran**, lalu
      tambah/ubah akun Direktur atau Pemdes. Akun dari BUMDes lain harus
      ditolak.
- [ ] Ekspor transaksi setelah memilih periode dan unit hanya memuat baris yang
      sesuai filter, dan keterangan periode/unit tercantum pada berkas.
- [ ] Registrasi BUMDes baru membuat unit Air Bersih aktif; seluruh menu
      pengelola terbuka tanpa 404.
- [ ] Tambah unit usaha dengan nama baru berhasil; nama yang sudah dipakai
      ditolak.
- [ ] Catat meter/tagihan, pembayaran tagihan, dan simpan transaksi berhasil
      tanpa error `Illegal mix of collations`.
- [ ] Daftar unit pada **Data Master** sama dengan halaman **Unit Usaha
      BUMDes**; berpindah unit menampilkan data unit yang sesuai.
- [ ] Filter **Unit Usaha** pada **Audit Log** menampilkan setiap unit yang
      terdaftar dan menyaring log sesuai unit yang dipilih.
- [ ] Tagihan berstatus **Lunas** membuka **Kuitansi** transaksi asli.
- [ ] Tombol **Catat Meteran Manual**, **Edit Data**, **Jadwal Catat Meter**,
      **Rincian Sambungan**, dan **Unduh Pedoman SOP** membuka alur yang sesuai.
- [ ] Pencarian topbar menemukan data pada halaman yang sedang dibuka, dan
      lonceng menampilkan notifikasi tagihan menunggak/koreksi transaksi serta
      dapat menandai sudah dibaca.
- [ ] Registrasi BUMDes baru membuat 3 akun + 32 akun standar.
- [ ] Email kredensial registrasi diterima (termasuk cek folder spam).
- [ ] Akun BUMDes baru tidak melihat data BD01.
- [ ] Tidak ada `419 Page Expired` saat login
      (`bash deploy/diagnose-session.sh`).
- [ ] Backup berjalan dan restore ke database uji berhasil.
- [ ] Tidak ada error baru di `storage/logs/laravel.log`.

## 8. Di luar cakupan serah terima

- UAT K1–K3 (penilaian hanya SUS).
- Migrasi data warga/BUMDes nyata.
- Integrasi gateway WhatsApp nyata.
- Konfigurasi SSO, email domain kampus, atau monitoring eksternal.
- Bug non-prioritas dan known issues yang masih terbuka (bagian 6).
