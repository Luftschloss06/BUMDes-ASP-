<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UnduhanXlsx;
use App\Support\Tenant;
use App\Support\XlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardPemdesController extends Controller
{
    use UnduhanXlsx;
    /**
     * Dashboard pengawasan Pemdes. Semua angka berasal dari transaksi sah.
     */
    public function index(Request $request)
    {
        $anchor = $this->anchorDate();
        $periodOptions = $this->periodOptions($anchor);
        $unitOptions = $this->unitOptions();

        $selectedPeriod = (string) $request->input('period', $anchor->format('Y-m'));
        $selectedPeriod = array_key_exists($selectedPeriod, $periodOptions)
            ? $selectedPeriod
            : $anchor->format('Y-m');

        $selectedUnit = (string) $request->input('unit', 'all');
        $selectedUnit = array_key_exists($selectedUnit, $unitOptions)
            ? $selectedUnit
            : 'all';

        return view('dashboard.pemdes', $this->buildSupervisoryData(
            $selectedPeriod,
            $selectedUnit,
            $anchor,
            $periodOptions,
            $unitOptions
        ));
    }

    /**
     * Unduh ringkasan Musdes sebagai CSV UTF-8 atau HTML siap cetak.
     */
    public function unduhBerkasMusdes(Request $request, string $format)
    {
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);

        $anchor = $this->anchorDate();
        $periodOptions = $this->periodOptions($anchor);
        $unitOptions = $this->unitOptions();
        $selectedPeriod = (string) $request->input('period', $anchor->format('Y-m'));
        $selectedUnit = (string) $request->input('unit', 'all');

        $selectedPeriod = array_key_exists($selectedPeriod, $periodOptions) ? $selectedPeriod : $anchor->format('Y-m');
        $selectedUnit = array_key_exists($selectedUnit, $unitOptions) ? $selectedUnit : 'all';
        $data = $this->buildSupervisoryData($selectedPeriod, $selectedUnit, $anchor, $periodOptions, $unitOptions);

        if ($format === 'xlsx') {
            $baseName = 'Bundel_Musdes_BUMDes_' . $selectedPeriod;

            if ($this->bisaUnduhXlsx()) {
                $headers = ['Komponen Keuangan', 'Nominal (Rp)'];

                $komponen = [
                    ['Total Omzet Pemasukan', (float) $data['metrics']['pemasukan']],
                    ['Total Beban Usaha BUMDes', (float) $data['metrics']['beban']],
                    ['Laba Bersih BUMDes (Surplus)', (float) $data['metrics']['laba_bersih']],
                    ['Proyeksi PADes (40%)', (float) $data['dividen']['pades']],
                    ['Penambahan Modal (30%)', (float) $data['dividen']['modal']],
                    ['Dana Cadangan (20%)', (float) $data['dividen']['cadangan']],
                    ['Dana Sosial (10%)', (float) $data['dividen']['sosial']],
                ];

                $writer = (new XlsxWriter('Bundel Musdes'))->setWidths([48, 24]);
                $writer->addTitleRow('BUNDEL PERTANGGUNGJAWABAN MUSDES - ' . mb_strtoupper($data['entitasNama']), count($headers));
                $writer->addMetaRow('Periode', $data['periodOptions'][$selectedPeriod], count($headers));
                $writer->addMetaRow('Cakupan Unit', $data['unitOptions'][$selectedUnit], count($headers));
                $writer->addMetaRow('Dicetak', now()->format('d/m/Y H:i') . ' WIB', count($headers));
                $writer->addEmptyRow();
                $writer->addHeaderRow($headers);

                foreach ($komponen as [$label, $nominal]) {
                    $writer->addDataRow([$label, $nominal], [1]);
                }

                $writer->addEmptyRow();
                $writer->addTotalRow(['Total Pemasukan', (float) $data['metrics']['pemasukan']], 1);

                return $this->unduhXlsx($writer, $baseName . '.xlsx');
            }

            $handle = fopen('php://temp', 'w+');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            foreach ([
                ['BUNDEL PERTANGGUNGJAWABAN MUSDES - ' . $data['entitasNama']],
                ['Periode', $data['periodOptions'][$selectedPeriod]],
                ['Cakupan Unit', $data['unitOptions'][$selectedUnit]],
                [],
                ['Komponen Keuangan', 'Nominal (Rp)'],
                ['Total Omzet Pemasukan', $data['metrics']['pemasukan']],
                ['Total Beban Usaha BUMDes', $data['metrics']['beban']],
                ['Laba Bersih BUMDes (Surplus)', $data['metrics']['laba_bersih']],
                ['Proyeksi PADes (40%)', $data['dividen']['pades']],
                ['Penambahan Modal (30%)', $data['dividen']['modal']],
                ['Dana Cadangan (20%)', $data['dividen']['cadangan']],
                ['Dana Sosial (10%)', $data['dividen']['sosial']],
            ] as $line) {
                fputcsv($handle, $line, ';');
            }
            rewind($handle);
            $content = stream_get_contents($handle);
            fclose($handle);

            return response($content, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $baseName . '.csv"',
            ]);
        }

        $content = view('dashboard.pemdes', $data)->render();

        return response($content, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Bundel_Musdes_BUMDes_' . $selectedPeriod . '.html"',
        ]);
    }

    private function anchorDate(): Carbon
    {
        $latest = DB::table('transaksi_keuangans')
            ->where('bumdes_code', Tenant::code())
            ->where('status', 'success')
            ->max('tanggal_transaksi');

        return $latest ? Carbon::parse($latest)->startOfMonth() : Carbon::now()->startOfMonth();
    }

    /**
     * @return array<string, string>
     */
    private function periodOptions(Carbon $anchor): array
    {
        return [
            $anchor->format('Y-m') => 'T.A. ' . $anchor->year . ' - ' . $anchor->translatedFormat('F') . ' (Bulan Data Terakhir)',
            $anchor->year . '-Q4' => 'T.A. ' . $anchor->year . ' - Triwulan IV (Oktober - Desember)',
            $anchor->year . '-Q3' => 'T.A. ' . $anchor->year . ' - Triwulan III (Juli - September)',
            $anchor->year . '-Q2' => 'T.A. ' . $anchor->year . ' - Triwulan II (April - Juni)',
            $anchor->year . '-Q1' => 'T.A. ' . $anchor->year . ' - Triwulan I (Januari - Maret)',
            ($anchor->year - 1) . '-FULL' => 'T.A. ' . ($anchor->year - 1) . ' - Konsolidasi Tahunan',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function unitOptions(): array
    {
        $options = ['all' => 'Konsolidasi Desa (Seluruh Unit)'];

        foreach (DB::table('unit_usahas')->where('bumdes_code', Tenant::code())->orderBy('id')->get(['id', 'nama_unit', 'kategori']) as $unit) {
            $key = $this->unitKey($unit->kategori, (int) $unit->id);
            $options[$key] = $unit->nama_unit;
        }

        return $options;
    }

    private function unitKey(?string $category, int $id): string
    {
        $known = [
            'Air Bersih' => 'air',
            'Perdagangan' => 'sembako',
            'Pariwisata' => 'wisata',
            'Penyewaan' => 'alsintan',
        ];

        return $known[$category] ?? 'unit-' . $id;
    }

    /**
     * @param array<string, string> $periodOptions
     * @param array<string, string> $unitOptions
     */
    private function buildSupervisoryData(
        string $selectedPeriod,
        string $selectedUnit,
        Carbon $anchor,
        array $periodOptions,
        array $unitOptions
    ): array {
        [$start, $end] = $this->periodRange($selectedPeriod, $anchor);
        $startDate = $start->toDateString();
        $endDate = $end->toDateString();
        $current = $this->totals($startDate, $endDate, $selectedUnit);
        $previous = $this->previousTotals($startDate, $endDate, $selectedUnit);
        $labaBersih = $current['pemasukan'] - $current['beban'];
        $rasioBeban = $current['pemasukan'] > 0 ? ($current['beban'] / $current['pemasukan']) * 100 : 0.0;
        $margin = $current['pemasukan'] > 0 ? ($labaBersih / $current['pemasukan']) * 100 : 0.0;
        $profile = DB::table('bumdes_profiles')->where('bumdes_code', Tenant::code())->first();
        $growth = $this->growth($current['pemasukan'], $previous['pemasukan']);
        $statusBeban = $rasioBeban <= 45 ? 'Rasio beban aman' : 'Perlu telaah rasio beban';

        return [
            'periodOptions' => $periodOptions,
            'unitOptions' => $unitOptions,
            'selectedPeriod' => $selectedPeriod,
            'selectedUnit' => $selectedUnit,
            'desaInfo' => $profile
                ? trim(implode(', ', array_filter([$profile->nama_desa, $profile->kecamatan, $profile->kabupaten])))
                : 'Data profil desa belum diisi',
            'entitasNama' => $profile->nama_bumdes ?? 'BUMDes Tirta Mandiri Sejahtera',
            'pengawasNama' => auth()->user()?->name ?? 'Pemerintah Desa',
            'statusKunciBuku' => 'Data transaksi sah sampai ' . $end->translatedFormat('d F Y'),
            'periodRangeLabel' => $start->translatedFormat('d M Y') . ' - ' . $end->translatedFormat('d M Y'),
            'metrics' => [
                'pemasukan' => $current['pemasukan'],
                'growth' => $this->growthLabel($growth),
                'growth_positive' => $growth >= 0,
                'beban' => $current['beban'],
                'rasio_beban' => number_format($rasioBeban, 1, ',', '.') . '% dari omzet',
                'efisiensi_pagu' => $statusBeban,
                'laba_bersih' => $labaBersih,
                'marjin' => 'Margin ' . number_format($margin, 1, ',', '.') . '%',
                'jumlah_transaksi' => $current['jumlah'],
            ],
            'dividen' => $this->dividen($labaBersih),
            'unitCards' => $this->unitCards($startDate, $endDate, $selectedUnit),
            'trend' => $this->monthlyTrend($end, $selectedUnit),
        ];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function periodRange(string $period, Carbon $anchor): array
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $period, $matches)) {
            $month = Carbon::create((int) $matches[1], (int) $matches[2], 1);

            return [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()];
        }

        if (preg_match('/^(\d{4})-Q([1-3])$/', $period, $matches)) {
            $year = (int) $matches[1];
            $quarter = (int) $matches[2];
            $startMonth = (($quarter - 1) * 3) + 1;
            $start = Carbon::create($year, $startMonth, 1);

            return [$start->startOfMonth(), $start->copy()->addMonths(2)->endOfMonth()];
        }

        if (preg_match('/^(\d{4})-FULL$/', $period, $matches)) {
            return [Carbon::create((int) $matches[1], 1, 1), Carbon::create((int) $matches[1], 12, 31)->endOfDay()];
        }

        return [$anchor->copy()->startOfMonth(), $anchor->copy()->endOfMonth()];
    }

    private function baseQuery(string $startDate, string $endDate, string $selectedUnit)
    {
        $query = DB::table('transaksi_keuangans as t')
            ->where('t.bumdes_code', Tenant::code())
            ->where('t.status', 'success')
            ->whereBetween(DB::raw('DATE(t.tanggal_transaksi)'), [$startDate, $endDate]);

        if ($selectedUnit !== 'all') {
            $unitId = $this->unitId($selectedUnit);
            if ($unitId !== null) {
                $query->where('t.unit_usaha_id', $unitId);
            }
        }

        return $query;
    }

    private function unitId(string $selectedUnit): ?int
    {
        $units = DB::table('unit_usahas')->where('bumdes_code', Tenant::code())->get(['id', 'kategori']);

        foreach ($units as $unit) {
            if ($this->unitKey($unit->kategori, (int) $unit->id) === $selectedUnit) {
                return (int) $unit->id;
            }
        }

        return null;
    }

    /** @return array{pemasukan: float, beban: float, jumlah: int, void: int} */
    private function totals(string $startDate, string $endDate, string $selectedUnit): array
    {
        $base = $this->baseQuery($startDate, $endDate, $selectedUnit);

        return [
            'pemasukan' => (float) (clone $base)->where('t.jenis_arus', 'in')->sum('t.nominal'),
            'beban' => (float) (clone $base)->where('t.jenis_arus', 'out')->sum('t.nominal'),
            'jumlah' => (int) (clone $base)->count('t.id'),
            'void' => $this->voidCount($startDate, $endDate, $selectedUnit),
        ];
    }

    private function voidCount(string $startDate, string $endDate, string $selectedUnit): int
    {
        $query = DB::table('transaksi_keuangans as t')
            ->where('t.bumdes_code', Tenant::code())
            ->where('t.status', 'voided')
            ->whereBetween(DB::raw('DATE(t.tanggal_transaksi)'), [$startDate, $endDate]);

        if ($selectedUnit !== 'all' && ($unitId = $this->unitId($selectedUnit)) !== null) {
            $query->where('t.unit_usaha_id', $unitId);
        }

        return (int) $query->count('t.id');
    }

    /** @return array{pemasukan: float, beban: float} */
    private function previousTotals(string $startDate, string $endDate, string $selectedUnit): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $days = max(1, $start->diffInDays($end) + 1);
        $previousEnd = $start->copy()->subDay();
        $previousStart = $previousEnd->copy()->subDays($days - 1);
        $previous = $this->totals($previousStart->toDateString(), $previousEnd->toDateString(), $selectedUnit);

        return ['pemasukan' => $previous['pemasukan'], 'beban' => $previous['beban']];
    }

    private function growth(float $current, float $previous): float
    {
        return abs($previous) < 0.01 ? ($current > 0 ? 100.0 : 0.0) : (($current - $previous) / abs($previous)) * 100;
    }

    private function growthLabel(float $growth): string
    {
        return ($growth >= 0 ? '+' : '') . number_format($growth, 1, ',', '.') . '%';
    }

    /** @return array{pades: int, modal: int, cadangan: int, sosial: int} */
    private function dividen(float $laba): array
    {
        $laba = max(0, (int) round($laba));
        $pades = (int) round($laba * 0.4);
        $modal = (int) round($laba * 0.3);
        $cadangan = (int) round($laba * 0.2);

        return ['pades' => $pades, 'modal' => $modal, 'cadangan' => $cadangan, 'sosial' => $laba - $pades - $modal - $cadangan];
    }

    private function unitCards(string $startDate, string $endDate, string $selectedUnit): array
    {
        $palette = [
            ['badge' => 'Layanan Publik', 'badge_class' => 'bg-primary/10 text-primary', 'icon_class' => 'text-primary'],
            ['badge' => 'Usaha Desa', 'badge_class' => 'bg-secondary-container/40 text-on-secondary-container', 'icon_class' => 'text-secondary'],
            ['badge' => 'Pemberdayaan', 'badge_class' => 'bg-tertiary-fixed text-on-tertiary-fixed', 'icon_class' => 'text-tertiary'],
            ['badge' => 'Operasional', 'badge_class' => 'bg-surface-container-high text-on-surface-variant', 'icon_class' => 'text-on-surface-variant'],
        ];

        $units = DB::table('unit_usahas')->where('bumdes_code', Tenant::code())->orderBy('id')->get();
        if ($selectedUnit !== 'all') {
            $unitId = $this->unitId($selectedUnit);
            $units = $units->filter(fn ($unit) => (int) $unit->id === $unitId)->values();
        }

        return $units->values()->map(function ($unit, $index) use ($startDate, $endDate, $palette) {
            $key = $this->unitKey($unit->kategori, (int) $unit->id);
            $totals = $this->totals($startDate, $endDate, $key);
            $margin = $totals['pemasukan'] > 0 ? (($totals['pemasukan'] - $totals['beban']) / $totals['pemasukan']) * 100 : 0;
            $color = $palette[$index % count($palette)];
            $hasData = $totals['jumlah'] > 0;

            return [
                'key' => $key,
                'badge' => $color['badge'],
                'badge_class' => $color['badge_class'],
                'icon' => $unit->ikon ?: 'store',
                'icon_class' => $color['icon_class'],
                'nama' => $unit->nama_unit,
                'deskripsi' => $unit->deskripsi_operasional ?: ($unit->keterangan_singkat ?: 'Unit usaha BUMDes'),
                'label_masuk' => 'Pemasukan:',
                'masuk' => $totals['pemasukan'],
                'label_beban' => 'Beban Operasional:',
                'beban' => $totals['beban'],
                'surplus' => $totals['pemasukan'] - $totals['beban'],
                'footer_icon' => $hasData ? 'receipt_long' : 'info',
                'footer_info' => $hasData ? $totals['jumlah'] . ' transaksi sah' : 'Belum ada transaksi sah',
                'footer_status' => !$unit->status_aktif ? 'Nonaktif' : ($hasData ? 'Margin ' . number_format($margin, 1, ',', '.') . '%' : 'Menunggu data'),
                'footer_status_class' => !$unit->status_aktif ? 'text-outline' : ($hasData ? 'text-secondary' : 'text-outline'),
            ];
        })->all();
    }

    private function monthlyTrend(Carbon $end, string $selectedUnit): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $end->copy()->startOfMonth()->subMonthsNoOverflow($i);
            $totals = $this->totals($month->toDateString(), $month->copy()->endOfMonth()->toDateString(), $selectedUnit);
            $months[] = [
                'label' => $month->translatedFormat('M'),
                'pemasukan' => $totals['pemasukan'],
                'beban' => $totals['beban'],
                'laba' => $totals['pemasukan'] - $totals['beban'],
                'active' => $month->isSameMonth($end),
            ];
        }

        $scale = max(1, ...array_map(fn ($item) => max($item['pemasukan'], $item['beban'], abs($item['laba'])), $months));

        return array_map(function ($month) use ($scale) {
            return $month + [
                'pemasukan_pct' => (int) round($month['pemasukan'] / $scale * 100),
                'beban_pct' => (int) round($month['beban'] / $scale * 100),
                'laba_pct' => max(0, (int) round($month['laba'] / $scale * 100)),
            ];
        }, $months);
    }
}
