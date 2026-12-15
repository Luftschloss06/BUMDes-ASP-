# Panduan Deployment — BUMDes Desa Tirta

Dokumen ini menjelaskan cara men-deploy rilis **v1.1.4** ke domain (VPS, shared hosting/cPanel, atau Railway).
Ringkasan serah terima dan daftar masalah yang diketahui ada di
[HANDOVER.md](HANDOVER.md). Catatan perubahan ada di
[CHANGELOG.md](CHANGELOG.md).

## Ringkasan kebutuhan

| Komponen | Kebutuhan |
|---|---|
| PHP | 8.2 atau lebih baru |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `openssl`, `ctype`, `json`, `fileinfo`, `tokenizer`, `xml`, `bcmath`, `curl`, `zip` |
| Database | MySQL 8.0.16+ atau MariaDB 10.4+ |
| Web server | Nginx + PHP-FPM (disarankan), Apache + `mod_rewrite`, atau Railway |
| Composer | versi 2 |
| Node.js | **tidak diperlukan** — aset CSS/JS sudah statis di `public/` |

> **Ekstensi `zip`:** diperlukan agar ekspor laporan menghasilkan berkas
> `.xlsx` bertabel. Bila tidak tersedia, aplikasi otomatis memakai CSV.

> **Penting:** aplikasi memakai skema MySQL resmi dari `database/mysql/*.sql`, **bukan** migration Laravel. Jangan menjalankan `php artisan migrate` pada database ini.

---

## 1. Ambil kode rilis

```bash
cd /var/www
sudo git clone --branch v1.1.4 --depth 1 \
  https://github.com/Luftschloss06/BUMDes-ASP-.git desa-tirta
cd desa-tirta

composer install --no-dev --optimize-autoloader
cp .env.production.example .env
php artisan key:generate
```

Contoh konfigurasi produksi lengkap tersedia di `.env.production.example`.
Script bantu deploy ada di folder `deploy/`.

---

## 2. Siapkan database

> **Peringatan:** `01_ddl_mysql.sql` berisi `DROP DATABASE IF EXISTS desa_tirta;`.
> Jalankan hanya pada database baru/kosong. Jangan pernah pada database yang sudah berisi data.

Urutan impor yang benar:

```bash
cd database/mysql

mysql -u root -p --default-character-set=utf8mb4 < 01_ddl_mysql.sql
mysql -u root -p --default-character-set=utf8mb4 < 02_data_dummy.sql
mysql -u root -p --default-character-set=utf8mb4 < 03_trigger_keamanan.sql
mysql -u root -p --default-character-set=utf8mb4 < 05_view_laporan.sql
mysql -u root -p --default-character-set=utf8mb4 < 06_akun_uji_login.sql   # hanya demo/SUS
mysql -u root -p --default-character-set=utf8mb4 < 07_stored_procedure.sql
mysql -u root -p --default-character-set=utf8mb4 < 09_kompatibilitas_view.sql
```

- `09_kompatibilitas_view.sql` **wajib** — aplikasi membaca view seperti
  `transaksi_keuangans`, `unit_usahas`, `bumdes_profiles`, dan `audit_logs`.
- `07_stored_procedure.sql` sudah memakai `CHARACTER SET utf8mb4 COLLATE
  utf8mb4_unicode_ci` eksplisit, sehingga aman pada MySQL 8 yang default
  databasenya `utf8mb4_0900_ai_ci`.
- `02_data_dummy.sql` berisi 4 peran, 30 BUMDes dummy, dan akun demo.
  Untuk demo/SUS, gunakan berkas ini.
- `06_akun_uji_login.sql` hanya untuk demo: menyamakan semua password menjadi
  `rahasia123`. **Jangan jalankan di server produksi nyata.**
- Untuk produksi tanpa data dummy, siapkan seed awal (peran, BUMDes pertama,
  32 akun standar, akun admin) sebelum aplikasi dipakai.

### Script impor otomatis

Sebagai alternatif perintah manual di atas:

```bash
bash deploy/import-database.sh --with-demo     # demo/SUS: 30 BUMDes + akun rahasia123
bash deploy/import-database.sh --production    # tanpa data dummy
```

Script tetap meminta konfirmasi karena `01_ddl_mysql.sql` menghapus database.
Setelah impor, script menampilkan jumlah BUMDes, view, procedure, dan trigger.

### Shared hosting / cPanel

Nama database biasanya berprefix, misalnya `cpuser_desa_tirta`. Ganti nama
database di seluruh berkas SQL dan hapus baris `DROP DATABASE`:

```bash
sed -i 's/desa_tirta/cpuser_desa_tirta/g' database/mysql/*.sql
sed -i '/DROP DATABASE IF EXISTS/d' database/mysql/01_ddl_mysql.sql
```

Impor lewat phpMyAdmin (ia mendukung `DELIMITER` untuk trigger/procedure) atau
lewat terminal hosting.

---

## 3. Konfigurasi `.env`

Gunakan `.env.production.example` sebagai titik awal, lalu sesuaikan nilainya:

```env
APP_NAME="BUMDes Desa Tirta"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.ac.id
APP_TIMEZONE=Asia/Jakarta

# Gerbang HTTP Basic Auth (wajib untuk domain publik/SUS)
BASIC_AUTH_USER=bumdes
BASIC_AUTH_PASS=GANTI_DENGAN_PASSWORD_BASIC_AUTH

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=desa_tirta
DB_USERNAME=desa_tirta_app
DB_PASSWORD=KATA_SANDI_KUAT

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=domain-anda.ac.id

CACHE_STORE=file
QUEUE_CONNECTION=sync
LOG_CHANNEL=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14
```

`APP_TIMEZONE=Asia/Jakarta` membuat tanggal transaksi dan laporan mengikuti
waktu Indonesia. `LOG_CHANNEL=daily` mencegah `laravel.log` membesar tanpa
batas.

`BASIC_AUTH_USER` dan `BASIC_AUTH_PASS` mengaktifkan gerbang HTTP Basic Auth
pada seluruh halaman dinamis. Bagikan kredensial gate ini kepada responden SUS.
Jika keduanya kosong, gerbang nonaktif; `preflight.sh` akan menolak konfigurasi
produksi yang belum mengisi Basic Auth. Jika password mengandung spasi, `#`,
atau `$`, apit nilainya dengan tanda kutip ganda di `.env`.

`SESSION_DRIVER=file` dan `CACHE_STORE=file` wajib, karena skema resmi tidak
memiliki tabel `sessions`/`cache` milik Laravel.

Setelah mengubah `.env`:

```bash
php artisan config:clear
php artisan config:cache
```

---

## 4. Pengaturan email (pengiriman kredensial registrasi)

Saat ini `.env.example` memakai `MAIL_MAILER=log`. Dengan driver ini email
**tidak benar-benar terkirim**; isinya hanya ditulis ke `storage/logs/laravel.log`.
Untuk pengiriman sungguhan, gunakan SMTP.

Contoh Gmail (gunakan **App Password**, bukan password akun biasa):

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_SCHEME=smtp
MAIL_USERNAME=alamat@gmail.com
MAIL_PASSWORD=app-password-16-digit
MAIL_FROM_ADDRESS=alamat@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

Untuk port 465 (SSL), gunakan `MAIL_SCHEME=smtps` dan `MAIL_PORT=465`.
Alternatif yang disarankan untuk produksi: SMTP hosting, Brevo, Mailgun,
Postmark, atau Resend.

Setelah mengubah konfigurasi:

```bash
php artisan config:clear
php artisan config:cache
```

Kirim satu email uji lebih dahulu:

```bash
bash deploy/send-test-mail.sh alamat-penerima@contoh.com
```

Periksa kotak masuk dan folder spam. Setelah itu uji dengan mendaftarkan
BUMDes baru. Email registrasi berisi ringkasan BUMDes, daftar username
pengelola/direktur/pemdes, dan **password awal** yang diisi admin platform.
Segera ganti password setelah login pertama.

---

## 5. Permission dan symlink storage

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ketiga perintah cache di atas sudah diuji dan berhasil pada rilis ini.

Setelah permission dan cache siap, jalankan pemeriksaan otomatis:

```bash
bash deploy/preflight.sh
```

Script memeriksa versi PHP, ekstensi, isi `.env`, permission direktori,
symlink `public/storage`, dan koneksi database.

---

## 6. Konfigurasi web server

### Nginx

```nginx
server {
    listen 80;
    server_name domain-anda.ac.id;
    root /var/www/desa-tirta/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\.(?!well-known).* { deny all; }
    client_max_body_size 10M;
}
```

```bash
sudo ln -s /etc/nginx/sites-available/desa-tirta /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d domain-anda.ac.id
```

### Apache

Arahkan `DocumentRoot` ke `/var/www/desa-tirta/public`, aktifkan
`mod_rewrite`, dan set `AllowOverride All`. Berkas `public/.htaccess` sudah
tersedia.

### Railway (deployment demo/SUS)

Deployment demo yang sudah diterapkan: **https://desatirta.up.railway.app**

1. Hubungkan service Railway ke repository ini dan pilih branch **`dev`**
   (bukan `main`).
2. Tambahkan database MySQL dari Railway, lalu isi environment variable:
   `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY`,
   `DB_*` dari layanan MySQL, `SESSION_DRIVER=file`, `CACHE_STORE=file`,
   `QUEUE_CONNECTION=sync`, dan `LOG_CHANNEL=daily`.
3. `railway.toml` menjalankan empat perintah sebelum container menerima trafik:
   `php artisan db:perbaiki-kecamatan --force --soft`,
   `php artisan db:perbaiki-notifikasi --force`,
   `php artisan db:perbaiki-collation --force --soft`, dan
   `php artisan db:buat-unit-awal --force --soft`. Keempatnya tidak
   menghapus data; `db:buat-unit-awal` menambahkan unit Air Bersih untuk
   BUMDes yang belum memiliki unit usaha, serta melengkapi kategori pelanggan
   dan tarif standar pada unit Air Bersih yang belum memilikinya.
4. Pastikan image PHP menyediakan ekstensi `zip` agar ekspor laporan menjadi
   `.xlsx`.
5. Bila memakai **fork**, jalankan **Sync fork** pada branch `dev` lebih dulu,
   lalu redeploy.
6. Setelah deploy, cek log pre-deploy dan login dengan empat akun demo.

---

## 7. User MySQL khusus aplikasi

**Diperlukan untuk domain publik**, meskipun untuk demo lokal boleh memakai
`root`. Prinsip least privilege membatasi dampak jika kredensial aplikasi bocor.

Cara cepat (ganti password di berkas terlebih dahulu):

```bash
mysql -u root -p < deploy/create-app-user.sql
```

Isi SQL-nya setara dengan:

```sql
CREATE USER 'desa_tirta_app'@'localhost' IDENTIFIED BY 'KATA_SANDI_KUAT';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW
  ON desa_tirta.* TO 'desa_tirta_app'@'localhost';
FLUSH PRIVILEGES;
```

Hak terbatas ini sudah diuji: login, dashboard, transaksi, jurnal, laba-rugi,
laporan rinci, daftar akun, dan audit log berjalan normal.

Hak tersebut cukup karena:

- aplikasi hanya membaca/menulis data dan memanggil stored procedure;
- tidak ada operasi DDL saat runtime;
- trigger, view, dan procedure memakai `DEFINER=root@localhost`, sehingga
  berjalan dengan hak definer.

**Catatan penting:** jika database dipindah ke server lain atau layanan
managed MySQL, pastikan user `root@localhost` sebagai definer benar-benar ada.
Jika tidak, buat ulang view/procedure/trigger dengan definer yang valid, atau
ubah menjadi `SQL SECURITY INVOKER`, lalu uji ulang login dan transaksi.

**Catatan collation:** pemulihan otomatis error 1267 dan perintah
`db:perbaiki-collation`/`db:perbaiki-kecamatan`/`db:perbaiki-notifikasi`
membutuhkan hak `CREATE ROUTINE`, `ALTER ROUTINE`, `CREATE VIEW`, dan
`ALTER TABLE`. User aplikasi terbatas di atas tidak memiliki hak tersebut;
jalankan perbaikan sekali sebagai admin database saat deploy pertama atau
setelah pindah server.

Jika aplikasi dan database berada di host berbeda, sesuaikan host user
(misalnya `'desa_tirta_app'@'10.0.0.%'`) dan konfigurasi firewall.

---

## 8. Backup harian (cron)

Skrip sudah tersedia di `database/mysql/backup_mysql.sh`.

```bash
sudo chmod +x /var/www/desa-tirta/database/mysql/backup_mysql.sh
sudo mkdir -p /var/backups/desa_tirta
```

Buat berkas kredensial backup (jangan taruh password di crontab):

```bash
sudo install -m 600 /dev/null /root/.desa_tirta.cnf
sudo tee /root/.desa_tirta.cnf >/dev/null <<'EOF'
[client]
user=backup_user
password=KATA_SANDI_BACKUP
EOF
```

Buat user backup dengan hak baca:

```sql
CREATE USER 'backup_user'@'localhost' IDENTIFIED BY 'KATA_SANDI_BACKUP';
GRANT SELECT, LOCK TABLES, SHOW VIEW, TRIGGER, EVENT, PROCESS
  ON *.* TO 'backup_user'@'localhost';
FLUSH PRIVILEGES;
```

Tambahkan ke crontab (`sudo crontab -e`):

```cron
0 1 * * * cd /var/www/desa-tirta && DB_NAME=desa_tirta DEFAULTS_FILE=/root/.desa_tirta.cnf /var/www/desa-tirta/database/mysql/backup_mysql.sh >> /var/log/desa_tirta_backup.log 2>&1
```

Uji sekali secara manual, lalu lakukan **uji restore** ke database percobaan:

```bash
sudo chmod +x /var/www/desa-tirta/database/mysql/restore_mysql.sh
DB_NAME=desa_tirta DEFAULTS_FILE=/root/.desa_tirta.cnf \
  /var/www/desa-tirta/database/mysql/restore_mysql.sh \
  /var/backups/desa_tirta/daily/desa_tirta_<tanggal>.sql.gz
```

Restore default menuju database `desa_tirta_restore`, bukan produksi. Script
memeriksa checksum, membandingkan jumlah baris dengan manifest, dan menghitung
view/procedure/trigger. Jalur backup + restore ini sudah diuji pada rilis ini:
seluruh 21 tabel, 29 view, 6 procedure, dan 8 trigger pulih dengan jumlah baris
identik.

---

## 9. Pemeriksaan setelah deploy

1. `https://domain-anda.ac.id/login` tanpa kredensial Basic Auth merespons
   `401`; dengan kredensial gate merespons `200`.
2. Login tiap peran: `admin.platform1`, `pengelola.bd01`, `direktur.bd01`,
   `pemdes.bd01` (password demo `rahasia123`).
3. Buka dashboard, transaksi, jurnal, laba-rugi, dan ekspor **Excel
   (`.xlsx`)**.
   - Login `pengelola.bd01`, buka **Pengaturan Akun & Peran**, lalu tambah/ubah
     akun Direktur atau Pemdes. Akun dari BUMDes lain harus ditolak.
   - Ekspor transaksi setelah memilih periode dan unit hanya memuat baris yang
     sesuai filter, dan keterangan periode/unit tercantum pada berkas.
   - Registrasi BUMDes baru membuat unit Air Bersih aktif dan seluruh menu
     pengelola terbuka.
   - Tambah unit usaha dengan nama baru berhasil; nama yang sudah dipakai
     ditolak.
4. Registrasi BUMDes baru dari akun admin:
   - 3 akun dibuat: `pengelola.bdXX`, `direktur.bdXX`, `pemdes.bdXX`;
   - 32 akun standar disalin;
   - email kredensial terkirim ke alamat kontak BUMDes;
   - ketiga akun bisa login dan **tidak melihat data BD01**.
5. Catat meter/tagihan, pembayaran tagihan, dan simpan transaksi berhasil tanpa
   error `Illegal mix of collations`.
6. Daftar unit pada **Data Master** sama dengan halaman **Unit Usaha BUMDes**;
   berpindah unit menampilkan pelanggan/produk/layanan unit tersebut.
7. Tagihan berstatus **Lunas** membuka **Kuitansi** transaksi asli.
8. Tombol **Catat Meteran Manual**, **Edit Data**, **Jadwal Catat Meter**,
   **Rincian Sambungan**, dan **Unduh Pedoman SOP** membuka alur yang sesuai.
9. Pencarian topbar menemukan data pada halaman yang dibuka, dan lonceng
   menampilkan notifikasi nyata dengan status baca.
10. Pastikan `storage/logs/laravel.log` tidak berisi error.
11. Pastikan HTTPS aktif dan cookie session tidak bermasalah.

### Jika muncul `419 | Page Expired`

`419` berarti token CSRF di form tidak cocok dengan sesi di server. Biasanya
cookie sesi tidak terkirim balik oleh browser.

Sejak `v1.0.4`, halaman dinamis dikirim dengan `Cache-Control: no-store` dan
token CSRF kedaluwarsa diarahkan ke halaman login baru dengan pesan
"Sesi Anda berakhir". Jika masih muncul halaman 419 mentah, berarti server
belum memakai rilis tersebut atau ada masalah cookie di bawah ini.

Jalankan diagnosa di server:

```bash
bash deploy/diagnose-session.sh
```

Penyebab yang paling sering:

| Penyebab | Gejala | Perbaikan |
|---|---|---|
| `SESSION_DOMAIN` tidak sama dengan domain yang dibuka | Cookie sesi tidak dikirim | Samakan dengan host `APP_URL`, atau `SESSION_DOMAIN=null` |
| `SESSION_SECURE_COOKIE=true` tetapi situs dibuka lewat `http://` | Browser membuang cookie, kecuali di `localhost` | Aktifkan HTTPS, atau set `false` selama uji HTTP |
| `.env` diubah tetapi config cache belum dibangun ulang | Nilai lama masih dipakai | `php artisan config:cache` |
| `storage/framework/sessions` tidak dapat ditulis | Sesi tidak tersimpan | Perbaiki permission ke user web server |
| Cookie lama domain sebelumnya masih tersimpan | Token lama terkirim | Hapus cookie domain di browser, muat ulang login |
| Beberapa server/proxy tanpa session bersama | GET dan POST ke server berbeda | Gunakan satu server atau session store bersama |

`preflight.sh` sekarang ikut memeriksa kecocokan `SESSION_DOMAIN` dengan
`APP_URL`, kesesuaian `SESSION_SECURE_COOKIE` dengan skema URL, dan izin tulis
direktori sesi.

### Jika muncul `Illegal mix of collations`

Pesan seperti berikut saat menyimpan transaksi berarti collation parameter
stored procedure tidak sama dengan collation kolom tabel:

```text
Illegal mix of collations (utf8mb4_unicode_ci,IMPLICIT) and
(utf8mb4_0900_ai_ci,IMPLICIT) for operation '='
```

Penyebabnya: parameter dan variabel lokal stored procedure mewarisi collation
**default database** saat procedure dibuat. MySQL 8 (misalnya layanan Railway)
memakai default `utf8mb4_0900_ai_ci`, sedangkan tabel aplikasi memakai
`utf8mb4_unicode_ci`. `SET NAMES` saja tidak mengubah collation parameter yang
sudah tersimpan.

Perbaiki tanpa menghapus data:

```bash
php artisan db:perbaiki-collation --force
```

Perintah ini membuat ulang seluruh stored procedure dari
`database/mysql/07_stored_procedure.sql` dengan `CHARACTER SET utf8mb4 COLLATE
utf8mb4_unicode_ci` eksplisit. Untuk deployment Railway, `railway.toml` juga
menjalankannya otomatis sebagai `preDeployCommand` pada setiap deploy.

Sejak rilis ini, aplikasi juga memulihkan diri sendiri: bila penyimpanan
transaksi, meter, atau pembayaran gagal dengan error 1267, aplikasi membangun
ulang view kompatibilitas dan stored procedure secara otomatis lalu mengulang
penyimpanan satu kali. Jadi pengguna tidak perlu menjalankan perintah manual
selama user database berhak membuat view/procedure.

Alternatif tanpa akses shell aplikasi:

```bash
mysql -h HOST -P PORT -u USER -p NAMA_DATABASE < database/mysql/07_stored_procedure.sql
```

Setelah itu, cek bahwa parameter procedure sudah `utf8mb4_unicode_ci`:

```sql
SELECT SPECIFIC_NAME, PARAMETER_NAME, COLLATION_NAME
FROM information_schema.PARAMETERS
WHERE SPECIFIC_SCHEMA = DATABASE()
  AND PARAMETER_MODE = 'IN'
  AND CHARACTER_SET_NAME IS NOT NULL;
```

### Jika kolom kecamatan tidak bisa diisi

Pada database yang dibuat sebelum kolom `kecamatan` ditambahkan, field
**Kecamatan** di halaman Profil BUMDes tampil kosong dan tidak bisa diubah.
Penyebabnya, tabel `bumdes` belum memiliki kolom `kecamatan`, sehingga isian
kecamatan pada registrasi BUMDes tidak tersimpan.

Perbaiki tanpa menghapus data:

```bash
php artisan db:perbaiki-kecamatan --force
```

Perintah ini menambahkan kolom `bumdes.kecamatan` bila belum ada, lalu
menyegarkan view `bumdes_profiles`. Untuk instalasi baru, kolom tersebut sudah
ada di `database/mysql/01_ddl_mysql.sql`. Pada deployment Railway, perintah ini
juga dijalankan otomatis lewat `railway.toml` sebelum deploy.

### Jika BUMDes baru belum memiliki unit usaha

BUMDes hasil registrasi sebelum pembaruan ini belum memiliki unit usaha,
sehingga halaman pengelola yang membutuhkan unit Air Bersih menampilkan 404.
Registrasi baru sudah otomatis membuat satu unit Air Bersih aktif beserta 4
kategori pelanggan dan 8 tarif standar. Untuk BUMDes lama, jalankan:

```bash
php artisan db:buat-unit-awal --force
```

Perintah ini menambahkan unit pada BUMDes yang belum memiliki unit dan
melengkapi kategori pelanggan serta tarif standar pada unit Air Bersih yang
belum memilikinya. Perintah aman dijalankan berulang. Pada deployment Railway,
perintah ini berjalan otomatis lewat `railway.toml` sebelum container menerima
trafik.

---

## 10. Batasan rilis demo/SUS

- Semua akun demo memakai password `rahasia123` (sesuai keputusan proyek).
- Database berisi 30 BUMDes dummy dengan data fiktif.
- Registrasi BUMDes baru membuat 3 akun (pengelola, direktur, pemdes) dengan
  password yang sama seperti yang diisi admin platform.
- UAT K1–K3 tidak dijalankan; dasar penilaian hanya SUS.
- Email memerlukan konfigurasi SMTP di server; driver `log` hanya menulis ke log.
- Deployment demo/SUS Railway: `https://desatirta.up.railway.app` (branch `dev`).

---

## 11. Keamanan tambahan yang sudah aktif

- **HTTP Basic Auth**: seluruh halaman dinamis dilindungi gerbang Basic Auth
  bila `BASIC_AUTH_USER` dan `BASIC_AUTH_PASS` diisi. Tanpa kredensial benar,
  aplikasi merespons `401`. Kredensial gate dibagikan kepada responden SUS.
- **Rate limit login**: `POST /login` dibatasi `5` percobaan per menit per
  kombinasi **username + IP**. Percobaan ke-6 dan seterusnya menerima HTTP
  `429`. Kunci per username membuat beberapa responden di jaringan/NAT yang
  sama tidak saling mengunci.
- **Timezone**: `APP_TIMEZONE` dapat diatur lewat `.env`; produksi disarankan
  `Asia/Jakarta`.
- **Log harian**: `LOG_CHANNEL=daily` membatasi umur berkas log produksi.
- **User MySQL terbatas**: aplikasi tidak lagi memerlukan `root` saat runtime.

Untuk domain yang benar-benar publik, tetap amankan akun `admin.platform1`
(ganti password atau batasi akses), karena password demo `rahasia123` hanya
layak untuk demo/SUS. Setelah import database di server:

```bash
ADMIN_PASSWORD='PasswordKuatMinimal12Karakter' bash deploy/set-admin-password.sh
```

Script mengubah `password_hash` memakai `Hash::make`; password demo tidak lagi
berlaku. Gerbang Basic Auth melindungi halaman dinamis, tetapi bukan berkas
statis yang dilayani langsung oleh web server. Jika aset juga harus tertutup,
tambahkan Basic Auth di Nginx/Apache. Untuk Apache CGI/FastCGI yang tidak
meneruskan header `Authorization`, aktifkan `CGIPassAuth On`.
