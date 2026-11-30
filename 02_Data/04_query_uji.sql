-- =====================================================================
-- DESA TIRTA APP - Query uji (MySQL 8.0+)
-- Bagian A: pemeriksa integritas (SEMUA harus 0 baris)
-- Bagian B: laporan yang membuktikan model mendukung use case
-- =====================================================================
USE desa_tirta;

-- ============ A. PEMERIKSA INTEGRITAS ============

-- A1 (K3/UC04) Isolasi tenant: akun di baris jurnal berbeda BUMDes dari jurnalnya
SELECT d.jurnal_detail_id, j.bumdes_id AS bumdes_jurnal, a.bumdes_id AS bumdes_akun
FROM jurnal_detail d
JOIN jurnal j ON j.jurnal_id = d.jurnal_id
JOIN akun a ON a.akun_id = d.akun_id
WHERE j.bumdes_id <> a.bumdes_id;

-- A2 (K2/UC11) Jurnal tidak seimbang: total debit <> total kredit
SELECT j.jurnal_id, j.nomor_jurnal, SUM(d.debit) AS debit, SUM(d.kredit) AS kredit
FROM jurnal j JOIN jurnal_detail d ON d.jurnal_id = j.jurnal_id
GROUP BY j.jurnal_id, j.nomor_jurnal
HAVING SUM(d.debit) <> SUM(d.kredit);

-- A3 (R14) Jurnal dengan kurang dari 2 baris detail
SELECT j.jurnal_id, j.nomor_jurnal, COUNT(d.jurnal_detail_id) AS jumlah_baris
FROM jurnal j LEFT JOIN jurnal_detail d ON d.jurnal_id = j.jurnal_id
GROUP BY j.jurnal_id, j.nomor_jurnal
HAVING COUNT(d.jurnal_detail_id) < 2;

-- A4 (asumsi data b) Admin Platform harus tanpa BUMDes; peran lain wajib punya BUMDes
SELECT p.pengguna_id, p.username, r.kode_peran, p.bumdes_id
FROM pengguna p JOIN peran r ON r.peran_id = p.peran_id
WHERE (r.kode_peran = 'ADMIN_PLATFORM' AND p.bumdes_id IS NOT NULL)
   OR (r.kode_peran <> 'ADMIN_PLATFORM' AND p.bumdes_id IS NULL);

-- A5 (A7/R25) Tagihan 'lunas' wajib punya tepat satu pembayaran bernilai sama; selain itu tidak boleh ada
SELECT t.tagihan_id, t.nomor_tagihan, t.status, t.jumlah_tagihan, pb.jumlah_bayar
FROM tagihan t LEFT JOIN pembayaran pb ON pb.tagihan_id = t.tagihan_id
WHERE (t.status = 'lunas' AND (pb.pembayaran_id IS NULL OR pb.jumlah_bayar <> t.jumlah_tagihan))
   OR (t.status <> 'lunas' AND pb.pembayaran_id IS NOT NULL);

-- A6 Status tagihan konsisten dengan jatuh tempo (belum_bayar belum lewat, menunggak sudah lewat)
SELECT t.tagihan_id, t.status, p.tgl_jatuh_tempo
FROM tagihan t
JOIN pemakaian pm ON pm.pemakaian_id = t.pemakaian_id
JOIN periode_tagihan p ON p.periode_id = pm.periode_id
WHERE (t.status = 'belum_bayar' AND p.tgl_jatuh_tempo < CURRENT_DATE)
   OR (t.status = 'menunggak'   AND p.tgl_jatuh_tempo >= CURRENT_DATE);

-- A7 Kontinuitas meter: meter_awal periode ini harus sama dengan meter_akhir periode sebelumnya
SELECT x.pelanggan_id, x.tahun, x.bulan, x.meter_awal, x.meter_akhir_sebelumnya
FROM (
  SELECT pm.pelanggan_id, p.tahun, p.bulan, pm.meter_awal,
         LAG(pm.meter_akhir) OVER (PARTITION BY pm.pelanggan_id ORDER BY p.tahun, p.bulan) AS meter_akhir_sebelumnya
  FROM pemakaian pm JOIN periode_tagihan p ON p.periode_id = pm.periode_id
) x
WHERE x.meter_akhir_sebelumnya IS NOT NULL AND x.meter_awal <> x.meter_akhir_sebelumnya;

-- A8 (R13) Transaksi dibatalkan wajib punya tepat 1 jurnal pembalik; transaksi aktif tidak boleh punya
SELECT t.transaksi_id, t.nomor_transaksi, t.status, COUNT(j.jurnal_id) AS jurnal_pembalik
FROM transaksi t
LEFT JOIN jurnal j ON j.transaksi_id = t.transaksi_id AND j.jenis_jurnal = 'pembalik'
GROUP BY t.transaksi_id, t.nomor_transaksi, t.status
HAVING (t.status = 'dibatalkan' AND COUNT(j.jurnal_id) <> 1)
    OR (t.status = 'aktif'      AND COUNT(j.jurnal_id) <> 0);

-- A9 Setiap transaksi punya tepat 1 jurnal normal
SELECT t.transaksi_id, COUNT(j.jurnal_id) AS jurnal_normal
FROM transaksi t LEFT JOIN jurnal j ON j.transaksi_id = t.transaksi_id AND j.jenis_jurnal = 'normal'
GROUP BY t.transaksi_id HAVING COUNT(j.jurnal_id) <> 1;

-- A10 Pembalik harus menukar debit/kredit jurnal asal (jumlah dan akun sama, sisi terbalik)
SELECT p.jurnal_id AS pembalik, p.jurnal_asal_id
FROM jurnal p
JOIN jurnal_detail dp ON dp.jurnal_id = p.jurnal_id
LEFT JOIN jurnal_detail da ON da.jurnal_id = p.jurnal_asal_id
     AND da.akun_id = dp.akun_id AND da.debit = dp.kredit AND da.kredit = dp.debit
WHERE p.jenis_jurnal = 'pembalik' AND da.jurnal_detail_id IS NULL;

-- A11 Tarif di tagihan harus milik kategori pelanggan yang sama dengan pelanggannya
SELECT t.tagihan_id, pl.pelanggan_id, pl.kategori_pelanggan_id, tr.kategori_pelanggan_id AS kategori_tarif
FROM tagihan t
JOIN pemakaian pm ON pm.pemakaian_id = t.pemakaian_id
JOIN pelanggan pl ON pl.pelanggan_id = pm.pelanggan_id
JOIN tarif tr ON tr.tarif_id = t.tarif_id
WHERE pl.kategori_pelanggan_id <> tr.kategori_pelanggan_id;

-- A12 (R26) Transaksi pembayaran: pelanggan, unit, dan nominal harus cocok dengan tagihannya
SELECT pb.pembayaran_id, pb.jumlah_bayar, tr.jumlah, tr.pelanggan_id, pm.pelanggan_id AS pelanggan_tagihan
FROM pembayaran pb
JOIN transaksi tr ON tr.transaksi_id = pb.transaksi_id
JOIN tagihan t ON t.tagihan_id = pb.tagihan_id
JOIN pemakaian pm ON pm.pemakaian_id = t.pemakaian_id
JOIN periode_tagihan p ON p.periode_id = pm.periode_id
WHERE tr.jumlah <> pb.jumlah_bayar OR tr.pelanggan_id <> pm.pelanggan_id
   OR tr.unit_usaha_id <> p.unit_usaha_id OR tr.jenis <> 'pemasukan';

-- A13 Unit usaha dengan template air bersih harus berjenis usaha 'Air Bersih'
SELECT ut.unit_usaha_id, ju.nama_jenis
FROM unit_template ut
JOIN unit_usaha u ON u.unit_usaha_id = ut.unit_usaha_id
JOIN jenis_usaha ju ON ju.jenis_usaha_id = u.jenis_usaha_id
JOIN template_layanan tl ON tl.template_id = ut.template_id
WHERE tl.kode_template = 'AIR_BERSIH' AND ju.nama_jenis <> 'Air Bersih';

-- A14 Neraca saldo per BUMDes: total debit = total kredit di setiap BUMDes (selisih harus 0)
SELECT j.bumdes_id, SUM(d.debit) AS total_debit, SUM(d.kredit) AS total_kredit
FROM jurnal j JOIN jurnal_detail d ON d.jurnal_id = j.jurnal_id
GROUP BY j.bumdes_id
HAVING SUM(d.debit) <> SUM(d.kredit);

-- ============ B. LAPORAN ============

-- B1 (UC15) Laba rugi per BUMDes: pendapatan - beban (jurnal pembalik ikut menetralkan transaksi batal)
SELECT b.kode_bumdes, b.nama_bumdes,
       SUM(CASE WHEN g.nama_kategori = 'Pendapatan' THEN g.kredit - g.debit ELSE 0 END) AS pendapatan,
       SUM(CASE WHEN g.nama_kategori = 'Beban'      THEN g.debit - g.kredit ELSE 0 END) AS beban,
       SUM(CASE WHEN g.nama_kategori = 'Pendapatan' THEN g.kredit - g.debit
                WHEN g.nama_kategori = 'Beban'      THEN g.kredit - g.debit ELSE 0 END) AS laba_rugi
FROM v_buku_besar g JOIN bumdes b ON b.bumdes_id = g.bumdes_id
GROUP BY b.bumdes_id, b.kode_bumdes, b.nama_bumdes
ORDER BY laba_rugi DESC
LIMIT 10;

-- B2 (UC19/UC21) Rekap tagihan air per BUMDes dan periode
SELECT b.kode_bumdes, p.tahun, p.bulan,
       COUNT(*) AS jumlah_tagihan, SUM(t.jumlah_tagihan) AS total_tagihan,
       SUM(CASE WHEN t.status = 'lunas' THEN t.jumlah_tagihan ELSE 0 END) AS terbayar,
       ROUND(100 * SUM(t.status = 'lunas') / COUNT(*), 1) AS persen_lunas
FROM tagihan t
JOIN pemakaian pm ON pm.pemakaian_id = t.pemakaian_id
JOIN periode_tagihan p ON p.periode_id = pm.periode_id
JOIN unit_usaha u ON u.unit_usaha_id = p.unit_usaha_id
JOIN bumdes b ON b.bumdes_id = u.bumdes_id
GROUP BY b.kode_bumdes, p.tahun, p.bulan
ORDER BY b.kode_bumdes, p.tahun, p.bulan
LIMIT 12;

-- B3 (UC21) Daftar pelanggan menunggak (lewat jatuh tempo), tunggakan terbesar dulu
SELECT kode_pelanggan, nama_pelanggan, nama_unit, COUNT(*) AS bulan_menunggak, SUM(jumlah_tagihan) AS total_tunggakan
FROM v_piutang_air
WHERE status = 'menunggak'
GROUP BY unit_usaha_id, kode_pelanggan, nama_pelanggan, nama_unit
ORDER BY total_tunggakan DESC
LIMIT 10;

-- B4 (UC13) Daftar akun standar yang tersalin ke satu BUMDes (A5)
SELECT a.kode_akun, a.nama_akun, ka.nama_kategori, a.akun_kas
FROM akun a JOIN kategori_akun ka ON ka.kategori_akun_id = a.kategori_akun_id
WHERE a.bumdes_id = 1 ORDER BY a.kode_akun;

-- B5 (UC08-UC10) Pemasukan dan pengeluaran bulanan satu BUMDes (hanya transaksi aktif)
SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan, jenis, COUNT(*) AS jumlah_transaksi, SUM(jumlah) AS total
FROM transaksi WHERE bumdes_id = 1 AND status = 'aktif'
GROUP BY DATE_FORMAT(tanggal, '%Y-%m'), jenis ORDER BY bulan, jenis;

-- B6 (UC12/UC14) Jejak audit: ringkasan aksi per jenis
SELECT aksi, entitas, COUNT(*) AS jumlah, MIN(waktu) AS pertama, MAX(waktu) AS terakhir
FROM audit_log GROUP BY aksi, entitas ORDER BY jumlah DESC;

-- B7 (UC12) Contoh jejak audit pembatalan: nilai sebelum dan sesudah
SELECT waktu, pengguna_id, entitas, entitas_id, nilai_sebelum, nilai_sesudah
FROM audit_log WHERE aksi = 'BATAL' ORDER BY waktu;

-- B8 (UC04) Bukti isolasi tenant: jumlah data tiap BUMDes (tidak ada baris tanpa pemilik)
SELECT b.kode_bumdes,
       (SELECT COUNT(*) FROM pengguna x WHERE x.bumdes_id = b.bumdes_id)  AS pengguna,
       (SELECT COUNT(*) FROM unit_usaha x WHERE x.bumdes_id = b.bumdes_id) AS unit_usaha,
       (SELECT COUNT(*) FROM pelanggan x WHERE x.bumdes_id = b.bumdes_id)  AS pelanggan,
       (SELECT COUNT(*) FROM transaksi x WHERE x.bumdes_id = b.bumdes_id)  AS transaksi
FROM bumdes b ORDER BY b.kode_bumdes LIMIT 10;
