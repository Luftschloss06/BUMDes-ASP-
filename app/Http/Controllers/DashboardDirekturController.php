<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardDirekturController extends Controller
{
    /**
     * Menampilkan Dashboard Eksekutif Direktur BUMDes (Mode Peninjauan Strategis / Read-Only).
     */
    public function index(Request $request)
    {
        $selectedUnit = $request->input('unit', 'all');
        $selectedPeriod = $request->input('period', 'okt_2024');
        $dateRange = $request->input('date_range', '01 Okt - 24 Okt 2024');

        $data = $this->buildExecutiveData($selectedUnit, $selectedPeriod, $dateRange);

        return view('dashboard.direktur', $data);
    }

    /**
     * Menyusun data KPI konsolidasi, tren 6 bulan, kontribusi laba unit,
     * matriks performa 5 unit usaha, audit log harian, dan watchlist transaksi signifikan.
     */
    private function buildExecutiveData(string $selectedUnit, string $selectedPeriod, string $dateRange): array
    {
        $unitFilters = [
            'all' => 'Semua Unit (5)',
            'pam' => 'PAM Tirta Mandiri',
            'sembako' => 'Toko Sembako Berkah',
            'wisata' => 'Ekowisata Sumber Agung',
            'alsintan' => 'Sewa Alsintan Jaya',
        ];

        $periodLabels = [
            'okt_2024' => 'Okt 2024',
            'q3_2024' => 'Q3 2024',
            'ytd_2024' => 'YTD 2024',
        ];

        $periodMultiplier = match ($selectedPeriod) {
            'q3_2024' => 2.75,
            'ytd_2024' => 8.60,
            default => 1.0,
        };

        $unitBaseData = [
            'all' => [
                'pemasukan' => 48650000,
                'target' => 45000000,
                'growth_mom' => '12.4%',
                'beban' => 16320000,
                'alokasi_operasional' => 20000000,
                'rasio_beban' => '33.5%',
                'laba_bersih' => 32330000,
                'net_margin' => '66.4%',
                'alokasi_pades' => 12932000,
                'kesehatan_skor' => '98.4%',
                'kesehatan_label' => 'Sangat Sehat',
            ],
            'pam' => [
                'pemasukan' => 28450000,
                'target' => 26000000,
                'growth_mom' => '14.2%',
                'beban' => 6830000,
                'alokasi_operasional' => 8500000,
                'rasio_beban' => '24.0%',
                'laba_bersih' => 21620000,
                'net_margin' => '76.0%',
                'alokasi_pades' => 8648000,
                'kesehatan_skor' => '99.1%',
                'kesehatan_label' => 'Sangat Sehat',
            ],
            'wisata' => [
                'pemasukan' => 12300000,
                'target' => 11000000,
                'growth_mom' => '16.8%',
                'beban' => 4450000,
                'alokasi_operasional' => 5200000,
                'rasio_beban' => '36.2%',
                'laba_bersih' => 7850000,
                'net_margin' => '63.8%',
                'alokasi_pades' => 3140000,
                'kesehatan_skor' => '97.8%',
                'kesehatan_label' => 'Sangat Sehat',
            ],
            'sembako' => [
                'pemasukan' => 6400000,
                'target' => 6200000,
                'growth_mom' => '6.5%',
                'beban' => 3740000,
                'alokasi_operasional' => 4500000,
                'rasio_beban' => '58.4%',
                'laba_bersih' => 2660000,
                'net_margin' => '41.5%',
                'alokasi_pades' => 1064000,
                'kesehatan_skor' => '94.5%',
                'kesehatan_label' => 'Sehat',
            ],
            'alsintan' => [
                'pemasukan' => 1500000,
                'target' => 1800000,
                'growth_mom' => '2.1%',
                'beban' => 1300000,
                'alokasi_operasional' => 1800000,
                'rasio_beban' => '86.7%',
                'laba_bersih' => 200000,
                'net_margin' => '13.3%',
                'alokasi_pades' => 80000,
                'kesehatan_skor' => '86.0%',
                'kesehatan_label' => 'Evaluasi',
            ],
        ];

        $base = $unitBaseData[$selectedUnit] ?? $unitBaseData['all'];
        $pemasukan = (int) round($base['pemasukan'] * $periodMultiplier);
        $target = (int) round($base['target'] * $periodMultiplier);
        $beban = (int) round($base['beban'] * $periodMultiplier);
        $alokasiOperasional = (int) round($base['alokasi_operasional'] * $periodMultiplier);
        $labaBersih = (int) round($base['laba_bersih'] * $periodMultiplier);
        $alokasiPades = (int) round($base['alokasi_pades'] * $periodMultiplier);

        $targetAchievement = $target > 0 ? round(($pemasukan / $target) * 100, 1) : 0;
        $opexUsagePercent = $alokasiOperasional > 0 ? min(100, round(($beban / $alokasiOperasional) * 100, 1)) : 0;
        $netMarginNumeric = (float) str_replace('%', '', $base['net_margin']);

        $kpi = [
            'pemasukan' => $pemasukan,
            'target' => $target,
            'target_achievement' => $targetAchievement,
            'target_bar' => min(100, $targetAchievement),
            'growth_mom' => $base['growth_mom'],
            'beban' => $beban,
            'rasio_beban' => $base['rasio_beban'],
            'beban_juta' => number_format($beban / 1000000, 2, '.', ''),
            'alokasi_juta' => number_format($alokasiOperasional / 1000000, 2, '.', ''),
            'opex_usage_percent' => $opexUsagePercent,
            'laba_bersih' => $labaBersih,
            'net_margin' => $base['net_margin'],
            'net_margin_bar' => min(100, $netMarginNumeric),
            'alokasi_pades' => $alokasiPades,
            'kesehatan_skor' => $base['kesehatan_skor'],
            'kesehatan_label' => $base['kesehatan_label'],
            'kesehatan_bar' => (float) str_replace('%', '', $base['kesehatan_skor']),
        ];

        $donutSegments = [
            [
                'nama' => 'PAM Tirta Mandiri',
                'dot_class' => 'bg-primary',
                'nominal' => 21620000,
                'persen' => '66.9%',
            ],
            [
                'nama' => 'Ekowisata Sumber Agung',
                'dot_class' => 'bg-secondary',
                'nominal' => 7850000,
                'persen' => '24.3%',
            ],
            [
                'nama' => 'Toko Sembako Berkah',
                'dot_class' => 'bg-secondary-fixed-dim',
                'nominal' => 2660000,
                'persen' => '8.2%',
            ],
            [
                'nama' => 'Sewa Alsintan Jaya',
                'dot_class' => 'bg-tertiary-fixed-dim',
                'nominal' => 200000,
                'persen' => '0.6%',
            ],
        ];

        $unitMatrix = [
            [
                'key' => 'pam',
                'nama' => 'Unit PAM Tirta Mandiri',
                'pj' => 'Kepala Unit: Bpk. Sugeng Wibowo (350 SR Aktif)',
                'icon' => 'water_drop',
                'icon_bg' => 'bg-primary-container text-on-primary',
                'row_bg' => '',
                'pendapatan' => 28450000,
                'beban' => 6830000,
                'laba' => 21620000,
                'rasio_label' => '76.0% (Tinggi)',
                'rasio_class' => 'text-primary bg-primary-fixed/40',
                'audit_icon' => 'check_circle',
                'audit_label' => 'Terverifikasi WTP',
                'audit_class' => 'bg-secondary-container text-on-secondary-container',
                'aktif' => true,
            ],
            [
                'key' => 'wisata',
                'nama' => 'Ekowisata Sumber Agung',
                'pj' => 'Kepala Unit: Ibu Rini Kartika (Wisata & Kolam)',
                'icon' => 'forest',
                'icon_bg' => 'bg-secondary text-on-secondary',
                'row_bg' => 'bg-surface-container-lowest',
                'pendapatan' => 12300000,
                'beban' => 4450000,
                'laba' => 7850000,
                'rasio_label' => '63.8% (Tinggi)',
                'rasio_class' => 'text-primary bg-primary-fixed/40',
                'audit_icon' => 'check_circle',
                'audit_label' => 'Terverifikasi WTP',
                'audit_class' => 'bg-secondary-container text-on-secondary-container',
                'aktif' => true,
            ],
            [
                'key' => 'sembako',
                'nama' => 'Toko Sembako Berkah',
                'pj' => 'Kepala Unit: Bpk. Joko Sasongko (Retail Warga)',
                'icon' => 'storefront',
                'icon_bg' => 'bg-secondary-container text-on-secondary-container',
                'row_bg' => '',
                'pendapatan' => 6400000,
                'beban' => 3740000,
                'laba' => 2660000,
                'rasio_label' => '41.5% (Moderat)',
                'rasio_class' => 'text-on-surface-variant bg-surface-container',
                'audit_icon' => 'check_circle',
                'audit_label' => 'Terverifikasi WTP',
                'audit_class' => 'bg-secondary-container text-on-secondary-container',
                'aktif' => true,
            ],
            [
                'key' => 'alsintan',
                'nama' => 'Sewa Alsintan Jaya',
                'pj' => 'Kepala Unit: Bpk. Bambang Sutrisno (2 Traktor, 1 Rice Milling)',
                'icon' => 'agriculture',
                'icon_bg' => 'bg-tertiary-fixed text-tertiary-container',
                'row_bg' => 'bg-surface-container-lowest',
                'pendapatan' => 1500000,
                'beban' => 1300000,
                'laba' => 200000,
                'rasio_label' => '13.3% (Evaluasi)',
                'rasio_class' => 'text-tertiary-container bg-tertiary-fixed/50',
                'audit_icon' => 'schedule',
                'audit_label' => 'Catatan BBM & Servis',
                'audit_class' => 'bg-tertiary-fixed text-tertiary-container',
                'aktif' => true,
            ],
            [
                'key' => 'lumbung',
                'nama' => 'Unit Lumbung Padi Desa',
                'pj' => 'Status: Penangguhan Operasional Sementara (Revitalisasi Gudang)',
                'icon' => 'warehouse',
                'icon_bg' => 'bg-surface-container-high text-outline',
                'row_bg' => 'opacity-75',
                'pendapatan' => 0,
                'beban' => 0,
                'laba' => 0,
                'rasio_label' => 'Tidak Aktif',
                'rasio_class' => 'text-outline',
                'audit_icon' => 'pause_circle',
                'audit_label' => 'Nihil Transaksi',
                'audit_class' => 'bg-surface-container text-on-surface-variant',
                'aktif' => false,
            ],
        ];

        $auditLogs = [
            [
                'judul' => 'Koreksi Nomor Bukti KAS-084',
                'waktu' => '14:22 WIB',
                'icon' => 'edit_note',
                'icon_class' => 'bg-primary/10 text-primary',
                'deskripsi' => 'Oleh Bpk. Hartono (Pengelola) • Penyesuaian kode rekening beban klorin PAM Tirta. Disetujui otomatis sesuai toleransi.',
            ],
            [
                'judul' => 'Pembatalan Kwitansi Duplikat #TRX-9941',
                'waktu' => '11:05 WIB',
                'icon' => 'cancel',
                'icon_class' => 'bg-tertiary-fixed text-tertiary-container',
                'deskripsi' => 'Oleh Ibu Rini (Kasir Ekowisata) • Pembayaran ganda tiket rombongan, telah dibuatkan kwitansi pengganti #TRX-9942.',
            ],
            [
                'judul' => 'Posting Jurnal Otomatis Harian',
                'waktu' => '08:00 WIB',
                'icon' => 'sync_alt',
                'icon_class' => 'bg-secondary-container text-on-secondary-container',
                'deskripsi' => 'Sistem Desa Tirta • 42 transaksi kas dan bank berhasil dibukukan ke Buku Besar Utama tanpa selisih debet/kredit.',
            ],
        ];

        $significantTransactions = [
            [
                'unit_key' => 'pam',
                'judul' => 'Penerimaan Retribusi Air PAM Kolektif RW 01 - RW 04',
                'meta' => 'Unit PAM Tirta • 19 Okt 2024 • Ref: BKM-PAM-109',
                'icon' => 'call_received',
                'icon_class' => 'bg-secondary-container text-on-secondary-container',
                'nominal_label' => '+Rp 14.850.000',
                'nominal_class' => 'text-primary',
                'status_label' => 'Sudah Masuk Kas Bank',
                'status_class' => 'text-secondary font-body-semibold',
            ],
            [
                'unit_key' => 'sembako',
                'judul' => 'Pengadaan Kulakan Beras & Minyak Goreng Bulog',
                'meta' => 'Unit Toko Sembako • 16 Okt 2024 • Ref: BKK-SBK-042',
                'icon' => 'shopping_cart_checkout',
                'icon_class' => 'bg-tertiary-fixed text-tertiary-container',
                'nominal_label' => '-Rp 3.250.000',
                'nominal_class' => 'text-tertiary-container',
                'status_label' => 'Faktur & Kwitansi Lengkap',
                'status_class' => 'text-on-surface-variant',
            ],
            [
                'unit_key' => 'pam',
                'judul' => 'Perawatan Rutin & Penggantian Filter Pompa Induk',
                'meta' => 'Unit PAM Tirta • 10 Okt 2024 • Ref: BKK-PAM-088',
                'icon' => 'build',
                'icon_class' => 'bg-tertiary-fixed text-tertiary-container',
                'nominal_label' => '-Rp 3.800.000',
                'nominal_class' => 'text-tertiary-container',
                'status_label' => 'Berita Acara Teknisi Valid',
                'status_class' => 'text-on-surface-variant',
            ],
            [
                'unit_key' => 'wisata',
                'judul' => 'Penerimaan Sewa Wahana & Tiket Rombongan Disdikpora',
                'meta' => 'Unit Ekowisata • 06 Okt 2024 • Ref: BKM-WIS-073',
                'icon' => 'groups',
                'icon_class' => 'bg-secondary-container text-on-secondary-container',
                'nominal_label' => '+Rp 4.500.000',
                'nominal_class' => 'text-primary',
                'status_label' => 'Lunas & Tervalidasi',
                'status_class' => 'text-secondary font-body-semibold',
            ],
        ];

        $filteredSignificantTransactions = $selectedUnit === 'all'
            ? $significantTransactions
            : array_values(array_filter($significantTransactions, fn($item) => $item['unit_key'] === $selectedUnit));

        return [
            'unitFilters' => $unitFilters,
            'periodLabels' => $periodLabels,
            'selectedUnit' => $selectedUnit,
            'selectedPeriod' => $selectedPeriod,
            'dateRange' => $dateRange,
            'direkturNama' => 'Drs. H. Mulyadi Pratama',
            'nikPerangkat' => '33.04.11.0042',
            'tutupBukuTanggal' => '31 Oktober 2024',
            'sisaHariTutupBuku' => '7 hari tersisa',
            'kpi' => $kpi,
            'donutSegments' => $donutSegments,
            'unitMatrix' => $unitMatrix,
            'auditCounters' => [
                'hari_ini' => 28,
                'koreksi_valid' => 14,
                'batal_audit' => 3,
            ],
            'auditLogs' => $auditLogs,
            'significantTransactions' => $filteredSignificantTransactions,
        ];
    }
}
