<?php

namespace App\Http\Controllers;

use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardPengelolaController extends Controller
{
    /**
     * Menampilkan Dashboard Pengelola berdasarkan data transaksi riil.
     */
    public function index(Request $request)
    {
        $units = $this->unitOptions();
        $anchor = $this->anchorDate();

        $selectedUnit = (string) $request->input('unit', 'all');
        if (!array_key_exists($selectedUnit, $units)) {
            $selectedUnit = 'all';
        }

        $selectedScope = (string) $request->input('scope', 'okt_2024');
        if (!in_array($selectedScope, ['harian', 'okt_2024', 'kustom'], true)) {
            $selectedScope = 'okt_2024';
        }

        [$startDate, $endDate] = $this->resolveRange($request, $selectedScope, $anchor);

        $data = $this->buildDashboardData($selectedUnit, $selectedScope, $startDate, $endDate, $anchor, $units);

        return view('dashboard.pengelola', $data);
    }

    /**
     * Tanggal transaksi terakhir sebagai jangkar periode dashboard.
     */
    private function anchorDate(): Carbon
    {
        $latest = DB::table('transaksi_keuangans')
            ->where('bumdes_code', Tenant::code())
            ->max('tanggal_transaksi');

        return $latest ? Carbon::parse($latest) : Carbon::now();
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveRange(Request $request, string $scope, Carbon $anchor): array
    {
        if ($scope === 'harian') {
            return [$anchor->toDateString(), $anchor->toDateString()];
        }

        if ($scope === 'kustom') {
            $start = $this->parseDate($request->input('start_date'));
            $end = $this->parseDate($request->input('end_date'));

            if ($start && $end) {
                return $start <= $end
                    ? [$start->toDateString(), $end->toDateString()]
                    : [$end->toDateString(), $start->toDateString()];
            }
        }

        return [
            $anchor->copy()->startOfMonth()->toDateString(),
            $anchor->copy()->endOfMonth()->toDateString(),
        ];
    }

    private function parseDate(?string $value): ?Carbon
    {
        if (!$value) {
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
    private function unitOptions(): array
    {
        $units = ['all' => 'Semua Unit Usaha'];

        foreach (DB::table('unit_usahas')->where('bumdes_code', Tenant::code())->orderBy('id')->get(['id', 'nama_unit']) as $unit) {
            $units[(string) $unit->id] = $unit->nama_unit;
        }

        $units['all'] = 'Semua Unit Usaha (' . max(0, count($units) - 1) . ')';

        return $units;
    }

    private function buildDashboardData(
        string $selectedUnit,
        string $selectedScope,
        string $startDate,
        string $endDate,
        Carbon $anchor,
        array $units
    ): array {
        Carbon::setLocale('id');

        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $current = $this->totals($startDate, $endDate, $selectedUnit);
        $labaBersih = $current['pemasukan'] - $current['pengeluaran'];

        $summary = [
            'pemasukan' => $current['pemasukan'],
            'pengeluaran' => $current['pengeluaran'],
            'laba_bersih' => $labaBersih,
            'volume_transaksi' => $current['volume'],
            'total_transaksi' => (int) DB::table('transaksi_keuangans')->where('bumdes_code', Tenant::code())->count(),
        ];

        $unitPerformances = $this->unitPerformances($startDate, $endDate, $selectedUnit);
        $recentTransactions = $this->recentTransactions($startDate, $endDate, $selectedUnit);
        $chart = $this->monthlyTrend($end, $selectedUnit);
        $scopeLabel = $selectedScope === 'harian'
            ? 'Harian'
            : ($selectedScope === 'kustom' ? 'Kustom' : $anchor->copy()->translatedFormat('M Y'));

        return [
            'units' => $units,
            'selectedUnit' => $selectedUnit,
            'selectedScope' => $selectedScope,
            'scopeLabel' => $scopeLabel,
            'monthLabel' => $anchor->copy()->translatedFormat('M Y'),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'tanggalHeader' => $anchor->copy()->translatedFormat('l, d F Y'),
            'summary' => $summary,
            'unitPerformances' => $unitPerformances,
            'recentTransactions' => $recentTransactions,
            'chart' => $chart,
        ];
    }

    /**
     * @return array{pemasukan: float, pengeluaran: float, laba: float, volume: int, void: int}
     */
    private function totals(string $startDate, string $endDate, string $selectedUnit): array
    {
        $base = $this->baseQuery($startDate, $endDate, $selectedUnit);

        $pemasukan = (float) (clone $base)->where('t.status', 'success')->where('t.jenis_arus', 'in')->sum('t.nominal');
        $pengeluaran = (float) (clone $base)->where('t.status', 'success')->where('t.jenis_arus', 'out')->sum('t.nominal');
        $volume = (int) (clone $base)->where('t.status', 'success')->count('t.id');
        $void = (int) (clone $base)->where('t.status', 'voided')->count('t.id');

        return [
            'pemasukan' => $pemasukan,
            'pengeluaran' => $pengeluaran,
            'laba' => $pemasukan - $pengeluaran,
            'volume' => $volume,
            'void' => $void,
        ];
    }

    private function baseQuery(string $startDate, string $endDate, string $selectedUnit)
    {
        $query = DB::table('transaksi_keuangans as t')
            ->join('unit_usahas as u', 'u.id', '=', 't.unit_usaha_id')
            ->where('t.bumdes_code', Tenant::code())
            ->whereBetween(DB::raw('DATE(t.tanggal_transaksi)'), [$startDate, $endDate]);

        if ($selectedUnit !== 'all') {
            $query->where('t.unit_usaha_id', (int) $selectedUnit);
        }

        return $query;
    }

    private function unitPerformances(string $startDate, string $endDate, string $selectedUnit): array
    {
        $palette = [
            ['dot' => 'bg-[#3D8057]', 'badge' => 'text-[#3D8057] bg-[#3D8057]/10', 'text' => 'text-[#3D8057]', 'bar' => 'bg-[#3D8057]'],
            ['dot' => 'bg-[#C79B58]', 'badge' => 'text-[#A37835] bg-[#C79B58]/15', 'text' => 'text-[#3D8057]', 'bar' => 'bg-[#C79B58]'],
            ['dot' => 'bg-[#3D8057]', 'badge' => 'text-[#3D8057] bg-[#3D8057]/10', 'text' => 'text-[#3D8057]', 'bar' => 'bg-[#3D8057]'],
            ['dot' => 'bg-outline', 'badge' => 'text-outline bg-surface-container-highest', 'text' => 'text-on-surface', 'bar' => 'bg-outline'],
            ['dot' => 'bg-secondary', 'badge' => 'text-secondary bg-secondary-container/40', 'text' => 'text-secondary', 'bar' => 'bg-secondary'],
        ];

        $units = DB::table('unit_usahas')->where('bumdes_code', Tenant::code())->orderBy('id')->get(['id', 'nama_unit', 'status_aktif']);

        if ($selectedUnit !== 'all') {
            $units = $units->where('id', (int) $selectedUnit)->values();
        }

        return $units->values()->map(function ($unit, $index) use ($startDate, $endDate, $palette) {
            $totals = $this->totals($startDate, $endDate, (string) $unit->id);
            $margin = $totals['pemasukan'] > 0
                ? ($totals['laba'] / $totals['pemasukan']) * 100
                : 0.0;
            $color = $palette[$index % count($palette)];

            return [
                'key' => (string) $unit->id,
                'nama' => $unit->nama_unit,
                'dot_color' => $color['dot'],
                'badge_class' => $color['badge'],
                'margin_label' => number_format($margin, 1, ',', '.') . '% Margin',
                'masuk_label' => $this->shortRupiah($totals['pemasukan']),
                'beban_label' => $this->shortRupiah($totals['pengeluaran']),
                'laba_label' => $this->shortRupiah($totals['laba']),
                'laba_class' => $totals['laba'] < 0 ? 'text-tertiary-container' : $color['text'],
                'bar_color' => $color['bar'],
                'progress' => (int) max(0, min(100, round($margin))),
            ];
        })->all();
    }

    private function recentTransactions(string $startDate, string $endDate, string $selectedUnit): array
    {
        $rows = $this->baseQuery($startDate, $endDate, $selectedUnit)
            ->select('t.*', 'u.nama_unit')
            ->orderByDesc('t.tanggal_transaksi')
            ->orderByDesc('t.id')
            ->limit(5)
            ->get();

        return $rows->map(function ($trx) {
            $date = Carbon::parse($trx->tanggal_transaksi);

            return [
                'no_trx' => $trx->nomor_transaksi,
                'bukti' => $trx->nomor_kuitansi ?: ($trx->nomor_jurnal ?: '-'),
                'tanggal' => $date->translatedFormat('d M Y'),
                'jam' => $date->format('H:i') . ' WIB',
                'unit_key' => (string) $trx->unit_usaha_id,
                'unit_nama' => $trx->nama_unit,
                'keterangan' => \Illuminate\Support\Str::limit($trx->uraian, 48),
                'tipe' => $trx->jenis_arus === 'in' ? 'Masuk' : 'Keluar',
                'nominal' => (float) $trx->nominal,
                'petugas' => $trx->pencatat_nama ?: 'Sistem',
                'petugas_inisial' => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($trx->pencatat_nama ?: 'S', 0, 1)),
                'petugas_badge' => $trx->jenis_arus === 'in' ? 'bg-primary/20 text-primary' : 'bg-secondary/20 text-secondary',
                'status' => $trx->status === 'voided' ? 'Dibatalkan' : 'Selesai',
            ];
        })->all();
    }

    /**
     * Tren pemasukan, pengeluaran, dan laba 6 bulan berakhir di bulan $end.
     */
    private function monthlyTrend(Carbon $end, string $selectedUnit): array
    {
        $months = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = $end->copy()->startOfMonth()->subMonthsNoOverflow($i);
            $totals = $this->totals(
                $month->copy()->startOfMonth()->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
                $selectedUnit
            );

            $months[] = [
                'label' => $month->copy()->translatedFormat('M'),
                'active' => $month->isSameMonth($end),
                'pemasukan' => $totals['pemasukan'],
                'pengeluaran' => $totals['pengeluaran'],
                'laba' => $totals['laba'],
            ];
        }

        $scale = 1.0;
        foreach ($months as $month) {
            $scale = max($scale, $month['pemasukan'], $month['pengeluaran'], abs($month['laba']));
        }

        return array_map(function (array $month) use ($scale) {
            return [
                'label' => $month['label'],
                'active' => $month['active'],
                'masuk_pct' => (int) round(($month['pemasukan'] / $scale) * 100),
                'keluar_pct' => (int) round(($month['pengeluaran'] / $scale) * 100),
                'laba_pct' => max(0, (int) round(($month['laba'] / $scale) * 100)),
                'masuk_label' => $this->shortRupiah($month['pemasukan']),
                'keluar_label' => $this->shortRupiah($month['pengeluaran']),
                'laba_label' => $this->shortRupiah($month['laba']),
            ];
        }, $months);
    }

    private function shortRupiah(float $value): string
    {
        $absolute = abs($value);
        $sign = $value < 0 ? '-' : '';

        if ($absolute >= 1_000_000_000) {
            return $sign . 'Rp ' . number_format($absolute / 1_000_000_000, 2, ',', '.') . 'M';
        }

        if ($absolute >= 1_000_000) {
            return $sign . 'Rp ' . number_format($absolute / 1_000_000, 2, ',', '.') . 'M';
        }

        if ($absolute >= 1_000) {
            return $sign . 'Rp ' . number_format($absolute / 1_000, 1, ',', '.') . 'rb';
        }

        return $sign . 'Rp ' . number_format($absolute, 0, ',', '.');
    }
}
