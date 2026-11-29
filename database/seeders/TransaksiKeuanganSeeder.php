<?php

namespace Database\Seeders;

use App\Models\AkunKeuangan;
use App\Models\TransaksiAuditLog;
use App\Models\TransaksiKeuangan;
use App\Models\UnitUsaha;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class TransaksiKeuanganSeeder extends Seeder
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
            ['kode_akun' => '4-101', 'nama_akun' => 'Pendapatan Air', 'jenis_arus' => 'in'],
            ['kode_akun' => '4-201', 'nama_akun' => 'Penjualan Retail', 'jenis_arus' => 'in'],
            ['kode_akun' => '4-301', 'nama_akun' => 'Pendapatan Wisata', 'jenis_arus' => 'in'],
            ['kode_akun' => '4-401', 'nama_akun' => 'Pendapatan Sewa Alat', 'jenis_arus' => 'in'],
            ['kode_akun' => '5-201', 'nama_akun' => 'Pemeliharaan', 'jenis_arus' => 'out'],
            ['kode_akun' => '5-302', 'nama_akun' => 'Beban Operasional', 'jenis_arus' => 'out'],
            ['kode_akun' => '5-401', 'nama_akun' => 'Pengadaan Stok Barang', 'jenis_arus' => 'out'],
        ];

        $akunMap = [];
        foreach ($akuns as $a) {
            $akunMap[$a['kode_akun']] = AkunKeuangan::updateOrCreate(['kode_akun' => $a['kode_akun']], $a);
        }

        $rows = [
            [
                'nomor_transaksi' => 'TRX-TRT-20241024-001',
                'tanggal_transaksi' => Carbon::create(2024, 10, 24, 9, 15, 0),
                'unit_usaha_id' => $unitMap['pam']->id,
                'akun_keuangan_id' => $akunMap['4-101']->id,
                'jenis_arus' => 'in',
                'uraian' => 'Iuran air 15 KK RT 02 Dusun Krajan (Periode Pemakaian September)',
                'nominal' => 1850000,
                'pencatat_nama' => 'Bpk. Hartono',
                'pencatat_jabatan' => 'Pengelola',
                'status' => 'success',
                'alasan_pembatalan' => null,
                'dibatalkan_oleh' => null,
                'dibatalkan_pada' => null,
            ],
            [
                'nomor_transaksi' => 'TRX-TRT-20241023-042',
                'tanggal_transaksi' => Carbon::create(2024, 10, 23, 14, 20, 0),
                'unit_usaha_id' => $unitMap['pam']->id,
                'akun_keuangan_id' => $akunMap['5-201']->id,
                'jenis_arus' => 'out',
                'uraian' => 'Pembelian fitting pipa PVC & klem besi distribusi jalur pipa timur',
                'nominal' => 620000,
                'pencatat_nama' => 'Bpk. Hartono',
                'pencatat_jabatan' => 'Pengelola',
                'status' => 'success',
                'alasan_pembatalan' => null,
                'dibatalkan_oleh' => null,
                'dibatalkan_pada' => null,
            ],
            [
                'nomor_transaksi' => 'TRX-TRT-20241023-018',
                'tanggal_transaksi' => Carbon::create(2024, 10, 23, 11, 0, 0),
                'unit_usaha_id' => $unitMap['sembako']->id,
                'akun_keuangan_id' => $akunMap['4-201']->id,
                'jenis_arus' => 'in',
                'uraian' => 'Penjualan beras medium dan paket sembako kebutuhan warga mingguan',
                'nominal' => 4250000,
                'pencatat_nama' => 'Siti Aminah',
                'pencatat_jabatan' => 'Kasir Unit',
                'status' => 'success',
                'alasan_pembatalan' => null,
                'dibatalkan_oleh' => null,
                'dibatalkan_pada' => null,
            ],
            [
                'nomor_transaksi' => 'TRX-TRT-20241022-099',
                'tanggal_transaksi' => Carbon::create(2024, 10, 22, 16, 45, 0),
                'unit_usaha_id' => $unitMap['wisata']->id,
                'akun_keuangan_id' => $akunMap['4-301']->id,
                'jenis_arus' => 'in',
                'uraian' => 'Retribusi tiket masuk & sewa wahana air liburan akhir pekan',
                'nominal' => 8100000,
                'pencatat_nama' => 'Bambang S.',
                'pencatat_jabatan' => 'Koordinator',
                'status' => 'success',
                'alasan_pembatalan' => null,
                'dibatalkan_oleh' => null,
                'dibatalkan_pada' => null,
            ],
            [
                'nomor_transaksi' => 'TRX-TRT-20241022-015',
                'tanggal_transaksi' => Carbon::create(2024, 10, 22, 8, 30, 0),
                'unit_usaha_id' => $unitMap['pam']->id,
                'akun_keuangan_id' => $akunMap['5-302']->id,
                'jenis_arus' => 'out',
                'uraian' => 'Pembelian BBM pompa cadangan genset',
                'nominal' => 350000,
                'pencatat_nama' => 'Bpk. Hartono',
                'pencatat_jabatan' => 'Pengelola',
                'status' => 'voided',
                'alasan_pembatalan' => 'Koreksi faktur ganda oleh Bpk. Hartono',
                'dibatalkan_oleh' => 'Bpk. Hartono',
                'dibatalkan_pada' => Carbon::create(2024, 10, 22, 10, 15, 0),
            ],
        ];

        foreach ($rows as $row) {
            $trx = TransaksiKeuangan::updateOrCreate(
                ['nomor_transaksi' => $row['nomor_transaksi']],
                $row
            );

            TransaksiAuditLog::firstOrCreate(
                [
                    'transaksi_keuangan_id' => $trx->id,
                    'aksi' => 'CREATED',
                ],
                [
                    'aktor_nama' => $row['pencatat_nama'],
                    'aktor_peran' => $row['pencatat_jabatan'],
                    'catatan' => 'Pencatatan transaksi kas awal pada buku kas unit.',
                    'data_baru' => ['nominal' => $row['nominal'], 'uraian' => $row['uraian']],
                ]
            );

            if ($row['status'] === 'voided') {
                TransaksiAuditLog::firstOrCreate(
                    [
                        'transaksi_keuangan_id' => $trx->id,
                        'aksi' => 'VOIDED',
                    ],
                    [
                        'aktor_nama' => 'Bpk. Hartono',
                        'aktor_peran' => 'Pengelola BUMDes',
                        'catatan' => $row['alasan_pembatalan'],
                        'data_lama' => ['status' => 'success'],
                        'data_baru' => ['status' => 'voided'],
                    ]
                );
            }
        }
    }
}
