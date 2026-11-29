<?php

namespace Database\Seeders;

use App\Models\AkunKeuangan;
use App\Models\TransaksiAuditLog;
use App\Models\TransaksiJurnal;
use App\Models\TransaksiKeuangan;
use App\Models\UnitUsaha;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class TransaksiDetailSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            [
                'kode_unit' => 'pam',
                'nama_unit' => 'PAM Tirta Sejahtera',
                'nama_singkat' => 'PAM Tirta Sejahtera',
                'ikon' => 'water_drop',
                'warna_ikon' => 'text-primary',
            ],
            [
                'kode_unit' => 'sembako',
                'nama_unit' => 'Toko Sembako Berkah',
                'nama_singkat' => 'Toko Sembako Berkah',
                'ikon' => 'storefront',
                'warna_ikon' => 'text-on-surface-variant',
            ],
            [
                'kode_unit' => 'wisata',
                'nama_unit' => 'Ekowisata Sendang Geulis',
                'nama_singkat' => 'Sendang Geulis',
                'ikon' => 'forest',
                'warna_ikon' => 'text-secondary',
            ],
            [
                'kode_unit' => 'alsintan',
                'nama_unit' => 'Sewa Alsintan Mandiri',
                'nama_singkat' => 'Alsintan Mandiri',
                'ikon' => 'agriculture',
                'warna_ikon' => 'text-tertiary',
            ],
        ];

        $existingUnits = UnitUsaha::where('status', 'aktif')->orderBy('id')->take(4)->get();
        $unitMap = [];
        foreach ($units as $index => $unit) {
            $unitMap[$unit['kode_unit']] = $existingUnits[$index] ?? UnitUsaha::create([
                'bumdes_kode' => 'ID-5301',
                'kode_unit' => $unit['kode_unit'],
                'nama_unit' => $unit['nama_unit'],
                'nama_singkat' => $unit['nama_singkat'],
                'kategori' => 'Lainnya',
                'keterangan_singkat' => $unit['nama_singkat'],
                'penanggung_jawab' => 'Pengelola BUMDes',
                'jabatan_pj' => 'Pengelola BUMDes',
                'ikon' => $unit['ikon'],
                'warna_ikon' => $unit['warna_ikon'],
                'status' => 'aktif',
                'status_aktif' => true,
                'tanggal_dibuat' => now()->toDateString(),
            ]);
        }

        $akuns = [
            [
                'kode_akun' => '4-101',
                'nama_akun' => 'Pendapatan Penjualan Air Rumah Tangga',
                'nama_akun_jurnal' => 'Pendapatan Jasa Air Bersih',
                'kategori_akun' => 'Pendapatan Operasional Usaha',
                'jenis_arus' => 'in',
            ],
            [
                'kode_akun' => '4-201',
                'nama_akun' => 'Penjualan Retail Sembako',
                'nama_akun_jurnal' => 'Pendapatan Penjualan Retail',
                'kategori_akun' => 'Pendapatan Operasional Usaha',
                'jenis_arus' => 'in',
            ],
            [
                'kode_akun' => '4-301',
                'nama_akun' => 'Pendapatan Retribusi Wisata',
                'nama_akun_jurnal' => 'Pendapatan Jasa Ekowisata',
                'kategori_akun' => 'Pendapatan Operasional Usaha',
                'jenis_arus' => 'in',
            ],
            [
                'kode_akun' => '5-201',
                'nama_akun' => 'Pemeliharaan Jaringan Pipa',
                'nama_akun_jurnal' => 'Beban Pemeliharaan Aset',
                'kategori_akun' => 'Beban Operasional Usaha',
                'jenis_arus' => 'out',
            ],
            [
                'kode_akun' => '5-302',
                'nama_akun' => 'Beban Operasional Harian',
                'nama_akun_jurnal' => 'Beban Operasional Umum',
                'kategori_akun' => 'Beban Operasional Usaha',
                'jenis_arus' => 'out',
            ],
        ];

        $akunMap = [];
        foreach ($akuns as $a) {
            $akunMap[$a['kode_akun']] = AkunKeuangan::updateOrCreate(['kode_akun' => $a['kode_akun']], $a);
        }

        $trx = TransaksiKeuangan::updateOrCreate(
            ['nomor_transaksi' => 'TRX-TRT-20241024-001'],
            [
                'nomor_jurnal' => 'JRN-20241024-0089',
                'nomor_kuitansi' => 'KWT-0992',
                'tanggal_transaksi' => Carbon::create(2024, 10, 24, 9, 15, 32),
                'unit_usaha_id' => $unitMap['pam']->id,
                'akun_keuangan_id' => $akunMap['4-101']->id,
                'jenis_arus' => 'in',
                'metode_pembayaran' => 'Tunai Loket Balai Desa',
                'pelanggan_nama' => 'Keluarga Bpk. Sastro Wardoyo dkk',
                'pelanggan_kode' => 'CUST-TRT-0421',
                'uraian' => 'Pembayaran tagihan air bulanan 15 KK Dusun Krajan RT 02 / RW 01 periode pemakaian September-Oktober 2024. Telah diverifikasi langsung oleh petugas teknis lapangan.',
                'nominal' => 1850000,
                'lampiran_nama' => 'STRUK-PAM-20241024-001.jpg',
                'lampiran_keterangan' => 'Struk Cetak Thermal Loket • 342 KB • JPG',
                'lampiran_validasi' => 'Tanda Tangan & Cap Valid',
                'lampiran_path' => 'images/struk-pam-sample.svg',
                'pencatat_nama' => 'Bpk. Hartono',
                'pencatat_jabatan' => 'Pengelola BUMDes / Kasir Utama',
                'pencatat_kode' => 'USR-PGL-001',
                'pencatat_lokasi' => 'Desa Sukamaju',
                'badan_usaha' => 'BUMDes Tirta Mandiri',
                'status' => 'success',
                'alasan_pembatalan' => null,
                'dibatalkan_oleh' => null,
                'dibatalkan_pada' => null,
            ]
        );

        // Reset & isi jurnal double-entry (UC11)
        $trx->jurnals()->delete();

        TransaksiJurnal::create([
            'transaksi_keuangan_id' => $trx->id,
            'urutan' => 1,
            'posisi' => 'debit',
            'kode_akun' => '1-101',
            'nama_akun' => 'Kas Operasional PAM Tirta',
            'sub_keterangan' => 'Aset Lancar • Penerimaan Tunai',
            'debit' => 1850000,
            'kredit' => 0,
        ]);

        TransaksiJurnal::create([
            'transaksi_keuangan_id' => $trx->id,
            'urutan' => 2,
            'posisi' => 'kredit',
            'kode_akun' => '4-101',
            'nama_akun' => 'Pendapatan Jasa Air Bersih',
            'sub_keterangan' => 'Pendapatan Operasional Usaha',
            'debit' => 0,
            'kredit' => 1850000,
        ]);

        // Reset & isi timeline audit trail (UC12)
        $trx->auditLogs()->delete();

        TransaksiAuditLog::create([
            'transaksi_keuangan_id' => $trx->id,
            'aksi' => 'CREATED',
            'judul' => 'Transaksi Dibuat & Jurnal Diterbitkan',
            'ikon' => 'done',
            'warna_badge' => 'primary',
            'aktor_nama' => 'Bpk. Hartono',
            'aktor_kode' => 'USR-PGL-001',
            'aktor_peran' => 'Pengelola BUMDes',
            'catatan' => 'Petugas: Bpk. Hartono • ID: USR-PGL-001',
            'status_label' => 'Status Awal: Selesai',
            'waktu_kejadian' => Carbon::create(2024, 10, 24, 9, 15, 0),
            'data_baru' => [
                'nomor_transaksi' => 'TRX-TRT-20241024-001',
                'nomor_jurnal' => 'JRN-20241024-0089',
                'nominal' => 1850000,
                'akun' => '4-101 Pendapatan Penjualan Air Rumah Tangga',
            ],
        ]);

        TransaksiAuditLog::create([
            'transaksi_keuangan_id' => $trx->id,
            'aksi' => 'PRINTED',
            'judul' => 'Kuitansi Pembayaran Dicetak #KWT-0992',
            'ikon' => 'print',
            'warna_badge' => 'secondary',
            'aktor_nama' => 'Bpk. Hartono',
            'aktor_kode' => 'USR-PGL-001',
            'aktor_peran' => 'Kasir Utama',
            'catatan' => 'Dokumen fisik diserahkan kepada perwakilan warga RT 02.',
            'status_label' => null,
            'waktu_kejadian' => Carbon::create(2024, 10, 24, 9, 16, 0),
            'data_baru' => [
                'nomor_kuitansi' => 'KWT-0992',
                'penerima' => 'Perwakilan Warga RT 02',
            ],
        ]);

        TransaksiAuditLog::create([
            'transaksi_keuangan_id' => $trx->id,
            'aksi' => 'RECONCILED',
            'judul' => 'Verifikasi Rekonsiliasi Kas Harian',
            'ikon' => 'sync',
            'warna_badge' => 'neutral',
            'aktor_nama' => 'Otomatisasi Sistem',
            'aktor_kode' => 'SYS-REKON-01',
            'aktor_peran' => 'Sistem Akuntansi',
            'catatan' => 'Otomatisasi Sistem • Nilai fisik kas balai desa sesuai dengan mutasi tercatat.',
            'status_label' => null,
            'waktu_kejadian' => Carbon::create(2024, 10, 24, 10, 0, 0),
            'data_baru' => [
                'selisih_kas' => 0,
                'status_rekonsiliasi' => 'SESUAI',
            ],
        ]);

        // Tambahan 1 transaksi sampel kedua agar navigasi daftar & pencarian juga berfungsi lengkap
        $trx2 = TransaksiKeuangan::updateOrCreate(
            ['nomor_transaksi' => 'TRX-TRT-20241023-042'],
            [
                'nomor_jurnal' => 'JRN-20241023-0084',
                'nomor_kuitansi' => 'KWT-0987',
                'tanggal_transaksi' => Carbon::create(2024, 10, 23, 14, 20, 0),
                'unit_usaha_id' => $unitMap['pam']->id,
                'akun_keuangan_id' => $akunMap['5-201']->id,
                'jenis_arus' => 'out',
                'metode_pembayaran' => 'Kas Kecil Unit PAM',
                'pelanggan_nama' => 'TB. Sumber Makmur Jaya',
                'pelanggan_kode' => 'SUP-TRT-0014',
                'uraian' => 'Pembelian fitting pipa PVC & klem besi distribusi jalur pipa timur Dusun Krajan.',
                'nominal' => 620000,
                'lampiran_nama' => 'NOTA-PAM-20241023-042.jpg',
                'lampiran_keterangan' => 'Nota Pembelian Material • 280 KB • JPG',
                'lampiran_validasi' => 'Stempel Toko & Paraf Pengelola',
                'lampiran_path' => 'images/struk-pam-sample.svg',
                'pencatat_nama' => 'Bpk. Hartono',
                'pencatat_jabatan' => 'Pengelola BUMDes / Kasir Utama',
                'pencatat_kode' => 'USR-PGL-001',
                'pencatat_lokasi' => 'Desa Sukamaju',
                'badan_usaha' => 'BUMDes Tirta Mandiri',
                'status' => 'success',
            ]
        );

        $trx2->jurnals()->delete();
        TransaksiJurnal::create([
            'transaksi_keuangan_id' => $trx2->id,
            'urutan' => 1,
            'posisi' => 'debit',
            'kode_akun' => '5-201',
            'nama_akun' => 'Beban Pemeliharaan Jaringan Pipa',
            'sub_keterangan' => 'Beban Operasional Usaha',
            'debit' => 620000,
            'kredit' => 0,
        ]);
        TransaksiJurnal::create([
            'transaksi_keuangan_id' => $trx2->id,
            'urutan' => 2,
            'posisi' => 'kredit',
            'kode_akun' => '1-101',
            'nama_akun' => 'Kas Operasional PAM Tirta',
            'sub_keterangan' => 'Aset Lancar • Pengeluaran Tunai',
            'debit' => 0,
            'kredit' => 620000,
        ]);

        $trx2->auditLogs()->delete();
        TransaksiAuditLog::create([
            'transaksi_keuangan_id' => $trx2->id,
            'aksi' => 'CREATED',
            'judul' => 'Transaksi Pengeluaran Dicatat & Jurnal Diterbitkan',
            'ikon' => 'done',
            'warna_badge' => 'primary',
            'aktor_nama' => 'Bpk. Hartono',
            'aktor_kode' => 'USR-PGL-001',
            'aktor_peran' => 'Pengelola BUMDes',
            'catatan' => 'Petugas: Bpk. Hartono • ID: USR-PGL-001',
            'status_label' => 'Status Awal: Selesai',
            'waktu_kejadian' => Carbon::create(2024, 10, 23, 14, 20, 0),
        ]);
    }
}
