# Database Resmi — Skema MySQL `desa_tirta`

Folder ini berisi dump database resmi proyek (hasil kerja tim Database/ERD).
Aplikasi Laravel kini memakai skema ini sebagai **sumber kebenaran tunggal**,
bukan lagi `database/database.sqlite`.

## Isi

| Berkas | Keterangan |
|---|---|
| `01_ddl_mysql.sql` | DDL 21 tabel + view dasar (MySQL 8.0.16+) |
| `02_data_dummy.sql` | Data dummy 30 BUMDes (fiktif, konsisten) |
| `03_trigger_keamanan.sql` | 8 trigger audit/keamanan |
| `04_query_uji.sql` | Query uji manual |
| `05_view_laporan.sql` | 8 view laporan |
| `06_akun_uji_login.sql` | Menyamakan password akun dummy menjadi `rahasia123` |
| `07_stored_procedure.sql` | 6 stored procedure transaksi |
| `08_uji_stored_procedure.sql` | Uji stored procedure |
| `09_kompatibilitas_view.sql` | View kompatibilitas yang dibaca aplikasi Laravel (wajib) |
| `backup_mysql.sh` / `restore_mysql.sh` | Skrip backup/restore |

## Impor ke MySQL/MariaDB

> **Peringatan:** `01_ddl_mysql.sql` menjalankan `DROP DATABASE IF EXISTS desa_tirta;`.
> Jalankan hanya pada database baru/kosong.

```bash
mysql -u root < 01_ddl_mysql.sql
mysql -u root < 02_data_dummy.sql
mysql -u root < 03_trigger_keamanan.sql
mysql -u root < 05_view_laporan.sql
mysql -u root < 06_akun_uji_login.sql
mysql -u root < 07_stored_procedure.sql
mysql -u root < 09_kompatibilitas_view.sql
```

`09_kompatibilitas_view.sql` **wajib** diimpor karena aplikasi membaca view
kompatibilitas (`transaksi_keuangans`, `unit_usahas`, `bumdes_profiles`, dan
sebagainya). `06_akun_uji_login.sql` hanya untuk demo/SUS karena menyamakan
semua password menjadi `rahasia123`.

Untuk deploy dari root proyek, urutan yang sama dapat dijalankan otomatis:

```bash
bash deploy/import-database.sh --with-demo   # demo/SUS
bash deploy/import-database.sh --production  # tanpa data dummy
```

Urutan impor ini sudah diuji pada database kosong: menghasilkan 30 BUMDes,
92 pengguna, 960 akun, 29 view, 6 procedure, dan 8 trigger.

Atau di Windows (XAMPP):

```powershell
cmd /c '"C:\xampp\mysql\bin\mysql.exe" -u root < "database\mysql\01_ddl_mysql.sql"'
# ulangi untuk berkas berikutnya
```

## Konfigurasi `.env`

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=desa_tirta
DB_USERNAME=root
DB_PASSWORD=
```

Session, cache, dan queue memakai driver `file`/`sync` agar tidak bergantung
pada tabel infrastruktur Laravel di dalam database resmi.

## Akun uji

Semua akun dummy memakai password `rahasia123` setelah `06_akun_uji_login.sql`.

Contoh:

| Username | Peran | BUMDes |
|---|---|---|
| `admin.platform1` | Admin Platform | — |
| `pengelola.bd01` | Pengelola | BD01 |
| `direktur.bd01` | Direktur | BD01 |
| `pemdes.bd01` | Pemerintah Desa | BD01 |

Ganti `bd01` menjadi `bd02` … `bd30` untuk BUMDes lain.
