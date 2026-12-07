-- =====================================================================
-- DESA TIRTA APP - View laporan (MySQL 8.0+), jalankan setelah 01 dan 02
-- Disiapkan untuk dipakai Programmer (Laravel) tanpa menulis ulang JOIN panjang.
-- PENTING: view TIDAK menyaring tenant. Aplikasi WAJIB selalu menambahkan
--          WHERE bumdes_id = <BUMDes pengguna yang login> (UC04, K3).
-- Konvensi: transaksi dibatalkan ikut menetralkan lewat jurnal pembalik,
--           jadi laporan berbasis jurnal selalu benar tanpa filter status.
-- =====================================================================
USE desa_tirta;

-- v_buku_besar dan v_piutang_air sudah dibuat pada 01_ddl_mysql.sql.

-- UC15: laba-rugi per unit usaha dan periode
CREATE OR REPLACE VIEW v_laba_rugi_unit_periode AS
SELECT j.bumdes_id, t.unit_usaha_id, u.nama_unit,
       YEAR(j.tanggal) AS tahun, MONTH(j.tanggal) AS bulan,
       SUM(CASE WHEN ka.nama_kategori = 'Pendapatan' THEN d.kredit - d.debit ELSE 0 END) AS pendapatan,
       SUM(CASE WHEN ka.nama_kategori = 'Beban'      THEN d.debit - d.kredit ELSE 0 END) AS beban,
       SUM(CASE WHEN ka.nama_kategori = 'Pendapatan' THEN d.kredit - d.debit
                WHEN ka.nama_kategori = 'Beban'      THEN d.kredit - d.debit ELSE 0 END) AS laba_rugi
FROM jurnal_detail d
JOIN jurnal j          ON j.jurnal_id = d.jurnal_id
JOIN transaksi t       ON t.transaksi_id = j.transaksi_id
JOIN unit_usaha u      ON u.unit_usaha_id = t.unit_usaha_id
JOIN akun a            ON a.akun_id = d.akun_id
JOIN kategori_akun ka  ON ka.kategori_akun_id = a.kategori_akun_id
WHERE ka.nama_kategori IN ('Pendapatan','Beban')
GROUP BY j.bumdes_id, t.unit_usaha_id, u.nama_unit, YEAR(j.tanggal), MONTH(j.tanggal);

-- UC16: ringkasan dashboard per BUMDes per bulan (tanpa data pribadi, aman untuk tampilan publik)
CREATE OR REPLACE VIEW v_dashboard_bulanan AS
SELECT j.bumdes_id, YEAR(j.tanggal) AS tahun, MONTH(j.tanggal) AS bulan,
       SUM(CASE WHEN ka.nama_kategori = 'Pendapatan' THEN d.kredit - d.debit ELSE 0 END) AS pendapatan,
       SUM(CASE WHEN ka.nama_kategori = 'Beban'      THEN d.debit - d.kredit ELSE 0 END) AS beban,
       SUM(CASE WHEN ka.nama_kategori = 'Pendapatan' THEN d.kredit - d.debit
                WHEN ka.nama_kategori = 'Beban'      THEN d.kredit - d.debit ELSE 0 END) AS laba_rugi,
       COUNT(DISTINCT CASE WHEN j.jenis_jurnal = 'normal' THEN j.transaksi_id END) AS jumlah_transaksi
FROM jurnal_detail d
JOIN jurnal j         ON j.jurnal_id = d.jurnal_id
JOIN akun a           ON a.akun_id = d.akun_id
JOIN kategori_akun ka ON ka.kategori_akun_id = a.kategori_akun_id
GROUP BY j.bumdes_id, YEAR(j.tanggal), MONTH(j.tanggal);

-- UC16: saldo kas dan bank saat ini per BUMDes
CREATE OR REPLACE VIEW v_saldo_kas AS
SELECT a.bumdes_id, a.kode_akun, a.nama_akun, SUM(d.debit - d.kredit) AS saldo
FROM akun a
JOIN jurnal_detail d ON d.akun_id = a.akun_id
WHERE a.akun_kas = 1
GROUP BY a.bumdes_id, a.akun_id, a.kode_akun, a.nama_akun;

-- UC09 dan UC17: daftar transaksi rinci siap tampil (cari, saring, dan ekspor)
CREATE OR REPLACE VIEW v_transaksi_rinci AS
SELECT t.bumdes_id, t.transaksi_id, t.nomor_transaksi, t.tanggal, t.jenis,
       u.unit_usaha_id, u.nama_unit, a.kode_akun, a.nama_akun,
       k.nama_akun AS akun_kas, pl.nama_pelanggan, pr.nama_produk,
       t.jumlah, t.keterangan, t.status, t.alasan_pembatalan,
       pg.nama_lengkap AS dicatat_oleh, t.created_at
FROM transaksi t
JOIN unit_usaha u  ON u.unit_usaha_id = t.unit_usaha_id
JOIN akun a        ON a.akun_id = t.akun_id
JOIN akun k        ON k.akun_id = t.akun_kas_id
JOIN pengguna pg   ON pg.pengguna_id = t.dicatat_oleh
LEFT JOIN pelanggan pl      ON pl.pelanggan_id = t.pelanggan_id
LEFT JOIN produk_layanan pr ON pr.produk_id = t.produk_id;

-- Neraca saldo per akun (dasar pemeriksaan jurnal seimbang, NF2)
CREATE OR REPLACE VIEW v_neraca_saldo AS
SELECT a.bumdes_id, a.kode_akun, a.nama_akun, ka.nama_kategori,
       SUM(d.debit) AS total_debit, SUM(d.kredit) AS total_kredit,
       SUM(d.debit) - SUM(d.kredit) AS saldo
FROM akun a
JOIN kategori_akun ka ON ka.kategori_akun_id = a.kategori_akun_id
JOIN jurnal_detail d  ON d.akun_id = a.akun_id
GROUP BY a.bumdes_id, a.akun_id, a.kode_akun, a.nama_akun, ka.nama_kategori;

-- UC21 dan UC16: rekap tagihan air per unit dan periode
CREATE OR REPLACE VIEW v_rekap_tagihan_air AS
SELECT u.bumdes_id, u.unit_usaha_id, u.nama_unit, p.tahun, p.bulan, p.tgl_jatuh_tempo,
       COUNT(*) AS jumlah_tagihan,
       SUM(t.jumlah_tagihan) AS total_tagihan,
       SUM(CASE WHEN t.status = 'lunas'     THEN 1 ELSE 0 END) AS jumlah_lunas,
       SUM(CASE WHEN t.status = 'menunggak' THEN 1 ELSE 0 END) AS jumlah_menunggak,
       SUM(CASE WHEN t.status = 'lunas'     THEN t.jumlah_tagihan ELSE 0 END) AS total_terbayar,
       SUM(CASE WHEN t.status <> 'lunas'    THEN t.jumlah_tagihan ELSE 0 END) AS total_piutang
FROM tagihan t
JOIN pemakaian pm       ON pm.pemakaian_id = t.pemakaian_id
JOIN periode_tagihan p  ON p.periode_id = pm.periode_id
JOIN unit_usaha u       ON u.unit_usaha_id = p.unit_usaha_id
GROUP BY u.bumdes_id, u.unit_usaha_id, u.nama_unit, p.tahun, p.bulan, p.tgl_jatuh_tempo;

-- UC21: daftar tunggakan per pelanggan (status menunggak = lewat jatuh tempo)
CREATE OR REPLACE VIEW v_tunggakan_pelanggan AS
SELECT u.bumdes_id, u.unit_usaha_id, u.nama_unit, pl.pelanggan_id, pl.kode_pelanggan, pl.nama_pelanggan,
       pl.no_telepon, COUNT(*) AS bulan_menunggak, SUM(t.jumlah_tagihan) AS total_tunggakan,
       MIN(p.tgl_jatuh_tempo) AS jatuh_tempo_tertua
FROM tagihan t
JOIN pemakaian pm      ON pm.pemakaian_id = t.pemakaian_id
JOIN periode_tagihan p ON p.periode_id = pm.periode_id
JOIN pelanggan pl      ON pl.pelanggan_id = pm.pelanggan_id
JOIN unit_usaha u      ON u.unit_usaha_id = p.unit_usaha_id
WHERE t.status = 'menunggak'
GROUP BY u.bumdes_id, u.unit_usaha_id, u.nama_unit, pl.pelanggan_id, pl.kode_pelanggan, pl.nama_pelanggan, pl.no_telepon;

-- UC14: jejak audit siap tampil
CREATE OR REPLACE VIEW v_audit_log_terbaca AS
SELECT l.audit_id, l.bumdes_id, l.waktu, pg.nama_lengkap AS pengguna, r.nama_peran AS peran,
       l.aksi, l.entitas, l.entitas_id, un.nama_unit, l.nilai_sebelum, l.nilai_sesudah, l.ip_address
FROM audit_log l
JOIN pengguna pg ON pg.pengguna_id = l.pengguna_id
JOIN peran r     ON r.peran_id = pg.peran_id
LEFT JOIN unit_usaha un ON un.unit_usaha_id = l.unit_usaha_id;
