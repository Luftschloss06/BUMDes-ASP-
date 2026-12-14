<?php

namespace Database\Seeders;

use App\Models\JurnalOtomatis;
use Illuminate\Database\Seeder;

class JurnalOtomatisSeeder extends Seeder
{
    /**
     * Seed 145 entri Jurnal Otomatis Oktober 2024 (Total Mutasi Debit & Kredit = Rp 65.320.000,
     * 142 Seimbang + 3 Jurnal Pembalik) serta contoh periode September & Agustus 2024.
     */
    public function run(): void
    {
        $bumdesCode = 'TMS-5301-PROV';

        if (JurnalOtomatis::forTenant($bumdesCode)->count() > 0) {
            return;
        }

        // 5 Entri Utama Halaman Pertama (identik dengan desain UI)
        $featuredEntries = [
            [
                'header' => [
                    'bumdes_code' => $bumdesCode,
                    'journal_number' => 'JRN-20241024-0089',
                    'journal_date' => '2024-10-24',
                    'journal_time' => '09:15:22',
                    'period_code' => '2024-10',
                    'source_transaction_number' => 'TRX-TRT-20241024-001',
                    'unit_usaha' => 'Unit PAM Tirta Mandiri',
                    'description' => 'Penerimaan Iuran Retribusi Air PAM Warga RW 02',
                    'sub_description' => 'Metode: Kas Tunai Loket Desa',
                    'entry_type' => 'AUTO',
                    'status' => 'BALANCED',
                    'audit_hash' => 'e7b39af82d4109c7e4b2a9d18c54f0392a8e110d74b321c90f81e24d67a104c1',
                    'audit_note' => 'Diposting otomatis oleh sistem pada saat transaksi TRX-TRT-20241024-001 disimpan dan divalidasi kasir loket.',
                    'sort_order' => 1,
                ],
                'lines' => [
                    [
                        'account_code' => '1-101',
                        'account_name' => 'Kas Operasional PAM Tirta',
                        'account_sub_info' => 'Sub-unit: Tirta Mandiri Water System',
                        'classification' => 'Aset Lancar',
                        'debit' => 1850000,
                        'credit' => 0,
                    ],
                    [
                        'account_code' => '4-101',
                        'account_name' => 'Pendapatan Usaha Pengelolaan Air Bersih',
                        'account_sub_info' => 'Kolektif 37 Pelanggan Rumah Tangga',
                        'classification' => 'Pendapatan Operasional',
                        'debit' => 0,
                        'credit' => 1850000,
                    ],
                ],
            ],
            [
                'header' => [
                    'bumdes_code' => $bumdesCode,
                    'journal_number' => 'JRN-20241024-0088',
                    'journal_date' => '2024-10-24',
                    'journal_time' => '08:40:11',
                    'period_code' => '2024-10',
                    'source_transaction_number' => 'TRX-TRT-20241024-002',
                    'unit_usaha' => 'Unit PAM Tirta Mandiri',
                    'description' => 'Pembelian Pipa HDPE & Valve Pipa Distribusi Krajan',
                    'sub_description' => 'Vendor: Toko Bangunan Berkah Desa',
                    'entry_type' => 'AUTO',
                    'status' => 'BALANCED',
                    'audit_hash' => '9c41e820b712a54d8e910f3c62b4d90a17c83e45f12980b4a62d91e34c785b19',
                    'audit_note' => 'Diposting otomatis dari bukti pengeluaran kas pengadaan material jaringan distribusi.',
                    'sort_order' => 2,
                ],
                'lines' => [
                    [
                        'account_code' => '1-105',
                        'account_name' => 'Persediaan Material & Pipa Distribusi',
                        'account_sub_info' => 'Gudang Logistik Unit PAM Desa',
                        'classification' => 'Aset Lancar',
                        'debit' => 3420000,
                        'credit' => 0,
                    ],
                    [
                        'account_code' => '1-101',
                        'account_name' => 'Kas Operasional PAM Tirta',
                        'account_sub_info' => 'Pembayaran Tunai Nota #TB-882',
                        'classification' => 'Aset Lancar',
                        'debit' => 0,
                        'credit' => 3420000,
                    ],
                ],
            ],
            [
                'header' => [
                    'bumdes_code' => $bumdesCode,
                    'journal_number' => 'JRN-20241023-0042',
                    'journal_date' => '2024-10-23',
                    'journal_time' => '16:02:44',
                    'period_code' => '2024-10',
                    'source_transaction_number' => 'TRX-SMK-20241023-019',
                    'unit_usaha' => 'Unit Toko Sembako',
                    'description' => '[PEMBALIK] Pembatalan Faktur Toko Sembako (Salah Qty)',
                    'sub_description' => 'Membalikkan JRN-20241023-0038',
                    'entry_type' => 'REVERSING',
                    'reversed_journal_number' => 'JRN-20241023-0038',
                    'status' => 'REVERSED',
                    'audit_hash' => '4f80c219a637d10e94b52c81f703a49d62e81b04c95372a1d84e60f29b13c872',
                    'audit_note' => 'Jurnal pembalik diterbitkan otomatis berdasarkan otorisasi pembatalan Direktur BUMDes.',
                    'sort_order' => 3,
                ],
                'lines' => [
                    [
                        'account_code' => '4-201',
                        'account_name' => 'Retur / Pembatalan Penjualan Sembako',
                        'account_sub_info' => 'Koreksi Faktur Beras Premium 50kg',
                        'classification' => 'Pendapatan Operasional',
                        'debit' => 720000,
                        'credit' => 0,
                    ],
                    [
                        'account_code' => '1-102',
                        'account_name' => 'Kas Unit Toko Sembako Desa',
                        'account_sub_info' => 'Pengembalian Kas Pelanggan',
                        'classification' => 'Aset Lancar',
                        'debit' => 0,
                        'credit' => 720000,
                    ],
                ],
            ],
            [
                'header' => [
                    'bumdes_code' => $bumdesCode,
                    'journal_number' => 'JRN-20241023-0041',
                    'journal_date' => '2024-10-23',
                    'journal_time' => '14:10:05',
                    'period_code' => '2024-10',
                    'source_transaction_number' => 'TRX-SMK-20241023-018',
                    'unit_usaha' => 'Unit Toko Sembako',
                    'description' => 'Penjualan Grosir Sembako ke Koperasi Tani Makmur',
                    'sub_description' => 'Metode: Transfer Bank BPD Desa',
                    'entry_type' => 'AUTO',
                    'status' => 'BALANCED',
                    'audit_hash' => '7a19d402c851f63b92e04a71d835c920f4b61e83a27095c1e84d32b76f90a418',
                    'audit_note' => 'Diposting otomatis saat konfirmasi mutasi masuk rekening giro BUMDes terverifikasi.',
                    'sort_order' => 4,
                ],
                'lines' => [
                    [
                        'account_code' => '1-102',
                        'account_name' => 'Bank Rekening BUMDes (BPD Desa)',
                        'account_sub_info' => 'Transfer Masuk Ref #BPD-102344',
                        'classification' => 'Aset Lancar',
                        'debit' => 4650000,
                        'credit' => 0,
                    ],
                    [
                        'account_code' => '4-201',
                        'account_name' => 'Pendapatan Penjualan Unit Sembako',
                        'account_sub_info' => 'Grosir Minyak Goreng & Gula Pasir',
                        'classification' => 'Pendapatan Operasional',
                        'debit' => 0,
                        'credit' => 4650000,
                    ],
                ],
            ],
            [
                'header' => [
                    'bumdes_code' => $bumdesCode,
                    'journal_number' => 'JRN-20241022-0019',
                    'journal_date' => '2024-10-22',
                    'journal_time' => '11:05:50',
                    'period_code' => '2024-10',
                    'source_transaction_number' => 'TRX-TRT-20241022-005',
                    'unit_usaha' => 'Unit PAM Tirta Mandiri',
                    'description' => 'Beban Listrik PLN Pompa Submersible Sumber 1 & 2',
                    'sub_description' => 'Nomor Meteran: 5382-9011-8821',
                    'entry_type' => 'AUTO',
                    'status' => 'BALANCED',
                    'audit_hash' => '3c64b918e205f74a81d93c02b647e185a9f32d70c48165b9e20a74d83c15f902',
                    'audit_note' => 'Diposting otomatis dari pembayaran tagihan listrik operasional gardu pompa.',
                    'sort_order' => 5,
                ],
                'lines' => [
                    [
                        'account_code' => '5-103',
                        'account_name' => 'Beban Daya & Listrik Pompa Air',
                        'account_sub_info' => 'ID Pelanggan PLN 5382-9011-8821',
                        'classification' => 'Beban Operasional',
                        'debit' => 2135000,
                        'credit' => 0,
                    ],
                    [
                        'account_code' => '1-101',
                        'account_name' => 'Kas Operasional PAM Tirta',
                        'account_sub_info' => 'Bukti Bayar PPOB Loket BUMDes',
                        'classification' => 'Aset Lancar',
                        'debit' => 0,
                        'credit' => 2135000,
                    ],
                ],
            ],
        ];

        foreach ($featuredEntries as $entry) {
            JurnalOtomatis::recordFromTransaction($entry['header'], $entry['lines']);
        }

        // Generate 140 entri tambahan Oktober 2024 agar total Oktober = 145 entri,
        // Total Mutasi Debit & Kredit = Rp 65.320.000, dan total Jurnal Pembalik = 3 entri.
        $templates = [
            [
                'unit' => 'Unit PAM Tirta Mandiri',
                'prefix' => 'TRT',
                'desc' => 'Penerimaan Tagihan Air Bersih Pelanggan Dusun Krajan',
                'sub' => 'Metode: Kas Tunai Loket Desa',
                'debit_code' => '1-101',
                'debit_name' => 'Kas Operasional PAM Tirta',
                'debit_class' => 'Aset Lancar',
                'credit_code' => '4-101',
                'credit_name' => 'Pendapatan Usaha Pengelolaan Air Bersih',
                'credit_class' => 'Pendapatan Operasional',
            ],
            [
                'unit' => 'Unit Toko Sembako',
                'prefix' => 'SMK',
                'desc' => 'Penjualan Harian Sembako & Kebutuhan Pokok Warga',
                'sub' => 'Rekap Shift Kasir Toko Desa',
                'debit_code' => '1-102',
                'debit_name' => 'Kas Unit Toko Sembako Desa',
                'debit_class' => 'Aset Lancar',
                'credit_code' => '4-201',
                'credit_name' => 'Pendapatan Penjualan Unit Sembako',
                'credit_class' => 'Pendapatan Operasional',
            ],
            [
                'unit' => 'Unit Pengolahan Pupuk',
                'prefix' => 'PPK',
                'desc' => 'Penjualan Pupuk Kompos Organik Kelompok Tani',
                'sub' => 'Metode: Transfer Bank BPD Desa',
                'debit_code' => '1-102',
                'debit_name' => 'Bank Rekening BUMDes (BPD Desa)',
                'debit_class' => 'Aset Lancar',
                'credit_code' => '4-301',
                'credit_name' => 'Pendapatan Unit Pengolahan Pupuk',
                'credit_class' => 'Pendapatan Operasional',
            ],
            [
                'unit' => 'Pariwisata & Outbound',
                'prefix' => 'WST',
                'desc' => 'Penerimaan Tiket Masuk & Sewa Gazebo Wisata Air',
                'sub' => 'Rekap Loket Wisata Akhir Pekan',
                'debit_code' => '1-101',
                'debit_name' => 'Kas Operasional PAM Tirta',
                'debit_class' => 'Aset Lancar',
                'credit_code' => '4-401',
                'credit_name' => 'Pendapatan Jasa Pariwisata Desa',
                'credit_class' => 'Pendapatan Operasional',
            ],
        ];

        for ($i = 1; $i <= 140; $i++) {
            $day = max(1, 21 - intdiv($i - 1, 7));
            $dateStr = sprintf('2024-10-%02d', $day);
            $timeStr = sprintf('%02d:%02d:%02d', 8 + ($i % 9), ($i * 7) % 60, ($i * 13) % 60);
            $seq = str_pad((string) (100 + $i), 4, '0', STR_PAD_LEFT);

            // Entri ke-1 jadi 420.000, sisanya 375.000 -> total 140 entri = 52.545.000
            // Ditambah 5 entri utama (12.775.000) = tepat Rp 65.320.000!
            $amount = ($i === 1) ? 420000 : 375000;

            // Entri ke-15 dan ke-45 dijadikan Jurnal Pembalik sehingga total Reversed = 3
            $isReversing = in_array($i, [15, 45], true);
            $tpl = $templates[$i % count($templates)];

            $jrnNumber = sprintf('JRN-202410%02d-%s', $day, $seq);
            $trxNumber = sprintf('TRX-%s-202410%02d-%03d', $tpl['prefix'], $day, ($i % 90) + 1);

            if ($isReversing) {
                JurnalOtomatis::recordFromTransaction(
                    [
                        'bumdes_code' => $bumdesCode,
                        'journal_number' => $jrnNumber,
                        'journal_date' => $dateStr,
                        'journal_time' => $timeStr,
                        'period_code' => '2024-10',
                        'source_transaction_number' => $trxNumber,
                        'unit_usaha' => $tpl['unit'],
                        'description' => '[PEMBALIK] Koreksi Duplikasi Pencatatan Transaksi ' . $tpl['prefix'],
                        'sub_description' => 'Otorisasi Pembalikan Otomatis Pengawas BUMDes',
                        'entry_type' => 'REVERSING',
                        'reversed_journal_number' => 'JRN-202410' . sprintf('%02d', $day) . '-00' . ($i + 10),
                        'status' => 'REVERSED',
                        'audit_note' => 'Jurnal pembalik otomatis atas pembatalan transaksi kasir terotorisasi.',
                        'sort_order' => 10 + $i,
                    ],
                    [
                        [
                            'account_code' => $tpl['credit_code'],
                            'account_name' => 'Koreksi / Retur ' . $tpl['credit_name'],
                            'account_sub_info' => $tpl['unit'],
                            'classification' => 'Pendapatan Operasional',
                            'debit' => $amount,
                            'credit' => 0,
                        ],
                        [
                            'account_code' => $tpl['debit_code'],
                            'account_name' => $tpl['debit_name'],
                            'account_sub_info' => 'Penyesuaian Saldo Kas/Bank',
                            'classification' => 'Aset Lancar',
                            'debit' => 0,
                            'credit' => $amount,
                        ],
                    ]
                );
            } else {
                JurnalOtomatis::recordFromTransaction(
                    [
                        'bumdes_code' => $bumdesCode,
                        'journal_number' => $jrnNumber,
                        'journal_date' => $dateStr,
                        'journal_time' => $timeStr,
                        'period_code' => '2024-10',
                        'source_transaction_number' => $trxNumber,
                        'unit_usaha' => $tpl['unit'],
                        'description' => $tpl['desc'] . ' #' . $i,
                        'sub_description' => $tpl['sub'],
                        'entry_type' => 'AUTO',
                        'status' => 'BALANCED',
                        'audit_note' => "Diposting otomatis oleh sistem pada saat transaksi {$trxNumber} divalidasi.",
                        'sort_order' => 10 + $i,
                    ],
                    [
                        [
                            'account_code' => $tpl['debit_code'],
                            'account_name' => $tpl['debit_name'],
                            'account_sub_info' => $tpl['unit'],
                            'classification' => $tpl['debit_class'],
                            'debit' => $amount,
                            'credit' => 0,
                        ],
                        [
                            'account_code' => $tpl['credit_code'],
                            'account_name' => $tpl['credit_name'],
                            'account_sub_info' => 'Otomasi SAK-ETAP',
                            'classification' => $tpl['credit_class'],
                            'debit' => 0,
                            'credit' => $amount,
                        ],
                    ]
                );
            }
        }

        // Tambahan data periode September 2024 & Agustus 2024 agar filter periode berfungsi nyata
        $historicalEntries = [
            [
                'period' => '2024-09',
                'date' => '2024-09-28',
                'jrn' => 'JRN-20240928-0112',
                'trx' => 'TRX-TRT-20240928-044',
                'unit' => 'Unit PAM Tirta Mandiri',
                'desc' => 'Rekap Kolektif Retribusi Air Bersih Akhir September 2024',
                'amount' => 14250000,
                'sort' => 500,
            ],
            [
                'period' => '2024-09',
                'date' => '2024-09-19',
                'jrn' => 'JRN-20240919-0076',
                'trx' => 'TRX-SMK-20240919-031',
                'unit' => 'Unit Toko Sembako',
                'desc' => 'Penjualan Paket Sembako Bantuan Pangan Desa',
                'amount' => 9800000,
                'sort' => 501,
            ],
            [
                'period' => '2024-08',
                'date' => '2024-08-29',
                'jrn' => 'JRN-20240829-0098',
                'trx' => 'TRX-PPK-20240829-017',
                'unit' => 'Unit Pengolahan Pupuk',
                'desc' => 'Distribusi Pupuk Organik Musim Tanam II',
                'amount' => 11400000,
                'sort' => 600,
            ],
        ];

        foreach ($historicalEntries as $hist) {
            JurnalOtomatis::recordFromTransaction(
                [
                    'bumdes_code' => $bumdesCode,
                    'journal_number' => $hist['jrn'],
                    'journal_date' => $hist['date'],
                    'journal_time' => '10:30:00',
                    'period_code' => $hist['period'],
                    'source_transaction_number' => $hist['trx'],
                    'unit_usaha' => $hist['unit'],
                    'description' => $hist['desc'],
                    'sub_description' => 'Metode: Transfer Bank BPD Desa',
                    'entry_type' => 'AUTO',
                    'status' => 'BALANCED',
                    'audit_note' => 'Arsip jurnal otomatis periode sebelumnya (SAK-ETAP).',
                    'sort_order' => $hist['sort'],
                ],
                [
                    [
                        'account_code' => '1-102',
                        'account_name' => 'Bank Rekening BUMDes (BPD Desa)',
                        'account_sub_info' => $hist['unit'],
                        'classification' => 'Aset Lancar',
                        'debit' => $hist['amount'],
                        'credit' => 0,
                    ],
                    [
                        'account_code' => '4-101',
                        'account_name' => 'Pendapatan Operasional Unit BUMDes',
                        'account_sub_info' => 'Periode ' . $hist['period'],
                        'classification' => 'Pendapatan Operasional',
                        'debit' => 0,
                        'credit' => $hist['amount'],
                    ],
                ]
            );
        }
    }
}
