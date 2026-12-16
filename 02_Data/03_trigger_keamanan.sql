-- =====================================================================
-- DESA TIRTA APP - Trigger pengaman (OPSIONAL, jalankan setelah 02_data_dummy.sql)
-- Menegakkan aturan yang tidak bisa dipaksa oleh PK/FK/CHECK saja:
--   K2 : audit_log hanya INSERT (tidak bisa UPDATE/DELETE)
--   A3      : transaksi dan jurnal tidak dihapus permanen; transaksi tidak boleh
--             diubah nominalnya (batalkan lalu catat ulang)
--   K3 : akun pada baris jurnal harus milik BUMDes yang sama dengan jurnalnya
-- Catatan: butuh klien yang mendukung perintah DELIMITER (mysql CLI, MySQL Workbench,
-- phpMyAdmin). Jalankan: mysql -u root -p desa_tirta < 03_trigger_keamanan.sql
-- =====================================================================
USE desa_tirta;
DELIMITER $$

CREATE TRIGGER trg_audit_log_bu BEFORE UPDATE ON audit_log FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_log bersifat append-only: UPDATE ditolak';
END$$

CREATE TRIGGER trg_audit_log_bd BEFORE DELETE ON audit_log FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_log bersifat append-only: DELETE ditolak';
END$$

CREATE TRIGGER trg_transaksi_bd BEFORE DELETE ON transaksi FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi tidak boleh dihapus: ubah status menjadi dibatalkan';
END$$

CREATE TRIGGER trg_transaksi_bu BEFORE UPDATE ON transaksi FOR EACH ROW
BEGIN
  IF OLD.status = 'dibatalkan' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi yang sudah dibatalkan tidak boleh diubah';
  END IF;
  IF OLD.jumlah <> NEW.jumlah OR OLD.akun_id <> NEW.akun_id OR OLD.akun_kas_id <> NEW.akun_kas_id
     OR OLD.jenis <> NEW.jenis OR OLD.tanggal <> NEW.tanggal OR OLD.bumdes_id <> NEW.bumdes_id THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nominal, akun, jenis, dan tanggal transaksi tidak boleh diubah: batalkan lalu catat ulang';
  END IF;
END$$

CREATE TRIGGER trg_jurnal_bd BEFORE DELETE ON jurnal FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jurnal tidak boleh dihapus: gunakan jurnal pembalik';
END$$

CREATE TRIGGER trg_jurnal_detail_bd BEFORE DELETE ON jurnal_detail FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Baris jurnal tidak boleh dihapus: gunakan jurnal pembalik';
END$$

CREATE TRIGGER trg_jurnal_detail_bu BEFORE UPDATE ON jurnal_detail FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Baris jurnal tidak boleh diubah: gunakan jurnal pembalik';
END$$

CREATE TRIGGER trg_jurnal_detail_bi BEFORE INSERT ON jurnal_detail FOR EACH ROW
BEGIN
  DECLARE v_bumdes_jurnal INT UNSIGNED;
  DECLARE v_bumdes_akun INT UNSIGNED;
  SELECT bumdes_id INTO v_bumdes_jurnal FROM jurnal WHERE jurnal_id = NEW.jurnal_id;
  SELECT bumdes_id INTO v_bumdes_akun   FROM akun   WHERE akun_id   = NEW.akun_id;
  IF v_bumdes_jurnal <> v_bumdes_akun THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Akun pada baris jurnal harus milik BUMDes yang sama (isolasi tenant)';
  END IF;
END$$

DELIMITER ;
