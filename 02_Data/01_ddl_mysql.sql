-- =====================================================================
-- DESA TIRTA APP - DDL MySQL 8.0.16+ (InnoDB, utf8mb4, collation utf8mb4_unicode_ci)
-- Diturunkan dari ERD Logis (bagian 3.2) dokumen Analyst & Database,
-- Kelompok 4 SI Universitas Jambi, 17 November 2026.
--
-- Konvensi:
--  * PK surrogate INT UNSIGNED AUTO_INCREMENT bernama <tabel>_id (maks. 4.294.967.295 baris).
--    Empat tabel master kecil (peran, kategori_akun, jenis_usaha, template_layanan) memakai
--    TINYINT UNSIGNED (maks. 255). Tipe setiap FK sama persis dengan PK yang dirujuknya.
--  * Kolom waktu memakai DATETIME, karena TIMESTAMP hanya sampai 19 Januari 2038.
--  * Tenant (K3): tabel yang diakses langsung pengguna membawa bumdes_id,
--    dijaga FK KOMPOSIT (bumdes_id, x_id) -> tabel induk, sehingga baris satu
--    BUMDes tidak bisa menunjuk data BUMDes lain.
--  * Kolom di luar daftar dokumen (status, timestamp, kode_bumdes, dst.) ditandai
--    komentar "-- tambahan" agar bisa ditelusuri saat sidang.
--  * ON DELETE selalu RESTRICT: transaksi tidak dihapus permanen (prinsip A3).
-- =====================================================================
DROP DATABASE IF EXISTS desa_tirta;
CREATE DATABASE desa_tirta CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE desa_tirta;

-- ---------- Platform & akses ----------
CREATE TABLE bumdes (
  bumdes_id    INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kode_bumdes  VARCHAR(10)  NOT NULL,                        -- tambahan: awalan penomoran unik per BUMDes
  nama_bumdes  VARCHAR(120) NOT NULL,
  desa         VARCHAR(80)  NOT NULL,
  kecamatan    VARCHAR(100) NULL,                            -- tambahan
  kabupaten    VARCHAR(80)  NOT NULL,                        -- tambahan
  provinsi     VARCHAR(50)  NOT NULL DEFAULT 'Jambi',        -- tambahan
  no_telepon   VARCHAR(20),                                  -- tambahan
  status       VARCHAR(10)  NOT NULL DEFAULT 'aktif',        -- tambahan
  tgl_daftar   DATE         NOT NULL,                        -- tambahan
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_bumdes_nama_desa UNIQUE (nama_bumdes, desa),
  CONSTRAINT uq_bumdes_kode UNIQUE (kode_bumdes),
  CONSTRAINT ck_bumdes_status CHECK (status IN ('aktif','nonaktif'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE peran (
  peran_id   TINYINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kode_peran VARCHAR(30) NOT NULL,
  nama_peran VARCHAR(60) NOT NULL,
  deskripsi  VARCHAR(255),
  CONSTRAINT uq_peran_kode UNIQUE (kode_peran)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pengguna (
  pengguna_id   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  bumdes_id     INT UNSIGNED NULL,                            -- NULL = Admin Platform
  peran_id      TINYINT UNSIGNED NOT NULL,
  nama_lengkap  VARCHAR(100) NOT NULL,                        -- tambahan
  username      VARCHAR(40)  NOT NULL,
  email         VARCHAR(100) NOT NULL,                        -- tambahan
  password_hash VARCHAR(255) NOT NULL,                        -- tambahan
  status        VARCHAR(10)  NOT NULL DEFAULT 'aktif',        -- tambahan
  notifikasi_dibaca_at DATETIME NULL DEFAULT NULL,            -- tambahan: status baca notifikasi
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_pengguna_username UNIQUE (username),
  CONSTRAINT uq_pengguna_email UNIQUE (email),
  CONSTRAINT uq_pengguna_tenant UNIQUE (bumdes_id, pengguna_id),   -- target FK komposit
  CONSTRAINT ck_pengguna_status CHECK (status IN ('aktif','nonaktif')),
  CONSTRAINT fk_pengguna_bumdes FOREIGN KEY (bumdes_id) REFERENCES bumdes (bumdes_id),
  CONSTRAINT fk_pengguna_peran  FOREIGN KEY (peran_id)  REFERENCES peran (peran_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Konfigurasi usaha ----------
CREATE TABLE jenis_usaha (
  jenis_usaha_id TINYINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_jenis     VARCHAR(50) NOT NULL,
  deskripsi      VARCHAR(255),
  CONSTRAINT uq_jenis_usaha_nama UNIQUE (nama_jenis)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE unit_usaha (
  unit_usaha_id  INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  bumdes_id      INT UNSIGNED NOT NULL,
  jenis_usaha_id TINYINT UNSIGNED NOT NULL,
  nama_unit      VARCHAR(120) NOT NULL,
  tgl_mulai      DATE NOT NULL,                               -- tambahan
  status         VARCHAR(10) NOT NULL DEFAULT 'aktif',        -- tambahan
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_unit_bumdes_nama UNIQUE (bumdes_id, nama_unit),
  CONSTRAINT uq_unit_tenant UNIQUE (bumdes_id, unit_usaha_id),      -- target FK komposit
  CONSTRAINT ck_unit_status CHECK (status IN ('aktif','nonaktif')),
  CONSTRAINT fk_unit_bumdes FOREIGN KEY (bumdes_id) REFERENCES bumdes (bumdes_id),
  CONSTRAINT fk_unit_jenis  FOREIGN KEY (jenis_usaha_id) REFERENCES jenis_usaha (jenis_usaha_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kategori_pelanggan (
  kategori_pelanggan_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  unit_usaha_id         INT UNSIGNED NOT NULL,
  nama_kategori         VARCHAR(80) NOT NULL,
  deskripsi             VARCHAR(255),
  CONSTRAINT uq_katpel_unit_nama UNIQUE (unit_usaha_id, nama_kategori),
  CONSTRAINT uq_katpel_unit_id UNIQUE (unit_usaha_id, kategori_pelanggan_id),  -- target FK komposit
  CONSTRAINT fk_katpel_unit FOREIGN KEY (unit_usaha_id) REFERENCES unit_usaha (unit_usaha_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pelanggan (
  pelanggan_id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  bumdes_id             INT UNSIGNED NOT NULL,
  unit_usaha_id         INT UNSIGNED NOT NULL,
  kategori_pelanggan_id INT UNSIGNED NULL,
  kode_pelanggan        VARCHAR(25)  NOT NULL,
  nama_pelanggan        VARCHAR(100) NOT NULL,                -- tambahan
  alamat                VARCHAR(255),                         -- tambahan
  no_telepon            VARCHAR(20),                          -- tambahan
  status                VARCHAR(10) NOT NULL DEFAULT 'aktif', -- tambahan
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_pelanggan_unit_kode UNIQUE (unit_usaha_id, kode_pelanggan),
  CONSTRAINT uq_pelanggan_tenant UNIQUE (bumdes_id, pelanggan_id),  -- target FK komposit
  CONSTRAINT ck_pelanggan_status CHECK (status IN ('aktif','nonaktif')),
  CONSTRAINT fk_pelanggan_unit FOREIGN KEY (bumdes_id, unit_usaha_id)
    REFERENCES unit_usaha (bumdes_id, unit_usaha_id),
  CONSTRAINT fk_pelanggan_kategori FOREIGN KEY (unit_usaha_id, kategori_pelanggan_id)
    REFERENCES kategori_pelanggan (unit_usaha_id, kategori_pelanggan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE produk_layanan (
  produk_id      INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  bumdes_id      INT UNSIGNED NOT NULL,
  unit_usaha_id  INT UNSIGNED NOT NULL,
  kode_produk    VARCHAR(25)  NOT NULL,
  nama_produk    VARCHAR(120) NOT NULL,                       -- tambahan
  jenis          VARCHAR(10)  NOT NULL DEFAULT 'barang',      -- tambahan
  satuan         VARCHAR(20)  NOT NULL,                       -- tambahan
  harga_standar  DECIMAL(15,2) NOT NULL DEFAULT 0,            -- tambahan
  status         VARCHAR(10)  NOT NULL DEFAULT 'aktif',       -- tambahan
  CONSTRAINT uq_produk_unit_kode UNIQUE (unit_usaha_id, kode_produk),
  CONSTRAINT uq_produk_tenant UNIQUE (bumdes_id, produk_id),        -- target FK komposit
  CONSTRAINT ck_produk_jenis CHECK (jenis IN ('barang','jasa')),
  CONSTRAINT ck_produk_harga CHECK (harga_standar >= 0),
  CONSTRAINT ck_produk_status CHECK (status IN ('aktif','nonaktif')),
  CONSTRAINT fk_produk_unit FOREIGN KEY (bumdes_id, unit_usaha_id)
    REFERENCES unit_usaha (bumdes_id, unit_usaha_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Keuangan ----------
CREATE TABLE kategori_akun (
  kategori_akun_id TINYINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_kategori    VARCHAR(30) NOT NULL,
  saldo_normal     VARCHAR(6)  NOT NULL,                      -- tambahan
  CONSTRAINT uq_kategori_akun_nama UNIQUE (nama_kategori),
  CONSTRAINT ck_kategori_akun_saldo CHECK (saldo_normal IN ('debit','kredit'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE akun (
  akun_id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  bumdes_id        INT UNSIGNED NOT NULL,
  kategori_akun_id TINYINT UNSIGNED NOT NULL,
  kode_akun        VARCHAR(10)  NOT NULL,
  nama_akun        VARCHAR(100) NOT NULL,                     -- tambahan
  akun_kas         TINYINT(1)   NOT NULL DEFAULT 0,           -- tambahan: 1 = kas/bank (boleh jadi akun_kas_id)
  status           VARCHAR(10)  NOT NULL DEFAULT 'aktif',     -- tambahan
  CONSTRAINT uq_akun_bumdes_kode UNIQUE (bumdes_id, kode_akun),
  CONSTRAINT uq_akun_tenant UNIQUE (bumdes_id, akun_id),            -- target FK komposit
  CONSTRAINT ck_akun_kas CHECK (akun_kas IN (0,1)),
  CONSTRAINT ck_akun_status CHECK (status IN ('aktif','nonaktif')),
  CONSTRAINT fk_akun_bumdes FOREIGN KEY (bumdes_id) REFERENCES bumdes (bumdes_id),
  CONSTRAINT fk_akun_kategori FOREIGN KEY (kategori_akun_id) REFERENCES kategori_akun (kategori_akun_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transaksi (
  transaksi_id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  bumdes_id          INT UNSIGNED NOT NULL,
  unit_usaha_id      INT UNSIGNED NOT NULL,
  nomor_transaksi    VARCHAR(30) NOT NULL,
  tanggal            DATE NOT NULL,                           -- tambahan
  jenis              VARCHAR(12) NOT NULL,                    -- tambahan
  akun_id            INT UNSIGNED NOT NULL,                   -- akun pendapatan (pemasukan) / beban (pengeluaran)
  akun_kas_id        INT UNSIGNED NOT NULL,                   -- akun kas atau bank
  pelanggan_id       INT UNSIGNED NULL,
  produk_id          INT UNSIGNED NULL,
  jumlah             DECIMAL(15,2) NOT NULL,                  -- tambahan
  keterangan         VARCHAR(255),                            -- tambahan
  status             VARCHAR(12) NOT NULL DEFAULT 'aktif',    -- prinsip A3
  alasan_pembatalan  VARCHAR(255) NULL,                       -- prinsip A3
  dicatat_oleh       INT UNSIGNED NOT NULL,                   -- nama pencatat wajib (R10)
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_transaksi_nomor UNIQUE (bumdes_id, nomor_transaksi),
  CONSTRAINT uq_transaksi_tenant UNIQUE (bumdes_id, transaksi_id),  -- target FK komposit
  CONSTRAINT ck_transaksi_jenis CHECK (jenis IN ('pemasukan','pengeluaran')),
  CONSTRAINT ck_transaksi_jumlah CHECK (jumlah > 0),
  CONSTRAINT ck_transaksi_status CHECK (status IN ('aktif','dibatalkan')),
  CONSTRAINT ck_transaksi_batal CHECK (status = 'aktif' OR alasan_pembatalan IS NOT NULL),
  CONSTRAINT ck_transaksi_akun_beda CHECK (akun_id <> akun_kas_id),
  CONSTRAINT fk_transaksi_unit  FOREIGN KEY (bumdes_id, unit_usaha_id) REFERENCES unit_usaha (bumdes_id, unit_usaha_id),
  CONSTRAINT fk_transaksi_akun  FOREIGN KEY (bumdes_id, akun_id)       REFERENCES akun (bumdes_id, akun_id),
  CONSTRAINT fk_transaksi_kas   FOREIGN KEY (bumdes_id, akun_kas_id)   REFERENCES akun (bumdes_id, akun_id),
  CONSTRAINT fk_transaksi_pelanggan FOREIGN KEY (bumdes_id, pelanggan_id) REFERENCES pelanggan (bumdes_id, pelanggan_id),
  CONSTRAINT fk_transaksi_produk FOREIGN KEY (bumdes_id, produk_id)    REFERENCES produk_layanan (bumdes_id, produk_id),
  CONSTRAINT fk_transaksi_pencatat FOREIGN KEY (bumdes_id, dicatat_oleh) REFERENCES pengguna (bumdes_id, pengguna_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jurnal (
  jurnal_id      INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  bumdes_id      INT UNSIGNED NOT NULL,
  transaksi_id   INT UNSIGNED NOT NULL,
  nomor_jurnal   VARCHAR(30) NOT NULL,
  tanggal        DATE NOT NULL,                               -- tambahan
  jenis_jurnal   VARCHAR(10) NOT NULL DEFAULT 'normal',       -- tambahan: normal / pembalik (R13)
  jurnal_asal_id INT UNSIGNED NULL,                           -- tambahan: jurnal yang dibalik
  keterangan     VARCHAR(255),                                -- tambahan
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_jurnal_nomor UNIQUE (bumdes_id, nomor_jurnal),
  CONSTRAINT ck_jurnal_jenis CHECK (jenis_jurnal IN ('normal','pembalik')),
  CONSTRAINT ck_jurnal_asal CHECK (
    (jenis_jurnal = 'normal'   AND jurnal_asal_id IS NULL) OR
    (jenis_jurnal = 'pembalik' AND jurnal_asal_id IS NOT NULL)),
  CONSTRAINT fk_jurnal_transaksi FOREIGN KEY (bumdes_id, transaksi_id)
    REFERENCES transaksi (bumdes_id, transaksi_id),
  CONSTRAINT fk_jurnal_asal FOREIGN KEY (jurnal_asal_id) REFERENCES jurnal (jurnal_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jurnal_detail (
  jurnal_detail_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  jurnal_id        INT UNSIGNED NOT NULL,
  akun_id          INT UNSIGNED NOT NULL,
  debit            DECIMAL(15,2) NOT NULL DEFAULT 0,
  kredit           DECIMAL(15,2) NOT NULL DEFAULT 0,
  CONSTRAINT ck_jd_nilai CHECK (
    (debit > 0 AND kredit = 0) OR (debit = 0 AND kredit > 0)),
  CONSTRAINT fk_jd_jurnal FOREIGN KEY (jurnal_id) REFERENCES jurnal (jurnal_id),
  CONSTRAINT fk_jd_akun   FOREIGN KEY (akun_id)   REFERENCES akun (akun_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Keterlacakan ----------
CREATE TABLE audit_log (
  audit_id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  bumdes_id      INT UNSIGNED NULL,                            -- NULL = aksi level platform
  pengguna_id    INT UNSIGNED NOT NULL,
  unit_usaha_id  INT UNSIGNED NULL,
  waktu          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,  -- tambahan
  aksi           VARCHAR(20) NOT NULL,                         -- tambahan
  entitas        VARCHAR(40) NOT NULL,                         -- tambahan
  entitas_id     INT UNSIGNED NULL,                            -- tambahan
  nilai_sebelum  JSON NULL,
  nilai_sesudah  JSON NULL,
  ip_address     VARCHAR(45),                                  -- tambahan
  CONSTRAINT ck_audit_aksi CHECK (aksi IN ('LOGIN','BUAT','UBAH','BATAL','EKSPOR')),
  CONSTRAINT fk_audit_bumdes   FOREIGN KEY (bumdes_id)     REFERENCES bumdes (bumdes_id),
  CONSTRAINT fk_audit_pengguna FOREIGN KEY (pengguna_id)   REFERENCES pengguna (pengguna_id),
  CONSTRAINT fk_audit_unit     FOREIGN KEY (unit_usaha_id) REFERENCES unit_usaha (unit_usaha_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Template berlangganan (F07, air bersih) ----------
CREATE TABLE template_layanan (
  template_id    TINYINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kode_template  VARCHAR(30) NOT NULL,
  nama_template  VARCHAR(80) NOT NULL,                         -- tambahan
  deskripsi      VARCHAR(255),                                 -- tambahan
  status         VARCHAR(10) NOT NULL DEFAULT 'tersedia',      -- tambahan
  CONSTRAINT uq_template_kode UNIQUE (kode_template),
  CONSTRAINT ck_template_status CHECK (status IN ('tersedia','rencana'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE unit_template (
  unit_usaha_id    INT UNSIGNED NOT NULL,
  template_id      TINYINT UNSIGNED NOT NULL,
  diaktifkan_oleh  INT UNSIGNED NOT NULL,
  tgl_aktif        DATE NOT NULL,                              -- tambahan
  CONSTRAINT pk_unit_template PRIMARY KEY (unit_usaha_id, template_id),
  CONSTRAINT fk_ut_unit     FOREIGN KEY (unit_usaha_id)   REFERENCES unit_usaha (unit_usaha_id),
  CONSTRAINT fk_ut_template FOREIGN KEY (template_id)     REFERENCES template_layanan (template_id),
  CONSTRAINT fk_ut_pengguna FOREIGN KEY (diaktifkan_oleh) REFERENCES pengguna (pengguna_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tarif (
  tarif_id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kategori_pelanggan_id INT UNSIGNED NOT NULL,
  tarif_per_m3          DECIMAL(12,2) NOT NULL,                -- tambahan: tarif per satuan
  biaya_tetap           DECIMAL(12,2) NOT NULL DEFAULT 0,      -- tambahan: abonemen/beban bulanan
  berlaku_mulai         DATE NOT NULL,
  CONSTRAINT uq_tarif_kategori_mulai UNIQUE (kategori_pelanggan_id, berlaku_mulai),
  CONSTRAINT ck_tarif_nilai CHECK (tarif_per_m3 > 0 AND biaya_tetap >= 0),
  CONSTRAINT fk_tarif_kategori FOREIGN KEY (kategori_pelanggan_id)
    REFERENCES kategori_pelanggan (kategori_pelanggan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE periode_tagihan (
  periode_id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  unit_usaha_id    INT UNSIGNED NOT NULL,
  tahun            SMALLINT NOT NULL,
  bulan            TINYINT  NOT NULL,
  tgl_jatuh_tempo  DATE NOT NULL,
  CONSTRAINT uq_periode_unit UNIQUE (unit_usaha_id, tahun, bulan),
  CONSTRAINT ck_periode_bulan CHECK (bulan BETWEEN 1 AND 12),
  CONSTRAINT ck_periode_tahun CHECK (tahun BETWEEN 2000 AND 2100),
  CONSTRAINT fk_periode_unit FOREIGN KEY (unit_usaha_id) REFERENCES unit_usaha (unit_usaha_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pemakaian (
  pemakaian_id  INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pelanggan_id  INT UNSIGNED NOT NULL,
  periode_id    INT UNSIGNED NOT NULL,
  meter_awal    INT NOT NULL,
  meter_akhir   INT NOT NULL,
  tgl_catat     DATE NOT NULL,                                 -- tambahan
  CONSTRAINT uq_pemakaian_pelanggan_periode UNIQUE (pelanggan_id, periode_id),
  CONSTRAINT ck_pemakaian_meter CHECK (meter_awal >= 0 AND meter_akhir >= meter_awal),
  CONSTRAINT fk_pemakaian_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES pelanggan (pelanggan_id),
  CONSTRAINT fk_pemakaian_periode   FOREIGN KEY (periode_id)   REFERENCES periode_tagihan (periode_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tagihan (
  tagihan_id      INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pemakaian_id    INT UNSIGNED NOT NULL,
  tarif_id        INT UNSIGNED NOT NULL,
  nomor_tagihan   VARCHAR(30) NOT NULL,
  jumlah_tagihan  DECIMAL(15,2) NOT NULL,                      -- tambahan: snapshot = biaya_tetap + m3 x tarif
  status          VARCHAR(12) NOT NULL DEFAULT 'belum_bayar',  -- Belum Bayar / Lunas / Menunggak
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_tagihan_pemakaian UNIQUE (pemakaian_id),       -- 1:1 dengan pemakaian (R23)
  CONSTRAINT uq_tagihan_nomor UNIQUE (nomor_tagihan),
  CONSTRAINT ck_tagihan_jumlah CHECK (jumlah_tagihan >= 0),
  CONSTRAINT ck_tagihan_status CHECK (status IN ('belum_bayar','lunas','menunggak')),
  CONSTRAINT fk_tagihan_pemakaian FOREIGN KEY (pemakaian_id) REFERENCES pemakaian (pemakaian_id),
  CONSTRAINT fk_tagihan_tarif     FOREIGN KEY (tarif_id)     REFERENCES tarif (tarif_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pembayaran (
  pembayaran_id  INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tagihan_id     INT UNSIGNED NOT NULL,
  transaksi_id   INT UNSIGNED NOT NULL,
  dicatat_oleh   INT UNSIGNED NOT NULL,
  nomor_bukti    VARCHAR(30) NOT NULL,
  tgl_bayar      DATE NOT NULL,                                -- tambahan
  jumlah_bayar   DECIMAL(15,2) NOT NULL,                       -- tambahan
  CONSTRAINT uq_pembayaran_tagihan UNIQUE (tagihan_id),        -- bayar penuh, bayar kedua ditolak (A7)
  CONSTRAINT uq_pembayaran_transaksi UNIQUE (transaksi_id),    -- 1:1 dengan transaksi (R26)
  CONSTRAINT uq_pembayaran_bukti UNIQUE (nomor_bukti),
  CONSTRAINT ck_pembayaran_jumlah CHECK (jumlah_bayar > 0),
  CONSTRAINT fk_pembayaran_tagihan   FOREIGN KEY (tagihan_id)   REFERENCES tagihan (tagihan_id),
  CONSTRAINT fk_pembayaran_transaksi FOREIGN KEY (transaksi_id) REFERENCES transaksi (transaksi_id),
  CONSTRAINT fk_pembayaran_pencatat  FOREIGN KEY (dicatat_oleh) REFERENCES pengguna (pengguna_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Indeks pendukung (FK + kolom pencarian utama) ----------
CREATE INDEX idx_pengguna_peran      ON pengguna (peran_id);
CREATE INDEX idx_unit_jenis          ON unit_usaha (jenis_usaha_id);
CREATE INDEX idx_pelanggan_nama      ON pelanggan (nama_pelanggan);
CREATE INDEX idx_pelanggan_kategori  ON pelanggan (kategori_pelanggan_id);
CREATE INDEX idx_akun_kategori       ON akun (kategori_akun_id);
CREATE INDEX idx_transaksi_tanggal   ON transaksi (bumdes_id, tanggal);
CREATE INDEX idx_transaksi_unit      ON transaksi (unit_usaha_id);
CREATE INDEX idx_transaksi_akun      ON transaksi (akun_id);
CREATE INDEX idx_transaksi_kas       ON transaksi (akun_kas_id);
CREATE INDEX idx_transaksi_pelanggan ON transaksi (pelanggan_id);
CREATE INDEX idx_transaksi_pencatat  ON transaksi (dicatat_oleh);
CREATE INDEX idx_jurnal_transaksi    ON jurnal (transaksi_id);
CREATE INDEX idx_jurnal_asal         ON jurnal (jurnal_asal_id);
CREATE INDEX idx_jd_jurnal           ON jurnal_detail (jurnal_id);
CREATE INDEX idx_jd_akun             ON jurnal_detail (akun_id);
CREATE INDEX idx_audit_bumdes_waktu  ON audit_log (bumdes_id, waktu);
CREATE INDEX idx_audit_pengguna      ON audit_log (pengguna_id);
CREATE INDEX idx_ut_template         ON unit_template (template_id);
CREATE INDEX idx_pemakaian_periode   ON pemakaian (periode_id);
CREATE INDEX idx_tagihan_tarif       ON tagihan (tarif_id);
CREATE INDEX idx_tagihan_status      ON tagihan (status);
CREATE INDEX idx_pembayaran_pencatat ON pembayaran (dicatat_oleh);

-- ---------- View: laporan buku besar dan piutang ----------
CREATE VIEW v_buku_besar AS
SELECT j.bumdes_id, j.tanggal, j.nomor_jurnal, j.jenis_jurnal, a.kode_akun, a.nama_akun,
       ka.nama_kategori, d.debit, d.kredit
FROM jurnal_detail d
JOIN jurnal j ON j.jurnal_id = d.jurnal_id
JOIN akun a ON a.akun_id = d.akun_id
JOIN kategori_akun ka ON ka.kategori_akun_id = a.kategori_akun_id;

CREATE VIEW v_piutang_air AS
SELECT u.bumdes_id, u.unit_usaha_id, u.nama_unit, p.tahun, p.bulan, p.tgl_jatuh_tempo,
       pl.kode_pelanggan, pl.nama_pelanggan, t.nomor_tagihan, t.jumlah_tagihan, t.status
FROM tagihan t
JOIN pemakaian pm ON pm.pemakaian_id = t.pemakaian_id
JOIN periode_tagihan p ON p.periode_id = pm.periode_id
JOIN pelanggan pl ON pl.pelanggan_id = pm.pelanggan_id
JOIN unit_usaha u ON u.unit_usaha_id = p.unit_usaha_id
WHERE t.status <> 'lunas';
