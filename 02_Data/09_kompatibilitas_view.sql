-- =====================================================================
-- LAPISAN KOMPATIBILITAS BACA (COMPATIBILITY VIEWS)
-- ---------------------------------------------------------------------
-- Aplikasi Laravel lama membaca nama tabel/kolom versi SQLite. Agar seluruh
-- modul baca (dashboard, daftar, laporan, audit) tetap berjalan tanpa
-- menduplikasi data, nama lama dipetakan sebagai VIEW read-only di atas
-- skema resmi MySQL `desa_tirta`.
--
-- Catatan:
--  * VIEW di sini hanya untuk BACA. Semua operasi tulis aplikasi diarahkan
--    ke tabel resmi melalui model/query baru.
--  * Setiap view menyertakan kolom `bumdes_code` untuk isolasi tenant.
-- =====================================================================
USE desa_tirta;

-- Pastikan collation literal sama dengan collation kolom (utf8mb4_unicode_ci),
-- agar CASE/literal di dalam view tidak memicu "Illegal mix of collations".
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Profil BUMDes
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW bumdes_profiles AS
SELECT
    b.bumdes_id                                   AS id,
    b.kode_bumdes,
    b.kode_bumdes                                 AS bumdes_code,
    b.nama_bumdes,
    CONCAT('BUMDes ', b.desa)                     AS tagline,
    COALESCE((
        SELECT p.nama_lengkap
        FROM pengguna p
        JOIN peran r ON r.peran_id = p.peran_id
        WHERE p.bumdes_id = b.bumdes_id AND r.kode_peran = 'DIREKTUR'
        ORDER BY p.pengguna_id LIMIT 1
    ), 'Belum diatur')                            AS direktur_utama,
    b.desa                                        AS nama_desa,
    b.kecamatan,
    b.kabupaten,
    CONCAT(
        IF(b.desa LIKE 'Desa %', b.desa, CONCAT('Desa ', b.desa)),
        ', ', b.kabupaten, ', ', b.provinsi
    )                                             AS alamat,
    b.no_telepon                                  AS kontak,
    COALESCE((
        SELECT p.email
        FROM pengguna p
        JOIN peran r ON r.peran_id = p.peran_id
        WHERE p.bumdes_id = b.bumdes_id AND r.kode_peran = 'PENGELOLA'
        ORDER BY p.pengguna_id LIMIT 1
    ), '')                                        AS email,
    NULL                                          AS logo_path,
    NULL                                          AS nomor_perdes,
    YEAR(b.tgl_daftar)                            AS tahun_berdiri,
    (SELECT COUNT(*) FROM unit_usaha u WHERE u.bumdes_id = b.bumdes_id) AS jumlah_unit_usaha,
    100.0                                         AS skor_kepatuhan,
    NULL                                          AS nomor_ahu,
    NULL                                          AS nib,
    NULL                                          AS kbli,
    CASE b.status WHEN 'aktif' THEN 'Aktif Beroperasi Penuh' ELSE 'Nonaktif' END AS status_badan_hukum,
    COALESCE((
        SELECT p.nama_lengkap
        FROM pengguna p
        JOIN peran r ON r.peran_id = p.peran_id
        WHERE p.bumdes_id = b.bumdes_id AND r.kode_peran = 'PENGELOLA'
        ORDER BY p.pengguna_id LIMIT 1
    ), 'Belum diatur')                            AS nama_pengelola,
    COALESCE((
        SELECT p.username
        FROM pengguna p
        JOIN peran r ON r.peran_id = p.peran_id
        WHERE p.bumdes_id = b.bumdes_id AND r.kode_peran = 'PENGELOLA'
        ORDER BY p.pengguna_id LIMIT 1
    ), '-')                                       AS username_pengelola,
    'Pengelola BUMDes'                            AS jabatan_pengelola,
    'Sistem'                                      AS updated_by,
    b.created_at,
    b.created_at                                  AS updated_at
FROM bumdes b;

-- ---------------------------------------------------------------------
-- Unit usaha
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW unit_usahas AS
SELECT
    u.unit_usaha_id                               AS id,
    b.kode_bumdes                                 AS bumdes_code,
    b.kode_bumdes                                 AS bumdes_kode,
    CONCAT('UNT-', LPAD(u.unit_usaha_id, 3, '0')) AS kode_unit,
    u.nama_unit,
    j.nama_jenis                                  AS kategori,
    CONCAT(j.nama_jenis, ' • ', u.status)         AS keterangan_singkat,
    COALESCE((
        SELECT p.nama_lengkap
        FROM pengguna p
        JOIN peran r ON r.peran_id = p.peran_id
        WHERE p.bumdes_id = u.bumdes_id AND r.kode_peran = 'PENGELOLA'
        ORDER BY p.pengguna_id LIMIT 1
    ), 'Belum diatur')                            AS penanggung_jawab,
    'Pengelola Unit'                              AS jabatan_pj,
    CASE j.nama_jenis
        WHEN 'Air Bersih' THEN 'water_voc'
        WHEN 'Perdagangan' THEN 'storefront'
        WHEN 'Pariwisata' THEN 'forest'
        WHEN 'Penyewaan' THEN 'agriculture'
        WHEN 'Pertanian' THEN 'warehouse'
        ELSE 'store'
    END                                           AS ikon,
    u.status,
    u.tgl_mulai                                   AS tanggal_dibuat,
    u.created_at,
    u.created_at                                  AS updated_at,
    j.deskripsi                                   AS deskripsi_operasional,
    CASE WHEN EXISTS (
        SELECT 1 FROM unit_template ut WHERE ut.unit_usaha_id = u.unit_usaha_id
    ) THEN 1 ELSE 0 END                           AS use_subscription_template,
    CASE WHEN j.nama_jenis = 'Air Bersih' THEN 1 ELSE 0 END AS pasang_struktur_meteran,
    u.nama_unit                                   AS nama_singkat,
    'primary'                                     AS warna_ikon,
    CASE WHEN u.status = 'aktif' THEN 1 ELSE 0 END AS status_aktif
FROM unit_usaha u
JOIN jenis_usaha j ON j.jenis_usaha_id = u.jenis_usaha_id
JOIN bumdes b ON b.bumdes_id = u.bumdes_id;

-- ---------------------------------------------------------------------
-- Pelanggan
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW master_pelanggans AS
SELECT
    p.pelanggan_id                                AS id,
    b.kode_bumdes                                 AS bumdes_code,
    b.kode_bumdes                                 AS bumdes_kode,
    CASE WHEN j.nama_jenis = 'Air Bersih' THEN 'pam'
         ELSE CONCAT('unit-', u.unit_usaha_id) END AS unit_kode,
    p.kode_pelanggan,
    CONCAT('MTR-', LPAD(p.pelanggan_id, 5, '0'))  AS no_meteran,
    p.nama_pelanggan,
    COALESCE(p.alamat, '')                        AS keterangan_identitas,
    UPPER(LEFT(COALESCE(p.nama_pelanggan, 'PL'), 2)) AS inisial,
    CASE WHEN k.nama_kategori LIKE '%Fasilitas%'
           OR p.nama_pelanggan LIKE '%Masjid%'
           OR p.nama_pelanggan LIKE '%Sekolah%'
         THEN 1 ELSE 0 END                        AS is_institusi_sosial,
    p.no_telepon,
    COALESCE(p.alamat, '')                        AS alamat_domisili,
    CASE
        WHEN k.nama_kategori LIKE '%Usaha%' THEN 'niaga'
        WHEN k.nama_kategori LIKE '%Fasilitas%' THEN 'sosial'
        ELSE 'rt'
    END                                           AS golongan_kode,
    COALESCE(k.nama_kategori, 'Rumah Tangga')     AS golongan_nama,
    CONCAT('Rp ', FORMAT(COALESCE((
        SELECT t.tarif_per_m3 FROM tarif t
        WHERE t.kategori_pelanggan_id = p.kategori_pelanggan_id
        ORDER BY t.berlaku_mulai DESC LIMIT 1
    ), 0), 0), ' / m³')                           AS tarif_label,
    p.status,
    p.created_at,
    p.created_at                                  AS updated_at,
    p.unit_usaha_id,
    NULL                                          AS nik,
    ''                                            AS rt_rw,
    'LAINNYA'                                     AS dusun_key,
    'Lainnya'                                     AS dusun_nama,
    COALESCE((
        SELECT pm.meter_akhir FROM pemakaian pm
        WHERE pm.pelanggan_id = p.pelanggan_id
        ORDER BY pm.pemakaian_id DESC LIMIT 1
    ), 0)                                         AS meter_akhir,
    'normal'                                      AS meter_status,
    0                                             AS is_sealed
FROM pelanggan p
JOIN unit_usaha u ON u.unit_usaha_id = p.unit_usaha_id
JOIN jenis_usaha j ON j.jenis_usaha_id = u.jenis_usaha_id
JOIN bumdes b ON b.bumdes_id = p.bumdes_id
LEFT JOIN kategori_pelanggan k ON k.kategori_pelanggan_id = p.kategori_pelanggan_id;

-- ---------------------------------------------------------------------
-- Produk & layanan
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW master_produks AS
SELECT
    pl.produk_id                                  AS id,
    b.kode_bumdes                                 AS bumdes_code,
    b.kode_bumdes                                 AS bumdes_kode,
    CASE WHEN j.nama_jenis = 'Air Bersih' THEN 'pam'
         ELSE CONCAT('unit-', u.unit_usaha_id) END AS unit_kode,
    pl.kode_produk,
    pl.nama_produk,
    ''                                            AS spesifikasi,
    'Umum'                                        AS kategori_komoditas,
    pl.harga_standar                               AS harga_satuan,
    0                                             AS stok_gudang,
    pl.satuan,
    pl.status,
    NOW()                                         AS created_at,
    NOW()                                         AS updated_at
FROM produk_layanan pl
JOIN unit_usaha u ON u.unit_usaha_id = pl.unit_usaha_id
JOIN jenis_usaha j ON j.jenis_usaha_id = u.jenis_usaha_id
JOIN bumdes b ON b.bumdes_id = pl.bumdes_id
WHERE pl.jenis = 'barang';

CREATE OR REPLACE VIEW master_layanans AS
SELECT
    pl.produk_id                                  AS id,
    b.kode_bumdes                                 AS bumdes_code,
    b.kode_bumdes                                 AS bumdes_kode,
    CASE WHEN j.nama_jenis = 'Air Bersih' THEN 'pam'
         ELSE CONCAT('unit-', u.unit_usaha_id) END AS unit_kode,
    pl.kode_produk                                AS kode_layanan,
    pl.nama_produk                                AS nama_layanan,
    ''                                            AS deskripsi_tarif,
    CONCAT('Rp ', FORMAT(pl.harga_standar, 0))     AS skema_tarif,
    ''                                            AS biaya_administrasi,
    pl.status,
    NOW()                                         AS created_at,
    NOW()                                         AS updated_at
FROM produk_layanan pl
JOIN unit_usaha u ON u.unit_usaha_id = pl.unit_usaha_id
JOIN jenis_usaha j ON j.jenis_usaha_id = u.jenis_usaha_id
JOIN bumdes b ON b.bumdes_id = pl.bumdes_id
WHERE pl.jenis = 'jasa';

-- ---------------------------------------------------------------------
-- Katalog gabungan (master_data): pelanggan + produk + layanan
-- Dipakai modul katalog layanan & form master data lama.
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW master_data AS
SELECT
    p.pelanggan_id                                AS id,
    b.kode_bumdes                                 AS bumdes_code,
    p.unit_usaha_id,
    'pelanggan'                                   AS category,
    p.kode_pelanggan                              AS code,
    p.nama_pelanggan                              AS name,
    COALESCE(p.alamat, '')                        AS description,
    p.no_telepon                                  AS phone,
    COALESCE(k.nama_kategori, 'Rumah Tangga')     AS tarif_group,
    CONCAT('MTR-', LPAD(p.pelanggan_id, 5, '0')) COLLATE utf8mb4_unicode_ci AS meter_number,
    COALESCE(p.alamat, '')                        AS address,
    COALESCE((
        SELECT t.tarif_per_m3 FROM tarif t
        WHERE t.kategori_pelanggan_id = p.kategori_pelanggan_id
        ORDER BY t.berlaku_mulai DESC LIMIT 1
    ), 0)                                         AS price,
    'm3'                                          AS unit,
    0                                             AS min_stock,
    0                                             AS service_fee,
    0                                             AS admin_fee,
    'bulanan'                                     AS billing_cycle,
    p.status                                      AS status,
    0                                             AS is_draft,
    NULL                                          AS extra_metadata,
    NULL                                          AS created_by,
    p.created_at,
    p.created_at                                  AS updated_at,
    NULL                                          AS deleted_at
FROM pelanggan p
JOIN bumdes b ON b.bumdes_id = p.bumdes_id
LEFT JOIN kategori_pelanggan k ON k.kategori_pelanggan_id = p.kategori_pelanggan_id

UNION ALL

SELECT
    pl.produk_id                                  AS id,
    b.kode_bumdes                                 AS bumdes_code,
    pl.unit_usaha_id,
    CASE pl.jenis WHEN 'barang' THEN 'produk' ELSE 'layanan' END AS category,
    pl.kode_produk                                AS code,
    pl.nama_produk                                AS name,
    ''                                            AS description,
    NULL                                          AS phone,
    pl.jenis                                      AS tarif_group,
    NULL                                          AS meter_number,
    NULL                                          AS address,
    pl.harga_standar                              AS price,
    pl.satuan                                     AS unit,
    0                                             AS min_stock,
    0                                             AS service_fee,
    0                                             AS admin_fee,
    'bulanan'                                     AS billing_cycle,
    pl.status                                     AS status,
    0                                             AS is_draft,
    NULL                                          AS extra_metadata,
    NULL                                          AS created_by,
    NOW()                                         AS created_at,
    NOW()                                         AS updated_at,
    NULL                                          AS deleted_at
FROM produk_layanan pl
JOIN bumdes b ON b.bumdes_id = pl.bumdes_id;

-- ---------------------------------------------------------------------
-- Akun keuangan
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW akun_keuangans AS
SELECT
    a.akun_id                                     AS id,
    b.kode_bumdes                                 AS bumdes_code,
    a.kode_akun,
    a.nama_akun,
    CASE ka.nama_kategori
        WHEN 'Pendapatan' THEN 'in'
        WHEN 'Beban' THEN 'out'
        WHEN 'Kewajiban' THEN 'out'
        ELSE 'in'
    END                                           AS jenis_arus,
    NOW()                                         AS created_at,
    NOW()                                         AS updated_at,
    a.nama_akun                                   AS nama_akun_jurnal,
    ka.nama_kategori                              AS kategori_akun
FROM akun a
JOIN kategori_akun ka ON ka.kategori_akun_id = a.kategori_akun_id
JOIN bumdes b ON b.bumdes_id = a.bumdes_id;

CREATE OR REPLACE VIEW daftar_akuns AS
SELECT
    a.akun_id                                     AS id,
    b.kode_bumdes                                 AS bumdes_code,
    LEFT(a.kode_akun, 1)                          AS category,
    a.kode_akun                                   AS code,
    a.nama_akun                                   AS name,
    ka.nama_kategori                              AS sub_category,
    ka.saldo_normal                               AS normal_balance,
    (SELECT COUNT(*) FROM jurnal_detail d WHERE d.akun_id = a.akun_id) AS journal_usage_count,
    UPPER(a.status)                               AS status,
    0                                             AS is_system_locked,
    1                                             AS is_kemendesa_compliant,
    NULL                                          AS description,
    a.akun_id                                     AS sort_order,
    NOW()                                         AS created_at,
    NOW()                                         AS updated_at
FROM akun a
JOIN kategori_akun ka ON ka.kategori_akun_id = a.kategori_akun_id
JOIN bumdes b ON b.bumdes_id = a.bumdes_id;

-- ---------------------------------------------------------------------
-- Transaksi keuangan
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW transaksi_keuangans AS
SELECT
    t.transaksi_id                                AS id,
    b.kode_bumdes                                 AS bumdes_code,
    t.nomor_transaksi,
    CAST(t.tanggal AS DATETIME)                   AS tanggal_transaksi,
    t.unit_usaha_id,
    t.akun_id                                     AS akun_keuangan_id,
    CASE t.jenis WHEN 'pemasukan' THEN 'in' ELSE 'out' END AS jenis_arus,
    t.keterangan                                  AS uraian,
    t.jumlah                                      AS nominal,
    pg.nama_lengkap                               AS pencatat_nama,
    r.nama_peran                                  AS pencatat_jabatan,
    CASE t.status WHEN 'aktif' THEN 'success' ELSE 'voided' END AS status,
    t.alasan_pembatalan,
    NULL                                          AS dibatalkan_oleh,
    NULL                                          AS dibatalkan_pada,
    t.created_at,
    t.created_at                                  AS updated_at,
    (SELECT j.nomor_jurnal FROM jurnal j
     WHERE j.transaksi_id = t.transaksi_id AND j.jenis_jurnal = 'normal'
     ORDER BY j.jurnal_id LIMIT 1)                AS nomor_jurnal,
    NULL                                          AS nomor_kuitansi,
    NULL                                          AS metode_pembayaran,
    pl.nama_pelanggan                             AS pelanggan_nama,
    pl.kode_pelanggan                             AS pelanggan_kode,
    NULL                                          AS lampiran_nama,
    NULL                                          AS lampiran_keterangan,
    NULL                                          AS lampiran_validasi,
    NULL                                          AS lampiran_path,
    b.kode_bumdes                                 AS pencatat_kode,
    b.desa                                        AS pencatat_lokasi,
    b.nama_bumdes                                 AS badan_usaha,
    NULL                                          AS void_reference,
    t.alasan_pembatalan                           AS void_reason
FROM transaksi t
JOIN bumdes b ON b.bumdes_id = t.bumdes_id
JOIN pengguna pg ON pg.pengguna_id = t.dicatat_oleh
JOIN peran r ON r.peran_id = pg.peran_id
LEFT JOIN pelanggan pl ON pl.pelanggan_id = t.pelanggan_id;

CREATE OR REPLACE VIEW transaksi_jurnals AS
SELECT
    jd.jurnal_detail_id                           AS id,
    b.kode_bumdes                                 AS bumdes_code,
    j.transaksi_id                                AS transaksi_keuangan_id,
    jd.jurnal_detail_id                           AS urutan,
    CASE WHEN jd.debit > 0 THEN 'debit' ELSE 'kredit' END AS posisi,
    a.kode_akun,
    a.nama_akun,
    j.keterangan                                  AS sub_keterangan,
    jd.debit,
    jd.kredit,
    j.created_at,
    j.created_at                                  AS updated_at
FROM jurnal_detail jd
JOIN jurnal j ON j.jurnal_id = jd.jurnal_id
JOIN akun a ON a.akun_id = jd.akun_id
JOIN bumdes b ON b.bumdes_id = j.bumdes_id;

-- ---------------------------------------------------------------------
-- Tagihan layanan air (gabungan tagihan + pemakaian + pembayaran)
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW tagihan_layanans AS
SELECT
    t.tagihan_id                                  AS id,
    b.kode_bumdes                                 AS bumdes_code,
    pr.unit_usaha_id,
    pm.pelanggan_id                               AS master_pelanggan_id,
    CONCAT(pr.tahun, '-', LPAD(pr.bulan, 2, '0')) AS periode,
    t.nomor_tagihan                               AS nomor_invoice,
    pm.meter_awal,
    pm.meter_akhir,
    (pm.meter_akhir - pm.meter_awal)              AS volume,
    ((pm.meter_akhir - pm.meter_awal) * tr.tarif_per_m3) AS blok1_total,
    0                                             AS blok2_total,
    tr.biaya_tetap,
    0                                             AS denda,
    t.jumlah_tagihan                              AS total,
    pr.tgl_jatuh_tempo                            AS jatuh_tempo,
    'posted'                                      AS status,
    NULL                                          AS created_by,
    pb.transaksi_id                               AS transaksi_keuangan_id,
    t.created_at                                  AS posted_at,
    t.created_at,
    t.created_at                                  AS updated_at,
    CASE WHEN pb.pembayaran_id IS NOT NULL THEN CAST(pb.tgl_bayar AS DATETIME) ELSE NULL END AS paid_at,
    CASE WHEN pb.pembayaran_id IS NOT NULL THEN 'CASH' ELSE NULL END AS payment_method,
    CASE WHEN pb.pembayaran_id IS NOT NULL THEN 'Kas' ELSE NULL END AS payment_account,
    NULL                                          AS payment_note,
    pb.jumlah_bayar                               AS paid_amount
FROM tagihan t
JOIN pemakaian pm ON pm.pemakaian_id = t.pemakaian_id
JOIN periode_tagihan pr ON pr.periode_id = pm.periode_id
JOIN pelanggan pl ON pl.pelanggan_id = pm.pelanggan_id
JOIN bumdes b ON b.bumdes_id = pl.bumdes_id
JOIN tarif tr ON tr.tarif_id = t.tarif_id
LEFT JOIN pembayaran pb ON pb.tagihan_id = t.tagihan_id;

-- ---------------------------------------------------------------------
-- Jurnal otomatis
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW jurnal_otomatis AS
SELECT
    j.jurnal_id                                   AS id,
    b.kode_bumdes                                 AS bumdes_code,
    j.nomor_jurnal                                AS journal_number,
    j.tanggal                                     AS journal_date,
    TIME(j.created_at)                            AS journal_time,
    DATE_FORMAT(j.tanggal, '%Y-%m')               AS period_code,
    t.nomor_transaksi                             AS source_transaction_number,
    u.nama_unit                                   AS unit_usaha,
    j.keterangan                                  AS description,
    NULL                                          AS sub_description,
    UPPER(j.jenis_jurnal)                         AS entry_type,
    (SELECT j2.nomor_jurnal FROM jurnal j2 WHERE j2.jurnal_id = j.jurnal_asal_id) AS reversed_journal_number,
    (SELECT COALESCE(SUM(d.debit), 0) FROM jurnal_detail d WHERE d.jurnal_id = j.jurnal_id) AS total_debit,
    (SELECT COALESCE(SUM(d.kredit), 0) FROM jurnal_detail d WHERE d.jurnal_id = j.jurnal_id) AS total_credit,
    CASE j.jenis_jurnal WHEN 'pembalik' THEN 'REVERSED' ELSE 'BALANCED' END AS status,
    'MySQL View'                                  AS posting_engine,
    SHA2(CONCAT(j.jurnal_id, ':', j.nomor_jurnal, ';', j.tanggal), 256) AS audit_hash,
    NULL                                          AS audit_note,
    100                                           AS sort_order,
    j.created_at,
    j.created_at                                  AS updated_at
FROM jurnal j
JOIN transaksi t ON t.transaksi_id = j.transaksi_id
JOIN unit_usaha u ON u.unit_usaha_id = t.unit_usaha_id
JOIN bumdes b ON b.bumdes_id = j.bumdes_id;

CREATE OR REPLACE VIEW jurnal_otomatis_details AS
SELECT
    jd.jurnal_detail_id                           AS id,
    b.kode_bumdes                                 AS bumdes_code,
    jd.jurnal_id                                  AS jurnal_otomatis_id,
    jd.jurnal_detail_id                           AS line_order,
    a.kode_akun                                   AS account_code,
    a.nama_akun                                   AS account_name,
    NULL                                          AS account_sub_info,
    ka.nama_kategori                              AS classification,
    jd.debit,
    jd.kredit,
    j.created_at,
    j.created_at                                  AS updated_at
FROM jurnal_detail jd
JOIN jurnal j ON j.jurnal_id = jd.jurnal_id
JOIN akun a ON a.akun_id = jd.akun_id
JOIN kategori_akun ka ON ka.kategori_akun_id = a.kategori_akun_id
JOIN bumdes b ON b.bumdes_id = j.bumdes_id;

-- ---------------------------------------------------------------------
-- Audit log
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW audit_logs AS
SELECT
    a.audit_id                                    AS id,
    COALESCE(b.kode_bumdes, 'PLATFORM')           AS bumdes_code,
    CONCAT('AUD-', LPAD(a.audit_id, 5, '0'))       AS log_code,
    DATE(a.waktu)                                 AS logged_date,
    TIME(a.waktu)                                 AS logged_time,
    a.pengguna_id                                 AS actor_key,
    pg.nama_lengkap                               AS actor_name,
    r.nama_peran                                  AS actor_role,
    UPPER(LEFT(pg.nama_lengkap, 2))               AS actor_initials,
    a.ip_address                                  AS actor_ip,
    CASE a.aksi
        WHEN 'BATAL' THEN 'void'
        WHEN 'BUAT' THEN 'created'
        WHEN 'UBAH' THEN 'updated'
        WHEN 'LOGIN' THEN 'login'
        WHEN 'EKSPOR' THEN 'export'
        ELSE LOWER(a.aksi)
    END                                           AS action_category,
    CONCAT(a.aksi, ' ', a.entitas)                AS action_label,
    CONCAT(a.entitas, '#', COALESCE(a.entitas_id, '')) AS object_ref,
    a.unit_usaha_id                               AS unit_key,
    u.nama_unit                                   AS unit_name,
    CONCAT(a.aksi, ' ', a.entitas, ' #', COALESCE(a.entitas_id, '')) AS summary_html,
    CONCAT(a.aksi, ' ', a.entitas, ' #', COALESCE(a.entitas_id, '')) AS summary_plain,
    NULL                                          AS reason_note,
    a.nilai_sebelum                               AS previous_state,
    a.nilai_sesudah                               AS new_state,
    0                                             AS changed_properties_count,
    COALESCE((
        SELECT SHA2(CONCAT(prev.audit_id, ':', prev.waktu, ':', prev.aksi, ':', prev.entitas), 256)
        FROM audit_log prev
        WHERE prev.audit_id < a.audit_id
        ORDER BY prev.audit_id DESC LIMIT 1
    ), REPEAT('0', 64))                           AS previous_hash,
    SHA2(CONCAT(a.audit_id, ':', a.waktu, ':', a.aksi, ':', a.entitas), 256) AS sha256_hash,
    NULL                                          AS merkle_root,
    a.audit_id                                    AS sort_order,
    a.waktu                                       AS created_at,
    a.waktu                                       AS updated_at
FROM audit_log a
JOIN pengguna pg ON pg.pengguna_id = a.pengguna_id
JOIN peran r ON r.peran_id = pg.peran_id
LEFT JOIN bumdes b ON b.bumdes_id = a.bumdes_id
LEFT JOIN unit_usaha u ON u.unit_usaha_id = a.unit_usaha_id;

CREATE OR REPLACE VIEW transaksi_audit_logs AS
SELECT
    a.audit_id                                    AS id,
    b.kode_bumdes                                 AS bumdes_code,
    CASE WHEN a.entitas = 'transaksi' THEN a.entitas_id ELSE NULL END AS transaksi_keuangan_id,
    a.aksi,
    pg.nama_lengkap                               AS aktor_nama,
    r.nama_peran                                  AS aktor_peran,
    NULL                                          AS catatan,
    a.nilai_sebelum                               AS data_lama,
    a.nilai_sesudah                               AS data_baru,
    a.waktu                                       AS created_at,
    a.waktu                                       AS updated_at,
    CONCAT(a.aksi, ' ', a.entitas)                AS judul,
    'history'                                     AS ikon,
    'primary'                                     AS warna_badge,
    CAST(a.pengguna_id AS CHAR)                   AS aktor_kode,
    'Terverifikasi'                               AS status_label,
    a.waktu                                       AS waktu_kejadian
FROM audit_log a
JOIN pengguna pg ON pg.pengguna_id = a.pengguna_id
JOIN peran r ON r.peran_id = pg.peran_id
JOIN bumdes b ON b.bumdes_id = a.bumdes_id;

CREATE OR REPLACE VIEW transaksi_koreksis AS
SELECT
    t.transaksi_id                                AS id,
    b.kode_bumdes                                 AS bumdes_code,
    t.transaksi_id                                AS transaksi_keuangan_id,
    CONCAT('KOR-', LPAD(t.transaksi_id, 5, '0'))   AS audit_code,
    NULL                                          AS void_reference,
    'void'                                        AS action_type,
    'pembatalan'                                  AS reason_category,
    NULL                                          AS before_snapshot,
    NULL                                          AS after_snapshot,
    0                                             AS delta_amount,
    t.alasan_pembatalan                           AS correction_reason,
    NULL                                          AS evidence_path,
    NULL                                          AS evidence_original_name,
    CAST(t.dicatat_oleh AS CHAR)                  AS corrected_by,
    NULL                                          AS client_ip,
    t.created_at,
    t.created_at                                  AS updated_at
FROM transaksi t
JOIN bumdes b ON b.bumdes_id = t.bumdes_id
WHERE t.status = 'dibatalkan';

-- ---------------------------------------------------------------------
-- Jurnal umum (baris jurnal siap lapor, satu baris per akun)
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW jurnal_umums AS
SELECT
    jd.jurnal_detail_id                           AS id,
    j.transaksi_id                                AS transaksi_keuangan_id,
    UPPER(j.jenis_jurnal)                         AS jenis_jurnal,
    j.tanggal                                     AS tanggal_jurnal,
    a.kode_akun,
    a.nama_akun,
    j.keterangan                                  AS keterangan_akun,
    jd.debit,
    jd.kredit,
    j.created_at,
    j.created_at                                  AS updated_at
FROM jurnal_detail jd
JOIN jurnal j ON j.jurnal_id = jd.jurnal_id
JOIN akun a ON a.akun_id = jd.akun_id;

-- ---------------------------------------------------------------------
-- Template layanan
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW template_layanan_configs AS
SELECT
    (ut.unit_usaha_id * 100 + ut.template_id)     AS id,
    b.kode_bumdes                                 AS bumdes_code,
    ut.unit_usaha_id,
    t.kode_template                               AS template_key,
    1                                             AS is_active,
    'bulanan'                                     AS siklus_catat,
    'Tanggal 20'                                  AS jatuh_tempo,
    0                                             AS denda_keterlambatan,
    'A4'                                          AS invoice_format,
    ut.diaktifkan_oleh                            AS updated_by,
    CAST(ut.tgl_aktif AS DATETIME)                AS created_at,
    CAST(ut.tgl_aktif AS DATETIME)                AS updated_at
FROM unit_template ut
JOIN template_layanan t ON t.template_id = ut.template_id
JOIN unit_usaha u ON u.unit_usaha_id = ut.unit_usaha_id
JOIN bumdes b ON b.bumdes_id = u.bumdes_id;

-- ---------------------------------------------------------------------
-- Pengguna versi tabel `users` (dipakai laporan & kompatibilitas)
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW users AS
SELECT
    p.pengguna_id                                 AS id,
    p.nama_lengkap                                AS name,
    p.username,
    p.email,
    CASE r.kode_peran
        WHEN 'ADMIN_PLATFORM' THEN 'admin'
        WHEN 'PENGELOLA' THEN 'pengelola'
        WHEN 'DIREKTUR' THEN 'direktur'
        WHEN 'PEMERINTAH_DESA' THEN 'pemdes'
        ELSE LOWER(r.kode_peran)
    END                                           AS role,
    NULL                                          AS email_verified_at,
    p.password_hash                               AS password,
    NULL                                          AS remember_token,
    p.created_at,
    p.created_at                                  AS updated_at,
    COALESCE(b.kode_bumdes, 'PLATFORM')           AS bumdes_code
FROM pengguna p
JOIN peran r ON r.peran_id = p.peran_id
LEFT JOIN bumdes b ON b.bumdes_id = p.bumdes_id;
