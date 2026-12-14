# Migrasi data simulasi (P15)

Berkas di folder ini dipakai untuk menguji rencana migrasi data lama (buku dan spreadsheet pengelola) ke database `desa_tirta`. Izin memakai data nyata mitra belum keluar, jadi semua berkas memakai data simulasi: 40 pelanggan selama Januari–April 2026, total 163 baris, dengan format campuran dan tiga baris cacat yang sengaja dibuat.

Nomor 09–11 di folder ini adalah urutan langkah migrasi. Nomor itu tidak berhubungan dengan `09_kompatibilitas_view.sql` di folder `02_Data`.

## Isi folder

| Berkas | Fungsi |
|---|---|
| `buat_data_lama_simulasi.py` | Membuat berkas `data_lama_simulasi.xlsx` |
| `data_lama_simulasi.xlsx` | Data lama simulasi: 163 baris, format campuran, tiga baris cacat |
| `anonimkan_dan_bersihkan.py` | Anonimisasi dan pembersihan; menghasilkan `stg_pelanggan.csv`, `stg_pemakaian.csv`, `peta_anonim.csv`, dan `laporan_kualitas.txt` |
| `09_data_lama_simulasi.sql` | Data lama simulasi apa adanya dalam tabel `data_lama_mentah` (163 baris) |
| `10_staging_siap_muat.sql` | Database staging `desa_tirta_migrasi` berisi hasil anonimisasi dan pembersihan (160 baris valid, 3 ditolak) |
| `11_pemuatan_migrasi.sql` | Persiapan kategori dan tarif, prosedur `sp_migrasi_muat`, dan kueri rekonsiliasi |

## Urutan kerja

1. Buat data simulasi dengan `buat_data_lama_simulasi.py`.
2. Isi variabel lingkungan `SALT`, lalu jalankan `anonimkan_dan_bersihkan.py`. Skrip berhenti kalau `SALT` kosong, jadi salt tidak pernah tertulis di skrip. Baca `laporan_kualitas.txt` untuk melihat baris yang ditolak.
3. Muat `10_staging_siap_muat.sql` ke MySQL. Database utama belum tersentuh pada tahap ini. `09_data_lama_simulasi.sql` berisi data mentah apa adanya (tabel `data_lama_mentah`) bila ingin melihat baris sumber di MySQL.
4. Backup database tujuan dengan `../backup_mysql.sh` sebagai titik kembali.
5. Jalankan `11_pemuatan_migrasi.sql` pada database tujuan. Uji P15 memakai `desa_tirta_restore`, bukan database utama. Sesuaikan nilai `@unit` dan `@pencatat` dengan database tujuan.
6. Periksa hasil rekonsiliasi di akhir `11_pemuatan_migrasi.sql`, lalu jalankan `../04_query_uji.sql`.
7. Backup lagi sesudah migrasi. `peta_anonim.csv` disimpan terpisah dan tidak diunggah ke repositori.

## Hasil uji P15

| Pemeriksaan | Hasil |
|---|---|
| Baris sumber | 163; 160 valid, 3 ditolak |
| Pelanggan termuat | 40 dari 41 pelanggan di staging; satu pelanggan tanpa kategori tidak dimuat |
| Pemakaian termuat | 160 (132 lunas, 28 belum dibayar), 0 gagal |
| Total rupiah | Rp8.973.000 di sumber dan Rp8.973.000 di tujuan; selisih Rp0 |
| Kueri uji A1–A14 | Seluruhnya kosong |

Tangkapan layar rekonsiliasi: `07_Evidence/Database_P15_Rekonsiliasi_Migrasi.png`.

## Tidak diunggah

- `peta_anonim.csv`, karena berkas ini bisa membuka kembali kode asli pelanggan.
- Nilai `SALT`.
- `stg_pelanggan.csv`, `stg_pemakaian.csv`, dan `laporan_kualitas.txt`, karena bisa dibuat ulang dari skrip.
