# Checklist Deploy — BUMDes Desa Tirta

Jalankan dari root proyek di server. Panduan lengkap ada di `DEPLOYMENT.md`.
Ringkasan serah terima dan masalah yang diketahui ada di `HANDOVER.md`.

## 1. Konfigurasi produksi

```bash
cp .env.production.example .env
php artisan key:generate
```

`APP_KEY` dibuat **di server**, bukan disalin dari komputer lokal, dan tidak
pernah di-commit. Jangan mengunggah `.env` lokal ke server.

Isi nilai berikut di `.env`:

- `APP_URL` → domain HTTPS Anda
- `BASIC_AUTH_USER`, `BASIC_AUTH_PASS` → kredensial gate Basic Auth
- `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `MAIL_*` → SMTP yang benar
- `SESSION_DOMAIN` → domain Anda

Jangan biarkan `APP_DEBUG=true`, `APP_ENV=local`, `MAIL_MAILER=log`, atau
Basic Auth kosong di server publik. Preflight akan menolak konfigurasi itu.

## 2. Impor database

```bash
bash deploy/import-database.sh --with-demo
```

Mode `--with-demo` mengimpor 30 BUMDes dummy dan akun demo `rahasia123`.
Mode `--production` tidak mengimpor data dummy dan memerlukan seed awal.

**Jangan** menjalankan `php artisan migrate` pada skema ini.

## 3. User MySQL aplikasi

```bash
mysql -u root -p < deploy/create-app-user.sql
```

Ganti password di berkas tersebut terlebih dahulu, lalu samakan dengan `.env`.

## 4. SMTP

Atur `MAIL_MAILER=smtp` beserta host/port/username/password di `.env`. Lalu
kirim satu email uji:

```bash
bash deploy/send-test-mail.sh alamat-penerima@contoh.com
```

Periksa kotak masuk **dan folder spam** penerima. Jika email masuk, lanjutkan
uji registrasi BUMDes baru; email registrasi berisi kredensial pengelola,
direktur, dan pemdes.

Jika email gagal, registrasi tetap berhasil dan halaman registrasi menampilkan
peringatan. Periksa `storage/logs/laravel.log`. Driver `MAIL_MAILER=log` hanya
menulis email ke log, tidak mengirimkannya.

## 5. Permission dan cache

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 6. Preflight

```bash
bash deploy/preflight.sh
```

Script memeriksa PHP, ekstensi, `.env`, permission, symlink storage, dan
koneksi database.

## 7. Backup harian

Ikuti `deploy/crontab.example`, lalu uji backup dan restore secara manual.

## 8. Keamanan akses dan akun admin

### Basic Auth

Isi `BASIC_AUTH_USER` dan `BASIC_AUTH_PASS` di `.env`. Aplikasi akan meminta
HTTP Basic Auth sebelum halaman apa pun bisa dibuka. Uji dari terminal:

```bash
curl -I https://domain-anda.ac.id/login
# harapan: HTTP/2 401

curl -I -u bumdes:PASSWORD_GATE https://domain-anda.ac.id/login
# harapan: HTTP/2 200
```

Bagikan kredensial gate ini kepada responden SUS. Jangan menaruhnya di git.
Jika password mengandung spasi, `#`, atau `$`, apit nilainya dengan tanda
kutip ganda di `.env`.

### Password admin

Password demo `rahasia123` hanya layak untuk demo/SUS. Setelah import database,
ganti password `admin.platform1` di server:

```bash
# Pilih satu:
ADMIN_PASSWORD='PasswordKuatMinimal12Karakter' bash deploy/set-admin-password.sh
bash deploy/set-admin-password.sh   # membuat password acak dan menampilkannya sekali
```

Script memakai `Hash::make`, sehingga password lama tidak berlaku. Jangan
menyimpan password baru di git atau dokumen yang dibagikan.

Gerbang Basic Auth melindungi halaman dinamis. Berkas statis di `public/`
tetap dilayani langsung oleh web server; jika aset juga harus tertutup,
tambahkan Basic Auth di Nginx/Apache.

## 9. Uji setelah deploy

- [ ] `/login` tanpa kredensial gate → `401`; dengan kredensial → `200`; HTTPS aktif.
- [ ] Login admin, pengelola, direktur, pemdes.
- [ ] Dashboard, transaksi, jurnal, laba-rugi, ekspor CSV terbuka.
- [ ] Registrasi BUMDes baru membuat 3 akun + 32 akun standar.
- [ ] Email kredensial diterima.
- [ ] Akun BUMDes baru tidak melihat data BD01.
- [ ] Tidak ada error baru di `storage/logs/laravel.log`.
- [ ] Backup berjalan dan restore berhasil.

Jika login gagal dengan `419 | Page Expired`, jalankan:

```bash
bash deploy/diagnose-session.sh
```

Penyebab umum: `SESSION_DOMAIN` tidak cocok dengan domain, atau
`SESSION_SECURE_COOKIE=true` padahal situs masih diakses lewat `http://`.
Setelah mengubah `.env`, jalankan `php artisan config:cache`, lalu hapus cookie
domain tersebut di browser.
