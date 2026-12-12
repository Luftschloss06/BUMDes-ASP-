<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UnduhanXlsx;
use App\Services\LaporanKeuanganService;
use App\Support\Tenant;
use App\Support\XlsxWriter;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class LaporanLabaRugiController extends Controller
{
    use UnduhanXlsx;
    /**
     * Menampilkan Laporan Laba Rugi yang dihitung langsung dari jurnal resmi.
     */
    public function index(Request $request)
    {
        $service = new LaporanKeuanganService();
        $units = $service->unitOptions();
        $anchor = $service->latestAnchor();

        $selectedUnit = $this->resolveUnit($request->input('unit', 'all'), $units);
        [$start, $end, $preset, $isCustom] = $this->resolvePeriode($request, $anchor);

        $data = $this->buildReportData($service, $selectedUnit, $start, $end, $preset, $isCustom, $units, $anchor);

        return view('laporan.laba-rugi', $data);
    }

    /**
     * Mengekspor data Laporan Laba Rugi ke berkas Excel (.xlsx) bertabel.
     *
     * Jika ekstensi zip tidak tersedia di server, ekspor dialihkan ke CSV
     * agar pengguna tetap mendapat berkas yang bisa dibuka.
     */
    public function exportExcel(Request $request): BinaryFileResponse|StreamedResponse
    {
        $service = new LaporanKeuanganService();
        $units = $service->unitOptions();
        $anchor = $service->latestAnchor();

        $selectedUnit = $this->resolveUnit($request->input('unit', 'all'), $units);
        [$start, $end, $preset, $isCustom] = $this->resolvePeriode($request, $anchor);

        $data = $this->buildReportData($service, $selectedUnit, $start, $end, $preset, $isCustom, $units, $anchor);

        $baseName = 'Laporan_Laba_Rugi_' . $this->slug($data['bumdesNama'])
            . '_' . $selectedUnit . '_' . $start->format('Ymd') . '_sd_' . $end->format('Ymd');

        if (class_exists(ZipArchive::class)) {
            return $this->downloadXlsx($data, $baseName . '.xlsx');
        }

        return $this->streamCsv($data, $baseName . '.csv');
    }

    /**
     * Susun berkas .xlsx bertabel: judul, identitas laporan, rincian akun,
     * subtotal, dan laba bersih.
     */
    private function downloadXlsx(array $data, string $filename): BinaryFileResponse
    {
        $writer = (new XlsxWriter('Laba Rugi'))->setWidths([16, 52, 34, 20]);

        $writer->addRow([['v' => 'LAPORAN LABA RUGI - ' . mb_strtoupper($data['bumdesNama']), 's' => XlsxWriter::STYLE_TITLE]]);
        $writer->merge('A1:D1');

        $metadata = [
            ['Wilayah', $data['wilayah']],
            ['Periode', $data['periodeLabel']],
            ['Unit Usaha', $data['unitLabel']],
            ['Dicetak', $data['summary']['waktu_cetak']],
            ['Kode Verifikasi', $data['summary']['hash_kredensial']],
        ];

        foreach ($metadata as [$label, $value]) {
            $row = $writer->rowCount() + 1;
            $writer->addRow([
                ['v' => $label, 's' => XlsxWriter::STYLE_META_LABEL],
                ['v' => $value, 's' => XlsxWriter::STYLE_META_VALUE],
            ]);
            $writer->merge("B{$row}:D{$row}");
        }

        $writer->addEmptyRow();

        $writer->addRow([
            ['v' => 'Kode Akun', 's' => XlsxWriter::STYLE_HEADER],
            ['v' => 'Uraian Akun Rekening Keuangan', 's' => XlsxWriter::STYLE_HEADER],
            ['v' => 'Unit Penanggungjawab', 's' => XlsxWriter::STYLE_HEADER],
            ['v' => 'Realisasi (IDR)', 's' => XlsxWriter::STYLE_HEADER],
        ]);

        $this->tulisSeksi($writer, '1. PENDAPATAN OPERASIONAL (KODE 4-000)');
        foreach ($data['pendapatanItems'] as $item) {
            $this->tulisItem($writer, $item);
        }
        $this->tulisTotal($writer, 'TOTAL PENDAPATAN OPERASIONAL (A)', $data['summary']['total_pendapatan']);

        $writer->addEmptyRow();

        $this->tulisSeksi($writer, '2. BEBAN OPERASIONAL (KODE 5-000)');
        foreach ($data['bebanItems'] as $item) {
            $this->tulisItem($writer, $item);
        }
        $this->tulisTotal($writer, 'TOTAL BEBAN OPERASIONAL (B)', $data['summary']['total_beban']);

        $writer->addEmptyRow();

        $this->tulisTotal($writer, 'LABA BERSIH TAHUN BERJALAN (A - B)', $data['summary']['laba_bersih']);

        $writer->addEmptyRow();

        $row = $writer->rowCount() + 1;
        $writer->addRow([[
            'v' => 'Laporan dibentuk otomatis dari ' . (int) $data['summary']['jumlah_jurnal']
                . ' entri jurnal berpasangan. Selisih rekonsiliasi: '
                . $data['summary']['rekonsiliasi_label'] . '.',
            's' => XlsxWriter::STYLE_META_VALUE,
        ]]);
        $writer->merge("A{$row}:D{$row}");

        return $this->unduhXlsx($writer, $filename);
    }

    private function tulisSeksi(XlsxWriter $writer, string $judul): void
    {
        $row = $writer->rowCount() + 1;
        $writer->addRow([
            ['v' => $judul, 's' => XlsxWriter::STYLE_SECTION],
            ['v' => '', 's' => XlsxWriter::STYLE_SECTION],
            ['v' => '', 's' => XlsxWriter::STYLE_SECTION],
            ['v' => '', 's' => XlsxWriter::STYLE_SECTION],
        ]);
        $writer->merge("A{$row}:D{$row}");
    }

    /**
     * @param  array{kode: string, uraian: string, unit_nama: string, jumlah: float}  $item
     */
    private function tulisItem(XlsxWriter $writer, array $item): void
    {
        $writer->addRow([
            ['v' => $item['kode'], 's' => XlsxWriter::STYLE_CELL],
            ['v' => $item['uraian'], 's' => XlsxWriter::STYLE_CELL],
            ['v' => $item['unit_nama'], 's' => XlsxWriter::STYLE_CELL],
            ['v' => (float) $item['jumlah'], 's' => XlsxWriter::STYLE_NUMBER],
        ]);
    }

    private function tulisTotal(XlsxWriter $writer, string $label, float $nominal): void
    {
        $row = $writer->rowCount() + 1;
        $writer->addRow([
            ['v' => $label, 's' => XlsxWriter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => XlsxWriter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => XlsxWriter::STYLE_TOTAL_LABEL],
            ['v' => $nominal, 's' => XlsxWriter::STYLE_TOTAL_NUMBER],
        ]);
        $writer->merge("A{$row}:C{$row}");
    }

    /**
     * Cadangan bila ekstensi zip tidak tersedia: CSV pemisah titik koma.
     */
    private function streamCsv(array $data, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['LAPORAN LABA RUGI - ' . strtoupper($data['bumdesNama'])], ';');
            fputcsv($handle, ['Wilayah', $data['wilayah']], ';');
            fputcsv($handle, ['Periode', $data['periodeLabel']], ';');
            fputcsv($handle, ['Unit Usaha', $data['unitLabel']], ';');
            fputcsv($handle, ['Dicetak', $data['summary']['waktu_cetak']], ';');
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
     * @param array<string, string> $units
     */
    private function resolveUnit($value, array $units): string
    {
        $value = (string) $value;

        return array_key_exists($value, $units) ? $value : 'all';
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string, 3: bool}
     */
    private function resolvePeriode(Request $request, Carbon $anchor): array
    {
        $preset = (string) $request->input('preset', 'bulan_ini');
        $isCustom = $request->boolean('custom_date');

        if ($isCustom) {
            $start = $this->parseDate($request->input('start_date'));
            $end = $this->parseDate($request->input('end_date'));

            if ($start && $end) {
                if ($start->greaterThan($end)) {
                    [$start, $end] = [$end, $start];
                }

                return [$start->startOfDay(), $end->endOfDay(), $preset, true];
            }
        }

        switch ($preset) {
            case 'bulan_lalu':
                $start = $anchor->copy()->startOfMonth()->subMonthNoOverflow();
                $end = $start->copy()->endOfMonth();
                break;

            case 'triwulan':
                $quarter = (int) ceil($anchor->month / 3);
                $start = $anchor->copy()->month(($quarter - 1) * 3 + 1)->startOfMonth();
                $end = $start->copy()->addMonthsNoOverflow(2)->endOfMonth();
                break;

            case 'ytd':
                $start = $anchor->copy()->startOfYear();
                $end = $anchor->copy()->endOfMonth();
                break;

            case 'tahun_lalu':
                $start = $anchor->copy()->subYearNoOverflow()->startOfYear();
                $end = $start->copy()->endOfYear();
                break;

            case 'bulan_ini':
            default:
                $preset = 'bulan_ini';
                $start = $anchor->copy()->startOfMonth();
                $end = $anchor->copy()->endOfMonth();
                break;
        }

        return [$start->startOfDay(), $end->endOfDay(), $preset, false];
    }

    /**
     * @param array<string, string> $units
     */
    private function buildReportData(
        LaporanKeuanganService $service,
        string $selectedUnit,
        Carbon $start,
        Carbon $end,
        string $preset,
        bool $isCustom,
        array $units,
        Carbon $anchor
    ): array {
        Carbon::setLocale('id');

        $unitId = $selectedUnit === 'all' ? null : (int) $selectedUnit;
        $laba = $service->labaRugi($unitId, $start, $end);
        $trend = $service->trenBulanan($unitId, $end);

        $days = max(1, (int) $start->diffInDays($end) + 1);
        $previousEnd = $start->copy()->subDay()->endOfDay();
        $previousStart = $previousEnd->copy()->subDays($days - 1)->startOfDay();
        $previous = $service->labaRugi($unitId, $previousStart, $previousEnd);

        [$growthPendapatan, $growthPendapatanArah] = $this->growth($laba['total_pendapatan'], $previous['total_pendapatan']);
        [$growthLaba, $growthLabaArah] = $this->growth($laba['laba_bersih'], $previous['laba_bersih']);

        $maxTrend = 1.0;
        foreach ($trend as $month) {
            $maxTrend = max($maxTrend, $month['pendapatan'], $month['beban'], abs($month['laba']));
        }

        $trendBulanan = array_map(function (array $month) use ($maxTrend): array {
            return [
                'bulan' => $month['bulan'] . ($month['active'] ? '*' : ''),
                'pendapatan_pct' => $this->barPercent($month['pendapatan'], $maxTrend),
                'beban_pct' => $this->barPercent($month['beban'], $maxTrend),
                'laba_pct' => $this->barPercent(max(0, $month['laba']), $maxTrend),
                'pendapatan_label' => $this->shortRupiah($month['pendapatan']),
                'beban_label' => $this->shortRupiah($month['beban']),
                'laba_label' => $this->shortRupiah($month['laba']),
                'active' => $month['active'],
            ];
        }, $trend);

        $trendRangeLabel = $trend
            ? $trend[0]['label'] . ' – ' . end($trend)['label']
            : '-';

        $unitContributions = $service->kontribusiUnit($laba['unit_agg']);

        $unitHighlight = $this->unitHighlight($laba['unit_agg']);

        $totalPendapatan = $laba['total_pendapatan'];
        $totalBeban = $laba['total_beban'];
        $labaBersih = $laba['laba_bersih'];
        $rasioBeban = $totalPendapatan > 0 ? round(($totalBeban / $totalPendapatan) * 100, 1) : 0.0;
        $marginBersih = $totalPendapatan > 0 ? round(($labaBersih / $totalPendapatan) * 100, 1) : 0.0;

        $profile = DB::table('bumdes_profiles')
            ->where('bumdes_code', Tenant::code())
            ->first();

        $bumdesNama = $profile->nama_bumdes ?? 'BUMDes';
        $desa = $profile->nama_desa ?? '';
        $kabupaten = $profile->kabupaten ?? '';
        $provinsi = DB::table('bumdes')->where('bumdes_id', Tenant::id())->value('provinsi') ?? '';
        $kecamatan = trim((string) ($profile->kecamatan ?? ''));

        $wilayahParts = array_filter([
            $desa ? $this->beriAwalan($desa, 'Desa') : null,
            $kecamatan ? $this->beriAwalan($kecamatan, 'Kec.') : null,
            $kabupaten ? $this->beriAwalan($kabupaten, 'Kab.') : null,
            $provinsi,
        ]);
        $wilayah = $wilayahParts ? implode(', ', $wilayahParts) : '-';

        $namaPengelola = $profile->nama_pengelola ?? 'Pengelola Keuangan';
        $namaDirektur = $profile->direktur_utama ?? 'Direktur BUMDes';

        $totalJurnalDiperiksa = (int) $laba['total_jurnal_diperiksa'];
        $jurnalSeimbang = (int) $laba['jumlah_jurnal_seimbang'];
        $rekonsiliasiValid = $totalJurnalDiperiksa === 0 || $jurnalSeimbang === $totalJurnalDiperiksa;
        $jurnalTidakSeimbang = max(0, $totalJurnalDiperiksa - $jurnalSeimbang);
        $rekonsiliasiLabel = $rekonsiliasiValid
            ? 'Rp 0 (Valid & Seimbang)'
            : $jurnalTidakSeimbang . ' jurnal perlu diperiksa';

        $signatures = [
            [
                'keterangan' => 'Disusun Oleh,',
                'jabatan' => 'Pengelola Keuangan BUMDes',
                'icon' => 'signature',
                'icon_bg' => 'bg-surface-container-high/60 text-primary',
                'nama' => $namaPengelola,
                'nomor' => 'BUMDes ' . $desa,
            ],
            [
                'keterangan' => 'Disetujui Oleh,',
                'jabatan' => 'Direktur BUMDes',
                'icon' => 'draw',
                'icon_bg' => 'bg-secondary-container/40 text-primary',
                'nama' => $namaDirektur,
                'nomor' => 'BUMDes ' . $desa,
            ],
            [
                'keterangan' => 'Mengetahui & Mengesahkan,',
                'jabatan' => 'Kepala ' . $this->namaDesa($desa) . ' (Penasihat)',
                'icon' => 'approval',
                'icon_bg' => 'bg-surface-container-high/60 text-secondary',
                'nama' => 'Pemerintah ' . $this->namaDesa($desa),
                'nomor' => 'Musyawarah Desa (Musdes)',
            ],
        ];

        $hash = '#' . strtoupper(substr(hash('sha256', implode('|', [
            Tenant::code(),
            $selectedUnit,
            $start->toDateString(),
            $end->toDateString(),
            number_format($totalPendapatan, 2, '.', ''),
            number_format($totalBeban, 2, '.', ''),
            $laba['jumlah_jurnal'],
        ])), 0, 12));

        $presets = $this->presetLabels($anchor);

        return [
            'units' => $units,
            'presets' => $presets,
            'selectedUnit' => $selectedUnit,
            'unitLabel' => $units[$selectedUnit] ?? $units['all'],
            'preset' => $preset,
            'isCustom' => $isCustom,
            'startDate' => $start->toDateString(),
            'endDate' => $end->toDateString(),
            'periodeLabel' => 'Periode ' . $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y'),
            'bumdesNama' => $bumdesNama,
            'wilayah' => $wilayah,
            'pendapatanItems' => $laba['pendapatan_items'],
            'bebanItems' => $laba['beban_items'],
            'summary' => [
                'total_pendapatan' => $totalPendapatan,
                'total_beban' => $totalBeban,
                'laba_bersih' => $labaBersih,
                'rasio_beban' => $rasioBeban,
                'margin_bersih' => $marginBersih,
                'growth_pendapatan' => $growthPendapatan,
                'growth_pendapatan_arah' => $growthPendapatanArah,
                'growth_laba' => $growthLaba,
                'growth_laba_arah' => $growthLabaArah,
                'jumlah_jurnal' => $laba['jumlah_jurnal'],
                'jurnal_seimbang' => $jurnalSeimbang,
                'total_jurnal_diperiksa' => $totalJurnalDiperiksa,
                'rekonsiliasi_valid' => $rekonsiliasiValid,
                'rekonsiliasi_label' => $rekonsiliasiLabel,
                'hash_kredensial' => $hash,
                'waktu_cetak' => Carbon::now()->translatedFormat('d M Y, H:i') . ' WIB',
            ],
            'trendBulanan' => $trendBulanan,
            'trendRangeLabel' => $trendRangeLabel,
            'unitContributions' => $unitContributions,
            'unitHighlight' => $unitHighlight,
            'signatures' => $signatures,
        ];
    }

    private function parseDate($value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return array<string, string>
     */
    private function presetLabels(Carbon $anchor): array
    {
        Carbon::setLocale('id');

        $quarter = (int) ceil($anchor->month / 3);
        $previousMonth = $anchor->copy()->subMonthNoOverflow();

        return [
            'bulan_ini' => 'Bulan Ini (' . $anchor->translatedFormat('F Y') . ')',
            'bulan_lalu' => 'Bulan Lalu (' . $previousMonth->translatedFormat('F Y') . ')',
            'triwulan' => 'Triwulan ' . $quarter . ' (' . $anchor->translatedFormat('Y') . ')',
            'ytd' => 'Tahun Berjalan (YTD ' . $anchor->translatedFormat('Y') . ')',
            'tahun_lalu' => 'Tahun Buku ' . $anchor->copy()->subYearNoOverflow()->format('Y'),
        ];
    }

    /**
     * @return array{0: string, 1: string} [label, arah]
     */
    private function growth(float $current, float $previous): array
    {
        if (abs($previous) < 0.005) {
            return ['-', 'flat'];
        }

        $growth = (($current - $previous) / abs($previous)) * 100;
        $label = ($growth >= 0 ? '+' : '') . number_format($growth, 1, ',', '.') . '%';

        return [$label, $growth > 0 ? 'up' : ($growth < 0 ? 'down' : 'flat')];
    }

    private function barPercent(float $value, float $max): float
    {
        if ($value <= 0 || $max <= 0) {
            return 0.0;
        }

        return max(1.0, round(($value / $max) * 100, 1));
    }

    /**
     * @param array<int, array{id: int, nama: string, pendapatan: float, beban: float, laba: float}> $unitAgg
     */
    private function unitHighlight(array $unitAgg): string
    {
        $best = null;
        $bestMargin = null;

        foreach ($unitAgg as $agg) {
            if ($agg['pendapatan'] <= 0) {
                continue;
            }

            $margin = ($agg['laba'] / $agg['pendapatan']) * 100;

            if ($bestMargin === null || $margin > $bestMargin) {
                $bestMargin = $margin;
                $best = $agg;
            }
        }

        if ($best === null) {
            return 'Belum ada data pendapatan unit pada periode ini.';
        }

        return $best['nama'] . ' mencatat margin tertinggi (' . number_format($bestMargin, 1, ',', '.') . '%).';
    }

    private function shortRupiah(float $value): string
    {
        $absolute = abs($value);
        $sign = $value < 0 ? '-' : '';

        if ($absolute >= 1_000_000_000) {
            return $sign . 'Rp ' . number_format($absolute / 1_000_000_000, 2, ',', '.') . ' M';
        }

        if ($absolute >= 1_000_000) {
            return $sign . 'Rp ' . number_format($absolute / 1_000_000, 2, ',', '.') . ' Jt';
        }

        if ($absolute >= 1_000) {
            return $sign . 'Rp ' . number_format($absolute / 1_000, 1, ',', '.') . ' Rb';
        }

        return $sign . 'Rp ' . number_format($absolute, 0, ',', '.');
    }

    private function slug(string $value): string
    {
        $slug = preg_replace('/[^A-Za-z0-9]+/', '_', $value) ?? 'BUMDes';

        return trim($slug, '_');
    }

    /**
     * Tambahkan awalan wilayah sekali saja, misalnya "Kec. Ciawi" tetap
     * "Kec. Ciawi" dan "Ciawi" menjadi "Kec. Ciawi".
     */
    /**
     * Normalkan nama desa agar tidak menjadi "Desa Desa ...".
     */
    private function namaDesa(string $desa): string
    {
        $desa = trim($desa);

        if ($desa === '') {
            return 'Desa';
        }

        return str_starts_with(strtolower($desa), 'desa ') ? $desa : 'Desa ' . $desa;
    }

    private function beriAwalan(string $nilai, string $awalan): string
    {
        $nilai = trim($nilai);
        $kataPertama = strtolower(strtok($nilai, " .") ?: '');
        $awalanBersih = rtrim(strtolower($awalan), '.');

        $varian = match ($awalanBersih) {
            'kec' => ['kec', 'kecamatan'],
            'kab' => ['kab', 'kabupaten'],
            default => [$awalanBersih],
        };

        if (in_array($kataPertama, $varian, true)) {
            return $nilai;
        }

        return $awalan . ' ' . $nilai;
    }
}
