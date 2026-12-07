-- =====================================================================
-- DESA TIRTA APP - Kata sandi uji untuk pairing dengan Programmer (HANYA UNTUK LOKAL/DEV)
-- Mengatur satu kata sandi uji yang sama untuk semua akun dummy di tabel pengguna.
--   Kata sandi uji : rahasia123   (sama dengan akun uji pada dokumen Programmer, bagian 4.5)
--   Format hash    : bcrypt $2y$ (format yang dibaca Hash::check milik Laravel)
-- Contoh username: admin.platform1, pengelola.bd01, direktur.bd01, pemdes.bd01
-- JANGAN dijalankan di server produksi.
-- =====================================================================
USE desa_tirta;
UPDATE pengguna SET password_hash = '$2y$10$CavqNV70mKPW1vJrK4GRj.yg5wlbrG8Ao/IjO1X4UT3gsX4U0IjFO';
