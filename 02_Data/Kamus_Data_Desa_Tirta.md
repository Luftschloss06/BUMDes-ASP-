# Kamus Data Desa Tirta App

Kamus data skema MySQL `desa_tirta`: 21 tabel, 148 kolom. Isinya mengikuti `01_ddl_mysql.sql` di folder ini, revisi 15 Desember 2026.

Keterangan kolom:

- **Null**: `Ya` berarti kolom boleh kosong, `Tidak` berarti wajib diisi.
- **Kunci**: `PRI` = primary key, `UNI` = unique key satu kolom, `MUL` = kolom berindeks yang dipakai foreign key atau unique key gabungan.
- Kolom `bumdes_id` adalah penanda BUMDes pemilik data (tenant). Foreign key gabungan `(bumdes_id, …)` mencegah data satu BUMDes merujuk data BUMDes lain.

Dua kolom ditambahkan Programmer setelah skema dibekukan pada P14, untuk kebutuhan aplikasi: `bumdes.kecamatan` (12 Desember 2026) dan `pengguna.notifikasi_dibaca_at` (13 Desember 2026).

Revisi 15 Desember 2026 hanya mengubah tipe data. Kolom ID yang sebelumnya BIGINT menjadi INT UNSIGNED (0 sampai 4.294.967.295), kecuali ID empat tabel master kecil (`peran`, `kategori_akun`, `jenis_usaha`, `template_layanan`) yang menjadi TINYINT UNSIGNED (0 sampai 255). Kolom waktu yang sebelumnya TIMESTAMP menjadi DATETIME, karena TIMESTAMP hanya bisa menyimpan waktu sampai 19 Januari 2038. Nama tabel, kolom, dan relasi tidak berubah.

## Daftar tabel

| Kelompok | Tabel | Jumlah kolom |
|---|---|---|
| Data inti: platform, akses, dan usaha | [`bumdes`](#bumdes) | 11 |
|  | [`peran`](#peran) | 4 |
|  | [`pengguna`](#pengguna) | 10 |
|  | [`jenis_usaha`](#jenis_usaha) | 3 |
|  | [`unit_usaha`](#unit_usaha) | 7 |
|  | [`kategori_pelanggan`](#kategori_pelanggan) | 4 |
|  | [`pelanggan`](#pelanggan) | 10 |
|  | [`produk_layanan`](#produk_layanan) | 9 |
| Keuangan dan audit | [`kategori_akun`](#kategori_akun) | 3 |
|  | [`akun`](#akun) | 7 |
|  | [`transaksi`](#transaksi) | 16 |
|  | [`jurnal`](#jurnal) | 9 |
|  | [`jurnal_detail`](#jurnal_detail) | 5 |
|  | [`audit_log`](#audit_log) | 11 |
| Layanan air bersih (template berlangganan) | [`template_layanan`](#template_layanan) | 5 |
|  | [`unit_template`](#unit_template) | 4 |
|  | [`tarif`](#tarif) | 5 |
|  | [`periode_tagihan`](#periode_tagihan) | 5 |
|  | [`pemakaian`](#pemakaian) | 6 |
|  | [`tagihan`](#tagihan) | 7 |
|  | [`pembayaran`](#pembayaran) | 7 |

## Data inti: platform, akses, dan usaha

### bumdes

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `bumdes_id` | INT UNSIGNED | Tidak | PRI | Nomor unik BUMDes |
| `kode_bumdes` | VARCHAR(10) | Tidak | UNI | Kode singkat BUMDes, dipakai sebagai awalan nomor dokumen |
| `nama_bumdes` | VARCHAR(120) | Tidak | MUL | Nama resmi BUMDes |
| `desa` | VARCHAR(80) | Tidak |  | Nama desa |
| `kecamatan` | VARCHAR(100) | Ya |  | Nama kecamatan lokasi BUMDes |
| `kabupaten` | VARCHAR(80) | Tidak |  | Nama kabupaten |
| `provinsi` | VARCHAR(50) | Tidak |  | Nama provinsi |
| `no_telepon` | VARCHAR(20) | Ya |  | Nomor telepon kantor BUMDes |
| `status` | VARCHAR(10) | Tidak |  | aktif atau nonaktif |
| `tgl_daftar` | DATE | Tidak |  | Tanggal BUMDes didaftarkan ke platform |
| `created_at` | DATETIME | Tidak |  | Waktu baris dibuat, diisi otomatis |

### peran

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `peran_id` | TINYINT UNSIGNED | Tidak | PRI | Nomor unik peran |
| `kode_peran` | VARCHAR(30) | Tidak | UNI | Kode peran (contoh: PENGELOLA, DIREKTUR) |
| `nama_peran` | VARCHAR(60) | Tidak |  | Nama peran yang tampil di aplikasi |
| `deskripsi` | VARCHAR(255) | Ya |  | Keterangan singkat |

### pengguna

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `pengguna_id` | INT UNSIGNED | Tidak | PRI | Nomor unik pengguna |
| `bumdes_id` | INT UNSIGNED | Ya | MUL | BUMDes tempat pengguna bekerja; kosong untuk Admin Platform (A1) |
| `peran_id` | TINYINT UNSIGNED | Tidak | MUL | Peran pengguna |
| `nama_lengkap` | VARCHAR(100) | Tidak |  | Nama lengkap pengguna |
| `username` | VARCHAR(40) | Tidak | UNI | Nama untuk login |
| `email` | VARCHAR(100) | Tidak | UNI | Alamat email pengguna |
| `password_hash` | VARCHAR(255) | Tidak |  | Kata sandi dalam bentuk hash (bcrypt), bukan teks asli |
| `status` | VARCHAR(10) | Tidak |  | aktif atau nonaktif |
| `notifikasi_dibaca_at` | DATETIME | Ya |  | Waktu terakhir pengguna membuka daftar notifikasi; kosong bila belum pernah |
| `created_at` | DATETIME | Tidak |  | Waktu baris dibuat, diisi otomatis |

### jenis_usaha

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `jenis_usaha_id` | TINYINT UNSIGNED | Tidak | PRI | Nomor unik jenis usaha |
| `nama_jenis` | VARCHAR(50) | Tidak | UNI | Nama jenis usaha (air bersih, perdagangan, dan lainnya) |
| `deskripsi` | VARCHAR(255) | Ya |  | Keterangan singkat |

### unit_usaha

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `unit_usaha_id` | INT UNSIGNED | Tidak | PRI | Nomor unik unit usaha |
| `bumdes_id` | INT UNSIGNED | Tidak | MUL | Penanda BUMDes pemilik data (tenant) |
| `jenis_usaha_id` | TINYINT UNSIGNED | Tidak | MUL | Jenis usaha unit ini |
| `nama_unit` | VARCHAR(120) | Tidak |  | Nama unit usaha |
| `tgl_mulai` | DATE | Tidak |  | Tanggal unit mulai beroperasi |
| `status` | VARCHAR(10) | Tidak |  | aktif atau nonaktif |
| `created_at` | DATETIME | Tidak |  | Waktu baris dibuat, diisi otomatis |

### kategori_pelanggan

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `kategori_pelanggan_id` | INT UNSIGNED | Tidak | PRI | Nomor unik kategori pelanggan |
| `unit_usaha_id` | INT UNSIGNED | Tidak | MUL | Unit usaha pemilik kategori |
| `nama_kategori` | VARCHAR(80) | Tidak |  | Nama kategori (contoh: Rumah Tangga, Sosial) |
| `deskripsi` | VARCHAR(255) | Ya |  | Keterangan singkat |

### pelanggan

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `pelanggan_id` | INT UNSIGNED | Tidak | PRI | Nomor unik pelanggan |
| `bumdes_id` | INT UNSIGNED | Tidak | MUL | Penanda BUMDes pemilik data (tenant) |
| `unit_usaha_id` | INT UNSIGNED | Tidak | MUL | Unit usaha yang melayani pelanggan |
| `kategori_pelanggan_id` | INT UNSIGNED | Ya | MUL | Kategori pelanggan; menentukan tarif (boleh kosong untuk unit tanpa tarif) |
| `kode_pelanggan` | VARCHAR(25) | Tidak |  | Kode pelanggan, unik dalam satu unit |
| `nama_pelanggan` | VARCHAR(100) | Tidak | MUL | Nama pelanggan |
| `alamat` | VARCHAR(255) | Ya |  | Alamat pelanggan |
| `no_telepon` | VARCHAR(20) | Ya |  | Nomor telepon pelanggan |
| `status` | VARCHAR(10) | Tidak |  | aktif atau nonaktif |
| `created_at` | DATETIME | Tidak |  | Waktu baris dibuat, diisi otomatis |

### produk_layanan

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `produk_id` | INT UNSIGNED | Tidak | PRI | Nomor unik produk atau layanan |
| `bumdes_id` | INT UNSIGNED | Tidak | MUL | Penanda BUMDes pemilik data (tenant) |
| `unit_usaha_id` | INT UNSIGNED | Tidak | MUL | Unit usaha yang menjual |
| `kode_produk` | VARCHAR(25) | Tidak |  | Kode produk, unik dalam satu unit |
| `nama_produk` | VARCHAR(120) | Tidak |  | Nama produk atau layanan |
| `jenis` | VARCHAR(10) | Tidak |  | barang atau jasa |
| `satuan` | VARCHAR(20) | Tidak |  | Satuan jual (contoh: kg, m3, paket) |
| `harga_standar` | DECIMAL(15,2) | Tidak |  | Harga acuan; nilai transaksi tetap boleh berbeda |
| `status` | VARCHAR(10) | Tidak |  | aktif atau nonaktif |

## Keuangan dan audit

### kategori_akun

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `kategori_akun_id` | TINYINT UNSIGNED | Tidak | PRI | Nomor unik kategori akun |
| `nama_kategori` | VARCHAR(30) | Tidak | UNI | Aset, Kewajiban, Ekuitas, Pendapatan, atau Beban |
| `saldo_normal` | VARCHAR(6) | Tidak |  | debit atau kredit |

### akun

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `akun_id` | INT UNSIGNED | Tidak | PRI | Nomor unik akun |
| `bumdes_id` | INT UNSIGNED | Tidak | MUL | Penanda BUMDes pemilik data (tenant) |
| `kategori_akun_id` | TINYINT UNSIGNED | Tidak | MUL | Kategori akun |
| `kode_akun` | VARCHAR(10) | Tidak |  | Kode akun, unik dalam satu BUMDes (contoh: 1101) |
| `nama_akun` | VARCHAR(100) | Tidak |  | Nama akun |
| `akun_kas` | TINYINT(1) | Tidak |  | 1 bila akun ini kas atau bank, 0 bila bukan |
| `status` | VARCHAR(10) | Tidak |  | aktif atau nonaktif |

### transaksi

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `transaksi_id` | INT UNSIGNED | Tidak | PRI | Nomor unik transaksi |
| `bumdes_id` | INT UNSIGNED | Tidak | MUL | Penanda BUMDes pemilik data (tenant) |
| `unit_usaha_id` | INT UNSIGNED | Tidak | MUL | Unit usaha tempat transaksi terjadi |
| `nomor_transaksi` | VARCHAR(30) | Tidak |  | Nomor bukti transaksi, unik per BUMDes |
| `tanggal` | DATE | Tidak |  | Tanggal transaksi |
| `jenis` | VARCHAR(12) | Tidak |  | pemasukan atau pengeluaran |
| `akun_id` | INT UNSIGNED | Tidak | MUL | Akun lawan (pendapatan atau beban) |
| `akun_kas_id` | INT UNSIGNED | Tidak | MUL | Akun kas atau bank yang bertambah atau berkurang |
| `pelanggan_id` | INT UNSIGNED | Ya | MUL | Pelanggan terkait, bila ada |
| `produk_id` | INT UNSIGNED | Ya |  | Produk atau layanan terkait, bila ada |
| `jumlah` | DECIMAL(15,2) | Tidak |  | Nominal transaksi, harus lebih dari nol |
| `keterangan` | VARCHAR(255) | Ya |  | Uraian transaksi |
| `status` | VARCHAR(12) | Tidak |  | aktif atau dibatalkan (tidak pernah dihapus) |
| `alasan_pembatalan` | VARCHAR(255) | Ya |  | Wajib diisi bila status dibatalkan |
| `dicatat_oleh` | INT UNSIGNED | Tidak | MUL | Pengguna yang mencatat |
| `created_at` | DATETIME | Tidak |  | Waktu baris dibuat, diisi otomatis |

### jurnal

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `jurnal_id` | INT UNSIGNED | Tidak | PRI | Nomor unik jurnal |
| `bumdes_id` | INT UNSIGNED | Tidak | MUL | Penanda BUMDes pemilik data (tenant) |
| `transaksi_id` | INT UNSIGNED | Tidak | MUL | Transaksi asal jurnal |
| `nomor_jurnal` | VARCHAR(30) | Tidak |  | Nomor jurnal, unik per BUMDes |
| `tanggal` | DATE | Tidak |  | Tanggal jurnal |
| `jenis_jurnal` | VARCHAR(10) | Tidak |  | normal atau pembalik |
| `jurnal_asal_id` | INT UNSIGNED | Ya | MUL | Jurnal yang dibalik; hanya diisi pada jurnal pembalik |
| `keterangan` | VARCHAR(255) | Ya |  | Uraian jurnal |
| `created_at` | DATETIME | Tidak |  | Waktu baris dibuat, diisi otomatis |

### jurnal_detail

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `jurnal_detail_id` | INT UNSIGNED | Tidak | PRI | Nomor unik baris jurnal |
| `jurnal_id` | INT UNSIGNED | Tidak | MUL | Jurnal pemilik baris |
| `akun_id` | INT UNSIGNED | Tidak | MUL | Akun yang didebit atau dikredit |
| `debit` | DECIMAL(15,2) | Tidak |  | Nilai debit (0 bila baris kredit) |
| `kredit` | DECIMAL(15,2) | Tidak |  | Nilai kredit (0 bila baris debit) |

### audit_log

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `audit_id` | INT UNSIGNED | Tidak | PRI | Nomor unik catatan audit |
| `bumdes_id` | INT UNSIGNED | Ya | MUL | BUMDes terkait; kosong untuk aksi Admin Platform |
| `pengguna_id` | INT UNSIGNED | Tidak | MUL | Pengguna yang melakukan aksi |
| `unit_usaha_id` | INT UNSIGNED | Ya | MUL | Unit usaha terkait, bila ada |
| `waktu` | DATETIME | Tidak |  | Waktu aksi |
| `aksi` | VARCHAR(20) | Tidak |  | LOGIN, BUAT, UBAH, BATAL, atau EKSPOR |
| `entitas` | VARCHAR(40) | Tidak |  | Nama tabel atau objek yang diubah |
| `entitas_id` | INT UNSIGNED | Ya |  | Nomor baris yang diubah |
| `nilai_sebelum` | JSON | Ya |  | Isi data sebelum perubahan (JSON) |
| `nilai_sesudah` | JSON | Ya |  | Isi data sesudah perubahan (JSON) |
| `ip_address` | VARCHAR(45) | Ya |  | Alamat IP pengguna |

## Layanan air bersih (template berlangganan)

### template_layanan

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `template_id` | TINYINT UNSIGNED | Tidak | PRI | Nomor unik template |
| `kode_template` | VARCHAR(30) | Tidak | UNI | Kode template (contoh: AIR_BERSIH) |
| `nama_template` | VARCHAR(80) | Tidak |  | Nama template |
| `deskripsi` | VARCHAR(255) | Ya |  | Keterangan singkat |
| `status` | VARCHAR(10) | Tidak |  | tersedia atau rencana |

### unit_template

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `unit_usaha_id` | INT UNSIGNED | Tidak | PRI | Unit usaha yang memakai template |
| `template_id` | TINYINT UNSIGNED | Tidak | PRI | Template yang diaktifkan |
| `diaktifkan_oleh` | INT UNSIGNED | Tidak | MUL | Pengguna yang mengaktifkan |
| `tgl_aktif` | DATE | Tidak |  | Tanggal template diaktifkan |

### tarif

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `tarif_id` | INT UNSIGNED | Tidak | PRI | Nomor unik tarif |
| `kategori_pelanggan_id` | INT UNSIGNED | Tidak | MUL | Kategori pelanggan pemilik tarif |
| `tarif_per_m3` | DECIMAL(12,2) | Tidak |  | Harga per meter kubik |
| `biaya_tetap` | DECIMAL(12,2) | Tidak |  | Biaya tetap per bulan (abonemen) |
| `berlaku_mulai` | DATE | Tidak |  | Tanggal tarif mulai berlaku; tarif lama tetap disimpan |

### periode_tagihan

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `periode_id` | INT UNSIGNED | Tidak | PRI | Nomor unik periode |
| `unit_usaha_id` | INT UNSIGNED | Tidak | MUL | Unit usaha pemilik periode |
| `tahun` | SMALLINT | Tidak |  | Tahun periode |
| `bulan` | TINYINT | Tidak |  | Bulan periode (1 sampai 12) |
| `tgl_jatuh_tempo` | DATE | Tidak |  | Batas akhir pembayaran |

### pemakaian

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `pemakaian_id` | INT UNSIGNED | Tidak | PRI | Nomor unik pencatatan meter |
| `pelanggan_id` | INT UNSIGNED | Tidak | MUL | Pelanggan yang dicatat |
| `periode_id` | INT UNSIGNED | Tidak | MUL | Periode pencatatan |
| `meter_awal` | INT | Tidak |  | Angka meter awal periode |
| `meter_akhir` | INT | Tidak |  | Angka meter akhir periode |
| `tgl_catat` | DATE | Tidak |  | Tanggal meter dibaca |

### tagihan

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `tagihan_id` | INT UNSIGNED | Tidak | PRI | Nomor unik tagihan |
| `pemakaian_id` | INT UNSIGNED | Tidak | UNI | Pemakaian dasar tagihan (satu pemakaian satu tagihan) |
| `tarif_id` | INT UNSIGNED | Tidak | MUL | Tarif yang dipakai saat tagihan dibuat |
| `nomor_tagihan` | VARCHAR(30) | Tidak | UNI | Nomor tagihan |
| `jumlah_tagihan` | DECIMAL(15,2) | Tidak |  | Total tagihan saat diterbitkan (disimpan, lihat bagian normalisasi) |
| `status` | VARCHAR(12) | Tidak | MUL | belum_bayar, lunas, atau menunggak |
| `created_at` | DATETIME | Tidak |  | Waktu baris dibuat, diisi otomatis |

### pembayaran

| Kolom | Tipe | Null | Kunci | Keterangan |
|---|---|---|---|---|
| `pembayaran_id` | INT UNSIGNED | Tidak | PRI | Nomor unik pembayaran |
| `tagihan_id` | INT UNSIGNED | Tidak | UNI | Tagihan yang dilunasi (satu tagihan satu pembayaran, A7) |
| `transaksi_id` | INT UNSIGNED | Tidak | UNI | Transaksi pemasukan yang dibuat dari pembayaran |
| `dicatat_oleh` | INT UNSIGNED | Tidak | MUL | Pengguna yang menerima pembayaran |
| `nomor_bukti` | VARCHAR(30) | Tidak | UNI | Nomor kuitansi |
| `tgl_bayar` | DATE | Tidak |  | Tanggal bayar |
| `jumlah_bayar` | DECIMAL(15,2) | Tidak |  | Nominal yang dibayar |
