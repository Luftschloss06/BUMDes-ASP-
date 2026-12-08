# Panduan Deployment — BUMDes Desa Tirta

Dokumen ini menjelaskan cara men-deploy rilis **v1.0.1** ke domain (VPS atau shared hosting/cPanel).

## Ringkasan kebutuhan

| Komponen | Kebutuhan |
|---|---|
| PHP | 8.2 atau lebih baru |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `openssl`, `ctype`, `json`, `fileinfo`, `tokenizer`, `xml`, `bcmath`, `curl` |
| Database | MySQL 8.0.16+ atau MariaDB 10.4+ |
| Web server | Nginx + PHP-FPM (disarankan) atau Apache + `mod_rewrite` |
| Composer | versi 2 |
| Node.js | **tidak diperlukan** — aset CSS/JS sudah statis di `public/` |

> **Penting:** aplikasi memakai skema MySQL resmi dari `database/mysql/*.sql`, **bukan** migration Laravel. Jangan menjalankan `php artisan migrate` pada database ini.

---

## 1. Ambil kode rilis

```bash
cd /var/www
sudo git clone --branch v1.0.1 --depth 1 \
  https://github.com/Luftschloss06/BUMDes-ASP-.git desa-tirta
cd desa-tirta

composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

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
- `02_data_dummy.sql` berisi 4 peran, 30 BUMDes dummy, dan akun demo.
  Untuk demo/SUS, gunakan berkas ini.
- `06_akun_uji_login.sql` hanya untuk demo: menyamakan semua password menjadi
  `rahasia123`. **Jangan jalankan di server produksi nyata.**
- Untuk produksi tanpa data dummy, siapkan seed awal (peran, BUMDes pertama,
  32 akun standar, akun admin) sebelum aplikasi dipakai.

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

```env
APP_NAME="BUMDes Desa Tirta"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.ac.id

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
LOG_LEVEL=warning
```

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

Uji dengan mendaftarkan BUMDes baru. Email berisi ringkasan BUMDes, daftar
username pengelola/direktur/pemdes, dan **password awal** yang diisi admin
platform. Segera ganti password setelah login pertama.

---

## 5. Permission dan symlink storage

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
php artisan storage:link
php artisan view:cache
```

Jangan jalankan `php artisan route:cache`: saat ini ada satu route yang memakai
closure (`/akun`), sehingga route cache akan gagal. Route cache bisa diaktifkan
setelah closure tersebut diubah menjadi controller.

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

---

## 7. User MySQL khusus aplikasi

**Diperlukan untuk domain publik**, meskipun untuk demo lokal boleh memakai
`root`. Prinsip least privilege membatasi dampak jika kredensial aplikasi bocor.

```sql
CREATE USER 'desa_tirta_app'@'localhost' IDENTIFIED BY 'KATA_SANDI_KUAT';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW
  ON desa_tirta.* TO 'desa_tirta_app'@'localhost';
FLUSH PRIVILEGES;
```

Hak tersebut cukup karena:

- aplikasi hanya membaca/menulis data dan memanggil stored procedure;
- tidak ada operasi DDL saat runtime;
- trigger, view, dan procedure memakai `DEFINER=root@localhost`, sehingga
  berjalan dengan hak definer.

**Catatan penting:** jika database dipindah ke server lain atau layanan
managed MySQL, pastikan user `root@localhost` sebagai definer benar-benar ada.
Jika tidak, buat ulang view/procedure/trigger dengan definer yang valid, atau
ubah menjadi `SQL SECURITY INVOKER`, lalu uji ulang login dan transaksi.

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

Uji sekali secara manual dan lakukan **uji restore** ke database percobaan
sebelum mengandalkan backup.

---

## 9. Pemeriksaan setelah deploy

1. `https://domain-anda.ac.id/login` merespons `200`.
2. Login tiap peran: `admin.platform1`, `pengelola.bd01`, `direktur.bd01`,
   `pemdes.bd01` (password demo `rahasia123`).
3. Buka dashboard, transaksi, jurnal, laba-rugi, ekspor CSV.
4. Registrasi BUMDes baru dari akun admin:
   - 3 akun dibuat: `pengelola.bdXX`, `direktur.bdXX`, `pemdes.bdXX`;
   - 32 akun standar disalin;
   - email kredensial terkirim ke alamat kontak BUMDes;
   - ketiga akun bisa login dan **tidak melihat data BD01**.
5. Pastikan `storage/logs/laravel.log` tidak berisi error.
6. Pastikan HTTPS aktif dan cookie session tidak bermasalah.

---

## 10. Batasan rilis demo/SUS

- Semua akun demo memakai password `rahasia123` (sesuai keputusan proyek).
- Database berisi 30 BUMDes dummy dengan data fiktif.
- Registrasi BUMDes baru membuat 3 akun (pengelola, direktur, pemdes) dengan
  password yang sama seperti yang diisi admin platform.
- UAT K1–K3 tidak dijalankan; dasar penilaian hanya SUS.
- Email memerlukan konfigurasi SMTP di server; driver `log` hanya menulis ke log.
