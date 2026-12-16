-- Pemuatan data lama simulasi dari staging (desa_tirta_migrasi) ke database tujuan.
-- Jalankan pada salinan hasil restore, bukan pada desa_tirta:
--   mysql --defaults-extra-file="$HOME/.desa_tirta.cnf" desa_tirta_restore < 11_pemuatan_migrasi.sql
-- Prasyarat: 10_staging_siap_muat.sql sudah dijalankan.

-- Tujuan pemuatan: Unit Air Bersih Sumber Rejeki (BUMDes 2), pencatat: pengelola.bd02
SET @bumdes = 2, @unit = 3, @pencatat = 6;

-- Pemeriksaan awal: harus menampilkan 1 baris untuk unit dan 1 baris untuk pencatat
SELECT unit_usaha_id, bumdes_id, nama_unit FROM unit_usaha WHERE unit_usaha_id = @unit AND bumdes_id = @bumdes;
SELECT g.pengguna_id, g.username, r.kode_peran FROM pengguna g JOIN peran r ON r.peran_id = g.peran_id
 WHERE g.pengguna_id = @pencatat AND g.bumdes_id = @bumdes;

-- Kategori dan tarif historis sesuai buku lama
INSERT IGNORE INTO kategori_pelanggan (unit_usaha_id, nama_kategori, deskripsi) VALUES
  (@unit, 'Rumah Tangga', 'Kategori dari buku pembayaran lama'),
  (@unit, 'Warung',       'Kategori dari buku pembayaran lama');
INSERT IGNORE INTO tarif (kategori_pelanggan_id, tarif_per_m3, biaya_tetap, berlaku_mulai)
SELECT kategori_pelanggan_id, 2500, 10000, '2025-01-01' FROM kategori_pelanggan
 WHERE unit_usaha_id = @unit AND nama_kategori = 'Rumah Tangga';
INSERT IGNORE INTO tarif (kategori_pelanggan_id, tarif_per_m3, biaya_tetap, berlaku_mulai)
SELECT kategori_pelanggan_id, 3500, 10000, '2025-01-01' FROM kategori_pelanggan
 WHERE unit_usaha_id = @unit AND nama_kategori = 'Warung';

-- Pelanggan (baris tanpa kategori tidak ikut karena JOIN)
INSERT IGNORE INTO pelanggan (bumdes_id, unit_usaha_id, kategori_pelanggan_id, kode_pelanggan, nama_pelanggan)
SELECT @bumdes, @unit, k.kategori_pelanggan_id, s.kode_semu, s.nama_semu
FROM desa_tirta_migrasi.stg_pelanggan s
JOIN kategori_pelanggan k ON k.unit_usaha_id = @unit AND k.nama_kategori = s.kategori;

-- Periode tagihan (jatuh tempo tanggal 20)
INSERT IGNORE INTO periode_tagihan (unit_usaha_id, tahun, bulan, tgl_jatuh_tempo)
SELECT DISTINCT @unit, tahun, bulan, DATE(CONCAT(tahun, '-', LPAD(bulan, 2, '0'), '-20'))
FROM desa_tirta_migrasi.stg_pemakaian WHERE status_muat = 'valid';

-- Prosedur pemuatan
DROP PROCEDURE IF EXISTS sp_migrasi_muat;
DELIMITER $$
CREATE PROCEDURE sp_migrasi_muat(IN p_unit INT UNSIGNED, IN p_pencatat INT UNSIGNED, IN p_kas VARCHAR(10))
BEGIN
  DECLARE selesai INT DEFAULT 0;
  DECLARE v_baris INT; DECLARE v_kode VARCHAR(25); DECLARE v_th SMALLINT; DECLARE v_bl TINYINT;
  DECLARE v_ma INT; DECLARE v_mk INT; DECLARE v_st VARCHAR(12); DECLARE v_tb DATE;
  DECLARE v_plg INT UNSIGNED; DECLARE v_per INT UNSIGNED; DECLARE v_tag INT UNSIGNED; DECLARE v_byr INT UNSIGNED;
  DECLARE cur CURSOR FOR
    SELECT baris_sumber, kode_semu, tahun, bulan, meter_awal, meter_akhir, status, tgl_bayar
    FROM desa_tirta_migrasi.stg_pemakaian WHERE status_muat = 'valid' ORDER BY kode_semu, tahun, bulan;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET selesai = 1;
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION
    UPDATE desa_tirta_migrasi.stg_pemakaian SET status_muat = 'gagal' WHERE baris_sumber = v_baris;
  OPEN cur;
  baca: LOOP
    SET selesai = 0;
    FETCH cur INTO v_baris, v_kode, v_th, v_bl, v_ma, v_mk, v_st, v_tb;
    IF selesai = 1 THEN LEAVE baca; END IF;
    SET v_tag = NULL;
    SELECT MAX(pelanggan_id) INTO v_plg FROM pelanggan WHERE unit_usaha_id = p_unit AND kode_pelanggan = v_kode;
    SELECT MAX(periode_id) INTO v_per FROM periode_tagihan WHERE unit_usaha_id = p_unit AND tahun = v_th AND bulan = v_bl;
    CALL sp_catat_pemakaian_tagihan(v_plg, v_per, v_ma, v_mk,
         DATE(CONCAT(v_th, '-', LPAD(v_bl, 2, '0'), '-01')), p_pencatat, v_tag);
    IF v_st = 'lunas' AND v_tag IS NOT NULL THEN
      CALL sp_catat_pembayaran(v_tag, v_tb, p_kas, p_pencatat, v_byr);
    END IF;
  END LOOP;
  CLOSE cur;
END$$
DELIMITER ;

CALL sp_migrasi_muat(@unit, @pencatat, '1101');

-- Status tagihan disesuaikan dengan jatuh tempo (tagihan belum bayar yang lewat tempo menjadi menunggak)
CALL sp_perbarui_status_tunggakan(@n);
SELECT @n AS tagihan_menunggak_diperbarui;

-- Rekonsiliasi
-- 1. Status baris di staging (diharapkan valid 160 dan ditolak 3, tanpa gagal)
SELECT status_muat, COUNT(*) AS jumlah FROM desa_tirta_migrasi.stg_pemakaian GROUP BY status_muat;
-- 2. Pelanggan termuat (diharapkan 40)
SELECT COUNT(*) AS pelanggan_termuat FROM pelanggan
 WHERE unit_usaha_id = @unit AND kode_pelanggan IN (SELECT kode_semu FROM desa_tirta_migrasi.stg_pelanggan);
-- 3. Tagihan dan pembayaran termuat (diharapkan 160 tagihan, 132 lunas)
SELECT COUNT(*) AS tagihan_termuat, SUM(t.status = 'lunas') AS tagihan_lunas
FROM tagihan t JOIN pemakaian pm ON pm.pemakaian_id = t.pemakaian_id
JOIN pelanggan p ON p.pelanggan_id = pm.pelanggan_id
WHERE p.unit_usaha_id = @unit AND p.kode_pelanggan IN (SELECT kode_semu FROM desa_tirta_migrasi.stg_pelanggan);
-- 4. Total rupiah sumber dan tujuan (diharapkan sama, selisih 0)
SELECT (SELECT SUM(total_asli) FROM desa_tirta_migrasi.stg_pemakaian WHERE status_muat <> 'ditolak') AS total_sumber,
       (SELECT SUM(t.jumlah_tagihan) FROM tagihan t
          JOIN pemakaian pm ON pm.pemakaian_id = t.pemakaian_id
          JOIN pelanggan p  ON p.pelanggan_id = pm.pelanggan_id
         WHERE p.unit_usaha_id = @unit
           AND p.kode_pelanggan IN (SELECT kode_semu FROM desa_tirta_migrasi.stg_pelanggan)) AS total_tujuan;
