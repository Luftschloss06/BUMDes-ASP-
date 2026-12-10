# Serah Terima Deploy - BUMDes Desa Tirta v1.0.7

Dokumen ini merangkum status pekerjaan programmer dan hal-hal yang harus
dilakukan tim jaringan/server sebelum aplikasi dibuka untuk pengujian SUS.

## 1. Status pekerjaan programmer

| Item | Status | Keterangan |
|---|---|---|
| Fitur Must (F01–F05) | Selesai | Sesuai pesan tag rilis `v1.0.0`; repo tidak memuat dokumen PRD, lampirkan matriks fitur dari laporan |
| Bug prioritas UAT | **Ditunda** | Sesuai keputusan; daftar bug dan persetujuan penundaan harus dilampirkan, bukan dihapus |
| Feature freeze | Selesai | Kode dibekukan di commit rilis dan tag `p15-feature-freeze` sudah menunjuk rilis terbaru (`v1.0.7`) |
| Rilis v1.0 bertag | Selesai | Tag `v1.0.0`-`v1.0.3` sudah di-push; rilis `v1.0.4`-`v1.0.7` perlu di-push |
| Change log | Selesai | `CHANGELOG.md` |

### Yang masih harus dilakukan sebelum serah terima

- [x] Push `dev` dan tag `v1.0.3` ke GitHub.
- [x] Pindahkan tag `p15-feature-freeze` ke commit rilis terbaru (`v1.0.7`).
- [ ] Push commit dan tag `v1.0.4` (perbaikan session login + fitur admin),
      `v1.0.5` (akses direktur BUMDes), `v1.0.6` (akses Pemdes), dan
      `v1.0.7` (perbaikan menu Pemdes).
- [ ] Jadikan rilis sebagai branch default (`main`), atau beri tahu tim
      jaringan untuk memakai tag `v1.0.7`, bukan `main`.
- [ ] Lampirkan daftar bug UAT yang ditunda beserta persetujuannya.
- [ ] Lampirkan matriks F01–F05 (bukti fitur Must selesai).
- [ ] Hapus folder lokal ` KEEP_DAILY=14` (artefak uji backup) bila menyerahkan
      salinan folder, bukan clone git.

## 2. Yang diserahkan

- Repo: `https://github.com/Luftschloss06/BUMDes-ASP-`
- Branch rilis: `dev` (setelah di-push)
- Tag rilis: `v1.0.7`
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
| Ekstensi | `pdo_mysql`, `mbstring`, `openssl`, `ctype`, `json`, `fileinfo`, `tokenizer`, `xml`, `bcmath`, `curl` |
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

## 5. Urutan deploy

1. Clone repo dan checkout tag `v1.0.7`.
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

## 6. Masalah yang diketahui (known issues)

1. **Akun demo memakai password `rahasia123`.** Hanya layak untuk SUS, bukan
   produksi dengan data warga nyata.
2. **Database berisi data dummy** 30 BUMDes. Jangan gunakan untuk data riil
   tanpa proses onboarding yang bersih.
3. **Bug prioritas UAT ditunda.** Daftar bug belum tersimpan di repo; wajib
   dilampirkan dalam laporan dan disetujui penundaannya.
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
   `v1.0.7`, bukan `main`, sampai branch default diperbarui.
10. **Tidak ada CI/CD.** Deploy masih manual mengikuti `DEPLOYMENT.md`.
11. **Reset kata sandi mandiri memverifikasi username + email terdaftar.**
    Email akun BUMDes dibuat otomatis dan berpola, sehingga untuk produksi
    sebaiknya diganti dengan OTP email/SMTP nyata atau persetujuan Admin
    Platform.

## 7. Kriteria penerimaan setelah deploy

- [ ] `bash deploy/preflight.sh` lulus tanpa kegagalan.
- [ ] `https://domain/login` tanpa kredensial gate → `401`; dengan kredensial
      → `200`.
- [ ] Login `admin.platform1`, `pengelola.bd01`, `direktur.bd01`,
      `pemdes.bd01` berhasil.
- [ ] "Lupa kata sandi?" membuka verifikasi username + email, sandi baru
      tersimpan, dan login memakai sandi baru berhasil.
- [ ] Dashboard, transaksi, jurnal, laba rugi, ekspor CSV terbuka.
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
- Perbaikan bug UAT yang sudah disepakati ditunda.
