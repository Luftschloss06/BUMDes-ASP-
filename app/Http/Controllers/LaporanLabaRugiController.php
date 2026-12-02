<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanLabaRugiController extends Controller
{
    /**
     * Menampilkan halaman Laporan Laba Rugi BUMDes Tirta Mandiri Sejahtera.
     */
    public function index(Request $request)
    {
        $selectedUnit = $request->input('unit', 'all');
        $preset = $request->input('preset', 'bulan_ini');
        $startDate = $request->input('start_date', '2024-10-01');
        $endDate = $request->input('end_date', '2024-10-31');

        // Penyesuaian tanggal otomatis jika memilih preset cepat
        if ($request->filled('preset') && !$request->has('custom_date')) {
            switch ($preset) {
                case 'triwulan_3':
                    $startDate = '2024-07-01';
                    $endDate = '2024-09-30';
                    break;
                case 'ytd_2024':
                    $startDate = '2024-01-01';
                    $endDate = '2024-10-31';
                    break;
                case 'tahun_2023':
                    $startDate = '2023-01-01';
                    $endDate = '2023-12-31';
                    break;
                case 'bulan_ini':
                default:
                    $startDate = '2024-10-01';
                    $endDate = '2024-10-31';
                    break;
            }
        }

        $data = $this->buildReportData($selectedUnit, $startDate, $endDate, $preset);

        return view('laporan.laba-rugi', $data);
    }

    /**
     * Mengekspor data Laporan Laba Rugi ke format CSV/Excel (.xlsx-compatible).
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $selectedUnit = $request->input('unit', 'all');
        $preset = $request->input('preset', 'bulan_ini');
        $startDate = $request->input('start_date', '2024-10-01');
        $endDate = $request->input('end_date', '2024-10-31');

        $data = $this->buildReportData($selectedUnit, $startDate, $endDate, $preset);
        $filename = 'Laporan_Laba_Rugi_BUMDes_' . $selectedUnit . '_' . $startDate . '_sd_' . $endDate . '.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 agar terbaca rapi di Microsoft Excel
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['LAPORAN LABA RUGI - BUMDes TIRTA MANDIRI SEJAHTERA'], ';');
            fputcsv($handle, ['Periode', $data['periodeLabel']], ';');
            fputcsv($handle, ['Unit Usaha', $data['unitLabel']], ';');
            fputcsv($handle, [], ';');

            fputcsv($handle, ['Kode Akun', 'Uraian Akun Rekening Keuangan', 'Unit Penanggungjawab', 'Realisasi (IDR)'], ';');
            fputcsv($handle, ['1. PENDAPATAN OPERASIONAL (KODE 4-000)'], ';');
            foreach ($data['pendapatanItems'] as $item) {
                fputcsv($handle, [$item['kode'], $item['uraian'], $item['unit_nama'], $item['jumlah']], ';');
            }
            fputcsv($handle, ['', 'TOTAL PENDAPATAN OPERASIONAL (A)', '', $data['summary']['total_pendapatan']], ';');
            fputcsv($handle, [], ';');

            fputcsv($handle, ['2. BEBAN OPERASIONAL (KODE 5-000)'], ';');
            foreach ($data['bebanItems'] as $item) {
                fputcsv($handle, [$item['kode'], $item['uraian'], $item['unit_nama'], $item['jumlah']], ';');
            }
            fputcsv($handle, ['', 'TOTAL BEBAN OPERASIONAL (B)', '', $data['summary']['total_beban']], ';');
            fputcsv($handle, [], ';');

            fputcsv($handle, ['', 'LABA BERSIH TAHUN BERJALAN (A - B)', '', $data['summary']['laba_bersih']], ';');
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Menyusun struktur data laporan (dapat dihubungkan ke Eloquent Model Jurnal/Akun).
     */
    private function buildReportData(string $selectedUnit, string $startDate, string $endDate, string $preset): array
    {
        $units = [
            'all' => 'Semua Unit Usaha (Konsolidasi)',
            'pam' => 'PAM Tirta Sejahtera (Air Bersih)',
            'sembako' => 'Toko Sembako Berkah',
            'wisata' => 'Ekowisata Sendang Geulis',
            'alsintan' => 'Sewa Traktor & Alsintan',
        ];

        $multiplier = match ($preset) {
            'triwulan_3' => 2.85,
            'ytd_2024' => 9.4,
            'tahun_2023' => 11.2,
            default => 1.0,
        };

        $allPendapatan = [
            [
                'kode' => '4-101',
                'uraian' => 'Pendapatan Penjualan Air Bersih & Meteran',
                'unit_key' => 'pam',
                'unit_nama' => 'PAM Tirta Sejahtera',
                'jumlah' => (int) round(28200000 * $multiplier),
            ],
            [
                'kode' => '4-201',
                'uraian' => 'Penjualan Retail & Sembako Warga',
                'unit_key' => 'sembako',
                'unit_nama' => 'Toko Sembako Berkah',
                'jumlah' => (int) round(7850000 * $multiplier),
            ],
            [
                'kode' => '4-301',
                'uraian' => 'Retribusi Tiket Masuk & Wahana Wisata',
                'unit_key' => 'wisata',
                'unit_nama' => 'Ekowisata Sendang Geulis',
                'jumlah' => (int) round(10600000 * $multiplier),
            ],
            [
                'kode' => '4-401',
                'uraian' => 'Pendapatan Jasa Sewa Alsintan & Traktor Tani',
                'unit_key' => 'alsintan',
                'unit_nama' => 'Sewa Alsintan & Traktor',
                'jumlah' => (int) round(2000000 * $multiplier),
            ],
        ];

        $allBeban = [
            [
                'kode' => '5-101',
                'uraian' => 'Beban Tarif Listrik PLN Pompa Submersible',
                'unit_key' => 'pam',
                'unit_nama' => 'PAM Tirta Sejahtera',
                'jumlah' => (int) round(4120000 * $multiplier),
            ],
            [
                'kode' => '5-102',
                'uraian' => 'Beban Pemeliharaan Pipa & Fitting Distribusi',
                'unit_key' => 'pam',
                'unit_nama' => 'PAM Tirta Sejahtera',
                'jumlah' => (int) round(2450000 * $multiplier),
            ],
            [
                'kode' => '5-201',
                'uraian' => 'Harga Pokok Penjualan (HPP Bahan Pokok Sembako)',
                'unit_key' => 'sembako',
                'unit_nama' => 'Toko Sembako Berkah',
                'jumlah' => (int) round(5200000 * $multiplier),
            ],
            [
                'kode' => '5-301',
                'uraian' => 'Beban Kebersihan, Keamanan & Petugas Wisata',
                'unit_key' => 'wisata',
                'unit_nama' => 'Ekowisata Sendang Geulis',
                'jumlah' => (int) round(2750000 * $multiplier),
            ],
            [
                'kode' => '5-501',
                'uraian' => 'Beban Administrasi, ATK & Operasional Kantor BUMDes',
                'unit_key' => 'sekretariat',
                'unit_nama' => 'Sekretariat BUMDes',
                'jumlah' => (int) round(1800000 * $multiplier),
            ],
        ];

        $pendapatanItems = $selectedUnit === 'all'
            ? $allPendapatan
            : array_values(array_filter($allPendapatan, fn($item) => $item['unit_key'] === $selectedUnit));

        $bebanItems = $selectedUnit === 'all'
            ? $allBeban
            : array_values(array_filter($allBeban, fn($item) => $item['unit_key'] === $selectedUnit));

        $totalPendapatan = array_sum(array_column($pendapatanItems, 'jumlah'));
        $totalBeban = array_sum(array_column($bebanItems, 'jumlah'));
        $labaBersih = $totalPendapatan - $totalBeban;

        $rasioBeban = $totalPendapatan > 0 ? round(($totalBeban / $totalPendapatan) * 100, 1) : 0;
        $marginBersih = $totalPendapatan > 0 ? round(($labaBersih / $totalPendapatan) * 100, 1) : 0;

        $trendBulanan = [
            ['bulan' => 'Mei', 'pendapatan_pct' => 65, 'beban_pct' => 30, 'laba_pct' => 48, 'pendapatan_label' => 'Rp 38 Jt', 'beban_label' => 'Rp 14 Jt', 'laba_label' => 'Rp 24 Jt', 'active' => false],
            ['bulan' => 'Jun', 'pendapatan_pct' => 70, 'beban_pct' => 28, 'laba_pct' => 52, 'pendapatan_label' => 'Rp 41 Jt', 'beban_label' => 'Rp 13.5 Jt', 'laba_label' => 'Rp 27.5 Jt', 'active' => false],
            ['bulan' => 'Jul', 'pendapatan_pct' => 74, 'beban_pct' => 32, 'laba_pct' => 56, 'pendapatan_label' => 'Rp 43.5 Jt', 'beban_label' => 'Rp 15 Jt', 'laba_label' => 'Rp 28.5 Jt', 'active' => false],
            ['bulan' => 'Agu', 'pendapatan_pct' => 80, 'beban_pct' => 31, 'laba_pct' => 61, 'pendapatan_label' => 'Rp 46 Jt', 'beban_label' => 'Rp 14.8 Jt', 'laba_label' => 'Rp 31.2 Jt', 'active' => false],
            ['bulan' => 'Sep', 'pendapatan_pct' => 76, 'beban_pct' => 34, 'laba_pct' => 54, 'pendapatan_label' => 'Rp 43.2 Jt', 'beban_label' => 'Rp 15.8 Jt', 'laba_label' => 'Rp 27.4 Jt', 'active' => false],
            ['bulan' => "Okt '24", 'pendapatan_pct' => 88, 'beban_pct' => 33, 'laba_pct' => 68, 'pendapatan_label' => 'Rp 48.65 Jt', 'beban_label' => 'Rp 16.32 Jt', 'laba_label' => 'Rp 32.33 Jt', 'active' => true],
        ];

        $unitContributions = [
            [
                'nama' => 'PAM Tirta Mandiri (Air Minum Bersih)',
                'persentase' => 58.0,
                'nominal' => (int) round(18751400 * $multiplier),
                'dot_color' => 'bg-primary',
                'bar_color' => 'bg-primary',
                'text_color' => 'text-primary',
            ],
            [
                'nama' => 'Ekowisata Sendang Geulis',
                'persentase' => 26.0,
                'nominal' => (int) round(8405800 * $multiplier),
                'dot_color' => 'bg-secondary',
                'bar_color' => 'bg-secondary',
                'text_color' => 'text-secondary',
            ],
            [
                'nama' => 'Toko Sembako Berkah',
                'persentase' => 12.0,
                'nominal' => (int) round(3879600 * $multiplier),
                'dot_color' => 'bg-tertiary-fixed-dim',
                'bar_color' => 'bg-tertiary-container',
                'text_color' => 'text-on-surface-variant',
            ],
            [
                'nama' => 'Sewa Traktor & Alsintan',
                'persentase' => 4.0,
                'nominal' => (int) round(1293200 * $multiplier),
                'dot_color' => 'bg-outline',
                'bar_color' => 'bg-outline',
                'text_color' => 'text-on-surface-variant',
            ],
        ];

        $signatures = [
            [
                'keterangan' => 'Disusun Oleh,',
                'jabatan' => 'Pengelola Keuangan BUMDes',
                'icon' => 'signature',
                'icon_bg' => 'bg-surface-container-high/60 text-primary',
                'nama' => 'Bpk. Hartono',
                'nomor' => 'NIP. BUMD-2019-012',
            ],
            [
                'keterangan' => 'Disetujui Oleh,',
                'jabatan' => 'Direktur Utama BUMDes',
                'icon' => 'draw',
                'icon_bg' => 'bg-secondary-container/40 text-primary',
                'nama' => 'Drs. H. Mulyadi Pratama',
                'nomor' => 'SK Kades No. 14/SK/TMS/2021',
            ],
            [
                'keterangan' => 'Mengetahui & Mengesahkan,',
                'jabatan' => 'Kepala Desa Sukamaju (Penasihat)',
                'icon' => 'approval',
                'icon_bg' => 'bg-surface-container-high/60 text-secondary',
                'nama' => 'H. Ahmad Subarkah, S.Sos.',
                'nomor' => 'NIPD. 197405122002121003',
            ],
        ];

        Carbon::setLocale('id');
        $endFormatted = Carbon::parse($endDate)->translatedFormat('d F Y');

        return [
            'units' => $units,
            'selectedUnit' => $selectedUnit,
            'unitLabel' => $units[$selectedUnit] ?? $units['all'],
            'preset' => $preset,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'periodeLabel' => 'Periode yang berakhir pada ' . $endFormatted,
            'pendapatanItems' => $pendapatanItems,
            'bebanItems' => $bebanItems,
            'summary' => [
                'total_pendapatan' => $totalPendapatan,
                'total_beban' => $totalBeban,
                'laba_bersih' => $labaBersih,
                'rasio_beban' => $rasioBeban,
                'margin_bersih' => $marginBersih,
                'growth_pendapatan' => '+12.4%',
                'growth_laba' => '+18.2%',
                'jumlah_jurnal' => (int) round(145 * $multiplier),
                'hash_kredensial' => '#BD-847291-OKT24',
                'waktu_cetak' => '31 Okt 2024, 18:30 WIB',
            ],
            'trendBulanan' => $trendBulanan,
            'unitContributions' => $unitContributions,
            'signatures' => $signatures,
        ];
    }
}
