-- =====================================================================
-- DESA TIRTA APP - Skenario uji stored procedure (MySQL 8.0.16+)
-- Jalankan SETELAH 01, 02, 03, 05, 06, 07. Skrip ini MENGUBAH data dummy
-- (menambah transaksi, tagihan, dan pembayaran); setelah selesai muat ulang 01 dan 02
-- bila ingin data dummy kembali bersih.
-- Baris bertanda "HARUS DITOLAK" memang sengaja gagal; jalankan dengan opsi --force:
--   mysql -u root -p --force -t desa_tirta < 08_uji_stored_procedure.sql
-- =====================================================================
USE desa_tirta;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @pengelola = (SELECT pengguna_id FROM pengguna WHERE username = 'pengelola.bd01');
SET @unit_air  = (SELECT u.unit_usaha_id FROM unit_usaha u JOIN jenis_usaha j ON j.jenis_usaha_id = u.jenis_usaha_id
                  WHERE u.bumdes_id = 1 AND j.nama_jenis = 'Air Bersih');
SET @unit_lain = (SELECT MIN(unit_usaha_id) FROM unit_usaha WHERE bumdes_id = 1 AND unit_usaha_id <> @unit_air);

-- U1: pemasukan + jurnal + audit dalam satu transaksi
SELECT 'U1 catat pemasukan' AS uji;
CALL sp_catat_transaksi(1, @unit_lain, '2026-11-21', 'pemasukan', '4105', '1101', NULL, NULL, 850000, 'Sewa tenda 2 hari', @pengelola, @trx1);
SELECT t.nomor_transaksi, t.jenis, t.jumlah, j.nomor_jurnal, d.akun_id, d.debit, d.kredit
FROM transaksi t JOIN jurnal j ON j.transaksi_id = t.transaksi_id JOIN jurnal_detail d ON d.jurnal_id = j.jurnal_id
WHERE t.transaksi_id = @trx1;
SELECT aksi, entitas, nilai_sesudah FROM audit_log WHERE entitas = 'transaksi' AND entitas_id = @trx1;

-- U2: pengeluaran
SELECT 'U2 catat pengeluaran' AS uji;
CALL sp_catat_transaksi(1, @unit_lain, '2026-11-21', 'pengeluaran', '5102', '1102', NULL, NULL, 325000, 'Listrik gedung serbaguna', @pengelola, @trx2);
SELECT nomor_transaksi, jenis, jumlah FROM transaksi WHERE transaksi_id = @trx2;

-- U3: pembatalan + jurnal pembalik
SELECT 'U3 batalkan transaksi U1' AS uji;
CALL sp_batalkan_transaksi(@trx1, 'Salah input nominal', @pengelola, '2026-11-22', @jp);
SELECT t.status, t.alasan_pembatalan, j.jenis_jurnal, j.nomor_jurnal, d.akun_id, d.debit, d.kredit
FROM transaksi t JOIN jurnal j ON j.transaksi_id = t.transaksi_id JOIN jurnal_detail d ON d.jurnal_id = j.jurnal_id
WHERE t.transaksi_id = @trx1 ORDER BY j.jurnal_id, d.jurnal_detail_id;

-- U4: pemakaian meter + tagihan (periode baru Nov 2026)
SELECT 'U4 pemakaian dan tagihan' AS uji;
INSERT INTO periode_tagihan (unit_usaha_id, tahun, bulan, tgl_jatuh_tempo) VALUES (@unit_air, 2026, 11, '2026-12-31');
SET @periode = LAST_INSERT_ID();
SET @pel1 = (SELECT pelanggan_id FROM pelanggan WHERE unit_usaha_id = @unit_air AND kode_pelanggan = 'PLG-001');
CALL sp_catat_pemakaian_tagihan(@pel1, @periode, NULL, 255, '2026-11-22', @pengelola, @tg);
SELECT t.nomor_tagihan, pm.meter_awal, pm.meter_akhir, pm.meter_akhir - pm.meter_awal AS pakai_m3,
       tr.tarif_per_m3, tr.biaya_tetap, t.jumlah_tagihan, t.status
FROM tagihan t JOIN pemakaian pm ON pm.pemakaian_id = t.pemakaian_id JOIN tarif tr ON tr.tarif_id = t.tarif_id
WHERE t.tagihan_id = @tg;

-- U5: pembayaran => transaksi + jurnal + lunas
SELECT 'U5 pembayaran tagihan' AS uji;
CALL sp_catat_pembayaran(@tg, '2026-11-22', '1101', @pengelola, @byr);
SELECT t.status AS status_tagihan, pb.nomor_bukti, pb.jumlah_bayar, tr.nomor_transaksi, tr.jenis, a.kode_akun
FROM pembayaran pb JOIN tagihan t ON t.tagihan_id = pb.tagihan_id
JOIN transaksi tr ON tr.transaksi_id = pb.transaksi_id JOIN akun a ON a.akun_id = tr.akun_id
WHERE pb.pembayaran_id = @byr;

-- U6: status tunggakan oleh penjadwal (jatuh tempo periode Okt 2026 dimajukan agar ada yang terdeteksi)
SELECT 'U6 penjadwal tunggakan' AS uji;
UPDATE periode_tagihan SET tgl_jatuh_tempo = '2026-11-15' WHERE unit_usaha_id = @unit_air AND tahun = 2026 AND bulan = 10;
SELECT COUNT(*) AS belum_bayar_sebelum FROM tagihan WHERE status = 'belum_bayar';
CALL sp_perbarui_status_tunggakan(@n);
SELECT @n AS diubah_menjadi_menunggak;
SELECT COUNT(*) AS belum_bayar_sesudah FROM tagihan WHERE status = 'belum_bayar';

-- ===== Skenario HARUS DITOLAK (setiap CALL di bawah gagal dengan pesan aturan bisnis) =====
SELECT 'U7 pembayaran kedua - HARUS DITOLAK' AS uji;
CALL sp_catat_pembayaran(@tg, '2026-11-23', '1101', @pengelola, @byr2);

SELECT 'U8 pemasukan memakai akun Beban - HARUS DITOLAK' AS uji;
SELECT COUNT(*) INTO @t0 FROM transaksi; SELECT COUNT(*) INTO @j0 FROM jurnal; SELECT COUNT(*) INTO @a0 FROM audit_log;
CALL sp_catat_transaksi(1, @unit_lain, '2026-11-22', 'pemasukan', '5102', '1101', NULL, NULL, 100000, 'Salah akun', @pengelola, @x);
SELECT (SELECT COUNT(*) FROM transaksi) - @t0 AS transaksi_bertambah, (SELECT COUNT(*) FROM jurnal) - @j0 AS jurnal_bertambah, (SELECT COUNT(*) FROM audit_log) - @a0 AS audit_bertambah;

SELECT 'U9 batalkan transaksi pembayaran - HARUS DITOLAK' AS uji;
CALL sp_batalkan_transaksi((SELECT transaksi_id FROM pembayaran WHERE pembayaran_id = @byr), 'Coba batal', @pengelola, '2026-11-23', @x);

SELECT 'U10 batalkan dua kali - HARUS DITOLAK' AS uji;
CALL sp_batalkan_transaksi(@trx1, 'Batal lagi', @pengelola, '2026-11-23', @x);

SELECT 'U11 pencatat dari BUMDes lain - HARUS DITOLAK' AS uji;
CALL sp_catat_transaksi(1, @unit_lain, '2026-11-22', 'pengeluaran', '5101', '1101', NULL, NULL, 100000, 'Uji lintas BUMDes',
                        (SELECT pengguna_id FROM pengguna WHERE username = 'pengelola.bd02'), @x);

SELECT 'U12 meter awal tidak sama - HARUS DITOLAK' AS uji;
SET @pel2 = (SELECT pelanggan_id FROM pelanggan WHERE unit_usaha_id = @unit_air AND kode_pelanggan = 'PLG-002');
CALL sp_catat_pemakaian_tagihan(@pel2, @periode, 1, 300, '2026-11-22', @pengelola, @x);

SELECT 'U13 meter akhir lebih kecil - HARUS DITOLAK' AS uji;
CALL sp_catat_pemakaian_tagihan(@pel2, @periode, NULL, 1, '2026-11-22', @pengelola, @x);

-- Pemeriksa akhir: jurnal tetap seimbang (harus 0 baris)
SELECT 'Pemeriksa: jurnal tidak seimbang (harus 0 baris)' AS uji;
SELECT j.jurnal_id, SUM(d.debit) AS debit, SUM(d.kredit) AS kredit
FROM jurnal j JOIN jurnal_detail d ON d.jurnal_id = j.jurnal_id
GROUP BY j.jurnal_id HAVING SUM(d.debit) <> SUM(d.kredit);
