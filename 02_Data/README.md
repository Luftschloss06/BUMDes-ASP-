# 02_Data

Arsitektur data Desa Tirta App: ERD, kamus data, skrip MySQL, skrip backup dan pemulihan, serta berkas uji migrasi data.

Penanggung jawab: M. Regan Akbar (Database), Kelompok 4.

## Isi folder

| Berkas | Isi |
|---|---|
| `ERD_Konseptual_Desa_Tirta.png` / `.drawio` | ERD konseptual notasi Chen |
| `ERD_Logis_Desa_Tirta.png` / `.drawio` | ERD logis notasi crow's foot: 21 tabel beserta kolom, PK, FK, dan unique key |
| `Kamus_Data_Desa_Tirta.md` | Kamus data 21 tabel, 148 kolom |
| `01_ddl_mysql.sql` | Membuat database `desa_tirta`: 21 tabel, 35 FK (10 di antaranya FK gabungan dengan `bumdes_id`), 30 UNIQUE, 27 CHECK, 22 indeks, dan 2 view dasar |
| `02_data_dummy.sql` | Data dummy fiktif 30 BUMDes, 5.542 baris |
| `03_trigger_keamanan.sql` | 8 trigger: audit log hanya bisa ditambah, transaksi dan jurnal tidak bisa dihapus, nominal transaksi tidak bisa diubah, dan akun pada baris jurnal harus milik BUMDes yang sama |
| `04_query_uji.sql` | Kueri integritas A1–A14 dan kueri laporan B1–B8 |
| `05_view_laporan.sql` | 8 view laporan |
| `06_akun_uji_login.sql` | Menyamakan kata sandi akun dummy menjadi `rahasia123`, khusus demo |
| `07_stored_procedure.sql` | 6 stored procedure untuk transaksi, pembatalan, tagihan, pembayaran, dan status tunggakan. Pencatatan transaksi, pembatalan, dan pembayaran membuat jurnal serta mencatat audit log dalam satu transaksi database |
| `08_uji_stored_procedure.sql` | Skenario uji stored procedure U1–U13 |
| `09_kompatibilitas_view.sql` | 19 view agar aplikasi Laravel membaca skema `desa_tirta` (dibuat Programmer, CR-06) |
| `backup_mysql.sh`, `restore_mysql.sh` | Backup harian dengan checksum dan manifest jumlah baris; pemulihan ke database baru |
| `migrasi/` | Berkas uji migrasi data lama dengan data simulasi (P15) |

## Versi

Skrip SQL dan skrip backup di folder ini berasal dari folder `database/mysql` di branch `dev` (tag v1.1.4, 14 Desember 2026), yaitu versi yang dipakai aplikasi di Railway. Revisi tipe data 15 Desember 2026 (lihat di bawah) baru ada di folder ini dan belum diterapkan di `dev` maupun di Railway.

Perubahan sesudah skema dibekukan pada P14, dibuat Programmer di branch `dev` untuk kebutuhan aplikasi:

- kolom `bumdes.kecamatan` dan `pengguna.notifikasi_dibaca_at`, sehingga jumlah kolom menjadi 148;
- parameter stored procedure diberi collation `utf8mb4_unicode_ci` agar tidak muncul error 1267 di MySQL 8 (Railway);
- view kompatibilitas `09_kompatibilitas_view.sql`;
- skrip backup dan restore membuang karakter CR agar bisa dijalankan dari Git Bash di Windows.

Perbaikan 14 Desember 2026: kolom `meter_number` pada view `master_data` diberi `COLLATE utf8mb4_unicode_ci`. Tanpa perbaikan ini, `mysqldump` di MySQL 8 berhenti dengan error 1271 (Illegal mix of collations) sehingga `backup_mysql.sh` gagal.

Revisi 15 Desember 2026 (tipe data): kolom ID BIGINT menjadi INT UNSIGNED, ID tabel `peran`, `kategori_akun`, `jenis_usaha`, dan `template_layanan` menjadi TINYINT UNSIGNED, dan kolom waktu TIMESTAMP menjadi DATETIME. Variabel dan parameter ID di trigger, stored procedure, dan skrip migrasi ikut disesuaikan. Berkas yang berubah: `01_ddl_mysql.sql`, `03_trigger_keamanan.sql`, `07_stored_procedure.sql`, `11_pemuatan_migrasi.sql`, `Kamus_Data_Desa_Tirta.md`, dan ERD logis. Nama tabel, kolom, relasi, dan hasil uji tidak berubah.

## Cara impor

`01_ddl_mysql.sql` menjalankan `DROP DATABASE IF EXISTS desa_tirta`. Jalankan hanya pada server yang belum berisi data penting.

```bash
mysql -u root -p < 01_ddl_mysql.sql
mysql -u root -p < 02_data_dummy.sql          # lewati untuk produksi
mysql -u root -p < 03_trigger_keamanan.sql
mysql -u root -p < 05_view_laporan.sql
mysql -u root -p < 06_akun_uji_login.sql      # khusus demo
mysql -u root -p < 07_stored_procedure.sql
mysql -u root -p < 09_kompatibilitas_view.sql
```

Di XAMPP (Windows), jalankan berkas yang sama dengan `C:\xampp\mysql\bin\mysql.exe -u root < nama_berkas.sql`.

Urutan ini diperiksa ulang pada MySQL 8.0.46 tanggal 15 Desember 2026. Hasilnya 21 tabel, 148 kolom, 35 FK, 27 CHECK, 29 view, 8 trigger, 6 stored procedure, serta 30 BUMDes, 92 pengguna, dan 960 akun keuangan.

## Pengujian

- `04_query_uji.sql`: seluruh kueri A1–A14 harus kosong. Satu baris saja berarti ada pelanggaran aturan data.
- `08_uji_stored_procedure.sql`: jalankan pada database yang baru diimpor dengan opsi `--force`, karena U7–U13 memang harus ditolak. Skrip ini mengubah data dummy, jadi impor ulang 01 dan 02 sesudahnya.

```bash
mysql -u root -p --force -t desa_tirta < 08_uji_stored_procedure.sql
```

Pada pemeriksaan 15 Desember 2026, U1–U6 berhasil dan U7–U13 ditolak dengan pesan yang sesuai.

## Backup dan pemulihan

```bash
./backup_mysql.sh                                   # hasil: .sql.gz, .sha256, .counts.tsv
./restore_mysql.sh <berkas.sql.gz>                  # memulihkan ke desa_tirta_restore
mysql -u root -p desa_tirta_restore < 04_query_uji.sql
```

Kata sandi database tidak ditulis di skrip. Simpan di berkas opsi MySQL dengan izin 600, lalu arahkan lewat variabel `DEFAULTS_FILE`. Bukti uji pemulihan dan rekonsiliasi migrasi ada di folder `07_Evidence` (berkas berawalan `Database_P15_`).

Backup belum dienkripsi dan belum disalin ke luar server. Keduanya masih tercatat sebagai CR-09.

## Yang tidak boleh diunggah ke repositori

- Berkas backup (`*.sql.gz`, `*.sha256`, `*.counts.tsv`).
- Data nyata mitra, termasuk hasil ekspor dari aplikasi.
- `peta_anonim.csv` dan nilai `SALT` dari proses anonimisasi.
- Berkas `.env` atau berkas opsi MySQL yang berisi kata sandi.
