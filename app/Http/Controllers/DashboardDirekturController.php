<?php

namespace App\Http\Controllers;

use App\Services\LaporanKeuanganService;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DashboardDirekturController extends Controller
{
    /**
     * Dashboard Eksekutif Direktur BUMDes (read-only) berbasis jurnal resmi.
     */
    public function index(Request $request)
    {
        $service = new LaporanKeuanganService();
        $units = $service->units();
        $anchor = $service->latestAnchor();
        $periodLabels = $this->periodLabels($anchor);

        $unitFilters = ['all' => 'Semua Unit (' . $units->count() . ')'];
        foreach ($units as $unit) {
            $unitFilters[(string) $unit->id] = $unit->nama_unit;
        }

        $selectedUnit = (string) $request->input('unit', 'all');
        if (! array_key_exists($selectedUnit, $unitFilters)) {
            $selectedUnit = 'all';
        }

        $selectedPeriod = (string) $request->input('period', 'bulan_ini');
        if (! array_key_exists($selectedPeriod, $periodLabels)) {
            $selectedPeriod = 'bulan_ini';
        }

        $unitId = $selectedUnit === 'all' ? null : (int) $selectedUnit;
        [$start, $end] = $this->resolvePeriod($selectedPeriod, $anchor);
        $dateRange = $start->copy()->translatedFormat('d M Y') . ' – ' . $end->copy()->translatedFormat('d M Y');

        $data = $this->buildExecutiveData(
            $service,
            $units,
            $unitFilters,
            $unitId,
            $selectedUnit,
            $selectedPeriod,
            $periodLabels,
            $start,
            $end,
            $dateRange
        );

        return view('dashboard.direktur', $data);
    }

    /**
     * @return array<string, string>
     */
    private function periodLabels(Carbon $anchor): array
    {
        Carbon::setLocale('id');

        return [
            'bulan_ini' => $anchor->copy()->translatedFormat('M Y'),
            'bulan_lalu' => $anchor->copy()->subMonthNoOverflow()->translatedFormat('M Y'),
            'ytd' => 'YTD ' . $anchor->copy()->format('Y'),
            'tahun_lalu' => (string) $anchor->copy()->subYearNoOverflow()->format('Y'),
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolvePeriod(string $period, Carbon $anchor): array
    {
        switch ($period) {
            case 'bulan_lalu':
                $start = $anchor->copy()->startOfMonth()->subMonthNoOverflow();
                $end = $start->copy()->endOfMonth();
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
                $start = $anchor->copy()->startOfMonth();
                $end = $anchor->copy()->endOfMonth();
                break;
        }

        return [$start->startOfDay(), $end->endOfDay()];
    }

    private function buildExecutiveData(
        LaporanKeuanganService $service,
        $units,
        array $unitFilters,
        ?int $unitId,
        string $selectedUnit,
        string $selectedPeriod,
        array $periodLabels,
        Carbon $start,
        Carbon $end,
        string $dateRange
    ): array {
        Carbon::setLocale('id');

        $laba = $service->labaRugi($unitId, $start, $end);

        $days = max(1, (int) $start->diffInDays($end) + 1);
        $previousEnd = $start->copy()->subDay()->endOfDay();
        $previousStart = $previousEnd->copy()->subDays($days - 1)->startOfDay();
        $previous = $service->labaRugi($unitId, $previousStart, $previousEnd);

        [$growthLabel, $growthDirection] = $this->growth(
            $laba['total_pendapatan'],
            $previous['total_pendapatan']
        );

        $totalPendapatan = $laba['total_pendapatan'];
        $totalBeban = $laba['total_beban'];
        $labaBersih = $laba['laba_bersih'];
        $jumlahTransaksi = $service->jumlahTransaksi($unitId, $start, $end);

        $rasioBeban = $totalPendapatan > 0 ? ($totalBeban / $totalPendapatan) * 100 : 0.0;
        $netMargin = $totalPendapatan > 0 ? ($labaBersih / $totalPendapatan) * 100 : 0.0;

        $totalJurnal = $laba['total_jurnal_diperiksa'];
        $jurnalSeimbang = $laba['jumlah_jurnal_seimbang'];
        $skorSeimbang = $totalJurnal > 0 ? round(($jurnalSeimbang / $totalJurnal) * 100, 1) : 100.0;

        $kpi = [
            'pemasukan' => $totalPendapatan,
            'target' => 0.0,
            'target_achievement' => 0.0,
            'target_bar' => 0.0,
            'growth_mom' => $growthLabel,
            'growth_mom_arah' => $growthDirection,
            'beban' => $totalBeban,
            'rasio_beban' => number_format($rasioBeban, 1, ',', '.') . '%',
            'rasio_beban_bar' => max(0, min(100, $rasioBeban)),
            'beban_juta' => null,
            'alokasi_juta' => null,
            'opex_usage_percent' => 0.0,
            'laba_bersih' => $labaBersih,
            'net_margin' => number_format($netMargin, 1, ',', '.') . '%',
            'net_margin_bar' => max(0, min(100, $netMargin)),
            'alokasi_pades' => (int) round(max(0, $labaBersih) * 0.4),
            'kesehatan_skor' => number_format($skorSeimbang, 1, ',', '.') . '%',
            'kesehatan_label' => $skorSeimbang >= 100 ? 'Buku Seimbang' : 'Perlu Diperiksa',
            'kesehatan_bar' => $skorSeimbang,
            'jumlah_transaksi' => $jumlahTransaksi,
        ];

        $donutSegments = [];
        $running = 0.0;

        foreach ($service->kontribusiUnit($laba['unit_agg']) as $index => $item) {
            $persen = (float) $item['persentase'];
            $dash = round(($persen / 100) * 238.76, 1);
            $strokeClasses = [
                'text-primary',
                'text-secondary',
                'text-secondary-fixed-dim',
                'text-tertiary-fixed-dim',
                'text-outline',
            ];

            $donutSegments[] = [
                'nama' => $item['nama'],
                'dot_class' => $item['dot_color'],
                'nominal' => $item['nominal'],
                'persen' => number_format($persen, 1, ',', '.') . '%',
                'persen_value' => $persen,
                'stroke_class' => $strokeClasses[$index % count($strokeClasses)],
                'dash' => $dash,
                'offset' => -$running,
            ];

            $running += $dash;
        }

        $donutTop = $donutSegments[0] ?? null;

        $countsPerUnit = $service->jumlahTransaksiPerUnit($start, $end);
        $unitMatrix = $this->unitMatrix($service, $units, $selectedUnit, $start, $end, $countsPerUnit);

        $matrixPendapatan = array_sum(array_column($unitMatrix, 'pendapatan'));
        $matrixBeban = array_sum(array_column($unitMatrix, 'beban'));
        $matrixLaba = array_sum(array_column($unitMatrix, 'laba'));
        $matrixTransaksi = array_sum(array_column($unitMatrix, 'jumlah_transaksi'));
        $unitAktif = count(array_filter($unitMatrix, static fn (array $row): bool => $row['aktif']));

        $trend = $service->trenBulanan($unitId, $end);
        $trendMax = 1.0;
        foreach ($trend as $month) {
            $trendMax = max($trendMax, abs($month['pendapatan']), abs($month['beban']), abs($month['laba']));
        }
        $trendChart = $this->trendChart($trend, $trendMax);
        $chartTicks = array_map(
            fn (float $ratio): string => $this->shortRupiah($trendMax * $ratio),
            [1.0, 0.75, 0.5, 0.25]
        );
        $trendRangeLabel = $trend ? $trend[0]['label'] . ' – ' . end($trend)['label'] : '-';
        $trendActiveLabel = '-';
        foreach ($trend as $month) {
            if ($month['active']) {
                $trendActiveLabel = $month['label'];
                break;
            }
        }

        $marginValues = array_filter(array_map(
            static fn (array $month): ?float => $month['pendapatan'] > 0
                ? ($month['laba'] / $month['pendapatan']) * 100
                : null,
            $trend
        ), static fn ($value): bool => $value !== null);
        $averageMargin = $marginValues ? array_sum($marginValues) / count($marginValues) : 0.0;

        $auditLogs = $service->auditTerbaru($unitId, 6)->map(function ($row): array {
            $aksi = strtoupper((string) $row->aksi);
            $sesudah = $this->decodeJson($row->nilai_sesudah);
            $sebelum = $this->decodeJson($row->nilai_sebelum);

            $ringkasan = $sesudah['alasan_pembatalan']
                ?? $sesudah['keterangan']
                ?? $sesudah['nomor_transaksi']
                ?? ($row->entitas . ($row->entitas_id ? ' #' . $row->entitas_id : ''));

            if (is_array($ringkasan)) {
                $ringkasan = json_encode($ringkasan, JSON_UNESCAPED_UNICODE);
            }

            $icon = match ($aksi) {
                'BUAT' => 'add_circle',
                'UBAH' => 'edit_note',
                'BATAL' => 'cancel',
                'LOGIN' => 'login',
                'EKSPOR' => 'download',
                default => 'history',
            };

            $iconClass = match ($aksi) {
                'BUAT' => 'bg-primary/10 text-primary',
                'UBAH' => 'bg-secondary-container text-on-secondary-container',
                'BATAL' => 'bg-tertiary-fixed text-tertiary-container',
                default => 'bg-surface-container text-on-surface-variant',
            };

            $waktu = $row->waktu ? Carbon::parse($row->waktu) : null;

            return [
                'judul' => Str::headline(strtolower($aksi)) . ' ' . str_replace('_', ' ', (string) $row->entitas),
                'waktu' => $waktu ? $waktu->translatedFormat('d M, H:i') . ' WIB' : '-',
                'icon' => $icon,
                'icon_class' => $iconClass,
                'deskripsi' => 'Oleh ' . ($row->pengguna_nama ?: 'Sistem')
                    . ($row->nama_unit ? ' • ' . $row->nama_unit : '')
                    . ' • ' . Str::limit((string) $ringkasan, 120),
            ];
        })->all();

        $auditCounters = [
            'hari_ini' => (int) DB::table('transaksi')
                ->where('bumdes_id', Tenant::id())
                ->whereDate('tanggal', Carbon::now()->toDateString())
                ->where('status', 'aktif')
                ->count(),
            'koreksi_valid' => (int) DB::table('audit_log')
                ->where('bumdes_id', Tenant::id())
                ->where('entitas', 'transaksi')
                ->whereIn('aksi', ['UBAH', 'BATAL'])
                ->whereBetween('waktu', [$start->toDateTimeString(), $end->toDateTimeString()])
                ->count(),
            'batal_audit' => (int) DB::table('transaksi')
                ->where('bumdes_id', Tenant::id())
                ->where('status', 'dibatalkan')
                ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->count(),
        ];

        $significantTransactions = $service->transaksiSignifikan($unitId, $start, $end)->map(function ($row): array {
            $masuk = $row->jenis === 'pemasukan';
            $tanggal = Carbon::parse($row->tanggal)->translatedFormat('d M Y');

            return [
                'unit_key' => (string) $row->unit_usaha_id,
                'judul' => $row->keterangan ?: 'Transaksi ' . $row->nomor_transaksi,
                'meta' => $row->nama_unit . ' • ' . $tanggal . ' • Ref: ' . $row->nomor_transaksi,
                'icon' => $masuk ? 'call_received' : 'payments',
                'icon_class' => $masuk
                    ? 'bg-secondary-container text-on-secondary-container'
                    : 'bg-tertiary-fixed text-tertiary-container',
                'nominal_label' => ($masuk ? '+' : '-') . 'Rp ' . number_format((float) $row->jumlah, 0, ',', '.'),
                'nominal_class' => $masuk ? 'text-primary' : 'text-tertiary-container',
                'status_label' => 'Tercatat Aktif',
                'status_class' => $masuk ? 'text-secondary font-body-semibold' : 'text-on-surface-variant',
            ];
        })->all();

        $profile = DB::table('bumdes_profiles')
            ->where('bumdes_code', Tenant::code())
            ->first();

        $bumdesNama = $profile->nama_bumdes ?? 'BUMDes';
        $direkturNama = $profile->direktur_utama ?? auth()->user()?->nama_lengkap ?? '-';

        $sisaHari = (int) Carbon::now()->startOfDay()->diffInDays($end->copy()->endOfMonth(), false);
        $sisaHariLabel = $sisaHari >= 0 ? $sisaHari . ' hari tersisa' : 'Periode selesai';

        return [
            'unitFilters' => $unitFilters,
            'periodLabels' => $periodLabels,
            'selectedUnit' => $selectedUnit,
            'selectedPeriod' => $selectedPeriod,
            'dateRange' => $dateRange,
            'bumdesNama' => $bumdesNama,
            'direkturNama' => $direkturNama,
            'nikPerangkat' => '-',
            'tutupBukuTanggal' => $end->copy()->endOfMonth()->translatedFormat('d F Y'),
            'sisaHariTutupBuku' => $sisaHariLabel,
            'kpi' => $kpi,
            'donutSegments' => $donutSegments,
            'donutTop' => $donutTop,
            'unitMatrix' => $unitMatrix,
            'totalPendapatan' => $matrixPendapatan,
            'totalBeban' => $matrixBeban,
            'totalLaba' => $matrixLaba,
            'totalTransaksi' => $matrixTransaksi,
            'jumlahUnit' => count($unitMatrix),
            'unitAktif' => $unitAktif,
            'auditCounters' => $auditCounters,
            'auditLogs' => $auditLogs,
            'significantTransactions' => $significantTransactions,
            'trendChart' => $trendChart,
            'chartTicks' => $chartTicks,
            'trendRangeLabel' => $trendRangeLabel,
            'trendActiveLabel' => $trendActiveLabel,
            'averageMarginLabel' => number_format($averageMargin, 1, ',', '.') . '%',
        ];
    }

    private function unitMatrix(
        LaporanKeuanganService $service,
        $units,
        string $selectedUnit,
        Carbon $start,
        Carbon $end,
        array $countsPerUnit
    ): array {
        $icons = [
            'Air Bersih' => ['icon' => 'water_drop', 'bg' => 'bg-primary-container text-on-primary'],
            'Perdagangan' => ['icon' => 'storefront', 'bg' => 'bg-secondary-container text-on-secondary-container'],
            'Pariwisata' => ['icon' => 'forest', 'bg' => 'bg-secondary text-on-secondary'],
            'Pertanian' => ['icon' => 'agriculture', 'bg' => 'bg-tertiary-fixed text-tertiary-container'],
            'Penyewaan' => ['icon' => 'handyman', 'bg' => 'bg-tertiary-fixed text-tertiary-container'],
            'Lainnya' => ['icon' => 'store', 'bg' => 'bg-surface-container-high text-outline'],
        ];

        $rows = [];
        $index = 0;

        foreach ($units as $unit) {
            if ($selectedUnit !== 'all' && (string) $unit->id !== $selectedUnit) {
                continue;
            }

            $unitLaba = $service->labaRugi((int) $unit->id, $start, $end);
            $pendapatan = $unitLaba['total_pendapatan'];
            $beban = $unitLaba['total_beban'];
            $laba = $unitLaba['laba_bersih'];
            $margin = $pendapatan > 0 ? ($laba / $pendapatan) * 100 : 0.0;
            $aktif = $unit->status === 'aktif';
            $meta = $icons[$unit->nama_jenis] ?? $icons['Lainnya'];

            if (! $aktif) {
                $rasioLabel = 'Tidak Aktif';
                $rasioClass = 'text-outline';
            } elseif ($pendapatan <= 0 && $beban <= 0) {
                $rasioLabel = 'Belum ada transaksi';
                $rasioClass = 'text-outline';
            } elseif ($margin >= 50) {
                $rasioLabel = number_format($margin, 1, ',', '.') . '% (Tinggi)';
                $rasioClass = 'text-primary bg-primary-fixed/40';
            } elseif ($margin >= 15) {
                $rasioLabel = number_format($margin, 1, ',', '.') . '% (Moderat)';
                $rasioClass = 'text-on-surface-variant bg-surface-container';
            } else {
                $rasioLabel = number_format($margin, 1, ',', '.') . '% (Evaluasi)';
                $rasioClass = 'text-tertiary-container bg-tertiary-fixed/50';
            }

            $rows[] = [
                'key' => (string) $unit->id,
                'nama' => $unit->nama_unit,
                'pj' => 'Jenis: ' . ($unit->nama_jenis ?: 'Lainnya') . ' • Status: ' . ucfirst((string) $unit->status),
                'icon' => $meta['icon'],
                'icon_bg' => $meta['bg'],
                'row_bg' => $index % 2 === 1 ? 'bg-surface-container-lowest' : '',
                'pendapatan' => $pendapatan,
                'beban' => $beban,
                'laba' => $laba,
                'rasio_label' => $rasioLabel,
                'rasio_class' => $rasioClass,
                'audit_icon' => $aktif ? 'check_circle' : 'pause_circle',
                'audit_label' => $aktif ? 'Data Tersinkron' : 'Unit Nonaktif',
                'audit_class' => $aktif
                    ? 'bg-secondary-container text-on-secondary-container'
                    : 'bg-surface-container text-on-surface-variant',
                'aktif' => $aktif,
                'jumlah_transaksi' => (int) ($countsPerUnit[$unit->id] ?? 0),
            ];

            $index++;
        }

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function trendChart(array $trend, float $max): array
    {
        $chart = [];
        foreach (array_values($trend) as $index => $month) {
            $chart[] = [
                'x' => 65 + ($index * 100),
                'bulan' => $month['bulan'] . ($month['active'] ? '*' : ''),
                'active' => $month['active'],
                'pendapatan_h' => $this->chartHeight($month['pendapatan'], $max),
                'beban_h' => $this->chartHeight($month['beban'], $max),
                'laba_h' => $this->chartHeight($month['laba'], $max),
            ];
        }

        return $chart;
    }

    private function chartHeight(float $value, float $max): int
    {
        if ($value <= 0) {
            return 0;
        }

        return (int) max(3, round(($value / $max) * 200));
    }

    private function shortRupiah(float $value): string
    {
        $absolute = abs($value);
        $sign = $value < 0 ? '-' : '';

        if ($absolute >= 1_000_000_000) {
            return $sign . 'Rp ' . number_format($absolute / 1_000_000_000, 2, ',', '.') . ' M';
        }

        if ($absolute >= 1_000_000) {
            return $sign . 'Rp ' . number_format($absolute / 1_000_000, 1, ',', '.') . ' Jt';
        }

        if ($absolute >= 1_000) {
            return $sign . 'Rp ' . number_format($absolute / 1_000, 1, ',', '.') . ' Rb';
        }

        return $sign . 'Rp ' . number_format($absolute, 0, ',', '.');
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

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(?string $value): array
    {
        if (! $value) {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }
}
