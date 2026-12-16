-- =====================================================================
-- DESA TIRTA APP - Stored procedure untuk proses kritis (MySQL 8.0.16+)
-- Setiap proses kritis berjalan dalam SATU TRANSAKSI: semua langkah berhasil
-- atau semuanya dibatalkan (ROLLBACK), sehingga tidak ada data setengah jadi.
--
--   sp_catat_transaksi         transaksi + jurnal seimbang + audit log
--   sp_batalkan_transaksi      status batal + jurnal pembalik + audit log
--   sp_catat_pemakaian_tagihan pemakaian meter + tagihan dari tarif berlaku
--   sp_catat_pembayaran        pembayaran tagihan + transaksi + jurnal + lunas
--   sp_perbarui_status_tunggakan  NF15             penjadwal harian: belum_bayar -> menunggak
--   sp_buat_transaksi_inti     (internal)          dipanggil prosedur lain; JANGAN dipanggil
--                                                  langsung karena tidak membuka transaksi sendiri
--
-- Penomoran dibuat di dalam prosedur dengan mengunci baris BUMDes (FOR UPDATE),
-- sehingga dua pencatatan bersamaan pada BUMDes yang sama diurutkan, bukan bentrok.
-- Butuh klien yang mendukung DELIMITER (mysql CLI, MySQL Workbench, phpMyAdmin).
-- Jalankan: mysql -u root -p desa_tirta < 07_stored_procedure.sql
-- =====================================================================
USE desa_tirta;
-- PENTING: parameter dan variabel lokal stored procedure mewarisi collation
-- DEFAULT DATABASE saat procedure dibuat, bukan collation sesi. Karena itu
-- setiap parameter/variabel string di bawah diberi CHARACTER SET/COLLATE
-- eksplisit agar tetap utf8mb4_unicode_ci meskipun default database server
-- (misalnya MySQL 8 di Railway) adalah utf8mb4_0900_ai_ci. Tanpa ini muncul
-- error 1267 "Illegal mix of collations" saat procedure membandingkan kode
-- akun/jenis transaksi dengan kolom tabel yang ber-collation unicode_ci.
-- SET NAMES tetap dipakai agar literal di dalam body procedure konsisten.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
DELIMITER $$

DROP PROCEDURE IF EXISTS sp_buat_transaksi_inti$$
CREATE PROCEDURE sp_buat_transaksi_inti(
  IN  p_bumdes INT UNSIGNED, IN p_unit INT UNSIGNED, IN p_tanggal DATE, IN p_jenis VARCHAR(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  IN  p_akun_kode VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN p_kas_kode VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  IN  p_pelanggan INT UNSIGNED, IN p_produk INT UNSIGNED, IN p_jumlah DECIMAL(15,2),
  IN  p_keterangan VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN p_pencatat INT UNSIGNED,
  OUT o_transaksi INT UNSIGNED)
BEGIN
  DECLARE v_kode VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL;
  DECLARE v_akun INT UNSIGNED DEFAULT NULL;
  DECLARE v_kas INT UNSIGNED DEFAULT NULL;
  DECLARE v_kategori VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL;
  DECLARE v_is_kas TINYINT DEFAULT NULL;
  DECLARE v_prefix VARCHAR(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_seq INT;
  DECLARE v_nomor VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_jurnal INT UNSIGNED;

  -- kunci baris BUMDes: menyerialkan penomoran per BUMDes
  SELECT kode_bumdes INTO v_kode FROM bumdes WHERE bumdes_id = p_bumdes AND status = 'aktif' FOR UPDATE;
  IF v_kode IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BUMDes tidak ditemukan atau nonaktif';
  END IF;
  IF p_jenis NOT IN ('pemasukan','pengeluaran') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jenis transaksi harus pemasukan atau pengeluaran';
  END IF;
  IF p_jumlah IS NULL OR p_jumlah <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah transaksi harus lebih dari nol';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM unit_usaha WHERE unit_usaha_id = p_unit AND bumdes_id = p_bumdes AND status = 'aktif') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unit usaha tidak ditemukan pada BUMDes ini atau nonaktif';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pengguna g JOIN peran r ON r.peran_id = g.peran_id
                 WHERE g.pengguna_id = p_pencatat AND g.bumdes_id = p_bumdes AND g.status = 'aktif' AND r.kode_peran = 'PENGELOLA') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pencatat harus pengguna aktif berperan PENGELOLA pada BUMDes ini';
  END IF;
  IF p_pelanggan IS NOT NULL AND NOT EXISTS (SELECT 1 FROM pelanggan WHERE pelanggan_id = p_pelanggan AND bumdes_id = p_bumdes AND unit_usaha_id = p_unit) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pelanggan bukan milik unit usaha ini';
  END IF;
  IF p_produk IS NOT NULL AND NOT EXISTS (SELECT 1 FROM produk_layanan WHERE produk_id = p_produk AND bumdes_id = p_bumdes AND unit_usaha_id = p_unit) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Produk bukan milik unit usaha ini';
  END IF;

  SELECT a.akun_id, ka.nama_kategori INTO v_akun, v_kategori
    FROM akun a JOIN kategori_akun ka ON ka.kategori_akun_id = a.kategori_akun_id
   WHERE a.bumdes_id = p_bumdes AND a.kode_akun = p_akun_kode AND a.status = 'aktif';
  IF v_akun IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kode akun tidak ditemukan pada BUMDes ini';
  END IF;
  IF (p_jenis = 'pemasukan' AND v_kategori <> 'Pendapatan') OR (p_jenis = 'pengeluaran' AND v_kategori <> 'Beban') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Akun tidak sesuai jenis: pemasukan memakai akun Pendapatan, pengeluaran memakai akun Beban';
  END IF;
  SELECT akun_id, akun_kas INTO v_kas, v_is_kas FROM akun
   WHERE bumdes_id = p_bumdes AND kode_akun = p_kas_kode AND status = 'aktif';
  IF v_kas IS NULL OR v_is_kas <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Akun kas atau bank tidak valid';
  END IF;

  -- nomor transaksi: TRX-<kode BUMDes>-<yyyymm>-<urut 4 digit>
  SET v_prefix = CONCAT('TRX-', v_kode, '-', DATE_FORMAT(p_tanggal, '%Y%m'), '-');
  SELECT COALESCE(MAX(CAST(SUBSTRING(nomor_transaksi, CHAR_LENGTH(v_prefix) + 1) AS UNSIGNED)), 0) + 1 INTO v_seq
    FROM transaksi WHERE bumdes_id = p_bumdes AND nomor_transaksi LIKE CONCAT(v_prefix, '%');
  SET v_nomor = CONCAT(v_prefix, LPAD(v_seq, 4, '0'));

  INSERT INTO transaksi (bumdes_id, unit_usaha_id, nomor_transaksi, tanggal, jenis, akun_id, akun_kas_id,
                         pelanggan_id, produk_id, jumlah, keterangan, status, dicatat_oleh)
  VALUES (p_bumdes, p_unit, v_nomor, p_tanggal, p_jenis, v_akun, v_kas,
          p_pelanggan, p_produk, p_jumlah, p_keterangan, 'aktif', p_pencatat);
  SET o_transaksi = LAST_INSERT_ID();

  -- jurnal otomatis: pemasukan = debit kas, kredit pendapatan; pengeluaran = debit beban, kredit kas
  SET v_prefix = CONCAT('JRN-', v_kode, '-', DATE_FORMAT(p_tanggal, '%Y%m'), '-');
  SELECT COALESCE(MAX(CAST(SUBSTRING(nomor_jurnal, CHAR_LENGTH(v_prefix) + 1) AS UNSIGNED)), 0) + 1 INTO v_seq
    FROM jurnal WHERE bumdes_id = p_bumdes AND nomor_jurnal LIKE CONCAT(v_prefix, '%');
  INSERT INTO jurnal (bumdes_id, transaksi_id, nomor_jurnal, tanggal, jenis_jurnal, keterangan)
  VALUES (p_bumdes, o_transaksi, CONCAT(v_prefix, LPAD(v_seq, 4, '0')), p_tanggal, 'normal',
          CONCAT(UCASE(LEFT(p_jenis, 1)), SUBSTRING(p_jenis, 2), ' ', v_nomor));
  SET v_jurnal = LAST_INSERT_ID();
  IF p_jenis = 'pemasukan' THEN
    INSERT INTO jurnal_detail (jurnal_id, akun_id, debit, kredit) VALUES (v_jurnal, v_kas, p_jumlah, 0), (v_jurnal, v_akun, 0, p_jumlah);
  ELSE
    INSERT INTO jurnal_detail (jurnal_id, akun_id, debit, kredit) VALUES (v_jurnal, v_akun, p_jumlah, 0), (v_jurnal, v_kas, 0, p_jumlah);
  END IF;

  -- audit log
  INSERT INTO audit_log (bumdes_id, pengguna_id, unit_usaha_id, aksi, entitas, entitas_id, nilai_sesudah)
  VALUES (p_bumdes, p_pencatat, p_unit, 'BUAT', 'transaksi', o_transaksi,
          JSON_OBJECT('nomor_transaksi', v_nomor, 'jenis', p_jenis, 'jumlah', p_jumlah));
END$$

DROP PROCEDURE IF EXISTS sp_catat_transaksi$$
CREATE PROCEDURE sp_catat_transaksi(
  IN  p_bumdes INT UNSIGNED, IN p_unit INT UNSIGNED, IN p_tanggal DATE, IN p_jenis VARCHAR(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  IN  p_akun_kode VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN p_kas_kode VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  IN  p_pelanggan INT UNSIGNED, IN p_produk INT UNSIGNED, IN p_jumlah DECIMAL(15,2),
  IN  p_keterangan VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN p_pencatat INT UNSIGNED,
  OUT o_transaksi INT UNSIGNED)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
  START TRANSACTION;
  CALL sp_buat_transaksi_inti(p_bumdes, p_unit, p_tanggal, p_jenis, p_akun_kode, p_kas_kode,
                              p_pelanggan, p_produk, p_jumlah, p_keterangan, p_pencatat, o_transaksi);
  COMMIT;
END$$

DROP PROCEDURE IF EXISTS sp_batalkan_transaksi$$
CREATE PROCEDURE sp_batalkan_transaksi(
  IN p_transaksi INT UNSIGNED, IN p_alasan VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN p_pencatat INT UNSIGNED, IN p_tanggal DATE,
  OUT o_jurnal_pembalik INT UNSIGNED)
BEGIN
  DECLARE v_bumdes INT UNSIGNED DEFAULT NULL;
  DECLARE v_unit INT UNSIGNED;
  DECLARE v_status VARCHAR(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_tgl DATE;
  DECLARE v_nomor VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_kode VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_asal INT UNSIGNED DEFAULT NULL;
  DECLARE v_prefix VARCHAR(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_seq INT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  START TRANSACTION;
  SELECT bumdes_id, unit_usaha_id, status, tanggal, nomor_transaksi
    INTO v_bumdes, v_unit, v_status, v_tgl, v_nomor
    FROM transaksi WHERE transaksi_id = p_transaksi FOR UPDATE;
  IF v_bumdes IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi tidak ditemukan';
  END IF;
  IF v_status <> 'aktif' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi sudah dibatalkan';
  END IF;
  IF p_alasan IS NULL OR CHAR_LENGTH(TRIM(p_alasan)) = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Alasan pembatalan wajib diisi';
  END IF;
  IF p_tanggal < v_tgl THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tanggal pembatalan tidak boleh lebih awal dari tanggal transaksi';
  END IF;
  IF EXISTS (SELECT 1 FROM pembayaran WHERE transaksi_id = p_transaksi) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi ini adalah pembayaran tagihan dan tidak dapat dibatalkan lewat prosedur ini';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pengguna g JOIN peran r ON r.peran_id = g.peran_id
                 WHERE g.pengguna_id = p_pencatat AND g.bumdes_id = v_bumdes AND g.status = 'aktif' AND r.kode_peran = 'PENGELOLA') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pelaku pembatalan harus pengguna aktif berperan PENGELOLA pada BUMDes ini';
  END IF;

  SELECT kode_bumdes INTO v_kode FROM bumdes WHERE bumdes_id = v_bumdes FOR UPDATE;
  SELECT jurnal_id INTO v_asal FROM jurnal WHERE transaksi_id = p_transaksi AND jenis_jurnal = 'normal';
  IF v_asal IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jurnal asal transaksi tidak ditemukan';
  END IF;

  SET v_prefix = CONCAT('JRN-', v_kode, '-', DATE_FORMAT(p_tanggal, '%Y%m'), '-');
  SELECT COALESCE(MAX(CAST(SUBSTRING(nomor_jurnal, CHAR_LENGTH(v_prefix) + 1) AS UNSIGNED)), 0) + 1 INTO v_seq
    FROM jurnal WHERE bumdes_id = v_bumdes AND nomor_jurnal LIKE CONCAT(v_prefix, '%');
  INSERT INTO jurnal (bumdes_id, transaksi_id, nomor_jurnal, tanggal, jenis_jurnal, jurnal_asal_id, keterangan)
  VALUES (v_bumdes, p_transaksi, CONCAT(v_prefix, LPAD(v_seq, 4, '0')), p_tanggal, 'pembalik', v_asal,
          CONCAT('Jurnal pembalik ', v_nomor, ': ', p_alasan));
  SET o_jurnal_pembalik = LAST_INSERT_ID();
  -- jurnal pembalik: sisi debit dan kredit ditukar dari jurnal asal
  INSERT INTO jurnal_detail (jurnal_id, akun_id, debit, kredit)
  SELECT o_jurnal_pembalik, akun_id, kredit, debit FROM jurnal_detail WHERE jurnal_id = v_asal;

  UPDATE transaksi SET status = 'dibatalkan', alasan_pembatalan = p_alasan WHERE transaksi_id = p_transaksi;

  INSERT INTO audit_log (bumdes_id, pengguna_id, unit_usaha_id, aksi, entitas, entitas_id, nilai_sebelum, nilai_sesudah)
  VALUES (v_bumdes, p_pencatat, v_unit, 'BATAL', 'transaksi', p_transaksi,
          JSON_OBJECT('status', 'aktif'),
          JSON_OBJECT('status', 'dibatalkan', 'alasan_pembatalan', p_alasan));
  COMMIT;
END$$

DROP PROCEDURE IF EXISTS sp_catat_pemakaian_tagihan$$
CREATE PROCEDURE sp_catat_pemakaian_tagihan(
  IN p_pelanggan INT UNSIGNED, IN p_periode INT UNSIGNED, IN p_meter_awal INT, IN p_meter_akhir INT,
  IN p_tgl_catat DATE, IN p_pencatat INT UNSIGNED,
  OUT o_tagihan INT UNSIGNED)
BEGIN
  DECLARE v_unit INT UNSIGNED DEFAULT NULL;
  DECLARE v_kategori INT UNSIGNED DEFAULT NULL;
  DECLARE v_bumdes INT UNSIGNED DEFAULT NULL;
  DECLARE v_kode VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_unit_periode INT UNSIGNED DEFAULT NULL;
  DECLARE v_tahun SMALLINT;
  DECLARE v_bulan TINYINT;
  DECLARE v_jatuh_tempo DATE;
  DECLARE v_awal INT DEFAULT NULL;
  DECLARE v_tarif INT UNSIGNED DEFAULT NULL;
  DECLARE v_per_m3 DECIMAL(12,2);
  DECLARE v_tetap DECIMAL(12,2);
  DECLARE v_pemakaian INT UNSIGNED;
  DECLARE v_jumlah DECIMAL(15,2);
  DECLARE v_prefix VARCHAR(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_seq INT;
  DECLARE v_nomor VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  START TRANSACTION;
  SELECT unit_usaha_id, kategori_pelanggan_id, bumdes_id INTO v_unit, v_kategori, v_bumdes
    FROM pelanggan WHERE pelanggan_id = p_pelanggan AND status = 'aktif' FOR UPDATE;
  IF v_unit IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pelanggan tidak ditemukan atau nonaktif';
  END IF;
  IF v_kategori IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pelanggan belum memiliki kategori tarif';
  END IF;
  SELECT unit_usaha_id, tahun, bulan, tgl_jatuh_tempo INTO v_unit_periode, v_tahun, v_bulan, v_jatuh_tempo
    FROM periode_tagihan WHERE periode_id = p_periode;
  IF v_unit_periode IS NULL OR v_unit_periode <> v_unit THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Periode tidak ditemukan atau bukan milik unit usaha pelanggan';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pengguna g JOIN peran r ON r.peran_id = g.peran_id
                 WHERE g.pengguna_id = p_pencatat AND g.bumdes_id = v_bumdes AND g.status = 'aktif' AND r.kode_peran = 'PENGELOLA') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pencatat harus pengguna aktif berperan PENGELOLA pada BUMDes ini';
  END IF;
  IF EXISTS (SELECT 1 FROM pemakaian WHERE pelanggan_id = p_pelanggan AND periode_id = p_periode) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pemakaian pelanggan pada periode ini sudah tercatat';
  END IF;

  -- meter awal = meter akhir periode sebelumnya; pencatatan pertama wajib mengisi p_meter_awal
  SELECT pm.meter_akhir INTO v_awal
    FROM pemakaian pm JOIN periode_tagihan pr ON pr.periode_id = pm.periode_id
   WHERE pm.pelanggan_id = p_pelanggan AND (pr.tahun * 100 + pr.bulan) < (v_tahun * 100 + v_bulan)
   ORDER BY pr.tahun DESC, pr.bulan DESC LIMIT 1;
  IF v_awal IS NULL THEN
    IF p_meter_awal IS NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pencatatan pertama: meter awal wajib diisi';
    END IF;
    SET v_awal = p_meter_awal;
  ELSEIF p_meter_awal IS NOT NULL AND p_meter_awal <> v_awal THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Meter awal tidak sama dengan meter akhir periode sebelumnya';
  END IF;
  IF p_meter_akhir < v_awal THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Meter akhir tidak boleh lebih kecil dari meter awal';
  END IF;

  -- tarif yang berlaku pada akhir periode untuk kategori pelanggan
  SELECT tarif_id, tarif_per_m3, biaya_tetap INTO v_tarif, v_per_m3, v_tetap
    FROM tarif WHERE kategori_pelanggan_id = v_kategori
     AND berlaku_mulai <= LAST_DAY(STR_TO_DATE(CONCAT(v_tahun, '-', v_bulan, '-01'), '%Y-%m-%d'))
   ORDER BY berlaku_mulai DESC LIMIT 1;
  IF v_tarif IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Belum ada tarif yang berlaku untuk kategori pelanggan pada periode ini';
  END IF;

  INSERT INTO pemakaian (pelanggan_id, periode_id, meter_awal, meter_akhir, tgl_catat)
  VALUES (p_pelanggan, p_periode, v_awal, p_meter_akhir, p_tgl_catat);
  SET v_pemakaian = LAST_INSERT_ID();
  SET v_jumlah = v_tetap + (p_meter_akhir - v_awal) * v_per_m3;

  SELECT kode_bumdes INTO v_kode FROM bumdes WHERE bumdes_id = v_bumdes FOR UPDATE;
  SET v_prefix = CONCAT('TGH-', v_kode, '-', v_tahun, LPAD(v_bulan, 2, '0'), '-');
  SELECT COALESCE(MAX(CAST(SUBSTRING(nomor_tagihan, CHAR_LENGTH(v_prefix) + 1) AS UNSIGNED)), 0) + 1 INTO v_seq
    FROM tagihan WHERE nomor_tagihan LIKE CONCAT(v_prefix, '%');
  SET v_nomor = CONCAT(v_prefix, LPAD(v_seq, 4, '0'));
  INSERT INTO tagihan (pemakaian_id, tarif_id, nomor_tagihan, jumlah_tagihan, status)
  VALUES (v_pemakaian, v_tarif, v_nomor, v_jumlah,
          IF(v_jatuh_tempo < CURRENT_DATE, 'menunggak', 'belum_bayar'));
  SET o_tagihan = LAST_INSERT_ID();

  INSERT INTO audit_log (bumdes_id, pengguna_id, unit_usaha_id, aksi, entitas, entitas_id, nilai_sesudah)
  VALUES (v_bumdes, p_pencatat, v_unit, 'BUAT', 'tagihan', o_tagihan,
          JSON_OBJECT('nomor_tagihan', v_nomor, 'pemakaian_m3', p_meter_akhir - v_awal, 'jumlah_tagihan', v_jumlah));
  COMMIT;
END$$

DROP PROCEDURE IF EXISTS sp_catat_pembayaran$$
CREATE PROCEDURE sp_catat_pembayaran(
  IN p_tagihan INT UNSIGNED, IN p_tgl_bayar DATE, IN p_kas_kode VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN p_pencatat INT UNSIGNED,
  OUT o_pembayaran INT UNSIGNED)
BEGIN
  DECLARE v_status VARCHAR(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL;
  DECLARE v_jumlah DECIMAL(15,2);
  DECLARE v_nomor_tagihan VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_pelanggan INT UNSIGNED;
  DECLARE v_unit INT UNSIGNED;
  DECLARE v_bumdes INT UNSIGNED;
  DECLARE v_tgl_catat DATE;
  DECLARE v_kode VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_trx INT UNSIGNED;
  DECLARE v_prefix VARCHAR(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_seq INT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  START TRANSACTION;
  -- kunci baris tagihan: dua kasir tidak bisa membayar tagihan yang sama bersamaan (A7)
  SELECT status, jumlah_tagihan, nomor_tagihan INTO v_status, v_jumlah, v_nomor_tagihan
    FROM tagihan WHERE tagihan_id = p_tagihan FOR UPDATE;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tagihan tidak ditemukan';
  END IF;
  IF v_status = 'lunas' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tagihan sudah lunas: pembayaran hanya sekali (A7)';
  END IF;
  SELECT pm.pelanggan_id, pr.unit_usaha_id, u.bumdes_id, pm.tgl_catat
    INTO v_pelanggan, v_unit, v_bumdes, v_tgl_catat
    FROM tagihan t
    JOIN pemakaian pm      ON pm.pemakaian_id = t.pemakaian_id
    JOIN periode_tagihan pr ON pr.periode_id = pm.periode_id
    JOIN unit_usaha u      ON u.unit_usaha_id = pr.unit_usaha_id
   WHERE t.tagihan_id = p_tagihan;
  IF p_tgl_bayar < v_tgl_catat THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tanggal bayar tidak boleh lebih awal dari tanggal pencatatan meter';
  END IF;

  -- transaksi pemasukan ke akun 4103 Pendapatan Air Bersih (pemetaan bagian 3.4)
  CALL sp_buat_transaksi_inti(v_bumdes, v_unit, p_tgl_bayar, 'pemasukan', '4103', p_kas_kode,
                              v_pelanggan, NULL, v_jumlah, CONCAT('Pembayaran tagihan ', v_nomor_tagihan),
                              p_pencatat, v_trx);

  -- nomor bukti bayar: BYR-<kode BUMDes>-<yyyymm>-<urut>
  SELECT kode_bumdes INTO v_kode FROM bumdes WHERE bumdes_id = v_bumdes;
  SET v_prefix = CONCAT('BYR-', v_kode, '-', DATE_FORMAT(p_tgl_bayar, '%Y%m'), '-');
  SELECT COALESCE(MAX(CAST(SUBSTRING(nomor_bukti, CHAR_LENGTH(v_prefix) + 1) AS UNSIGNED)), 0) + 1 INTO v_seq
    FROM pembayaran WHERE nomor_bukti LIKE CONCAT(v_prefix, '%');
  INSERT INTO pembayaran (tagihan_id, transaksi_id, dicatat_oleh, nomor_bukti, tgl_bayar, jumlah_bayar)
  VALUES (p_tagihan, v_trx, p_pencatat, CONCAT(v_prefix, LPAD(v_seq, 4, '0')), p_tgl_bayar, v_jumlah);
  SET o_pembayaran = LAST_INSERT_ID();

  UPDATE tagihan SET status = 'lunas' WHERE tagihan_id = p_tagihan;

  INSERT INTO audit_log (bumdes_id, pengguna_id, unit_usaha_id, aksi, entitas, entitas_id, nilai_sesudah)
  VALUES (v_bumdes, p_pencatat, v_unit, 'BUAT', 'pembayaran', o_pembayaran,
          JSON_OBJECT('nomor_tagihan', v_nomor_tagihan, 'jumlah', v_jumlah, 'transaksi_id', v_trx));
  COMMIT;
END$$

DROP PROCEDURE IF EXISTS sp_perbarui_status_tunggakan$$
CREATE PROCEDURE sp_perbarui_status_tunggakan(OUT o_jumlah INT)
BEGIN
  -- dipanggil penjadwal harian (NF15): tagihan lewat jatuh tempo menjadi menunggak
  UPDATE tagihan t
    JOIN pemakaian pm       ON pm.pemakaian_id = t.pemakaian_id
    JOIN periode_tagihan p  ON p.periode_id = pm.periode_id
     SET t.status = 'menunggak'
   WHERE t.status = 'belum_bayar' AND p.tgl_jatuh_tempo < CURRENT_DATE;
  SET o_jumlah = ROW_COUNT();
END$$

DELIMITER ;
