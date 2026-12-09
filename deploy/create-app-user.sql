-- =====================================================================
-- User MySQL khusus aplikasi BUMDes Desa Tirta
-- Ganti GANTI_PASSWORD_KUAT sebelum menjalankan.
--
-- Jalankan sebagai root setelah impor database selesai.
-- Impor 01-09 tetap memakai root karena membutuhkan hak DDL.
-- =====================================================================

CREATE USER IF NOT EXISTS 'desa_tirta_app'@'localhost'
    IDENTIFIED BY 'GANTI_PASSWORD_KUAT';

GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW
    ON desa_tirta.* TO 'desa_tirta_app'@'localhost';

FLUSH PRIVILEGES;

-- Verifikasi:
-- SHOW GRANTS FOR 'desa_tirta_app'@'localhost';
--
-- Setelah itu ubah .env:
--   DB_USERNAME=desa_tirta_app
--   DB_PASSWORD=GANTI_PASSWORD_KUAT
--
-- Catatan:
-- View, stored procedure, dan trigger pada proyek ini memakai
-- DEFINER=root@localhost. Jika database dipindah ke server/managed MySQL
-- lain, pastikan definer tersebut ada atau buat ulang objek dengan definer
-- yang valid. Uji login dan satu transaksi setelah berpindah database.
