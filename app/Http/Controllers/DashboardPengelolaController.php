<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardPengelolaController extends Controller
{
    /**
     * Menampilkan halaman utama Dashboard Pengelola BUMDes Tirta Mandiri Sejahtera.
     */
    public function index(Request $request)
    {
        $selectedUnit = $request->input('unit', 'all');
        $selectedScope = $request->input('scope', 'okt_2024');
        $startDate = $request->input('start_date', '2024-10-01');
        $endDate = $request->input('end_date', '2024-10-31');

        $data = $this->buildDashboardData($selectedUnit, $selectedScope, $startDate, $endDate);

        return view('dashboard.pengelola', $data);
    }

    /**
     * Menyusun data metrik kas, grafik tren bulanan, performa unit usaha,
     * dan feed transaksi terbaru (dapat dihubungkan ke Eloquent Model).
     */
    private function buildDashboardData(string $selectedUnit, string $selectedScope, string $startDate, string $endDate): array
    {
        $units = [
            'all' => 'Semua Unit Usaha (5)',
            'pam' => 'PAM Tirta Sejahtera',
            'sembako' => 'Toko Sembako Berkah',
            'wisata' => 'Ekowisata Sendang Geulis',
            'alsintan' => 'Sewa Traktor & Alsintan',
            'sampah' => 'Pengolahan Sampah Desa',
        ];

        $unitMetrics = [
            'all' => [
                'pemasukan' => 48650000,
                'growth_pemasukan' => '+12.4%',
                'kontributor_utama' => 'PAM Tirta (58%)',
                'pengeluaran' => 16320000,
                'rasio_beban' => '33.5%',
                'beban_terbesar' => 'Listrik & Pompa PAM',
                'laba_bersih' => 32330000,
                'margin_bersih' => '66.5%',
                'alokasi_pades' => 12932000,
                'volume_transaksi' => 142,
                'void_terkoreksi' => 3,
            ],
            'pam' => [
                'pemasukan' => 28200000,
                'growth_pemasukan' => '+14.8%',
                'kontributor_utama' => 'Iuran Pelanggan (89%)',
                'pengeluaran' => 6570000,
                'rasio_beban' => '23.3%',
                'beban_terbesar' => 'Listrik & Pompa PAM',
                'laba_bersih' => 21630000,
                'margin_bersih' => '76.7%',
                'alokasi_pades' => 8652000,
                'volume_transaksi' => 68,
                'void_terkoreksi' => 1,
            ],
            'sembako' => [
                'pemasukan' => 7850000,
                'growth_pemasukan' => '+8.2%',
                'kontributor_utama' => 'Beras & Sembako (74%)',
                'pengeluaran' => 5200000,
                'rasio_beban' => '66.2%',
                'beban_terbesar' => 'Kulakan Stok Gudang',
                'laba_bersih' => 2650000,
                'margin_bersih' => '33.7%',
                'alokasi_pades' => 1060000,
                'volume_transaksi' => 39,
                'void_terkoreksi' => 1,
            ],
            'wisata' => [
                'pemasukan' => 10600000,
                'growth_pemasukan' => '+15.1%',
                'kontributor_utama' => 'Tiket & Gazebo (82%)',
                'pengeluaran' => 2750000,
                'rasio_beban' => '25.9%',
                'beban_terbesar' => 'Operasional & Kebersihan',
                'laba_bersih' => 7850000,
                'margin_bersih' => '74.0%',
                'alokasi_pades' => 3140000,
                'volume_transaksi' => 26,
                'void_terkoreksi' => 1,
            ],
            'alsintan' => [
                'pemasukan' => 2000000,
                'growth_pemasukan' => '+4.0%',
                'kontributor_utama' => 'Sewa Rotavator (100%)',
                'pengeluaran' => 1800000,
                'rasio_beban' => '90.0%',
                'beban_terbesar' => 'BBM & Servis Mesin',
                'laba_bersih' => 200000,
                'margin_bersih' => '10.0%',
                'alokasi_pades' => 80000,
                'volume_transaksi' => 9,
                'void_terkoreksi' => 0,
            ],
            'sampah' => [
                'pemasukan' => 0,
                'growth_pemasukan' => '0.0%',
                'kontributor_utama' => 'Unit Dalam Penangguhan',
                'pengeluaran' => 0,
                'rasio_beban' => '0.0%',
                'beban_terbesar' => '-',
                'laba_bersih' => 0,
                'margin_bersih' => '0.0%',
                'alokasi_pades' => 0,
                'volume_transaksi' => 0,
                'void_terkoreksi' => 0,
            ],
        ];

        $scopeMultiplier = match ($selectedScope) {
            'harian' => 0.045,
            default => 1.0,
        };

        $baseMetric = $unitMetrics[$selectedUnit] ?? $unitMetrics['all'];
        $summary = [
            'pemasukan' => (int) round($baseMetric['pemasukan'] * $scopeMultiplier),
            'growth_pemasukan' => $baseMetric['growth_pemasukan'],
            'kontributor_utama' => $baseMetric['kontributor_utama'],
            'pengeluaran' => (int) round($baseMetric['pengeluaran'] * $scopeMultiplier),
            'rasio_beban' => $baseMetric['rasio_beban'],
            'beban_terbesar' => $baseMetric['beban_terbesar'],
            'laba_bersih' => (int) round($baseMetric['laba_bersih'] * $scopeMultiplier),
            'margin_bersih' => $baseMetric['margin_bersih'],
            'alokasi_pades' => (int) round($baseMetric['alokasi_pades'] * $scopeMultiplier),
            'volume_transaksi' => $selectedScope === 'harian' ? max(1, (int) round($baseMetric['volume_transaksi'] * 0.05)) : $baseMetric['volume_transaksi'],
            'void_terkoreksi' => $selectedScope === 'harian' ? 0 : $baseMetric['void_terkoreksi'],
        ];

        $unitPerformances = [
            [
                'key' => 'pam',
                'nama' => 'PAM Tirta Sejahtera',
                'dot_color' => 'bg-[#3D8057]',
                'badge_class' => 'text-[#3D8057] bg-[#3D8057]/10',
                'margin_label' => '76.7% Margin',
                'masuk_label' => 'Rp 28,20M',
                'beban_label' => 'Rp 6,57M',
                'laba_label' => 'Rp 21,63M',
                'laba_class' => 'text-[#3D8057]',
                'bar_color' => 'bg-[#3D8057]',
                'progress' => 77,
            ],
            [
                'key' => 'sembako',
                'nama' => 'Toko Sembako Berkah',
                'dot_color' => 'bg-[#C79B58]',
                'badge_class' => 'text-[#A37835] bg-[#C79B58]/15',
                'margin_label' => '33.7% Margin',
                'masuk_label' => 'Rp 7,85M',
                'beban_label' => 'Rp 5,20M',
                'laba_label' => 'Rp 2,65M',
                'laba_class' => 'text-[#3D8057]',
                'bar_color' => 'bg-[#C79B58]',
                'progress' => 34,
            ],
            [
                'key' => 'wisata',
                'nama' => 'Ekowisata Sendang Geulis',
                'dot_color' => 'bg-[#3D8057]',
                'badge_class' => 'text-[#3D8057] bg-[#3D8057]/10',
                'margin_label' => '74.0% Margin',
                'masuk_label' => 'Rp 10,60M',
                'beban_label' => 'Rp 2,75M',
                'laba_label' => 'Rp 7,85M',
                'laba_class' => 'text-[#3D8057]',
                'bar_color' => 'bg-[#3D8057]',
                'progress' => 74,
            ],
            [
                'key' => 'alsintan',
                'nama' => 'Sewa Alsintan & Traktor',
                'dot_color' => 'bg-outline',
                'badge_class' => 'text-outline bg-surface-container-highest',
                'margin_label' => '10.0% Margin',
                'masuk_label' => 'Rp 2,00M',
                'beban_label' => 'Rp 1,80M',
                'laba_label' => 'Rp 0,20M',
                'laba_class' => 'text-on-surface',
                'bar_color' => 'bg-outline',
                'progress' => 10,
            ],
        ];

        $allTransactions = [
            [
                'no_trx' => 'TRX-202410-0142',
                'bukti' => 'BKM-PAM-1024',
                'tanggal' => '24 Okt 2024',
                'jam' => '10:42 WIB',
                'unit_key' => 'pam',
                'unit_nama' => 'PAM Tirta Sejahtera',
                'keterangan' => 'Iuran Warga RT 03/RW 02',
                'tipe' => 'Masuk',
                'nominal' => 1450000,
                'petugas' => 'Bpk. Hartono',
                'petugas_inisial' => 'H',
                'petugas_badge' => 'bg-primary/20 text-primary',
                'status' => 'Selesai',
            ],
            [
                'no_trx' => 'TRX-202410-0141',
                'bukti' => 'BKK-SEM-089',
                'tanggal' => '24 Okt 2024',
                'jam' => '09:15 WIB',
                'unit_key' => 'sembako',
                'unit_nama' => 'Toko Sembako Berkah',
                'keterangan' => 'Restock Beras Ramos 50 Zak',
                'tipe' => 'Keluar',
                'nominal' => 3250000,
                'petugas' => 'Siti Aminah',
                'petugas_inisial' => 'S',
                'petugas_badge' => 'bg-secondary/20 text-secondary',
                'status' => 'Selesai',
            ],
            [
                'no_trx' => 'TRX-202410-0140',
                'bukti' => 'BKM-WIS-0412',
                'tanggal' => '23 Okt 2024',
                'jam' => '16:50 WIB',
                'unit_key' => 'wisata',
                'unit_nama' => 'Ekowisata Sendang Geulis',
                'keterangan' => 'Tiket Masuk & Gazebo Sore',
                'tipe' => 'Masuk',
                'nominal' => 880000,
                'petugas' => 'Siti Aminah',
                'petugas_inisial' => 'S',
                'petugas_badge' => 'bg-secondary/20 text-secondary',
                'status' => 'Selesai',
            ],
            [
                'no_trx' => 'TRX-202410-0139',
                'bukti' => 'BKK-PAM-052',
                'tanggal' => '23 Okt 2024',
                'jam' => '13:10 WIB',
                'unit_key' => 'pam',
                'unit_nama' => 'PAM Tirta Sejahtera',
                'keterangan' => 'Penggantian Pipa Distribusi 2"',
                'tipe' => 'Keluar',
                'nominal' => 450000,
                'petugas' => 'Bpk. Hartono',
                'petugas_inisial' => 'H',
                'petugas_badge' => 'bg-primary/20 text-primary',
                'status' => 'Selesai',
            ],
            [
                'no_trx' => 'TRX-202410-0138',
                'bukti' => 'BKM-ALT-021',
                'tanggal' => '23 Okt 2024',
                'jam' => '08:00 WIB',
                'unit_key' => 'alsintan',
                'unit_nama' => 'Sewa Traktor & Alsintan',
                'keterangan' => 'Sewa Rotavator Kel. Tani Makmur',
                'tipe' => 'Masuk',
                'nominal' => 350000,
                'petugas' => 'Bpk. Hartono',
                'petugas_inisial' => 'H',
                'petugas_badge' => 'bg-primary/20 text-primary',
                'status' => 'Selesai',
            ],
        ];

        $recentTransactions = $selectedUnit === 'all'
            ? $allTransactions
            : array_values(array_filter($allTransactions, fn($trx) => $trx['unit_key'] === $selectedUnit));

        return [
            'units' => $units,
            'selectedUnit' => $selectedUnit,
            'selectedScope' => $selectedScope,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'tanggalHeader' => 'Kamis, 24 Oktober 2024',
            'unitAktifCount' => 4,
            'unitTangguhCount' => 1,
            'summary' => $summary,
            'unitPerformances' => $unitPerformances,
            'recentTransactions' => $recentTransactions,
        ];
    }
}
